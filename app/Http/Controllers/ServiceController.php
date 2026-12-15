<?php

namespace App\Http\Controllers;

use App\Models\Provider;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceImage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ServiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $search = $request->query('q');
        $categorySlug = $request->query('category');
        $status = $request->query('status', 'all');
        $status = in_array($status, ['pending', 'published'], true) ? $status : 'all';
        $selectedCategory = $categorySlug
            ? ServiceCategory::query()->where('slug', $categorySlug)->first()
            : null;

        $pendingCount = Service::query()
            ->where(fn ($query) => $query
                ->whereNull('public_approved_at')
                ->orWhere('verification_status', '!=', 'verified')
                ->orWhere('is_active', false))
            ->count();

        $publishedCount = Service::query()
            ->whereNotNull('public_approved_at')
            ->where('verification_status', 'verified')
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->count();

        return view('services.index', [
            'services' => Service::query()
                ->with(['images', 'provider', 'category'])
                ->when($selectedCategory, fn ($query) => $query->where('category_id', $selectedCategory->id))
                ->when($status === 'pending', fn ($query) => $query->where(fn ($query) => $query
                    ->whereNull('public_approved_at')
                    ->orWhere('verification_status', '!=', 'verified')
                    ->orWhere('is_active', false)))
                ->when($status === 'published', fn ($query) => $query
                    ->whereNotNull('public_approved_at')
                    ->where('verification_status', 'verified')
                    ->where('is_active', true))
                ->when($search, fn ($query) => $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('short_description', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                }))
                ->latest()
                ->paginate(10)
                ->withQueryString(),
            'search' => $search,
            'categories' => ServiceCategory::orderBy('sort_order')->orderBy('name')->get(),
            'selectedCategory' => $selectedCategory,
            'status' => $status,
            'pendingCount' => $pendingCount,
            'publishedCount' => $publishedCount,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('services.create', [
            'providers' => Provider::orderBy('name')->get(),
            'categories' => ServiceCategory::active()->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request, requireCover: true);

        $service = Service::create($this->serviceAttributes($request, $validated));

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
            'categories' => ServiceCategory::query()
                ->where('is_active', true)
                ->orWhere('id', $service->category_id)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Service $service): RedirectResponse
    {
        $validated = $this->validated($request, requireCover: false);

        $service->update($this->serviceAttributes($request, $validated, $service));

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
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'hindi_name' => ['nullable', 'string', 'max:255'],
            'slug' => [
                Rule::requiredIf($request->route('service') === null),
                'nullable',
                'string',
                'alpha_dash',
                'max:255',
                Rule::unique('services', 'slug')->ignore($request->route('service')?->id),
            ],
            'provider_id' => ['nullable', 'exists:providers,id'],
            'category_id' => ['required', 'exists:service_categories,id'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['required', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'cafe_service_charge' => [
                $request->boolean('approve_cafe_charge') ? 'required' : 'nullable',
                'numeric',
                $request->boolean('approve_cafe_charge') ? 'min:0.01' : 'min:0',
            ],
            'approve_cafe_charge' => ['nullable', 'boolean'],
            'government_fee' => ['nullable', 'numeric', 'min:0'],
            'government_fee_note' => ['nullable', 'string', 'max:2000'],
            'government_fee_source_url' => ['nullable', 'url', 'max:2048', 'required_with:government_fee'],
            'government_fee_verified_at' => ['nullable', 'date', 'required_with:government_fee'],
            'eligibility' => ['nullable', 'string', 'max:5000'],
            'official_application_url' => ['nullable', 'url', 'max:2048'],
            'processing_notes' => ['nullable', 'string', 'max:5000'],
            'tax_treatment_note' => ['nullable', 'string', 'max:2000'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_source_url' => ['nullable', 'url', 'max:2048', 'required_with:tax_amount'],
            'tax_verified_at' => ['nullable', 'date', 'required_with:tax_amount'],
            'request_mode' => ['required', Rule::in(['standard', 'manual_quote'])],
            'approve_publication' => ['nullable', 'boolean'],
            'verification_status' => [
                'required',
                Rule::in($request->boolean('approve_publication')
                    ? ['verified']
                    : ['verified', 'partially_verified', 'requires_admin_review', 'temporarily_unavailable']),
            ],
            'research_source_url' => ['nullable', 'url', 'max:2048'],
            'research_verified_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'duration' => ['required', 'integer', 'min:1'],
            'pricing_type' => ['nullable', 'in:fixed,manual_quote'],
            'tax_jurisdiction' => ['nullable', 'string', 'max:100'],
            'tax_treatment_type' => ['nullable', 'in:inclusive,exclusive,not_applicable'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tax_effective_date' => ['nullable', 'date'],
            'discount_eligible' => ['nullable', 'boolean'],
            'operator_earning_rule' => ['nullable', 'in:fixed_amount,percentage_of_cafe_charge,custom'],
            'operator_earning_value' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'refund_policy' => ['nullable', 'in:full_before_assignment,partial_after_assignment,no_refund_after_submission,custom'],
            'sla_hours' => ['nullable', 'integer', 'min:1'],
            'response_deadline_hours' => ['nullable', 'integer', 'min:1'],
            'processing_deadline_hours' => ['nullable', 'integer', 'min:1'],
            'cover_image' => [$requireCover ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gallery_images' => ['nullable', 'array', 'max:3'],
            'gallery_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $service = $request->route('service');

        if ($this->resolvePricingType($validated, $service) === 'fixed' && $validated['request_mode'] === 'manual_quote') {
            throw ValidationException::withMessages([
                'request_mode' => 'A fixed price service cannot require a manual quote. Keep one pricing mode.',
            ]);
        }

        return $validated;
    }

    /**
     * Resolve the single pricing mode a service may carry.
     *
     * The admin form only submits a request flow, so a manual quote request
     * resolves to manual quote pricing. A fixed price submitted together with
     * a manual quote request is rejected instead of being stored.
     */
    private function resolvePricingType(array $validated, ?Service $service): string
    {
        if (($validated['pricing_type'] ?? null) !== null) {
            return $validated['pricing_type'];
        }

        if ($validated['request_mode'] === 'manual_quote') {
            return 'manual_quote';
        }

        return $service?->pricing_type ?? 'fixed';
    }

    private function serviceAttributes(Request $request, array $validated, ?Service $service = null): array
    {
        $charge = $validated['cafe_service_charge'] ?? null;
        $approvingCharge = $request->boolean('approve_cafe_charge');
        $approvingPublication = $request->boolean('approve_publication');
        $sameApprovedCharge = $service?->cafe_service_charge !== null
            && $charge !== null
            && number_format((float) $service->cafe_service_charge, 2, '.', '') === number_format((float) $charge, 2, '.', '');

        return [
            'name' => $validated['name'],
            'hindi_name' => $validated['hindi_name'] ?? $service?->hindi_name,
            'slug' => $validated['slug'] ?? $service?->slug,
            'price' => $validated['price'] ?? null,
            'provider_id' => $validated['provider_id'] ?? null,
            'category_id' => $validated['category_id'] ?? null,
            'short_description' => $validated['short_description']
                ?: str($validated['description'])->limit(180)->toString(),
            'description' => $validated['description'],
            'duration' => $validated['duration'],
            'cafe_service_charge' => $charge,
            'cafe_charge_approved_at' => $approvingCharge
                ? ($sameApprovedCharge ? $service->cafe_charge_approved_at : now())
                : null,
            'cafe_charge_approved_by' => $approvingCharge ? $request->user()->id : null,
            'government_fee' => $validated['government_fee'] ?? null,
            'government_fee_note' => $validated['government_fee_note'] ?? null,
            'government_fee_source_url' => $validated['government_fee_source_url'] ?? null,
            'government_fee_verified_at' => $validated['government_fee_verified_at'] ?? null,
            'eligibility' => $validated['eligibility'] ?? null,
            'official_application_url' => $validated['official_application_url'] ?? null,
            'processing_notes' => $validated['processing_notes'] ?? null,
            'tax_treatment_note' => $validated['tax_treatment_note'] ?? null,
            'tax_amount' => $validated['tax_amount'] ?? null,
            'tax_source_url' => $validated['tax_source_url'] ?? null,
            'tax_verified_at' => $validated['tax_verified_at'] ?? null,
            'request_mode' => $validated['request_mode'],
            'public_approved_at' => $approvingPublication
                ? ($service?->public_approved_at ?? now())
                : null,
            'public_approved_by' => $approvingPublication ? $request->user()->id : null,
            'verification_status' => $validated['verification_status'],
            'research_source_url' => $validated['research_source_url'] ?? null,
            'research_verified_at' => $validated['research_verified_at'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'is_featured' => $request->boolean('is_featured'),
            // These enum columns are NOT NULL with a database default. Keep the
            // existing value when the form does not submit them, otherwise the
            // update fails with a constraint violation. A manual quote request
            // always resolves to a manual quote pricing mode so the service
            // never carries two conflicting pricing modes at once.
            'pricing_type' => $this->resolvePricingType($validated, $service),
            'tax_jurisdiction' => $validated['tax_jurisdiction'] ?? null,
            'tax_treatment_type' => $validated['tax_treatment_type'] ?? $service?->tax_treatment_type ?? 'not_applicable',
            'tax_rate' => $validated['tax_rate'] ?? null,
            'tax_effective_date' => $validated['tax_effective_date'] ?? null,
            'discount_eligible' => $request->has('discount_eligible')
                ? $request->boolean('discount_eligible')
                : (bool) ($service?->discount_eligible ?? false),
            'operator_earning_rule' => $validated['operator_earning_rule'] ?? $service?->operator_earning_rule ?? 'percentage_of_cafe_charge',
            'operator_earning_value' => $validated['operator_earning_value'] ?? $service?->operator_earning_value,
            'refund_policy' => $validated['refund_policy'] ?? $service?->refund_policy ?? 'full_before_assignment',
            'sla_hours' => $validated['sla_hours'] ?? null,
            'response_deadline_hours' => $validated['response_deadline_hours'] ?? null,
            'processing_deadline_hours' => $validated['processing_deadline_hours'] ?? null,
        ];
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
