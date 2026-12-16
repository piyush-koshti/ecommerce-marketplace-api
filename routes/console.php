<?php

use App\Models\Order;
use App\Services\Checkout\HistoricalPricing;
use App\Services\OrderNotices;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Symfony\Component\HttpKernel\Exception\HttpException;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Opt-in backups; disabled until the operator configures a schedule.
if (config('marketplace.backup.schedule_enabled')) {
    Schedule::command('marketplace:app-backup')->cron(config('marketplace.backup.cron'))->withoutOverlapping();
    Schedule::command('marketplace:db-backup')
        ->cron(config('marketplace.backup.cron'))->withoutOverlapping();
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
        $missing = collect($order->pricing_snapshot['lines'])->contains(function (array $line): bool {
            foreach (['seller_gst.address', 'seller_gst.gstin', 'seller_gst.legal_name', 'tax_rule.hsn'] as $path) {
                if (blank(data_get($line, $path))) {
                    return true;
                }
            }

            return false;
        });
        if ($missing) {
            $incomplete++;
            $this->warn("Order #{$order->id} needs invoice field review.");
        }
    }
    $this->info("Orders checked $checked, mapped NULL items $fallback, invalid pricing $invalid, incomplete fields $incomplete.");

    return $invalid || $incomplete ? 1 : 0;
})->purpose('Read-only historical invoice mapping and identity check');
