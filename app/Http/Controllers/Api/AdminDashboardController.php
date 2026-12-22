<?php
// File purpose: aggregates KPIs and charts for the Admin dashboard.

namespace App\Http\Controllers\Api; // Namespace.

use App\Http\Controllers\Controller; // Base controller.
use App\Http\Resources\BookingResource; // Recent bookings JSON.
use App\Http\Responses\ApiResponse; // Response helper.
use App\Models\Booking; // Booking model.
use App\Models\Invoice; // Invoice model.
use App\Models\Package; // Package model.
use App\Models\User; // User model.
use Illuminate\Http\JsonResponse; // Return type.
use Illuminate\Support\Carbon; // Carbon date helpers.

class AdminDashboardController extends Controller // Dashboard analytics endpoint.
{
    public function dashboard(): JsonResponse // GET /admin/dashboard.
    {
        $now = now(); // Current moment.
        $startOfMonth = $now->copy()->startOfMonth(); // First moment of this month.
        $startOf30 = $now->copy()->subDays(29)->startOfDay(); // 30-day window start.

        $monthlyRevenue = (float) Invoice::where('payment_status', 'paid') // Only fully paid invoices...
            ->whereBetween('paid_at', [$startOfMonth, $now]) // ...paid this month...
            ->sum('total_amount'); // ...sum their totals.

        $activeShoots = Booking::whereIn('status', ['confirmed', 'shoot_completed', 'proofs_ready', 'client_selected'])->count(); // Bookings in progress.

        $pendingProofs = Booking::whereIn('status', ['shoot_completed', 'proofs_ready'])->count(); // Waiting for uploads or client picks.

        $totalClients = User::where('role', 'client')->count(); // Registered clients.

        $totalBookings = Booking::count(); // Total bookings ever.

        $paidInvoices = Invoice::where('payment_status', 'paid') // Paid invoices in last 30 days...
            ->whereBetween('paid_at', [$startOf30, $now])
            ->get(['paid_at', 'total_amount']); // Need paid_at + total.

        $byDay = []; // Accumulator by YYYY-MM-DD.
        foreach ($paidInvoices as $inv) { // Loop through paid invoices.
            if (!$inv->paid_at) continue; // Skip missing timestamps.
            $key = Carbon::parse($inv->paid_at)->toDateString(); // Day key.
            $byDay[$key] = ($byDay[$key] ?? 0) + (float) $inv->total_amount; // Add to that day.
        }

        $revenueLast30Days = []; // Build dense 30-day array.
        for ($i = 29; $i >= 0; $i--) { // Last 30 days inclusive...
            $d = $now->copy()->subDays($i)->toDateString(); // Day string.
            $revenueLast30Days[] = ['date' => $d, 'amount' => $byDay[$d] ?? 0]; // Add entry (zero if none).
        }

        $bookingsByDay = Booking::whereBetween('created_at', [$startOf30, $now]) // Bookings created in last 30 days...
            ->get(['created_at'])
            ->groupBy(fn ($b) => $b->created_at->toDateString()) // Group by day string.
            ->map->count(); // Count per day.

        $bookingsLast30Days = []; // Build dense 30-day array.
        for ($i = 29; $i >= 0; $i--) { // Same loop.
            $d = $now->copy()->subDays($i)->toDateString(); // Day string.
            $bookingsLast30Days[] = ['date' => $d, 'count' => $bookingsByDay[$d] ?? 0]; // Add entry.
        }

        $topPackages = Package::withCount('bookings') // Packages with booking count...
            ->orderByDesc('bookings_count') // ...most booked first...
            ->take(5) // ...top 5...
            ->get()
            ->map(fn ($p) => [ // ...map to compact array.
                'id' => $p->id, // Package ID.
                'title' => $p->title, // Title.
                'category' => $p->category, // Category.
                'bookings_count' => $p->bookings_count, // Count.
            ]);

        $statusBreakdown = Booking::selectRaw('status, COUNT(*) as total') // Count bookings per status.
            ->groupBy('status')
            ->pluck('total', 'status'); // ['requested' => 2, ...]

        $recentBookings = Booking::with(['client', 'package']) // Last 5 bookings with client + package.
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        return ApiResponse::success([ // Return everything.
            'kpis' => [ // Top KPI cards.
                'monthly_revenue' => $monthlyRevenue, // Sum this month.
                'active_shoots' => $activeShoots, // Bookings in progress.
                'pending_proofs' => $pendingProofs, // Waiting proofs.
                'total_clients' => $totalClients, // Clients count.
                'total_bookings' => $totalBookings, // Bookings count.
            ],
            'revenue_last_30_days' => $revenueLast30Days, // Chart data for revenue.
            'bookings_last_30_days' => $bookingsLast30Days, // Chart data for bookings.
            'top_packages' => $topPackages, // Top 5 packages.
            'status_breakdown' => $statusBreakdown, // Status counts.
            'recent_bookings' => BookingResource::collection($recentBookings), // Latest 5 bookings.
        ], 'Dashboard analytics retrieved.');
    }
}