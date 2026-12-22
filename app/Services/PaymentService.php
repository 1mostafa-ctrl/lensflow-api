<?php
// File purpose: creates Stripe PaymentIntents, verifies payments, marks invoices paid, unlocks media.

namespace App\Services; // Services namespace.

use App\Mail\InvoicePaidMail; // Payment confirmation email.
use App\Models\Invoice; // Invoice model.
use App\Models\MediaAsset; // MediaAsset model.
use Illuminate\Support\Facades\Log; // Logger for non-fatal mail errors.
use Illuminate\Support\Facades\Mail; // Mail facade.
use Illuminate\Validation\ValidationException; // 422 error helper.
use Stripe\StripeClient; // Stripe client.
use Stripe\Webhook; // Stripe webhook verifier.

class PaymentService // Payment and unlock logic.
{
    public function amountFor(Invoice $invoice, string $type): float // How much to charge for deposit or full balance.
    {
        if ($type === 'full') { // Full payment...
            $alreadyPaid = $invoice->payment_status === 'deposit_paid' ? (float) $invoice->deposit_amount : 0; // Deposit already paid?
            return max(0, (float) $invoice->total_amount - $alreadyPaid); // Charge remaining balance.
        }
        return (float) $invoice->deposit_amount; // Default: deposit amount.
    }

    public function createStripeIntent(Invoice $invoice, string $type = 'deposit'): array // Creates a Stripe PaymentIntent.
    {
        $secret = config('services.stripe.secret'); // Read secret key from config.

        if (!$secret) { // Stripe not configured?
            throw ValidationException::withMessages([ // Clear 422 error.
                'stripe' => ['Stripe is not configured. Set STRIPE_SECRET in .env.'],
            ]);
        }

        $amount = $this->amountFor($invoice, $type); // Compute amount.

        $client = new StripeClient($secret); // Create Stripe client.

        $intent = $client->paymentIntents->create([ // Create PaymentIntent via Stripe API.
            'amount' => (int) round($amount * 100), // Stripe expects cents.
            'currency' => 'usd', // Currency.
            'automatic_payment_methods' => ['enabled' => true], // Let Stripe pick card/wallet methods.
            'metadata' => [ // Metadata we get back in the webhook / verify call.
                'invoice_id' => (string) $invoice->id, // Invoice reference.
                'booking_id' => (string) $invoice->booking_id, // Booking reference.
                'type' => $type, // 'deposit' or 'full'.
            ],
        ]);

        $invoice->update([ // Save the intent ID on the invoice.
            'stripe_payment_intent_id' => $intent->id, // Stripe intent ID.
            'payment_method' => 'stripe', // Mark method as Stripe.
        ]);

        return [ // Return data the frontend needs.
            'client_secret' => $intent->client_secret, // Secret for Stripe Payment Element.
            'intent_id' => $intent->id, // PaymentIntent ID.
            'amount' => $amount, // Amount in dollars.
            'publishable_key' => config('services.stripe.key'), // Publishable key for frontend.
        ];
    }

    // Verify a Stripe PaymentIntent server-side after the client confirms it.
    // Belt-and-suspenders alongside the webhook: works locally without `stripe listen`.
    public function verifyAndCompleteIntent(Invoice $invoice, string $intentId): Invoice
    {
        $secret = config('services.stripe.secret'); // Read secret key.

        if (!$secret) { // Not configured?
            throw ValidationException::withMessages(['stripe' => ['Stripe is not configured.']]);
        }

        $client = new StripeClient($secret); // Stripe client.
        $intent = $client->paymentIntents->retrieve($intentId); // Fetch fresh state from Stripe (never trust client).

        if ($intent->status !== 'succeeded') { // Payment not actually complete?
            throw ValidationException::withMessages(['stripe' => ['Payment has not succeeded yet.']]);
        }

        if (($intent->metadata->invoice_id ?? null) !== (string) $invoice->id) { // Intent belongs to a different invoice?
            throw ValidationException::withMessages(['stripe' => ['Payment does not match this invoice.']]);
        }

        $type = $intent->metadata->type ?? 'full'; // Which type was this intent.

        return $type === 'deposit' // If deposit...
            ? $this->markDepositPaid($invoice, 'stripe') // ...mark deposit paid...
            : $this->markPaid($invoice, 'stripe'); // ...otherwise mark fully paid.
    }

