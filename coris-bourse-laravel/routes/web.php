<?php

use App\Http\Controllers\Api\ActivationPaymentController;
use App\Http\Controllers\Api\ActivationRefundController;
use App\Http\Controllers\Api\AdminFinancialController;
use App\Http\Controllers\Api\AdminOrderController;
use App\Http\Controllers\Api\ContactAdminController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\DataController;
use App\Http\Controllers\Api\DepositController;
use App\Http\Controllers\Api\KycController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RegistrationController;
use App\Http\Controllers\Api\SessionController;
use App\Http\Controllers\Api\SuperAdminController;
use App\Http\Controllers\Api\WithdrawalController;
use App\Http\Controllers\InstrumentPageController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PublicContentController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Frontend public et authentification (React + Inertia + Breeze)
|--------------------------------------------------------------------------
| Les pages React remplacent les écrans statiques d'authentification. Les
| contrôleurs d'authentification réutilisent les services applicatifs pour
| conserver les sessions DB, la limitation des tentatives et l'audit chaîné.
*/

Route::get('/', WelcomeController::class)->name('home');

/*
| Pages publiques du menu principal (textes de coris-bourse.com rendus par
| React). Déclarées après l'accueil et avant les routes d'authentification.
*/
foreach (array_keys(PublicContentController::PAGES) as $publicPage) {
    Route::get('/'.$publicPage, [PublicContentController::class, 'show'])
        ->defaults('page', $publicPage)
        ->name('page.'.$publicPage);
}

// Fiche publique d'une valeur BRVM (404 si inconnue ou retirée).
Route::get('/marche/{symbol}', [InstrumentPageController::class, 'show'])
    ->where('symbol', '[A-Za-z0-9.-]+')
    ->name('instrument.show');

require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| Points d'entrée navigateur (session + CSRF)
|--------------------------------------------------------------------------
| Toutes les routes appelées par les pages historiques (fetch credentials:
| same-origin + X-CSRF-Token) vivent ici pour hériter du middleware web.
| Les alias `.php` conservent le contrat des fichiers statiques existants.
*/

