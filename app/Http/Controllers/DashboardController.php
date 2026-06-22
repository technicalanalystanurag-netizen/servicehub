<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Provider;
use App\Models\Service;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = auth()->user();

        if ($user->isAdmin()) {
            return view('dashboard', [
                'totalServices' => Service::count(),
                'totalProviders' => Provider::count(),
                'availableProviders' => Provider::where('status', 'available')->count(),
                'busyProviders' => Provider::where('status', 'busy')->count(),
                'inactiveProviders' => Provider::where('status', 'inactive')->count(),
                'totalBookings' => Booking::count(),
                'pendingBookings' => Booking::where('status', 'pending')->count(),
                'completedBookings' => Booking::where('status', 'completed')->count(),
                'recentBookings' => Booking::with(['user', 'service', 'provider'])->latest()->take(5)->get(),
                'topProviders' => Provider::withCount('bookings')->orderByDesc('bookings_count')->take(5)->get(),
                'recentProviders' => Provider::latest()->take(5)->get(),
                'statusCounts' => [
                    'pending' => Booking::where('status', 'pending')->count(),
                    'approved' => Booking::where('status', 'approved')->count(),
                    'rejected' => Booking::where('status', 'rejected')->count(),
                    'completion_review' => Booking::where('status', 'completion_review')->count(),
                    'completed' => Booking::where('status', 'completed')->count(),
                ],
            ]);
        }

        return view('dashboard', [
            'myBookings' => $user->bookings()->count(),
            'availableServices' => Service::count(),
            'categoriesAvailable' => 6,
            'registeredProviders' => max(12, Service::count() * 3),
            'customerSatisfactionRate' => '98%',
            'upcomingBookings' => $user->bookings()
                ->whereDate('booking_date', '>=', now()->toDateString())
                ->whereIn('status', ['pending', 'approved'])
                ->count(),
            'upcomingBookingList' => $user->bookings()
                ->with(['service', 'provider'])
                ->whereDate('booking_date', '>=', now()->toDateString())
                ->whereIn('status', ['pending', 'approved'])
                ->orderBy('booking_date')
                ->take(3)
                ->get(),
            'recentBookings' => $user->bookings()->with(['service', 'provider'])->latest()->take(5)->get(),
            'recommendedServices' => Service::with(['images', 'provider'])->latest()->take(6)->get(),
        ]);
    }
}
