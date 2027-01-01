<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\V1\Checkout\CheckoutConfigurationController;
use App\Models\CheckoutRule;
use App\Support\AdminPagination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminCheckoutController extends Controller
{
    private function authorizeRule(Request $request, string $type): void
    {
        $user = $request->user();
        abort_unless($user->hasRole('super_admin') || $user->hasRole($type === 'tax' ? 'finance_admin' : 'operations_admin'), 403);
        abort_unless($user->hasAdminPermission($type === 'tax' ? 'finance.reconcile' : 'orders.manage'), 403);
    }

    public function index(Request $request, string $type, ?int $rule = null): View
    {
        $this->authorizeRule($request, $type);
        if ($rule !== null) {
            $request->merge(['edit' => $rule]);
        }
        $request->validate(['code' => 'nullable|string|max:64', 'seller' => 'nullable|integer|min:0', 'edit' => 'nullable|integer|min:1']);
        $query = CheckoutRule::where('type', $type);
        $source = null;
        if ($type === 'tax') {
            $request->validate(['copy' => 'nullable|integer|min:1|prohibits:edit', 'tax_class' => 'nullable|string|max:80']);
            if ($request->filled('copy')) {
                $source = (clone $query)->where('scope', 0)->whereNotNull('settings->tax_class')->findOrFail($request->integer('copy'));
            }
            if ($request->filled('tax_class')) {
                $query->where('settings->tax_class', $request->input('tax_class'));
            }
        }
        $editing = $request->filled('edit') ? (clone $query)->where('scope', 0)->findOrFail($request->integer('edit')) : null;
        if ($request->filled('seller')) {
            $query->where('scope', $request->integer('seller'));
        }
        if ($request->filled('code')) {
            $query->where('code', $type === 'coupon' ? strtoupper($request->input('code')) : $request->input('code'));
        }
        if ($type === 'coupon') {
            $request->validate(['scope' => 'nullable|in:marketplace,seller', 'status' => 'nullable|in:active,inactive', 'kind' => 'nullable|in:fixed,percentage']);
            if ($request->filled('scope')) {
                $query->where('scope', $request->scope === 'seller' ? '>' : '=', 0);
            }
            if ($request->filled('kind')) {
                $query->where('settings->kind', $request->kind);
            }
            if ($request->filled('status')) {
                $active = $request->status === 'active';
                $query->where(function (Builder $query) use ($active): void {
                    $query->where('settings->active', $active ? '1' : '0')
                        ->orWhere('settings->active', $active);
                });
            }
        }
        $rules = $query->orderBy('id', AdminPagination::direction())->paginate(AdminPagination::size())->withQueryString();
        $revision = $editing ? $this->revision($editing) : 'new';
        $redemptions = null;
        if ($type === 'coupon') {
            $redemptions = DB::table('coupon_redemptions as r')->join('checkout_rules as c', 'c.id', '=', 'r.checkout_rule_id')
                ->whereIn('c.id', $rules->pluck('id'))->orderByDesc('r.id')->paginate(AdminPagination::size(), ['c.code', 'r.order_id', 'r.created_at'], 'usage')->withQueryString();
        }

        return view('admin.checkout', compact('rules', 'editing', 'type', 'revision', 'redemptions', 'source'));
    }

    private function revision(CheckoutRule $rule): string
    {
        return hash('sha256', $rule->id.'|'.$rule->getRawOriginal('settings'));
    }

    public function save(Request $request, string $type, CheckoutConfigurationController $configuration): RedirectResponse
    {
        $this->authorizeRule($request, $type);
        $data = $request->validate(['current_password' => 'required|current_password:web', 'code' => 'required|string|max:64', 'revision' => 'required|string|max:64']);
        $code = $type === 'coupon' ? strtoupper($data['code']) : $data['code'];
        if ($type === 'coupon') {
            foreach (['offer_ids', 'category_ids', 'product_ids', 'customer_ids', 'customer_group_ids'] as $field) {
                $request->validate([$field => 'nullable|string|max:4200']);
                $request->merge([$field => $request->filled($field) ? array_map('trim', explode(',', $request->input($field))) : []]);
            }
        }
        DB::transaction(function () use ($configuration, $request, $data, $type, $code): void {
            $existing = CheckoutRule::where(['scope' => 0, 'type' => $type, 'code' => $code])->lockForUpdate()->first();
            abort_unless(hash_equals($existing ? $this->revision($existing) : 'new', $data['revision']), 409, 'Reload the current rule before editing.');
            $result = $configuration->save($request, $type, $code)->getData(true);
            DB::table('marketplace_audits')->insert(['action' => 'admin.checkout.'.$type, 'actor_id' => $request->user()->id, 'method' => 'POST', 'entities' => json_encode(['checkout_rule_id' => $result['data']['id']], JSON_THROW_ON_ERROR), 'transition' => $existing ? 'updated' : 'created', 'response_status' => 302, 'created_at' => now()]);
        }, 3);

        return redirect()->route('admin.checkout', ['type' => $type, 'code' => $code])->with('status', 'Marketplace rule saved.');
    }
}
