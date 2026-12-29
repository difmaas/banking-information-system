<?php

namespace App\Http\Controllers\Api\Internal\V1;

use App\Modules\Lns\Services\LnsService;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class NotificationController extends Controller
{
    public function index(int $customer, LnsService $lns): JsonResponse
    {
        try {
            return response()->json($lns->notifications($customer));
        } catch (RuntimeException $exception) {
            return $this->errorResponse($exception);
        }
    }
}
