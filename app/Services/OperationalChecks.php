<?php

namespace App\Services;

use App\Models\InventoryItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OperationalChecks
{
    /** @return array<string,bool> */
    public function configuration(): array
    {
        $settings = config('marketplace.operations');
        $proxies = $settings['trusted_proxies'];
        $retention = $settings['backup_retention_days'];
        $staging = strtolower(rtrim((string) $settings['staging_origin'], '/'));
        $production = strtolower(rtrim((string) $settings['production_origin'], '/'));
        $current = strtolower(rtrim((string) config('app.url'), '/'));
        $origin = static fn (string $url): bool => filter_var($url, FILTER_VALIDATE_URL) && str_starts_with($url, 'https://')
            && count(array_diff(array_keys(parse_url($url)), ['scheme', 'host', 'port'])) === 0;

        return [
            'Distinct staging and production HTTPS origins' => $origin($staging) && $origin($production)
                && parse_url($staging, PHP_URL_HOST) !== parse_url($production, PHP_URL_HOST)
                && $current === match (app()->environment()) {
                    'staging' => $staging,
                    'production' => $production,
                    default => null,
                },
            'Ingress declared as direct or explicit proxy IP addresses' => $proxies === 'direct' || (filled($proxies)
                && collect(explode(',', $proxies))->every(fn (string $address): bool => (bool) filter_var(trim($address), FILTER_VALIDATE_IP))),
            'Backup retention days specified' => filter_var($retention, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false,
            'Alert, worker and backup contacts assigned' => filled($settings['alert_owner']) && filled($settings['worker_owner']) && filled($settings['backup_owner']),
            'Voucher accounting mapping supplied' => filled(config('marketplace.voucher_ledger_mapping')),
        ];
    }

    /** @return array<string,bool> */
    public function reconciliation(): array
    {
        $stock = Schema::hasTable('inventory_items') && Schema::hasTable('stock_movements') && Schema::hasTable('stock_reservations');
        $financial = Schema::hasTable('seller_settlements') && Schema::hasTable('settlement_entries') && Schema::hasTable('seller_ledger');

        return [
            'Inventory matches reservations and movements' => $stock && ! DB::query()
                ->fromSub(InventoryItem::select(['quantity_on_hand', 'quantity_reserved'])->withReconciliation(), 'stock')
                ->whereColumn('quantity_reserved', '!=', 'active_holds')->orWhereColumn('quantity_on_hand', '!=', 'last_count')->exists(),
            'Seller settlements reconcile' => $financial && $this->settlementsMatch(),
        ];
    }

    private function settlementsMatch(): bool
    {
        $review = app(SettlementReview::class);

        return DB::table('seller_settlements')->orderBy('id')->chunkById(100, function ($batches) use ($review): bool {
            $entries = DB::table('settlement_entries as e')->leftJoin('seller_ledger as l', 'l.id', '=', 'e.ledger_id')
                ->whereIn('e.seller_settlement_id', $batches->pluck('id'))
                ->get(['e.seller_settlement_id', 'e.ledger_id', 'e.claimed_ledger_id', 'l.seller_account_id', 'l.amount_minor', 'l.commission_minor'])
                ->groupBy('seller_settlement_id');

            return $batches->every(fn (object $batch): bool => $review->statementMatches($batch, $entries->get($batch->id, [])));
        });
    }
}
