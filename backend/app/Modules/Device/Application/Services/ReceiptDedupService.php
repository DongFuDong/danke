<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Services;

use App\Modules\Device\Domain\Contracts\DeviceReceiptRepositoryInterface;
use App\Modules\Device\Domain\Entities\DeviceReceipt;
use App\Shared\Support\Lock\Contracts\LockStoreInterface;

class ReceiptDedupService
{
    public function __construct(
        private readonly DeviceReceiptRepositoryInterface $repository,
        private readonly LockStoreInterface $lockStore,
    ) {
    }

    public function identityHash(string $protocolType, string $seed): string
    {
        return sha1($protocolType . '|' . $seed);
    }

    public function isDuplicate(string $identityHash): bool
    {
        if ($this->repository->findByIdentityHash($identityHash) !== null) {
            return true;
        }

        $owner = 'receipt:' . $identityHash;
        $acquired = $this->lockStore->acquire('device-receipt:' . $identityHash, 5, $owner);
        if (! $acquired) {
            return true;
        }

        $this->lockStore->release('device-receipt:' . $identityHash, $owner);

        return false;
    }

    public function save(DeviceReceipt $receipt): DeviceReceipt
    {
        return $this->repository->save($receipt);
    }
}
