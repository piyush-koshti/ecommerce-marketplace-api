<?php

namespace App\Services\Checkout;

use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SellerOrder;
use App\Models\StockReservation;
use App\Services\OrderNotices;
use App\Services\SellerFinance;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class OrderAdjustments
{
    public function __construct(private HistoricalPricing $pricing) {}

    public function rows(SellerOrder $group): Collection
    {
        return DB::table('order_adjustments')->where('seller_order_id', $group->id)->orderBy('id')->get();
    }

    /** @return array<int,int> */
    public function quantities(Collection $rows): array
    {
        $used = [];
        foreach ($rows->whereNotIn('status', ['declined', 'requested']) as $row) {
            foreach (json_decode($row->lines, true, flags: JSON_THROW_ON_ERROR) as $id => $line) {
                $used[$id] = ($used[$id] ?? 0) + $line['quantity'];
            }
        }

        return $used;
    }

    public function returnDeadline(SellerOrder $group, OrderItem $item): ?Carbon
    {
        if ($group->status !== 'delivered') {
            return null;
        }
        $product = $item->variant?->product;
        $delivered = $group->shipments->first(fn ($shipment) => $shipment->status === 'delivered' && $shipment->items->contains('order_item_id', $item->id))?->delivered_at;
        if (! $product || ! $delivered) {
            return null;
        }
        $days = config("marketplace.returns.products.$product->id", config("marketplace.returns.categories.$product->category_id", config('marketplace.returns.days')));

        return ctype_digit((string) $days) && $days > 0 && $days <= 3650 ? $delivered->copy()->addDays((int) $days) : null;
    }

    public function describe(Order $order): void
    {
        try {
            $prices = $this->pricing->groups($order);
        } catch (HttpException $error) {
            $order->setAttribute('pricing_review_required', true);
            $prices = collect();
        }
        $rows = DB::table('order_adjustments')->whereIn('seller_order_id', $order->sellerOrders->modelKeys())->get();
        if ($order->sellerOrders->contains('status', 'delivered')) {
            $order->loadMissing('sellerOrders.items.variant.product', 'sellerOrders.shipments.items');
        }
        $events = DB::table('adjustment_events')->whereIn('order_adjustment_id', $rows->pluck('id'))->orderBy('id')->get(['order_adjustment_id', 'status', 'created_at', 'reason'])->groupBy('order_adjustment_id');
        $collections = DB::table('cod_collections')->whereIn('seller_order_id', $order->sellerOrders->modelKeys())->get()->keyBy('seller_order_id');
        $due = 0;
        foreach ($order->sellerOrders as $group) {
            $all = $rows->where('seller_order_id', $group->id);
            $cancel = $all->where('kind', 'cancel');
            $used = $this->quantities($cancel);
            $claimed = $this->quantities($all);
            foreach ($group->items as $item) {
                $deadline = $this->returnDeadline($group, $item);
                $item->unsetRelation('variant');
                if ($deadline?->isFuture() && ! $all->contains('status', 'requested') && $prices->isNotEmpty()) {
                    $item->setAttribute('return_until', $deadline->toDateString());
                    $item->setAttribute('returnable_quantity', $item->quantity - ($claimed[$item->id] ?? 0));
                }
                $item->setAttribute('remaining_quantity', $item->quantity - ($used[$item->id] ?? 0));
            }
            $group->setAttribute('adjustments', $all->map(fn (object $row): array => [
                'id' => $row->id, 'kind' => $row->kind, 'status' => $row->status, 'amount' => CheckoutPricing::decimal($row->amount_minor),
                'events' => $events->get($row->id), 'lines' => json_decode($row->lines, true),
            ])->values());
            if ($prices->has($group->id) && $order->payment_method === 'cod' && $order->payment_status === 'pending') {
                $amount = $prices[$group->id]['amount'] - $cancel->where('status', 'adjusted')->sum('amount_minor');
                if ($group->status === 'cancelled' && $amount !== 0) {
                    $order->setAttribute('pricing_review_required', true);

                    continue;
                }
                if ($collections->has($group->id)) {
                    if ((int) $collections[$group->id]->amount_minor !== $amount) {
                        $order->setAttribute('pricing_review_required', true);

                        continue;
                    }
                    $amount = 0;
                }
                $group->setAttribute('collection_due', CheckoutPricing::decimal($amount));
                $due += $amount;
            }
        }
        if ($prices->isNotEmpty() && ! $order->pricing_review_required && $order->payment_method === 'cod' && $order->payment_status === 'pending') {
            $order->setAttribute('collection_due', CheckoutPricing::decimal($due));
        }
    }

    /** @param array<int,int>|null $requested */
    public function open(Order $order, SellerOrder $group, ?array $requested, int $actor, string $reason, string $kind = 'cancel', ?string $evidence = null): int
    {
        $price = $this->pricing->groups($order)[$group->id];
        $rows = $this->rows($group);
        abort_if($rows->contains('status', 'requested'), 409, 'A request is already awaiting review.');
        $used = $this->quantities($rows);
        $lines = [];
        $remaining = 0;
        $items = $group->items->keyBy('id');
        abort_if($requested !== null && array_diff_key($requested, $items->all()), 422, 'Invalid item selection.');
        foreach ($items as $id => $item) {
            $before = $used[$id] ?? 0;
            $left = $item->quantity - $before;
            $quantity = $requested === null ? $left : (int) ($requested[$id] ?? 0);
            abort_if($quantity < 0 || $quantity > $left, 422, 'Quantity exceeds the remaining purchase.');
            $remaining += $left - $quantity;
            if (! $quantity) {
                continue;
            }
            abort_if(DB::table('replacements')->where('order_item_id', $id)->lockForUpdate()->first(), 409, 'Replacement already requested.');
            $total = $price['items'][$id];
            $lines[$id] = ['quantity' => $quantity, 'amount_minor' => intdiv($total * ($before + $quantity), $item->quantity) - intdiv($total * $before, $item->quantity)];
        }
        abort_if(! $lines, 422, 'Select at least one unit.');
        $shipping = $remaining === 0 && $kind === 'cancel' ? $price['shipping'] : 0;
        $amount = array_sum(array_column($lines, 'amount_minor')) + $shipping;
        $intent = null;
        if ($order->payment_method === 'online') {
            $intent = $order->paymentIntents()->where('provider', 'razorpay')->whereNotNull('captured_at')->whereNotNull('provider_payment_id')->lockForUpdate()->get();
            abort_unless($intent->count() === 1 && $intent->first()->currency === $order->currency && $intent->first()->amount_minor === CheckoutPricing::minor((string) $order->grand_total), 409, 'Capture needs review.');
            $intent = $intent->first();
            $allocated = DB::table('order_adjustments')->where('payment_intent_id', $intent->id)->where('status', '!=', 'declined')->sum('amount_minor');
            abort_if($allocated + $amount > $intent->amount_minor, 409, 'Capture limit exceeded.');
        } else {
            abort_unless($order->payment_method === 'cod' && ($kind === 'return' || $order->payment_status === 'pending'), 409);
        }
        $id = DB::table('order_adjustments')->insertGetId([
            'seller_order_id' => $group->id, 'requested_by' => $actor, 'payment_intent_id' => $intent?->id,
            'kind' => $kind, 'previous_status' => $group->status, 'status' => 'requested', 'amount_minor' => $amount,
            'shipping_minor' => $shipping, 'lines' => json_encode($lines, JSON_THROW_ON_ERROR), 'evidence' => $evidence,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->record($id, $actor, 'requested', $reason);

        return $id;
    }

    public function record(int $id, int $actor, string $status, string $reason): void
    {
        DB::table('order_adjustments')->where('id', $id)->update(['status' => $status, 'updated_at' => now()]);
        $event = DB::table('adjustment_events')->insertGetId(['order_adjustment_id' => $id, 'actor_id' => $actor, 'status' => $status, 'reason' => $reason, 'created_at' => now()]);
        $row = DB::table('order_adjustments')->find($id);
        $group = SellerOrder::findOrFail($row->seller_order_id);
        if (($row->kind === 'cancel' && in_array($status, ['adjusted', 'refund_pending'], true)) || ($row->kind === 'return' && $status === 'refunded')) {
            app(SellerFinance::class)->adjustment($id);
        }
        $notices = app(OrderNotices::class);
        $values = [':number' => $group->seller_order_number, ':kind' => $row->kind, ':status' => $status];
        if ($group->order->user_id) {
            $notices->queue($group->order->user_id, 'adjustment-'.$event, 'adjustment', $values, true);
        }
        foreach ($group->sellerAccount->users()->wherePivot('status', 'active')->wherePivot('membership_role', 'owner')->pluck('users.id') as $owner) {
            $notices->queue($owner, 'seller-adjustment-'.$event, 'seller', $values);
        }
    }

    public function decide(Order $order, SellerOrder $group, int $actor, string $decision, string $reason): string
    {
        $rows = $this->rows($group)->where('kind', 'cancel');
        $request = $rows->firstWhere('status', 'requested');
        if (! $request && $rows->isEmpty() && $group->status === 'cancellation_requested') {
            $prior = $order->histories()->where('seller_order_id', $group->id)->where('to_status', 'cancellation_requested')->latest('id')->firstOrFail();
            abort_unless(in_array($prior->from_status, ['confirmed', 'accepted', 'processing'], true), 409);
            if ($decision === 'declined') {
                return $prior->from_status;
            }
            abort(409, 'Legacy request requires a new customer quantity selection. Decline and request resubmission.');
        }
        if (! $request) {
            abort_unless($rows->isEmpty() && $order->payment_method === 'cod' && $decision === 'cancelled' && $group->status !== 'cancellation_requested', 409, 'An explicit customer request is required.');
            $id = $this->open($order, $group, null, $actor, $reason);
            $request = DB::table('order_adjustments')->find($id);
        }
        if ($decision === 'declined') {
            $this->record($request->id, $actor, 'declined', $reason);

            return $request->previous_status;
        }
        abort_unless($request->payment_intent_id ? in_array($order->payment_status, ['paid', 'partially_refunded'], true) : $order->payment_status === 'pending', 409);
        $this->pricing->groups($order);
        $used = $this->quantities($rows);
        $lines = json_decode($request->lines, true, flags: JSON_THROW_ON_ERROR);
        $remaining = 0;
        foreach ($group->items->sortBy('seller_offer_id') as $item) {
            $quantity = $lines[$item->id]['quantity'] ?? 0;
            $left = $item->quantity - ($used[$item->id] ?? 0) - $quantity;
            abort_if($left < 0, 409);
            $remaining += $left;
            if (! $quantity) {
                continue;
            }
            $matches = StockReservation::where('reference_type', 'seller_order')->where('reference_id', (string) $group->id)
                ->whereIn('status', ['committed', 'partly_reversed'])->whereHas('inventoryItem', fn ($query) => $query->where('seller_offer_id', $item->seller_offer_id))
                ->lockForUpdate()->get();
            abort_unless($matches->count() === 1 && $matches->first()->quantity === $item->quantity, 409, 'Committed stock needs review.');
            $reservation = $matches->first();
            $stock = $reservation->inventoryItem()->lockForUpdate()->firstOrFail();
            $this->restore($stock, $quantity, $actor, $request->id, 'order_cancel_restore');
            if (! $left) {
                $reservation->update(['status' => 'reversed', 'released_at' => now()]);
            } else {
                $reservation->update(['status' => 'partly_reversed']);
            }
        }
        $this->record($request->id, $actor, $request->payment_intent_id && $request->amount_minor ? 'refund_pending' : 'adjusted', $reason);

        return $remaining ? $request->previous_status : 'cancelled';
    }

    public function restore(InventoryItem $stock, int $quantity, int $actor, int $id, string $type): void
    {
        $before = $stock->quantity_on_hand;
        $stock->increment('quantity_on_hand', $quantity);
        $stock->increment('lock_version');
        $stock->movements()->create(['actor_id' => $actor, 'movement_type' => $type, 'reason' => 'Approved order adjustment',
            'reference_type' => 'order_adjustment', 'reference_id' => (string) $id, 'quantity_change' => $quantity,
            'quantity_before' => $before, 'quantity_after' => $before + $quantity]);
    }
}
