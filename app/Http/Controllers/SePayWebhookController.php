<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\SePay;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

final class SePayWebhookController
{
    public function __invoke(Request $request, SePay $service): JsonResponse
    {
        if (! SePay::webhookEnabled()) {
            return response()->json(['success' => false], 404);
        }

        $time = $request->header('X-SePay-Timestamp', '');
        $raw = $request->getContent();
        if (! ctype_digit($time) || abs(time() - (int) $time) > 300
            || ! hash_equals('sha256='.hash_hmac('sha256', $time.'.'.$raw, config('sepay.secret')),
                $request->header('X-SePay-Signature', ''))) {
            return response()->json(['success' => false], 401);
        }

        $data = json_decode($raw, true, 32);
        if (! $request->isJson() || ! is_int($data['id'] ?? null) || $data['id'] < 1) {
            return response()->json(['success' => false], 422);
        }

        try {
            $service->receive($data);
        } catch (Throwable) {
            // Never expose request data or query bindings in exception reports.
            logger()->error('SePay processing failed. Retry required.');

            return response()->json(['success' => false], 503);
        }

        return response()->json(['success' => true]);
    }
}
