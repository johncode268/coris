<?php

namespace App\Services;

/**
 * Synthèse marché utilisée par toutes les pages publiques : relevé BRVM en
 * direct (mis en cache) ou, à défaut, dernier état du référentiel local —
 * sans jamais inventer de valeur (fail-closed d'affichage).
 */
class MarketOverview
{
    public function __construct(
        private readonly BrvmMarketService $brvm,
        private readonly DataViewService $views,
    ) {}

    /**
     * @param  int  $limit  nombre de valeurs retournées en cas de repli local
     * @return array{
     *     live: bool,
     *     source: string,
     *     ?fetched_at: string,
     *     indices: list<array{name: string, value: ?float, change: ?float}>,
     *     volume_xof: ?int,
     *     volume_previous_xof: ?int,
     *     capitalization_xof: ?int,
     *     quotes: list<array<string, mixed>>
     * }
     */
    public function __invoke(int $limit = 12): array
    {
        $live = $this->brvm->fetch();

        if ($live !== null) {
            return $live;
        }

        $rows = $this->views->fetch('market', null, 1)['rows'] ?? [];

        return [
            'live' => false,
            'source' => 'Référentiel local',
            'fetched_at' => null,
            'indices' => [],
            'volume_xof' => null,
            'volume_previous_xof' => null,
            'capitalization_xof' => null,
            'quotes' => array_map(fn (array $row): array => [
                'symbol' => $row['symbol'] ?? '',
                'name' => $row['name'] ?? '',
                'volume' => $row['volume'] ?? null,
                'previous' => null,
                'open' => null,
                'close' => $row['price_xof'] ?? null,
                'change' => $row['change_percent'] ?? null,
                'observed_at' => $row['observed_at'] ?? null,
            ], array_slice($rows, 0, max(1, $limit))),
        ];
    }
}
