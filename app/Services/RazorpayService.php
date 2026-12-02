<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class RazorpayService
{
    /**
     * Determine whether Razorpay API credentials are configured.
     */
    public function isConfigured(): bool
    {
        return filled($this->keyId()) && filled($this->keySecret());
    }

    /**
     * Get the configured Razorpay Key ID.
     */
    public function keyId(): string
    {
        return (string) config('services.razorpay.key_id', '');
    }

    /**
     * Get the configured Razorpay currency code.
     */
    public function currency(): string
    {
        return strtoupper((string) config('services.razorpay.currency', 'INR'));
    }

    /**
     * Create a Razorpay Order using the Razorpay REST Orders API.
     *
     * @param  array<string, scalar>  $notes
     * @return array<string, mixed>
     */
    public function createOrder(float $amount, string $receipt, array $notes = []): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Razorpay credentials are not configured.');
        }

        $subunits = max(100, (int) round($amount * 100));

        $response = Http::withBasicAuth($this->keyId(), $this->keySecret())
            ->acceptJson()
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => $subunits,
                'currency' => $this->currency(),
                'receipt' => $receipt,
                'notes' => $notes,
            ]);

        if ($response->failed()) {
            $errorDescription = $response->json('error.description') ?? $response->body();

            throw new RuntimeException("Razorpay order creation failed: {$errorDescription}");
        }

        return $response->json();
    }

    /**
     * Verify the HMAC-SHA256 signature returned by Razorpay Checkout.
     */
    public function verifySignature(string $razorpayOrderId, string $razorpayPaymentId, string $razorpaySignature): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $expected = hash_hmac('sha256', "{$razorpayOrderId}|{$razorpayPaymentId}", $this->keySecret());

        return hash_equals($expected, $razorpaySignature);
    }

    /**
     * Get the configured Razorpay Key Secret.
     */
    private function keySecret(): string
    {
        return (string) config('services.razorpay.key_secret', '');
    }
}
