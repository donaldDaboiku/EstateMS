<?php

namespace App\Services;

use App\Models\BillingTransaction;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PaystackService
{
    public function isMockMode(): bool
    {
        return (bool) config('paystack.mock_mode');
    }

    public function resolveBillingEmail(User $user, ?Organization $organization): string
    {
        foreach ([$user->email, $organization?->email] as $email) {
            if ($this->isPaystackAcceptableEmail($email)) {
                return $email;
            }
        }

        return 'billing.'.$organization?->id.'@estatems.com';
    }

    public function isPaystackAcceptableEmail(?string $email): bool
    {
        if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $domain = strtolower(explode('@', $email)[1] ?? '');

        return ! preg_match('/\.(test|localhost|invalid|local|example)$/', $domain)
            && $domain !== 'example.com';
    }

    public function initializeTransaction(BillingTransaction $transaction, string $email): array
    {
        if ($this->isMockMode()) {
            return [
                'mock' => true,
                'reference' => $transaction->reference,
                'authorization_url' => null,
            ];
        }

        $secretKey = config('paystack.secret_key');

        if (! $secretKey) {
            throw new \RuntimeException('Paystack is not configured.');
        }

        $response = Http::withToken($secretKey)
            ->post('https://api.paystack.co/transaction/initialize', [
                'email' => $email,
                'amount' => (int) round($transaction->amount * 100),
                'currency' => $transaction->currency,
                'reference' => $transaction->reference,
                'callback_url' => config('paystack.callback_url'),
                'metadata' => array_merge($transaction->metadata ?? [], [
                    'billing_transaction_id' => $transaction->id,
                    'organization_id' => $transaction->organization_id,
                ]),
            ]);

        if (! $response->successful() || ! $response->json('status')) {
            throw new \RuntimeException($response->json('message', 'Paystack initialization failed.'));
        }

        $data = $response->json('data');

        $transaction->update(['provider_reference' => $data['reference'] ?? $transaction->reference]);

        return [
            'mock' => false,
            'reference' => $data['reference'],
            'authorization_url' => $data['authorization_url'],
            'access_code' => $data['access_code'] ?? null,
        ];
    }

    public function verifyTransaction(string $reference): bool
    {
        if ($this->isMockMode()) {
            return Str::startsWith($reference, 'est_');
        }

        $secretKey = config('paystack.secret_key');
        $response = Http::withToken($secretKey)
            ->get("https://api.paystack.co/transaction/verify/{$reference}");

        if (! $response->successful() || ! $response->json('status')) {
            return false;
        }

        $data = $response->json('data');

        return ($data['status'] ?? '') === 'success';
    }
}
