<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Billing\Controller;

use App\Modules\Billing\Application\Services\BillingMonetaryBreakdownService;
use App\Modules\Billing\Controller\BillingMonetaryBreakdownController;
use Illuminate\Container\Container;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\JsonResponse;
use PHPUnit\Framework\TestCase;

class BillingMonetaryBreakdownControllerTest extends TestCase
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

    public function test_all_breakdown_endpoints_return_expected_surfaces(): void
    {
        $service = $this->createMock(BillingMonetaryBreakdownService::class);
        $service->method('order')->willReturn(['surface' => 'order_monetary_breakdown']);
        $service->method('renewal')->willReturn(['surface' => 'renewal_monetary_breakdown']);
        $service->method('refund')->willReturn(['surface' => 'refund_monetary_breakdown']);
        $service->method('settlement')->willReturn(['surface' => 'settlement_monetary_breakdown']);

        $controller = new BillingMonetaryBreakdownController($service);

        $this->assertSame(
            'order_monetary_breakdown',
            json_decode((string) $controller->order('ORD-1')->getContent(), true, 512, JSON_THROW_ON_ERROR)['data']['surface']
        );
        $this->assertSame(
            'renewal_monetary_breakdown',
            json_decode((string) $controller->renewal('RN-1')->getContent(), true, 512, JSON_THROW_ON_ERROR)['data']['surface']
        );
        $this->assertSame(
            'refund_monetary_breakdown',
            json_decode((string) $controller->refund('RF-1')->getContent(), true, 512, JSON_THROW_ON_ERROR)['data']['surface']
        );
        $this->assertSame(
            'settlement_monetary_breakdown',
            json_decode((string) $controller->settlement('STE-1')->getContent(), true, 512, JSON_THROW_ON_ERROR)['data']['surface']
        );
    }
}
