<?php

use App\Modules\AdminConfig\Controller\ConfigPreviewController;
use App\Modules\AdminConfig\Controller\DiscountConfigController;
use App\Modules\AdminConfig\Controller\PriceConfigController;
use App\Modules\AdminConfig\Controller\SettlementConfigController;
use App\Modules\Booking\Controller\AdminBookingController;
use App\Modules\Billing\Controller\BillingController;
use App\Modules\Billing\Controller\BillingMonetaryBreakdownController;
use App\Modules\Content\Controller\AdminContentController;
use App\Modules\DataAnalysis\Controller\AdminAlertController;
use App\Modules\DataAnalysis\Controller\AdminAnalysisController;
use App\Modules\DataAnalysis\Controller\AdminDashboardController;
use App\Modules\Discount\Controller\DiscountRuleController;
use App\Modules\Device\Controller\AdminDeviceOpsController;
use App\Modules\Franchisee\Controller\FranchiseeController;
use App\Modules\MerchantAccount\Controller\MerchantUserController;
use App\Modules\Member\Controller\AdminUserMemberCenterController;
use App\Modules\Merchant\Controller\AdminMerchantCollaborationController;
use App\Modules\MerchantPermission\Controller\PermissionController as MerchantPermissionController;
use App\Modules\Notification\Controller\AdminWechatNotificationLogController;
use App\Modules\Order\Controller\Admin\OrderController as AdminOrderController;
use App\Modules\Payment\Controller\AdminPaymentTroubleshootingController;
use App\Modules\PricingCenter\Controller\AdminPricingController;
use App\Modules\Reconciliation\Controller\AnalysisAlertController;
use App\Modules\Reconciliation\Controller\FinancialReportController;
use App\Modules\Reconciliation\Controller\ReconciliationBatchController;
use App\Modules\Reconciliation\Controller\ReconciliationDifferenceController;
use App\Modules\Room\Controller\AdminRoomController;
use App\Modules\Reconciliation\Controller\SupplementaryReplayController;
use App\Modules\RefundCenter\Controller\AdminRefundController;
use App\Modules\Settlement\Controller\AdminFinanceCenterController;
use App\Modules\Settlement\Controller\AdminWithdrawalController;
use App\Modules\StoreCenter\Controller\AdminStoreController;
use App\Modules\StoreInitialization\Controller\StoreInitializationController;
use App\Modules\StoreInitialization\Controller\StoreTemplateController;
use App\Modules\System\Application\Services\AdminRouteAccessRegistrar;
use App\Modules\System\Controller\AdminAuditController;
use App\Modules\System\Controller\AdminAccountController;
use App\Modules\System\Controller\AdminAuthController;
use App\Modules\System\Controller\AdminPermissionController;
use App\Modules\System\Controller\AdminSystemConfigController;
use App\Modules\System\Domain\Enums\AdminPermissionCode;
use App\Modules\ThirdParty\Coupon\Controller\AdminThirdPartyPlatformController;
use Illuminate\Support\Facades\Route;

AdminRouteAccessRegistrar::register();

