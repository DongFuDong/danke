<?php

declare(strict_types=1);

namespace App\Modules\MerchantFinance\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Settlement\Application\Services\AdminFinanceCenterService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MerchantFinanceController extends Controller
{
    public function __construct(
        private readonly AdminFinanceCenterService $adminFinanceCenterService,
    ) {
    }

    public function walletSummary(Request $request): JsonResponse
    {
        $storeId = (int) ($request->attributes->get('current_store_id') ?? $request->query('store_id') ?? $request->header('X-Store-Id') ?? 0);
        $franchiseeId = $this->resolveFranchiseeId($storeId);
        $wallet = $this->readWallet($franchiseeId);

        return ApiResponse::success([
            'balance' => (float) ($wallet['available_balance'] ?? 0),
            'withdrawBalance' => (float) ($wallet['available_balance'] ?? 0),
            'totalBalance' => (float) (($wallet['available_balance'] ?? 0) + ($wallet['frozen_balance'] ?? 0)),
            'config' => [
                'withdrawMinMoney' => '100.00',
                'withdrawMaxMoney' => '50000.00',
            ],
        ]);
    }

    public function ledger(Request $request): JsonResponse
    {
        $storeId = (int) ($request->attributes->get('current_store_id') ?? $request->query('store_id') ?? $request->header('X-Store-Id') ?? 0);
        $franchiseeId = $this->resolveFranchiseeId($storeId);
        $page = max(1, (int) $request->query('page', 1));
        $pageSize = max(1, min(100, (int) $request->query('page_size', 20)));

        $items = [];
        $total = 0;

        if (Schema::hasTable('account_ledger_entries')) {
            $query = DB::table('account_ledger_entries')
                ->where('ledger_side', 'settlement_wallet')
                ->where('franchisee_id', $franchiseeId);

            $total = (clone $query)->count();
            $items = $query
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->forPage($page, $pageSize)
                ->get()
                ->map(fn (object $row): array => [
                    'id' => (int) $row->id,
                    'amount' => (float) $row->amount,
                    'type' => $this->ledgerTypeText((string) $row->business_type, (string) $row->direction),
                    'remark' => (string) ($row->remark ?? ''),
                    'created_at' => $row->occurred_at,
                ])
                ->values()
                ->all();
        }

        return ApiResponse::success([
            'items' => $items,
            'meta' => [
                'current_page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $pageSize) : 1,
            ],
        ]);
    }

    public function withdrawRequests(Request $request): JsonResponse
    {
        $storeId = (int) ($request->attributes->get('current_store_id') ?? $request->query('store_id') ?? $request->header('X-Store-Id') ?? 0);
        $franchiseeId = $this->resolveFranchiseeId($storeId);

        return ApiResponse::success(
            $this->adminFinanceCenterService->withdrawals([
                'franchisee_id' => $franchiseeId,
                'page' => (int) $request->query('page', 1),
                'page_size' => (int) $request->query('page_size', 20),
                'status' => $request->query('status'),
            ])
        );
    }

    private function resolveFranchiseeId(int $storeId): int
    {
        if ($storeId <= 0 || ! Schema::hasTable('stores')) {
            return 0;
        }

        return (int) (DB::table('stores')->where('id', $storeId)->value('franchisee_id') ?? 0);
    }

    /**
     * @return array<string, mixed>
     */
    private function readWallet(int $franchiseeId): array
    {
        if ($franchiseeId <= 0 || ! Schema::hasTable('franchisee_wallets')) {
            return [
                'available_balance' => 0,
                'frozen_balance' => 0,
            ];
        }

        $row = DB::table('franchisee_wallets')
            ->where('franchisee_id', $franchiseeId)
            ->where('wallet_type', 'settlement')
            ->first();

        return $row === null ? [
            'available_balance' => 0,
            'frozen_balance' => 0,
        ] : (array) $row;
    }

    private function ledgerTypeText(string $businessType, string $direction): string
    {
        $directionText = $direction === 'credit' ? '收入' : '支出';

        return match ($businessType) {
            'withdraw_request', 'withdraw' => '提现' . $directionText,
            'order_payment', 'payment' => '订单' . $directionText,
            'refund' => '退款' . $directionText,
            default => '账变' . $directionText,
        };
    }
}
