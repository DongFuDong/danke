<?php

declare(strict_types=1);

namespace App\Modules\Reconciliation\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Reconciliation\Application\Services\SupplementaryReplayService;
use App\Modules\Reconciliation\Domain\DTO\ReconciliationReplayRequestDto;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplementaryReplayController extends Controller
{
    public function __construct(
        private readonly SupplementaryReplayService $supplementaryReplayService,
    ) {
    }

    public function replay(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->supplementaryReplayService->replay(
                new ReconciliationReplayRequestDto(
                    replayType: (string) $request->input('replay_type', 'missing_local_fact'),
                    channelTradeNo: $request->input('channel_trade_no'),
                    paymentOrderNo: $request->input('payment_order_no'),
                    refundTransactionNo: $request->input('refund_transaction_no'),
                    manual: (bool) $request->boolean('manual', true),
                )
            ),
            'supplementary replay skeleton accepted',
            202,
        );
    }
}
