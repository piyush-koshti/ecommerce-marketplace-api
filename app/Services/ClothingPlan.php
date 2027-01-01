<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductMedia;
use App\Models\ProductVariant;
use App\Models\SellerOffer;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

final class ClothingPlan
{
    /** Keep the original holds even after a transient cart or checkout expires. */
    private const PROTECTED_IDS = [2, 3, 6, 42, 54, 68, 76, 82, 84, 91, 92, 99, 100];

    private const SIZES = ['S', 'M', 'L', 'XL', 'XXL'];

    private const WEIGHTS = [15, 30, 30, 15, 10];

    private const COLOURS = ['Midnight Navy', 'Ivory', 'Sage Green', 'Charcoal', 'Sky Blue', 'Rust', 'Olive', 'Burgundy', 'Sand', 'Slate Blue', 'Black'];

    private const BRANDS = ['Alderquay Works', 'Veylan Loom', 'Northmere Row', 'Kaviro Thread'];

    private const TYPES = [
        'Round Neck T-Shirts' => ['Round Neck T-Shirt', 'cotton jersey', 'Solid', 'ribbed neckline'],
        'Polo T-Shirts' => ['Polo T-Shirt', 'cotton piqué', 'Tipped collar', 'two-button placket'],
        'Graphic T-Shirts' => ['Graphic T-Shirt', 'cotton jersey', 'Abstract print', 'geometric chest print'],
        'Oversized T-Shirts' => ['Oversized T-Shirt', 'heavy cotton jersey', 'Washed', 'dropped shoulders'],
        'Full Sleeve T-Shirts' => ['Full Sleeve T-Shirt', 'cotton interlock', 'Striped', 'ribbed cuffs'],
        'Formal Shirts' => ['Formal Shirt', 'cotton poplin', 'Microstripe', 'semi-spread collar'],
        'Casual Shirts' => ['Casual Shirt', 'cotton Oxford', 'Solid', 'button-down collar'],
        'Linen Shirts' => ['Linen Shirt', 'linen', 'Slub', 'curved hem'],
        'Checked Shirts' => ['Checked Shirt', 'brushed cotton', 'Windowpane checks', 'patch pocket'],
        'Denim Shirts' => ['Denim Shirt', 'denim', 'Faded', 'contrast topstitching'],
        'Sweatshirts and Pullovers' => ['Crew Neck Sweatshirt', 'French terry', 'Colour block', 'ribbed hem'],
    ];

