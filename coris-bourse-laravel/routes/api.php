<?php

use App\Http\Controllers\Api\PaymentCallbackController;
use App\Http\Controllers\Api\StatusController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes sans session
|--------------------------------------------------------------------------
| Uniquement les callbacks fournisseur signés et l'état technique. Aucune
| route de ce fichier ne lit les cookies de session ni le jeton CSRF.
| Laravel préfixe automatiquement ces routes par `/api`.
*/

Route::get('/status', StatusController::class);
Route::get('/status.php', StatusController::class);

foreach (['/v1/payment/saspay-callback', '/v1/payment/saspay-callback.php', '/v1/payments/saspay/callback'] as $path) {
    Route::post($path, [PaymentCallbackController::class, 'saspay'])->middleware('throttle:120,1');
}

foreach (['/v1/payment/saspay-payout-callback', '/v1/payment/saspay-payout-callback.php', '/v1/payments/saspay/payout-callback'] as $path) {
    Route::post($path, [PaymentCallbackController::class, 'saspayPayout'])->middleware('throttle:60,1');
}
