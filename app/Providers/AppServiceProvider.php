<?php

namespace App\Providers;

use App\Models\Category;
use App\Notifications\EmailOtpNotification;
use App\Services\CampaignProvider;
use App\Services\NoticeEmail;
use App\Services\SimulatedCampaignProvider;
use App\Services\StorefrontContent;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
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
        $this->app->bind(CampaignProvider::class, SimulatedCampaignProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\View::composer('storefront.partials.header', function (View $view): void {
            $roots = request()->routeIs('storefront.home') ? ($view->getData()['categories'] ?? null) : null;
            $roots ??= Category::where('is_active', true)->whereNull('parent_id')
                ->orderBy('sort_order')->orderBy('name')->orderBy('id')->limit(10)->get(['id', 'name', 'slug']);
            $roots->load(['children' => fn ($children) => $children->where('is_active', true)
                ->orderBy('name')->orderBy('id')->limit(8)->select(['id', 'parent_id', 'name', 'slug'])]);
            $view->with('departments', $roots);
        });
        \Illuminate\Support\Facades\View::composer('storefront.partials.footer', function (View $view): void {
            $content = app(StorefrontContent::class);
            $ready = Schema::hasTable('storefront_content');
            $view->with('pages', $ready ? $content->published('page')->get(['title', 'slug']) : collect());
            $view->with('hasFaq', $ready && $content->published('faq')->exists());
        });
        Queue::after(function (JobProcessed $event): void {
            if ($event->connectionName === config('queue.default') && in_array(config('queue.connections.'.$event->connectionName.'.driver'), ['database', 'redis'], true) && ! $event->job->isReleased() && ! $event->job->hasFailed()) {
                rescue(fn () => Cache::put('marketplace.worker.last_processed', now()->timestamp, now()->addDay()), null, false);
            }
        });
        Event::listen(NotificationSent::class, function (NotificationSent $event): void {
            if ($event->channel === 'mail' && $event->response === null && ($event->notification instanceof ResetPassword || $event->notification instanceof EmailOtpNotification)) {
                throw new \RuntimeException('Security email was not accepted.');
            }
        });

        ResetPassword::createUrlUsing(NoticeEmail::resetUrl(...));

        RateLimiter::for('api', function (Request $request) {
            $key = $request->user()
                ? 'user:'.$request->user()->getAuthIdentifier()
                : 'ip:'.$request->ip();

            return Limit::perMinute(60)->by($key);
        });
    }
}
