<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\SellerAccount;
use App\Models\SellerOffer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MarketplaceDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Demo data is restricted to local/testing environments.');
        }

        $catalog = [
            'Electronics' => ['Audio' => ['Wireless Headphones', 'Bluetooth Speaker', 'Wired Earphones', 'Soundbar'], 'Computing' => ['Wireless Mouse', 'Mechanical Keyboard', 'Laptop Stand'], 'Mobile' => ['USB Charger', 'Power Bank', 'Phone Stand']],
            'Fashion' => ['Tops' => ['Cotton T-Shirt', 'Polo Shirt', 'Linen Shirt', 'Hoodie'], 'Bottoms' => ['Denim Jeans', 'Chinos', 'Joggers'], 'Outerwear' => ['Denim Jacket', 'Windbreaker', 'Cardigan']],
            'Footwear' => ['Casual' => ['Canvas Sneakers', 'Slip-on Shoes', 'Casual Loafers', 'Sandals'], 'Sports' => ['Running Shoes', 'Training Shoes', 'Walking Shoes'], 'Formal' => ['Oxford Shoes', 'Derby Shoes', 'Formal Loafers']],
            'Home and Kitchen' => ['Cookware' => ['Frying Pan', 'Saucepan', 'Cooking Pot', 'Spatula Set'], 'Storage' => ['Storage Basket', 'Food Container', 'Spice Rack'], 'Decor' => ['Table Lamp', 'Cushion Cover', 'Wall Clock']],
            'Beauty' => ['Skin Care' => ['Face Cleanser', 'Moisturizer', 'Body Lotion', 'Face Mask'], 'Hair Care' => ['Shampoo', 'Conditioner', 'Hair Brush'], 'Accessories' => ['Makeup Brush Set', 'Travel Pouch', 'Compact Mirror']],
            'Grocery' => ['Pantry' => ['Rolled Oats', 'Basmati Rice', 'Whole Wheat Flour', 'Lentils'], 'Snacks' => ['Roasted Nuts', 'Trail Mix', 'Crackers'], 'Beverages' => ['Green Tea', 'Ground Coffee', 'Herbal Tea']],
            'Sports' => ['Fitness' => ['Yoga Mat', 'Resistance Band', 'Jump Rope', 'Dumbbell Set'], 'Outdoor' => ['Football', 'Badminton Racket', 'Cricket Bat'], 'Training' => ['Gym Towel', 'Water Bottle', 'Training Gloves']],
            'Books' => ['Fiction' => ['Mystery Novel', 'Adventure Novel', 'Short Stories', 'Fantasy Novel'], 'Learning' => ['Math Workbook', 'Science Guide', 'Language Handbook'], 'Lifestyle' => ['Recipe Book', 'Travel Guide', 'Garden Handbook']],
            'Accessories' => ['Bags' => ['Laptop Backpack', 'Canvas Tote', 'Travel Duffel', 'Sling Bag'], 'Everyday' => ['Wallet', 'Card Holder', 'Key Organizer'], 'Travel' => ['Packing Cubes', 'Luggage Tag', 'Travel Pillow']],
            'Toys' => ['Learning' => ['Alphabet Blocks', 'Number Puzzle', 'Shape Sorter', 'Building Blocks'], 'Games' => ['Chess Set', 'Board Game', 'Memory Cards'], 'Creative' => ['Drawing Kit', 'Model Clay', 'Craft Set']],
        ];

        DB::transaction(function () use ($catalog) {
            // Do not resync existing role permissions on repeat runs.
            foreach (['customer', 'seller_owner'] as $role) {
                if (! Role::where('name', $role)->exists()) {
                    throw new \RuntimeException('Run RolePermissionSeeder before MarketplaceDemoSeeder.');
                }
            }
            $sellers = [];
            for ($i = 1; $i <= 5; $i++) {
                $owner = $this->demoUser("seller{$i}", 'seller_owner');
                $seller = SellerAccount::firstOrCreate(['slug' => "demo-qa-seller-{$i}"], [
                    'legal_business_name' => "Demo Seller {$i}", 'display_name' => "Demo Seller {$i}",
                    'status' => 'approved', 'submitted_at' => now(), 'reviewed_at' => now(),
                ]);
                $seller->users()->syncWithoutDetaching([$owner->id => ['membership_role' => 'owner', 'status' => 'active', 'assigned_by' => $owner->id]]);
                $sellers[] = [$owner, $seller];
                $customer = $this->demoUser("customer{$i}", 'customer');
                $customer->customerProfile()->firstOrCreate([], ['first_name' => 'Demo', 'last_name' => "Customer {$i}"]);
                foreach (['home', 'office'] as $label) {
                    $customer->addresses()->firstOrCreate(['label' => $label, 'address_line_1' => "Demo QA {$label} {$i}"], [
                        'recipient_name' => $customer->name, 'mobile' => '9000000000', 'city' => 'Ahmedabad', 'state' => 'Gujarat',
                        'country_code' => 'IN', 'postal_code' => '380001', 'is_default' => $label === 'home', 'is_default_billing' => $label === 'office',
                    ]);
                }
            }
            $n = 0;
            foreach ($catalog as $department => $groups) {
                $root = Category::firstOrCreate(['slug' => 'demo-qa-'.Str::slug($department)], ['name' => $department, 'is_active' => true]);
                $brands = [];
                foreach (['Studio', 'Select'] as $suffix) {
                    $name = "Demo {$department} {$suffix}";
                    $brands[] = Brand::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'is_active' => true]);
                }
                foreach ($groups as $group => $names) {
                    $category = Category::firstOrCreate(['slug' => 'demo-qa-'.Str::slug($department.'-'.$group)], ['name' => $group, 'parent_id' => $root->id, 'is_active' => true]);
                    foreach ($names as $name) {
                        $n++;
                        [$owner,$seller] = $sellers[($n - 1) % 5];
                        $product = Product::firstOrCreate(['slug' => 'demo-qa-'.Str::slug($department.'-'.$name)], [
                            'name' => $name, 'category_id' => $category->id, 'brand_id' => $brands[$n % 2]->id,
                            'created_by' => $owner->id, 'created_by_seller_account_id' => $seller->id,
                            'description' => "Demo catalogue item: {$name}. For local marketplace testing only.",
                            'status' => 'approved', 'submitted_at' => now(), 'approved_at' => now(),
                        ]);
                        $this->image($product, $department);
                        foreach (['Standard', 'Premium'] as $index => $option) {
                            $variant = $product->variants()->firstOrCreate(['name' => $option], ['is_active' => true, 'attribute_values' => ['Edition' => $option]]);
                            $offer = SellerOffer::firstOrCreate(['seller_account_id' => $seller->id, 'product_variant_id' => $variant->id], [
                                'seller_sku' => sprintf('DEMO-QA-%03d-%d', $n, $index + 1), 'condition' => 'new',
                                'price' => 199 + ($n % 20) * 150 + $index * 100, 'dispatch_sla_days' => 2, 'status' => 'active',
                            ]);
                            $stock = $offer->inventory()->firstOrCreate([], ['quantity_on_hand' => 20 + $n % 30, 'low_stock_threshold' => 5]);
                            if ($stock->wasRecentlyCreated) {
                                $stock->movements()->create(['actor_id' => $owner->id, 'movement_type' => 'stock_in', 'reason' => 'Demo QA opening stock', 'quantity_change' => $stock->quantity_on_hand, 'quantity_before' => 0, 'quantity_after' => $stock->quantity_on_hand]);
                            }
                        }
                    }
                }
            }
        });
        $this->command?->info('Demo catalogue seeded. Existing product prices and stock were not reset.');
    }

    private function demoUser(string $key, string $role): User
    {
        $user = User::firstOrCreate(['email' => "demo-qa-{$key}@example.test"], ['name' => 'Demo QA '.$key, 'password' => 'DemoQA!2026']);
        if ($user->wasRecentlyCreated) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }
        $user->roles()->syncWithoutDetaching([Role::where('name', $role)->firstOrFail()->id]);

        return $user;
    }

    private function image(Product $product, string $department): void
    {
        $path = 'demo-qa/'.$product->slug.'.svg';
        $disk = Storage::disk('public');
        $name = htmlspecialchars($product->name, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $group = htmlspecialchars($department, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="640" height="480" viewBox="0 0 640 480"><rect width="640" height="480" fill="#f1f5f9"/><rect x="220" y="80" width="200" height="180" rx="24" fill="#14213d"/><path d="M260 140h120v80H260z M290 140v-18a30 30 0 0 1 60 0v18" fill="none" stroke="#f97316" stroke-width="8"/><g font-family="Arial,sans-serif" text-anchor="middle" fill="#14213d"><text x="320" y="320" font-size="24">'.$name.'</text><text x="320" y="360" font-size="18">'.$group.'</text><text x="320" y="410" font-size="14">DEMO IMAGE</text></g></svg>';
        if (! $disk->exists($path) && ! $disk->put($path, $svg)) {
            throw new \RuntimeException('Unable to write demo image: '.$path);
        }
        $product->media()->firstOrCreate(['disk' => 'public', 'path' => $path], ['mime_type' => 'image/svg+xml', 'size_bytes' => $disk->size($path), 'alt_text' => $product->name.' demo placeholder', 'sort_order' => 0]);
    }
}
