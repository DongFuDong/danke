<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\AdminConfig\Controller;

use App\Modules\AdminConfig\Application\Services\ConfigPreviewService;
use App\Modules\AdminConfig\Application\Services\DiscountConfigCenter;
use App\Modules\AdminConfig\Application\Services\PriceConfigCenter;
use App\Modules\AdminConfig\Application\Services\SettlementConfigCenter;
use App\Modules\AdminConfig\Controller\ConfigPreviewController;
use App\Modules\AdminConfig\Controller\DiscountConfigController;
use App\Modules\AdminConfig\Controller\PriceConfigController;
use App\Modules\AdminConfig\Controller\SettlementConfigController;
use Illuminate\Container\Container;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

class AdminConfigControllerTest extends TestCase
{
    private ?Container $previousContainer = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();
        $container = new Container();
        $responseFactory = $this->createMock(ResponseFactory::class);
        $responseFactory
            ->method('json')
            ->willReturnCallback(
                static fn (
                    mixed $data = [],
                    int $status = 200,
                    array $headers = [],
                    int $options = 0
                ): JsonResponse => new JsonResponse($data, $status, $headers, $options)
            );

        $container->instance(ResponseFactory::class, $responseFactory);
        Container::setInstance($container);
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previousContainer);

        parent::tearDown();
    }

    public function test_price_discount_and_settlement_controllers_forward_requests(): void
    {
        $priceCenter = $this->createMock(PriceConfigCenter::class);
        $priceCenter->method('index')->willReturn(['surface' => 'price.index']);
        $priceCenter->method('save')->willReturn(['surface' => 'price.store']);
        $priceCenter->method('resolve')->willReturn(['surface' => 'price.current']);

        $discountCenter = $this->createMock(DiscountConfigCenter::class);
        $discountCenter->method('index')->willReturn(['surface' => 'discount.index']);
        $discountCenter->method('save')->willReturn(['surface' => 'discount.store']);
        $discountCenter->method('resolve')->willReturn(['surface' => 'discount.current']);

        $settlementCenter = $this->createMock(SettlementConfigCenter::class);
        $settlementCenter->method('index')->willReturn(['surface' => 'settlement.index']);
        $settlementCenter->method('save')->willReturn(['surface' => 'settlement.store']);
        $settlementCenter->method('resolve')->willReturn(['surface' => 'settlement.current']);

        $priceController = new PriceConfigController($priceCenter);
        $discountController = new DiscountConfigController($discountCenter);
        $settlementController = new SettlementConfigController($settlementCenter);

        $request = Request::create('/api/admin/config-center/prices', 'POST', [
            'scope' => ['scope_type' => 'store', 'store_id' => 3001],
        ]);

        $this->assertSame(
            'price.index',
            json_decode((string) $priceController->index(Request::create('/', 'GET'))->getContent(), true, 512, JSON_THROW_ON_ERROR)['surface']
        );
        $this->assertSame(
            'price.store',
            json_decode((string) $priceController->store($request)->getContent(), true, 512, JSON_THROW_ON_ERROR)['surface']
        );
        $this->assertSame(
            'price.current',
            json_decode((string) $priceController->current(Request::create('/', 'GET'))->getContent(), true, 512, JSON_THROW_ON_ERROR)['surface']
        );
        $this->assertSame(
            'discount.index',
            json_decode((string) $discountController->index(Request::create('/', 'GET'))->getContent(), true, 512, JSON_THROW_ON_ERROR)['surface']
        );
        $this->assertSame(
            'discount.store',
            json_decode((string) $discountController->store($request)->getContent(), true, 512, JSON_THROW_ON_ERROR)['surface']
        );
        $this->assertSame(
            'discount.current',
            json_decode((string) $discountController->current(Request::create('/', 'GET'))->getContent(), true, 512, JSON_THROW_ON_ERROR)['surface']
        );
        $this->assertSame(
            'settlement.index',
            json_decode((string) $settlementController->index(Request::create('/', 'GET'))->getContent(), true, 512, JSON_THROW_ON_ERROR)['surface']
        );
        $this->assertSame(
            'settlement.store',
            json_decode((string) $settlementController->store($request)->getContent(), true, 512, JSON_THROW_ON_ERROR)['surface']
        );
        $this->assertSame(
            'settlement.current',
            json_decode((string) $settlementController->current(Request::create('/', 'GET'))->getContent(), true, 512, JSON_THROW_ON_ERROR)['surface']
        );
    }

    public function test_preview_controller_returns_preview_surface(): void
    {
        $service = $this->createMock(ConfigPreviewService::class);
        $service->method('preview')->willReturn(['surface' => 'config_preview']);

        $controller = new ConfigPreviewController($service);
        $response = $controller->preview(Request::create('/', 'POST', ['store_id' => 3001]));

        $payload = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('config_preview', $payload['surface']);
    }
}