Route::prefix('api/v1')->group(function (): void {
    // Session et authentification.
    foreach (['/session', '/session.php'] as $path) {
        Route::get($path, [SessionController::class, 'show']);
    }

    foreach (['/auth/login', '/auth/login.php'] as $path) {
        Route::post($path, [SessionController::class, 'login']);
    }

    foreach (['/auth/logout', '/auth/logout.php'] as $path) {
        Route::post($path, [SessionController::class, 'logout'])->middleware('auth');
    }

    foreach (['/auth/me', '/auth/me.php'] as $path) {
        Route::get($path, [SessionController::class, 'me'])->middleware('auth');
    }

    foreach (['/auth/register', '/auth/register.php'] as $path) {
        Route::post($path, [RegistrationController::class, 'register']);
    }

    foreach (['/auth/request-password-reset', '/auth/request-password-reset.php'] as $path) {
        Route::post($path, [RegistrationController::class, 'requestPasswordReset']);
    }

    foreach (['/auth/reset-password', '/auth/reset-password.php'] as $path) {
        Route::post($path, [RegistrationController::class, 'resetPassword']);
    }

    // Lectures métier (le contrôleur vérifie l'accès à chaque vue).
    foreach (['/data', '/data.php'] as $path) {
        Route::get($path, DataController::class);
    }

    // Dépôt public d'une demande de contact (limité par IP, persisté).
    foreach (['/public/contact', '/public/contact.php'] as $path) {
        Route::post($path, [ContactController::class, 'store']);
    }

    // Profil investisseur : nom, langue et mot de passe.
    foreach (['/investor/profile', '/investor/profile.php'] as $path) {
        Route::post($path, [ProfileController::class, 'update'])
            ->middleware(['role:investor', 'investor.activated', 'permission:user.settings.read']);
    }

    foreach (['/investor/phone', '/investor/phone.php'] as $path) {
        Route::post($path, [ProfileController::class, 'setInitialPhone'])
            ->middleware('role:investor');
    }

    foreach (['/investor/change-password', '/investor/change-password.php'] as $path) {
        Route::post($path, [ProfileController::class, 'changePassword'])
            ->middleware(['role:investor', 'investor.activated', 'permission:user.settings.read']);
    }

    // Espace investisseur.
    foreach (['/investor/kyc-submit', '/investor/kyc-submit.php'] as $path) {
        Route::post($path, [KycController::class, 'submit'])
            ->middleware(['role:investor', 'investor.activated', 'permission:user.kyc.submit']);
    }

    foreach (['/investor/activation-payment', '/investor/activation-payment.php'] as $path) {
        Route::post($path, [ActivationPaymentController::class, 'start'])->middleware('role:investor');
    }

    foreach (['/investor/activation-payment-status', '/investor/activation-payment-status.php'] as $path) {
        Route::get($path, [ActivationPaymentController::class, 'status'])->middleware('role:investor');
    }

    // Dépôts généraux : confirmation uniquement par vérification prestataire.
    foreach (['/investor/deposits', '/investor/deposits.php'] as $path) {
        Route::post($path, [DepositController::class, 'start'])
            ->middleware(['role:investor', 'investor.activated']);
    }

    foreach (['/investor/deposits-status', '/investor/deposits-status.php'] as $path) {
        Route::get($path, [DepositController::class, 'status'])
            ->middleware(['role:investor', 'investor.activated']);
    }

    // Retraits : la demande est initiée par l'investisseur, la décision et
    // l'exécution restent du ressort de l'administration.
    foreach (['/investor/withdrawals', '/investor/withdrawals.php'] as $path) {
        Route::post($path, [WithdrawalController::class, 'request'])
            ->middleware(['role:investor', 'investor.activated', 'permission:user.withdrawals.read']);
    }

    // Ordres de bourse : réception côté serveur, aucun prix d'exécution garanti.
    foreach (['/investor/orders', '/investor/orders.php'] as $path) {
        Route::post($path, [OrderController::class, 'place'])
            ->middleware(['role:investor', 'investor.activated', 'permission:user.orders.submit']);
    }

    // Back-office, administration et super-administration.
    foreach (['/admin/financial-operation', '/admin/financial-operation.php'] as $path) {
        Route::post($path, [AdminFinancialController::class, 'execute'])
            ->middleware(['role:admin,super_admin']);
    }

    // Remboursement d'un dépôt d'activation : super-administrateur uniquement.
    foreach (['/admin/activation-refund', '/admin/activation-refund.php'] as $path) {
        Route::post($path, [ActivationRefundController::class, 'refund'])
            ->middleware(['role:super_admin']);
    }

    // Exécutions constatées auprès du courtier : aucune transmission automatique.
    foreach (['/admin/order-execution', '/admin/order-execution.php'] as $path) {
        Route::post($path, [AdminOrderController::class, 'execute'])
            ->middleware(['role:admin,super_admin', 'permission:admin.orders.read']);
    }

    foreach (['/admin/order-cancellation', '/admin/order-cancellation.php'] as $path) {
        Route::post($path, [AdminOrderController::class, 'cancel'])
            ->middleware(['role:admin,super_admin', 'permission:admin.orders.read']);
    }

    foreach (['/admin/order-retransmission', '/admin/order-retransmission.php'] as $path) {
        Route::post($path, [AdminOrderController::class, 'retransmit'])
            ->middleware(['role:admin,super_admin', 'permission:admin.orders.read']);
    }

    foreach (['/admin/withdrawal-request', '/admin/withdrawal-request.php'] as $path) {
        Route::post($path, [WithdrawalController::class, 'book'])
            ->middleware(['role:back_office,admin,super_admin', 'permission:admin.requests.manage']);
    }

    foreach (['/admin/kyc-document', '/admin/kyc-document.php'] as $path) {
        Route::get($path, [KycController::class, 'document'])
            ->middleware(['permission:admin.kyc.review']);
    }

    foreach (['/admin/kyc-decision', '/admin/kyc-decision.php'] as $path) {
        Route::post($path, [KycController::class, 'decide'])
            ->middleware(['permission:admin.kyc.review']);
    }

    foreach (['/admin/withdrawal-decision', '/admin/withdrawal-decision.php'] as $path) {
        Route::post($path, [WithdrawalController::class, 'reject'])
            ->middleware(['role:back_office,admin,super_admin', 'permission:admin.requests.manage']);
    }

    foreach (['/admin/withdrawal-destination', '/admin/withdrawal-destination.php'] as $path) {
        Route::post($path, [WithdrawalController::class, 'destination'])
            ->middleware(['role:back_office,admin,super_admin', 'permission:admin.requests.manage']);
    }

    // Décision et exécution : réservées à l'administration.
    foreach (['/admin/withdrawal-approval', '/admin/withdrawal-approval.php'] as $path) {
        Route::post($path, [WithdrawalController::class, 'approve'])
            ->middleware(['role:admin,super_admin', 'permission:admin.withdrawals.approve']);
    }

    foreach (['/admin/withdrawal-execution', '/admin/withdrawal-execution.php'] as $path) {
        Route::post($path, [WithdrawalController::class, 'execute'])
            ->middleware(['role:admin,super_admin', 'permission:admin.withdrawals.execute']);
    }

    foreach (['/admin/withdrawal-payment', '/admin/withdrawal-payment.php'] as $path) {
        Route::post($path, [WithdrawalController::class, 'paid'])
            ->middleware(['role:admin,super_admin', 'permission:admin.withdrawals.execute']);
    }

    foreach (['/admin/withdrawal-failure', '/admin/withdrawal-failure.php'] as $path) {
        Route::post($path, [WithdrawalController::class, 'fail'])
            ->middleware(['role:admin,super_admin', 'permission:admin.withdrawals.execute']);
    }

    foreach (['/admin/withdrawal-reconciliation', '/admin/withdrawal-reconciliation.php'] as $path) {
        Route::post($path, [WithdrawalController::class, 'reconcile'])
            ->middleware(['role:admin,super_admin', 'permission:admin.withdrawals.execute']);
    }

    // Traitement des demandes de contact (staff).
    foreach (['/admin/contact-status', '/admin/contact-status.php'] as $path) {
        Route::post($path, [ContactAdminController::class, 'status'])
            ->middleware(['role:back_office,admin,super_admin', 'permission:admin.requests.read']);
    }

    foreach (['/super-admin/settings', '/super-admin/settings.php'] as $path) {
        Route::post($path, [SuperAdminController::class, 'updateSetting'])
            ->middleware(['role:super_admin']);
    }

    foreach (['/super-admin/staff', '/super-admin/staff.php'] as $path) {
        Route::post($path, [SuperAdminController::class, 'staff'])
            ->middleware(['role:super_admin']);
    }

    foreach (['/super-admin/permissions', '/super-admin/permissions.php'] as $path) {
        Route::post($path, [SuperAdminController::class, 'permissions'])
            ->middleware(['role:super_admin']);
    }
});

/*
|--------------------------------------------------------------------------
| Portail connecté (React + Inertia)
|--------------------------------------------------------------------------
| Toutes les URL du portail rendent l'application React (aucune page HTML n'est
| servie). Les mêmes contrôles de rôle que les endpoints métier s'appliquent.
*/

Route::middleware(['auth', 'role:investor'])
    ->prefix('investor')
    ->group(function (): void {
        Route::get('/activation', [PortalController::class, 'activation'])
            ->name('investor.activation');

        Route::get('{page}', [PortalController::class, 'show'])
            ->middleware('investor.activated')
            ->where('page', '[a-z-]+')
            ->name('portal.investor');
    });

Route::middleware(['auth', 'role:back_office,admin,super_admin'])
    ->prefix('admin')
    ->group(function (): void {
        Route::get('{page}', [PortalController::class, 'show'])
            ->where('page', '[a-z-]+')
            ->name('portal.admin');
    });

Route::middleware(['auth', 'role:super_admin'])
    ->prefix('super-admin')
    ->group(function (): void {
        Route::get('{page}', [PortalController::class, 'show'])
            ->where('page', '[a-z-]+')
            ->name('portal.super-admin');
    });
