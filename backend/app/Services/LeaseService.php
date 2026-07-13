<?php

namespace App\Services;

use App\Models\Lease;
use App\Models\PropertyUnit;
use App\Models\RentReview;
use DomainException;
use Illuminate\Support\Facades\DB;

class LeaseService
{
    public function __construct(
        private InvoiceService $invoiceService,
        private RentCalculationService $rentCalculationService,
    ) {}

    public function create(array $data): Lease
    {
        return DB::transaction(function () use ($data) {
            $unit = PropertyUnit::query()->findOrFail($data['property_unit_id']);

            if ($unit->status !== 'available') {
                throw new DomainException('This unit is not available for leasing.');
            }

            if ($unit->activeLease()->exists()) {
                throw new DomainException('This unit already has an active lease.');
            }

            $lease = Lease::create(array_merge($data, ['status' => 'active']));

            $unit->update(['status' => 'occupied']);

            $this->invoiceService->generateRentInvoice($lease);

            return $lease->load(['tenant', 'propertyUnit.estate', 'propertyUnit.block']);
        });
    }

    public function terminate(Lease $lease): Lease
    {
        return DB::transaction(function () use ($lease) {
            $lease->update(['status' => 'terminated']);

            $lease->propertyUnit?->update(['status' => 'available']);

            return $lease->fresh();
        });
    }

    public function renew(Lease $lease): array
    {
        return DB::transaction(function () use ($lease) {
            $newRent = $this->rentCalculationService->calculateIncrement($lease);
            $oldRent = (float) $lease->agreed_rent;

            $lease->update(['agreed_rent' => $newRent]);

            $unit = $lease->propertyUnit;
            if ($unit) {
                $unit->update([
                    'base_rent' => $newRent,
                    'last_rent_review_date' => now()->toDateString(),
                ]);

                RentReview::create([
                    'property_unit_id' => $unit->id,
                    'old_rent' => $oldRent,
                    'new_rent' => $newRent,
                    'increment_percentage' => 10,
                    'reason' => 'Scheduled rent review',
                    'review_date' => now()->toDateString(),
                    'next_review_date' => now()->addYears(5)->toDateString(),
                ]);
            }

            return [
                'lease_id' => $lease->id,
                'old_rent' => $oldRent,
                'new_rent' => $newRent,
                'increment_percentage' => 10,
            ];
        });
    }
}
