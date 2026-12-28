<?php
// File purpose: client invoices, Stripe PaymentIntents, verify-intent, admin list, mark-paid, webhook.

namespace App\Http\Controllers\Api; // Namespace.

use App\Enums\ErrorCode; // Canonical machine codes.
use App\Http\Controllers\Controller; // Base controller.
use App\Http\Resources\InvoiceResource; // Invoice JSON.
use App\Http\Responses\ApiResponse; // Response helper.
use App\Models\Invoice; // Invoice model.
use App\Services\PaymentService; // Payment logic.
use Illuminate\Http\JsonResponse; // Return type.
use Illuminate\Http\Request; // Request type.
use Illuminate\Validation\ValidationException; // Validation error.

class InvoiceController extends Controller // Invoice endpoints.
{
    public function __construct(private readonly PaymentService $payments) {} // Inject PaymentService.

    public function indexMy(Request $request): JsonResponse // GET /invoices/my.
    {
        $invoices = Invoice::with(['booking']) // Load booking summary.
            ->whereHas('booking', fn ($q) => $q->where('client_id', $request->user()->id)) // Only this client's invoices.
            ->orderByDesc('created_at') // Newest first.
            ->get(); // Fetch all.

        return ApiResponse::success(InvoiceResource::collection($invoices), 'Invoices retrieved.'); // Return list.
    }

    public function stripeIntent(Request $request, int $id): JsonResponse // POST /invoices/{id}/stripe-intent.
    {
        $invoice = Invoice::with('booking')->findOrFail($id); // Load invoice.

        $this->authorize('view', $invoice); // Owner or admin only.

        if ($invoice->payment_status === 'paid') { // Already paid?
            return ApiResponse::error('Invoice is already paid.', 409, null, ErrorCode::InvoiceAlreadyPaid->value); // Don't create another intent.
        }

        $data = $request->validate([ // Validate intent type.
            'type' => ['nullable', 'in:deposit,full'], // Optional: deposit (default) or full.
        ]);

        try { // Attempt creation.
            $intent = $this->payments->createStripeIntent($invoice, $data['type'] ?? 'deposit'); // Create intent.
        } catch (ValidationException $e) { // Stripe not configured?
            return ApiResponse::error($e->getMessage(), 422, null, ErrorCode::PaymentConfigError->value); // Return clean 422.
        }

        return ApiResponse::success($intent, 'Stripe PaymentIntent created.'); // Return client_secret + intent details.
    }

    public function verifyIntent(Request $request, int $id): JsonResponse // POST /invoices/{id}/verify-intent.
    {
        $invoice = Invoice::with('booking')->findOrFail($id); // Load invoice.

        $this->authorize('view', $invoice); // Owner or admin only.

        $data = $request->validate([ // Validate payload.
            'intent_id' => ['required', 'string'], // Stripe PaymentIntent ID from client.
        ]);

        try { // Attempt verification + completion.
            $updated = $this->payments->verifyAndCompleteIntent($invoice, $data['intent_id']); // Verify + mark paid + unlock + email.
        } catch (ValidationException $e) { // Not succeeded / mismatch?
            return ApiResponse::error($e->getMessage(), 422, null, ErrorCode::PaymentVerifyFailed->value); // Return 422.
        }

        return ApiResponse::success(new InvoiceResource($updated), 'Payment verified.'); // Return updated invoice.
    }

    public function adminIndex(Request $request): JsonResponse // GET /admin/invoices — paginated list.
    {
        $query = Invoice::with(['booking.client']); // Load booking + client.

        if ($request->filled('status')) { // ?status=unpaid|deposit_paid|paid|refunded
            $query->where('payment_status', $request->query('status'));
        }

        if ($request->filled('search')) { // ?search=...
            $term = '%'.$request->query('search').'%';
            $query->where(function ($q) use ($term) {
                $q->where('invoice_number', 'like', $term)
                    ->orWhereHas('booking', fn ($bq) => $bq->where('reference_code', 'like', $term))
                    ->orWhereHas('booking.client', fn ($cq) =>
                        $cq->where('name', 'like', $term)->orWhere('email', 'like', $term));
            });
        }

        $invoices = $query->orderByDesc('created_at')->paginate(15); // Newest first.

        return ApiResponse::success([ // Return paginated payload.
            'items' => InvoiceResource::collection($invoices->items()), // Current page.
            'meta' => [ // Pagination info.
                'current_page' => $invoices->currentPage(),
                'last_page' => $invoices->lastPage(),
                'per_page' => $invoices->perPage(),
                'total' => $invoices->total(),
            ],
        ], 'All invoices retrieved.');
    }

    public function markPaid(Request $request, int $id): JsonResponse // PATCH /admin/invoices/{id}/mark-paid.
    {
        $invoice = Invoice::with('booking')->findOrFail($id); // Load invoice.

        $data = $request->validate([ // Validate payload.
            'payment_method' => ['required', 'in:cash,bank_transfer,stripe'], // Must be one of these.
            'status' => ['nullable', 'in:paid,deposit_paid'], // Optional: paid (default) or deposit only.
        ]);

        $status = $data['status'] ?? 'paid'; // Default: full payment.

        $updated = $status === 'deposit_paid' // Deposit-only?
            ? $this->payments->markDepositPaid($invoice, $data['payment_method']) // Mark deposit paid.
            : $this->payments->markPaid($invoice, $data['payment_method']); // Mark fully paid.

        return ApiResponse::success(new InvoiceResource($updated), 'Invoice marked as '.$updated->payment_status.'.'); // Return updated.
    }

    public function stripeWebhook(Request $request): JsonResponse // POST /webhooks/stripe.
    {
        try { // Attempt verification + processing.
            $invoice = $this->payments->handleStripeWebhook( // Verify + handle event.
                $request->getContent(), // Raw request body (needed for signature).
                (string) $request->header('Stripe-Signature', '') // Stripe signature header.
            );
        } catch (ValidationException $e) { // Missing config?
            return ApiResponse::error($e->getMessage(), 422, null, ErrorCode::PaymentConfigError->value);
        } catch (\Throwable $e) { // Bad signature or other error.
            return ApiResponse::error('Webhook error: '.$e->getMessage(), 400, null, ErrorCode::WebhookError->value);
        }

        return ApiResponse::success($invoice ? new InvoiceResource($invoice) : null, 'Webhook processed.'); // Ack.
    }
}