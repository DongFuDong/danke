<?php

declare(strict_types=1);

namespace App\Modules\AdminConfig\Controller;

use App\Http\Controllers\Controller;
use App\Modules\AdminConfig\Application\Services\SettlementConfigCenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettlementConfigController extends Controller
{
    public function __construct(
        private readonly SettlementConfigCenter $settlementConfigCenter,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->settlementConfigCenter->index($request->query())
        );
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json(
            $this->settlementConfigCenter->save($request->all(), $this->merchantContext($request)),
            202
        );
    }

    public function current(Request $request): JsonResponse
    {
        return response()->json(
            $this->settlementConfigCenter->resolve($request->query())
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function merchantContext(Request $request): array
    {
        $context = [
            'merchant_user_id' => $request->attributes->get('merchant_user_id'),
            'membership_identifier' => $request->attributes->get('membership_identifier'),
            'franchisee_id' => $request->attributes->get('franchisee_id'),
            'data_scope_version' => $request->attributes->get('data_scope_version'),
            'store_scopes' => $request->attributes->get('merchant_store_scopes', []),
            'visible_store_ids' => $request->attributes->get('visible_store_ids', []),
            'franchisee_store_ids' => $request->attributes->get('franchisee_store_ids', []),
            'agent_authorized_store_ids' => $request->attributes->get('agent_authorized_store_ids', []),
            'scope_mode' => $request->attributes->get('scope_mode'),
            'legacy_staff_auth_rows' => $request->attributes->get('legacy_staff_auth_rows', []),
            'legacy_staff_store_rows' => $request->attributes->get('legacy_staff_store_rows', []),
        ];

        $hasMerchantIdentity = $context['merchant_user_id'] !== null
            || $context['membership_identifier'] !== null
            || $context['franchisee_id'] !== null
            || $context['store_scopes'] !== []
            || $context['visible_store_ids'] !== [];

        return $hasMerchantIdentity ? $context : [];
    }
}
