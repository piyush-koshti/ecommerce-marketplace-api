<?php

namespace App\Providers;

use App\Services\StorefrontContent;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\View::composer('storefront.partials.footer', function (View $view): void {
            $content = app(StorefrontContent::class);
            $ready = Schema::hasTable('storefront_content');
            $view->with('pages', $ready ? $content->published('page')->get(['title', 'slug']) : collect());
            $view->with('hasFaq', $ready && $content->published('faq')->exists());
        });
        ResetPassword::createUrlUsing(function ($user, string $token): string {
            return route('storefront.auth', [
                'page' => 'reset-password',
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]);
        });

        RateLimiter::for('api', function (Request $request) {
            $key = $request->user()
                ? 'user:'.$request->user()->getAuthIdentifier()
                : 'ip:'.$request->ip();

            return Limit::perMinute(60)->by($key);
        });
    }
}
