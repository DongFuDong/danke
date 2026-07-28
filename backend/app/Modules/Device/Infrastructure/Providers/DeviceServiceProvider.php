<?php

declare(strict_types=1);

namespace App\Modules\Device\Infrastructure\Providers;

use App\Modules\Device\Domain\Contracts\DeviceBindingRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceCapabilityRepositoryInterface;
use App\Modules\Device\Domain\Contracts\CommandCorrelationRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceAlertRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceCommandLogRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceCommandRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceConfigRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceMessageParserInterface;
use App\Modules\Device\Domain\Contracts\MqttClientInterface;
use App\Modules\Device\Domain\Contracts\DeviceProtocolAdapterInterface;
use App\Modules\Device\Domain\Contracts\DeviceReceiptRepositoryInterface;
use App\Modules\Device\Domain\Gateways\DeviceGatewayInterface;
use App\Modules\Device\Domain\Contracts\DeviceGatewayRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceLogRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceStateRepositoryInterface;
use App\Modules\Device\Domain\Contracts\DeviceStateSnapshotRepositoryInterface;
use App\Modules\Device\Application\Adapters\AirconCompanionAdapter;
use App\Modules\Device\Application\Adapters\CupboardAdapter;
use App\Modules\Device\Application\Adapters\DoorAccessAdapter;
use App\Modules\Device\Application\Adapters\K500Adapter;
use App\Modules\Device\Application\Adapters\LegacyCoordinatorAdapter;
use App\Modules\Device\Application\Adapters\MonitorAdapter;
use App\Modules\Device\Application\Parsers\K500MessageParser;
use App\Modules\Device\Application\Parsers\LegacyCoordinatorMessageParser;
use App\Modules\Device\Application\Parsers\LowPowerLockMessageParser;
use App\Modules\Device\Application\Projectors\DeviceStateProjector;
use App\Modules\Device\Application\Projectors\DeviceOpsLogProjector;
use App\Modules\Device\Application\Services\DeviceAckHandler;
use App\Modules\Device\Application\Services\DeviceAckIngress;
use App\Modules\Device\Application\Services\DeviceAlertWorkbenchService;
use App\Modules\Device\Application\Services\DeviceCommandLogService;
use App\Modules\Device\Application\Services\DeviceHealthDashboardService;
use App\Modules\Device\Application\Services\DeviceAssetService;
use App\Modules\Device\Application\Services\DeviceMerchantUserService;
use App\Modules\Device\Application\Services\DeviceStateSnapshotService;
use App\Modules\Device\Application\Services\DeviceLogQueryService;
use App\Modules\Device\Application\Services\DeviceMonitorPortalService;
use App\Modules\Device\Application\Services\DeviceOpsService;
use App\Modules\Device\Application\Services\DeviceReconciliationService;
use App\Modules\Device\Application\Support\DeviceMessageParserRegistry;
use App\Modules\Device\Application\Support\AdapterResolver;
use App\Modules\Device\Infrastructure\Repositories\EloquentCommandCorrelationRepository;
use App\Modules\Device\Infrastructure\Repositories\EloquentDeviceAlertRepository;
use App\Modules\Device\Infrastructure\Repositories\EloquentDeviceLogRepository;
use App\Modules\Device\Infrastructure\Repositories\EloquentDeviceReceiptRepository;
use App\Modules\Device\Infrastructure\Repositories\EloquentDeviceStateSnapshotRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryCommandCorrelationRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceAlertRepository;
use App\Modules\Device\Infrastructure\Gateways\FakeDeviceGateway;
use App\Modules\Device\Infrastructure\Gateways\K500DeviceGateway;
use App\Modules\Device\Infrastructure\Gateways\MqttDeviceGateway;
use App\Modules\Device\Infrastructure\Mqtt\FakeMqttClient;
use App\Modules\Device\Infrastructure\Mqtt\NullMqttClient;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceBindingRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceCapabilityRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceCommandRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceConfigRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceGatewayRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceLogRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceReceiptRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceStateSnapshotRepository;
use App\Modules\Device\Infrastructure\Repositories\InMemoryDeviceStateRepository;
use App\Modules\Device\Infrastructure\Repositories\EloquentDeviceCommandLogRepository;
use App\Modules\Device\Infrastructure\Repositories\EloquentDeviceCommandRepository;
use App\Modules\Device\Infrastructure\Repositories\EloquentDeviceBindingRepository;
use App\Modules\Device\Infrastructure\Repositories\EloquentDeviceProtocolRepository;
use App\Modules\Device\Infrastructure\Repositories\EloquentDeviceRepository;
use App\Modules\Device\Infrastructure\Repositories\EloquentDeviceStatusLogRepository;
use App\Modules\Device\Controller\AdminDeviceAssetController;
use App\Modules\Device\Controller\DeviceReceiptCallbackController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class DeviceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MqttDeviceGateway::class);
        $this->app->singleton(K500DeviceGateway::class);
        $this->app->singleton(FakeDeviceGateway::class);
        $this->app->singleton(FakeMqttClient::class);
        $this->app->singleton(NullMqttClient::class);
        $this->app->singleton(InMemoryDeviceRepository::class);
        $this->app->singleton(InMemoryDeviceGatewayRepository::class);
        $this->app->singleton(InMemoryDeviceBindingRepository::class);
        $this->app->singleton(InMemoryDeviceCapabilityRepository::class);
        $this->app->singleton(InMemoryDeviceCommandRepository::class);
        $this->app->singleton(InMemoryDeviceStateRepository::class);
        $this->app->singleton(InMemoryDeviceConfigRepository::class);
        $this->app->singleton(InMemoryDeviceLogRepository::class);
        $this->app->singleton(InMemoryDeviceReceiptRepository::class);
        $this->app->singleton(InMemoryCommandCorrelationRepository::class);
        $this->app->singleton(InMemoryDeviceAlertRepository::class);
        $this->app->singleton(InMemoryDeviceStateSnapshotRepository::class);
        $this->app->singleton(K500Adapter::class);
        $this->app->singleton(LegacyCoordinatorAdapter::class);
        $this->app->singleton(DoorAccessAdapter::class);
        $this->app->singleton(AirconCompanionAdapter::class);
        $this->app->singleton(CupboardAdapter::class);
        $this->app->singleton(MonitorAdapter::class);
        $this->app->singleton(K500MessageParser::class);
        $this->app->singleton(LegacyCoordinatorMessageParser::class);
        $this->app->singleton(LowPowerLockMessageParser::class);

        $this->app->bind(DeviceGatewayInterface::class, function ($app) {
            if ($app->environment(['local', 'testing'])) {
                return $app->make(FakeDeviceGateway::class);
            }

            return $app->make(MqttDeviceGateway::class);
        });

        $this->app->bind(MqttClientInterface::class, function ($app) {
            if ($app->environment(['local', 'testing'])) {
                return $app->make(FakeMqttClient::class);
            }

            return $app->make(NullMqttClient::class);
        });

        $this->app->bind(
            DeviceCommandRepositoryInterface::class,
            EloquentDeviceCommandRepository::class,
        );

        $this->app->bind(
            DeviceCommandLogRepositoryInterface::class,
            EloquentDeviceCommandLogRepository::class,
        );

        $this->app->singleton(
            DeviceRepositoryInterface::class,
            InMemoryDeviceRepository::class,
        );

        $this->app->singleton(
            DeviceGatewayRepositoryInterface::class,
            InMemoryDeviceGatewayRepository::class,
        );

        $this->app->singleton(
            DeviceBindingRepositoryInterface::class,
            InMemoryDeviceBindingRepository::class,
        );

        $this->app->singleton(
            DeviceCapabilityRepositoryInterface::class,
            InMemoryDeviceCapabilityRepository::class,
        );

        $this->app->singleton(
            DeviceStateRepositoryInterface::class,
            InMemoryDeviceStateRepository::class,
        );

        $this->app->singleton(
            DeviceConfigRepositoryInterface::class,
            InMemoryDeviceConfigRepository::class,
        );

        $this->app->singleton(
            DeviceLogRepositoryInterface::class,
            fn ($app) => $app->environment(['local', 'testing'])
                ? $app->make(InMemoryDeviceLogRepository::class)
                : $app->make(EloquentDeviceLogRepository::class),
        );

        $this->app->singleton(
            DeviceReceiptRepositoryInterface::class,
            EloquentDeviceReceiptRepository::class,
        );

        $this->app->singleton(
            CommandCorrelationRepositoryInterface::class,
            EloquentCommandCorrelationRepository::class,
        );

        $this->app->singleton(
            DeviceAlertRepositoryInterface::class,
            fn ($app) => $app->environment(['local', 'testing'])
                ? $app->make(InMemoryDeviceAlertRepository::class)
                : $app->make(EloquentDeviceAlertRepository::class),
        );

        $this->app->singleton(
            DeviceStateSnapshotRepositoryInterface::class,
            fn ($app) => $app->environment(['local', 'testing'])
                ? $app->make(InMemoryDeviceStateSnapshotRepository::class)
                : $app->make(EloquentDeviceStateSnapshotRepository::class),
        );

        $this->app->singleton(DeviceCommandLogService::class);
        $this->app->singleton(DeviceLogQueryService::class);
        $this->app->singleton(DeviceAlertWorkbenchService::class);
        $this->app->singleton(DeviceMonitorPortalService::class);
        $this->app->singleton(DeviceOpsService::class);
        $this->app->singleton(DeviceHealthDashboardService::class);
        $this->app->singleton(DeviceReconciliationService::class);
        $this->app->singleton(DeviceStateSnapshotService::class);
        $this->app->singleton(DeviceOpsLogProjector::class);
        $this->app->singleton(DeviceStateProjector::class);
        $this->app->singleton(EloquentDeviceRepository::class);
        $this->app->singleton(EloquentDeviceBindingRepository::class);
        $this->app->singleton(EloquentDeviceProtocolRepository::class);
        $this->app->singleton(EloquentDeviceStatusLogRepository::class);
        $this->app->singleton(DeviceAssetService::class);
        $this->app->singleton(DeviceMerchantUserService::class);

        $this->app->singleton(DeviceMessageParserRegistry::class, function ($app) {
            return new DeviceMessageParserRegistry([
                $app->make(K500MessageParser::class),
                $app->make(LegacyCoordinatorMessageParser::class),
                $app->make(LowPowerLockMessageParser::class),
            ]);
        });

        $this->app->singleton(DeviceAckHandler::class);
        $this->app->singleton(DeviceAckIngress::class);

        $this->app->singleton(AdapterResolver::class, function ($app) {
            return new AdapterResolver([
                $app->make(K500Adapter::class),
                $app->make(LegacyCoordinatorAdapter::class),
                $app->make(DoorAccessAdapter::class),
                $app->make(AirconCompanionAdapter::class),
                $app->make(CupboardAdapter::class),
                $app->make(MonitorAdapter::class),
            ]);
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(
            database_path('migrations/device')
        );

        Route::middleware('api')
            ->prefix('api/admin/devices')
            ->as('api.admin.devices.')
            ->group(function (): void {
                Route::get('/', [AdminDeviceAssetController::class, 'index'])->name('index');
                Route::post('/', [AdminDeviceAssetController::class, 'store'])->name('store');
                Route::get('/{deviceId}', [AdminDeviceAssetController::class, 'show'])->whereNumber('deviceId')->name('show');
                Route::post('/{deviceId}/bind-room', [AdminDeviceAssetController::class, 'bindRoom'])->whereNumber('deviceId')->name('bind-room');
            });

        Route::middleware('api')
            ->prefix('api/callback/devices')
            ->as('api.callback.devices.')
            ->group(function (): void {
                Route::post('/receipts/{protocolType}', [DeviceReceiptCallbackController::class, 'ingress'])->name('receipts.ingress');
            });
    }
}
