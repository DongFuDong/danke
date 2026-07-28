<?php

use App\Modules\PaymentCenter\Controller\PaymentCallbackController;
use Illuminate\Support\Facades\Route;

Route::middleware('api')
    ->prefix('api/callback')
    ->as('api.callback.')
    ->group(function (): void {
        Route::post('/health', function () {
            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'scope' => 'callback',
                    'status' => 'accepted',
                ],
                'trace_id' => app('request.trace_id'),
            ], 202);
        })->name('health');

        Route::post('/payments/{channel}', [PaymentCallbackController::class, 'ingress'])
            ->name('payments.ingress');
        Route::post('/notify/{channel}', [PaymentCallbackController::class, 'bridgeNotify'])
            ->name('legacy.notify');
        Route::post('/notifyfy/{channel}', [PaymentCallbackController::class, 'bridgeNotifyfy'])
            ->name('legacy.notifyfy');
    });
