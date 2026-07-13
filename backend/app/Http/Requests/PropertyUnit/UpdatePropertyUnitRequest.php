<?php

namespace App\Http\Requests\PropertyUnit;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePropertyUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'block_id' => ['sometimes', 'required', 'exists:blocks,id'],
            'unit_code' => ['sometimes', 'required', 'string', 'max:50'],
            'unit_type' => ['sometimes', 'required', 'string', 'max:100'],
            'bedrooms' => ['sometimes', 'integer', 'min:0'],
            'bathrooms' => ['sometimes', 'integer', 'min:0'],
            'size_sqm' => ['nullable', 'numeric', 'min:0'],
            'parking_slots' => ['nullable', 'integer', 'min:0'],
            'is_furnished' => ['nullable', 'boolean'],
            'base_rent' => ['sometimes', 'numeric', 'min:0'],
            'service_charge' => ['nullable', 'numeric', 'min:0'],
            'rent_cycle' => ['nullable', Rule::in(['monthly', 'yearly'])],
            'status' => ['nullable', Rule::in(['available', 'occupied', 'maintenance'])],
            'remarks' => ['nullable', 'string'],
        ];
    }
}
