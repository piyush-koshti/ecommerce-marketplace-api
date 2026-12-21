<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CustomerFields
{
    public const TYPES = ['text', 'textarea', 'number', 'select', 'radio', 'checkbox', 'date'];

    public static function definitions(string $context, ?int $user = null, int $address = 0): Collection
    {
        $fields = DB::table('customer_fields')->where('active', true)->where('context', $context)
            ->orderBy('position')->orderBy('id')->get(['id', 'label', 'kind', 'choices', 'required']);
        $answers = $user && $fields->isNotEmpty() ? DB::table('customer_field_answers')->where('user_id', $user)->where('address_key', $address)->whereIn('field_id', $fields->pluck('id'))->pluck('answer', 'field_id') : collect();
        foreach ($fields as $field) {
            $field->choices = json_decode($field->choices, true, flags: JSON_THROW_ON_ERROR);
            $field->answer = $answers->get($field->id);
        }

        return $fields;
    }

    public static function save(Request $request, string $context, int $user, int $address = 0): void
    {
        $fields = self::definitions($context, $user, $address);
        $input = $request->validate(['custom_fields' => 'sometimes|array'])['custom_fields'] ?? [];
        if (array_diff(array_keys($input), $fields->pluck('id')->all())) {
            throw ValidationException::withMessages(['custom_fields' => 'The form has changed. Reload and try again.']);
        }
        $rules = [];
        $labels = [];
        foreach ($fields as $field) {
            $key = 'custom_fields.'.$field->id;
            if (! array_key_exists($field->id, $input) && $field->answer !== null && (! $field->required || $field->kind !== 'checkbox' || $field->answer === '1')) {
                continue;
            }
            $labels[$key] = $field->label;
            $rules[$key] = [$field->required ? 'required' : 'nullable', ...match ($field->kind) {
                'select','radio' => ['string', Rule::in($field->choices)],
                'checkbox' => [$field->required ? 'accepted' : 'boolean'],
                'date' => ['date_format:Y-m-d'],
                'number' => ['numeric', 'between:-999999999999,999999999999', 'regex:/^-?\d{1,12}(\.\d{1,6})?$/D'],
                'textarea' => ['string', 'max:2000'],
                'text' => ['string', 'max:255'],
            }];
        }
        $request->validate($rules, [], $labels);
        foreach ($fields as $field) {
            if (! array_key_exists($field->id, $input)) {
                continue;
            }
            $value = $input[$field->id];
            if ($field->kind === 'checkbox') {
                $value = $request->boolean('custom_fields.'.$field->id) ? '1' : '0';
            }
            DB::table('customer_field_answers')->upsert([['field_id' => $field->id, 'user_id' => $user, 'address_key' => $address, 'answer' => $value, 'created_at' => now(), 'updated_at' => now()]], ['user_id', 'address_key', 'field_id'], ['answer', 'updated_at']);
        }
    }
}
