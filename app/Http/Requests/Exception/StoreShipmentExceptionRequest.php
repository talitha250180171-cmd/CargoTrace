<?php

namespace App\Http\Requests\Exception;

use App\Enums\ExceptionType;
use App\Enums\Severity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShipmentExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The controller applies ShipmentExceptionPolicy after resolving the shipment.
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ExceptionType::class)],
            'severity' => ['required', Rule::enum(Severity::class)],
            'description' => ['required', 'string', 'min:5', 'max:5000'],
            'detected_at' => ['nullable', 'date', 'before_or_equal:now'],
        ];
    }
}
