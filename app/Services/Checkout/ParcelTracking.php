<?php

namespace App\Services\Checkout;

use App\Models\Order;
use App\Models\SellerOrder;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ParcelTracking
{
    /** @return array<string,list<string>> */
    public static function rules(bool $required = true): array
    {
        return [
            'carrier_name' => ['required', 'string', 'max:100', 'not_regex:/[\x00-\x1F\x7F]/'],
            'tracking_number' => [$required ? 'required' : 'nullable', 'string', 'max:150', 'not_regex:/[\x00-\x1F\x7F]/'],
        ];
    }

    public static function ensureAvailable(SellerOrder $group, string $carrier, ?string $number, ?int $except = null): void
    {
        if ($number === null) {
            return;
        }
        $duplicate = $group->shipments()->when($except, fn ($query) => $query->whereKeyNot($except))
            ->whereRaw('LOWER(TRIM(carrier_name)) = LOWER(?) AND LOWER(TRIM(tracking_number)) = LOWER(?)', [$carrier, $number])->exists();
        abort_if($duplicate, 409, 'Tracking number already assigned.');
    }

    public function correct(Request $request, SellerOrder $group, int $parcel, bool $admin): Shipment
    {
        $data = $request->validate(self::rules() + [
            'previous_carrier' => 'required|string|max:100',
            'previous_number' => 'present|nullable|string|max:150',
        ]);

        return DB::transaction(function () use ($request, $group, $parcel, $data, $admin): Shipment {
            $order = Order::query()->lockForUpdate()->findOrFail($group->order_id);
            $locked = SellerOrder::query()->lockForUpdate()->findOrFail($group->id);
            $shipment = $locked->shipments()->lockForUpdate()->findOrFail($parcel);
            $editable = $locked->status === 'packed' && $shipment->status === 'created';
            $transit = $admin && in_array($locked->status, ['packed', 'shipped'], true) && $shipment->status === 'in_transit';
            abort_unless(($editable || $transit) && ! $shipment->delivered_at, 409, 'Tracking can no longer be changed.');
            abort_unless($shipment->carrier_name === $data['previous_carrier'] && (string) $shipment->tracking_number === (string) $data['previous_number'], 409, 'Tracking changed. Reload the order.');
            self::ensureAvailable($locked, $data['carrier_name'], $data['tracking_number'], $parcel);
            $shipment->fill(['carrier_name' => $data['carrier_name'], 'tracking_number' => $data['tracking_number']]);
            if (! $shipment->isDirty()) {
                return $shipment;
            }
            $shipment->save();
            $order->histories()->create(['seller_order_id' => $locked->id, 'actor_id' => $request->user()->id, 'from_status' => $locked->status, 'to_status' => 'tracking_updated', 'reason' => 'Parcel #'.$parcel.' tracking updated', 'source' => $admin ? 'admin' : 'seller']);
            if ($admin) {
                DB::table('marketplace_audits')->insert(['actor_id' => $request->user()->id, 'action' => 'admin.orders.tracking', 'method' => 'POST', 'entities' => json_encode(['order_id' => $order->id, 'seller_order_id' => $locked->id, 'shipment_id' => $parcel], JSON_THROW_ON_ERROR), 'response_status' => 302, 'created_at' => now()]);
            }

            return $shipment;
        }, 3);
    }
}
