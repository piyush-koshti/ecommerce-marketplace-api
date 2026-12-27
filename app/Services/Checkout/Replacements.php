<?php

namespace App\Services\Checkout;

use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Inventory\StockReservationService;
use App\Support\IsolatedSimulation;
use App\Support\MarketplaceLabels;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Replacements
{
    public function __construct(private OrderAdjustments $adjustments, private StockReservationService $stock) {}

    /** Only pass groups already scoped to the current viewer. */
    public function describe(Collection $groups, bool $buyer = false): void
    {
        if (! IsolatedSimulation::available()) {
            return;
        }
        IsolatedSimulation::ensure();
        $items = $groups->flatMap->items;
        $rows = DB::table('replacements as r')->leftJoin('stock_reservations as s', 's.id', '=', 'r.reservation_id')
            ->leftJoin('inventory_items as stock', 'stock.id', '=', 's.inventory_item_id')
            ->whereIn('r.order_item_id', $items->pluck('id'))
            ->get(['r.*', 's.reference_type', 's.reference_id', 's.status as hold', 's.quantity as units', 'stock.seller_offer_id'])->keyBy('order_item_id');
        $sent = $rows->isEmpty() ? null : MarketplaceLabels::display(false, true)['replacement_sent']['label'];
        foreach ($items as $item) {
            $row = $rows->get($item->id);
            if (! $row) {
                if ($buyer && $item->returnable_quantity > 0 && $item->returnable_quantity === $item->remaining_quantity) {
                    $item->setAttribute('can_request_replacement', true);
                }

                continue;
            }
            $dispatched = $row->status === 'shipped' && preg_match('/^QA-[A-Z0-9-]{1,77}$/D', (string) $row->shipment_reference)
                && $row->hold === 'committed' && $row->reference_type === 'replacement' && (string) $row->reference_id === (string) $row->id
                && $row->units === $row->quantity && $row->seller_offer_id === $item->seller_offer_id;
            $state = $dispatched ? 'replacement_sent' : (in_array($row->status, ['requested', 'approved'], true) ? $row->status : 'review');
            $item->setAttribute('replacement', [
                'id' => $row->id, 'quantity' => $row->quantity, 'status' => $state,
                'label' => $dispatched ? $sent : 'Replacement '.$state,
                'reference' => $dispatched ? $row->shipment_reference : null, 'updated_at' => $row->updated_at,
            ]);
            if ($buyer) {
                $item->setAttribute('returnable_quantity', 0);
            }
        }
    }

    public function request(User $buyer, int $itemId, int $quantity): int
    {
        IsolatedSimulation::ensure();

        return DB::transaction(function () use ($buyer, $itemId, $quantity): int {
            $original = OrderItem::findOrFail($itemId);
            $order = Order::where('user_id', $buyer->id)->lockForUpdate()->findOrFail($original->sellerOrder->order_id);
            $group = $order->sellerOrders()->lockForUpdate()->findOrFail($original->seller_order_id);
            $item = $group->items()->lockForUpdate()->findOrFail($itemId);
            abort_if($buyer->suspended_at || ! $buyer->hasVerifiedEmail(), 403);
            abort_unless($this->adjustments->returnDeadline($group, $item)?->isFuture(), 409);
            abort_if(DB::table('replacements')->where('order_item_id', $itemId)->lockForUpdate()->first(), 409);
            $rows = DB::table('order_adjustments')->where('seller_order_id', $group->id)->lockForUpdate()->get();
            foreach ($rows as $row) {
                if ($row->status !== 'declined' && ($row->kind !== 'cancel' || $row->status === 'requested')) {
                    abort_if(isset(json_decode($row->lines, true, flags: JSON_THROW_ON_ERROR)[$itemId]), 409);
                }
            }
            $used = $this->adjustments->quantities($rows);
            $delivered = $group->shipments->where('status', 'delivered')->flatMap->items->where('order_item_id', $itemId)->sum('quantity');
            abort_unless($quantity > 0 && $quantity <= min($delivered, $item->quantity - ($used[$itemId] ?? 0)), 422);
            $id = DB::table('replacements')->insertGetId(['order_item_id' => $itemId, 'quantity' => $quantity, 'status' => 'requested', 'created_at' => now(), 'updated_at' => now()]);
            $this->audit($buyer, $id, 'requested');

            return $id;
        });
    }

    public function approve(User $admin, int $id): void
    {
        IsolatedSimulation::ensure();
        DB::transaction(function () use ($admin, $id): void {
            abort_unless($admin->canEnterAdministration() && ($admin->hasRole('super_admin') || $admin->hasRole('operations_admin')) && $admin->hasAdminPermission('orders.manage'), 403);
            abort_unless(DB::table('replacements')->where('id', $id)->where('status', 'requested')->update(['status' => 'approved', 'updated_at' => now()]) === 1, 409);
            $this->audit($admin, $id, 'approved');
        });
    }

    public function ship(User $seller, int $id, string $reference): void
    {
        IsolatedSimulation::ensure();
        DB::transaction(function () use ($seller, $id, $reference): void {
            $request = DB::table('replacements')->where('id', $id)->lockForUpdate()->firstOrFail();
            $item = OrderItem::findOrFail($request->order_item_id);
            $account = $item->sellerOrder->seller_account_id;
            abort_unless(! $seller->suspended_at && in_array($account, $seller->managedOrderAccounts(), true), 403);
            abort_unless($request->status === 'approved', 409);
            abort_unless(preg_match('/^QA-[A-Z0-9-]{1,77}$/D', $reference), 422);
            abort_if(DB::table('replacements')->where('shipment_reference', $reference)->exists(), 409);
            $inventory = InventoryItem::where('seller_offer_id', $item->seller_offer_id)->whereHas('offer', fn ($query) => $query->where('seller_account_id', $account)->where('product_variant_id', $item->product_variant_id))->firstOrFail();
            $hold = $this->stock->reserve($inventory, 'replacement', (string) $id, $request->quantity);
            $this->stock->commit($hold, $seller->id);
            DB::table('replacements')->where('id', $id)->update(['status' => 'shipped', 'reservation_id' => $hold->id, 'shipment_reference' => $reference, 'updated_at' => now()]);
            $this->audit($seller, $id, 'shipped');
        });
    }

    private function audit(User $actor, int $id, string $status): void
    {
        DB::table('marketplace_audits')->insert(['actor_id' => $actor->id, 'action' => 'synthetic.replacement.'.$status, 'method' => 'TEST', 'entities' => json_encode(['replacement_id' => $id], JSON_THROW_ON_ERROR), 'response_status' => 200, 'created_at' => now()]);
    }
}
