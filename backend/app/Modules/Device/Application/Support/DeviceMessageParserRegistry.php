<?php

declare(strict_types=1);

namespace App\Modules\Device\Application\Support;

use App\Modules\Device\Domain\Contracts\DeviceMessageParserInterface;
use App\Modules\Device\Domain\DTO\ParsedDeviceMessage;
use InvalidArgumentException;

class DeviceMessageParserRegistry
{
    /**
     * @param iterable<DeviceMessageParserInterface> $parsers
     */
    public function __construct(
        private readonly iterable $parsers,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function parse(string $protocolType, array $payload): ParsedDeviceMessage
    {
        foreach ($this->parsers as $parser) {
            if ($parser->supports($protocolType, $payload)) {
                return $parser->parse($payload);
            }
        }

        throw new InvalidArgumentException(sprintf('No parser matched protocol type %s.', $protocolType));
    }
}
