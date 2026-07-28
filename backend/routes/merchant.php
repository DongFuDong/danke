<?php

use App\Http\Middleware\CurrentStoreMiddleware;
use App\Modules\Device\Controller\DeviceController;
use App\Modules\MerchantAccount\Controller\MerchantAuthController;
use App\Modules\MerchantAccount\Controller\MerchantUserController;
use App\Modules\MerchantCleaning\Controller\MerchantCleaningController;
use App\Modules\MerchantCollab\Controller\MerchantCollabController;
use App\Modules\MerchantFinance\Controller\MerchantFinanceController;
use App\Modules\MerchantFinance\Controller\MerchantWithdrawalRequestController;
use App\Modules\MerchantOps\Controller\MerchantRoomOpsController;
use App\Modules\MerchantPermission\Controller\MerchantContextController;
use App\Modules\MerchantPermission\Controller\MerchantMenuController;
use App\Modules\MerchantPermission\Controller\PermissionController;
use App\Modules\MerchantStatistic\Controller\MerchantStatisticController;
use App\Modules\MerchantStore\Controller\MerchantPricingController;
use App\Modules\MerchantStore\Controller\MerchantStoreConfigController;
use App\Modules\OrderCenter\Controller\Merchant\MerchantOrderActionController;
use App\Modules\OrderCenter\Controller\Merchant\OrderController as MerchantOrderController;
use App\Modules\RefundCenter\Controller\MerchantRefundController;
use App\Modules\StoreCenter\Controller\MerchantStoreController;
use App\Shared\Support\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::middleware('api')
    ->prefix('api/merchant')
    ->as('api.merchant.')
    ->group(function (): void {
        Route::get('/health', function () {
            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'scope' => 'merchant',
                    'status' => 'ok',
                ],
                'trace_id' => app('request.trace_id'),
            ]);
        })->name('health');

        Route::prefix('auth')
            ->as('auth.')
            ->group(function (): void {
                Route::get('/account-options', [MerchantAuthController::class, 'accountOptions'])->name('account-options');
                Route::post('/login', [MerchantAuthController::class, 'login'])->name('login');
                Route::post('/bind-wechat', [MerchantAuthController::class, 'bindWechat'])->name('bind-wechat');
                Route::post('/logout', [MerchantAuthController::class, 'logout'])->name('logout');
            });

        Route::get('/me/context', [MerchantContextController::class, 'context'])->name('me.context');
        Route::get('/me/permissions', [MerchantContextController::class, 'permissions'])->name('me.permissions');
        Route::get('/me/menus', [MerchantContextController::class, 'menus'])->name('me.menus');
        Route::get('/me/forbidden', function () {
            return ApiResponse::error(
                code: 140301,
                message: 'forbidden',
                status: 403,
            );
        })->name('me.forbidden');
        Route::get('/current-store', [MerchantContextController::class, 'currentStore'])->name('current-store');

        Route::get('/debug/boom', function (): never {
            throw new \RuntimeException('merchant boom for Stage A probe');
        })->name('debug.boom');

        Route::prefix('merchant-users')
            ->as('merchant-users.')
            ->group(function (): void {
                Route::get('/', [MerchantUserController::class, 'index'])->name('index');
                Route::get('/{merchantUserId}', [MerchantUserController::class, 'show'])->name('show');
            });

        Route::prefix('stores')
            ->as('stores.')
            ->middleware(CurrentStoreMiddleware::class)
            ->group(function (): void {
                Route::get('/', [MerchantStoreController::class, 'index'])->name('index');
                Route::get('/{storeId}/dashboard', [MerchantStoreController::class, 'dashboard'])->name('dashboard');
                Route::get('/{storeId}/room-categories', [MerchantStoreController::class, 'roomCategories'])->name('room-categories');
                Route::get('/{storeId}/rooms', [MerchantStoreController::class, 'rooms'])->name('rooms');
                Route::get('/{storeId}', [MerchantStoreController::class, 'show'])->name('show');
                Route::patch('/{storeId}', [MerchantStoreConfigController::class, 'update'])->name('update');
                Route::get('/{storeId}/media', [MerchantStoreConfigController::class, 'media'])->name('media');
                Route::put('/{storeId}/media', [MerchantStoreConfigController::class, 'updateMedia'])->name('media.update');
                Route::get('/{storeId}/business-hours', [MerchantStoreConfigController::class, 'businessHours'])->name('business-hours');
                Route::put('/{storeId}/business-hours', [MerchantStoreConfigController::class, 'updateBusinessHours'])->name('business-hours.update');
                Route::get('/{storeId}/business-hours/validate', [MerchantStoreConfigController::class, 'validateBusinessHours'])->name('business-hours.validate');
                Route::get('/{storeId}/package-price-plans', [MerchantPricingController::class, 'packagePricePlans'])->name('package-price-plans');
                Route::put('/{storeId}/package-price-plans', [MerchantPricingController::class, 'updatePackagePricePlans'])->name('package-price-plans.update');
            });

        Route::prefix('room-categories')
            ->as('room-categories.')
            ->middleware(CurrentStoreMiddleware::class)
            ->group(function (): void {
                Route::get('/{categoryId}/segment-price-rules', [MerchantPricingController::class, 'segmentPriceRules'])->name('segment-price-rules');
                Route::put('/{categoryId}/segment-price-rules', [MerchantPricingController::class, 'updateSegmentPriceRules'])->name('segment-price-rules.update');
            });

        Route::prefix('permissions')
            ->as('permissions.')
            ->group(function (): void {
                Route::get('/', [PermissionController::class, 'index'])->name('index');
                Route::get('/legacy-map', [PermissionController::class, 'legacyMap'])->name('legacy-map');
            });

        Route::get('/menus/tree', [MerchantMenuController::class, 'tree'])
            ->name('menus.tree');

        Route::prefix('orders')
            ->as('orders.')
            ->group(function (): void {
                Route::get('/', [MerchantOrderController::class, 'index'])->name('index');
                Route::post('/manual-start', [MerchantOrderActionController::class, 'manualStart'])->name('manual-start');
                Route::get('/{orderNo}', [MerchantOrderController::class, 'show'])->name('show');
                Route::get('/{orderNo}/renewals', [MerchantOrderController::class, 'renewals'])->name('renewals');
                Route::get('/{orderNo}/refund-records', [MerchantOrderController::class, 'refundRecords'])->name('refund-records');
                Route::get('/{orderNo}/event-records', [MerchantOrderController::class, 'eventRecords'])->name('event-records');
                Route::get('/{orderNo}/share-records', [MerchantOrderController::class, 'shareRecords'])->name('share-records');
                Route::post('/{orderNo}/renewals', [MerchantOrderActionController::class, 'renew'])->name('renewals.store');
                Route::post('/{orderNo}/finish', [MerchantOrderActionController::class, 'finish'])->name('finish');
                Route::post('/{orderNo}/open-door', [MerchantOrderActionController::class, 'openDoor'])->name('open-door');
                Route::post('/{orderNo}/room-changes', [MerchantOrderActionController::class, 'changeRoom'])->name('room-changes.store');
                Route::post('/{orderNo}/refund-requests', [MerchantRefundController::class, 'store'])->name('refund-requests.store');
                Route::post('/{orderNo}/cancel-reservation', [MerchantOrderActionController::class, 'cancelReservation'])->name('cancel-reservation');
                Route::post('/{orderNo}/refunds', [MerchantRefundController::class, 'store'])->name('refunds.store');
            });

        Route::prefix('rooms')
            ->as('rooms.')
            ->group(function (): void {
                Route::get('/{roomId}', [MerchantRoomOpsController::class, 'show'])->name('show');
                Route::post('/{roomId}/state-transitions', [MerchantRoomOpsController::class, 'transition'])->name('state-transitions.store');
            });

        Route::prefix('devices')
            ->as('devices.')
            ->group(function (): void {
                Route::get('/stores/{storeId}', [DeviceController::class, 'listStoreDevices'])->name('stores.index');
                Route::get('/rooms/{roomId}', [DeviceController::class, 'listRoomDevices'])->name('rooms.index');
                Route::get('/rooms/{roomId}/status', [DeviceController::class, 'roomDeviceStatus'])->name('rooms.status');
                Route::post('/open-door', [DeviceController::class, 'openDoor'])->name('open-door');
                Route::post('/switch', [DeviceController::class, 'turnDevice'])->name('switch');
                Route::get('/public-types', [DeviceController::class, 'getPublicDeviceTypes'])->name('public-types');
                Route::get('/{deviceId}/detail', [DeviceController::class, 'getPublicDeviceEditDetail'])->name('detail');
                Route::post('/public/save', [DeviceController::class, 'pubDeviceEditSave'])->name('public.save');
                Route::post('/access/save', [DeviceController::class, 'accessControlEditSave'])->name('access.save');
                Route::post('/video/save', [DeviceController::class, 'videoEditSave'])->name('video.save');
                Route::post('/monitor/save', [DeviceController::class, 'monitorEditSave'])->name('monitor.save');
                Route::post('/monitor/play-url', [DeviceController::class, 'getMonitorPlayUrl'])->name('monitor.play-url');
                Route::get('/monitor/stream-token', [DeviceController::class, 'getEzvizStreamToken'])->name('monitor.stream-token');
            });

        Route::prefix('finance')
            ->as('finance.')
            ->middleware(CurrentStoreMiddleware::class)
            ->group(function (): void {
                Route::get('/wallet-summary', [MerchantFinanceController::class, 'walletSummary'])->name('wallet-summary');
                Route::get('/ledger', [MerchantFinanceController::class, 'ledger'])->name('ledger');
                Route::get('/withdraw-requests', [MerchantFinanceController::class, 'withdrawRequests'])->name('withdraw-requests');
            });

        Route::post('/withdraw-requests', [MerchantWithdrawalRequestController::class, 'store'])
            ->middleware(CurrentStoreMiddleware::class)
            ->name('withdraw-requests.store');

        Route::prefix('cleaning')
            ->as('cleaning.')
            ->middleware(CurrentStoreMiddleware::class)
            ->group(function (): void {
                Route::get('/tasks', [MerchantCleaningController::class, 'tasks'])->name('tasks');
                Route::get('/tasks/{id}', [MerchantCleaningController::class, 'detail'])->name('tasks.show');
                Route::post('/tasks/{id}/start', [MerchantCleaningController::class, 'start'])->name('tasks.start');
                Route::post('/tasks/{id}/finish', [MerchantCleaningController::class, 'finish'])->name('tasks.finish');
                Route::post('/tasks/{id}/device-actions', [MerchantCleaningController::class, 'deviceActions'])->name('tasks.device-actions');
            });

        Route::prefix('collab')
            ->as('collab.')
            ->middleware(CurrentStoreMiddleware::class)
            ->group(function (): void {
                Route::get('/staff', [MerchantCollabController::class, 'staff'])->name('staff');
                Route::get('/visitors', [MerchantCollabController::class, 'visitors'])->name('visitors');
                Route::get('/visitors/{id}', [MerchantCollabController::class, 'visitorDetail'])->name('visitors.show');
                Route::put('/visitors/{id}', [MerchantCollabController::class, 'updateVisitor'])->name('visitors.update');
                Route::get('/reminders', [MerchantCollabController::class, 'reminders'])->name('reminders');
                Route::put('/reminders', [MerchantCollabController::class, 'updateReminders'])->name('reminders.update');
            });

        Route::prefix('statistics')
            ->as('statistics.')
            ->middleware(CurrentStoreMiddleware::class)
            ->group(function (): void {
                Route::get('/index-totals', [MerchantStatisticController::class, 'indexTotals'])->name('index-totals');
                Route::get('/report-daily', [MerchantStatisticController::class, 'reportDaily'])->name('report-daily');
                Route::get('/report-daily-detail-summary', [MerchantStatisticController::class, 'reportDailyDetailSummary'])->name('report-daily-detail-summary');
                Route::get('/report-daily-detail-room-summary', [MerchantStatisticController::class, 'reportDailyDetailRoomSummary'])->name('report-daily-detail-room-summary');
            });
    });
