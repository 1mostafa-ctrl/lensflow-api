<?php
// File purpose: canonical machine-readable error codes used across the API.

namespace App\Enums; // Namespace for enums.

enum ErrorCode: string // String-backed enum so values serialize directly into JSON.
{
    // ── Generic HTTP mapping ──────────────────────────────
    case BadRequest      = 'BAD_REQUEST';
    case Unauthenticated = 'UNAUTHENTICATED';
    case Forbidden       = 'FORBIDDEN';
    case NotFound        = 'NOT_FOUND';
    case Conflict        = 'CONFLICT';
    case Unprocessable   = 'UNPROCESSABLE';
    case ValidationFailed = 'VALIDATION_FAILED';
    case RateLimited     = 'RATE_LIMITED';
    case ServerError     = 'SERVER_ERROR';

    // ── Auth domain ───────────────────────────────────────
    case InvalidCredentials = 'INVALID_CREDENTIALS';
    case EmailNotVerified   = 'EMAIL_NOT_VERIFIED';
    case OtpInvalid         = 'OTP_INVALID';

    // ── Payment domain ────────────────────────────────────
    case InvoiceAlreadyPaid  = 'INVOICE_ALREADY_PAID';
    case PaymentConfigError  = 'PAYMENT_CONFIG_ERROR';
    case PaymentVerifyFailed = 'PAYMENT_VERIFY_FAILED';
    case WebhookError        = 'WEBHOOK_ERROR';

    // ── Media domain ──────────────────────────────────────
    case MediaSelectionLimit   = 'MEDIA_SELECTION_LIMIT';
    case MediaSelectionInvalid = 'MEDIA_SELECTION_INVALID';
    case MediaNotReady         = 'MEDIA_NOT_READY';
    case MediaNotFoundOnDisk   = 'MEDIA_NOT_FOUND_ON_DISK';

    // ── Package domain ────────────────────────────────────
    case PackageInactive          = 'PACKAGE_INACTIVE';
    case PackageHasActiveBookings = 'PACKAGE_HAS_ACTIVE_BOOKINGS';
}