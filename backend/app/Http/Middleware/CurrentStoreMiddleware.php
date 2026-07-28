<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Modules\MerchantAccount\Application\Services\MerchantDataScopeService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CurrentStoreMiddleware
{
    public function __construct(
        private readonly MerchantDataScopeService $merchantDataScopeService,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $headerStoreId = $request->headers->get('X-Store-Id');
        $payloadStoreId = $request->input('store_id');
        $routeStoreId = $request->route('storeId') ?? $request->route('store_id');
        $requestedStoreId = $routeStoreId ?? $payloadStoreId ?? $headerStoreId;
        $currentSession = $request->attributes->get('merchant_session', []);

        if (! is_array($currentSession)) {
            $currentSession = [];
        }

        $result = $this->merchantDataScopeService->assertStoreAccessible(
            context: [
                'merchant_user_id' => $request->attributes->get('merchant_user_id')
                    ?? $currentSession['merchant_user_id']
                    ?? null,
                'membership_identifier' => $request->attributes->get('membership_identifier')
                    ?? $currentSession['membership_identifier']
                    ?? null,
                'franchisee_id' => $request->attributes->get('franchisee_id')
                    ?? $currentSession['current_franchisee_id']
                    ?? null,
                'current_store_id' => $request->attributes->get('current_store_id')
                    ?? $currentSession['current_store_id']
                    ?? null,
                'requested_store_id' => $requestedStoreId,
                'header_store_id' => $headerStoreId,
                'payload_store_id' => $payloadStoreId,
                'route_store_id' => $routeStoreId,
                'data_scope_version' => $request->attributes->get('data_scope_version')
                    ?? $currentSession['data_scope_version']
                    ?? 1,
                'store_scopes' => $request->attributes->get('merchant_store_scopes', []),
                'visible_store_ids' => $request->attributes->get('visible_store_ids', []),
                'franchisee_store_ids' => $request->attributes->get('franchisee_store_ids', []),
                'agent_authorized_store_ids' => $request->attributes->get('agent_authorized_store_ids', []),
                'scope_mode' => $request->attributes->get('scope_mode'),
            ],
            legacyAuthRows: $this->normalizeRowList($request->attributes->get('legacy_staff_auth_rows', [])),
            legacyStoreRows: $this->normalizeRowList($request->attributes->get('legacy_staff_store_rows', [])),
        );

        $request->attributes->set('merchant_data_scope', $result->toArray());
        $request->attributes->set(
            'merchant_current_store_context',
            $this->merchantDataScopeService->resolveCurrentStoreContext([
                'merchant_user_id' => $result->merchantUserId,
                'membership_identifier' => $result->membershipIdentifier,
                'franchisee_id' => $result->franchiseeId,
                'current_store_id' => $result->currentStoreId,
                'requested_store_id' => $result->requestedStoreId,
                'header_store_id' => $headerStoreId,
                'payload_store_id' => $payloadStoreId,
                'route_store_id' => $routeStoreId,
                'data_scope_version' => $result->dataScopeVersion,
            ])->toArray()
        );
        $request->attributes->set('current_store_id', $result->currentStoreId);

        return $next($request);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function normalizeRowList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $rows = [];

        foreach ($value as $item) {
            if (is_array($item)) {
                $rows[] = $item;
            }
        }

        return $rows;
    }
}
