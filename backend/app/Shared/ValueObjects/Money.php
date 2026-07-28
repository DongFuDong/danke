<?php

declare(strict_types=1);

namespace App\Shared\ValueObjects;

use InvalidArgumentException;

final readonly class Money
{
    public function __construct(
        public int $minor,
        public string $currency = 'CNY',
    ) {
    }

    public static function zero(string $currency = 'CNY'): self
    {
        return new self(0, $currency);
    }

    public static function fromDecimal(string|int|float $amount, string $currency = 'CNY'): self
    {
        if (is_string($amount)) {
            $amount = trim($amount);
        }

        if ($amount === '' || ! is_numeric((string) $amount)) {
            throw new InvalidArgumentException('Money amount must be numeric.');
        }

        return new self(
            minor: (int) round(((float) $amount) * 100),
            currency: $currency,
        );
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->minor + $other->minor, $this->currency);
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->minor - $other->minor, $this->currency);
    }

    public function isEqualTo(self $other): bool
    {
        return $this->currency === $other->currency
            && $this->minor === $other->minor;
    }

    public function isNegative(): bool
    {
        return $this->minor < 0;
    }

    public function toDecimalString(): string
    {
        return number_format($this->minor / 100, 2, '.', '');
    }

    /**
     * @return array{minor:int, amount:string, currency:string}
     */
    public function toArray(): array
    {
        return [
            'minor' => $this->minor,
            'amount' => $this->toDecimalString(),
            'currency' => $this->currency,
        ];
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new InvalidArgumentException('Money currency mismatch.');
        }
    }
}
