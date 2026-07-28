<?php

declare(strict_types=1);

namespace App\Modules\Benefit\Controller;

use Illuminate\Http\JsonResponse;

class BenefitController
{
    public function health(): JsonResponse
    {
        return response()->json([
            'module' => 'Benefit',
            'status' => 'placeholder',
        ]);
    }
}
