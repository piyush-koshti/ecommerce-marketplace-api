<?php

namespace App\Http\Controllers;

use App\Http\Middleware\RecordStorefrontVisit;
use App\Models\Order;
use App\Models\User;
use App\Services\CampaignPreview;
use App\Services\MarketplaceExport;
use App\Services\ReportFilters;
use App\Services\SellerFinance;
use App\Support\AdminPagination;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminPortalController extends Controller
{
    public function marketing(Request $request): View|StreamedResponse
    {
        $filters = $request->validate(['outcomes' => 'nullable|in:csv,xlsx', 'inactive_before' => 'nullable|date_format:Y-m-d|before_or_equal:today', 'group' => 'nullable|integer|exists:customer_groups,id', 'from' => 'nullable|date_format:Y-m-d', 'until' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')]]);
        $groups = DB::table('customer_groups')->where('active', true)->orderBy('name')->get();
        $default = $groups->firstWhere('default_slot', true)?->id ?? 0;
        $eligible = CampaignPreview::audience(User::customerAccounts());
        if (isset($filters['group'])) {
            abort_unless($groups->contains('id', $filters['group']), 404);
            $eligible->whereRaw('COALESCE(m.group_id,?) = ?', [$default, (int) $filters['group']]);
        }
        $carts = null;
        if (isset($filters['inactive_before'])) {
            $cutoff = $filters['inactive_before'].' 00:00:00';
            $carts = CampaignPreview::inactiveCarts($cutoff)
                ->whereIn('user_id', (clone $eligible)->select('users.id'))
                ->select(['id', 'user_id'])->withSum('items', 'quantity')->withMax('items', 'updated_at')->orderBy('id', AdminPagination::direction())->paginate(AdminPagination::size(), ['*'], 'carts')->withQueryString();
        }
        $subscribers = $eligible->orderBy('users.id', AdminPagination::direction())->paginate(AdminPagination::size(), ['users.id', 'prefs.updated_at as preference_updated_at'])->withQueryString();
        $suppressed = User::customerAccounts()->join('notification_preferences as prefs', 'prefs.user_id', '=', 'users.id')->whereNotNull('prefs.marketing_suppressed_at')->orderBy('users.id', AdminPagination::direction())->paginate(AdminPagination::size(), ['users.id', 'prefs.marketing_suppressed_at'], 'blocked')->withQueryString();
        $history = DB::table('notice_deliveries')->where('marketing', true)->where('channel', 'email');
        ReportFilters::period($history, $request);
        $outcomes = $history->selectRaw('status, count(*) as total')->groupBy('status')->orderBy('status')->get();
        $this->record($request, $request->only('from', 'until', 'outcomes'));
        if (isset($filters['outcomes'])) {
            $rows = $outcomes->map(fn (object $row): array => [$row->status, $row->total])->prepend(['status', 'total']);

            return app(MarketplaceExport::class)->stream($rows, 'marketing-outcomes', $filters['outcomes']);
        }

        return view('admin.marketing', compact('carts', 'suppressed', 'subscribers', 'groups', 'outcomes'));
    }

    public function suppression(Request $request, int $customer): RedirectResponse
    {
        $data = $request->validate(['current_password' => 'required|current_password:web', 'mode' => 'required|in:suppress,release']);
        DB::transaction(function () use ($request, $customer, $data): void {
            User::customerAccounts()->lockForUpdate()->findOrFail($customer);
            $prefs = DB::table('notification_preferences')->where('user_id', $customer)->lockForUpdate()->firstOrFail();
            $suppress = $data['mode'] === 'suppress';
            abort_if($suppress === (bool) $prefs->marketing_suppressed_at, 409);
            DB::table('notification_preferences')->where('user_id', $customer)->update(['marketing' => false, 'marketing_suppressed_at' => $suppress ? now() : null, 'updated_at' => now()]);
            $this->record($request, ['customer_id' => $customer], $data['mode']);
        });

        return back()->with('status', 'Marketing consent remains off.');
    }

    public function customerGroups(Request $request): View
    {
        $search = $request->validate(['search' => 'nullable|string|max:100'])['search'] ?? '';
        $query = DB::table('customer_groups');
        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }
        $groups = AdminPagination::listing($query->orderBy('name')->orderBy('id'));

        return view('admin.customer-groups', compact('groups'));
    }

    public function customerGroupForm(?int $group = null): View
    {
        $group = $group === null ? null : DB::table('customer_groups')->where('id', $group)->firstOrFail();
        $defaultGroup = DB::table('customer_groups')->where('default_slot', true)->value('id') ?? 0;

        return view('admin.customer-group-form', compact('group', 'defaultGroup'));
    }

    public function saveCustomerGroup(Request $request, ?int $group = null): RedirectResponse
    {
        DB::transaction(function () use ($request, $group): void {
            DB::table('roles')->where('name', 'customer')->lockForUpdate()->firstOrFail();
            $row = $group ? DB::table('customer_groups')->where('id', $group)->lockForUpdate()->firstOrFail() : null;
            $data = $request->validate([
                'name' => ['required', 'string', 'max:100', Rule::unique('customer_groups')->ignore($group)],
                'description' => 'nullable|string|max:500',
                'mode' => 'required|in:active,inactive,default',
                'revision' => 'required|integer|min:0',
                'previous_default' => 'required|integer|min:0',
            ]);
            $default = DB::table('customer_groups')->where('default_slot', true)->value('id');
            abort_if((int) $data['revision'] !== (int) ($row->revision ?? 0) || (int) $data['previous_default'] !== (int) $default, 409);
            if ($data['mode'] === 'default' && $default && $default !== $group) {
                DB::table('customer_groups')->where('id', $default)->update(['default_slot' => null, 'revision' => DB::raw('revision + 1'), 'updated_at' => now()]);
            }
            $fields = ['name' => $data['name'], 'description' => $data['description'] ?? null, 'active' => $data['mode'] !== 'inactive', 'default_slot' => $data['mode'] === 'default' ? true : null, 'updated_at' => now()];
            if ($group) {
                DB::table('customer_groups')->where('id', $group)->update($fields + ['revision' => $row->revision + 1]);
            } else {
                $group = DB::table('customer_groups')->insertGetId($fields + ['created_at' => now()]);
            }
            $this->record($request, ['group_id' => $group, 'previous_default' => (int) $default], $data['mode']);
        });

        return to_route('admin.groups.index')->with('status', 'Customer group saved.');
    }

    public function assignCustomerGroup(Request $request, int $customer): RedirectResponse
    {
        $data = $request->validate(['group_id' => 'nullable|integer|min:1', 'previous' => 'required|integer|min:0']);
        DB::transaction(function () use ($request, $customer, $data): void {
            User::customerAccounts()->whereKey($customer)->lockForUpdate()->firstOrFail();
            $previous = DB::table('customer_memberships')->where('user_id', $customer)->lockForUpdate()->value('group_id');
            abort_if((int) $previous !== (int) $data['previous'], 409);
            $group = $data['group_id'] ?? null;
            if ($group) {
                DB::table('customer_groups')->where('active', true)->where('id', $group)->lockForUpdate()->firstOrFail();
            }
            DB::table('customer_memberships')->updateOrInsert(['user_id' => $customer], ['group_id' => $group]);
            $this->record($request, ['customer_id' => $customer, 'group_id' => (int) $group, 'previous_group' => (int) $previous]);
        });

        return back()->with('status', 'Customer group assignment saved.');
    }

    public function customers(Request $request): View|StreamedResponse
    {
        $data = $request->validate(['customer_id' => 'nullable|integer|min:1', 'search' => 'nullable|string|max:100', 'status' => 'nullable|in:active,suspended']);
        $groupFilter = $request->validate(['group' => 'nullable|integer|min:0', 'format' => 'nullable|in:csv,xlsx']);
        $groups = DB::table('customer_groups')->orderBy('name')->get()->keyBy('id');
        $defaultGroup = $groups->firstWhere('default_slot', true)?->id ?? 0;
        $accounts = User::customerAccounts()->leftJoin('customer_memberships as membership', 'membership.user_id', '=', 'users.id');
        if (isset($data['customer_id'])) {
            $accounts->where('users.id', $data['customer_id']);
        }
        if (isset($groupFilter['group'])) {
            $accounts->whereRaw('COALESCE(membership.group_id, ?) = ?', [$defaultGroup, (int) $groupFilter['group']]);
        }
        if ($request->filled('search')) {
            $accounts->where('name', 'like', '%'.$data['search'].'%');
        }
        if ($request->filled('status')) {
            $accounts->whereNull('suspended_at', 'and', $data['status'] === 'suspended');
        }

        if (isset($groupFilter['format'])) {
            abort_unless($request->user()->hasAdminPermission('reports.view'), 403);
            $population = $accounts->selectRaw('COALESCE(membership.group_id, ?) AS effective_group, users.suspended_at', [$defaultGroup]);
            $summary = DB::query()->fromSub($population, 'population')
                ->leftJoin('customer_groups as cg', 'cg.id', '=', 'population.effective_group')
                ->selectRaw("population.effective_group as id, COALESCE(cg.name, 'No group') as group_name, COUNT(*) as customers, COUNT(population.suspended_at) as suspended")
                ->groupBy('population.effective_group', 'cg.name');
            DB::table('marketplace_audits')->insert(['actor_id' => $request->user()->id, 'action' => 'admin.groups.export', 'method' => 'GET', 'entities' => json_encode(['group_id' => $groupFilter['group'] ?? null, 'format' => $groupFilter['format']], JSON_THROW_ON_ERROR), 'response_status' => 200, 'created_at' => now()]);

            return app(MarketplaceExport::class)->download(DB::query()->fromSub($summary, 'group_totals'), ['id', 'group_name', 'customers', 'suspended'], 'customer-group-counts', $groupFilter['format']);
        }

        $canSeeContact = $this->canSeeCustomerContact($request);
        $columns = ['users.id', 'name', 'membership.group_id', 'email_verified_at', 'suspended_at', 'created_at'];
        if ($canSeeContact) {
            $columns[] = 'email';
        }
        $customers = $accounts->orderBy('users.id', AdminPagination::direction())->paginate(AdminPagination::size(), $columns)->withQueryString();

        return view('admin.portal', compact('customers', 'groups', 'defaultGroup', 'canSeeContact'));
    }

    private function canSeeCustomerContact(Request $request): bool
    {
        return $request->user()->hasRole('super_admin') && $request->user()->hasAdminPermission('orders.manage');
    }

    public function customer(Request $request, int $customer): View
    {
        $editing = $request->routeIs('admin.customers.edit');
        $staff = $request->user();
        $canSeeContact = $this->canSeeCustomerContact($request);
        $account = User::customerAccounts()->select(['id', 'name', 'created_at', 'email_verified_at', 'suspended_at'])
            ->when($canSeeContact, fn ($query) => $query->addSelect(['email', 'mobile']))
            ->with('addresses:id,user_id,city,state,country_code,postal_code,is_default,is_default_billing')->findOrFail($customer);
        $groups = DB::table('customer_groups')->orderBy('name')->get()->keyBy('id');
        $assigned = DB::table('customer_memberships')->where('user_id', $customer)->value('group_id');
        $group = $assigned ? $groups->get($assigned) : $groups->firstWhere('default_slot', true);
        $answers = $canSeeContact ? DB::table('customer_field_answers as answers')
            ->join('customer_fields as fields', 'fields.id', '=', 'answers.field_id')
            ->where('answers.user_id', $customer)->where('fields.active', true)
            ->orderBy('fields.position')->get(['answers.address_key', 'fields.label', 'answers.answer'])->groupBy('address_key') : collect();
        $events = ! $editing && $staff->hasAdminPermission('orders.view') ? $this->customerEvents($customer) : null;
        $tickets = ! $editing && $staff->hasAdminPermission('support.view') && ($staff->hasRole('super_admin') || $staff->hasRole('support_agent'))
            ? DB::table('support_tickets')->where('customer_id', $customer)->latest('id')->paginate(5, ['id', 'subject', 'status'], 'tickets')->withQueryString() : null;
        $notes = ! $editing && ($staff->hasRole('super_admin') || $staff->hasRole('operations_admin') || $staff->hasRole('support_agent'))
            ? DB::table('admin_notes')->where('customer_id', $customer)->latest('id')->paginate(10, ['author_id', 'created_at', 'body'], 'notes')->withQueryString() : null;

        return view('admin.customer', compact('editing', 'account', 'groups', 'assigned', 'group', 'answers', 'events', 'tickets', 'notes', 'canSeeContact'));
    }

    public function customerHistory(int $customer): View
    {
        $account = User::customerAccounts()->select(['id', 'name', 'created_at', 'email_verified_at', 'suspended_at'])->findOrFail($customer);
        $events = $this->customerEvents($customer);

        return view('admin.portal', compact('account', 'events'));
    }

    private function customerEvents(int $customer): LengthAwarePaginator
    {
        $placed = DB::table('orders')->where('user_id', $customer)
            ->selectRaw("id as order_id, created_at, order_number, 'order' as kind, status");
        $cases = DB::table('order_adjustments as cases')->join('seller_orders as groups_for_customer', 'groups_for_customer.id', '=', 'cases.seller_order_id')
            ->join('orders', 'orders.id', '=', 'groups_for_customer.order_id')->where('orders.user_id', $customer)
            ->select(['orders.id as order_id', 'cases.created_at', 'orders.order_number', 'cases.kind', 'cases.status']);
        $refunds = DB::table('refund_submissions as refunds')
            ->join('order_adjustments as cases', 'cases.id', '=', 'refunds.order_adjustment_id')
            ->join('seller_orders as sellers', 'sellers.id', '=', 'cases.seller_order_id')
            ->join('orders', 'orders.id', '=', 'sellers.order_id')->where('orders.user_id', $customer)
            ->selectRaw("orders.id as order_id, refunds.created_at, orders.order_number, 'refund' as kind, refunds.status");

        return DB::query()->fromSub($placed->unionAll($cases)->unionAll($refunds), 'customer_events')->orderBy('created_at', AdminPagination::direction())->orderBy('order_number')->orderBy('kind')->paginate(AdminPagination::size())->withQueryString();
    }

    public function note(Request $request, string $subject, int $record): RedirectResponse
    {
        abort_unless($request->user()->hasAdminPermission($subject.'s.view'), 403);
        $data = $request->validate(['body' => 'required|string|max:1000']);
        DB::transaction(function () use ($request, $subject, $record, $data): void {
            $query = $subject === 'customer' ? User::customerAccounts() : Order::query();
            $query->lockForUpdate()->findOrFail($record);
            $key = $subject.'_id';
            $id = DB::table('admin_notes')->insertGetId([$key => $record, 'author_id' => $request->user()->id, 'body' => $data['body'], 'created_at' => now()]);
            $this->record($request, [$key => $record, 'note_id' => $id]);
        });

        return back()->with('status', 'Private note added.');
    }

    public function updateCustomer(Request $request, int $customer): RedirectResponse
    {
        $data = $request->validate(['status' => 'required|in:active,suspended', 'current_password' => 'required|current_password:web']);
        DB::transaction(function () use ($request, $customer, $data): void {
            $account = User::customerAccounts()->lockForUpdate()->findOrFail($customer);
            $suspend = $data['status'] === 'suspended';
            abort_if($suspend === ($account->suspended_at !== null), 409);
            $account->forceFill(['suspended_at' => $suspend ? now() : null, 'remember_token' => null])->save();
            $account->tokens()->delete();
            $this->record($request, ['customer_id' => $account->id], $data['status']);
        });

        return back()->with('status', 'Account status updated.');
    }

    public function overview(Request $request): View|StreamedResponse
    {
        $request->validate(ReportFilters::dates($request) + ['conversion' => 'nullable|in:csv,xlsx', 'seller_account_id' => 'nullable|integer|min:1']);
        $user = $request->user();
        if ($request->filled('conversion')) {
            abort_unless($user->hasAdminPermission('finance.view') && $user->hasAdminPermission('reports.view'), 403);
            $request->validate(['seller_account_id' => 'prohibited']);
            $rows = [['from', 'through', 'orders', 'visits', 'converted', 'conversion_percent']];
            foreach ($this->financialOverview($request)['comparison'] as $period) {
                $rate = $period['sessions'] ? number_format(100 * $period['converted'] / $period['sessions'], 2, '.', '') : null;
                $rows[] = [$period['from'], $period['through'], $period['orders'], $period['sessions'], $period['converted'], $rate];
            }
            $this->record($request, $request->only('from', 'until', 'conversion'));

            return app(MarketplaceExport::class)->stream($rows, 'conversion', $request->input('conversion'));
        }
        $metrics = [];
        $links = [];
        $super = $user->hasRole('super_admin');
        $operations = $super || $user->hasRole('operations_admin');
        $recent = [];
        $registrations = [];
        $activity = [];
        $finance = null;
        if ($user->hasAdminPermission('inventory.view')) {
            if ($super || $user->hasRole('warehouse_fulfilment')) {
                $links['Low-stock offers'] = route('admin.inventory', ['state' => 'threshold']);
            }
            $metrics['Low-stock offers'] = DB::table('inventory_items')
                ->whereRaw('quantity_on_hand <= quantity_reserved + quantity_damaged + low_stock_threshold')->count();
        }
        if ($user->hasAdminPermission('orders.view')) {
            $links['Open returns'] = route('admin.orders', ['returns' => 'open']);
            $metrics['Open returns'] = DB::table('order_adjustments')->where('kind', 'return')
                ->whereNotIn('status', ['declined', 'refunded', 'adjusted'])->count();
        }
        if ($user->hasAdminPermission('sellers.view')) {
            $registrations = DB::table('seller_accounts')->latest('id')->limit(5)->get(['legal_business_name', 'status', 'created_at']);
        }
        if ($user->hasAdminPermission('audit_logs.view')) {
            $activity = DB::table('marketplace_audits')->where(function ($query): void {
                $query->where('action', 'like', 'admin.%')->orWhere('action', 'like', 'api.v1.admin.%');
            })->latest('id')->limit(5)->get(['actor_id', 'action', 'created_at']);
        }
        if ($user->hasAdminPermission('finance.view')) {
            if ($super || $user->hasRole('finance_admin')) {
                if ($user->hasAdminPermission('payouts.view')) {
                    $links['Requested payouts'] = route('admin.finance', ['section' => 'payouts', 'status' => 'requested']);
                }
                $links['Settlements awaiting approval'] = route('admin.finance', ['section' => 'settlements', 'status' => 'pending']);
            }
            $metrics['Requested payouts'] = DB::table('seller_payouts')->where('status', 'requested')->count();
            $metrics['Settlements awaiting approval'] = DB::table('seller_settlements')->where('status', 'pending')->count();
            $finance = $this->financialOverview($request);
        }
        if ($user->hasAdminPermission('customers.view')) {
            $metrics['Customers'] = User::customerAccounts()->count();
            $links['Customers'] = route('admin.customers');
        }
        foreach (['sellers' => 'seller_accounts', 'products' => 'products', 'orders' => 'orders'] as $module => $table) {
            if (! $user->hasAdminPermission($module.'.view')) {
                continue;
            }
            $query = DB::table($table);
            if ($module === 'orders') {
                $query = $this->overviewOrders($request);
                $recent = (clone $query)->latest('id')->limit(6)->get(['order_number', 'status', 'created_at']);
            }
            $counts = $query->selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');
            $parameters = $module === 'orders' ? $request->only(['from', 'until', 'seller_account_id']) : [];
            $canOpen = $module === 'orders' || $operations;
            if ($canOpen) {
                $links[ucfirst($module)] = route('admin.'.$module, $parameters);
            }
            $metrics[ucfirst($module)] = $counts->sum();
            foreach ($module === 'orders' ? $counts->keys()->push('confirmed')->unique() : ['approved', 'pending_review'] as $status) {
                $label = ucfirst($module).' / '.str_replace('_', ' ', $status);
                if ($canOpen && ($module !== 'orders' || in_array($status, AdminOrderStatusController::STATES, true))) {
                    $links[$label] = route('admin.'.$module, $parameters + ['status' => $status]);
                }
                $metrics[$label] = $counts->get($status, 0);
            }
        }

        return view('admin.portal', compact('metrics', 'links', 'recent', 'registrations', 'activity', 'finance'));
    }

    private function ledgerSummary(Builder $orders): Collection
    {
        $groups = DB::table('seller_orders as so')
            ->joinSub($orders->select('id', 'currency'), 'o', 'o.id', '=', 'so.order_id')
            ->whereNotIn('so.status', ['pending_payment', 'expired'])
            ->select('so.id', 'so.seller_account_id', 'o.currency')
            ->selectRaw("case when exists (
                select 1 from order_adjustments a
                where a.seller_order_id = so.id
                and (a.status = 'refunded' or (a.kind = 'cancel' and a.status in ('adjusted','refund_pending','approved','refund_denied')))
                and not exists (
                    select 1 from seller_ledger r where r.order_adjustment_id = a.id
                    and r.seller_order_id = so.id and r.seller_account_id = so.seller_account_id
                    and r.amount_minor = -CAST(a.amount_minor AS SIGNED)
                )
            ) then 1 else 0 end as missing_reversal");

        return DB::query()->fromSub($groups, 'g')
            ->leftJoin('seller_ledger as l', fn (JoinClause $join) => $join->on('l.seller_order_id', '=', 'g.id')->on('l.seller_account_id', '=', 'g.seller_account_id'))
            ->selectRaw("g.currency, count(distinct g.id) - count(distinct case when l.event_key like 'order-%' then g.id end)
                + count(l.id) - count(l.commission_minor)
                + count(distinct case when g.missing_reversal = 1 then g.id end) as missing,
                sum(case when l.event_key like 'order-%' or l.order_adjustment_id is not null then l.amount_minor else 0 end) as net_sales,
                sum(l.commission_minor) as fees, sum(l.commission_minor) as commission, sum(l.amount_minor - l.commission_minor) as earnings")
            ->groupBy('g.currency')->get();
    }

    private function overviewOrders(Request $request, bool $applyDates = true): Builder
    {
        $orders = DB::table('orders');
        if ($request->filled('seller_account_id')) {
            $orders->whereIn('id', ReportFilters::exclusiveOrders($request->integer('seller_account_id')));
        }
        if ($applyDates) {
            ReportFilters::period($orders, $request);
        }

        return $orders;
    }

    private function financialOverview(Request $request): array
    {
        $orders = $this->overviewOrders($request);
        $payments = (clone $orders)->groupBy('payment_status')->selectRaw('payment_status, count(*) as total')->pluck('total', 'payment_status');
        $totals = (clone $orders)->selectRaw('currency, sum(subtotal) as gmv, sum(grand_total) as payable')->groupBy('currency')->get();
        $trend = (clone $orders)->selectRaw('date(created_at) as sales_day, currency, sum(subtotal) as gmv, count(*) as orders')->groupByRaw('date(created_at), currency')->orderByDesc('sales_day')->orderBy('currency')->limit(14)->get();
        $end = ($request->date('until') ?? today())->startOfDay()->addDay();
        $start = $request->date('from')?->startOfDay() ?? $end->copy()->subDays(7);
        if ($start >= $end) {
            $end = $start->copy()->addDay();
        }
        $previous = $start->copy()->subDays((int) $start->diffInDays($end));
        $comparison = [];
        $visitsEnabled = ! $request->filled('seller_account_id') && RecordStorefrontVisit::enabled();
        $coverage = $visitsEnabled ? DB::table('storefront_visits')->min('started_at') : null;
        $online = $coverage ? DB::table('storefront_visits')->where('seen_at', '>', now()->subMinutes(5))->count() : null;
        foreach ([[$start, $end], [$previous, $start]] as [$first,$after]) {
            $period = $this->overviewOrders($request, false)->where('created_at', '>=', $first)->where('created_at', '<', $after);
            $cohort = $this->ledgerSummary(clone $period);
            $visits = $coverage ? DB::table('storefront_visits')->where('started_at', '>=', $first)->where('started_at', '<', $after) : null;
            $sessions = $visits?->count();
            $converted = $sessions ? $visits->join('visit_quotes', 'visit_id', '=', 'storefront_visits.id')->join('orders', 'orders.checkout_session_id', '=', 'visit_quotes.checkout_session_id')->distinct()->count('visit_id') : null;
            $comparison[] = ['sessions' => $sessions, 'converted' => $converted, 'from' => $first->toDateString(), 'through' => $after->copy()->subDay()->toDateString(), 'orders' => $period->count(), 'revenue' => $cohort];
        }
        $groups = DB::table('seller_orders')->joinSub($orders->select('id', 'currency'), 'sales', 'sales.id', '=', 'seller_orders.order_id')->select('seller_orders.id', 'seller_orders.seller_account_id', 'sales.currency');
        $ledger = $this->ledgerSummary(clone $orders);
        $refunds = DB::table('order_adjustments')->joinSub($groups, 'groups_for_orders', 'groups_for_orders.id', '=', 'order_adjustments.seller_order_id')
            ->where('status', 'refunded')->selectRaw('currency, sum(amount_minor) as refunded')->groupBy('currency')->get();

        $sellers = DB::table('seller_accounts')->when($request->filled('seller_account_id'), fn ($query) => $query->where('id', $request->integer('seller_account_id')))->orderBy('id')->simplePaginate(10, ['id', 'legal_business_name'], 'balances')->withQueryString();
        $selection = $request->validate(['balance_seller' => 'nullable|integer|min:1|exists:seller_accounts,id']);
        $selected = $request->filled('seller_account_id') && $request->integer('seller_account_id') !== $request->integer('balance_seller') ? null : ($selection['balance_seller'] ?? null);
        $balance = $selected ? app(SellerFinance::class)->balance((int) $selected) : null;

        return compact('payments', 'totals', 'trend', 'ledger', 'refunds', 'sellers', 'balance', 'selected', 'comparison', 'online', 'coverage');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string']]);
        if (! Auth::attemptWhen($credentials, fn (User $user): bool => $user->canEnterAdministration())) {
            throw ValidationException::withMessages(['email' => 'Unable to sign in with these credentials.']);
        }
        $request->session()->regenerate();
        $request->session()->put('password_hash_web', Auth::guard('web')->hashPasswordForCookie($request->user()->getAuthPassword()));
        $request->session()->put('admin_session_version', (int) $request->user()->admin_session_version);
        $this->record($request);

        return redirect()->route('admin.home');
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->record($request);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate(['current_password' => ['required', 'current_password:web'], 'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::min(8)]]);
        DB::transaction(function () use ($request, $data): void {
            $request->user()->forceFill(['password' => $data['password'], 'remember_token' => null])->save();
            $request->user()->tokens()->delete();
            $this->record($request);
        });
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('status', 'Password changed. Sign in again.');
    }

    /** @param array{group_id?: int,previous_default?: int,previous_group?: int,customer_id?: int, order_id?: int, note_id?: int} $entities */
    private function record(Request $request, array $entities = [], ?string $transition = null): void
    {
        DB::table('marketplace_audits')->insert([
            'actor_id' => $request->user()->id,
            'action' => $request->route()->getName(),
            'method' => $request->method(),
            'entities' => json_encode($entities, JSON_THROW_ON_ERROR),
            'transition' => $transition,
            'response_status' => $request->isMethod('GET') ? 200 : 302,
            'created_at' => now(),
        ]);
    }

    public function audits(Request $request): View
    {
        $filters = $request->validate(['actor_id' => 'nullable|integer|min:1', 'module' => 'nullable|string|regex:/^[a-zA-Z0-9.]+$/|max:80', 'action' => 'nullable|string|max:160', ...ReportFilters::dates($request)]);
        $query = DB::table('marketplace_audits');
        foreach (['actor_id', 'action'] as $key) {
            if (isset($filters[$key])) {
                $query->where($key, $filters[$key]);
            }
        }
        if (isset($filters['module'])) {
            $query->where('action', 'like', $filters['module'].'.%');
        }
        if (isset($filters['from'])) {
            $query->where('created_at', '>=', $filters['from']);
        }
        if (isset($filters['until'])) {
            $query->where('created_at', '<', $request->date('until')->addDay());
        }

        return view('admin.portal', ['audits' => $query->orderBy('id', AdminPagination::direction())->paginate(AdminPagination::size())->withQueryString()]);
    }
}
