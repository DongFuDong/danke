<?php

use App\Modules\Booking\Controller\BookingLockController;
use App\Modules\Booking\Controller\ReservationController;
use App\Modules\Booking\Controller\ReservationRenewController;
use App\Modules\Booking\Controller\ReservationRescheduleController;
use App\Modules\Booking\Controller\ReservationShareController;
use App\Modules\Booking\Controller\ReservationSlotController;
use App\Modules\Booking\Controller\ReservationStartController;
use App\Modules\Device\Controller\DeviceController;
use App\Modules\Order\Controller\User\OrderController as UserOrderController;
use App\Modules\ShareCenter\Controller\ShareControlController;
use App\Modules\ShareCenter\Controller\ShareLinkController;
use App\Modules\ShareCenter\Controller\ShareVisitorController;
use App\Modules\UserApi\Controller\UserBookingFlowController;
use App\Modules\UserApi\Controller\UserCatalogController;
use App\Modules\UserApi\Controller\UserContentController;
use App\Modules\UserApi\Controller\UserMemberController;
use App\Modules\UserApi\Controller\UserThirdPartyCouponController;
use App\Shared\Support\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::middleware('api')
    ->prefix('api/user')
    ->as('api.user.')
    ->group(function (): void {
        Route::post('/auth/wechat-login', function (\Illuminate\Http\Request $request) {
            $code = trim((string) $request->input('code', 'demo-code'));
            $requiresBindMobile = $code === 'bind-mobile';

            return ApiResponse::success([
                'token' => sprintf('user-token-%s', $code !== '' ? $code : 'demo'),
                'refreshToken' => sprintf('refresh-%s', $code !== '' ? $code : 'demo'),
                'sessionId' => sprintf('session-%s', $code !== '' ? $code : 'demo'),
                'userId' => 1001,
                'mobile' => $requiresBindMobile ? null : '13800000001',
                'requiresBindMobile' => $requiresBindMobile,
                'requires_bind_mobile' => $requiresBindMobile,
                'profile' => [
                    'id' => 1001,
                    'nickname' => 'Demo User',
                    'mobile' => $requiresBindMobile ? null : '13800000001',
                    'requiresBindMobile' => $requiresBindMobile,
                    'couponNum' => 3,
                    'integral' => 120,
                    'balance' => 88.8,
                ],
            ]);
        })->name('auth.wechat-login');

        Route::post('/auth/bind-mobile', function (\Illuminate\Http\Request $request) {
            return ApiResponse::success([
                'token' => 'user-token-bound',
                'refreshToken' => 'refresh-token-bound',
                'sessionId' => 'session-bound',
                'userId' => 1001,
                'mobile' => (string) $request->input('encrypted_data', '13800000001'),
                'requiresBindMobile' => false,
                'requires_bind_mobile' => false,
                'profile' => [
                    'id' => 1001,
                    'nickname' => 'Demo User',
                    'mobile' => '13800000001',
                    'requiresBindMobile' => false,
                    'couponNum' => 3,
                    'integral' => 120,
                    'balance' => 88.8,
                ],
            ]);
        })->name('auth.bind-mobile');

        Route::get('/me', function (\Illuminate\Http\Request $request) {
            if (! $request->bearerToken()) {
                return ApiResponse::error(
                    code: 100001,
                    message: 'unauthorized',
                    status: 401,
                );
            }

            return ApiResponse::success([
                'id' => 1001,
                'nickname' => 'Demo User',
                'mobile' => '13800000001',
                'couponNum' => 3,
                'integral' => 120,
                'balance' => 88.8,
                'requiresBindMobile' => false,
                'requires_bind_mobile' => false,
            ]);
        })->name('me');

        Route::get('/profile', [UserMemberController::class, 'profile'])->name('profile.show');
        Route::put('/profile', [UserMemberController::class, 'updateProfile'])->name('profile.update');
        Route::get('/wallets', [UserMemberController::class, 'walletSummary'])->name('wallets.summary');
        Route::get('/wallet/transactions', [UserMemberController::class, 'walletTransactions'])->name('wallet.transactions');
        Route::get('/recharge-plans', [UserMemberController::class, 'rechargePlans'])->name('recharge-plans.index');
        Route::post('/recharge-orders', [UserMemberController::class, 'createRechargeOrder'])->name('recharge-orders.store');
        Route::get('/recharge-orders', [UserMemberController::class, 'rechargeOrders'])->name('recharge-orders.index');
        Route::get('/benefits', [UserMemberController::class, 'benefits'])->name('benefits.index');
        Route::get('/benefit-orders', [UserMemberController::class, 'benefitOrders'])->name('benefit-orders.index');
        Route::get('/points', [UserMemberController::class, 'pointsAccount'])->name('points.show');
        Route::get('/points/transactions', [UserMemberController::class, 'pointsTransactions'])->name('points.transactions');
        Route::post('/sign-in', [UserMemberController::class, 'signIn'])->name('sign-in.store');
        Route::get('/message', [UserMemberController::class, 'messages'])->name('message.index');
        Route::post('/read', [UserMemberController::class, 'markMessageRead'])->name('message.read');
        Route::post('/clearMessage', [UserMemberController::class, 'clearMessages'])->name('message.clear');
        Route::get('/noRead', [UserMemberController::class, 'unreadMessageSummary'])->name('message.unread');
        Route::get('/contents/overview', [UserContentController::class, 'overview'])->name('contents.overview');
        Route::get('/contents', [UserContentController::class, 'index'])->name('contents.index');
        Route::get('/contents/{contentItemId}', [UserContentController::class, 'show'])
            ->whereNumber('contentItemId')
            ->name('contents.show');

        Route::get('/me/forbidden', function () {
            return ApiResponse::error(
                code: 140301,
                message: 'forbidden',
                status: 403,
            );
        })->name('me.forbidden');

        Route::get('/health', function () {
            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'scope' => 'user',
                    'status' => 'ok',
                ],
                'trace_id' => app('request.trace_id'),
            ]);
        })->name('health');

        Route::prefix('reservations')
            ->as('reservations.')
            ->group(function (): void {
                Route::get('/', [ReservationController::class, 'index'])->name('index');
                Route::post('/', [UserBookingFlowController::class, 'createReservation'])->name('store');
                Route::get('/{reservationNo}', [ReservationController::class, 'show'])->name('show');
                Route::post('/{reservationNo}/cancel', [ReservationController::class, 'cancel'])->name('cancel');
                Route::post('/{reservationNo}/start', [ReservationStartController::class, 'store'])->name('start');
                Route::post('/{reservationNo}/renew-previews', [ReservationRenewController::class, 'preview'])->name('renew.preview');
                Route::post('/{reservationNo}/renewals', [ReservationRenewController::class, 'store'])->name('renew.store');
                Route::post('/{reservationNo}/reschedule-previews', [ReservationRescheduleController::class, 'preview'])->name('reschedule.preview');
                Route::post('/{reservationNo}/reschedules', [ReservationRescheduleController::class, 'store'])->name('reschedule.store');
                Route::get('/{reservationNo}/share-visitors', [ReservationShareController::class, 'index'])->name('share.index');
                Route::post('/{reservationNo}/share-links', [ReservationShareController::class, 'store'])->name('share.store');
                Route::delete('/{reservationNo}/share-visitors/{visitorId}', [ReservationShareController::class, 'destroy'])->name('share.destroy');
            });

        Route::get('/rooms/{roomId}/reservation-slots', [ReservationSlotController::class, 'index'])
            ->name('rooms.reservation-slots');
        Route::get('/rooms/{roomId}/available-slots', [BookingLockController::class, 'availableSlots'])
            ->name('rooms.available-slots');

        Route::prefix('stores')
            ->as('stores.')
            ->group(function (): void {
                Route::get('/', [UserCatalogController::class, 'stores'])->name('index');
                Route::get('/{storeId}', [UserCatalogController::class, 'storeDetail'])->name('show');
                Route::get('/{storeId}/business-hours/validate', [UserCatalogController::class, 'validateBusinessHours'])
                    ->name('business-hours.validate');
                Route::get('/{storeId}/rooms', [UserCatalogController::class, 'rooms'])->name('rooms.index');
                Route::get('/{storeId}/room-categories', [UserCatalogController::class, 'roomCategories'])
                    ->name('room-categories.index');
                Route::get('/{storeId}/package-price-plans', [UserCatalogController::class, 'packagePricePlans'])
                    ->name('package-price-plans.index');
            });

        Route::get('/rooms/{roomId}', [UserCatalogController::class, 'roomDetail'])
            ->name('rooms.show');
        Route::get('/rooms/{roomId}/price-preview', [UserCatalogController::class, 'pricePreview'])
            ->name('rooms.price-preview');

        Route::prefix('bookings')
            ->as('bookings.')
            ->group(function (): void {
                Route::post('/lock', [BookingLockController::class, 'lock'])->name('lock');
                Route::post('/release', [BookingLockController::class, 'release'])->name('release');
            });

        Route::prefix('orders')
            ->as('orders.')
            ->group(function (): void {
                Route::get('/', [UserOrderController::class, 'index'])->name('index');
                Route::post('/', [UserOrderController::class, 'store'])->name('store');
                Route::post('/{orderNo}/cancel', [UserOrderController::class, 'cancel'])->name('cancel');
                Route::get('/{orderNo}/renewals', [UserOrderController::class, 'renewals'])->name('renewals');
                Route::post('/{orderNo}/renewals', [UserOrderController::class, 'createRenewal'])->name('renewals.store');
                Route::get('/{orderNo}/refund-records', [UserOrderController::class, 'refundRecords'])->name('refund-records');
                Route::get('/{orderNo}/event-records', [UserOrderController::class, 'eventRecords'])->name('event-records');
                Route::get('/{orderNo}/share-records', [UserOrderController::class, 'shareRecords'])->name('share-records');
                Route::post('/{orderNo}/open-door', [UserOrderController::class, 'openDoor'])->name('open-door');
                Route::get('/{orderNo}', [UserOrderController::class, 'show'])->name('show');
            });

        Route::prefix('devices')
            ->as('devices.')
            ->group(function (): void {
                Route::get('/rooms/{roomId}', [DeviceController::class, 'listRoomDevices'])->name('rooms.index');
                Route::get('/rooms/{roomId}/status', [DeviceController::class, 'roomDeviceStatus'])->name('rooms.status');
                Route::post('/switch', [DeviceController::class, 'turnDevice'])->name('switch');
            });

        Route::post('/payments', [UserBookingFlowController::class, 'createPayment'])
            ->name('payments.store');

        Route::prefix('third-party-coupons')
            ->as('third-party-coupons.')
            ->group(function (): void {
                Route::post('/precheck', [UserThirdPartyCouponController::class, 'precheck'])->name('precheck');
                Route::post('/verify', [UserThirdPartyCouponController::class, 'precheck'])->name('verify');
                Route::post('/consume-for-reservation', [UserThirdPartyCouponController::class, 'consumeForReservation'])->name('consume-for-reservation');
            });

        Route::prefix('share-links')
            ->as('share-links.')
            ->group(function (): void {
                Route::post('/', [ShareLinkController::class, 'store'])->name('store');
                Route::get('/{shareCode}', [ShareLinkController::class, 'show'])->name('show');
                Route::delete('/{shareCode}', [ShareLinkController::class, 'destroy'])->name('destroy');
            });

        Route::prefix('share-visitors')
            ->as('share-visitors.')
            ->group(function (): void {
                Route::get('/', [ShareVisitorController::class, 'index'])->name('index');
                Route::post('/', [ShareVisitorController::class, 'store'])->name('store');
                Route::delete('/{visitorId}', [ShareVisitorController::class, 'destroy'])->name('destroy');
            });

        Route::post('/share-control/authorize', [ShareControlController::class, 'authorize'])
            ->name('share-control.authorize');
    });
