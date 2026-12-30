<?php

namespace App\Http\Controllers\Api\Internal\V1;

use App\Modules\Lns\Services\LnsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class LoanPaymentController extends Controller
{
    public function payoffQuote(int $customer, int $loan, LnsService $lns): JsonResponse
    {
        try {
            return response()->json($lns->payoffQuoteForChannel($customer, $loan));
        } catch (RuntimeException $exception) {
            return $this->errorResponse($exception);
        }
    }

    public function store(Request $request, int $customer, int $loan, LnsService $lns): JsonResponse
    {
        $validated = $request->validate([
            'installment_id' => ['nullable', 'integer', 'min:1'],
            'installment_ids' => ['nullable', 'array', 'min:1'],
            'installment_ids.*' => ['integer', 'min:1', 'distinct'],
            'amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        try {
            return response()->json($lns->recordChannelPayment($customer, $loan, $validated), 201);
        } catch (RuntimeException $exception) {
            return $this->errorResponse($exception);
        }
    }

    public function payoff(int $customer, int $loan, LnsService $lns): JsonResponse
    {
        try {
            return response()->json($lns->payoffForChannel($customer, $loan));
        } catch (RuntimeException $exception) {
            return $this->errorResponse($exception);
        }
    }
}
