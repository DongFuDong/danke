<?php

declare(strict_types=1);

namespace App\Modules\Billing\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Application\Services\BillingApplicationService;
use App\Modules\Billing\Application\Services\BillingReplayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function __construct(
        private readonly BillingApplicationService $billingApplicationService
    ) {
    }

    public function overview(): JsonResponse
    {
        return response()->json(
            $this->billingApplicationService->overview()
        );
    }

    public function preview(Request $request): JsonResponse
    {
        return response()->json(
            $this->billingApplicationService->preview($request->all())
        );
    }

    public function preOrderQuote(Request $request): JsonResponse
    {
        return response()->json(
            $this->billingApplicationService->previewBeforeOrderCreate($request->all())
        );
    }

    public function bookingQuote(Request $request): JsonResponse
    {
        return response()->json(
            $this->billingApplicationService->previewBooking($request->all())
        );
    }

    public function renewalQuote(Request $request): JsonResponse
    {
        return response()->json(
            $this->billingApplicationService->previewRenewal($request->all())
        );
    }

    public function showSnapshot(string $snapshotId): JsonResponse
    {
        return response()->json(
            $this->billingApplicationService->getBillingSnapshot($snapshotId)
        );
    }

    public function replaySnapshot(Request $request, string $snapshotId): JsonResponse
    {
        return response()->json(
            $this->billingApplicationService->replayBillingSnapshot(
                snapshotId: $snapshotId,
                mode: (string) $request->input('mode', BillingReplayService::MODE_EXACT_SNAPSHOT_REPLAY),
            )
        );
    }

    public function showAnomaly(Request $request, string $snapshotId): JsonResponse
    {
        return response()->json(
            $this->billingApplicationService->detectBillingAnomaly(
                snapshotId: $snapshotId,
                projection: $request->all(),
            )
        );
    }

    public function auditExplanation(Request $request, string $snapshotId): JsonResponse
    {
        return response()->json(
            $this->billingApplicationService->explainBillingAudit(
                snapshotId: $snapshotId,
                replayResult: $request->all(),
            )
        );
    }
}
