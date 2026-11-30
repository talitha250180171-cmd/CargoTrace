<?php

namespace App\Http\Requests\Exception;

use App\Enums\ExceptionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShipmentExceptionStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ExceptionStatus::class)],
        ];
    }
}
