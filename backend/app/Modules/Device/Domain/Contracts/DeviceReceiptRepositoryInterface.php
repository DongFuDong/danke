<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\Contracts;

use App\Modules\Device\Domain\Entities\DeviceReceipt;

interface DeviceReceiptRepositoryInterface
{
    public function save(DeviceReceipt $receipt): DeviceReceipt;

    public function findByIdentityHash(string $identityHash): ?DeviceReceipt;

    /**
     * @return list<DeviceReceipt>
     */
    public function all(): array;
}
