<?php

declare(strict_types=1);

namespace App\Modules\Device\Domain\DTO;

final readonly class ProtocolDispatchResult
{
    public function __construct(
        public bool $acceptedByTransport,
        public string $transportStatus,
        public ?string $vendorRequestNo = null,
        public ?string $messageId = null,
        public ?string $transportTopic = null,
        public ?string $transportEndpoint = null,
        public ?string $rawResponseRef = null,
        public ?string $errorCode = null,
        public ?string $errorMessage = null,
    ) {
    }

    public function toGatewayResult(string $gatewayCode): DeviceGatewayResultDto
    {
        return new DeviceGatewayResultDto(
            successful: $this->acceptedByTransport,
            gatewayCode: $gatewayCode,
            message: $this->errorMessage ?? $this->transportStatus,
            externalMessageId: $this->messageId ?? $this->vendorRequestNo,
            rawPayload: [
                'transport_status' => $this->transportStatus,
                'transport_topic' => $this->transportTopic,
                'transport_endpoint' => $this->transportEndpoint,
                'raw_response_ref' => $this->rawResponseRef,
                'error_code' => $this->errorCode,
            ],
        );
    }
}
