<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Domain\Contracts;

use App\Modules\Wallet\Domain\DTO\RechargeOrderDto;

interface RechargeOrderRepositoryInterface
{
    public function create(RechargeOrderDto $order): RechargeOrderDto;

    public function findByRechargeOrderNo(string $rechargeOrderNo): ?RechargeOrderDto;

    public function update(RechargeOrderDto $order): RechargeOrderDto;
}