    /** @return array{allocation:array,summary:array,categories:list<array>,brands:list<array>,attributes:list<array>,products:list<array>} */
    public function build(): array
    {
        $taxes = DB::table('checkout_rules')->where('scope', 0)->where('type', 'tax')->pluck('settings', 'code');
        $approved = DB::table('seller_accounts')->where('status', 'approved')->pluck('id')->flip();
        $ordered = DB::table('order_items')->pluck('product_variant_id')->flip();
        $reserved = DB::table('stock_reservations as r')->join('inventory_items as i', 'i.id', '=', 'r.inventory_item_id')->pluck('i.seller_offer_id')->flip();
        $linkedOffers = DB::table('checkout_items')->select('seller_offer_id')
            ->union(DB::table('cart_items')->select('seller_offer_id'))->pluck('seller_offer_id')->flip();
        $savedProducts = DB::table('shopping_lists')->select('product_id')
            ->union(DB::table('wishlist_items')->select('product_id'))
            ->union(DB::table('product_reviews')->select('product_id'))->pluck('product_id')->flip();
        $root = "Men's Clothing";
        $categories = [];
        foreach ([$root, ...array_keys(self::TYPES)] as $name) {
            $slug = Str::slug($name === $root ? 'mens-clothing' : 'mens-'.$name);
            $categories[] = [
                'identifier' => $slug,
                'name' => $name,
                'parent' => $name === $root ? null : 'mens-clothing',
                'proposed_slug' => $slug,
                'filename' => "category-$slug.webp",
                'alt' => $name === $root ? 'Men’s clothing collection' : "Men’s $name collection",
                'prompt' => "Square editorial flat lay for $name, menswear in navy, ivory and sage, neatly folded on warm limestone, soft window light, detailed textures, no logos or text.",
            ];
        }
        $products = [];
        foreach (Product::with(['category', 'brand', 'variants.offers.inventory' => fn (HasOne $inventory): HasOne => $inventory->select('inventory_items.*')->withReconciliation(), 'media'])->orderBy('id')->get() as $product) {
            $id = $product->id;
            $variants = $product->variants->sortBy('id')->values()->map(fn (ProductVariant $variant): array => ['id' => $variant->id, 'name' => $variant->name, 'historical_order' => $ordered->has($variant->id), 'offer_ids' => $variant->offers->pluck('id')->sort()->values()->all()]);
            $offers = $product->variants->flatMap->offers;
            $demo = $product->meta_title === null
                && $product->meta_description === null
                && $product->variants->every(fn (ProductVariant $variant): bool => $variant->offers->count() === 1
                && $variant->attribute_values === ['Edition' => $variant->name])
                && str_starts_with($product->slug, 'demo-qa-')
                && $product->description === "Demo catalogue item: {$product->name}. For local marketplace testing only."
                && str_starts_with($product->category?->slug ?? '', 'demo-qa-')
                && str_starts_with($product->brand?->name ?? '', 'Demo ')
                && $variants->pluck('name')->all() === ['Standard', 'Premium']
                && $offers->count() === 2
                && $offers->every(fn (SellerOffer $offer): bool => preg_match('/^DEMO-QA-\d{3}-[12]$/D', $offer->seller_sku)
                && $offer->seller_account_id === $product->created_by_seller_account_id);
            $history = $variants->contains('historical_order', true);
            $media = $product->media->sortBy('id')->values()->map(fn (ProductMedia $image): array => ['id' => $image->id, 'placeholder' => $image->mime_type === 'image/svg+xml' && $image->disk === 'public' && $image->path === "demo-qa/{$product->slug}.svg", 'mime' => $image->mime_type]);
            $custom = $media->contains('placeholder', false);
            $reasons = array_keys(array_filter(['owner_hold' => in_array($id, self::PROTECTED_IDS, true), 'manual_or_modified' => ! $demo, 'order' => $history,
                'cart_or_checkout' => $offers->contains(fn (SellerOffer $offer): bool => $linkedOffers->has($offer->id)),
                'saved_or_reviewed' => $savedProducts->has($id), 'reservation' => $offers->contains(fn (SellerOffer $offer): bool => $reserved->has($offer->id)), 'custom_media' => $custom]));
            $index = ($id - 1) % count(self::TYPES);
            $category = array_keys(self::TYPES)[$index];
            [$type,$fabric,$pattern,$detail] = self::TYPES[$category];

            $tone = ($index + intdiv($id - 1, 11)) % 11;
            $colour = self::COLOURS[$tone];
            $alternate = self::COLOURS[($tone + 5) % 11];
            $fit = $index === 3 ? 'Oversized' : (['Regular', 'Tailored', 'Relaxed'][$tone % 3]);
            $brand = self::BRANDS[$id % 4];
            $line = ['Harbour', 'Ridgeline', 'Dune', 'Meridian', 'Cove', 'Terrace', 'Orchard', 'Avenue', 'Drift', 'Quay', 'Foundry'][$tone];
            $style = ['Cotton Round Neck T-Shirt', 'Tipped Piqué Polo', 'Geometric Graphic T-Shirt', 'Washed Oversized T-Shirt', 'Striped Full Sleeve T-Shirt', 'Microstripe Poplin Formal Shirt', 'Oxford Button-Down Shirt', 'Slub Linen Shirt', 'Windowpane Check Shirt', 'Faded Denim Shirt', 'Colourblock Crew Neck Sweatshirt'][$index];
            $title = "$line $style";
            $slug = Str::slug("$brand $title");
            $notes = [
                'Layer under an open overshirt or wear solo with cuffed chinos.',
                'The striped trim frames the neckline. Pair with tapered trousers for a smart weekend look.',
                'Keep the artwork in focus with plain denim and low-profile trainers.',
                'The generous silhouette balances straight-leg jeans and chunky sneakers.',
                'A neat layer for cool evenings, worn under a sleeveless jacket.',
                'Tuck into pressed trousers for the office or wear under a single-breasted suit.',
                'Roll the sleeves twice and wear open over a plain tee.',
                'Wear untucked with drawstring trousers for a warm-weather dinner.',
                'Layer over a crew neck and pair with dark denim for weekend walks.',
                'Wear as a light overshirt with a white tee and stone chinos.',
                'Pair the contrasting panels with plain joggers or straight-leg jeans.',
            ];
            $description = "The $line pairs $fabric with ".strtolower($fit)." styling and $detail. ".$notes[$index]." Available in $colour and $alternate.";
            $info = ['fabric' => $fabric, 'fit' => $fit, 'pattern' => $pattern, 'sleeve-length' => $index < 4 ? 'Short' : 'Long',
                'collar-type' => match ($index) {
                    1 => 'Knitted polo',5 => 'Semi-spread',6 => 'Button-down',7,8,9 => 'Point',default => 'Collarless'
                },
                'neck-type' => ($index === 1 || ($index >= 5 && $index <= 9)) ? 'Button placket' : 'Crew neck',
                'wash-care' => $index === 7 ? 'Gentle cold wash, dry flat' : 'Wash inside out with similar colours at 30°C',
                'occasion' => match ($index) {
                    5 => 'Office',1,6,7 => 'Smart casual',default => 'Weekend'
                }];
            $proposed = [];
            $images = [];
            if (! $reasons) {
                foreach ($product->variants->sortBy('id')->values() as $position => $variant) {
                    $offer = $variant->offers->sole();
                    $stock = $offer->inventory;
                    if (! $stock
                        || ! $variant->is_active
                        || ! $approved->has($offer->seller_account_id)
                        || $offer->status !== 'active'
                        || $product->status !== 'approved'
                        || $stock->quantity_reserved
                        || $stock->quantity_damaged
                        || $stock->quantity_returned
                        || $stock->quantity_in_transit
                        || ($stock->last_count !== null && (int) $stock->last_count !== $stock->quantity_on_hand)
                        || $stock->quantity_on_hand < 0
                        || $offer->price <= 0) {
                        $reasons[] = 'inventory_or_ownership_review';
                        $proposed = [];
                        break;
                    }
                    $shade = $position ? $alternate : $colour;
                    $quantities = $this->allocate($stock->quantity_on_hand);
                    foreach (self::SIZES as $n => $size) {
                        $key = sprintf('P%03d-C%d-%s', $id, $position + 1, $size);
                        $proposed[] = ['key' => $key, 'attributes' => ['size' => $size, 'colour' => $shade] + $info,
                            'source_sku' => $offer->seller_sku,
                            'source_variant_id' => $variant->id,
                            'source_offer_id' => $offer->id,
                            'source_inventory_id' => $stock->id,
                            'source_units' => $stock->quantity_on_hand,
                            'stock_version' => $stock->lock_version,
                            'reuse_source' => $size === 'M',
                            'seller_id' => $offer->seller_account_id,
                            'sku' => $size === 'M' ? $offer->seller_sku : 'MC-'.$key,
                            'price_inr' => $offer->price, 'quantity' => $quantities[$n], 'available' => $quantities[$n] > 0,
                            'source_tax_digest' => isset($taxes[$offer->id]) ? hash('sha256', $taxes[$offer->id]) : null];
                    }
                }
                if ($proposed) {
                    $images = $this->gallery($id, $title, $detail, $proposed);
                }
            }
            $products[] = [
                'id' => $id,
                'existing_name' => $product->name,
                'existing_slug' => $product->slug,
                'existing_category' => $product->category?->name,
                'existing_category_id' => $product->category_id,
                'existing_brand' => $product->brand?->name,
                'existing_brand_id' => $product->brand_id,
                'historical_order' => $history,
                'variants' => $variants->all(),
                'media' => $media->all(),
                'preserve_existing_images' => $custom || count($reasons) > 0,
                'protected_reasons' => $reasons,
                'proposed_name' => $reasons ? $product->name : $title,
                'proposed_slug' => $reasons ? $product->slug : $slug,
                'proposed_category' => $reasons ? $product->category?->name : $category,
                'proposed_brand' => $reasons ? $product->brand?->name : $brand,
                'proposed_category_slug' => $reasons ? null : $categories[$index + 1]['proposed_slug'],
                'proposed_description' => $reasons ? null : $description,
                'seo_title' => $reasons ? null : "Men’s $title | $brand",

                'seo_description' => $reasons ? null : Str::limit("Shop the $brand $title in $colour or $alternate. $fit fit, $fabric and $detail. Sizes S to XXL.", 155),
                'attributes' => $reasons ? null : ['clothing_type' => $type] + $info,
                'proposed_variants' => $proposed,
                'images' => $images,
                'filename' => $images[0]['filename'] ?? null,
            ];
        }
        $protected = collect($products)->filter(fn (array $row): bool => ! empty($row['protected_reasons']))->pluck('id');
        $variants = collect($products)->pluck('proposed_variants')->collapse();
        $images = collect($products)->pluck('images')->collapse();
        $brands = array_map(fn (string $name): array => ['name' => $name, 'slug' => Str::slug($name)], self::BRANDS);
        $attributes = [];
        foreach (['size', 'colour', 'fabric', 'fit', 'pattern', 'sleeve-length', 'collar-type', 'neck-type', 'wash-care', 'occasion'] as $slug) {
            $attributes[] = ['slug' => $slug,
                'name' => Str::headline($slug),
                'role' => in_array($slug, ['size', 'colour'], true) ? 'purchase' : 'information',
                'values' => $variants->pluck("attributes.$slug")->unique()->values()->all()];
        }
        $sourceUnits = (int) DB::table('inventory_items')->sum('quantity_on_hand');
        $summary = ['total_units' => $sourceUnits,
            'excluded_units' => $sourceUnits - $variants->sum('quantity'),
            'products' => count($products),
            'eligible' => count($products) - $protected->count(),
            'protected_ids' => $protected->all(),
            'categories' => count($categories),
            'brands' => count($brands),
            'variants' => $variants->count(),
            'allocated_units' => $variants->sum('quantity'),
            'product_images' => $images->count(),
            'category_images' => count($categories),
            'total_images' => $images->count() + count($categories)];
        $filenames = [...array_column($categories, 'filename'), ...$images->pluck('filename')->all()];
        if (count(array_unique($filenames)) !== count($filenames)) {
            throw new RuntimeException('Duplicate image name.');
        }
        $newSkus = $variants->where('reuse_source', false)->pluck('sku');
        if ($variants->pluck('sku')->map(fn (string $sku): string => strtoupper($sku))->duplicates()->isNotEmpty()
            || $variants->pluck('key')->duplicates()->isNotEmpty()
            || SellerOffer::whereIn('seller_sku', $newSkus)->exists()
            || collect($products)->pluck('proposed_slug')->duplicates()->isNotEmpty()) {
            throw new RuntimeException('Variant, SKU or product collision.');
        }
        foreach (['categories' => $categories, 'brands' => $brands, 'attributes' => $attributes] as $table => $rows) {
            if (DB::table($table)->whereIn('slug', array_column($rows, 'slug') ?: array_column($rows, 'proposed_slug'))->orWhereIn('name', array_column($rows, 'name'))->exists()) {
                throw new RuntimeException("Existing $table mapping needs review.");
            }
        }
        foreach ($variants->groupBy('source_offer_id') as $group) {
            if ($group->sum('quantity') !== $group->first()['source_units'] || $group->count() !== 5) {
                throw new RuntimeException('Stock allocation mismatch.');
            }
        }
        $allocation = ['basis' => 'Each source offer funds one colour. Retain its SKU and IDs on size M. Round fractional units by largest remainder in size order.',
            'weights_percent' => array_combine(self::SIZES, self::WEIGHTS),
            'approval_required' => ['physical size and colour counts', 'edition to colour mapping and price differences', 'apparel HSN, GST, offer restrictions and seller approval', 'brand names, care instructions and final gallery consistency']];

        return compact('allocation', 'summary', 'categories', 'brands', 'attributes', 'products');
    }

