<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    private const ROLES = ['admin', 'user'];

    public function index(Request $request): View
    {
        $search = $request->query('q');
        $role = $request->query('role');

        $users = User::withCount('bookings')
            ->when($search, fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->when($role, fn ($query) => $query->where('role', $role))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'role' => $role,
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'roles' => self::ROLES,
            'user' => new User(['role' => 'user']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['required', Rule::in(self::ROLES)],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
        ]);

        return redirect()->route('admin.users.index')->with('success', 'User created successfully.');
    }

    public function show(User $user): View
    {
        $user->load(['bookings.service', 'bookings.provider']);

        return view('admin.users.show', [
            'user' => $user,
            'recentBookings' => $user->bookings()->with(['service', 'provider'])->latest()->take(10)->get(),
            'bookingStatusCounts' => $user->bookings()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'paymentStatusCounts' => $user->bookings()
                ->selectRaw('payment_status, count(*) as total')
                ->groupBy('payment_status')
                ->pluck('total', 'payment_status'),
        ]);
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'roles' => self::ROLES,
            'user' => $user,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'role' => ['required', Rule::in(self::ROLES)],
        ]);

        if ($user->role === 'admin' && $validated['role'] !== 'admin' && $this->isLastAdmin($user)) {
            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->with('error', 'The last remaining admin account cannot be changed to a user.');
        }

        if ($user->is($request->user()) && $validated['role'] !== 'admin') {
            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->with('error', 'You cannot remove admin access from your own account.');
        }

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ]);

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    public function bookings(Request $request, User $user): View
    {
        $search = $request->query('q');
        $status = $request->query('status');
        $paymentStatus = $request->query('payment_status');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $query = $user->bookings()
            ->with(['service.images', 'provider'])
            ->when($search, fn ($query) => $query->whereHas('service', fn ($query) => $query->where('name', 'like', "%{$search}%")))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($paymentStatus, fn ($query) => $query->where('payment_status', $paymentStatus))
            ->when($dateFrom, fn ($query) => $query->whereDate('booking_date', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('booking_date', '<=', $dateTo))
            ->latest();

        $allBookings = $user->bookings()->with(['service', 'provider'])->get();

        return view('admin.users.bookings', [
            'user' => $user,
            'bookings' => $query->paginate(9)->withQueryString(),
            'search' => $search,
            'status' => $status,
            'paymentStatus' => $paymentStatus,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'totalBookings' => $allBookings->count(),
            'approvedBookings' => $allBookings->where('status', 'approved')->count(),
            'pendingBookings' => $allBookings->where('status', 'pending')->count(),
            'rejectedBookings' => $allBookings->where('status', 'rejected')->count(),
            'totalSpending' => $allBookings->sum(fn ($booking) => (float) ($booking->service?->price ?? 0)),
        ]);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->role === 'admin' && $this->isLastAdmin($user)) {
            return back()->with('error', 'The last remaining admin account cannot be deleted.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully.');
    }

    private function isLastAdmin(User $user): bool
    {
        return $user->role === 'admin' && User::where('role', 'admin')->count() <= 1;
    }
}
