<?php

namespace App\Http\Requests\Lease;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tenant_id' => ['required', 'exists:tenants,id'],
            'property_unit_id' => ['required', 'exists:property_units,id'],
            'lease_start_date' => ['required', 'date'],
            'lease_end_date' => ['required', 'date', 'after:lease_start_date'],
            'agreed_rent' => ['required', 'numeric', 'min:0'],
            'rent_cycle' => ['required', Rule::in(['monthly', 'yearly'])],
            'security_deposit' => ['nullable', 'numeric', 'min:0'],
            'service_charge' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
