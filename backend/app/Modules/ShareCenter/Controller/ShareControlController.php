<?php

declare(strict_types=1);

namespace App\Modules\ShareCenter\Controller;

use App\Http\Controllers\Controller;
use App\Modules\ShareCenter\Application\Services\ShareControlAuthorizationChecker;
use App\Modules\ShareCenter\Application\Services\ShareGrantService;
use App\Modules\ShareCenter\Application\Services\ShareLinkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShareControlController extends Controller
{
    public function __construct(
        private readonly ShareLinkService $shareLinkService,
        private readonly ShareGrantService $shareGrantService,
        private readonly ShareControlAuthorizationChecker $shareControlAuthorizationChecker,
    ) {
    }

    public function authorize(Request $request): JsonResponse
    {
        $linkPayload = $this->shareLinkService->createLink(
            (string) $request->input('resource_type', 'order'),
            (string) $request->input('resource_no', 'SHARED-RESOURCE'),
            $request->all(),
        );
        $link = $linkPayload['share_link'];
        $grant = $this->shareGrantService->createGrant($link, $request->all());

        return response()->json(
            $this->shareControlAuthorizationChecker->authorize(
                $link,
                $grant,
                (int) $request->input('actor_user_id', 0),
                $request->headers->all(),
            )
        );
    }
}
