<?php

namespace App\Http\Controllers\Api\V1\Checkout;

use App\Http\Controllers\Controller;
use App\Models\CheckoutRule;
use App\Models\SellerAccount;
use App\Models\User;
use App\Services\Checkout\CheckoutAddress;
use App\Support\Api\ApiResponse;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutConfigurationController extends Controller
{
    public function index(Request $request, ?SellerAccount $sellerAccount = null): JsonResponse
    {
        $types = $this->authorizedTypes($request, $sellerAccount);

        return ApiResponse::success([
            'types' => $types,
            'rules' => CheckoutRule::where('scope', $sellerAccount?->id ?? 0)->whereIn('type', $types)
                ->orderBy('type')->orderBy('code')->paginate(30),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function sellerSave(Request $request, SellerAccount $sellerAccount, string $type, string $code): JsonResponse
    {
        return $this->save($request, $type, $code, $sellerAccount);
    }

    public function save(Request $request, string $type, string $code, ?SellerAccount $sellerAccount = null): JsonResponse
    {
        abort_unless(in_array($type, $this->authorizedTypes($request, $sellerAccount), true), 403);
        if ($type === 'seller_gst' && DB::table('seller_profiles')->where('seller_account_id', $sellerAccount->id)->exists()) {
            abort(409, 'Submit registration changes in Business details for approval.');
        }
        $settings = match ($type) {
            'shipping' => $this->shipping($request, $code),
            'tax' => $this->tax($request, $code),
            'seller_gst' => $this->sellerGst($request, $code),
            'coupon' => $this->coupon($request, $code, $sellerAccount),
        };
        $scope = $sellerAccount?->id ?? 0;
        $code = $type === 'coupon' ? strtoupper($code) : $code;
        try {
            // A database-wide unique coupon code keeps coupon selection unambiguous across sellers.
            $rule = DB::transaction(function () use ($scope, $type, $code, $settings, $request): CheckoutRule {
                $rule = CheckoutRule::updateOrCreate(
                    ['scope' => $scope, 'type' => $type, 'code' => $code],
                    ['settings' => $settings, 'coupon_code' => $type === 'coupon' ? $code : null]
                );
                if (in_array($type, ['coupon', 'tax'], true) && $request->is('api/*')) {
                    DB::table('marketplace_audits')->insert([
                        'actor_id' => $request->user()->id, 'action' => $scope ? 'seller.checkout.coupon' : 'admin.checkout.'.$type,
                        'entities' => json_encode(['checkout_rule_id' => $rule->id, 'scope' => $scope], JSON_THROW_ON_ERROR),
                        'transition' => $rule->wasRecentlyCreated ? 'created' : 'updated',
                        'method' => 'PUT', 'response_status' => 200, 'created_at' => now(),
                    ]);
                }

                return $rule;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => 'This coupon code is in use.']);
        }

        return ApiResponse::success($rule)->header('Cache-Control', 'private, no-store');
    }

    private function authorizedTypes(Request $request, ?SellerAccount $seller): array
    {
        $user = $request->user();
        if ($seller !== null) {
            $membership = $seller->users()->whereKey($user->id)->wherePivot('status', 'active')->first();
            abort_unless($membership, 404);
            abort_unless($user->hasVerifiedEmail() && $seller->status === 'approved' && $membership->pivot->membership_role === 'owner', 403);

            return ['shipping', 'seller_gst', 'coupon'];
        }
        if ($user->hasRole('super_admin')) {
            return ['shipping', 'tax', 'coupon'];
        }
        if ($user->hasRole('finance_admin')) {
            return ['tax'];
        }
        abort_unless($user->hasRole('operations_admin'), 403);

        return ['shipping', 'coupon'];
    }

    private function shipping(Request $request, string $code): array
    {
        abort_unless($code === '*' || preg_match('/^[1-9][0-9]{5}$/', $code), 422, 'Enter an Indian PIN code or *.');

        return $request->validate([
            'serviceable' => ['required', 'boolean'],
            'charge' => ['required', 'decimal:0,2', 'between:0,9999999999.99'],
            'free_above' => ['nullable', 'decimal:0,2', 'between:0,9999999999.99'],
            'state_code' => ['nullable', 'string', Rule::in(array_map('strval', array_keys(CheckoutAddress::STATES)))],
            'gst_rate' => ['required_if:serviceable,true,1', 'nullable', 'decimal:0,2', 'between:0,100'],
            'gst_mode' => ['required_with:gst_rate', 'nullable', 'in:inclusive,exclusive'],
        ]);
    }

    private function tax(Request $request, string $code): array
    {
        abort_unless(preg_match('/^[1-9][0-9]{0,18}$/', $code), 422);
        $request->merge(['offer_id' => $code]);

        return $request->validate([
            'offer_id' => ['required', 'integer', 'exists:seller_offers,id'],
            'tax_class' => ['nullable', 'string', 'max:80', 'regex:/^[\pL\pN][\pL\pN ._-]*$/u'],
            'destination_state' => ['nullable', 'string', Rule::in(array_map('strval', array_keys(CheckoutAddress::STATES)))],
            'effective_from' => ['nullable', 'date_format:Y-m-d\TH:i:sP'],
            'effective_until' => ['nullable', 'date_format:Y-m-d\TH:i:sP', Rule::when($request->filled('effective_from'), 'after:effective_from')],
            'hsn' => ['required', 'regex:/^(?:[0-9]{4}|[0-9]{6}|[0-9]{8})$/'],
            'rate' => ['required', 'decimal:0,2', 'between:0,100'],
            'mode' => ['required', 'in:inclusive,exclusive'],
        ]);
    }

    private function sellerGst(Request $request, string $code): array
    {
        abort_unless($code === 'profile', 422);
        if (is_string($request->input('gstin'))) {
            $request->merge(['gstin' => strtoupper($request->input('gstin'))]);
        }
        $settings = $request->validate([
            'gstin' => ['required', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'state_code' => ['required', 'string', Rule::in(array_map('strval', array_keys(CheckoutAddress::STATES)))],
            'address' => ['nullable', 'string', 'max:500'],
            'legal_name' => ['required', 'string', 'max:180'],
        ]);
        if (! str_starts_with($settings['gstin'], $settings['state_code'])) {
            throw ValidationException::withMessages(['gstin' => 'GSTIN must match the registration state.']);
        }

        return $settings;
    }

    private function coupon(Request $request, string $code, ?SellerAccount $seller): array
    {
        abort_unless(preg_match('/^[A-Za-z0-9_-]{1,40}$/', $code), 422);

        $settings = $request->validate([
            'customer_ids' => $seller ? ['missing'] : ['sometimes', 'array', 'list', 'max:200'],
            'customer_ids.*' => ['integer', 'distinct'],
            'customer_group_ids' => $seller ? ['missing'] : ['sometimes', 'array', 'list', 'max:200'],
            'customer_group_ids.*' => ['integer', 'distinct'],
            'product_ids' => ['sometimes', 'array', 'list', 'max:200'],
            'product_ids.*' => ['integer', 'distinct'],
            'active' => ['required', 'boolean'],
            'kind' => ['required', 'in:fixed,percentage'],
            'value' => ['required', 'decimal:0,2', 'gt:0', 'max:'.($request->input('kind') === 'percentage' ? '100' : '9999999999.99')],
            'maximum_discount' => ['nullable', 'decimal:0,2', 'between:0.01,9999999999.99'],
            'minimum' => ['nullable', 'decimal:0,2', 'between:0,9999999999.99'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i:sP'],
            'ends_at' => ['required', 'date_format:Y-m-d\TH:i:sP', 'after:starts_at'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
            'customer_limit' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
            'registered_only' => ['required', 'boolean'],
            'reduces_taxable_value' => ['required', 'boolean'],
            'category_ids' => ['sometimes', 'array', 'list', 'max:200'],
            'category_ids.*' => ['integer', 'distinct', Rule::exists('categories', 'id')->where('is_active', true)],
            'offer_ids' => ['sometimes', 'array', 'list', 'max:200'],
            'offer_ids.*' => ['integer', 'distinct', Rule::exists('seller_offers', 'id')->when($seller, fn ($rule) => $rule->where('seller_account_id', $seller->id))],
        ]);

        $products = DB::table('products');
        if ($seller) {
            $products->whereIn('id', DB::table('product_variants as v')->join('seller_offers as o', 'o.product_variant_id', '=', 'v.id')
                ->where('o.seller_account_id', $seller->id)->select('v.product_id'));
        }
        foreach (['product_ids' => $products, 'customer_ids' => User::customerAccounts()->whereNull('suspended_at'),
            'customer_group_ids' => DB::table('customer_groups')->where('active', true)] as $field => $query) {
            $ids = $settings[$field] ?? [];
            if ($ids && $query->whereIn('id', $ids)->count() !== count($ids)) {
                throw ValidationException::withMessages([$field => 'Choose valid, accessible records.']);
            }
        }

        return $settings;
    }
}
