<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Domain\DTO;

final readonly class BankBindingRequestDto
{
    public function __construct(
        public string $accountNo,
        public string $bankAccountNo,
        public string $bankAccountName,
        public string $bankCode,
        public string $bankMobile,
    ) {
    }
}
