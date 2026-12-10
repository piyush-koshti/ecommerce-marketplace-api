<?php

namespace App\Services\Checkout;

use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CheckoutAddress
{
    public const STATES = [
        '01' => 'Jammu and Kashmir', '02' => 'Himachal Pradesh', '03' => 'Punjab', '04' => 'Chandigarh',
        '05' => 'Uttarakhand', '06' => 'Haryana', '07' => 'Delhi', '08' => 'Rajasthan',
        '09' => 'Uttar Pradesh', '10' => 'Bihar', '11' => 'Sikkim', '12' => 'Arunachal Pradesh',
        '13' => 'Nagaland', '14' => 'Manipur', '15' => 'Mizoram', '16' => 'Tripura',
        '17' => 'Meghalaya', '18' => 'Assam', '19' => 'West Bengal', '20' => 'Jharkhand',
        '21' => 'Odisha', '22' => 'Chhattisgarh', '23' => 'Madhya Pradesh', '24' => 'Gujarat',
        '26' => 'Dadra and Nagar Haveli and Daman and Diu', '27' => 'Maharashtra',
        '29' => 'Karnataka', '30' => 'Goa', '31' => 'Lakshadweep', '32' => 'Kerala',
        '33' => 'Tamil Nadu', '34' => 'Puducherry', '35' => 'Andaman and Nicobar Islands',
        '36' => 'Telangana', '37' => 'Andhra Pradesh', '38' => 'Ladakh',
    ];

    public const FIELDS = ['recipient_name', 'mobile', 'address_line_1', 'address_line_2', 'landmark', 'city', 'state', 'country_code', 'postal_code'];

    public function rules(string $field): array
    {
        return [
            $field => ['sometimes', 'array:'.implode(',', self::FIELDS)],
            "$field.recipient_name" => ["required_with:$field", 'string', 'max:120'],
            "$field.mobile" => ["required_with:$field", 'regex:/^\+?[0-9]{10,15}$/'],
            "$field.address_line_1" => ["required_with:$field", 'string', 'max:255'],
            "$field.address_line_2" => ['nullable', 'string', 'max:255'],
            "$field.landmark" => ['nullable', 'string', 'max:120'],
            "$field.city" => ["required_with:$field", 'string', 'max:120'],
            "$field.state" => ["required_with:$field", 'string', 'max:120'],
            "$field.country_code" => ["required_with:$field", 'in:IN'],
            "$field.postal_code" => ["required_with:$field", 'regex:/^[1-9][0-9]{5}$/'],
        ];
    }

    public function resolve(Request $request, array $data, string $field, ?array $fallback = null): array
    {
        $id = $data[$field === 'shipping' ? 'address_id' : 'billing_address_id'] ?? null;
        $inline = $data[$field] ?? null;
        if ($id !== null) {
            abort_unless($request->user(), 404);
            $address = Address::where('user_id', $request->user()->id)->findOrFail($id)->only(self::FIELDS);
        } else {
            $address = $inline ?? $fallback;
        }

        $state = $address['state'] ?? '';
        $code = array_search(strtolower($state), array_map('strtolower', self::STATES), true);
        if (isset(self::STATES[$state])) {
            $code = $state;
        }
        if ($code === false || ($address['country_code'] ?? null) !== 'IN' || ! preg_match('/^[1-9][0-9]{5}$/', $address['postal_code'] ?? '')) {
            throw ValidationException::withMessages([$field => 'Provide an Indian address with a valid state and six-digit PIN code.']);
        }

        return [...$address, 'state' => self::STATES[$code], 'state_code' => (string) $code];
    }
}