Route::middleware('api')
    ->prefix('api/admin')
    ->as('api.admin.')
    ->group(function (): void {
        Route::post('/auth/login', [AdminAuthController::class, 'login'])->name('auth.login');
        Route::get('/me', [AdminAuthController::class, 'me'])
            ->middleware('admin.auth')
            ->name('me');
        Route::get('/permissions/catalog', [AdminPermissionController::class, 'catalog'])
            ->middleware(['admin.auth', 'admin.permission:'.AdminPermissionCode::PAGE_SYSTEM])
            ->name('permissions.catalog');
        Route::prefix('system/admin-accounts')
            ->as('system.admin-accounts.')
            ->middleware(['admin.auth', 'admin.permission:'.AdminPermissionCode::PAGE_SYSTEM])
            ->group(function (): void {
                Route::get('/', [AdminAccountController::class, 'index'])->name('index');
                Route::post('/', [AdminAccountController::class, 'store'])->name('store');
                Route::get('/{accountId}', [AdminAccountController::class, 'show'])->name('show');
                Route::put('/{accountId}', [AdminAccountController::class, 'update'])->name('update');
                Route::delete('/{accountId}', [AdminAccountController::class, 'destroy'])->name('destroy');
                Route::put('/{accountId}/status', [AdminAccountController::class, 'changeStatus'])->name('status');
                Route::post('/{accountId}/reset-password', [AdminAccountController::class, 'resetPassword'])->name('reset-password');
            });
        Route::get('/permissions/probe', [AdminPermissionController::class, 'probe'])
            ->middleware(['admin.auth', 'admin.permission:'.AdminPermissionCode::PAGE_STORE, 'admin.data_scope'])
            ->name('permissions.probe');
        Route::get('/audit/overview', [AdminAuditController::class, 'overview'])
            ->middleware(['admin.auth', 'admin.permission:'.AdminPermissionCode::PAGE_SYSTEM, 'admin.data_scope'])
            ->name('audit.overview');
        Route::get('/audit/logs', [AdminAuditController::class, 'logs'])
            ->middleware(['admin.auth', 'admin.permission:'.AdminPermissionCode::PAGE_SYSTEM, 'admin.data_scope'])
            ->name('audit.logs');
        Route::get('/audit/exceptions', [AdminAuditController::class, 'exceptions'])
            ->middleware(['admin.auth', 'admin.permission:'.AdminPermissionCode::PAGE_SYSTEM, 'admin.data_scope'])
            ->name('audit.exceptions');
        Route::get('/system-config/overview', [AdminSystemConfigController::class, 'overview'])
            ->middleware(['admin.auth', 'admin.permission:'.AdminPermissionCode::PAGE_SYSTEM])
            ->name('system-config.overview');
        Route::get('/system-config/groups/{groupCode}', [AdminSystemConfigController::class, 'showGroup'])
            ->middleware(['admin.auth', 'admin.permission:'.AdminPermissionCode::PAGE_SYSTEM])
            ->name('system-config.groups.show');
        Route::put('/system-config/groups/{groupCode}', [AdminSystemConfigController::class, 'updateGroup'])
            ->middleware(['admin.auth', 'admin.permission:'.AdminPermissionCode::ACTION_ROLE_MANAGE])
            ->name('system-config.groups.update');

        Route::get('/health', function () {
            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'scope' => 'admin',
                    'status' => 'ok',
                ],
                'trace_id' => app('request.trace_id'),
            ]);
        })->name('health');

        Route::middleware(['admin.auth', 'admin.data_scope'])
            ->group(function (): void {
        Route::prefix('store-templates')
            ->as('store-templates.')
            ->group(function (): void {
                Route::get('/', [StoreTemplateController::class, 'index'])->name('index');
                Route::get('/{templateId}', [StoreTemplateController::class, 'show'])->name('show');
            });

        Route::prefix('store-initialization')
            ->as('store-initialization.')
            ->group(function (): void {
                Route::post('/preview', [StoreInitializationController::class, 'preview'])->name('preview');
                Route::post('/jobs', [StoreInitializationController::class, 'create'])->name('jobs.create');
                Route::post('/jobs/{jobId}/retry', [StoreInitializationController::class, 'retry'])->name('jobs.retry');
                Route::get('/jobs/{jobId}/logs', [StoreInitializationController::class, 'logs'])->name('jobs.logs');
            });

        Route::prefix('reservations')
            ->as('reservations.')
            ->group(function (): void {
                Route::get('/', [AdminBookingController::class, 'index'])->name('index');
                Route::get('/stats', [AdminBookingController::class, 'stats'])->name('stats');
                Route::get('/availability/rules', [AdminBookingController::class, 'rules'])->name('availability.rules');
                Route::post('/availability/rules', [AdminBookingController::class, 'storeRule'])->name('availability.rules.store');
                Route::put('/availability/rules/{ruleId}', [AdminBookingController::class, 'updateRule'])
                    ->whereNumber('ruleId')
                    ->name('availability.rules.update');
                Route::post('/availability/probe', [AdminBookingController::class, 'availabilityProbe'])->name('availability.probe');
                Route::get('/availability/alerts', [AdminBookingController::class, 'availabilityAlerts'])->name('availability.alerts');
                Route::get('/transfer-logs', [AdminBookingController::class, 'transferLogs'])->name('transfer-logs');
                Route::get('/{reservationNo}', [AdminBookingController::class, 'show'])
                    ->where('reservationNo', '[A-Za-z0-9\-_]+')
                    ->name('show');
                Route::post('/{reservationNo}/cancel', [AdminBookingController::class, 'cancel'])
                    ->where('reservationNo', '[A-Za-z0-9\-_]+')
                    ->name('cancel');
                Route::get('/{reservationNo}/refund-status', [AdminBookingController::class, 'refundStatus'])
                    ->where('reservationNo', '[A-Za-z0-9\-_]+')
                    ->name('refund-status');
                Route::get('/{reservationNo}/event-logs', [AdminBookingController::class, 'eventLogs'])
                    ->where('reservationNo', '[A-Za-z0-9\-_]+')
                    ->name('event-logs');
                Route::get('/{reservationNo}/payment-refund-logs', [AdminBookingController::class, 'paymentRefundLogs'])
                    ->where('reservationNo', '[A-Za-z0-9\-_]+')
                    ->name('payment-refund-logs');
                Route::get('/{reservationNo}/reschedule-records', [AdminBookingController::class, 'rescheduleRecords'])
                    ->where('reservationNo', '[A-Za-z0-9\-_]+')
                    ->name('reschedule-records');
                Route::get('/{reservationNo}/device-command-records', [AdminBookingController::class, 'deviceCommandRecords'])
                    ->where('reservationNo', '[A-Za-z0-9\-_]+')
                    ->name('device-command-records');
            });

        Route::prefix('orders')
            ->as('orders.')
            ->group(function (): void {
                Route::get('/', [AdminOrderController::class, 'index'])->name('index');
                Route::post('/export-jobs', [AdminOrderController::class, 'createExportJob'])->name('export-jobs.store');
                Route::get('/{orderNo}/renewals', [AdminOrderController::class, 'renewals'])
                    ->where('orderNo', '[A-Za-z0-9\-_]+')
                    ->name('renewals');
                Route::get('/{orderNo}/refund-records', [AdminOrderController::class, 'refundRecords'])
                    ->where('orderNo', '[A-Za-z0-9\-_]+')
                    ->name('refund-records');
                Route::get('/{orderNo}/event-records', [AdminOrderController::class, 'eventRecords'])
                    ->where('orderNo', '[A-Za-z0-9\-_]+')
                    ->name('event-records');
                Route::get('/{orderNo}/device-actions', [AdminOrderController::class, 'deviceActions'])
                    ->where('orderNo', '[A-Za-z0-9\-_]+')
                    ->name('device-actions');
                Route::post('/{orderNo}/refunds', [AdminOrderController::class, 'createRefund'])
                    ->where('orderNo', '[A-Za-z0-9\-_]+')
                    ->name('refunds.store');
                Route::post('/{orderNo}/exception-marks', [AdminOrderController::class, 'markException'])
                    ->where('orderNo', '[A-Za-z0-9\-_]+')
                    ->name('exception-marks.store');
                Route::get('/{orderNo}/share-records', [AdminOrderController::class, 'shareRecords'])
                    ->where('orderNo', '[A-Za-z0-9\-_]+')
                    ->name('share-records');
                Route::get('/{orderNo}', [AdminOrderController::class, 'show'])
                    ->where('orderNo', '[A-Za-z0-9\-_]+')
                    ->name('show');
            });

        Route::prefix('dashboard')
            ->as('dashboard.')
            ->group(function (): void {
                Route::get('/overview', [AdminDashboardController::class, 'overview'])->name('overview');
                Route::get('/revenue-trend', [AdminDashboardController::class, 'revenueTrend'])->name('revenue-trend');
                Route::get('/order-trend', [AdminDashboardController::class, 'orderTrend'])->name('order-trend');
                Route::get('/alerts', [AdminDashboardController::class, 'alerts'])->name('alerts');
            });

        Route::prefix('analysis')
            ->as('analysis.')
            ->group(function (): void {
                Route::get('/overview', [AdminAnalysisController::class, 'overview'])->name('overview');
                Route::get('/health/stores', [AdminAnalysisController::class, 'healthStores'])->name('health.stores');

                Route::prefix('alerts')
                    ->as('alerts.')
                    ->group(function (): void {
                        Route::get('/', [AdminAlertController::class, 'index'])->name('index');
                        Route::get('/{alertId}', [AdminAlertController::class, 'show'])->name('show');
                        Route::post('/{alertId}/status', [AdminAlertController::class, 'updateStatus'])->name('status.update');
                    });
            });

        Route::prefix('franchisees')
            ->as('franchisees.')
            ->group(function (): void {
                Route::get('/', [FranchiseeController::class, 'index'])->name('index');
                Route::post('/', [FranchiseeController::class, 'store'])->name('store');
                Route::get('/{franchiseeId}', [FranchiseeController::class, 'show'])->name('show');
                Route::get('/{franchiseeId}/stores', [FranchiseeController::class, 'stores'])->name('stores');
                Route::get('/{franchiseeId}/finance-summary', [FranchiseeController::class, 'financeSummary'])->name('finance-summary');
                Route::get('/{franchiseeId}/revenue-sharing', [FranchiseeController::class, 'revenueSharing'])->name('revenue-sharing');
                Route::put('/{franchiseeId}/revenue-sharing', [FranchiseeController::class, 'updateRevenueSharing'])->name('revenue-sharing.update');
                Route::get('/{franchiseeId}/operation-logs', [FranchiseeController::class, 'operationLogs'])->name('operation-logs');
                Route::put('/{franchiseeId}', [FranchiseeController::class, 'update'])->name('update');
                Route::put('/{franchiseeId}/status', [FranchiseeController::class, 'changeStatus'])->name('status');
            });

        Route::prefix('merchant-users')
            ->as('merchant-users.')
            ->group(function (): void {
                Route::get('/', [MerchantUserController::class, 'index'])->name('index');
                Route::post('/', [MerchantUserController::class, 'store'])->name('store');
                Route::get('/{merchantUserId}', [MerchantUserController::class, 'show'])->name('show');
                Route::put('/{merchantUserId}', [MerchantUserController::class, 'update'])->name('update');
                Route::delete('/{merchantUserId}', [MerchantUserController::class, 'destroy'])->name('destroy');
                Route::put('/{merchantUserId}/status', [MerchantUserController::class, 'changeStatus'])->name('status');
                Route::post('/{merchantUserId}/reset-password', [MerchantUserController::class, 'resetPassword'])->name('reset-password');
                Route::put('/{merchantUserId}/roles', [MerchantUserController::class, 'bindRoles'])->name('roles');
                Route::put('/{merchantUserId}/store-scope', [MerchantUserController::class, 'bindStoreScope'])->name('store-scope');
            });

        Route::prefix('merchant-collaboration')
            ->as('merchant-collaboration.')
            ->group(function (): void {
                Route::get('/overview', [AdminMerchantCollaborationController::class, 'overview'])->name('overview');
                Route::get('/cleaners', [AdminMerchantCollaborationController::class, 'cleaners'])->name('cleaners.index');
                Route::get('/cleaning-tasks', [AdminMerchantCollaborationController::class, 'cleaningTasks'])->name('cleaning-tasks.index');
                Route::get('/recovery-flows', [AdminMerchantCollaborationController::class, 'recoveryFlows'])->name('recovery-flows.index');
                Route::get('/issues', [AdminMerchantCollaborationController::class, 'issues'])->name('issues.index');
                Route::post('/issues', [AdminMerchantCollaborationController::class, 'createIssue'])->name('issues.store');
                Route::post('/issues/{ticketNo}/follow-up', [AdminMerchantCollaborationController::class, 'followUpIssue'])
                    ->where('ticketNo', '[A-Za-z0-9\-_]+')
                    ->name('issues.follow-up');
                Route::post('/issues/{ticketNo}/resolve', [AdminMerchantCollaborationController::class, 'resolveIssue'])
                    ->where('ticketNo', '[A-Za-z0-9\-_]+')
                    ->name('issues.resolve');
            });

        Route::prefix('content')
            ->as('content.')
            ->group(function (): void {
                Route::get('/overview', [AdminContentController::class, 'overview'])->name('overview');
                Route::get('/', [AdminContentController::class, 'index'])->name('index');
                Route::post('/', [AdminContentController::class, 'store'])->name('store');
                Route::get('/{contentItemId}', [AdminContentController::class, 'show'])
                    ->whereNumber('contentItemId')
                    ->name('show');
                Route::put('/{contentItemId}', [AdminContentController::class, 'update'])
                    ->whereNumber('contentItemId')
                    ->name('update');
                Route::post('/{contentItemId}/publish', [AdminContentController::class, 'publish'])
                    ->whereNumber('contentItemId')
                    ->name('publish');
                Route::get('/{contentItemId}/operation-logs', [AdminContentController::class, 'operationLogs'])
                    ->whereNumber('contentItemId')
                    ->name('operation-logs');
            });

        Route::prefix('merchant-permissions')
            ->as('merchant-permissions.')
            ->group(function (): void {
                Route::get('/', [MerchantPermissionController::class, 'index'])->name('index');
                Route::get('/permissions', [MerchantPermissionController::class, 'permissions'])->name('permissions');
                Route::get('/roles', [MerchantPermissionController::class, 'roles'])->name('roles');
                Route::get('/roles/{roleId}', [MerchantPermissionController::class, 'roleDetail'])->name('roles.show');
                Route::put('/roles/{roleId}', [MerchantPermissionController::class, 'updateRole'])->name('roles.update');
                Route::get('/legacy-map', [MerchantPermissionController::class, 'legacyMap'])->name('legacy-map');
            });

        Route::prefix('users')
            ->as('users.')
            ->group(function (): void {
                Route::get('/', [AdminUserMemberCenterController::class, 'index'])->name('index');
                Route::get('/{userId}', [AdminUserMemberCenterController::class, 'show'])->name('show');
                Route::put('/{userId}/store-profiles/{storeId}', [AdminUserMemberCenterController::class, 'updateStoreProfile'])
                    ->name('store-profiles.update');
                Route::post('/{userId}/access-restrictions', [AdminUserMemberCenterController::class, 'upsertAccessRestriction'])
                    ->name('access-restrictions.store');
            });

        Route::prefix('stores')
            ->as('stores.')
            ->group(function (): void {
                Route::get('/', [AdminStoreController::class, 'index'])->name('index');
                Route::post('/', [AdminStoreController::class, 'store'])->name('store');
                Route::get('/{storeId}/overview-360', [AdminStoreController::class, 'overview360'])->name('overview-360');
                Route::get('/{storeId}', [AdminStoreController::class, 'show'])->name('show');
                Route::put('/{storeId}', [AdminStoreController::class, 'update'])->name('update');
                Route::put('/{storeId}/status', [AdminStoreController::class, 'changeStatus'])->name('status');
                Route::get('/{storeId}/business-hours', [AdminStoreController::class, 'businessHours'])->name('business-hours');
                Route::put('/{storeId}/business-hours', [AdminStoreController::class, 'updateBusinessHours'])->name('business-hours.update');
                Route::get('/{storeId}/feature-flags', [AdminStoreController::class, 'featureFlags'])->name('feature-flags');
                Route::put('/{storeId}/feature-flags', [AdminStoreController::class, 'updateFeatureFlags'])->name('feature-flags.update');
                Route::get('/{storeId}/images', [AdminStoreController::class, 'images'])->name('images');
                Route::put('/{storeId}/images', [AdminStoreController::class, 'updateImages'])->name('images.update');
                Route::get('/{storeId}/wifi', [AdminStoreController::class, 'wifiInfo'])->name('wifi');
                Route::put('/{storeId}/wifi', [AdminStoreController::class, 'updateWifiInfo'])->name('wifi.update');
                Route::get('/{storeId}/third-party-bindings', [AdminStoreController::class, 'thirdPartyBindings'])->name('third-party-bindings');
                Route::put('/{storeId}/third-party-bindings', [AdminStoreController::class, 'updateThirdPartyBindings'])->name('third-party-bindings.update');
                Route::get('/{storeId}/group-buying-settings', [AdminStoreController::class, 'groupBuyingSettings'])->name('group-buying-settings');
                Route::put('/{storeId}/group-buying-settings', [AdminStoreController::class, 'updateGroupBuyingSettings'])->name('group-buying-settings.update');
                Route::get('/{storeId}/group-buying-operations', [AdminStoreController::class, 'groupBuyingOperations'])->name('group-buying-operations');
                Route::post('/{storeId}/group-buying-import-legacy', [AdminStoreController::class, 'importLegacyGroupBuying'])->name('group-buying-import-legacy');
            });

        Route::prefix('rooms')
            ->as('rooms.')
            ->group(function (): void {
                Route::get('/', [AdminRoomController::class, 'index'])->name('index');
                Route::get('/room-types', [AdminRoomController::class, 'roomTypes'])->name('room-types');
                Route::get('/tags', [AdminRoomController::class, 'tags'])->name('tags');
                Route::get('/inspection', [AdminRoomController::class, 'inspection'])->name('inspection');
                Route::post('/', [AdminRoomController::class, 'store'])->name('store');
                Route::put('/', [AdminRoomController::class, 'update'])->name('update-by-payload');
                Route::get('/{roomId}', [AdminRoomController::class, 'show'])->name('show');
                Route::put('/{roomId}', [AdminRoomController::class, 'update'])->name('update');
                Route::post('/{roomId}/state', [AdminRoomController::class, 'changeState'])->name('state');
                Route::get('/{roomId}/state-logs', [AdminRoomController::class, 'stateLogs'])->name('state-logs');
                Route::get('/{roomId}/images', [AdminRoomController::class, 'images'])->name('images');
                Route::put('/{roomId}/images', [AdminRoomController::class, 'updateImages'])->name('images.update');
                Route::get('/{roomId}/device-bindings', [AdminRoomController::class, 'deviceBindings'])->name('device-bindings');
                Route::post('/{roomId}/device-bindings', [AdminRoomController::class, 'bindDevice'])->name('device-bindings.store');
                Route::delete('/{roomId}/device-bindings/{deviceId}', [AdminRoomController::class, 'unbindDevice'])->name('device-bindings.destroy');
                Route::post('/{roomId}/binding-check', [AdminRoomController::class, 'bindingCheck'])->name('binding-check');
            });

        Route::prefix('refunds')
            ->as('refunds.')
            ->group(function (): void {
                Route::get('/', [AdminRefundController::class, 'index'])->name('index');
                Route::post('/{refundNo}/review', [AdminRefundController::class, 'review'])->name('review');
                Route::post('/{refundNo}/manual-succeeded', [AdminRefundController::class, 'markManualSucceeded'])->name('manual-succeeded');
            });

        Route::prefix('payments')
            ->as('payments.')
            ->group(function (): void {
                Route::get('/transactions', [AdminPaymentTroubleshootingController::class, 'transactions'])->name('transactions.index');
                Route::get('/transactions/{paymentTransactionNo}', [AdminPaymentTroubleshootingController::class, 'transactionDetail'])
                    ->where('paymentTransactionNo', '[A-Za-z0-9\-_]+')
                    ->name('transactions.show');
                Route::get('/refunds', [AdminPaymentTroubleshootingController::class, 'refunds'])->name('refunds.index');
                Route::get('/refunds/{refundNo}', [AdminPaymentTroubleshootingController::class, 'refundDetail'])
                    ->where('refundNo', '[A-Za-z0-9\-_]+')
                    ->name('refunds.show');
                Route::get('/callback-logs', [AdminPaymentTroubleshootingController::class, 'callbackLogs'])->name('callback-logs.index');
                Route::get('/diagnostics', [AdminPaymentTroubleshootingController::class, 'diagnostics'])->name('diagnostics.index');
            });

        Route::prefix('finance-center')
            ->as('finance-center.')
            ->group(function (): void {
                Route::get('/overview', [AdminFinanceCenterController::class, 'overview'])->name('overview');
                Route::get('/withdrawals', [AdminFinanceCenterController::class, 'withdrawals'])->name('withdrawals.index');
                Route::get('/settlement-entries', [AdminFinanceCenterController::class, 'settlementEntries'])->name('settlement-entries.index');
                Route::get('/reconciliation', [AdminFinanceCenterController::class, 'reconciliation'])->name('reconciliation.index');
                Route::post('/withdrawals/{requestNo}/approve', [AdminWithdrawalController::class, 'approve'])
                    ->where('requestNo', '[A-Za-z0-9\-_]+')
                    ->name('withdrawals.approve');
                Route::post('/withdrawals/{requestNo}/reject', [AdminWithdrawalController::class, 'reject'])
                    ->where('requestNo', '[A-Za-z0-9\-_]+')
                    ->name('withdrawals.reject');
                Route::post('/withdrawals/{requestNo}/retry-payout', [AdminWithdrawalController::class, 'retryPayout'])
                    ->where('requestNo', '[A-Za-z0-9\-_]+')
                    ->name('withdrawals.retry-payout');
            });

        Route::prefix('devices')
            ->as('devices.')
            ->group(function (): void {
                Route::get('/logs', [AdminDeviceOpsController::class, 'logs'])->name('logs.index');
                Route::get('/alerts/workbench', [AdminDeviceOpsController::class, 'alertWorkbench'])->name('alerts.workbench');
                Route::post('/alerts/{workItemId}/claim', [AdminDeviceOpsController::class, 'claimAlert'])->name('alerts.claim');
                Route::post('/alerts/{workItemId}/ignore', [AdminDeviceOpsController::class, 'ignoreAlert'])->name('alerts.ignore');
                Route::post('/alerts/{workItemId}/close', [AdminDeviceOpsController::class, 'closeAlert'])->name('alerts.close');
                Route::get('/health-dashboard', [AdminDeviceOpsController::class, 'healthDashboard'])->name('health-dashboard');
                Route::get('/health-reports', [AdminDeviceOpsController::class, 'healthReports'])->name('health-reports');
                Route::get('/link-detail', [AdminDeviceOpsController::class, 'linkDetail'])->name('link-detail');
                Route::get('/evidence', [AdminDeviceOpsController::class, 'evidence'])->name('evidence');
                Route::get('/access-records', [AdminDeviceOpsController::class, 'accessRecords'])->name('access-records');
                Route::get('/operation-logs', [AdminDeviceOpsController::class, 'operationLogs'])->name('operation-logs');
                Route::post('/commands/{commandNo}/retry', [AdminDeviceOpsController::class, 'retryCommand'])->name('commands.retry');
                Route::post('/{deviceId}/state-refresh', [AdminDeviceOpsController::class, 'refreshState'])->name('state-refresh');
                Route::post('/monitor/open-stream', [AdminDeviceOpsController::class, 'openMonitorStream'])->name('monitor.open-stream');
                Route::post('/monitor/open-playback', [AdminDeviceOpsController::class, 'openMonitorPlayback'])->name('monitor.open-playback');
                Route::post('/monitor/snapshot', [AdminDeviceOpsController::class, 'captureSnapshot'])->name('monitor.snapshot');
                Route::post('/monitor/highlights', [AdminDeviceOpsController::class, 'createHighlight'])->name('monitor.highlights.store');
                Route::post('/access-records', [AdminDeviceOpsController::class, 'storeAccessRecord'])->name('access-records.store');
                Route::post('/reconciliation/runs', [AdminDeviceOpsController::class, 'runReconciliation'])->name('reconciliation.runs.store');
                Route::get('/reconciliation/runs', [AdminDeviceOpsController::class, 'reconciliationRuns'])->name('reconciliation.runs.index');
            });

        Route::prefix('notifications')
            ->as('notifications.')
            ->group(function (): void {
                Route::get('/wechat-logs', [AdminWechatNotificationLogController::class, 'index'])->name('wechat-logs.index');
            });

        Route::prefix('discount-rules')
            ->as('discount-rules.')
            ->group(function (): void {
                Route::get('/', [DiscountRuleController::class, 'index'])->name('index');
                Route::post('/', [DiscountRuleController::class, 'store'])->name('store');
                Route::get('/overview', [DiscountRuleController::class, 'overview'])->name('overview');
                Route::get('/usage-logs', [DiscountRuleController::class, 'usageLogs'])->name('usage-logs');
                Route::get('/writeoff-logs', [DiscountRuleController::class, 'writeoffLogs'])->name('writeoff-logs');
                Route::get('/anomalies', [DiscountRuleController::class, 'anomalies'])->name('anomalies');
                Route::get('/{templateId}', [DiscountRuleController::class, 'show'])
                    ->whereNumber('templateId')
                    ->name('show');
                Route::put('/{templateId}', [DiscountRuleController::class, 'update'])
                    ->whereNumber('templateId')
                    ->name('update');
            });

        Route::prefix('third-party-platforms')
            ->as('third-party-platforms.')
            ->group(function (): void {
                Route::get('/overview', [AdminThirdPartyPlatformController::class, 'overview'])->name('overview');
                Route::get('/authorizations', [AdminThirdPartyPlatformController::class, 'authorizations'])->name('authorizations');
                Route::get('/store-mappings', [AdminThirdPartyPlatformController::class, 'storeMappings'])->name('store-mappings');
                Route::get('/product-mappings', [AdminThirdPartyPlatformController::class, 'productMappings'])->name('product-mappings');
                Route::get('/writeoff-logs', [AdminThirdPartyPlatformController::class, 'writeoffLogs'])->name('writeoff-logs');
                Route::get('/exceptions', [AdminThirdPartyPlatformController::class, 'exceptions'])->name('exceptions');
                Route::post('/{channel}/refresh-token', [AdminThirdPartyPlatformController::class, 'refreshToken'])->name('refresh-token');
                Route::post('/{channel}/revalidate-mappings', [AdminThirdPartyPlatformController::class, 'revalidateMappings'])->name('revalidate-mappings');
                Route::post('/writeoff-logs/{logNo}/retry', [AdminThirdPartyPlatformController::class, 'retryWriteoff'])->name('writeoff-logs.retry');
            });

        Route::prefix('billing')
            ->as('billing.')
            ->group(function (): void {
                Route::get('/snapshots/{snapshotId}', [BillingController::class, 'showSnapshot'])->name('snapshots.show');
                Route::post('/snapshots/{snapshotId}/replay', [BillingController::class, 'replaySnapshot'])->name('snapshots.replay');
                Route::get('/snapshots/{snapshotId}/audit-explanation', [BillingController::class, 'auditExplanation'])->name('snapshots.audit-explanation');
                Route::get('/anomalies/{snapshotId}', [BillingController::class, 'showAnomaly'])->name('anomalies.show');
                Route::get('/orders/{orderNo}/monetary-breakdown', [BillingMonetaryBreakdownController::class, 'order'])->name('orders.monetary-breakdown');
                Route::get('/renewals/{renewalNo}/monetary-breakdown', [BillingMonetaryBreakdownController::class, 'renewal'])->name('renewals.monetary-breakdown');
                Route::get('/refunds/{refundNo}/monetary-breakdown', [BillingMonetaryBreakdownController::class, 'refund'])->name('refunds.monetary-breakdown');
                Route::get('/settlements/{entryNo}/monetary-breakdown', [BillingMonetaryBreakdownController::class, 'settlement'])->name('settlements.monetary-breakdown');
            });

        Route::prefix('pricing-center')
            ->as('pricing-center.')
            ->group(function (): void {
                Route::get('/rules', [AdminPricingController::class, 'index'])->name('rules.index');
                Route::post('/rules', [AdminPricingController::class, 'store'])->name('rules.store');
                Route::get('/rules/{ruleId}', [AdminPricingController::class, 'show'])->name('rules.show');
                Route::put('/rules/{ruleId}', [AdminPricingController::class, 'update'])->name('rules.update');
                Route::post('/rules/{ruleId}/publish', [AdminPricingController::class, 'publish'])->name('rules.publish');
                Route::post('/validate', [AdminPricingController::class, 'validateRules'])->name('validate');
                Route::post('/preview', [AdminPricingController::class, 'preview'])->name('preview');
            });

        Route::prefix('config-center')
            ->as('config-center.')
            ->group(function (): void {
                Route::prefix('prices')
                    ->as('prices.')
                    ->group(function (): void {
                        Route::get('/', [PriceConfigController::class, 'index'])->name('index');
                        Route::post('/', [PriceConfigController::class, 'store'])->name('store');
                        Route::get('/current', [PriceConfigController::class, 'current'])->name('current');
                    });

                Route::prefix('discounts')
                    ->as('discounts.')
                    ->group(function (): void {
                        Route::get('/', [DiscountConfigController::class, 'index'])->name('index');
                        Route::post('/', [DiscountConfigController::class, 'store'])->name('store');
                        Route::get('/current', [DiscountConfigController::class, 'current'])->name('current');
                    });

                Route::prefix('settlements')
                    ->as('settlements.')
                    ->group(function (): void {
                        Route::get('/', [SettlementConfigController::class, 'index'])->name('index');
                        Route::post('/', [SettlementConfigController::class, 'store'])->name('store');
                        Route::get('/current', [SettlementConfigController::class, 'current'])->name('current');
                    });

                Route::post('/preview', [ConfigPreviewController::class, 'preview'])->name('preview');
            });

        Route::prefix('reconciliation')
            ->as('reconciliation.')
            ->group(function (): void {
                Route::prefix('batches')
                    ->as('batches.')
                    ->group(function (): void {
                        Route::get('/', [ReconciliationBatchController::class, 'index'])->name('index');
                        Route::get('/{batchNo}', [ReconciliationBatchController::class, 'show'])
                            ->where('batchNo', '[A-Za-z0-9\-_]+')
                            ->name('show');
                    });

                Route::prefix('differences')
                    ->as('differences.')
                    ->group(function (): void {
                        Route::get('/', [ReconciliationDifferenceController::class, 'index'])->name('index');
                        Route::get('/{differenceNo}', [ReconciliationDifferenceController::class, 'show'])
                            ->where('differenceNo', '[A-Za-z0-9\-_]+')
                            ->name('show');
                        Route::post('/{differenceNo}/resolve', [ReconciliationDifferenceController::class, 'resolve'])
                            ->where('differenceNo', '[A-Za-z0-9\-_]+')
                            ->name('resolve');
                    });

                Route::get('/dashboard', [FinancialReportController::class, 'dashboard'])->name('dashboard');
                Route::get('/funnel', [FinancialReportController::class, 'funnel'])->name('funnel');
                Route::get('/alerts', [AnalysisAlertController::class, 'index'])->name('alerts.index');
                Route::post('/supplementary-replays', [SupplementaryReplayController::class, 'replay'])
                    ->name('supplementary-replays.store');
            });
            });
    });
