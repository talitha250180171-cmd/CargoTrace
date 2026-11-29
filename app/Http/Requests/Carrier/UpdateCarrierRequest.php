<?php

namespace App\Http\Requests\Carrier;

use App\Models\Carrier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCarrierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $carrier = $this->route('carrier');
        $carrierId = $carrier instanceof Carrier
            ? $carrier->id
            : $carrier;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('carriers', 'code')->ignore($carrierId),
            ],
            'contact_email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
            ],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
