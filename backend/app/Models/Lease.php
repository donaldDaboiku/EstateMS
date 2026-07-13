<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lease extends Model
{
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id',
        'tenant_id',
        'property_unit_id',
        'lease_start_date',
        'lease_end_date',
        'agreed_rent',
        'rent_cycle',
        'security_deposit',
        'service_charge',
        'status',
    ];

    protected $casts = [
        'lease_start_date' => 'date',
        'lease_end_date' => 'date',
        'agreed_rent' => 'decimal:2',
        'security_deposit' => 'decimal:2',
        'service_charge' => 'decimal:2',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function propertyUnit()
    {
        return $this->belongsTo(PropertyUnit::class, 'property_unit_id');
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }
}
