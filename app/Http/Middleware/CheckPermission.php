<?php

namespace App\Http\Middleware;

use App\Models\SellerAccount;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * Usage: permission:products.view
     * Usage: permission:products.view,products.update
     *
     * When multiple permissions are supplied, the user needs all.
     */
    public function handle(
        Request $request,
        Closure $next,
        string ...$permissions
    ): Response {
        $user = $request->user();

        if (! $user) {
            throw new AuthenticationException;
        }

        foreach ($permissions as $permission) {
            $seller = $request->route('sellerAccount');
            if ($seller instanceof SellerAccount && $request->is('api/v1/seller/accounts/*') && $permission !== 'seller_staff.manage') {
                abort_unless($user->sellerAccounts()->whereKey($seller->id)->wherePivot('status', 'active')->exists(), 404);
                abort_unless($user->canForSeller($seller->id, $permission), 403);

                continue;
            }
            $permitted = $request->routeIs('admin.*', 'api.v1.admin.*')
                ? $user->hasAdminPermission($permission)
                : $user->hasPermissionTo($permission);
            if (! $permitted) {
                throw new AuthorizationException(
                    'You do not have the required permission.'
                );
            }
        }

        return $next($request);
    }
}
