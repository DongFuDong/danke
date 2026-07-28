<?php

declare(strict_types=1);

namespace App\Modules\Order\Application\Services;

use App\Modules\OrderCenter\Application\Services\OrderOperationLogRecorder;
use App\Modules\OrderCenter\Infrastructure\Repositories\EloquentOrderRepository;
use App\Modules\Payment\Application\Services\RefundManagementService;
use App\Shared\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response;

class OrderAdminActionService
{
    public function __construct(
        private readonly RefundManagementService $refundManagementService,
        private readonly OrderOperationLogRecorder $orderOperationLogRecorder,
        private readonly EloquentOrderRepository $orderRepository,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createRefund(string $orderNo, array $payload): array
    {
        $this->assertOrderExists($orderNo);

        $result = $this->refundManagementService->createRefund($orderNo, $payload);

        if (($result['status'] ?? null) !== 'replayed') {
            $refundTransaction = is_array($result['refund_transaction'] ?? null)
                ? $result['refund_transaction']
                : [];

            $operationLog = $this->orderOperationLogRecorder->record(
                orderNo: $orderNo,
                operationType: 'request_refund_admin',
                operatorType: (string) ($payload['operator_type'] ?? 'admin'),
                operatorId: isset($payload['operator_id']) ? (int) $payload['operator_id'] : null,
                payload: [
                    'refund_transaction_no' => $refundTransaction['refund_transaction_no'] ?? null,
                    'refund_no' => $refundTransaction['refund_no'] ?? null,
                    'amount' => isset($payload['amount']) ? number_format((float) $payload['amount'], 2, '.', '') : null,
                    'reason' => $payload['reason'] ?? null,
                ],
                meta: [
                    'source' => 'admin_order_detail',
                    'idempotency_key' => $result['idempotency_key'] ?? null,
                ],
            );

            $result['order_operation_log'] = [
                'operation_no' => $operationLog->operationNo,
                'operation_type' => $operationLog->operationType,
                'operator_type' => $operationLog->operatorType,
                'operator_id' => $operationLog->operatorId,
                'occurred_at' => $operationLog->occurredAt->format('Y-m-d H:i:s'),
                'payload' => $operationLog->payload,
                'meta' => $operationLog->meta,
            ];
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function markException(string $orderNo, array $payload): array
    {
        $order = $this->assertOrderExists($orderNo);

        $operationLog = $this->orderOperationLogRecorder->record(
            orderNo: $orderNo,
            operationType: 'mark_exception_admin',
            operatorType: (string) ($payload['operator_type'] ?? 'admin'),
            operatorId: isset($payload['operator_id']) ? (int) $payload['operator_id'] : null,
            payload: [
                'tag' => (string) ($payload['tag'] ?? ''),
                'reason' => (string) ($payload['reason'] ?? ''),
                'note' => isset($payload['note']) ? (string) $payload['note'] : null,
                'current_order_status' => $order->status,
            ],
            meta: [
                'source' => 'admin_order_detail',
            ],
        );

        return [
            'order_no' => $orderNo,
            'status' => 'created',
            'manual_mark' => [
                'tag' => (string) ($payload['tag'] ?? ''),
                'reason' => (string) ($payload['reason'] ?? ''),
                'note' => isset($payload['note']) ? (string) $payload['note'] : null,
                'operator_id' => isset($payload['operator_id']) ? (int) $payload['operator_id'] : null,
                'operator_type' => (string) ($payload['operator_type'] ?? 'admin'),
                'occurred_at' => $operationLog->occurredAt->format('Y-m-d H:i:s'),
            ],
            'order_operation_log' => [
                'operation_no' => $operationLog->operationNo,
                'operation_type' => $operationLog->operationType,
                'operator_type' => $operationLog->operatorType,
                'operator_id' => $operationLog->operatorId,
                'occurred_at' => $operationLog->occurredAt->format('Y-m-d H:i:s'),
                'payload' => $operationLog->payload,
                'meta' => $operationLog->meta,
            ],
        ];
    }

    private function assertOrderExists(string $orderNo): object
    {
        $order = $this->orderRepository->findByOrderNo($orderNo);

        if ($order === null) {
            throw new ApiException(
                errorCode: 140404,
                message: 'order not found',
                status: Response::HTTP_NOT_FOUND,
                data: ['reason' => 'order_not_found', 'order_no' => $orderNo],
            );
        }

        return $order;
    }
}
