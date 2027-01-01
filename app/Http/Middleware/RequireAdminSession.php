<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RequireAdminSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return redirect()->route('admin.login');
        }
        abort_unless($request->user()->canEnterAdministration(), 403);
        abort_unless($request->session()->get('admin_session_version', 0) === (int) $request->user()->admin_session_version, 403);
        $response = $next($request);
        if ($response->isSuccessful() && $request->routeIs('admin.case.evidence', 'admin.document', 'admin.seller.file', 'admin.balance', 'admin.staff', 'admin.activity', 'admin.customers', 'admin.customers.show', 'admin.customers.edit', 'admin.customer.history', 'admin.orders', 'admin.sellers')) {
            $entities = [];
            foreach (['adjustment', 'seller', 'sellerAccount', 'profile', 'order', 'customer'] as $key) {
                $value = $request->route($key);
                $id = $value instanceof Model ? $value->getKey() : $value;
                if (is_numeric($id) && ctype_digit((string) $id)) {
                    $entities[$key] = (int) $id;
                }
            }
            if ($request->routeIs('admin.document') && $request->filled('seller_order_id')) {
                $entities['seller_order_id'] = $request->integer('seller_order_id');
                if ($request->filled('credit_id')) {
                    $entities['credit_id'] = $request->integer('credit_id');
                }
            }
            DB::table('marketplace_audits')->insert([
                'actor_id' => $request->user()->id, 'action' => $request->route()->getName().'.access',
                'method' => $request->method(), 'response_status' => $response->getStatusCode(),
                'entities' => json_encode($entities, JSON_THROW_ON_ERROR), 'created_at' => now(),
            ]);
        }
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
