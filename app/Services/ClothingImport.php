<?php

namespace App\Services;

use App\Models\Attribute;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CheckoutRule;
use App\Models\Product;
use App\Models\SellerOffer;
use App\Support\CatalogueMedia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class ClothingImport
{
    public function __construct(private ClothingPlan $planner, private CatalogueMedia $policy, private CatalogueImage $encoder, private CatalogueSubmission $submission) {}

    /** @return array<string,string> */
    public function validatePackage(string $dir, array $plan): array
    {
        return $this->validateFiles($dir, $plan, null);
    }

    public function limitedPlan(string $dir): array
    {
        $plan = $this->planner->build();
        $limited = app(LimitedCatalogue::class)->prepare($dir, $plan);
        $this->validateFiles($dir, $plan, $limited);

        return $limited;
    }

    private function validateFiles(string $dir, array $plan, ?array $limited): array
    {
        $incoming = $dir.'/incoming';
        $manifest = $dir.'/catalogue-image-manifest.json';
        $checksums = $dir.'/checksums.json';
        if (! is_file($manifest)
            || is_link($manifest)
            || File::get($manifest) !== json_encode($plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
            || ! is_file($checksums)
            || is_link($checksums)
            || ! is_dir($incoming)
            || is_link($incoming)) {
            throw new RuntimeException('Missing package or stale mapping.');
        }
        if ($limited !== null) {
            $plan = $limited;
        }
        $names = array_column($plan['categories'], 'filename');
        foreach ($plan['products'] as $row) {
            if ($row['protected_reasons']) {
                continue;
            }
            $keys = array_column($row['proposed_variants'], 'key');
            if (count($row['images']) < 1
                || count($row['images']) > 8
                || count(array_filter(array_column($row['images'], 'primary'))) !== 1
                || count(array_unique($keys)) !== count($keys)) {
                throw new RuntimeException('Invalid gallery or variant mapping.');
            }
            foreach ($row['images'] as $image) {
                if ($image['product_id'] !== $row['id'] || array_diff($image['variant_keys'], $keys)) {
                    throw new RuntimeException('Image does not match product.');
                }
                $names[] = $image['filename'];
            }
        }
        $hashes = File::json($checksums);
        $files = array_diff(scandir($incoming), ['.', '..']);
        if (! is_array($hashes)
            || count($names) !== count(array_unique($names))
            || count($hashes) !== count($names)
            || count($files) !== count($names)
            || array_diff($names, $files)
            || array_diff($names, array_keys($hashes))) {
            throw new RuntimeException('Package filenames do not match manifest.');
        }
        $seen = [];
        foreach ($names as $name) {
            $file = $incoming.'/'.$name;
            if (! preg_match('/^[a-z0-9-]+\.webp$/D', $name)
                || ! is_file($file)
                || is_link($file)
                || ! is_string($hashes[$name])
                || filesize($file) > $this->policy->mib * 1048576
                || ! hash_equals($hashes[$name], hash_file('sha256', $file))
                || isset($seen[$hashes[$name]])) {
                throw new RuntimeException("Invalid or duplicate file: $name");
            }
            $upload = new UploadedFile($file, $name, test: true);
            if (validator(['file' => $upload], ['file' => $this->policy->rules().'|mimes:webp'])->fails()) {
                throw new RuntimeException("Invalid WebP: $name");
            }
            if ($limited !== null) {
                $size = getimagesize($file);
                $expected = str_starts_with($name, 'category-') ? [1254, 1254] : [1120, 1400];
                if ([$size[0], $size[1]] !== $expected || $size[2] !== IMAGETYPE_WEBP || filesize($file) > $this->policy->fileBytes) {
                    throw new RuntimeException("Invalid limited dimensions or format: $name");
                }
                $sample = imagescale(imagecreatefromwebp($file), 32, 32);
                $pixels = [];
                for ($i = 0; $i < 1024; $i++) {
                    $pixels[] = imagecolorat($sample, $i % 32, intdiv($i, 32));
                }
                $signature = hash('sha256', serialize($pixels));
                if (count(array_unique($pixels)) < 32 || isset($seen[$signature])) {
                    throw new RuntimeException("Blank or repeated image: $name");
                }
                $seen[$signature] = true;
            }
            if ($limited === null) {
                $this->encoder->encode($upload);
            }
            $seen[$hashes[$name]] = true;
        }

        return $hashes;
    }

    public function rehearse(string $dir): void
    {
        $db = DB::connection();
        if (! app()->environment('testing')
            || $db->getDriverName() !== 'sqlite'
            || $db->getDatabaseName() !== ':memory:'
            || collect($db->select('PRAGMA database_list'))->contains(fn (object $db): bool => $db->file !== '')) {
            throw new RuntimeException('Rehearsal requires isolated in-memory SQLite.');
        }
        $this->apply($dir);
    }

    public function dryRun(string $dir): void
    {
        $db = DB::connection();
        if (! app()->environment('local') || $db->getDriverName() !== 'mysql'
            || $db->getConfig('host') !== '127.0.0.1'
            || ! preg_match('/^catalogue_qa_[0-9]{14}$/D', $db->getDatabaseName())
            || $db->selectOne('select database() as db')->db !== $db->getDatabaseName()) {
            throw new RuntimeException('Requires isolated local MySQL restore.');
        }
        $plan = $this->limitedPlan($dir);
        if (File::get($dir.'/limited-staging.json') !== json_encode($plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) {
            throw new RuntimeException('Stale limited plan.');
        }
        $previous = Storage::disk('public');
        Storage::set('public', Storage::build(['driver' => 'local', 'root' => storage_path('app/private/'.$db->getDatabaseName().'/preview/'.Str::uuid())]));
        try {
            $db->beginTransaction();
            $before = $this->snapshot($plan);
            $this->apply($dir, $plan);
            $this->apply($dir, $plan);
            $this->verifyLimited($plan, $before);
        } finally {
            $db->rollBack();
            Storage::set('public', $previous);
        }
    }

    public function importApproved(string $dir, string $digest): void
    {
        $db = DB::connection();
        if (! app()->environment('local') || $db->getDriverName() !== 'mysql'
            || $db->getConfig('host') !== '127.0.0.1' || (int) $db->getConfig('port') !== 3309
            || $db->getDatabaseName() !== 'ecommerce_marketplace'
            || $db->selectOne('select database() as db', [], false)->db !== 'ecommerce_marketplace'
            || $db->transactionLevel() !== 0 || config('filesystems.disks.public.driver') !== 'local') {
            throw new RuntimeException('Requires approved local development database.');
        }
        if ($digest !== 'ed0335d689df0e2a8a771aaef19f1f74fa92a967900a1c0957c1882c9fd0f1f3'
            || ! hash_equals($digest, hash_file('sha256', $dir.'/limited-staging.json'))) {
            throw new RuntimeException('Unapproved package.');
        }
        if (DB::table('marketplace_audits')->where('action', 'limited.'.$digest)->exists()) {
            return;
        }
        $plan = $this->limitedPlan($dir);
        if (! hash_equals($digest, hash('sha256', json_encode($plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)))) {
            throw new RuntimeException('Approved plan changed.');
        }
        $this->apply($dir, $plan);
    }

    private function verifyLimited(array $plan, array $before): void
    {
        if ($before !== $this->snapshot($plan) || (int) DB::table('inventory_items')->sum('quantity_on_hand') !== 6712) {
            throw new RuntimeException('Historical or inventory mismatch.');
        }
        foreach ($plan['products'] as $row) {
            $product = Product::with('media', 'variants.offers.inventory')->findOrFail($row['id']);
            $offers = $product->variants->flatMap->offers->keyBy('seller_sku');
            if ($offers->count() !== 10 || $product->media->count() !== count($row['images'])) {
                throw new RuntimeException('Gallery or variant mismatch.');
            }
            foreach ($row['proposed_variants'] as $expected) {
                $offer = $offers->get($expected['sku']);
                if (! $offer || $offer->price !== $expected['price_inr'] || $offer->seller_account_id !== $expected['seller_id']
                    || $offer->inventory->quantity_on_hand !== $expected['quantity']
                    || ($expected['reuse_source'] && ($offer->id !== $expected['source_offer_id'] || $offer->product_variant_id !== $expected['source_variant_id'] || $offer->inventory->id !== $expected['source_inventory_id']))) {
                    throw new RuntimeException('Offer mismatch: '.$expected['sku']);
                }
            }
        }
    }

    private function snapshot(array $plan): array
    {
        $ids = array_column($plan['products'], 'id');
        $outside = DB::table('product_variants')->whereNotIn('product_id', $ids)->pluck('id');
        $offers = DB::table('seller_offers')->whereIn('product_variant_id', $outside)->pluck('id');
        $tables = ['products' => ['id', $ids], 'product_media' => ['product_id', $ids], 'product_variants' => ['product_id', $ids]];
        $result = [];
        foreach ($tables as $table => [$column,$excluded]) {
            $result[] = DB::table($table)->whereNotIn($column, $excluded)->orderBy('id')->get()->toJson();
        }
        $result[] = DB::table('seller_offers')->whereIn('product_variant_id', $outside)->orderBy('id')->get()->toJson();
        $result[] = DB::table('inventory_items')->whereIn('seller_offer_id', $offers)->orderBy('id')->get()->toJson();
        foreach (['orders', 'order_items', 'seller_orders', 'payment_transactions', 'payment_intents', 'ledger_entries', 'seller_ledger', 'settlement_entries', 'seller_payouts', 'refund_submissions', 'stock_reservations'] as $table) {
            $result[] = DB::table($table)->orderBy('id')->get()->toJson();
        }

        return $result;
    }

    private function apply(string $dir, ?array $limited = null): void
    {
        $written = [];
        try {
            DB::transaction(function () use ($dir, &$written, $limited): void {
                if (! is_file($dir.'/catalogue-image-manifest.json') || ! is_file($dir.'/checksums.json')) {
                    throw new RuntimeException('Missing package or stale mapping.');
                }
                $receipt = $limited ? 'limited.'.hash('sha256', json_encode($limited, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) : 'clothing.rehearsal.'.hash_file('sha256', $dir.'/catalogue-image-manifest.json').'.'.hash_file('sha256', $dir.'/checksums.json');
                if (DB::table('marketplace_audits')->where('action', $receipt)->exists()) {
                    return;
                }
                if ($limited) {
                    Product::whereIn('id', array_column($limited['products'], 'id'))->lockForUpdate()->get();
                    if (json_encode($this->planner->build(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !== File::get($dir.'/catalogue-image-manifest.json')) {
                        throw new RuntimeException('Source changed before import.');
                    }
                    $before = $this->snapshot($limited);
                }
                $plan = $limited ?? $this->planner->build();
                $hashes = $limited ? File::json($dir.'/checksums.json') : $this->validatePackage($dir, $plan);
                $store = function (string $name, string $path) use ($dir, $hashes, &$written): string {
                    $upload = new UploadedFile($dir.'/incoming/'.$name, $name, test: true);
                    $disk = Storage::disk('public');
                    if ($disk->exists($path) || ! hash_equals($hashes[$name], hash_file('sha256', $upload->getPathname()))) {
                        throw new RuntimeException('Stale file or occupied storage path.');
                    }
                    $written[] = $path;
                    if (! $disk->put($path, $this->encoder->encode($upload))) {
                        throw new RuntimeException('Image storage failed.');
                    }

                    return $path;
                };
                $brands = [];
                foreach ($plan['brands'] as $brand) {
                    $brands[$brand['name']] = Brand::create($brand + ['is_active' => true])->id;
                }
                $links = [];
                foreach ($plan['attributes'] as $position => $attribute) {
                    $selectable = $attribute['role'] === 'purchase';
                    $model = Attribute::forceCreate(['name' => $attribute['name'], 'slug' => $attribute['slug'], 'data_type' => $selectable ? 'select' : 'text', 'allowed_values' => $selectable ? $attribute['values'] : null, 'is_filterable' => $selectable]);
                    $links[$model->id] = ['is_required' => $selectable, 'is_filterable' => $selectable, 'sort_order' => $position];
                }
                $categories = [];
                foreach ($plan['categories'] as $category) {
                    $model = Category::forceCreate(['name' => $category['name'], 'slug' => $category['proposed_slug'], 'parent_id' => $category['parent'] ? $categories[$category['parent']] : null, 'is_active' => true, 'image_path' => $store($category['filename'], 'catalogue/categories/'.Str::random(40).'.webp')]);
                    if ($category['parent']) {
                        $model->attributes()->attach($links);
                    }
                    $categories[$category['identifier']] = $model->id;
                }
                foreach ($plan['products'] as $row) {
                    if ($row['protected_reasons']) {
                        continue;
                    }
                    $product = Product::lockForUpdate()->findOrFail($row['id']);
                    $product->forceFill(['name' => $row['proposed_name'], 'slug' => $row['proposed_slug'], 'description' => $row['proposed_description'], 'meta_title' => $row['seo_title'], 'meta_description' => $row['seo_description'], 'category_id' => $categories[$row['proposed_category_slug']], 'brand_id' => $brands[$row['proposed_brand']]])->save();
                    foreach ($product->media as $old) {
                        $old->removeFromGallery();
                    }
                    foreach ($row['images'] as $image) {
                        $path = $store($image['filename'], 'products/'.$product->id.'/'.Str::uuid().'-colour-'.Str::slug($image['colour']).'.webp');
                        $product->media()->create(['disk' => 'public', 'path' => $path, 'mime_type' => 'image/webp', 'size_bytes' => Storage::disk('public')->size($path), 'alt_text' => $image['alt'], 'sort_order' => $image['display_order'] - 1]);
                    }
                    foreach (collect($row['proposed_variants'])->groupBy('source_offer_id') as $group) {
                        $this->split($product, $group->all());
                    }
                    $this->submission->checkCombinations($product);
                }
                if ($limited) {
                    $this->verifyLimited($limited, $before);
                }
                DB::table('marketplace_audits')->insert(['action' => $receipt, 'method' => 'CLI', 'entities' => json_encode($plan['summary'], JSON_THROW_ON_ERROR), 'response_status' => 200, 'created_at' => now()]);
            });
        } catch (Throwable $error) {
            foreach ($written as $path) {
                Storage::disk('public')->delete($path);
            }
            throw $error;
        }
    }

    private function split(Product $product, array $rows): void
    {
        $first = $rows[0];
        $source = SellerOffer::lockForUpdate()->findOrFail($first['source_offer_id']);
        $stock = $source->inventory()->lockForUpdate()->firstOrFail();
        if ($source->seller_account_id !== $product->created_by_seller_account_id
            || $source->seller_sku !== $first['source_sku']
            || $source->price !== $first['price_inr']
            || $stock->id !== $first['source_inventory_id']
            || $source->variant->product_id !== $product->id
            || $stock->quantity_on_hand !== array_sum(array_column($rows, 'quantity'))
            || $stock->lock_version !== $first['stock_version']
            || $stock->available_quantity !== $stock->quantity_on_hand) {
            throw new RuntimeException('Source ownership or inventory mismatch.');
        }
        $tax = CheckoutRule::where(['type' => 'tax', 'scope' => 0, 'code' => (string) $source->id])->firstOrFail();
        foreach ($rows as $row) {
            $a = $row['attributes'];
            $fields = ['name' => $a['colour'].' / '.$a['size'], 'attribute_values' => $a, 'is_active' => true];
            $before = 0;
            if ($row['reuse_source']) {
                $source->variant->update($fields);
                $inventory = $stock;
                $before = $stock->quantity_on_hand;
            } else {
                $variant = $product->variants()->create($fields);
                $offer = $variant->offers()->create(['seller_sku' => $row['sku']] + $source->only(['seller_account_id', 'condition', 'price', 'dispatch_sla_days', 'status']));
                $inventory = $offer->inventory()->create(['quantity_on_hand' => 0, 'low_stock_threshold' => $stock->low_stock_threshold])->refresh();
                CheckoutRule::create(['scope' => 0, 'type' => 'tax', 'code' => (string) $offer->id, 'settings' => ['offer_id' => (string) $offer->id] + $tax->settings]);
            }
            $after = $row['quantity'];
            if ($before !== $after) {
                $inventory->update(['quantity_on_hand' => $after, 'lock_version' => $inventory->lock_version + 1]);
                $inventory->movements()->create(['actor_id' => $product->created_by, 'movement_type' => $before ? 'stock_out' : 'stock_in', 'reason' => 'Clothing size allocation', 'reference_type' => 'clothing_split', 'reference_id' => $row['key'], 'quantity_change' => abs($after - $before), 'quantity_before' => $before, 'quantity_after' => $after]);
            }
        }
    }
}
