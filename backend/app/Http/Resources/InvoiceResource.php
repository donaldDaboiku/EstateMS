<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $totalPaid = $this->relationLoaded('payments')
            ? $this->payments->sum('amount_paid')
            : null;

        return [
            'id' => $this->id,
            'lease_id' => $this->lease_id,
            'invoice_type' => $this->invoice_type,
            'amount' => (float) $this->amount,
            'total_paid' => $totalPaid !== null ? (float) $totalPaid : (float) $this->payments()->sum('amount_paid'),
            'balance' => (float) $this->amount - (float) ($totalPaid ?? $this->payments()->sum('amount_paid')),
            'invoice_date' => $this->invoice_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'status' => $this->status,
            'lease' => new LeaseResource($this->whenLoaded('lease')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
