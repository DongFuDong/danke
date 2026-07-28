<?php

declare(strict_types=1);

namespace App\Modules\ShareCenter\Controller;

use App\Http\Controllers\Controller;
use App\Modules\ShareCenter\Application\Services\ShareLinkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShareLinkController extends Controller
{
    public function __construct(
        private readonly ShareLinkService $shareLinkService,
    ) {
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json(
            $this->shareLinkService->createLink(
                (string) $request->input('resource_type', 'order'),
                (string) $request->input('resource_no', 'SHARED-RESOURCE'),
                $request->all(),
            )
        );
    }

    public function show(string $shareCode, Request $request): JsonResponse
    {
        return response()->json(
            $this->shareLinkService->show($shareCode, $request->query())
        );
    }

    public function destroy(string $shareCode): JsonResponse
    {
        return response()->json(
            $this->shareLinkService->revoke($shareCode)
        );
    }
}
