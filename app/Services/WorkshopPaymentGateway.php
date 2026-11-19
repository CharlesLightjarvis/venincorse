<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\WorkshopEnrollment;
use Stripe\Checkout\Session;
use Stripe\StripeClient;

/**
 * Stripe Checkout for workshops, paid in full. Readiness, mode and session retrieval are shared with the
 * trial lessons and the courses (same Stripe account and webhook); the session expires with the seat hold.
 */
class WorkshopPaymentGateway
{
    public function __construct(private readonly TrialPaymentGateway $trialGateway) {}

    public function ready(): bool
    {
        return $this->trialGateway->ready();
    }

    public function create(WorkshopEnrollment $enrollment): Session
    {
        $metadata = ['workshop_enrollment_id' => $enrollment->id];

        return $this->client()->checkout->sessions->create([
            'mode' => 'payment',
            'client_reference_id' => $enrollment->id,
            'customer_email' => $enrollment->user->email,
            'success_url' => $this->returnUrl(),
            'cancel_url' => $this->returnUrl(),
            'expires_at' => $enrollment->expires_at->timestamp,
            'metadata' => $metadata,
            'payment_intent_data' => ['metadata' => $metadata],
            'line_items' => [[
                'price_data' => [
                    'currency' => strtolower($enrollment->currency),
                    'unit_amount' => $enrollment->amount_cents,
                    'product_data' => ['name' => __('workshops.product_name', [
                        'title' => $enrollment->cohort->title(),
                        'format' => $enrollment->cohort->format->label(),
                    ], 'fr')],
                ],
                'quantity' => 1,
            ]],
        ], ['idempotency_key' => 'workshop-checkout-'.$enrollment->id]);
    }

    /** @return array<string, mixed> */
    public function session(string $sessionId): array
    {
        return $this->trialGateway->session($sessionId);
    }

    public function refund(WorkshopEnrollment $enrollment, string $paymentIntentId, ?int $amountCents = null): void
    {
        $this->client()->refunds->create(
            array_filter([
                'payment_intent' => $paymentIntentId,
                'amount' => $amountCents,
                'metadata' => ['workshop_enrollment_id' => $enrollment->id],
            ], fn (mixed $value): bool => $value !== null),
            ['idempotency_key' => 'workshop-refund-'.$paymentIntentId.'-'.($amountCents ?? 'full').'-'.$enrollment->refunded_cents],
        );
    }

    private function returnUrl(): string
    {
        return rtrim(config('trials.public_url') ?: config('app.url'), '/')
            .route('workshop-enrollments.index', ['refresh' => 1], false);
    }

    private function client(): StripeClient
    {
        return new StripeClient([
            'api_key' => (string) config('payments.providers.stripe.secret_key'),
            'stripe_version' => '2026-10-28.endive',
        ]);
    }
}
