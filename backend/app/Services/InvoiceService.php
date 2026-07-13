<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function generateRentInvoice(Lease $lease): Invoice
    {
        $dueDate = $lease->rent_cycle === 'monthly'
            ? now()->addMonth()
            : now()->addYear();

        return Invoice::create([
            'lease_id' => $lease->id,
            'invoice_type' => 'rent',
            'amount' => $lease->agreed_rent + $lease->service_charge,
            'invoice_date' => now()->toDateString(),
            'due_date' => $dueDate->toDateString(),
            'status' => 'unpaid',
        ]);
    }

    public function recordPayment(Invoice $invoice, array $data): Payment
    {
        return DB::transaction(function () use ($invoice, $data) {
            $payment = Payment::create([
                'invoice_id' => $invoice->id,
                'amount_paid' => $data['amount_paid'],
                'payment_date' => $data['payment_date'],
                'payment_method' => $data['payment_method'] ?? 'cash',
                'payment_reference' => $data['payment_reference'] ?? null,
            ]);

            $this->syncInvoiceStatus($invoice->fresh());

            return $payment;
        });
    }

    public function syncInvoiceStatus(Invoice $invoice): void
    {
        $totalPaid = $invoice->payments()->sum('amount_paid');

        if ($totalPaid >= $invoice->amount) {
            $invoice->update(['status' => 'paid']);

            return;
        }

        $status = $invoice->due_date->isPast() ? 'overdue' : 'unpaid';
        $invoice->update(['status' => $status]);
    }

    public function markOverdueInvoices(): int
    {
        return Invoice::query()
            ->where('status', 'unpaid')
            ->whereDate('due_date', '<', now())
            ->update(['status' => 'overdue']);
    }
}
