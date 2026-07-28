<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\DTO;

use App\Modules\Device\Domain\Enums\CommandStatus;

final readonly class DeviceCommandAcceptResult
{
    public function __construct(
        public string $commandNo,
        public CommandStatus $status,
        public bool $accepted,
        public bool $deduplicated = false,
        public ?string $deduplicatedFromCommandNo = null,
        public ?string $dispatchMode = null,
        public ?string $message = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'command_no' => $this->commandNo,
            'status' => $this->status->value,
            'status_bucket' => $this->status->bucket(),
            'accepted' => $this->accepted,
            'deduplicated' => $this->deduplicated,
            'deduplicated_from_command_no' => $this->deduplicatedFromCommandNo,
            'dispatch_mode' => $this->dispatchMode,
            'message' => $this->message,
        ];
    }
}
