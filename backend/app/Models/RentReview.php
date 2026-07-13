<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RentReview extends Model
{
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id',
        'property_unit_id',
        'old_rent',
        'new_rent',
        'increment_percentage',
        'reason',
        'review_date',
        'next_review_date',
    ];

    protected function casts(): array
    {
        return [
            'old_rent' => 'decimal:2',
            'new_rent' => 'decimal:2',
            'increment_percentage' => 'decimal:2',
            'review_date' => 'date',
            'next_review_date' => 'date',
        ];
    }

    public function propertyUnit()
    {
        return $this->belongsTo(PropertyUnit::class);
    }
}
