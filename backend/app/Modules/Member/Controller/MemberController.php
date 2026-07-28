<?php

declare(strict_types=1);

namespace App\Modules\Member\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Member\Application\Services\MemberApplicationService;
use Illuminate\Http\JsonResponse;

class MemberController extends Controller
{
    public function __construct(
        private readonly MemberApplicationService $memberApplicationService,
    ) {
    }

    public function overview(): JsonResponse
    {
        return response()->json(
            $this->memberApplicationService->overview()
        );
    }
}
