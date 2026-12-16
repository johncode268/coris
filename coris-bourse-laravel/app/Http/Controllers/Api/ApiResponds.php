<?php

namespace App\Http\Controllers\Api;

use App\Services\ActivationRefundException;
use App\Services\AdminFinancialServiceException;
use App\Services\ContactServiceException;
use App\Services\KycServiceException;
use App\Services\OrderServiceException;
use App\Services\PaymentServiceException;
use App\Services\ProfileServiceException;
use App\Services\WithdrawalServiceException;
use Illuminate\Http\JsonResponse;
use Throwable;

trait ApiResponds
{
    protected function errorFrom(Throwable $error): ?JsonResponse
    {
        if ($error instanceof PaymentServiceException
            || $error instanceof KycServiceException
            || $error instanceof WithdrawalServiceException
            || $error instanceof OrderServiceException
            || $error instanceof AdminFinancialServiceException
            || $error instanceof ActivationRefundException
            || $error instanceof ProfileServiceException
            || $error instanceof ContactServiceException) {
            return response()->json([
                'error' => $error->errorCode,
                'message' => $error->getMessage(),
            ], $error->httpStatus);
        }

        return null;
    }
}
