<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PropertyUnit extends Model
{
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id',
        'estate_id',
        'block_id',
        'unit_code',
        'unit_type',
        'bedrooms',
        'bathrooms',
        'size_sqm',
        'parking_slots',
        'is_furnished',
        'base_rent',
        'service_charge',
        'rent_cycle',
        'rent_review_period',
        'last_rent_review_date',
        'electricity_meter_no',
        'water_meter_no',
        'gas_meter_no',
        'utility_billing_type',
        'status',
        'remarks',
    ];

    public function estate()
    {
        return $this->belongsTo(Estate::class);
    }

    public function block()
    {
        return $this->belongsTo(Block::class);
    }

    public function leases()
    {
        return $this->hasMany(Lease::class);
    }

    public function activeLease()
    {
        return $this->hasOne(Lease::class)->where('status', 'active');
    }
}
