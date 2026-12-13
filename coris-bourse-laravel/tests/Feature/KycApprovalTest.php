<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Deposit;
use App\Models\KycSubmission;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Services\KycService;
use App\Services\KycServiceException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class KycApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function confirmedActivationDeposit(User $investor): Deposit
    {
        return Deposit::query()->create([
            'user_id' => $investor->id,
            'public_reference' => (string) Str::uuid(),
            'idempotency_key' => hash('sha256', 'activation-'.$investor->id),
            'provider' => 'saspay',
            'provider_reference' => (string) Str::uuid(),
            'country_code' => 'CI',
            'amount_xof' => 100000,
            'activation_required_xof' => 100000,
            'currency' => 'XOF',
            'purpose' => 'activation',
            'status' => 'confirmed',
            'provider_transaction_id' => 'ACT-'.$investor->id,
            'confirmed_at' => now()->subDay(),
            'provider_verified_at' => now()->subDay(),
        ]);
    }

    private function submitKyc(User $investor): KycSubmission
    {
        $this->confirmedActivationDeposit($investor);

        $file = UploadedFile::fake()->createWithContent('identite.pdf', "%PDF-1.4\nDocument de test\n");

        return $this->app->make(KycService::class)->submit($investor, [
            'legal_full_name' => 'Utilisateur Test',
            'date_of_birth' => '1990-01-01',
            'country_code' => 'CI',
            'document_type' => 'passport',
            'document_number' => 'CI-123456789',
        ], $file);
    }

    public function test_document_is_encrypted_outside_public_and_never_stored_in_clear(): void
    {
        Storage::fake('kyc');

        $investor = $this->createUser(['status' => 'activation_pending']);
        $submission = $this->submitKyc($investor);

        Storage::disk('kyc')->assertExists($submission->private_document_path);

        $stored = Storage::disk('kyc')->get($submission->private_document_path);

        $this->assertStringNotContainsString('%PDF-1.4', $stored);
        $this->assertStringStartsWith('kyc/', $submission->private_document_path);
        $this->assertSame('kyc_submitted', $investor->refresh()->status->value);
        $this->assertSame('6789', $submission->document_last4);
    }

    public function test_approval_activates_account_and_books_manager_revenue_without_wallet_credit(): void
    {
        Storage::fake('kyc');

        $investor = $this->createUser(['status' => 'activation_pending']);
        $submission = $this->submitKyc($investor);

        $reviewer = $this->createUser(['role' => 'admin']);

        $this->app->make(KycService::class)->decide($reviewer, $submission->id, 'approve', 'Pièce conforme');

        $this->assertSame('active', $investor->refresh()->status->value);
        $this->assertDatabaseHas('accounts', [
            'user_id' => $investor->id,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('ledger_transactions', [
            'source_type' => 'activation_deposit_revenue',
            'currency' => 'XOF',
        ]);

        $this->assertSame(2, DB::table('ledger_entries')->count());

        // Aucun compte de portefeuille client ne doit être crédité.
        $userLedgerAccounts = LedgerAccount::query()->where('owner_type', 'user')->pluck('id');
        $this->assertCount(0, $userLedgerAccounts);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'kyc.approve',
            'target_type' => 'kyc_submission',
            'target_id' => (string) $submission->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'finance.activation_revenue.recognized',
            'target_type' => 'deposit',
        ]);
        $this->assertDatabaseHas('notification_jobs', [
            'user_id' => $investor->id,
            'template_key' => 'kyc.approve',
            'status' => 'queued',
        ]);
    }

    public function test_rejection_returns_investor_to_activation_pending_without_booking_revenue(): void
    {
        Storage::fake('kyc');

        $investor = $this->createUser(['status' => 'activation_pending']);
        $submission = $this->submitKyc($investor);

        $reviewer = $this->createUser(['role' => 'admin']);

        $this->app->make(KycService::class)->decide($reviewer, $submission->id, 'reject', 'Document illisible');

        $this->assertSame('activation_pending', $investor->refresh()->status->value);
        $this->assertDatabaseHas('kyc_submissions', [
            'id' => $submission->id,
            'status' => 'rejected',
            'rejection_reason' => 'Document illisible',
        ]);
        $this->assertDatabaseCount('ledger_transactions', 0);
        $this->assertNull(Account::query()->where('user_id', $investor->id)->first());
    }

    public function test_submission_without_confirmed_activation_deposit_is_refused(): void
    {
        Storage::fake('kyc');

        $investor = $this->createUser(['status' => 'activation_pending']);

        $file = UploadedFile::fake()->createWithContent('identite.pdf', '%PDF-1.4');

        $this->expectException(KycServiceException::class);

        $this->app->make(KycService::class)->submit($investor, [
            'legal_full_name' => 'Utilisateur Test',
            'date_of_birth' => '1990-01-01',
            'country_code' => 'CI',
            'document_type' => 'passport',
            'document_number' => 'CI-000000001',
        ], $file);
    }
}
