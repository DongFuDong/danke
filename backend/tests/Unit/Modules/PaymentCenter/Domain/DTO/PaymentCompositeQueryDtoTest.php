<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\PaymentCenter\Domain\DTO;

use App\Modules\PaymentCenter\Domain\DTO\PaymentCompositeQueryDto;
use App\Modules\PaymentCenter\Domain\Enums\PaymentScene;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PaymentCompositeQueryDtoTest extends TestCase
{
    public function test_composite_query_supports_business_tracking_and_payment_group_fallback(): void
    {
        $dto = new PaymentCompositeQueryDto(
            paymentOrderNo: 'PAY-5001',
            businessNo: 'ORDER-5001',
            scene: PaymentScene::ORDER_CREATE,
            paymentGroupNo: 'GROUP-5001',
        );

        $this->assertFalse($dto->usesLegacyPaymentGroupNo());
        $this->assertSame('PAY-5001', $dto->toArray()['payment_order_no']);
        $this->assertSame('ORDER-5001', $dto->toArray()['business_no']);
        $this->assertSame('order_create', $dto->toArray()['scene']);

        $legacy = new PaymentCompositeQueryDto(paymentGroupNo: 'GROUP-LEGACY-1');

        $this->assertTrue($legacy->usesLegacyPaymentGroupNo());
        $this->assertSame('GROUP-LEGACY-1', $legacy->toArray()['payment_group_no']);
    }

    public function test_composite_query_requires_at_least_one_lookup_key(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PaymentCompositeQueryDto();
    }
}
