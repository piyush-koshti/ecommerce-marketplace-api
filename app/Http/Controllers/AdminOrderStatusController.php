<?php

namespace App\Http\Controllers;

use App\Services\StorefrontContent;
use App\Support\AdminPagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminOrderStatusController extends Controller
{
    public const STATES = ['pending_payment', 'confirmed', 'delivered', 'partially_delivered', 'cancelled'];

    public static function registry(): array
    {
        $labels = app(StorefrontContent::class)->settings()['order_labels'] ?? [];
        $rows = [];
        foreach (self::STATES as $index => $state) {
            $label = $labels[$state] ?? [];
            $rows[$state] = $label + ['code' => $state, 'label' => str($state)->headline()->toString(), 'description' => '', 'colour' => '#164e63', 'position' => ($index + 1) * 10, 'active' => true, 'configured' => isset($labels[$state])];
        }

        return collect($rows)->sortBy('position')->all();
    }

    public function index(Request $request): View
    {
        $request->validate(['search' => 'nullable|string|max:100', 'sort' => 'nullable|in:label,position,code']);
        $rows = collect(self::registry())->filter(fn (array $row): bool => str_contains(mb_strtolower($row['code'].' '.$row['label']), mb_strtolower((string) $request->input('search'))))->sortBy($request->input('sort') ?? 'position');
        $size = AdminPagination::size();
        $page = LengthAwarePaginator::resolveCurrentPage();
        $records = (new LengthAwarePaginator($rows->forPage($page, $size), $rows->count(), $size, $page, ['path' => $request->url()]))->withQueryString();

        return view('admin.statuses', compact('records'));
    }

    public function form(?string $code = null): View
    {
        $states = self::registry();
        abort_if($code !== null && ! isset($states[$code]), 404);
        $entry = $states[$code] ?? [];
        $history = DB::table('marketplace_audits')->where('action', 'admin.order.label')->where('entities->code', $code)->latest('id')->limit(20)->get();

        return view('admin.status-form', compact('states', 'entry', 'code', 'history'));
    }

    public function save(Request $request, ?string $code = null): RedirectResponse
    {
        $data = $request->validate(['code' => [$code ? 'prohibited' : 'required', Rule::in(self::STATES)], 'label' => 'required|string|max:60', 'description' => 'nullable|string|max:250', 'colour' => 'required|regex:/^#[a-fA-F0-9]{6}$/D', 'position' => 'required|integer|min:0|max:999', 'active' => 'required|boolean']);
        $key = $code ?? $data['code'];
        abort_unless(in_array($key, self::STATES, true), 404);
        unset($data['code']);
        DB::transaction(function () use ($request, $data, $key, $code): void {
            DB::table('permissions')->where('name', 'orders.manage')->lockForUpdate()->first();
            $version = DB::table('marketplace_preferences')->latest('id')->lockForUpdate()->first();
            $settings = json_decode($version->settings ?? '{}', true, flags: JSON_THROW_ON_ERROR);
            abort_if(! $code && isset($settings['order_labels'][$key]), 409);
            $settings['order_labels'][$key] = $data;
            $id = DB::table('marketplace_preferences')->insertGetId(['actor_id' => $request->user()->id, 'settings' => json_encode($settings, JSON_THROW_ON_ERROR), 'created_at' => now()]);
            DB::table('marketplace_audits')->insert(['actor_id' => $request->user()->id, 'action' => 'admin.order.label', 'method' => 'POST', 'entities' => json_encode(['code' => $key, 'version' => $id, 'label' => $data['label']], JSON_THROW_ON_ERROR), 'response_status' => 302, 'created_at' => now()]);
        });

        return to_route('admin.statuses.index')->with('status', 'Display label saved.');
    }
}
