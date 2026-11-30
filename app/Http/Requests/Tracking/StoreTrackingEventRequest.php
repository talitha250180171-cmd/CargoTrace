<?php

namespace App\Http\Requests\Tracking;

use App\Enums\ShipmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTrackingEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'event_type' => ['required', 'string', 'max:50'],
            'status' => [
                'nullable',
                Rule::enum(ShipmentStatus::class),
            ],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'description' => ['required', 'string'],
            'occurred_at' => ['required', 'date'],
            'is_exception' => ['sometimes', 'boolean'],
        ];
    }
}
