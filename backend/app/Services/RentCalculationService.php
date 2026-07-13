<?php

namespace App\Services;

use App\Models\Lease;
use DomainException;

class RentCalculationService
{
    private const REVIEW_PERIOD_YEARS = 5;

    private const INCREMENT_PERCENTAGE = 10;

    public function calculateIncrement(Lease $lease): float
    {
        if (! $this->isIncrementDue($lease)) {
            throw new DomainException('Rent increment not due yet');
        }

        return $this->calculateNewRent((float) $lease->agreed_rent);
    }

    public function quoteIncrement(Lease $lease): array
    {
        $currentRent = (float) $lease->agreed_rent;
        $isDue = $this->isIncrementDue($lease);

        return [
            'is_due' => $isDue,
            'old_rent' => $currentRent,
            'new_rent' => $isDue ? $this->calculateNewRent($currentRent) : $currentRent,
            'increment_percentage' => self::INCREMENT_PERCENTAGE,
            'review_period_years' => self::REVIEW_PERIOD_YEARS,
            'lease_start_date' => $lease->lease_start_date?->toDateString(),
        ];
    }

    private function isIncrementDue(Lease $lease): bool
    {
        return $lease->lease_start_date !== null
            && $lease->lease_start_date->diffInYears(now()) >= self::REVIEW_PERIOD_YEARS;
    }

    private function calculateNewRent(float $currentRent): float
    {
        return round($currentRent + ($currentRent * self::INCREMENT_PERCENTAGE / 100), 2);
    }
}
