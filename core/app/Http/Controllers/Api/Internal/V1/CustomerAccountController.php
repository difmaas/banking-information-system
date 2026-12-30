<?php

namespace App\Http\Controllers\Api\Internal\V1;

use App\Modules\Banking\Services\BankingService;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class CustomerAccountController extends Controller
{
    public function show(int $customer, BankingService $banking): JsonResponse
    {
        try {
            return response()->json($banking->accountDetails($customer));
        } catch (RuntimeException $exception) {
            return $this->errorResponse($exception);
        }
    }
}
