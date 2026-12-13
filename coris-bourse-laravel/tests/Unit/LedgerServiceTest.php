<?php

namespace Tests\Unit;

use App\Models\LedgerEntry;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class LedgerServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_balanced_transaction_posts_two_entries_and_is_idempotent(): void
    {
        $ledger = $this->app->make(LedgerService::class);

        $first = $ledger->post(
            lines: [
                ['account' => 'provider_receivable_xof', 'debit' => 100000, 'description' => 'Créance'],
                ['account' => 'manager_activation_revenue_xof', 'credit' => 100000, 'description' => 'Recette'],
            ],
            description: 'Recette test',
            sourceType: 'test',
            sourceId: 42,
            idempotencyKey: 'test-key-42',
        );

        $second = $ledger->post(
            lines: [
                ['account' => 'provider_receivable_xof', 'debit' => 100000, 'description' => 'Créance'],
                ['account' => 'manager_activation_revenue_xof', 'credit' => 100000, 'description' => 'Recette'],
            ],
            description: 'Recette test',
            sourceType: 'test',
            sourceId: 42,
            idempotencyKey: 'test-key-42',
        );

        $this->assertSame($first->id, $second->id);
        $this->assertSame(2, LedgerEntry::query()->count());

        $debit = LedgerEntry::query()->where('debit_amount', '>', 0)->firstOrFail();
        $credit = LedgerEntry::query()->where('credit_amount', '>', 0)->firstOrFail();

        $this->assertSame(100000, $ledger->balance($debit->account));
        $this->assertSame(-100000, $ledger->balance($credit->account));
    }

    public function test_unbalanced_transaction_is_refused(): void
    {
        $ledger = $this->app->make(LedgerService::class);

        $this->expectException(InvalidArgumentException::class);

        $ledger->post(
            lines: [
                ['account' => 'provider_receivable_xof', 'debit' => 100000, 'description' => 'Créance'],
                ['account' => 'manager_activation_revenue_xof', 'credit' => 90000, 'description' => 'Recette'],
            ],
            description: 'Transaction déséquilibrée',
            sourceType: 'test',
            sourceId: 1,
        );
    }

    public function test_a_line_cannot_carry_both_debit_and_credit(): void
    {
        $ledger = $this->app->make(LedgerService::class);

        $this->expectException(InvalidArgumentException::class);

        $ledger->post(
            lines: [
                ['account' => 'provider_receivable_xof', 'debit' => 50000, 'credit' => 50000, 'description' => 'Invalide'],
                ['account' => 'manager_activation_revenue_xof', 'credit' => 50000, 'description' => 'Recette'],
            ],
            description: 'Ligne invalide',
            sourceType: 'test',
            sourceId: 2,
        );
    }
}
