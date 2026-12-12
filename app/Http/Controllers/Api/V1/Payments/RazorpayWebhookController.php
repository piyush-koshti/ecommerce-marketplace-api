<?php

namespace App\Http\Controllers\Api\V1\Payments;

use App\Http\Controllers\Controller;
use App\Services\Payments\RazorpayWebhooks;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RazorpayWebhookController extends Controller
{
    public function __invoke(Request $request, RazorpayWebhooks $webhooks): JsonResponse
    {
        return ApiResponse::success($webhooks->handle(
            $request->getContent(),
            (string) $request->header('X-Razorpay-Signature'),
            (string) $request->header('X-Razorpay-Event-Id'),
        ));
    }
}
