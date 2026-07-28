<?php

declare(strict_types=1);

namespace Tests\Unit\Shared\ValueObjects;

use App\Shared\ValueObjects\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_money_supports_minor_unit_arithmetic(): void
    {
        $base = Money::fromDecimal('10.50');
        $delta = Money::fromDecimal('2.25');

        $this->assertSame('12.75', $base->add($delta)->toDecimalString());
        $this->assertSame('8.25', $base->subtract($delta)->toDecimalString());
        $this->assertSame(['minor' => 1050, 'amount' => '10.50', 'currency' => 'CNY'], $base->toArray());
    }
}
