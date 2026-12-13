<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Cours BRVM en direct, lus sur les pages publiques de brvm.org (source
 * officielle, cours différés de 15 minutes pendant la séance).
 *
 * Les réponses sont mises en cache ; si la source est injoignable, le service
 * retourne null et l'application retombe sur le référentiel local (fail-closed
 * côté affichage : jamais de valeur inventée).
 */
class BrvmMarketService
{
    private const CACHE_KEY = 'brvm.market.live';

    private const VOLUME_KEY = 'brvm.market.volume.previous';

    public function enabled(): bool
    {
        return (bool) config('coris.market.live', false);
    }

    /**
     * Indicateurs de séance + derniers cours, ou null si indisponibles.
     *
     * @return null|array{
     *     live: bool,
     *     source: string,
     *     fetched_at: string,
     *     indices: list<array{name: string, value: ?float, change: ?float}>,
     *     volume_xof: ?int,
     *     volume_previous_xof: ?int,
     *     capitalization_xof: ?int,
     *     quotes: list<array{
     *         symbol: string, name: string, volume: ?int, previous: ?float,
     *         open: ?float, close: ?float, change: ?float, observed_at: string
     *     }>
     * }
     */
    public function fetch(): ?array
    {
        if (! $this->enabled()) {
            return null;
        }

        $cacheSeconds = max(30, (int) config('coris.market.cache_seconds', 300));

        $cached = Cache::get(self::CACHE_KEY);

        // "false" est le marqueur d'un échec récent : on ne retente la source
        // que toutes les minutes pour ne pas ralentir les pages publiques.
        if ($cached === false) {
            return null;
        }

        if (is_array($cached)) {
            return $cached;
        }

        $resume = $this->fetchResume();
        $quotes = $this->fetchQuotes();

        if ($resume === null && $quotes === null) {
            Cache::put(self::CACHE_KEY, false, 60);

            return null;
        }

        $payload = [
            'live' => true,
            'source' => 'BRVM',
            'fetched_at' => now()->format('Y-m-d H:i:s'),
            'indices' => $resume['indices'] ?? [],
            'volume_xof' => $resume['volume_xof'] ?? null,
            'volume_previous_xof' => $this->previousVolume(),
            'capitalization_xof' => $resume['capitalization_xof'] ?? null,
            'quotes' => $quotes ?? [],
        ];

        if ($payload['volume_xof'] !== null) {
            Cache::put(self::VOLUME_KEY, $payload['volume_xof'], now()->addDay());
        }

        // Un relevé partiel est retenté bien plus vite qu'un relevé complet.
        Cache::put(self::CACHE_KEY, $payload, $resume === null || $quotes === null ? 60 : $cacheSeconds);

        return $payload;
    }

    /** @return list<array{symbol: string, row: array}> */
    public function quotesBySymbol(): array
    {
        $payload = $this->fetch();

        if ($payload === null) {
            return [];
        }

        $index = [];
        foreach ($payload['quotes'] as $row) {
            $index[strtoupper($row['symbol'])] = $row;
        }

        return $index;
    }

    /** Dernier volume connu avant le relevé courant (pour la tendance). */
    private function previousVolume(): ?int
    {
        $value = Cache::get(self::VOLUME_KEY);

        return is_numeric($value) ? (int) $value : null;
    }

    /** @return null|array{indices: list<array{name: string, value: ?float, change: ?float}>, volume_xof: ?int, capitalization_xof: ?int} */
    private function fetchResume(): ?array
    {
        $html = $this->get((string) config('coris.market.resume_url'));

        if ($html === null) {
            return null;
        }

        $dom = $this->load($html);
        if ($dom === null) {
            return null;
        }

        $rows = $this->tableRows($dom, '//table[.//td[contains(normalize-space(.), "Valeur des transactions")]]');

        $indices = [];
        $volume = null;
        $capitalization = null;

        foreach ($rows as $cells) {
            $label = $cells[0] ?? '';
            $value = $cells[1] ?? '';
            $change = $cells[2] ?? '';

            $parsedValue = $this->number($value);
            $parsedChange = $this->number(rtrim($change, '%'));

            if ($label === 'Valeur des transactions') {
                $volume = $parsedValue === null ? null : (int) $parsedValue;

                continue;
            }

            if (str_starts_with($label, 'Capitalisation Actions')) {
                $capitalization = $parsedValue === null ? null : (int) $parsedValue;

                continue;
            }

            if (in_array($label, ['BRVM-C', 'BRVM-30', 'BRVM-PRES'], true)) {
                $indices[] = [
                    'name' => match ($label) {
                        'BRVM-C' => 'BRVM COMPOSITE',
                        'BRVM-30' => 'BRVM 30',
                        default => 'BRVM PRESTIGE',
                    },
                    'value' => $parsedValue,
                    'change' => $parsedChange,
                ];
            }
        }

        if ($indices === []) {
            return null;
        }

        return ['indices' => $indices, 'volume_xof' => $volume, 'capitalization_xof' => $capitalization];
    }

