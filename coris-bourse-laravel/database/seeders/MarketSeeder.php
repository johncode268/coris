<?php

namespace Database\Seeders;

use App\Models\Instrument;
use App\Models\MarketQuote;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

class MarketSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('market-seed.json');

        if (! is_file($path)) {
            throw new RuntimeException('Le fichier database/market-seed.json est absent.');
        }

        $payload = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $observedAt = isset($payload['quote_as_of'])
            ? Carbon::parse((string) $payload['quote_as_of'])
            : now();
        $source = mb_substr((string) ($payload['quote_source'] ?? 'BRVM'), 0, 100);

        foreach ($payload['instruments'] ?? [] as $row) {
            $last = (int) ($row['last'] ?? 0);

            if ($last <= 0 || ! is_string($row['symbol'] ?? null)) {
                continue;
            }

            $instrument = Instrument::query()->updateOrCreate(
                ['symbol' => $row['symbol']],
                [
                    'name' => mb_substr((string) ($row['name'] ?? $row['symbol']), 0, 180),
                    'sector' => isset($row['sector']) ? mb_substr((string) $row['sector'], 0, 100) : null,
                    'currency' => 'XOF',
                    'market_code' => 'BRVM',
                    'lot_size' => 1,
                    'is_tradable' => true,
                    'status' => 'active',
                ],
            );

            $previous = isset($row['previous']) ? (int) $row['previous'] : null;

            MarketQuote::query()->updateOrCreate(
                [
                    'instrument_id' => $instrument->id,
                    'source' => $source,
                    'observed_at' => $observedAt,
                ],
                [
                    'price_xof' => $last,
                    'previous_price_xof' => $previous,
                    'opening_price_xof' => isset($row['open']) ? (int) $row['open'] : null,
                    'change_xof' => $previous === null ? null : $last - $previous,
                    'change_percent' => isset($row['changePct']) ? (float) $row['changePct'] : null,
                    'volume' => isset($row['volume']) ? (int) $row['volume'] : null,
                    'global_capitalization_xof' => isset($row['capitalization']) ? (int) $row['capitalization'] : null,
                ],
            );
        }
    }
}
