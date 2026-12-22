<?php
// File purpose: registers all API v1 endpoints for the app.

use App\Http\Controllers\Api\AdminDashboardController; // Dashboard controller.
use App\Http\Controllers\Api\AuthController; // Auth controller.
use App\Http\Controllers\Api\BookingController; // Booking controller.
use App\Http\Controllers\Api\InvoiceController; // Invoice controller.
use App\Http\Controllers\Api\MediaAssetController; // Media controller.
use App\Http\Controllers\Api\PackageController; // Package controller.
use App\Http\Controllers\Api\UserController; // User controller.
use Illuminate\Support\Facades\Route; // Route facade.

Route::prefix('v1')->group(function () { // All routes under /api/v1.

    // ---------- Public ----------
    Route::post('auth/login', [AuthController::class, 'login']); // Login.
    Route::post('auth/register/send-otp', [AuthController::class, 'sendRegistrationOtp']); // Registration OTP.
    Route::post('auth/verify-otp', [AuthController::class, 'verifyRegistrationOtp']); // Verify OTP.
    Route::post('auth/forgot-password/send-otp', [AuthController::class, 'sendPasswordResetOtp']); // Reset OTP.
    Route::post('auth/forgot-password/reset', [AuthController::class, 'resetPassword']); // Reset password.

    Route::get('packages', [PackageController::class, 'index']); // List packages.
    Route::get('packages/{package}', [PackageController::class, 'show']); // Show package by slug.
    Route::get('bookings/availability', [BookingController::class, 'availability']); // Slot availability.

    Route::post('webhooks/stripe', [InvoiceController::class, 'stripeWebhook']); // Stripe webhook (no auth, signature-verified).

    // ---------- Authenticated (client or admin) ----------
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', [AuthController::class, 'me']); // Current user.
        Route::post('auth/logout', [AuthController::class, 'logout']); // Logout.

        Route::patch('users/profile', [UserController::class, 'updateProfile']); // Update own profile.

        Route::post('bookings', [BookingController::class, 'store']); // Create booking.
        Route::get('bookings/my', [BookingController::class, 'myBookings']); // My bookings.
        Route::get('bookings/my/{id}', [BookingController::class, 'showMyBooking']); // View booking.
        Route::patch('bookings/my/{id}/cancel', [BookingController::class, 'cancelMyBooking']); // Cancel booking.

        Route::get('bookings/{id}/media', [MediaAssetController::class, 'index']); // View proof gallery.
        Route::patch('media/{assetId}/select', [MediaAssetController::class, 'select']); // Toggle selection.
        Route::post('bookings/{id}/media/submit-selection', [MediaAssetController::class, 'submitSelection']); // Submit selection.
        Route::get('media/{assetId}/download', [MediaAssetController::class, 'download']); // Gated download.

        Route::get('invoices/my', [InvoiceController::class, 'indexMy']); // Client invoice list.
        Route::post('invoices/{id}/stripe-intent', [InvoiceController::class, 'stripeIntent']); // Create Stripe PaymentIntent.
        Route::post('invoices/{id}/verify-intent', [InvoiceController::class, 'verifyIntent']); // Verify Stripe payment after client confirm.
    });

    // ---------- Admin only ----------
    Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
        Route::get('packages', [PackageController::class, 'adminIndex']); // Admin list all packages (incl. inactive).
        Route::post('packages', [PackageController::class, 'store']); // Create package.
        Route::post('packages/{id}', [PackageController::class, 'update']); // Update package.
        Route::delete('packages/{id}', [PackageController::class, 'destroy']); // Delete/archive package.

        Route::get('bookings', [BookingController::class, 'adminIndex']); // List bookings.
        Route::get('bookings/{id}', [BookingController::class, 'adminShow']); // Booking detail with all relations.
        Route::patch('bookings/{id}/status', [BookingController::class, 'adminUpdateStatus']); // Update status.

        Route::post('bookings/{id}/media', [MediaAssetController::class, 'upload']); // Upload proofs.
        Route::patch('bookings/{id}/media/unlock', [MediaAssetController::class, 'unlock']); // Unlock downloads.
        Route::delete('media/{assetId}', [MediaAssetController::class, 'destroy']); // Delete asset.

        Route::get('invoices', [InvoiceController::class, 'adminIndex']); // Admin invoice list.
        Route::patch('invoices/{id}/mark-paid', [InvoiceController::class, 'markPaid']); // Mark invoice paid manually.

        Route::get('users', [UserController::class, 'adminIndex']); // Users directory.
        Route::post('users', [UserController::class, 'adminStore']); // Create user.

        Route::get('dashboard', [AdminDashboardController::class, 'dashboard']); // Dashboard KPIs.
    });
});