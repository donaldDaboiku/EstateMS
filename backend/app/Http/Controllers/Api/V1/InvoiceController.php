<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\StorePaymentRequest;
use App\Http\Resources\InvoiceResource;
use App\Http\Resources\PaymentResource;
use App\Models\Invoice;
use App\Models\Lease;
use App\Services\InvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class InvoiceController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $invoices = Invoice::query()
            ->with(['lease.tenant', 'lease.propertyUnit.estate', 'payments'])
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest('invoice_date')
            ->paginate($request->integer('per_page', 20));

        return InvoiceResource::collection($invoices);
    }

    public function show(Invoice $invoice): JsonResponse
    {
        return response()->json([
            'data' => new InvoiceResource($invoice->load(['lease.tenant', 'lease.propertyUnit', 'payments'])),
        ]);
    }

    public function generate(Lease $lease, InvoiceService $invoiceService): JsonResponse
    {
        if ($lease->status !== 'active') {
            return response()->json(['message' => 'Invoices can only be generated for active leases.'], 422);
        }

        $invoice = $invoiceService->generateRentInvoice($lease);

        return response()->json([
            'data' => new InvoiceResource($invoice->load(['lease.tenant', 'payments'])),
        ], 201);
    }

    public function recordPayment(
        StorePaymentRequest $request,
        Invoice $invoice,
        InvoiceService $invoiceService,
    ): JsonResponse {
        if ($invoice->status === 'paid') {
            return response()->json(['message' => 'This invoice is already fully paid.'], 422);
        }

        $payment = $invoiceService->recordPayment($invoice, $request->validated());

        return response()->json([
            'data' => new PaymentResource($payment),
            'invoice' => new InvoiceResource($invoice->fresh()->load('payments')),
        ], 201);
    }
}
