<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RecordStorefrontVisit
{
    public static function enabled(): bool
    {
        return config('marketplace.measure_visits') === true && (app()->isProduction() || (app()->runningUnitTests() && config('marketplace.synthetic_visits')));
    }

    private static function eligible(Request $request): bool
    {
        return self::enabled() && $request->userAgent()
            && ! preg_match('/bot|crawl|spider|headless|preview|monitor|lighthouse|playwright|selenium|curl|wget|python|postman|phpunit|facebookexternalhit|slurp|scanner/i', $request->userAgent())
            && $request->header('DNT') !== '1' && $request->header('Sec-GPC') !== '1'
            && ! $request->hasHeader('Purpose') && ! $request->hasHeader('Sec-Purpose')
            && ! $request->user()?->roles()->whereIn('roles.name', User::ADMIN_ROLES)->exists();
    }

    private static function current(Request $request): ?int
    {
        $token = $request->cookie('market_visit');
        if (! is_string($token) || ! preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return null;
        }

        return DB::table('storefront_visits')->where('fingerprint', hash('sha256', $token))
            ->where('seen_at', '>', now()->subMinutes(30))->value('id');
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if ($request->method() !== 'GET' || ! $response->isOk()
            || ! $request->routeIs('storefront.home', 'storefront.page', 'storefront.category', 'storefront.brand', 'storefront.catalog', 'storefront.product', 'storefront.cart', 'storefront.checkout', 'storefront.wishlist')) {
            return $response;
        }

        rescue(function () use ($request, $response): void {
            if (! self::eligible($request)) {
                return;
            }
            $id = self::current($request);
            $token = $request->cookie('market_visit');
            if ($id) {
                DB::table('storefront_visits')->where('id', $id)->update(['seen_at' => now()]);
            } else {
                $token = bin2hex(random_bytes(32));
                DB::table('storefront_visits')->insert(['fingerprint' => hash('sha256', $token), 'started_at' => now(), 'seen_at' => now()]);
            }
            $response->headers->setCookie(cookie('market_visit', $token, 30, '/', null, true, true, false, 'lax'));
            $response->headers->set('Cache-Control', 'private, no-store');
        });

        return $response;
    }

    public static function attributeQuote(Request $request, int $checkout): void
    {
        rescue(function () use ($request, $checkout): void {
            if (self::eligible($request) && ($id = self::current($request))) {
                DB::table('visit_quotes')->insert(['visit_id' => $id, 'checkout_session_id' => $checkout]);
            }
        });
    }
}
