<?php

declare(strict_types=1);

namespace App\Modules\Settlement\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Settlement\Application\Services\WithdrawalApplicationService;
use App\Modules\Settlement\Domain\DTO\WithdrawalApplyRequestDto;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantWithdrawalController extends Controller
{
    public function __construct(
        private readonly WithdrawalApplicationService $withdrawalApplicationService,
    ) {
    }

    public function apply(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->withdrawalApplicationService->apply(new WithdrawalApplyRequestDto(
                requestNo: (string) $request->input('request_no', 'WD-PLACEHOLDER'),
                franchiseeId: (int) $request->input('franchisee_id'),
                walletType: (string) $request->input('wallet_type', 'settlement'),
                amount: (string) $request->input('amount', '0.00'),
                feeAmount: (string) $request->input('fee_amount', '0.00'),
                channelAccountId: (string) $request->input('channel_account_id'),
                idempotencyKey: (string) $request->input('idempotency_key', 'withdraw:placeholder'),
                remark: $request->input('remark'),
            )),
            'withdraw application skeleton accepted',
            202,
        );
    }

    public function index(Request $request): JsonResponse
    {
        $franchiseeId = $request->query('franchisee_id');

        return ApiResponse::success(
            $this->withdrawalApplicationService->query(
                $franchiseeId !== null ? (int) $franchiseeId : null,
            )
        );
    }
}
