<?php

namespace App\Http\Requests\Store;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $addressRules = [
            'first_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'area' => ['nullable', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:150'],
            'state' => ['nullable', 'string', 'max:150'],
            'postal_code' => ['nullable', 'string', 'max:30'],
            'country' => ['nullable', 'string', 'max:100'],
        ];

        return [
            'shipping_address_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'billing_address_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'shipping_address' => [
                'nullable',
                'array',
            ],

            'billing_address' => [
                'nullable',
                'array',
            ],

            'shipping_address.first_name' => $addressRules['first_name'],
            'shipping_address.last_name' => $addressRules['last_name'],
            'shipping_address.company_name' => $addressRules['company_name'],
            'shipping_address.phone' => $addressRules['phone'],
            'shipping_address.address_line_1' => $addressRules['address_line_1'],
            'shipping_address.address_line_2' => $addressRules['address_line_2'],
            'shipping_address.area' => $addressRules['area'],
            'shipping_address.city' => $addressRules['city'],
            'shipping_address.state' => $addressRules['state'],
            'shipping_address.postal_code' => $addressRules['postal_code'],
            'shipping_address.country' => $addressRules['country'],

            'billing_address.first_name' => $addressRules['first_name'],
            'billing_address.last_name' => $addressRules['last_name'],
            'billing_address.company_name' => $addressRules['company_name'],
            'billing_address.phone' => $addressRules['phone'],
            'billing_address.address_line_1' => $addressRules['address_line_1'],
            'billing_address.address_line_2' => $addressRules['address_line_2'],
            'billing_address.area' => $addressRules['area'],
            'billing_address.city' => $addressRules['city'],
            'billing_address.state' => $addressRules['state'],
            'billing_address.postal_code' => $addressRules['postal_code'],
            'billing_address.country' => $addressRules['country'],

            'discount_method' => [
                'nullable',
                Rule::in([
                    'none',
                    'membership',
                    'automatic',
                    'coupon',
                ]),
            ],

            'coupon_code' => [
                'nullable',
                'string',
                'max:100',
            ],
        ];
    }
}
