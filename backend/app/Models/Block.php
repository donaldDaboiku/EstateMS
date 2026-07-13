<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Block extends Model
{
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id',
        'name',
        'estate_id',
        'description',
    ];

    public function estate()
    {
        return $this->belongsTo(Estate::class);
    }

    public function units()
    {
        return $this->hasMany(PropertyUnit::class);
    }
}