    // Idempotent: if already paid, do nothing — prevents double email / unlock.
    public function markPaid(Invoice $invoice, string $method = 'stripe'): Invoice
    {
        if ($invoice->payment_status === 'paid') { // Already paid?
            return $invoice; // No-op.
        }

        $invoice->update([ // Save payment state.
            'payment_status' => 'paid', // Fully paid.
            'payment_method' => $method, // Payment method used.
            'paid_at' => now(), // Timestamp now.
        ]);

        $this->unlockSelectedAssets($invoice); // Flip unlock flag on client-selected assets.
        $this->notify($invoice); // Email the client.

        return $invoice->fresh(); // Return refreshed model.
    }

    // Idempotent: if already paid or deposit_paid, no-op.
    public function markDepositPaid(Invoice $invoice, string $method = 'stripe'): Invoice
    {
        if (in_array($invoice->payment_status, ['paid', 'deposit_paid'], true)) { // Already paid-ish?
            return $invoice; // No-op.
        }

        $isFullyPaid = (float) $invoice->deposit_amount >= (float) $invoice->total_amount; // Some packages may have 100% deposit.

        $invoice->update([ // Save deposit state.
            'payment_status' => $isFullyPaid ? 'paid' : 'deposit_paid', // Paid if deposit == total, otherwise deposit_paid.
            'payment_method' => $method, // Payment method.
            'paid_at' => $isFullyPaid ? now() : $invoice->paid_at, // Set paid_at only if fully paid.
        ]);

        if ($isFullyPaid) { // If deposit covered everything...
            $this->unlockSelectedAssets($invoice); // ...unlock downloads.
            $this->notify($invoice); // ...and email.
        }

        return $invoice->fresh(); // Return refreshed invoice.
    }

    public function unlockSelectedAssets(Invoice $invoice): int // Unlock selected assets for this booking.
    {
        return MediaAsset::where('booking_id', $invoice->booking_id) // Assets for this booking...
            ->where('is_selected_by_client', true) // ...that the client picked...
            ->where('is_unlocked_for_download', false) // ...still locked...
            ->update(['is_unlocked_for_download' => true]); // ...flip to unlocked and return count.
    }

    public function notify(Invoice $invoice): void // Email client that payment was received (non-fatal on failure).
    {
        $invoice->loadMissing('booking.client'); // Ensure client is loaded.

        $email = $invoice->booking?->client?->email; // Target address (nullable).

        if (!$email) { // No email → skip.
            return;
        }

        try { // Protect payment flow from mail outages.
            Mail::to($email)->send(new InvoicePaidMail($invoice)); // Send the confirmation email.
        } catch (\Throwable $e) { // Mail server down / misconfigured?
            Log::error('InvoicePaidMail failed: '.$e->getMessage(), [ // Log only — don't break the request.
                'invoice_id' => $invoice->id,
                'email' => $email,
            ]);
        }
    }

    public function handleStripeWebhook(string $payload, string $signature): ?Invoice // Verify + process Stripe webhook.
    {
        $secret = config('services.stripe.webhook_secret'); // Read webhook signing secret.

        if (!$secret) { // Not configured?
            throw ValidationException::withMessages(['stripe' => ['STRIPE_WEBHOOK_SECRET not set.']]);
        }

        $event = Webhook::constructEvent($payload, $signature, $secret); // Throws if signature invalid.

        if ($event->type !== 'payment_intent.succeeded') { // Only care about successful payments.
            return null; // Ignore other event types.
        }

        $intent = $event->data->object; // Extract PaymentIntent object.

        $invoice = Invoice::where('stripe_payment_intent_id', $intent->id)->first(); // Find invoice by intent ID.

        if (!$invoice) { // Unknown intent?
            return null; // Nothing to do.
        }

        $type = $intent->metadata->type ?? 'full'; // Which type was this intent.

        return $type === 'deposit' // If deposit...
            ? $this->markDepositPaid($invoice, 'stripe') // ...mark deposit paid...
            : $this->markPaid($invoice, 'stripe'); // ...otherwise mark fully paid.
    }
}