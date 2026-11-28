<?php

namespace App\Http\Requests\Shipment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => [
                'required',
                Rule::exists('users', 'id')->where('role', 'customer'),
            ],
            'carrier_id' => [
                'required',
                Rule::exists('carriers', 'id')->where('is_active', true),
            ],
            'origin_id' => ['required', 'exists:locations,id'],
            'destination_id' => [
                'required',
                'different:origin_id',
                'exists:locations,id',
            ],
            'cargo_type' => ['required', 'string', 'max:100'],
            'weight_kg' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'volume_cbm' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'expected_departure' => ['required', 'date'],
            'expected_arrival' => [
                'required',
                'date',
                'after:expected_departure',
            ],
        ];
    }
}
