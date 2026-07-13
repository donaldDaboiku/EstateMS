<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id',
        'first_name',
        'last_name',
        'phone',
        'email',
        'national_id',
        'next_of_kin',
    ];

    public function lease()
    {
        return $this->hasOne(Lease::class)->latestOfMany();
    }

    public function leases()
    {
        return $this->hasMany(Lease::class);
    }
}
