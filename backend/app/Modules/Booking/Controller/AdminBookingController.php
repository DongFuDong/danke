<?php

declare(strict_types=1);

namespace App\Modules\Booking\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Application\Services\AdminBookingAvailabilityService;
use App\Modules\Booking\Application\Services\AdminBookingManageService;
use App\Modules\Booking\Application\Services\AdminBookingQueryService;
use App\Modules\Booking\Application\Services\AdminBookingStatsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AdminBookingController extends Controller
{
    public function __construct(
        private readonly AdminBookingQueryService $adminBookingQueryService,
        private readonly AdminBookingStatsService $adminBookingStatsService,
        private readonly AdminBookingManageService $adminBookingManageService,
        private readonly AdminBookingAvailabilityService $adminBookingAvailabilityService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->adminBookingQueryService->listReservations(
                $request->query(),
                $this->queryContext($request),
            )
        );
    }

    public function show(Request $request, string $reservationNo): JsonResponse
    {
        return response()->json(
            $this->adminBookingQueryService->getReservationDetail(
                $reservationNo,
                $this->queryContext($request),
            )
        );
    }

    public function eventLogs(Request $request, string $reservationNo): JsonResponse
    {
        return response()->json(
            $this->adminBookingQueryService->listReservationEvents(
                $reservationNo,
                $this->queryContext($request),
            )
        );
    }

    public function paymentRefundLogs(Request $request, string $reservationNo): JsonResponse
    {
        return response()->json(
            $this->adminBookingQueryService->listPaymentRefundLogs(
                $reservationNo,
                $this->queryContext($request),
            )
        );
    }

    public function transferLogs(Request $request): JsonResponse
    {
        return response()->json(
            $this->adminBookingQueryService->listTransferLogs(
                $request->query(),
                $this->queryContext($request),
            )
        );
    }

    public function cancel(Request $request, string $reservationNo): JsonResponse
    {
        return response()->json(
            $this->adminBookingManageService->cancelReservation($reservationNo, $request->all())
        );
    }

    public function refundStatus(string $reservationNo): JsonResponse
    {
        return response()->json(
            $this->adminBookingManageService->refundStatus($reservationNo)
        );
    }

    public function rescheduleRecords(Request $request, string $reservationNo): JsonResponse
    {
        return response()->json(
            $this->adminBookingQueryService->listRescheduleRecords(
                $reservationNo,
                $this->queryContext($request),
            )
        );
    }

    public function deviceCommandRecords(Request $request, string $reservationNo): JsonResponse
    {
        return response()->json(
            $this->adminBookingQueryService->listDeviceCommandRecords(
                $reservationNo,
                $this->queryContext($request),
            )
        );
    }

    public function stats(Request $request): JsonResponse
    {
        return response()->json(
            $this->adminBookingStatsService->overview($request->query())
        );
    }

    public function rules(Request $request): JsonResponse
    {
        return response()->json(
            $this->adminBookingAvailabilityService->listRules($request->query())
        );
    }

    public function storeRule(Request $request): JsonResponse
    {
        $payload = Validator::make($request->all(), $this->ruleValidationRules())->validate();

        return response()->json(
            $this->adminBookingAvailabilityService->createRule($payload),
            201
        );
    }

    public function updateRule(Request $request, int $ruleId): JsonResponse
    {
        $payload = Validator::make($request->all(), $this->ruleValidationRules())->validate();

        return response()->json(
            $this->adminBookingAvailabilityService->updateRule($ruleId, $payload)
        );
    }

    public function availabilityProbe(Request $request): JsonResponse
    {
        $payload = Validator::make($request->all(), [
            'store_id' => ['required', 'integer', 'min:1'],
            'room_id' => ['required', 'integer', 'min:1'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
        ])->validate();

        return response()->json(
            $this->adminBookingAvailabilityService->probeAvailability($payload)
        );
    }

    public function availabilityAlerts(Request $request): JsonResponse
    {
        return response()->json(
            $this->adminBookingAvailabilityService->alerts($request->query())
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function queryContext(Request $request): array
    {
        $merchantDataScope = $request->attributes->get('merchant_data_scope', []);

        return [
            'surface' => $request->attributes->get('query_surface', 'platform_admin'),
            'merchant_user_id' => $request->attributes->get('merchant_user_id'),
            'membership_identifier' => $request->attributes->get('membership_identifier'),
            'franchisee_id' => $request->attributes->get('franchisee_id'),
            'current_store_id' => $request->attributes->get('current_store_id'),
            'data_scope_version' => is_array($merchantDataScope)
                ? ($merchantDataScope['data_scope_version'] ?? 1)
                : 1,
            'store_scopes' => $request->attributes->get('merchant_store_scopes', []),
            'visible_store_ids' => is_array($merchantDataScope)
                ? ($merchantDataScope['visible_store_ids'] ?? [])
                : [],
            'franchisee_store_ids' => $request->attributes->get('franchisee_store_ids', []),
            'agent_authorized_store_ids' => $request->attributes->get('agent_authorized_store_ids', []),
            'scope_mode' => $request->attributes->get('scope_mode'),
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function ruleValidationRules(): array
    {
        return [
            'store_id' => ['nullable', 'integer', 'min:1'],
            'room_id' => ['nullable', 'integer', 'min:1'],
            'rule_key' => ['required', 'string', Rule::in([
                'business_hours',
                'slot_interval_minutes',
                'slot_duration_minutes',
                'cleaning_buffer_minutes',
                'blacklist_ranges',
                'special_day_ranges',
                'booking_notice',
            ])],
            'rule_scope' => ['nullable', 'string', Rule::in(['platform', 'store', 'room'])],
            'rule_value' => ['nullable'],
            'enabled_flag' => ['nullable', 'boolean'],
            'effective_start_at' => ['nullable', 'date'],
            'effective_end_at' => ['nullable', 'date', 'after:effective_start_at'],
            'source' => ['nullable', 'string', 'max:32'],
            'meta' => ['nullable', 'array'],
        ];
    }
}
