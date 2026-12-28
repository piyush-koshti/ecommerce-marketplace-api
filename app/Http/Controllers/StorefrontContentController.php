<?php

namespace App\Http\Controllers;

use App\Services\StorefrontContent;
use App\Support\AdminPagination;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StorefrontContentController extends Controller
{
    public function index(Request $request, ?int $content = null): View
    {
        $request->validate(['search' => 'nullable|string|max:160', 'edit' => 'nullable|integer|min:1', 'kind' => 'nullable|in:page,faq,banner']);
        $content ??= $request->filled('edit') ? $request->integer('edit') : null;
        $current = $content === null ? null : DB::table('storefront_content')->where('id', $content)->firstOrFail();
        $kind = $current->kind ?? ($request->input('kind') ?: 'page');
        if ($current || $request->routeIs('admin.content.create')) {
            return view('admin.content-form', ['current' => $current, 'kind' => $kind, 'pages' => StorefrontContent::PAGES]);
        }
        $query = DB::table('storefront_content')->where('kind', $kind);
        if ($request->filled('search')) {
            $query->where('title', 'like', '%'.$request->input('search').'%');
        }
        $records = AdminPagination::listing($query->orderBy('position')->orderBy('id'), 'title');

        return view('admin.content', compact('records', 'kind'));
    }

    public function save(Request $request, ?int $content = null): RedirectResponse
    {
        $banner = $request->input('kind') === 'banner';
        $image = [Rule::requiredIf($banner && ! $content), 'nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'];
        $data = $request->validate([
            'version' => 'required|integer|min:0', 'kind' => 'required|in:page,faq,banner',
            'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', Rule::unique('storefront_content')->ignore($content), $request->input('kind') === 'page' ? Rule::in(array_keys(StorefrontContent::PAGES)) : Rule::notIn(array_keys(StorefrontContent::PAGES))],
            'title' => 'required|string|max:160', 'body' => 'required|string|max:12000', 'active' => 'required|boolean', 'position' => 'required|integer|min:0|max:100000',
            'starts_at' => 'nullable|date_format:Y-m-d\TH:i', 'ends_at' => ['nullable', 'date_format:Y-m-d\TH:i', Rule::when($request->filled('starts_at'), 'after:starts_at')],
            'meta_title' => 'nullable|string|max:160', 'meta_description' => 'nullable|string|max:320',
            'destination' => [Rule::requiredIf($banner), 'nullable', 'string', 'max:255', 'regex:~^/(?:products(?:/[a-z0-9-]+)?|categories/[a-z0-9-]+|pages/[a-z0-9-]+|faq)?$~D'],
            'desktop' => $image, 'mobile' => $image,
        ]);
        DB::transaction(function () use ($request, $content, $data, $banner): void {
            $row = $content ? DB::table('storefront_content')->where('id', $content)->lockForUpdate()->firstOrFail() : null;
            abort_unless((int) $data['version'] === ($row->version ?? 0) && (! $row || ($row->kind === $data['kind'] && $row->slug === $data['slug'])), 409);
            foreach (['mobile', 'desktop'] as $field) {
                unset($data[$field]);
                if ($banner && $request->hasFile($field)) {
                    $data[$field] = $request->file($field)->store('homepage', 'public');
                    abort_unless($data[$field], 500);
                }
            }
            foreach (['starts_at', 'ends_at'] as $field) {
                $data[$field] = $request->date($field)?->toDateTimeString();
            }
            $data['version'] = ($row->version ?? 0) + 1;
            $data['updated_at'] = now();
            if ($row) {
                DB::table('storefront_content')->where('id', $content)->update($data);
            } else {
                $content = DB::table('storefront_content')->insertGetId($data + ['created_at' => now()]);
            }
            DB::table('marketplace_audits')->insert(['actor_id' => $request->user()->id, 'action' => 'admin.content.save', 'method' => 'POST', 'entities' => json_encode(['content_id' => $content, 'version' => $data['version']], JSON_THROW_ON_ERROR), 'transition' => $data['active'] ? 'enabled' : 'disabled', 'response_status' => 302, 'created_at' => now()]);
        });

        return redirect()->route('admin.content', ['kind' => $data['kind']])->with('status', 'Content saved.');
    }

    public function locations(): View
    {
        abort_unless(Schema::hasTable('store_locations'), 404);
        $locations = DB::table('store_locations as l')->leftJoin('seller_accounts as s', 's.id', '=', 'l.seller_account_id')
            ->where('l.active', true)->where(function (Builder $query): void {
                $query->whereNull('l.seller_account_id')->orWhere('s.status', 'approved');
            })->orderBy('l.name')->orderBy('l.id')->paginate(20, ['l.name', 'l.address', 'l.hours', 'l.country', 'l.region_state', 'l.zone', 'l.service_language', 'l.contact', 's.display_name']);

        return view('storefront.locations', compact('locations'));
    }

    public function show(StorefrontContent $content, ?string $slug = null): View
    {
        abort_unless(Schema::hasTable('storefront_content'), 404);
        $page = $slug ? $content->published('page')->where('slug', $slug)->firstOrFail() : null;
        $questions = $slug ? null : $content->published('faq')->paginate(25);
        abort_if(! $page && ! $questions->total(), 404);

        return view('storefront.content', compact('page', 'questions'));
    }
}
