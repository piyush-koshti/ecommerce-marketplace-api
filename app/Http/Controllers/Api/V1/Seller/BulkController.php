<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\SellerAccount;
use App\Models\SellerOffer;
use App\Services\Checkout\CheckoutPricing;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BulkController extends Controller
{
    public function import(Request $request, SellerAccount $sellerAccount): JsonResponse
    {
        abort_unless($sellerAccount->status === 'approved' && $request->user()->canForSeller($sellerAccount->id, 'inventory.manage')
            && $request->user()->canForSeller($sellerAccount->id, 'products.update'), 403);
        $input = $request->validate(['file' => ['required', 'file', 'mimes:csv,txt,tsv', 'max:5120'], 'preview' => ['sometimes', 'string', 'size:64']]);
        $file = $input['file'];
        $stream = fopen($file->getRealPath(), 'rb');
        $delimiter = strtolower($file->getClientOriginalExtension()) === 'tsv' ? "\t" : ',';
        $header = fgetcsv($stream, 0, $delimiter, '"', '');
        $header = array_map(fn ($v) => ltrim((string) $v, "\xEF\xBB\xBF"), $header ?: []);
        $base = ['seller_sku', 'price', 'quantity_on_hand', 'reason'];
        $create = $header === [...$base, 'name', 'slug', 'category_id', 'brand_id', 'description', 'variant', 'condition'];
        abort_unless($create || $header === $base, 422, 'Use a downloaded template.');
        abort_if($create && ! $request->user()->canForSeller($sellerAccount->id, 'products.create'), 403);
        $slugs = [];
        $records = $errors = $seen = [];
        $line = 1;
        try {
            while (($fields = fgetcsv($stream, 0, $delimiter, '"', '')) !== false) {
                abort_if(++$line > 2001, 422, 'Use batches of 2,000 rows or fewer.');
                if (count($fields) !== count($header) || ! mb_check_encoding($fields, 'UTF-8')) {
                    $errors[] = "Row $line: invalid columns or encoding.";

                    continue;
                }
                [$sku,$price,$quantity,$reason] = array_map('trim', $fields);
                if (! $sku || strlen($sku) > 100 || ! preg_match('/^\d{1,8}\.\d{2}$/D', $price) || CheckoutPricing::minor($price) <= 0 ||
                    ! ctype_digit($quantity) || (int) $quantity > 1000000 || $reason === '' || mb_strlen($reason) > 500 || ! mb_check_encoding($reason.$sku, 'UTF-8')) {
                    $errors[] = "Row $line: check SKU, two-decimal price, quantity and reason.";

                    continue;
                }
                if (isset($seen[strtolower($sku)])) {
                    $errors[] = "Row $line: repeated SKU.";

                    continue;
                }
                $seen[strtolower($sku)] = true;
                $draft = null;
                if ($create) {
                    $values = array_combine($header, array_map('trim', $fields));
                    $validator = validator($values, [
                        'name' => 'required|string|max:220', 'slug' => 'required|alpha_dash:ascii|max:240',
                        'category_id' => 'required|integer|min:1', 'brand_id' => 'nullable|integer|min:1',
                        'description' => 'nullable|string|max:10000', 'variant' => 'required|string|max:180', 'condition' => 'required|string|max:40',
                    ]);
                    if ($validator->fails() || isset($slugs[strtolower($values['slug'])])) {
                        $errors[] = "Row $line: ".($validator->errors()->first() ?: 'Duplicate product slug.');

                        continue;
                    }
                    $slugs[strtolower($values['slug'])] = true;
                    $draft = $validator->validated();
                    $draft['brand_id'] = $draft['brand_id'] ?: null;
                }
                $records[$line] = compact('sku', 'price', 'quantity', 'reason', 'draft');
            }
        } finally {
            fclose($stream);
        }
        abort_if($line === 1, 422, 'The file contains no products.');

        return DB::transaction(function () use ($records, $errors, $sellerAccount, $request, $input, $create): JsonResponse {
            $apply = isset($input['preview']);
            $offers = SellerOffer::where('seller_account_id', $sellerAccount->id)->whereIn('seller_sku', array_column($records, 'sku'))
                ->orderBy('id')->when($apply, fn ($q) => $q->lockForUpdate())->with(['inventory' => fn ($q) => $q->orderBy('id')->when($apply, fn ($q) => $q->lockForUpdate())])->get()->keyBy('seller_sku');
            if ($create) {
                $drafts = collect($records)->pluck('draft');
                $categories = DB::table('categories')->where('is_active', true)->whereIn('id', $drafts->pluck('category_id'))->pluck('id')->flip();
                $brands = DB::table('brands')->where('is_active', true)->whereIn('id', $drafts->pluck('brand_id')->filter())->pluck('id')->flip();
                $existing = DB::table('products')->whereIn('slug', $drafts->pluck('slug'))->pluck('slug')->map(fn (string $slug): string => strtolower($slug))->flip();
            }
            $changes = [];
            foreach ($records as $line => $record) {
                $offer = $offers->get($record['sku']);
                if ($create) {
                    $draft = $record['draft'];
                    if ($offer || $offers->keys()->contains(fn ($key) => strcasecmp((string) $key, $record['sku']) === 0) || $existing->has(strtolower($draft['slug'])) || ! $categories->has($draft['category_id']) || ($draft['brand_id'] && ! $brands->has($draft['brand_id']))) {
                        $errors[] = "Row $line: duplicate SKU or slug, or invalid category or brand.";

                        continue;
                    }
                    $changes[] = $record + ['before' => 0];

                    continue;
                }
                $stock = $offer?->inventory;
                if (! $stock || $stock->quantity_reserved + $stock->quantity_damaged > (int) $record['quantity']) {
                    $errors[] = "Row $line: unknown offer or stock below commitments.";

                    continue;
                }
                if ($offer->status === 'active' && $offer->price !== $record['price']) {
                    $errors[] = "Row $line: deactivate the offer before repricing.";

                    continue;
                }
                $changes[] = $record + ['offer' => $offer->id, 'before' => $stock->quantity_on_hand, 'version' => $stock->lock_version, 'prior_price' => $offer->price];
            }
            $digest = hash_hmac('sha256', json_encode([$sellerAccount->id, $request->user()->id, $changes], JSON_THROW_ON_ERROR), config('app.key'));
            if (! $apply) {
                return ApiResponse::success(['preview' => $errors ? null : $digest, 'valid' => count($changes), 'rows' => array_slice($changes, 0, 20), 'errors' => $errors]);
            }
            abort_if($errors || ! hash_equals($digest, $input['preview']), 409, 'Review the file again. Stock, prices or input changed.');
            foreach ($changes as $change) {
                if ($create) {
                    $draft = $change['draft'];
                    $product = Product::create(collect($draft)->except(['variant', 'condition'])->all() + ['created_by' => $request->user()->id, 'created_by_seller_account_id' => $sellerAccount->id, 'status' => 'draft']);
                    $variant = $product->variants()->create(['name' => $draft['variant']]);
                    $offer = $sellerAccount->offers()->create(['seller_sku' => $change['sku'], 'product_variant_id' => $variant->id, 'condition' => $draft['condition'], 'price' => $change['price'], 'status' => 'draft']);
                    $offer->inventory()->create(['quantity_on_hand' => 0, 'quantity_reserved' => 0, 'quantity_damaged' => 0]);
                } else {
                    $offer = $offers[$change['sku']];
                }
                if ($offer->price !== $change['price']) {
                    $offer->update(['price' => $change['price']]);
                }
                $stock = $offer->inventory;
                $after = (int) $change['quantity'];
                if ($after === $stock->quantity_on_hand) {
                    continue;
                }
                $stock->movements()->create(['actor_id' => $request->user()->id, 'movement_type' => 'stock_import_adjustment', 'quantity_change' => abs($after - $change['before']),
                    'quantity_before' => $change['before'], 'quantity_after' => $after, 'reason' => $change['reason']]);
                $beforeAvailable = $stock->available_quantity;
                $stock->update(['quantity_on_hand' => $after, 'lock_version' => $stock->lock_version + 1]);
                $stock->notifyThresholdCrossing($beforeAvailable, $stock->low_stock_threshold);
            }

            return ApiResponse::success(['applied' => count($changes)]);
        }, 3);
    }
}
