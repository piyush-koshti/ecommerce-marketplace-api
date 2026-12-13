<?php

namespace Database\Seeders;

use App\Models\CheckoutRule;
use App\Models\SellerAccount;
use App\Models\SellerOffer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoCheckoutSeeder extends Seeder
{
    private const DESTINATIONS = [380001 => '24', 382445 => '24', 395003 => '24', 400001 => '27', 110001 => '07'];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Synthetic checkout rules require local or testing.');
        }

        DB::transaction(function (): void {
            $sellers = SellerAccount::where('status', 'approved')->whereIn('slug', array_map(fn (int $number): string => 'demo-qa-seller-'.$number, range(1, 5)))->get();
            foreach ($sellers as $seller) {
                $number = (int) substr($seller->slug, -1);
                $this->add('seller_gst', $seller->id, 'profile', [
                    'legal_name' => 'Synthetic demo seller '.$number, 'state_code' => '24', 'gstin' => sprintf('24DEMOQ%04dX1Z0', $number),
                ]);
                if (! CheckoutRule::where('type', 'shipping')->whereIn('scope', [0, $seller->id])->where('code', '*')->exists()) {
                    foreach (self::DESTINATIONS as $pin => $state) {
                        $this->add('shipping', $seller->id, (string) $pin, [
                            'serviceable' => true, 'state_code' => $state, 'charge' => (string) (20 + 5 * $number + ($state === '24' ? 0 : 20)),
                            'free_above' => '3000', 'gst_rate' => '18', 'gst_mode' => 'exclusive',
                        ]);
                    }
                }
            }

            $offers = SellerOffer::with('variant.product')->whereIn('seller_account_id', $sellers->modelKeys())
                ->where('status', 'active')->where('seller_sku', 'like', 'DEMO-QA-%')->get();
            foreach ($offers as $offer) {
                $product = $offer->variant?->product;
                if (! $offer->variant?->is_active || $product?->status !== 'approved' || ! str_starts_with($product->slug, 'demo-qa-')) {
                    continue;
                }
                [$rate,$mode] = match ($product->category_id % 3) {
                    0 => ['0', 'exclusive'],
                    1 => ['12', 'inclusive'],
                    2 => ['18', 'exclusive'],
                };
                $this->add('tax', 0, (string) $offer->id, ['offer_id' => (string) $offer->id, 'rate' => $rate, 'mode' => $mode, 'hsn' => '0000']);
            }
        });
    }

    private function add(string $type, int $scope, string $code, array $settings): void
    {
        CheckoutRule::firstOrCreate(compact('type', 'scope', 'code'), ['settings' => ['synthetic_demo' => true, ...$settings]]);
    }
}
