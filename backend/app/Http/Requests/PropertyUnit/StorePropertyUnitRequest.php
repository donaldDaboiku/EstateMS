<?php

namespace App\Http\Requests\PropertyUnit;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePropertyUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'block_id' => ['required', 'exists:blocks,id'],
            'unit_code' => ['required', 'string', 'max:50'],
            'unit_type' => ['required', 'string', 'max:100'],
            'bedrooms' => ['required', 'integer', 'min:0'],
            'bathrooms' => ['required', 'integer', 'min:0'],
            'size_sqm' => ['nullable', 'numeric', 'min:0'],
            'parking_slots' => ['nullable', 'integer', 'min:0'],
            'is_furnished' => ['nullable', 'boolean'],
            'base_rent' => ['required', 'numeric', 'min:0'],
            'service_charge' => ['nullable', 'numeric', 'min:0'],
            'rent_cycle' => ['nullable', Rule::in(['monthly', 'yearly'])],
            'status' => ['nullable', Rule::in(['available', 'occupied', 'maintenance'])],
            'remarks' => ['nullable', 'string'],
        ];
    }
}
