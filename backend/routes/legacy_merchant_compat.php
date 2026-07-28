<?php

use App\Modules\MerchantOps\Controller\LegacyMerchantCompatController;
use Illuminate\Support\Facades\Route;

Route::middleware('api')->group(function (): void {
    Route::prefix('api/v1/Cleaning')->group(function (): void {
        Route::post('/index', [LegacyMerchantCompatController::class, 'cleaningIndex']);
        Route::post('/startCleaning', [LegacyMerchantCompatController::class, 'cleaningStart']);
        Route::post('/finishCleaning', [LegacyMerchantCompatController::class, 'cleaningFinish']);
        Route::post('/turnDevice', [LegacyMerchantCompatController::class, 'cleaningTurnDevice']);
        Route::post('/editStatus', [LegacyMerchantCompatController::class, 'cleaningIndex']);
    });

    Route::post('/api/alliance/getCleanIngDetails', [LegacyMerchantCompatController::class, 'cleaningDetail']);
    Route::get('/api/alliance/deviceStatusByCarport', [LegacyMerchantCompatController::class, 'roomDeviceStatus']);
    Route::post('/api/index/getDevicesByCarport', [LegacyMerchantCompatController::class, 'roomDevices']);
    Route::post('/api/alliance/turnDeviceByCarport', [LegacyMerchantCompatController::class, 'turnDevice']);
    Route::post('/api/alliance/turnDeviceByStore', [LegacyMerchantCompatController::class, 'turnDevice']);
    Route::post('/api/alliance/irCmdByCarport', [LegacyMerchantCompatController::class, 'projectorCommand']);

    Route::post('/api/store/deviceList', [LegacyMerchantCompatController::class, 'storeDeviceList']);
    Route::post('/api/store/openDoor', [LegacyMerchantCompatController::class, 'openDoor']);
    Route::post('/api/store/rebootDoor', [LegacyMerchantCompatController::class, 'rebootDoor']);

    Route::post('/api/device/getDeivceList', [LegacyMerchantCompatController::class, 'storeDeviceList']);
    Route::post('/api/device/turnDevice', [LegacyMerchantCompatController::class, 'turnDevice']);
});
