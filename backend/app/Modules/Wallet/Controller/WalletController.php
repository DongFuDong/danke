<?php

declare(strict_types=1);

namespace App\Modules\Wallet\Controller;

use App\Http\Controllers\Controller;
use App\Modules\Wallet\Application\Services\WalletApplicationService;
use Illuminate\Http\JsonResponse;

class WalletController extends Controller
{
    public function __construct(
        private readonly WalletApplicationService $walletApplicationService,
    ) {
    }

    public function overview(): JsonResponse
    {
        return response()->json(
            $this->walletApplicationService->overview()
        );
    }
}