    /** @return null|list<array{symbol: string, name: string, volume: ?int, previous: ?float, open: ?float, close: ?float, change: ?float, observed_at: string}> */
    private function fetchQuotes(): ?array
    {
        $html = $this->get((string) config('coris.market.quotes_url'));

        if ($html === null) {
            return null;
        }

        $dom = $this->load($html);
        if ($dom === null) {
            return null;
        }

        $rows = $this->tableRows($dom, '//table[.//th[normalize-space(.)="Symbole"]]');

        $observedAt = now()->format('Y-m-d H:i:s');
        $quotes = [];

        foreach ($rows as $cells) {
            if (count($cells) < 7) {
                continue;
            }

            $symbol = strtoupper(trim($cells[0]));

            if ($symbol === '' || $symbol === 'SYMBOLE' || preg_match('/^[A-Z0-9]{2,8}$/', $symbol) !== 1) {
                continue;
            }

            $quotes[] = [
                'symbol' => $symbol,
                'name' => trim($cells[1]),
                'volume' => $this->int($cells[2]),
                'previous' => $this->number($cells[3]),
                'open' => $this->number($cells[4]),
                'close' => $this->number($cells[5]),
                'change' => $this->number(rtrim($cells[6], '%')),
                'observed_at' => $observedAt,
            ];
        }

        return $quotes === [] ? null : $quotes;
    }

    private function get(string $url): ?string
    {
        if ($url === '') {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'User-Agent' => (string) config('coris.market.user_agent'),
                'Accept' => 'text/html,application/xhtml+xml',
                'Accept-Language' => 'fr-FR,fr;q=0.9',
            ])->timeout((int) config('coris.market.timeout_seconds', 8))->get($url);
        } catch (Throwable $error) {
            Log::warning('BRVM: lecture impossible', ['url' => $url, 'error' => $error->getMessage()]);

            return null;
        }

        if ($response->failed()) {
            Log::warning('BRVM: réponse en échec', ['url' => $url, 'status' => $response->status()]);

            return null;
        }

        return $response->body();
    }

    private function load(string $html): ?\DOMDocument
    {
        if ($html === '') {
            return null;
        }

        $dom = new \DOMDocument;

        $previous = libxml_use_internal_errors(true);
        $loaded = $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $loaded ? $dom : null;
    }

    /**
     * Cellules textuelles de la première table correspondant à l'XPath.
     *
     * @return list<list<string>>
     */
    private function tableRows(\DOMDocument $dom, string $xpath): array
    {
        $query = new \DOMXPath($dom);
        $tables = $query->query($xpath);

        if ($tables === false || $tables->length === 0) {
            return [];
        }

        $rows = [];
        $trNodes = $query->query('.//tr', $tables->item(0));

        if ($trNodes === false) {
            return [];
        }

        foreach ($trNodes as $tr) {
            $cells = [];
            $tdNodes = $query->query('./td|./th', $tr);

            if ($tdNodes === false) {
                continue;
            }

            foreach ($tdNodes as $cell) {
                $cells[] = trim(preg_replace('/\s+/u', ' ', $cell->textContent) ?? '');
            }

            if ($cells !== []) {
                $rows[] = $cells;
            }
        }

        return $rows;
    }

    private function number(string $value): ?float
    {
        // "1 153 982 065 FCFA", "485,62", "-6,15%" → nombres purs.
        $normalized = str_replace(["\xc2\xa0", "\u{202F}", ' ', '%'], '', $value);
        $normalized = preg_replace('/[^\d.,\-]/', '', $normalized) ?? '';
        $normalized = str_replace(',', '.', $normalized);

        if (preg_match('/^-?\d+(\.\d+)?$/', $normalized) !== 1) {
            return null;
        }

        return (float) $normalized;
    }

    private function int(string $value): ?int
    {
        $number = $this->number($value);

        return $number === null ? null : (int) $number;
    }
}
