<?php

declare(strict_types=1);

namespace App\Modules\User\Controller;

use App\Http\Controllers\Controller;
use App\Modules\User\Application\Services\UserApplicationService;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    public function __construct(
        private readonly UserApplicationService $userApplicationService,
    ) {
    }

    public function overview(): JsonResponse
    {
        return response()->json(
            $this->userApplicationService->overview()
        );
    }
}
