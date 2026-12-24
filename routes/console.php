<?php

use App\Models\Order;
use App\Services\Checkout\HistoricalPricing;
use App\Services\OrderNotices;
use App\Services\StorefrontContent;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;
use Symfony\Component\HttpKernel\Exception\HttpException;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function (): void {
    Cache::put('marketplace.scheduler.last_tick', now()->timestamp, now()->addDay());
})->name('marketplace:scheduler-heartbeat')->everyMinute();

// Opt-in backups; disabled until the operator configures a schedule.
if (config('marketplace.backup.schedule_enabled')) {
    $cron = config('marketplace.backup.cron');
    if (app()->runningInConsole() && str_starts_with($_SERVER['argv'][1] ?? '', 'schedule:')) {
        $time = app(StorefrontContent::class)->settings()['backup_time'] ?? null;
        if ($time && preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/D', $time, $parts)) {
            $cron = (int) $parts[2].' '.(int) $parts[1].' * * *';
        }
    }
    Schedule::command('marketplace:app-backup')->cron($cron)->withoutOverlapping();
    Schedule::command('marketplace:db-backup')
        ->cron($cron)->withoutOverlapping();
}

Artisan::command('marketplace:recover-notices', function (): void {
    app(OrderNotices::class)->recover();
})->purpose('Recover stale notices and flag ambiguous provider submissions');
Schedule::command('marketplace:recover-notices')->everyFiveMinutes()->withoutOverlapping();

Artisan::command('marketplace:invoice-review', function (HistoricalPricing $pricing): int {
    $checked = $fallback = $invalid = $incomplete = 0;
    foreach (Order::query()->with('sellerOrders.items')->lazyById(100) as $order) {
        $checked++;
        try {
            $pricing->groups($order);
        } catch (HttpException $error) {
            if ($error->getStatusCode() !== 409) {
                throw $error;
            }
            $invalid++;
            $this->warn("Order #{$order->id} needs pricing review.");

            continue;
        }
        $fallback += $order->sellerOrders->sum(fn ($group): int => $group->items->whereStrict('tax_snapshot', null)->count());
        $missing = $pricing->missingInvoiceFields($order);
        if ($missing) {
            $incomplete++;
            $this->warn("Order #{$order->id} needs invoice field review.");
        }
    }
    $this->info("Orders checked $checked, mapped NULL items $fallback, invalid pricing $invalid, incomplete fields $incomplete.");

    return $invalid || $incomplete ? 1 : 0;
})->purpose('Read-only historical invoice mapping and identity check');
