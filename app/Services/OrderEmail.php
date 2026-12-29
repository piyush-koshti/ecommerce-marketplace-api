<?php

namespace App\Services;

use App\Models\Order;
use App\Models\SellerAccount;
use App\Models\User;
use App\Services\Checkout\CheckoutPricing;
use Illuminate\Mail\Message;

class OrderEmail
{
    public static function styles(SellerAccount $seller): array
    {
        $name = $seller->display_name ?: $seller->legal_business_name;

        return ['platform' => '', 'branded' => $name, 'fulfilment' => $name.' - Review the items and current fulfilment status in your seller dashboard.'];
    }

    /** @param array{order:int,seller_group?:int,invoice?:string,group?:int,attach?:bool} $context */
    public function compose(User $user, array $context): array
    {
        $order = Order::findOrFail($context['order']);
        $seller = isset($context['seller_group']);
        if ($seller) {
            $group = $order->sellerOrders()->findOrFail($context['seller_group']);
            abort_unless($user->sellerAccounts()->whereKey($group->seller_account_id)->where('seller_accounts.status', 'approved')
                ->wherePivot('status', 'active')->wherePivot('membership_role', 'owner')->exists(), 403);
            $groups = collect([$group->load('items')]);
        } else {
            abort_unless($order->user_id === $user->id, 403);
            $groups = $order->sellerOrders()->with('items')->get();
        }
        $lines = [app(StorefrontContent::class)->settings()['brand_name'] ?? config('storefront.brand_name')];
        if ($seller && ! empty($context['heading'])) {
            $lines[] = $context['heading'];
        }
        $attachments = [];
        if (isset($context['invoice'])) {
            $selected = $groups->firstWhere('id', $context['group']);
            abort_unless($selected, 403);
            $number = $context['invoice'];
            $lines[] = 'Invoice '.$number.' / '.$selected->seller_order_number;
            if ($context['attach'] ?? true) {
                $attachments[$number.'.pdf'] = app(IssuedInvoice::class)->bytes($order, $selected, $number);
            }
        } else {
            if (! $seller) {
                $lines[] = 'Order '.$order->order_number.' / Payment status: '.$order->payment_status;
            }
            foreach ($groups as $sale) {
                $lines[] = $sale->seller_order_number.' / '.$sale->items->first()?->seller_name;
                $subtotal = 0;
                foreach ($sale->items as $item) {
                    $lines[] = trim($item->product_name.' '.$item->variant_name).' / '.$item->quantity.' x '.$order->currency.' '.$item->unit_price.' / '.$item->line_total;
                    $subtotal += CheckoutPricing::minor((string) $item->line_total);
                }
                $lines[] = 'Items subtotal '.$order->currency.' '.CheckoutPricing::decimal($subtotal);
            }
            if (! $seller) {
                foreach (['subtotal', 'discount_total', 'shipping_total', 'tax_total', 'grand_total'] as $field) {
                    $lines[] = str($field)->headline().' '.$order->currency.' '.$order->$field;
                }
            }
        }
        $lines[] = StorefrontSeo::url($seller ? route('storefront.seller') : route('storefront.order', $order->id));

        return ['text' => implode("\n", $lines), 'attachments' => $attachments];
    }

    public function populate(Message $message, User $user, array $snapshot, string $body, array $facts): void
    {
        $message->to($user->email)->subject($snapshot['subject'] ?? 'Order update');
        if (isset($snapshot['html']) || $facts) {
            $html = $snapshot['html'] ?? nl2br(e($body));
            if ($facts) {
                $html .= '<hr><p>'.nl2br(e($facts['text'])).'</p>';
            }
            $message->getSymfonyMessage()->html($html);
        }
        foreach ($facts['attachments'] ?? [] as $name => $pdf) {
            $message->attachData($pdf, $name, ['mime' => 'application/pdf']);
        }
    }
}
