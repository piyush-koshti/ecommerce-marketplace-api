<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\V1\Admin\AttributeController;
use App\Http\Controllers\Api\V1\Admin\BrandController;
use App\Http\Controllers\Api\V1\Admin\CategoryController;
use App\Models\Attribute;
use App\Models\Brand;
use App\Models\Category;
use App\Support\AdminPagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminTaxonomyController extends Controller
{
    private const SECTIONS = ['categories' => [Category::class, CategoryController::class], 'brands' => [Brand::class, BrandController::class], 'attributes' => [Attribute::class, AttributeController::class]];

    public function index(Request $request, string $section): View
    {
        abort_unless($request->user()->hasAdminPermission($section.'.view'), 403);
        $data = $request->validate([
            'search' => 'nullable|string|max:150',
            'state' => 'nullable|in:yes,no',
            'group' => 'nullable|string|max:100',
            'type' => 'nullable|string|max:40',
            'sort' => 'nullable|in:name,reverse,newest,oldest',
        ]);
        $model = self::SECTIONS[$section][0];
        $query = $model::query();
        if (isset($data['search'])) {
            $query->where('name', 'like', '%'.$data['search'].'%');
        }
        if ($section === 'attributes') {
            foreach (['group' => 'group_name', 'type' => 'data_type'] as $key => $column) {
                if (isset($data[$key])) {
                    $query->where($column, $data[$key]);
                }
            }
        }
        if (isset($data['state'])) {
            $query->where($section === 'attributes' ? 'is_filterable' : 'is_active', $data['state'] === 'yes');
        }
        match ($data['sort'] ?? 'name') {
            'newest' => $query->orderByDesc('id'),
            'oldest' => $query->orderBy('id'),
            'reverse' => $query->orderByDesc('name')->orderBy('id'),
            default => $query->orderBy('name')->orderBy('id'),
        };
        if ($section === 'categories') {
            $query->with('parent:id,name');
        }

        return view('admin.taxonomy', ['section' => $section, 'records' => $query->paginate(AdminPagination::size())->withQueryString(), 'canCreate' => $request->user()->hasAdminPermission($section.'.create'), 'canUpdate' => $request->user()->hasAdminPermission($section.'.update')]);
    }

    public function form(Request $request, string $section, ?int $record = null): View
    {
        $permission = $record === null ? 'create' : 'update';
        abort_unless($request->user()->hasAdminPermission($section.'.view') && $request->user()->hasAdminPermission($section.'.'.$permission), 403);
        $model = self::SECTIONS[$section][0];
        $record = $record === null ? null : $model::findOrFail($record);
        $parents = [];
        if ($section === 'categories') {
            $record?->load('attributes:id,name');
            $parents = Category::query()->when($record, fn ($query) => $query->whereKeyNot($record->id))
                ->orderBy('name')->orderBy('id')->select(['id', 'name'])->cursor();
        }

        return view('admin.taxonomy-form', compact('section', 'record', 'parents'));
    }

    public function mapAttribute(Request $request, int $category): RedirectResponse
    {
        $data = $request->validate(['attribute_id' => 'required|integer|exists:attributes,id', 'is_required' => 'required|boolean', 'is_filterable' => 'required|boolean', 'sort_order' => 'required|integer|min:0']);
        DB::transaction(function () use ($request, $category, $data): void {
            $target = Category::lockForUpdate()->findOrFail($category);
            $target->attributes()->syncWithoutDetaching([$data['attribute_id'] => ['is_required' => $data['is_required'], 'is_filterable' => $data['is_filterable'], 'sort_order' => $data['sort_order']]]);
            DB::table('marketplace_audits')->insert(['actor_id' => $request->user()->id, 'action' => 'admin.categories.mapping', 'method' => 'POST', 'entities' => json_encode(['category_id' => $category, 'attribute_id' => (int) $data['attribute_id']], JSON_THROW_ON_ERROR), 'response_status' => 302, 'created_at' => now()]);
        });

        return back()->with('status', 'Attribute mapping saved.');
    }

    public function save(Request $request, string $section, ?int $record = null): RedirectResponse
    {
        $action = $record === null ? 'create' : 'update';
        abort_unless($request->user()->hasAdminPermission($section.'.'.$action), 403);
        $uploaded = null;
        try {
            DB::transaction(function () use ($request, $section, $record, $action, &$uploaded): void {
                [$model,$controller] = self::SECTIONS[$section];
                $api = app($controller);
                $result = $record === null ? $api->store($request) : $api->update($request, $model::lockForUpdate()->findOrFail($record));
                $payload = $result->getData(true);
                if (! $result->isSuccessful()) {
                    throw ValidationException::withMessages(['parent_id' => $payload['error']['message']]);
                }
                $target = $model::findOrFail($payload['data']['id']);
                if ($section === 'attributes') {
                    $fields = $request->validate(['group_name' => 'nullable|string|max:100', 'choices' => 'nullable|string|max:8000']);
                    if ($request->has('choices')) {
                        $values = collect(preg_split('/\R/', $fields['choices'] ?? ''))->map(fn (string $value): string => trim($value))->filter(fn (string $value): bool => $value !== '')->values();
                        if (($values->isNotEmpty() && ! in_array($target->data_type, ['select', 'multiselect'], true)) || $values->count() > 100 || $values->unique(fn (string $v): string => mb_strtolower($v))->count() !== $values->count() || $values->contains(fn (string $v): bool => mb_strlen($v) > 255 || str_contains($v, ','))) {
                            throw ValidationException::withMessages(['choices' => 'Use up to 100 distinct choices without commas, only for select or multiselect attributes.']);
                        }
                        $fields['allowed_values'] = $values->isEmpty() ? null : $values->all();
                    }
                    unset($fields['choices']);
                } else {
                    $fields = $request->validate(['meta_title' => 'nullable|string|max:160', 'meta_description' => 'nullable|string|max:320', 'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=4096,max_height=4096']);
                    unset($fields['image']);
                    $previous = $target->image_path;
                    if ($request->boolean('remove_image')) {
                        $fields['image_path'] = null;
                    }
                    if ($request->hasFile('image')) {
                        $fields['image_path'] = $uploaded = $request->file('image')->store('catalogue/'.$section, 'public');
                        abort_unless($fields['image_path'], 500);
                    }
                }
                if (isset($previous) && array_key_exists('image_path', $fields) && preg_match('~^catalogue/'.$section.'/[a-zA-Z0-9]+\.(jpg|jpeg|png|webp)$~D', $previous)) {
                    DB::afterCommit(fn () => Storage::disk('public')->delete($previous));
                }
                $target->forceFill($fields)->save();
                DB::table('marketplace_audits')->insert(['actor_id' => $request->user()->id, 'action' => 'admin.'.$section.'.'.$action, 'method' => 'POST', 'entities' => json_encode(['record_id' => $payload['data']['id']], JSON_THROW_ON_ERROR), 'response_status' => 302, 'created_at' => now()]);
            });

        } catch (\Throwable $exception) {
            if ($uploaded && ! self::SECTIONS[$section][0]::where('image_path', $uploaded)->exists()) {
                Storage::disk('public')->delete($uploaded);
            }
            throw $exception;
        }

        return to_route('admin.taxonomy', $section)->with('status', 'Catalogue changes saved.');
    }
}
