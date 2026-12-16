<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AuditMarketplaceActions
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (! $response->isSuccessful() || ! $request->is('api/v1/*')) {
            return $response;
        }
        if ($request->isMethodSafe() && ! $request->is('api/v1/admin/*', 'api/v1/seller/*', 'api/v1/adjustments*')) {
            return $response;
        }
        if (! $request->is('api/v1/admin/*', 'api/v1/seller/*', 'api/v1/seller-orders/*', 'api/v1/orders/*', 'api/v1/order-items/*', 'api/v1/checkout/*', 'api/v1/adjustments*', 'api/v1/webhooks/*', 'api/v1/payments/*')) {
            return $response;
        }
        $entities = [];
        foreach ($request->route()->parameters() as $key => $value) {
            $id = $value instanceof Model ? $value->getKey() : $value;
            if (is_numeric($id) && ctype_digit((string) $id)) {
                $entities[$key] = (int) $id;
            }
        }
        if ($response instanceof JsonResponse) {
            $data = $response->getData(true)['data'] ?? [];
            foreach (['id', 'order_id', 'seller_account_id', 'user_id', 'seller_order_id'] as $field) {
                if (is_int($data[$field] ?? null)) {
                    $entities['result_'.$field] = $data[$field];
                }
            }
        }
        $transition = $request->input('status');
        $allowed = ['active', 'inactive', 'approved', 'rejected', 'suspended', 'shipped', 'packed', 'accepted', 'processing', 'delivered', 'declined', 'cancelled', 'refunded', 'refund_pending', 'received'];
        DB::table('marketplace_audits')->insert([
            'actor_id' => $request->user()?->id, 'action' => $request->route()->getName() ?? $request->route()->uri(),
            'method' => $request->method(), 'entities' => json_encode($entities, JSON_THROW_ON_ERROR),
            'response_status' => $response->getStatusCode(), 'transition' => in_array($transition, $allowed, true) ? $transition : null, 'created_at' => now(),
        ]);

        return $response;
    }
}
