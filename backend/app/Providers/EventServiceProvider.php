<?php

declare(strict_types=1);

namespace App\Providers;

use App\Modules\Device\Application\Listeners\DispatchDeviceCommandJobListener;
use App\Modules\Device\Application\Listeners\DeviceOpsLogSubscriber;
use App\Modules\Device\Application\Listeners\DispatchOrderStartedDeviceCommandsListener;
use App\Modules\Device\Domain\Events\DeviceCommandRequested;
use App\Modules\Notification\Application\Listeners\SendMerchantOrderCompletedNotificationListener;
use App\Modules\Notification\Application\Listeners\SendMerchantOrderCreatedNotificationListener;
use App\Modules\Notification\Application\Listeners\SendMerchantOrderStartedNotificationListener;
use App\Modules\Notification\Application\Listeners\SendUserBookingNearStartNotificationListener;
use App\Modules\Notification\Application\Listeners\SendUserBookingStartDayNotificationListener;
use App\Modules\Notification\Application\Listeners\SendUserOrderCreatedNotificationListener;
use App\Modules\SceneCenter\Application\Listeners\ResolveSceneBusinessEventListener;
use App\Modules\Booking\Domain\Events\BookingCancelled;
use App\Modules\Booking\Domain\Events\BookingExpired;
use App\Modules\Booking\Domain\Events\BookingNearStart;
use App\Modules\Booking\Domain\Events\BookingStartDue;
use App\Modules\Order\Application\Listeners\DispatchReportDailyRecordListener;
use App\Modules\Order\Domain\Events\OrderCompleted;
use App\Modules\Order\Domain\Events\OrderFinishConfirmed;
use App\Modules\Order\Domain\Events\OrderPaid;
use App\Modules\Order\Domain\Events\OrderRenewed;
use App\Modules\Order\Domain\Events\OrderRoomChanged;
use App\Modules\Order\Domain\Events\OrderStarted;
use App\Modules\Room\Application\Listeners\SyncRoomStateWhenOrderCompletedListener;
use App\Modules\Room\Application\Listeners\SyncRoomStateWhenOrderPaidListener;
use App\Modules\Room\Application\Listeners\SyncRoomStateWhenOrderStartedListener;
use App\Modules\Room\Domain\Events\CleaningFinished;
use App\Modules\Room\Domain\Events\CleaningStarted;
use App\Modules\ThirdParty\Coupon\Application\Listeners\DispatchBenefitGrantForThirdPartyCouponListener;
use App\Modules\ThirdParty\Coupon\Domain\Events\ThirdPartyCouponConsumed;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, list<class-string>>
     */
    protected $listen = [
        OrderPaid::class => [
            SyncRoomStateWhenOrderPaidListener::class,
            SendUserOrderCreatedNotificationListener::class,
            SendMerchantOrderCreatedNotificationListener::class,
        ],
        OrderStarted::class => [
            SyncRoomStateWhenOrderStartedListener::class,
            DispatchOrderStartedDeviceCommandsListener::class,
            ResolveSceneBusinessEventListener::class,
            SendMerchantOrderStartedNotificationListener::class,
        ],
        OrderCompleted::class => [
            DispatchReportDailyRecordListener::class,
            SyncRoomStateWhenOrderCompletedListener::class,
            ResolveSceneBusinessEventListener::class,
            SendMerchantOrderCompletedNotificationListener::class,
        ],
        OrderFinishConfirmed::class => [
            ResolveSceneBusinessEventListener::class,
        ],
        OrderRenewed::class => [
            ResolveSceneBusinessEventListener::class,
        ],
        OrderRoomChanged::class => [
            ResolveSceneBusinessEventListener::class,
        ],
        BookingNearStart::class => [
            ResolveSceneBusinessEventListener::class,
            SendUserBookingNearStartNotificationListener::class,
        ],
        BookingStartDue::class => [
            ResolveSceneBusinessEventListener::class,
            SendUserBookingStartDayNotificationListener::class,
        ],
        BookingCancelled::class => [
            ResolveSceneBusinessEventListener::class,
        ],
        BookingExpired::class => [
            ResolveSceneBusinessEventListener::class,
        ],
        CleaningStarted::class => [
            ResolveSceneBusinessEventListener::class,
        ],
        CleaningFinished::class => [
            ResolveSceneBusinessEventListener::class,
        ],
        DeviceCommandRequested::class => [
            DispatchDeviceCommandJobListener::class,
        ],
        ThirdPartyCouponConsumed::class => [
            DispatchBenefitGrantForThirdPartyCouponListener::class,
        ],
    ];

    /**
     * @var list<class-string>
     */
    protected $subscribe = [
        DeviceOpsLogSubscriber::class,
    ];
}
