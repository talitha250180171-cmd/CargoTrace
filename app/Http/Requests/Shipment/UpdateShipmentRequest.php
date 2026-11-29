<?php

namespace App\Http\Requests\Shipment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => [
                'sometimes',
                'required',
                Rule::exists('users', 'id')->where('role', 'customer'),
            ],
            'carrier_id' => [
                'sometimes',
                'required',
                Rule::exists('carriers', 'id')->where('is_active', true),
            ],
            'origin_id' => ['sometimes', 'required', 'exists:locations,id'],
            'destination_id' => [
                'sometimes',
                'required',
                'different:origin_id',
                'exists:locations,id',
            ],
            'cargo_type' => ['sometimes', 'required', 'string', 'max:100'],
            'weight_kg' => [
                'sometimes',
                'required',
                'numeric',
                'gt:0',
                'max:99999999',
            ],
            'volume_cbm' => [
                'sometimes',
                'required',
                'numeric',
                'gt:0',
                'max:99999999',
            ],
            'expected_departure' => ['sometimes', 'required', 'date'],
            'expected_arrival' => [
                'sometimes',
                'required',
                'date',
                'after:expected_departure',
            ],
        ];
    }
}
