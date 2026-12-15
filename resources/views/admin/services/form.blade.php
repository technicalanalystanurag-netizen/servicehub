@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-6 text-sm text-saas-slate">
        <ol class="flex flex-wrap items-center gap-2">
            <li><a href="{{ route('admin.dashboard') }}" class="font-medium hover:text-saas-orange-text">Admin</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="{{ route('admin.services.index') }}" class="font-medium hover:text-saas-orange-text">Services</a></li>
            <li aria-hidden="true">/</li>
            <li aria-current="page" class="font-semibold text-saas-navy">{{ $service ? 'Edit' : 'Create' }} Service</li>
        </ol>
    </nav>

    <div class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Service Management</p>
        <h1 class="mt-2 font-display text-3xl font-semibold tracking-tight text-saas-navy">{{ $service ? 'Edit Service' : 'Create New Service' }}</h1>
        <p class="mt-2 text-saas-slate">Configure service details, pricing, and publication settings.</p>
    </div>

    <form method="POST" action="{{ $service ? route('admin.services.update', $service) : route('admin.services.store') }}" enctype="multipart/form-data" class="space-y-8">
        @method($service ? 'PUT' : 'POST')
        @csrf

        <!-- Basic Information -->
        <section class="bg-white border border-saas-border rounded-2xl p-6 shadow-sm">
            <h2 class="text-lg font-bold text-saas-navy mb-6 flex items-center gap-2">
                <i data-lucide="info" class="w-5 h-5 text-saas-orange-text"></i>
                Basic Information
            </h2>

            <div class="grid gap-6 md:grid-cols-2">
                <div>
                    <label for="name" class="block text-sm font-medium text-saas-navy mb-1">Service Name (English) <span class="text-saas-danger">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name', $service->name ?? '') }}" required maxlength="255"
                        class="w-full bg-white border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                    @error('name')
                        <p class="mt-1 text-sm text-saas-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="hindi_name" class="block text-sm font-medium text-saas-navy mb-1">Hindi Name</label>
                    <input type="text" id="hindi_name" name="hindi_name" value="{{ old('hindi_name', $service->hindi_name ?? '') }}" maxlength="255"
                        class="w-full bg-white border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                    @error('hindi_name')
                        <p class="mt-1 text-sm text-saas-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="slug" class="block text-sm font-medium text-saas-navy mb-1">Slug (URL) <span class="text-saas-danger">*</span></label>
                    <input type="text" id="slug" name="slug" value="{{ old('slug', $service->slug ?? '') }}" required maxlength="255"
                        class="w-full bg-white border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                    <p class="mt-1 text-xs text-saas-slate">URL-friendly identifier (e.g., pan-card-application)</p>
                    @error('slug')
                        <p class="mt-1 text-sm text-saas-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="category_id" class="block text-sm font-medium text-saas-navy mb-1">Category <span class="text-saas-danger">*</span></label>
                    <select id="category_id" name="category_id" required
                        class="w-full bg-white border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                        <option value="" disabled {{ !old('category_id') && !$service->category_id ? 'selected' : '' }}>Select Category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ (old('category_id', $service->category_id ?? '') == $category->id) ? 'selected' : '' }}>
                                {{ $category->emoji }} {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <p class="mt-1 text-sm text-saas-danger">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-6">
                <label for="short_description" class="block text-sm font-medium text-saas-navy mb-1">Short Description <span class="text-saas-danger">*</span></label>
                <textarea id="short_description" name="short_description" rows="2" required maxlength="500"
                    class="w-full bg-white border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">{{ old('short_description', $service->short_description ?? '') }}</textarea>
                <p class="mt-1 text-xs text-saas-slate">Brief summary shown in catalog cards (max 500 chars)</p>
                @error('short_description')
                    <p class="mt-1 text-sm text-saas-danger">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-6">
                <label for="description" class="block text-sm font-medium text-saas-navy mb-1">Full Description</label>
                <textarea id="description" name="description" rows="4"
                    class="w-full bg-white border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">{{ old('description', $service->description ?? '') }}</textarea>
                <p class="mt-1 text-xs text-saas-slate">Detailed description shown on service page</p>
                @error('description')
                    <p class="mt-1 text-sm text-saas-danger">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-6">
                <label for="document_checklist" class="block text-sm font-medium text-saas-navy mb-1">Document Checklist</label>
                <textarea id="document_checklist" name="document_checklist" rows="5"
                    class="w-full bg-white border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">{{ old('document_checklist', $service->document_checklist ?? '') }}</textarea>
                <p class="mt-1 text-xs text-saas-slate">List required documents (one per line or comma-separated)</p>
                @error('document_checklist')
                    <p class="mt-1 text-sm text-saas-danger">{{ $message }}</p>
                @enderror
            </div>
        </section>

        <!-- Pricing & Fees -->
        <section class="bg-white border border-saas-border rounded-2xl p-6 shadow-sm">
            <h2 class="text-lg font-bold text-saas-navy mb-6 flex items-center gap-2">
                <i data-lucide="credit-card" class="w-5 h-5 text-saas-orange-text"></i>
                Pricing & Fees
            </h2>

            <div class="grid gap-6 md:grid-cols-3">
                <div>
                    <label for="price" class="block text-sm font-medium text-saas-navy mb-1">Base Price (₹) <span class="text-saas-danger">*</span></label>
                    <input type="number" id="price" name="price" value="{{ old('price', $service->price ?? '') }}" required min="0" step="0.01"
                        class="w-full bg-white border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                    @error('price')
                        <p class="mt-1 text-sm text-saas-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="cafe_service_charge" class="block text-sm font-medium text-saas-navy mb-1">Digital Cafe Service Charge (₹)</label>
                    <input type="number" id="cafe_service_charge" name="cafe_service_charge" value="{{ old('cafe_service_charge', $service->cafe_service_charge ?? '') }}" min="0" step="0.01"
                        class="w-full bg-white border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                    <p class="mt-1 text-xs text-saas-slate">Fee charged by Digital Cafe (requires admin approval)</p>
                    @error('cafe_service_charge')
                        <p class="mt-1 text-sm text-saas-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="government_fee" class="block text-sm font-medium text-saas-navy mb-1">Government Fee (₹)</label>
                    <input type="number" id="government_fee" name="government_fee" value="{{ old('government_fee', $service->government_fee ?? '') }}" min="0" step="0.01"
                        class="w-full bg-white border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                    <p class="mt-1 text-xs text-saas-slate">Official government portal fee (paid by customer directly)</p>
                    @error('government_fee')
                        <p class="mt-1 text-sm text-saas-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2">
                    <label for="government_fee_note" class="block text-sm font-medium text-saas-navy mb-1">Government Fee Note</label>
                    <input type="text" id="government_fee_note" name="government_fee_note" value="{{ old('government_fee_note', $service->government_fee_note ?? '') }}"
                        class="w-full bg-white border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                    <p class="mt-1 text-xs text-saas-slate">e.g., 'As per NSDL portal', 'Varies by state', 'Collected with the payment'</p>
                    @error('government_fee_note')
                        <p class="mt-1 text-sm text-saas-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="government_fee_source_url" class="block text-sm font-medium text-saas-navy mb-1">Government Fee Source URL</label>
                    <input type="url" id="government_fee_source_url" name="government_fee_source_url" value="{{ old('government_fee_source_url', $service->government_fee_source_url ?? '') }}"
                        class="w-full bg-white border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                    @error('government_fee_source_url')
                        <p class="mt-1 text-sm text-saas-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2">
                    <label for="tax_amount" class="block text-sm font-medium text-saas-navy mb-1">Tax Amount (₹)</label>
                    <input type="number" id="tax_amount" name="tax_amount" value="{{ old('tax_amount', $service->tax_amount ?? '') }}" min="0" step="0.01"
                        class="w-full bg-white border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                    <p class="mt-1 text-xs text-saas-slate">Applicable tax (GST, etc.) - requires verification</p>
                    @error('tax_amount')
                        <p class="mt-1 text-sm text-saas-danger">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </section>

        <!-- Service Configuration -->
        <section class="bg-white border border-saas-border rounded-2xl p-6 shadow-sm">
            <h2 class="text-lg font-bold text-saas-navy mb-6 flex items-center gap-2">
                <i data-lucide="settings" class="w-5 h-5 text-saas-orange-text"></i>
                Service Configuration
            </h2>

            <div class="grid gap-6 md:grid-cols-2">
                <div>
                    <label for="duration" class="block text-sm font-medium text-saas-navy mb-1">Duration (minutes) <span class="text-saas-danger">*</span></label>
                    <input type="number" id="duration" name="duration" value="{{ old('duration', $service->duration ?? 30) }}" required min="5"
                        class="w-full bg-white border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                    @error('duration')
                        <p class="mt-1 text-sm text-saas-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="request_mode" class="block text-sm font-medium text-saas-navy mb-1">Request Mode</label>
                    <select id="request_mode" name="request_mode"
                        class="w-full bg-white border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                        <option value="online" {{ (old('request_mode', $service->request_mode ?? 'online') == 'online') ? 'selected' : '' }}>Online</option>
                        <option value="offline" {{ (old('request_mode', $service->request_mode ?? '') == 'offline') ? 'selected' : '' }}>Offline</option>
                        <option value="hybrid" {{ (old('request_mode', $service->request_mode ?? '') == 'hybrid') ? 'selected' : '' }}>Hybrid</option>
                    </select>
                    @error('request_mode')
                        <p class="mt-1 text-sm text-saas-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="eligibility" class="block text-sm font-medium text-saas-navy mb-1">Eligibility Criteria</label>
                    <textarea id="eligibility" name="eligibility" rows="3"
                        class="w-full bg-white border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">{{ old('eligibility', $service->eligibility ?? '') }}</textarea>
                    <p class="mt-1 text-xs text-saas-slate">Who can apply for this service</p>
                    @error('eligibility')
                        <p class="mt-1 text-sm text-saas-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="official_application_url" class="block text-sm font-medium text-saas-navy mb-1">Official Portal URL</label>
                    <input type="url" id="official_application_url" name="official_application_url" value="{{ old('official_application_url', $service->official_application_url ?? '') }}"
                        class="w-full bg-white border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                    @error('official_application_url')
                        <p class="mt-1 text-sm text-saas-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="processing_notes" class="block text-sm font-medium text-saas-navy mb-1">Processing Notes (Internal)</label>
                    <textarea id="processing_notes" name="processing_notes" rows="3"
                        class="w-full bg-white border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">{{ old('processing_notes', $service->processing_notes ?? '') }}</textarea>
                    <p class="mt-1 text-xs text-saas-slate">Internal notes for operators</p>
                    @error('processing_notes')
                        <p class="mt-1 text-sm text-saas-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="tax_treatment_note" class="block text-sm font-medium text-saas-navy mb-1">Tax Treatment Note</label>
                    <textarea id="tax_treatment_note" name="tax_treatment_note" rows="2"
                        class="w-full bg-white border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">{{ old('tax_treatment_note', $service->tax_treatment_note ?? '') }}</textarea>
                    <p class="mt-1 text-xs text-saas-slate">Notes on tax applicability</p>
                    @error('tax_treatment_note')
                        <p class="mt-1 text-sm text-saas-danger">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </section>

        <!-- Publication & Status -->
        <section class="bg-white border border-saas-border rounded-2xl p-6 shadow-sm">
            <h2 class="text-lg font-bold text-saas-navy mb-6 flex items-center gap-2">
                <i data-lucide="eye" class="w-5 h-5 text-saas-orange-text"></i>
                Publication & Status
            </h2>

            <div class="space-y-6">
                <div class="flex items-center justify-between p-4 bg-saas-bg rounded-xl">
                    <div>
                        <p class="font-medium text-saas-navy">Active on Catalog</p>
                        <p class="text-sm text-saas-slate">Visible to customers in service catalog</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $service->is_active ?? true) ? 'checked' : '' }}
                            class="sr-only peer">
                        <div class="w-11 h-6 bg-saas-border peer-focus-visible:outline-none peer-focus-visible:ring-2 peer-focus-visible:ring-saas-orange rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-color-white rtl:peer-checked:after:-translate-x-full peer-checked:bg-saas-orange peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-saas-border after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-saas-orange"></div>
                    </label>
                </div>

                <div class="flex items-center justify-between p-4 bg-saas-bg rounded-xl">
                    <div>
                        <p class="font-medium text-saas-navy">Featured Service</p>
                        <p class="text-sm text-saas-slate">Highlighted on homepage and catalog</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $service->is_featured ?? false) ? 'checked' : '' }}
                            class="sr-only peer">
                        <div class="w-11 h-6 bg-saas-border peer-focus-visible:outline-none peer-focus-visible:ring-2 peer-focus-visible:ring-saas-orange rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-color-white rtl:peer-checked:after:-translate-x-full peer-checked:bg-saas-orange peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-saas-border after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-saas-orange peer-checked:after:border-white"></div>
                    </label>
                </div>

                <div class="flex items-center justify-between p-4 bg-saas-bg rounded-xl">
                    <div>
                        <p class="font-medium text-saas-navy">Publicly Approved</p>
                        <p class="text-sm text-saas-slate">Approved for public listing (admin approval required)</p>
                    </div>
                    <div class="flex items-center gap-2">
                        @if($service && $service->public_approved_at)
                            <span class="px-3 py-1 bg-saas-success/10 text-saas-success rounded-lg-full text-sm font-medium">Approved</span>
                            <span class="text-xs text-saas-slate">Approved on {{ $service->public_approved_at->format('d M Y') }} by User #{{ $service->public_approved_by }}</span>
                        @else
                            <span class="px-3 py-1 bg-saas-warning/10 text-saas-warning rounded-lg-full text-sm font-medium">Pending Approval</span>
                            <button type="button" onclick="confirmApprove()" class="px-3 py-1 bg-saas-orange hover:bg-saas-orange-dark text-white text-sm font-medium rounded-lg transition">
                                Approve Now
                            </button>
                        @endif
                    </div>
                </div>

                <div class="flex items-center justify-between p-4 bg-saas-bg rounded-xl">
                    <div>
                        <p class="font-medium text-saas-navy">Requires Manual Quote</p>
                        <p class="text-sm text-saas-slate">Operator provides custom quote after review (no fixed price)</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="requires_manual_quote" value="1" {{ old('requires_manual_quote', $service->requires_manual_quote ?? false) ? 'checked' : '' }}
                            class="sr-only peer">
                        <div class="w-11 h-6 bg-saas-border peer-focus-visible:outline-none peer-focus-visible:ring-2 peer-focus-visible:ring-saas-orange rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-color-white rtl:peer-checked:after:-translate-x-full peer-checked:bg-saas-orange peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-saas-border after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-saas-orange peer-checked:after:border-white"></div>
                    </label>
                </div>
            </div>
        </section>

        <!-- Images -->
        <section class="bg-white border border-saas-border rounded-2xl p-6 shadow-sm">
            <h2 class="text-lg font-bold text-saas-navy mb-6 flex items-center gap-2">
                <i data-lucide="image" class="w-5 h-5 text-saas-orange-text"></i>
                Service Images
            </h2>

            @if($service && $service->images->count())
                <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 mb-6">
                    @foreach($service->images as $image)
                        <div class="relative group overflow-hidden rounded-xl border border-saas-border bg-white">
                            <img src="{{ $image->url() }}" alt="{{ $image->alt }}" class="w-full h-40 object-cover">
                            <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-2">
                                <button type="button" onclick="setFeaturedImage({{ $image->id }})" class="px-3 py-1 bg-white text-saas-navy text-sm font-medium rounded-lg hover:bg-saas-bg transition">
                                    Set Featured
                                </button>
                                <button type="button" onclick="deleteImage({{ $image->id }})" class="px-3 py-1 bg-saas-danger/90 text-white text-sm font-medium rounded-lg hover:bg-saas-danger transition">
                                    Delete
                                </button>
                            </div>
                            @if($image->is_featured)
                                <span class="absolute top-2 left-2 px-2 py-1 bg-saas-orange text-white text-xs font-semibold rounded-full">Featured</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-saas-slate text-center py-8">No images uploaded yet</p>
            @endif

            <div class="border-2 border-dashed border-saas-border rounded-xl p-8 text-center hover:border-saas-orange hover:bg-saas-orange/5 transition">
                <input type="file" id="serviceImages" name="images[]" multiple accept="image/*" class="hidden"
                    onchange="previewImages(this)">
                <label for="serviceImages" class="cursor-pointer w-full">
                    <i data-lucide="upload-cloud" class="w-12 h-12 mx-auto mb-3 text-saas-slate"></i>
                    <p class="font-medium text-saas-navy">Click or drag to upload images</p>
                    <p class="text-sm text-saas-slate">JPG, PNG, WebP up to 5MB each</p>
                </label>
            </div>
            <div id="imagePreviews" class="mt-4 grid gap-3 sm:grid-cols-2 md:grid-cols-4 hidden"></div>
        </section>

        <!-- Actions -->
        <div class="flex flex-wrap items-center justify-end gap-4 pt-6 border-t border-saas-border">
            <a href="{{ route('admin.services.index') }}" class="px-6 py-3 text-sm font-semibold text-saas-slate hover:text-saas-navy transition">Cancel</a>
            <button type="submit" class="px-6 py-3 bg-saas-orange hover:bg-saas-orange-dark text-white text-sm font-semibold rounded-xl transition">
                {{ $service ? 'Update Service' : 'Create Service' }}
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    lucide.createIcons();

    // Auto-generate slug from name
    const nameInput = document.getElementById('name');
    const slugInput = document.getElementById('slug');
    
    if (nameInput && slugInput) {
        let slugGenerated = false;
        
        nameInput.addEventListener('blur', () => {
            if (!slugGenerated || slugInput.value === '') {
                const slug = nameInput.value
                    .toLowerCase()
                    .trim()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-+|-+$/g, '');
                slugInput.value = slug;
                slugGenerated = true;
            }
        });

        slugInput.addEventListener('input', () => {
            slugGenerated = true;
        });
    }

    // Image preview
    const imageInput = document.getElementById('serviceImages');
    const previewContainer = document.getElementById('imagePreviews');
    
    if (imageInput && previewContainer) {
        window.previewImages = (input) => {
            previewContainer.innerHTML = '';
            previewContainer.classList.remove('hidden');
            
            Array.from(input.files).forEach((file, index) => {
                if (!file.type.startsWith('image/')) return;
                
                const reader = new FileReader();
                reader.onload = (e) => {
                    const div = document.createElement('div');
                    div.className = 'relative group overflow-hidden rounded-xl border border-saas-border bg-white';
                    div.innerHTML = `
                        <img src="${e.target.result}" alt="Preview ${index + 1}" class="w-full h-40 object-cover">
                        <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                            <button type="button" onclick="this.closest('div').remove(); checkEmpty()" class="px-3 py-1 bg-saas-danger/90 text-white text-sm font-medium rounded-lg hover:bg-saas-danger transition">
                                Remove
                            </button>
                        </div>
                    `;
                    previewContainer.appendChild(div);
                };
                reader.readAsDataURL(file);
            });
        };
        
        window.checkEmpty = () => {
            if (previewContainer.children.length === 0) {
                previewContainer.classList.add('hidden');
            }
        };
    }

    // Image management functions
    window.setFeaturedImage = (imageId) => {
        // AJAX call to set featured image
        fetch(`/admin/services/{{ $service->id }}/images/${imageId}/featured`, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
            },
        }).then(() => location.reload());
    };

    window.deleteImage = (imageId) => {
        if (!confirm('Delete this image?')) return;
        
        fetch(`/admin/services/{{ $service->id }}/images/${imageId}`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
            },
        }).then(() => location.reload());
    };

    window.confirmApprove = () => {
        if (!confirm('Approve this service for public listing?')) return;
        
        fetch('/admin/services/{{ $service->id }}/approve', {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
            },
        }).then(() => location.reload());
    };
</script>
@endsection