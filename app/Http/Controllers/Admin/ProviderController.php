<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Provider;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProviderController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->query('q');
        $status = $request->query('status');

        $providers = Provider::query()
            ->withCount(['services', 'bookings'])
            ->when($search, fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('specialization', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.providers.index', [
            'providers' => $providers,
            'search' => $search,
            'status' => $status,
            'statuses' => Provider::STATUSES,
        ]);
    }

    public function create(): View
    {
        return view('admin.providers.create', [
            'provider' => new Provider(['status' => 'available']),
            'statuses' => Provider::STATUSES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $validated['password'] = Hash::make($validated['password']);

        if ($request->hasFile('profile_image')) {
            $validated['profile_image'] = $request->file('profile_image')->store('providers', 'public');
        }

        Provider::create($validated);

        return redirect()->route('admin.providers.index')->with('success', 'Provider created successfully.');
    }

    public function show(Provider $provider): View
    {
        $provider->load(['services.images'])
            ->loadCount([
                'services',
                'bookings',
                'bookings as completed_bookings_count' => fn ($query) => $query->where('status', 'completed'),
                'bookings as pending_bookings_count' => fn ($query) => $query->where('status', 'pending'),
            ]);

        return view('admin.providers.show', compact('provider'));
    }

    public function edit(Provider $provider): View
    {
        return view('admin.providers.edit', [
            'provider' => $provider,
            'statuses' => Provider::STATUSES,
        ]);
    }

    public function update(Request $request, Provider $provider): RedirectResponse
    {
        $validated = $this->validated($request, $provider);

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        if ($request->hasFile('profile_image')) {
            if ($provider->profile_image) {
                Storage::disk('public')->delete($provider->profile_image);
            }

            $validated['profile_image'] = $request->file('profile_image')->store('providers', 'public');
        }

        $provider->update($validated);

        return redirect()->route('admin.providers.index')->with('success', 'Provider updated successfully.');
    }

    public function destroy(Provider $provider): RedirectResponse
    {
        if ($provider->services()->exists()) {
            return back()->with('error', 'This provider has assigned services and cannot be deleted.');
        }

        if ($provider->bookings()->exists()) {
            return back()->with('error', 'This provider has bookings and cannot be deleted.');
        }

        if ($provider->profile_image) {
            Storage::disk('public')->delete($provider->profile_image);
        }

        $provider->delete();

        return redirect()->route('admin.providers.index')->with('success', 'Provider deleted successfully.');
    }

    public function performance(): View
    {
        $providers = Provider::query()
            ->withCount([
                'services',
                'bookings',
                'bookings as completed_bookings_count' => fn ($query) => $query->where('status', 'completed'),
                'bookings as pending_bookings_count' => fn ($query) => $query->where('status', 'pending'),
            ])
            ->orderByDesc('bookings_count')
            ->paginate(20);

        return view('admin.providers.performance', compact('providers'));
    }

    private function validated(Request $request, ?Provider $provider = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('providers', 'email')->ignore($provider?->id)],
            'phone' => ['required', 'string', 'max:40'],
            'specialization' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:3000'],
            'status' => ['required', Rule::in(Provider::STATUSES)],
            'password' => [$provider ? 'nullable' : 'required', 'confirmed', Password::defaults()],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }
}
