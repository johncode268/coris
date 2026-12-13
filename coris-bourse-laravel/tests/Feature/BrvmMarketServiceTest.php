<?php

namespace Tests\Feature;

use App\Services\BrvmMarketService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BrvmMarketServiceTest extends TestCase
{
    private const RESUME_HTML = <<<'HTML'
        <html><body>
        <table>
            <tr><td>BRVM-C</td><td>485,85</td><td>-0,55%</td></tr>
            <tr><td>BRVM-30</td><td>235,42</td><td>-0,70%</td></tr>
            <tr><td>BRVM-PRES</td><td>181,98</td><td>-0,53%</td></tr>
            <tr><td>Nombre d’opérations</td><td>1 234</td><td>-1,00%</td></tr>
            <tr><td>Valeur des transactions</td><td>3 665 861 622 FCFA</td><td>-1,00%</td></tr>
            <tr><td>Capitalisation Actions</td><td>19 052 505 838 283 FCFA</td><td>-1,00%</td></tr>
        </table>
        </body></html>
        HTML;

    private const QUOTES_HTML = <<<'HTML'
        <html><body>
        <table>
            <tr><th>Symbole</th><th>Nom</th><th>Volume</th><th>Cours veille</th><th>Cours Ouverture</th><th>Cours Clôture</th><th>Variation (%)</th></tr>
            <tr><td>SNTS</td><td>SONATEL</td><td>1 050</td><td>14 500</td><td>14 600</td><td>15 000</td><td>3,45%</td></tr>
            <tr><td>BOAB</td><td>BANK OF AFRICA BENIN</td><td>400</td><td>5 300</td><td>5 250</td><td>5 250</td><td>-0,94%</td></tr>
        </table>
        </body></html>
        HTML;

    public function test_live_fetch_is_disabled_during_tests(): void
    {
        $this->assertFalse(config('coris.market.live'));

        $this->assertNull(app(BrvmMarketService::class)->fetch());
    }

    public function test_live_payload_is_built_from_the_official_pages(): void
    {
        config(['coris.market.live' => true]);
        Cache::flush();

        Http::fake([
            'brvm.org/fr/resume*' => Http::response(self::RESUME_HTML),
            'brvm.org/fr/cours-actions/*' => Http::response(self::QUOTES_HTML),
        ]);

        $payload = app(BrvmMarketService::class)->fetch();

        $this->assertNotNull($payload);
        $this->assertTrue($payload['live']);
        $this->assertSame('BRVM', $payload['source']);

        $this->assertSame(
            [['name' => 'BRVM COMPOSITE', 'value' => 485.85, 'change' => -0.55]],
            array_slice($payload['indices'], 0, 1),
        );
        $this->assertSame(3_665_861_622, $payload['volume_xof']);
        $this->assertNull($payload['volume_previous_xof']);
        $this->assertSame(19_052_505_838_283, $payload['capitalization_xof']);

        $this->assertCount(2, $payload['quotes']);

        $this->assertSame('SNTS', $payload['quotes'][0]['symbol']);
        $this->assertSame('SONATEL', $payload['quotes'][0]['name']);
        $this->assertSame(1_050, $payload['quotes'][0]['volume']);
        $this->assertSame(15000.0, $payload['quotes'][0]['close']);
        $this->assertSame(3.45, $payload['quotes'][0]['change']);

        $this->assertSame('BOAB', $payload['quotes'][1]['symbol']);
        $this->assertSame(-0.94, $payload['quotes'][1]['change']);
    }

    public function test_volume_previous_is_kept_from_the_previous_report(): void
    {
        config(['coris.market.live' => true]);
        Cache::flush();

        Http::fake([
            'brvm.org/fr/resume*' => Http::sequence()
                ->push(self::RESUME_HTML)
                ->push(str_replace('3 665 861 622 FCFA', '4 000 000 000 FCFA', self::RESUME_HTML)),
            'brvm.org/fr/cours-actions/*' => Http::response(self::QUOTES_HTML),
        ]);

        $service = app(BrvmMarketService::class);
        $first = $service->fetch();

        $this->assertNull($first['volume_previous_xof']);

        Cache::forget('brvm.market.live');

        $second = $service->fetch();

        $this->assertSame(3_665_861_622, $second['volume_previous_xof']);
        $this->assertSame(4_000_000_000, $second['volume_xof']);
    }

    public function test_service_falls_back_when_the_source_is_unreachable(): void
    {
        config(['coris.market.live' => true]);
        Cache::flush();

        Http::fake([
            'brvm.org/*' => Http::response('', 503),
        ]);

        $this->assertNull(app(BrvmMarketService::class)->fetch());
    }

    public function test_response_is_cached_between_requests(): void
    {
        config(['coris.market.live' => true]);
        Cache::flush();

        Http::fake([
            'brvm.org/fr/resume*' => Http::response(self::RESUME_HTML),
            'brvm.org/fr/cours-actions/*' => Http::response(self::QUOTES_HTML),
        ]);

        $service = app(BrvmMarketService::class);

        $first = $service->fetch();
        $second = $service->fetch();

        $this->assertSame($first, $second);
        Http::assertSentCount(2);
    }
}