    /** @return list<int> */
    private function allocate(int $units): array
    {
        $weights = self::WEIGHTS;
        $counts = array_map(fn (int $weight): int => intdiv($units * $weight, 100), $weights);
        $remainders = array_map(fn (int $weight): int => ($units * $weight) % 100, $weights);
        arsort($remainders);
        foreach (array_slice(array_keys($remainders), 0, $units - array_sum($counts)) as $index) {
            $counts[$index]++;
        }

        return $counts;
    }

    /** @return list<array{product_id:int,filename:string,view:string,colour:string,display_order:int,primary:bool,alt:string,variant_keys:list<string>,prompt:string}> */
    private function gallery(int $id, string $title, string $detail, array $variants): array
    {
        $images = [];
        $views = [
            'front' => 'Straight-on front view on an invisible mannequin',
            'back' => 'Full back view, accurate seams',
            'detail' => 'Macro of fabric texture and stitching at the neckline',
            'colour' => 'Straight-on alternate colour front view on an invisible mannequin',
            'model' => 'Adult male model in a three-quarter side view, neutral trousers, show the full garment',
        ];
        foreach ($views as $view => $direction) {
            $order = count($images) + 1;
            $details = $variants[$order <= 3 ? 0 : 5]['attributes'];
            $colour = $details['colour'];
            $suffix = $view === 'colour' ? 'colour-'.Str::slug($colour) : $view;
            $images[] = ['product_id' => $id,
                'filename' => sprintf('product-%03d-%02d-%s.webp', $id, $order, $suffix),
                'view' => $view === 'model' ? 'model-side' : ($view === 'colour' ? 'colour-front' : $view),
                'colour' => $colour,
                'display_order' => $order,
                'primary' => $order === 1,
                'alt' => "$title in $colour, ".($view === 'colour' ? 'front' : $view).' view',
                'variant_keys' => array_column(array_slice($variants, $order <= 3 ? 0 : 5, 5), 'key'),
                'prompt' => "$direction. Men's $title, $colour, {$details['fabric']}, {$details['pattern']}, {$details['fit']} fit, {$details['sleeve-length']} sleeves, {$details['collar-type']}, {$details['neck-type']}, $detail. Design reference P$id. ".($order === 1 ? 'Establish the master design.' : 'Use the approved front image as reference. Preserve cut, stitching, trim and motif placement, changing only the specified colour and viewpoint.').' Portrait 4:5, soft daylight, pale grey studio, accurate texture, no lettering, logos or watermarks.'];
        }

        return $images;
    }
}
