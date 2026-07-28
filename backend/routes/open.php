<?php

use App\Modules\Billing\Controller\BillingController;
use App\Shared\Http\Controllers\HealthCheckController;
use Illuminate\Support\Facades\Route;

Route::middleware('api')
    ->prefix('api/open')
    ->as('api.open.')
    ->group(function (): void {
        Route::get('/health', HealthCheckController::class)->name('health');

        Route::prefix('billing')
            ->as('billing.')
            ->group(function (): void {
                Route::get('/overview', [BillingController::class, 'overview'])->name('overview');
                Route::post('/preview', [BillingController::class, 'preview'])->name('preview');
                Route::post('/quotes/pre-order', [BillingController::class, 'preOrderQuote'])->name('quotes.pre-order');
                Route::post('/quotes/booking', [BillingController::class, 'bookingQuote'])->name('quotes.booking');
                Route::post('/quotes/renewal', [BillingController::class, 'renewalQuote'])->name('quotes.renewal');
            });
    });
