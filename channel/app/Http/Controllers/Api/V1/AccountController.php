<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\CoreGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function show(Request $request, CoreGateway $core): JsonResponse
    {
        return $this->success($core->getCustomerAccount($request->user()->id));
    }
}
