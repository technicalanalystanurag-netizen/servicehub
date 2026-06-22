<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ServiceImage;
use App\Models\Provider;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ServiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $search = $request->query('q');

        return view('services.index', [
            'services' => Service::query()
                ->with('images')
                ->with('provider')
                ->when($search, fn ($query) => $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                }))
                ->latest()
                ->paginate(10)
                ->withQueryString(),
            'search' => $search,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('services.create', [
            'providers' => Provider::orderBy('name')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request, requireCover: true);

        $service = Service::create([
            'name' => $validated['name'],
            'provider_id' => $validated['provider_id'],
            'description' => $validated['description'],
            'price' => $validated['price'],
            'duration' => $validated['duration'],
        ]);

        $this->storeImages($service, $request);

        return redirect()->route('admin.services.index')->with('success', 'Service created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Service $service): View
    {
        $service->load(['images', 'provider']);

        return view('services.show', compact('service'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Service $service): View
    {
        $service->load(['images', 'provider']);

        return view('services.edit', [
            'service' => $service,
            'providers' => Provider::orderBy('name')->get(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Service $service): RedirectResponse
    {
        $validated = $this->validated($request, requireCover: false);

        $service->update([
            'name' => $validated['name'],
            'provider_id' => $validated['provider_id'],
            'description' => $validated['description'],
            'price' => $validated['price'],
            'duration' => $validated['duration'],
        ]);

        if ($request->hasFile('cover_image')) {
            $this->deleteImages($service);
        }

        $this->storeImages($service, $request, append: ! $request->hasFile('cover_image'));

        return redirect()->route('admin.services.index')->with('success', 'Service updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Service $service): RedirectResponse
    {
        if ($service->bookings()->exists()) {
            return back()->with('error', 'This service has bookings and cannot be deleted.');
        }

        $this->deleteImages($service);

        $service->delete();

        return redirect()->route('admin.services.index')->with('success', 'Service deleted successfully.');
    }

    public function destroyImage(Service $service, ServiceImage $image): RedirectResponse
    {
        abort_unless($image->service_id === $service->id, 404);

        if (! $image->isPublicImage()) {
            Storage::disk('public')->delete($image->image_path);
        }
        $image->delete();

        $this->normalizeImageOrder($service);

        return back()->with('success', 'Service image deleted.');
    }

    public function reorderImages(Request $request, Service $service): RedirectResponse
    {
        $validated = $request->validate([
            'sort_orders' => ['required', 'array'],
            'sort_orders.*' => ['integer', 'min:0'],
        ]);

        foreach ($validated['sort_orders'] as $imageId => $sortOrder) {
            ServiceImage::where('service_id', $service->id)
                ->where('id', $imageId)
                ->update(['sort_order' => $sortOrder]);
        }

        return back()->with('success', 'Service images reordered.');
    }

    private function validated(Request $request, bool $requireCover): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'provider_id' => ['required', 'exists:providers,id'],
            'description' => ['required', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration' => ['required', 'integer', 'min:1'],
            'cover_image' => [$requireCover ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gallery_images' => ['nullable', 'array', 'max:3'],
            'gallery_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }

    private function storeImages(Service $service, Request $request, bool $append = false): void
    {
        $sortOrder = $append ? $service->images()->max('sort_order') + 1 : 0;

        if ($request->hasFile('cover_image')) {
            $service->images()->create([
                'image_path' => $request->file('cover_image')->store('services', 'public'),
                'sort_order' => $sortOrder++,
            ]);
        }

        foreach ($request->file('gallery_images', []) as $image) {
            if ($service->images()->count() >= 4) {
                break;
            }

            $service->images()->create([
                'image_path' => $image->store('services', 'public'),
                'sort_order' => $sortOrder++,
            ]);
        }
    }

    private function deleteImages(Service $service): void
    {
        $service->load('images');

        foreach ($service->images as $image) {
            if (! $image->isPublicImage()) {
                Storage::disk('public')->delete($image->image_path);
            }
            $image->delete();
        }
    }

    private function normalizeImageOrder(Service $service): void
    {
        $service->load('images');

        foreach ($service->images as $index => $image) {
            $image->update(['sort_order' => $index]);
        }
    }
}
