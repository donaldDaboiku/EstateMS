<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Estate;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\PropertyUnit;
use App\Models\Tenant;
use App\Services\InvoiceService;
use App\Services\OrganizationContext;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(OrganizationContext $context, InvoiceService $invoiceService): JsonResponse
    {
        $invoiceService->markOverdueInvoices();

        $organization = $context->get();
        $totalUnits = PropertyUnit::query()->count();
        $occupiedUnits = PropertyUnit::query()->where('status', 'occupied')->count();

        return response()->json([
            'organization' => $organization ? [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
                'is_on_trial' => $organization->isOnTrial(),
            ] : null,
            'stats' => [
                'estates' => Estate::query()->count(),
                'units' => $totalUnits,
                'occupied_units' => $occupiedUnits,
                'available_units' => PropertyUnit::query()->where('status', 'available')->count(),
                'occupancy_rate' => $totalUnits > 0 ? round(($occupiedUnits / $totalUnits) * 100, 1) : 0,
                'tenants' => Tenant::query()->count(),
                'active_leases' => Lease::query()->where('status', 'active')->count(),
                'unpaid_invoices' => Invoice::query()->whereIn('status', ['unpaid', 'overdue'])->count(),
                'overdue_invoices' => Invoice::query()->where('status', 'overdue')->count(),
                'total_collected' => (float) Payment::query()->sum('amount_paid'),
            ],
            'subscription' => $organization?->subscription?->load('plan'),
        ]);
    }
}
