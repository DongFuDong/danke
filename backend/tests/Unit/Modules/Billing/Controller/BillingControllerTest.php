<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Billing\Controller;

use App\Modules\Billing\Application\Services\BillingApplicationService;
use App\Modules\Billing\Controller\BillingController;
use Illuminate\Container\Container;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

class BillingControllerTest extends TestCase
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

    public function test_quote_and_snapshot_endpoints_forward_to_application_service(): void
    {
        $service = $this->createMock(BillingApplicationService::class);
        $service->method('previewBeforeOrderCreate')->willReturn(['surface' => 'pre_order_quote']);
        $service->method('previewBooking')->willReturn(['surface' => 'booking_quote']);
        $service->method('previewRenewal')->willReturn(['surface' => 'renewal_quote']);
        $service->method('getBillingSnapshot')->willReturn(['surface' => 'billing_snapshot_query']);
        $service->method('replayBillingSnapshot')->willReturn(['surface' => 'billing_snapshot_replay']);
        $service->method('detectBillingAnomaly')->willReturn(['surface' => 'billing_anomaly']);
        $service->method('explainBillingAudit')->willReturn(['surface' => 'billing_audit_explanation']);

        $controller = new BillingController($service);

        $this->assertSame(
            'pre_order_quote',
            json_decode((string) $controller->preOrderQuote(Request::create('/', 'POST'))->getContent(), true, 512, JSON_THROW_ON_ERROR)['surface']
        );
        $this->assertSame(
            'booking_quote',
            json_decode((string) $controller->bookingQuote(Request::create('/', 'POST'))->getContent(), true, 512, JSON_THROW_ON_ERROR)['surface']
        );
        $this->assertSame(
            'renewal_quote',
            json_decode((string) $controller->renewalQuote(Request::create('/', 'POST'))->getContent(), true, 512, JSON_THROW_ON_ERROR)['surface']
        );
        $this->assertSame(
            'billing_snapshot_query',
            json_decode((string) $controller->showSnapshot('BS-001')->getContent(), true, 512, JSON_THROW_ON_ERROR)['surface']
        );
        $this->assertSame(
            'billing_snapshot_replay',
            json_decode((string) $controller->replaySnapshot(Request::create('/', 'POST'), 'BS-001')->getContent(), true, 512, JSON_THROW_ON_ERROR)['surface']
        );
        $this->assertSame(
            'billing_anomaly',
            json_decode((string) $controller->showAnomaly(Request::create('/', 'GET'), 'BS-001')->getContent(), true, 512, JSON_THROW_ON_ERROR)['surface']
        );
        $this->assertSame(
            'billing_audit_explanation',
            json_decode((string) $controller->auditExplanation(Request::create('/', 'GET'), 'BS-001')->getContent(), true, 512, JSON_THROW_ON_ERROR)['surface']
        );
    }
}
