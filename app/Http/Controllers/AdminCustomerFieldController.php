<?php

namespace App\Http\Controllers;

use App\Services\CustomerFields;
use App\Support\AdminPagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminCustomerFieldController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->validate(['search' => 'nullable|string|max:100'])['search'] ?? '';
        $query = DB::table('customer_fields');
        if ($search !== '') {
            $query->where('label', 'like', '%'.$search.'%');
        }

        return view('admin.customer-fields', ['fields' => AdminPagination::listing($query->orderBy('context')->orderBy('position')->orderBy('id'), 'label')]);
    }

    public function form(?int $field = null): View
    {
        return view('admin.customer-field-form', ['field' => $field ? DB::table('customer_fields')->where('id', $field)->firstOrFail() : null, 'types' => CustomerFields::TYPES]);
    }

    public function save(Request $request, ?int $field = null): RedirectResponse
    {
        $data = $request->validate([
            'context' => [$field ? 'prohibited' : 'required', 'in:registration,profile,address'],
            'label' => [$field ? 'prohibited' : 'required', 'string', 'max:100'],
            'kind' => [$field ? 'prohibited' : 'required', Rule::in(CustomerFields::TYPES)],
            'choices' => [$field ? 'prohibited' : 'nullable', 'string', 'max:4000'],
            'required' => 'required|boolean', 'active' => 'required|boolean', 'position' => 'required|integer|min:0|max:65535',
            'revision' => 'required|integer|min:0',
        ]);
        DB::transaction(function () use ($data, $field, $request): void {
            $values = ['active' => $data['active'], 'required' => $data['required'], 'position' => $data['position'], 'updated_at' => now()];
            if ($field) {
                $current = DB::table('customer_fields')->where('id', $field)->lockForUpdate()->firstOrFail();
                abort_if($current->revision !== (int) $data['revision'], 409);
                DB::table('customer_fields')->where('id', $field)->update($values + ['revision' => $current->revision + 1]);
                $id = $field;
            } else {
                $options = collect(preg_split('/\R/u', $data['choices'] ?? ''))->map(fn (string $value): string => trim($value))->reject(fn (string $value): bool => $value === '')->values();
                if (in_array($data['kind'], ['select', 'radio'], true) !== $options->isNotEmpty() || $options->count() > 50 || $options->uniqueStrict()->count() !== $options->count() || $options->contains(fn (string $value): bool => mb_strlen($value) > 100)) {
                    throw ValidationException::withMessages(['choices' => 'Only select and radio require options. Supply 1 to 50 distinct lines of up to 100 characters.']);
                }
                DB::table('roles')->where('name', 'customer')->lockForUpdate()->firstOrFail();
                if (DB::table('customer_fields')->where('context', $data['context'])->where('label', $data['label'])->exists()) {
                    throw ValidationException::withMessages(['label' => 'This label already exists in this context.']);
                }
                $id = DB::table('customer_fields')->insertGetId($values + ['kind' => $data['kind'], 'label' => $data['label'], 'context' => $data['context'], 'choices' => $options->toJson(), 'created_at' => now()]);
            }
            DB::table('marketplace_audits')->insert(['actor_id' => $request->user()->id, 'action' => 'admin.customer_fields.save', 'method' => 'POST', 'entities' => json_encode(['field_id' => $id, 'revision' => (int) $data['revision'], 'active' => (bool) $data['active'], 'required' => (bool) $data['required']], JSON_THROW_ON_ERROR), 'response_status' => 302, 'created_at' => now()]);
        });

        return to_route('admin.fields.index')->with('status', 'Customer field saved.');
    }
}
