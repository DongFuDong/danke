<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\ThirdParty\Coupon\Application\Services;

use App\Modules\ThirdParty\Coupon\Application\Services\ThirdPartyCouponService;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponQueryRequestDto;
use App\Modules\ThirdParty\Coupon\Domain\DTO\ThirdPartyCouponRequestDto;
use App\Modules\ThirdParty\Coupon\Domain\Events\ThirdPartyCouponConsumed;
use App\Modules\ThirdParty\Coupon\Infrastructure\Gateways\FakeThirdPartyCouponGateway;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ThirdPartyCouponServiceTest extends TestCase
{
    public function test_verify_logs_raw_response_without_dispatching_benefit_grant_event(): void
    {
        Event::fake();

        $service = new ThirdPartyCouponService(
            new FakeThirdPartyCouponGateway(),
            new InMemoryThirdPartyCouponLogRepository(),
            $this->app['events'],
        );

        $result = $service->verify(new ThirdPartyCouponRequestDto(
            channelType: 'meituan_coupon',
            requestNo: 'TPC-REQ-1001',
            voucherCode: 'MT-COUPON-1001',
            userId: 101,
            storeId: 201,
            verifyId: 'MT-VERIFY-1001',
            amount: '88.00',
        ));

        $this->assertTrue($result->successful);
        $this->assertSame('meituan_coupon', $result->channelType);
        $this->assertArrayHasKey('action', $result->rawPayload);
        Event::assertNotDispatched(ThirdPartyCouponConsumed::class);
    }

    public function test_duplicate_successful_verify_returns_existing_result_without_second_log(): void
    {
        Event::fake();

        $repository = new InMemoryThirdPartyCouponLogRepository();
        $service = new ThirdPartyCouponService(
            new FakeThirdPartyCouponGateway(),
            $repository,
            $this->app['events'],
        );

        $first = $service->verify(new ThirdPartyCouponRequestDto(
            channelType: 'douyin_coupon',
            requestNo: 'TPC-REQ-2001',
            voucherCode: 'DY-COUPON-2001',
            userId: 102,
            storeId: 202,
            verifyId: 'DY-VERIFY-2001',
            amount: '68.00',
        ));

        $second = $service->verify(new ThirdPartyCouponRequestDto(
            channelType: 'douyin_coupon',
            requestNo: 'TPC-REQ-2002',
            voucherCode: 'DY-COUPON-2001',
            userId: 102,
            storeId: 202,
            verifyId: 'DY-VERIFY-2001',
            amount: '68.00',
        ));

        $this->assertSame($first->verifyId, $second->verifyId);
        $this->assertCount(1, $repository->all());
        Event::assertNotDispatched(ThirdPartyCouponConsumed::class);
    }

    public function test_consume_logs_raw_response_and_dispatches_benefit_grant_event(): void
    {
        Event::fake();

        $repository = new InMemoryThirdPartyCouponLogRepository();
        $service = new ThirdPartyCouponService(
            new FakeThirdPartyCouponGateway(),
            $repository,
            $this->app['events'],
        );

        $result = $service->consume(new ThirdPartyCouponRequestDto(
            channelType: 'douyin_coupon',
            requestNo: 'TPC-REQ-2101',
            voucherCode: 'DY-COUPON-2101',
            userId: 110,
            storeId: 210,
            verifyId: 'DY-VERIFY-2101',
            amount: '58.00',
        ));

        $this->assertSame('CONSUMED', $result->status);
        $this->assertCount(1, $repository->all());
        $this->assertSame('CONSUME', $repository->all()[0]->actionType->value);
        $this->assertArrayHasKey('action', $repository->all()[0]->rawResponse);

        Event::assertDispatched(ThirdPartyCouponConsumed::class, function (ThirdPartyCouponConsumed $event): bool {
            return $event->channelType === 'douyin_coupon'
                && $event->voucherCode === 'DY-COUPON-2101'
                && $event->verifyId === 'DY-VERIFY-2101'
                && $event->storeId === 210;
        });
    }

    public function test_duplicate_successful_consume_returns_existing_result_without_second_event(): void
    {
        Event::fake();

        $repository = new InMemoryThirdPartyCouponLogRepository();
        $service = new ThirdPartyCouponService(
            new FakeThirdPartyCouponGateway(),
            $repository,
            $this->app['events'],
        );

        $first = $service->consume(new ThirdPartyCouponRequestDto(
            channelType: 'meituan_coupon',
            requestNo: 'TPC-REQ-2201',
            voucherCode: 'MT-COUPON-2201',
            userId: 111,
            storeId: 211,
            verifyId: 'MT-VERIFY-2201',
            amount: '78.00',
        ));

        $second = $service->consume(new ThirdPartyCouponRequestDto(
            channelType: 'meituan_coupon',
            requestNo: 'TPC-REQ-2202',
            voucherCode: 'MT-COUPON-2201',
            userId: 111,
            storeId: 211,
            verifyId: 'MT-VERIFY-2201',
            amount: '78.00',
        ));

        $this->assertSame($first->verifyId, $second->verifyId);
        $this->assertCount(1, $repository->all());
        Event::assertDispatchedTimes(ThirdPartyCouponConsumed::class, 1);
    }

    public function test_query_also_logs_raw_platform_response(): void
    {
        $repository = new InMemoryThirdPartyCouponLogRepository();
        $service = new ThirdPartyCouponService(
            new FakeThirdPartyCouponGateway(),
            $repository,
            $this->app['events'],
        );

        $result = $service->query(new ThirdPartyCouponQueryRequestDto(
            channelType: 'meituan_coupon',
            requestNo: 'TPC-REQ-3001',
            voucherCode: 'MT-COUPON-3001',
            userId: 103,
            storeId: 203,
            verifyId: 'MT-VERIFY-3001',
        ));

        $this->assertSame('QUERIED', $result->status);
        $this->assertCount(1, $repository->all());
        $this->assertSame('QUERY', $repository->all()[0]->actionType->value);
        $this->assertArrayHasKey('action', $repository->all()[0]->rawResponse);
    }
}
