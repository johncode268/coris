<?php

namespace Tests\Feature;

use App\Models\Instrument;
use App\Models\MarketQuote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstrumentPageTest extends TestCase
{
    use RefreshDatabase;

    private function instrument(string $symbol = 'SNTS', string $status = 'active'): Instrument
    {
        $instrument = Instrument::query()->create([
            'symbol' => $symbol,
            'name' => 'Société Nationale de Télécommunications',
            'sector' => 'Télécoms',
            'currency' => 'XOF',
            'market_code' => 'BRVM',
            'lot_size' => 5,
            'is_tradable' => true,
            'status' => $status,
        ]);

        MarketQuote::query()->create([
            'instrument_id' => $instrument->id,
            'price_xof' => 5000,
            'previous_price_xof' => 4900,
            'change_percent' => 2.04,
            'volume' => 1200,
            'source' => 'TEST',
            'observed_at' => now(),
        ]);

        return $instrument;
    }

    public function test_public_instrument_page_exposes_quote_and_history(): void
    {
        $this->instrument();

        $response = $this->get('/marche/SNTS');

        $response->assertOk();

        $page = $response->viewData('page');

        $this->assertSame('Public/Instrument', $page['component']);
        $this->assertSame('SNTS', $page['props']['instrument']['symbol']);
        $this->assertSame(5000, $page['props']['instrument']['price_xof']);
        $this->assertSame(5, $page['props']['instrument']['lot_size']);
        $this->assertCount(1, $page['props']['history']);
    }

    public function test_unknown_instrument_returns_404(): void
    {
        $this->get('/marche/INCONNU')->assertNotFound();
    }

    public function test_delisted_instrument_returns_404(): void
    {
        $this->instrument('OLD', 'delisted');

        $this->get('/marche/OLD')->assertNotFound();
    }
}
