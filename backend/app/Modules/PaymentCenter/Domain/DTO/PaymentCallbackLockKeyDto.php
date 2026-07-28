<?php

declare(strict_types=1);

namespace App\Modules\PaymentCenter\Domain\DTO;

final readonly class PaymentCallbackLockKeyDto
{
    /**
     * @param list<string> $candidates
     */
    public function __construct(
        public string $primaryKey,
        public array $candidates,
    ) {
    }
}
