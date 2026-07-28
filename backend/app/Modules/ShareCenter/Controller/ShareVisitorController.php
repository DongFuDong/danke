<?php

declare(strict_types=1);

namespace App\Modules\ShareCenter\Controller;

use App\Http\Controllers\Controller;
use App\Modules\ShareCenter\Application\Services\ShareGrantService;
use App\Modules\ShareCenter\Application\Services\ShareLinkService;
use App\Modules\ShareCenter\Application\Services\ShareVisitorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShareVisitorController extends Controller
{
    public function __construct(
        private readonly ShareLinkService $shareLinkService,
        private readonly ShareGrantService $shareGrantService,
        private readonly ShareVisitorService $shareVisitorService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->shareVisitorService->listVisitors(
                (string) $request->query('share_code', ''),
                [],
            )
        );
    }

    public function store(Request $request): JsonResponse
    {
        $linkPayload = $this->shareLinkService->createLink(
            (string) $request->input('resource_type', 'order'),
            (string) $request->input('resource_no', 'SHARED-RESOURCE'),
            [
                'share_code' => (string) $request->input('share_code', 'SHARE-TEMP'),
                'owner_user_id' => (int) $request->input('owner_user_id', 0),
            ],
        );

        $link = $linkPayload['share_link'];
        $grant = $this->shareGrantService->createGrant($link, $request->all());
        $visitor = $this->shareVisitorService->createVisitor($link, $grant, $request->all());

        return response()->json([
            'module' => 'ShareCenter',
            'action' => 'create_share_visitor',
            'status' => 'placeholder',
            'share_link' => $link,
            'share_grant' => $grant,
            'share_visitor' => $visitor,
        ]);
    }

    public function destroy(string $visitorId): JsonResponse
    {
        return response()->json([
            'module' => 'ShareCenter',
            'action' => 'revoke_share_visitor',
            'status' => 'placeholder',
            'visitor_id' => $visitorId,
        ]);
    }
}
