<?php
// File purpose: controls who can view an invoice.

namespace App\Policies; // Policies namespace.

use App\Models\Invoice; // Invoice model.
use App\Models\User; // User model.

class InvoicePolicy // Authorization rules for invoices.
{
    public function view(User $user, Invoice $invoice): bool // Can this user view the invoice?
    {
        return $user->isAdmin() || $invoice->booking->client_id === $user->id; // Admin or booking owner.
    }
}