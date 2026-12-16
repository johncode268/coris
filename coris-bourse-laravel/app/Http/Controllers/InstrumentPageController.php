<?php

namespace App\Http\Controllers;

use App\Models\Instrument;
use App\Services\BrvmMarketService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Fiche publique d'un instrument BRVM.
 *
 * Aucune valeur n'est inventée : le cours affiché provient du relevé BRVM en
 * direct ou, à défaut, de la dernière cotation du référentiel local. Un
 * instrument inconnu ou retiré renvoie 404.
 */
class InstrumentPageController extends Controller
{
    public function show(string $symbol, BrvmMarketService $brvm): Response
    {
        $symbol = strtoupper(trim($symbol));

        $instrument = Instrument::query()
            ->where('symbol', $symbol)
            ->where('market_code', 'BRVM')
            ->whereIn('status', ['active', 'suspended'])
            ->first();

        abort_if($instrument === null, 404);

        $quote = $instrument->latestQuote;
        $live = $brvm->quotesBySymbol()[$symbol] ?? null;

        $price = $live['close'] ?? $quote?->price_xof;
        $change = $live['change'] ?? $quote?->change_percent;

        $history = $instrument->quotes()
            ->orderByDesc('observed_at')
            ->limit(30)
            ->get()
            ->map(fn ($row) => [
                'observed_at' => $row->observed_at?->format('Y-m-d H:i'),
                'price_xof' => (int) $row->price_xof,
                'previous_price_xof' => $row->previous_price_xof === null ? null : (int) $row->previous_price_xof,
                'change_percent' => $row->change_percent === null ? null : (float) $row->change_percent,
                'volume' => $row->volume === null ? null : (int) $row->volume,
            ])
            ->values()
            ->all();

        $feeBps = max(0, (int) config('coris.trading.fee_bps', 0));
        $estimatedFee = $price === null ? null : (int) ceil((int) $price * (int) $instrument->lot_size * $feeBps / 10_000);

        return Inertia::render('Public/Instrument', [
            'instrument' => [
                'symbol' => $instrument->symbol,
                'name' => $instrument->name,
                'sector' => $instrument->sector,
                'currency' => $instrument->currency,
                'status' => $instrument->status,
                'lot_size' => (int) $instrument->lot_size,
                'is_tradable' => (bool) $instrument->is_tradable,
                'price_xof' => $price === null ? null : (int) round((float) $price),
                'change_percent' => $change === null ? null : (float) $change,
                'observed_at' => $live['observed_at'] ?? $quote?->observed_at?->format('Y-m-d H:i'),
                'fee_bps' => $feeBps,
                'estimated_fee_xof' => $estimatedFee,
                'live' => $live !== null,
            ],
            'history' => $history,
        ]);
    }
}
