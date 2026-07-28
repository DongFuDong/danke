<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Discount\Controller;

use App\Modules\Discount\Application\AssetAdapters\CardAssetAdapter;
use App\Modules\Discount\Application\AssetAdapters\CouponAssetAdapter;
use App\Modules\Discount\Application\AssetAdapters\GiftBalanceAssetAdapter;
use App\Modules\Discount\Application\AssetAdapters\PrincipalBalanceAssetAdapter;
use App\Modules\Discount\Application\AssetAdapters\ThirdPartyVoucherAssetAdapter;
use App\Modules\Discount\Application\Services\DiscountApplyService;
use App\Modules\Discount\Application\Services\DiscountCenter;
use App\Modules\Discount\Application\Services\DiscountEligibilityService;
use App\Modules\Discount\Application\Services\DiscountReservationService;
use App\Modules\Discount\Application\Services\DiscountRollbackService;
use App\Modules\Discount\Controller\DiscountRuleController;
use Illuminate\Container\Container;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use PHPUnit\Framework\TestCase;

class DiscountRuleControllerTest extends TestCase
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

    public function test_overview_endpoint_returns_discount_module_ready_payload(): void
    {
        $controller = new DiscountRuleController($this->makeCenter());

        $response = $controller->overview();
        $payload = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(0, $payload['code']);
        $this->assertSame('Discount', $payload['data']['module']);
        $this->assertSame('ready', $payload['data']['status']);
    }

    public function test_store_endpoint_accepts_skeleton_payload(): void
    {
        $controller = new DiscountRuleController($this->makeCenter());
        $request = Request::create('/api/admin/discount-rules', 'POST', [
            'rule_set_code' => 'DISC-001',
            'items' => [
                ['asset_type' => 'coupon', 'deduct_amount' => '18.00'],
            ],
        ]);

        $response = $controller->store($request);
        $payload = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(202, $response->getStatusCode());
        $this->assertSame(0, $payload['code']);
        $this->assertSame('discount_rule_config', $payload['data']['surface']);
        $this->assertSame('accepted', $payload['data']['status']);
        $this->assertSame('DISC-001', $payload['data']['payload']['rule_set_code']);
    }

    public function test_index_endpoint_returns_query_surface_placeholder(): void
    {
        $controller = new DiscountRuleController($this->makeCenter());

        $response = $controller->index();
        $payload = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(0, $payload['code']);
        $this->assertSame('discount_rule_query', $payload['data']['surface']);
        $this->assertSame('placeholder', $payload['data']['status']);
        $this->assertSame([], $payload['data']['items']);
    }

    private function makeCenter(): DiscountCenter
    {
        $adapters = [
            new CardAssetAdapter(),
            new CouponAssetAdapter(),
            new GiftBalanceAssetAdapter(),
            new PrincipalBalanceAssetAdapter(),
            new ThirdPartyVoucherAssetAdapter(),
        ];

        return new DiscountCenter(
            new DiscountEligibilityService($adapters),
            new DiscountReservationService($adapters),
            new DiscountApplyService($adapters),
            new DiscountRollbackService($adapters),
        );
    }
}
