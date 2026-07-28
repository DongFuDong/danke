<?php

declare(strict_types=1);

namespace App\Modules\RefundCenter\Controller;

use App\Http\Controllers\Controller;
use App\Modules\RefundCenter\Application\Services\RefundOrderService;
use App\Modules\RefundCenter\Domain\DTO\RefundApplicationDto;
use App\Modules\RefundCenter\Domain\DTO\RefundItemPayloadDto;
use App\Modules\RefundCenter\Domain\Enums\RefundChannelType;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantRefundController extends Controller
{
    public function __construct(
        private readonly RefundOrderService $refundOrderService,
    ) {
    }

    public function store(Request $request, string $orderNo): JsonResponse
    {
        $payload = $request->all();

        $refund = $this->refundOrderService->requestRefund(new RefundApplicationDto(
            refundNo: (string) ($payload['refund_no'] ?? ('RF-' . $orderNo)),
            businessOrderNo: $orderNo,
            businessType: (string) ($payload['business_type'] ?? 'order'),
            requestedAmount: (string) ($payload['requested_amount'] ?? '0.00'),
            currency: (string) ($payload['currency'] ?? 'CNY'),
            channelType: RefundChannelType::tryFrom((string) ($payload['channel_type'] ?? 'original_payment'))
                ?? RefundChannelType::ORIGINAL_PAYMENT,
            items: array_map(
                static fn (array $item): RefundItemPayloadDto => new RefundItemPayloadDto(
                    itemNo: (string) ($item['item_no'] ?? 'ITEM'),
                    itemType: (string) ($item['item_type'] ?? 'order_item'),
                    requestedAmount: (string) ($item['requested_amount'] ?? '0.00'),
                    quantity: (int) ($item['quantity'] ?? 1),
                    metadata: $item,
                ),
                is_array($payload['items'] ?? null) ? $payload['items'] : [],
            ),
            reason: $payload['reason'] ?? null,
            applicantType: 'merchant',
            applicantId: isset($payload['applicant_id']) ? (int) $payload['applicant_id'] : null,
            metadata: $payload,
        ));

        return ApiResponse::success([
            'refund_no' => $refund->refundNo,
            'status' => $refund->status->value,
            'requested_amount' => $refund->requestedAmount,
            'approved_amount' => $refund->approvedAmount,
        ], 'refund requested', 202);
    }
}
