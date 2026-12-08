<?php

namespace App\Http\Requests\Shipment;

use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->hasAny(['origin_id', 'destination_id'])) {
                return;
            }

            $hasOrigin = $this->has('origin_id');
            $hasDestination = $this->has('destination_id');

            // When both fields are present, Laravel's 'different:origin_id' rule handles them.
            if (! ($hasOrigin xor $hasDestination)) {
                return;
            }

            $shipmentId = $this->route('id');
            $shipment = $shipmentId instanceof Shipment
                ? $shipmentId
                : ($shipmentId !== null ? Shipment::find($shipmentId) : null);

            if (! $shipment) {
                return;
            }

            $originId = $hasOrigin ? (int) $this->input('origin_id') : (int) $shipment->origin_id;
            $destinationId = $hasDestination ? (int) $this->input('destination_id') : (int) $shipment->destination_id;

            if ($originId === $destinationId) {
                $field = $hasDestination ? 'destination_id' : 'origin_id';
                $validator->errors()->add($field, 'The destination and origin locations must be different.');
            }
        });
    }
}
