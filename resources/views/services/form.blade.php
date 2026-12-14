<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-6 border border-saas-border bg-white p-6 shadow-sm sm:p-8">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div>
        <label for="name" class="block text-sm font-semibold text-saas-navy-muted">Service name</label>
        <input id="name" name="name" value="{{ old('name', $service->name) }}" required class="mt-2 min-h-12 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
        @error('name')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label for="hindi_name" class="block text-sm font-semibold text-saas-navy-muted">Hindi service name</label>
            <input id="hindi_name" name="hindi_name" value="{{ old('hindi_name', $service->hindi_name) }}" class="mt-2 min-h-12 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
            @error('hindi_name')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="slug" class="block text-sm font-semibold text-saas-navy-muted">URL slug</label>
            <input id="slug" name="slug" value="{{ old('slug', $service->slug) }}" required @readonly($service->exists) class="mt-2 min-h-12 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
            <p class="mt-1 text-xs text-saas-navy-muted">The slug is fixed after creation to preserve existing links.</p>
            @error('slug')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label for="category_id" class="block text-sm font-semibold text-saas-navy-muted">Category</label>
            <select id="category_id" name="category_id" class="mt-2 min-h-12 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
                <option value="">Select a category</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $service->category_id) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            @error('category_id')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
        <label for="provider_id" class="block text-sm font-semibold text-saas-navy-muted">Provider</label>
        <select id="provider_id" name="provider_id" class="mt-2 min-h-12 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
            <option value="">No assigned provider</option>
            @foreach($providers as $provider)
                <option value="{{ $provider->id }}" @selected(old('provider_id', $service->provider_id) == $provider->id)>
                    {{ $provider->name }} - {{ $provider->specialization }}
                </option>
            @endforeach
        </select>
        @error('provider_id')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div>
        <label for="short_description" class="block text-sm font-semibold text-saas-navy-muted">Short description</label>
        <textarea id="short_description" name="short_description" rows="2" maxlength="500" class="mt-2 w-full border-saas-border-strong bg-white px-4 py-3 focus:border-saas-navy focus:ring-saas-navy">{{ old('short_description', $service->short_description) }}</textarea>
        <p class="mt-1 text-xs text-saas-navy-muted">Used on catalog cards. Leave blank to derive it from the full description.</p>
        @error('short_description')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="description" class="block text-sm font-semibold text-saas-navy-muted">Description</label>
        <textarea id="description" name="description" rows="5" required class="mt-2 w-full border-saas-border-strong bg-white px-4 py-3 focus:border-saas-navy focus:ring-saas-navy">{{ old('description', $service->description) }}</textarea>
        @error('description')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
    </div>

    <section class="space-y-4 border-t border-saas-border pt-6" aria-labelledby="fees-heading">
        <div>
            <h2 id="fees-heading" class="text-lg font-semibold text-saas-navy">Transparent pricing</h2>
            <p class="mt-1 text-sm text-saas-slate">Government fees and the cafe's own service charge are separate. A pending charge is never shown as a price or used for a booking.</p>
        </div>
        <div>
            <label for="cafe_service_charge" class="block text-sm font-semibold text-saas-navy-muted">Digital Cafe service charge (₹)</label>
            <input id="cafe_service_charge" name="cafe_service_charge" type="number" step="0.01" min="0" value="{{ old('cafe_service_charge', $service->hasApprovedCafeCharge() ? $service->cafe_service_charge : '') }}" data-cafe-charge-input class="mt-2 min-h-12 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
            @error('cafe_service_charge')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
            <label class="mt-3 flex items-start gap-3 text-sm text-saas-navy-muted">
                <input type="checkbox" name="approve_cafe_charge" value="1" @checked(old('approve_cafe_charge', $service->hasApprovedCafeCharge())) data-cafe-charge-approval class="mt-1 border-saas-border-strong text-saas-navy focus:ring-saas-navy">
                <span><strong>Approve and publish this cafe charge.</strong> Check only after confirming the amount. Saving without approval keeps it pending.</span>
            </label>
            @error('approve_cafe_charge')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label for="government_fee" class="block text-sm font-semibold text-saas-navy-muted">Verified official government fee (₹)</label>
                <input id="government_fee" name="government_fee" type="number" step="0.01" min="0" value="{{ old('government_fee', $service->government_fee) }}" class="mt-2 min-h-12 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
                @error('government_fee')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="government_fee_verified_at" class="block text-sm font-semibold text-saas-navy-muted">Government fee checked on</label>
                <input id="government_fee_verified_at" name="government_fee_verified_at" type="date" value="{{ old('government_fee_verified_at', $service->government_fee_verified_at?->format('Y-m-d')) }}" class="mt-2 min-h-12 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
                @error('government_fee_verified_at')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
        <div>
            <label for="government_fee_note" class="block text-sm font-semibold text-saas-navy-muted">Government fee notes (variation / verification status)</label>
            <textarea id="government_fee_note" name="government_fee_note" rows="2" class="mt-2 w-full border-saas-border-strong bg-white px-4 py-3 focus:border-saas-navy focus:ring-saas-navy">{{ old('government_fee_note', $service->government_fee_note) }}</textarea>
            @error('government_fee_note')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="government_fee_source_url" class="block text-sm font-semibold text-saas-navy-muted">Official fee source URL</label>
            <input id="government_fee_source_url" name="government_fee_source_url" type="url" value="{{ old('government_fee_source_url', $service->government_fee_source_url) }}" class="mt-2 min-h-12 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
            @error('government_fee_source_url')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="tax_treatment_note" class="block text-sm font-semibold text-saas-navy-muted">GST / tax treatment note</label>
            <textarea id="tax_treatment_note" name="tax_treatment_note" rows="2" class="mt-2 w-full border-saas-border-strong bg-white px-4 py-3 focus:border-saas-navy focus:ring-saas-navy">{{ old('tax_treatment_note', $service->tax_treatment_note) }}</textarea>
            @error('tax_treatment_note')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-4 md:grid-cols-3">
            <div>
                <label for="tax_amount" class="block text-sm font-semibold text-saas-navy-muted">Verified applicable tax (₹)</label>
                <input id="tax_amount" name="tax_amount" type="number" step="0.01" min="0" value="{{ old('tax_amount', $service->tax_amount) }}" class="mt-2 min-h-12 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
                @error('tax_amount')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="tax_verified_at" class="block text-sm font-semibold text-saas-navy-muted">Tax checked on</label>
                <input id="tax_verified_at" name="tax_verified_at" type="date" value="{{ old('tax_verified_at', $service->tax_verified_at?->format('Y-m-d')) }}" class="mt-2 min-h-12 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
                @error('tax_verified_at')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="tax_source_url" class="block text-sm font-semibold text-saas-navy-muted">Tax source URL</label>
                <input id="tax_source_url" name="tax_source_url" type="url" value="{{ old('tax_source_url', $service->tax_source_url) }}" class="mt-2 min-h-12 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
                @error('tax_source_url')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label for="official_application_url" class="block text-sm font-semibold text-saas-navy-muted">Official application portal</label>
            <input id="official_application_url" name="official_application_url" type="url" value="{{ old('official_application_url', $service->official_application_url) }}" class="mt-2 min-h-12 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
            @error('official_application_url')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="research_source_url" class="block text-sm font-semibold text-saas-navy-muted">Research source URL</label>
            <input id="research_source_url" name="research_source_url" type="url" value="{{ old('research_source_url', $service->research_source_url) }}" class="mt-2 min-h-12 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
            @error('research_source_url')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>
    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label for="research_verified_at" class="block text-sm font-semibold text-saas-navy-muted">Research checked on</label>
            <input id="research_verified_at" name="research_verified_at" type="date" value="{{ old('research_verified_at', $service->research_verified_at?->format('Y-m-d')) }}" class="mt-2 min-h-12 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
            @error('research_verified_at')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="verification_status" class="block text-sm font-semibold text-saas-navy-muted">Research status</label>
            <select id="verification_status" name="verification_status" required class="mt-2 min-h-12 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
                @foreach(['verified' => 'Verified', 'partially_verified' => 'Partially verified', 'requires_admin_review' => 'Requires admin review', 'temporarily_unavailable' => 'Temporarily unavailable'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('verification_status', $service->verification_status ?? 'requires_admin_review') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('verification_status')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>
    <div>
        <label for="request_mode" class="block text-sm font-semibold text-saas-navy-muted">Customer request flow</label>
        <select id="request_mode" name="request_mode" required class="mt-2 min-h-12 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
            <option value="standard" @selected(old('request_mode', $service->request_mode ?? 'standard') === 'standard')>Standard service request</option>
            <option value="manual_quote" @selected(old('request_mode', $service->request_mode ?? 'standard') === 'manual_quote')>Manual quote / operator review</option>
        </select>
        @error('request_mode')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="eligibility" class="block text-sm font-semibold text-saas-navy-muted">Eligibility</label>
        <textarea id="eligibility" name="eligibility" rows="3" class="mt-2 w-full border-saas-border-strong bg-white px-4 py-3 focus:border-saas-navy focus:ring-saas-navy">{{ old('eligibility', $service->eligibility) }}</textarea>
        @error('eligibility')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="processing_notes" class="block text-sm font-semibold text-saas-navy-muted">Processing notes</label>
        <textarea id="processing_notes" name="processing_notes" rows="3" class="mt-2 w-full border-saas-border-strong bg-white px-4 py-3 focus:border-saas-navy focus:ring-saas-navy">{{ old('processing_notes', $service->processing_notes) }}</textarea>
        @error('processing_notes')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <div class="flex items-center gap-3 border border-saas-border p-4">
            <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $service->exists ? $service->is_active : false)) class="border-saas-border-strong text-saas-navy focus:ring-saas-navy">
            <label for="is_active" class="text-sm font-semibold text-saas-navy-muted">Available in public catalog</label>
        </div>
        <div class="flex items-center gap-3 border border-saas-border p-4">
            <input id="approve_publication" name="approve_publication" type="checkbox" value="1" @checked(old('approve_publication', $service->public_approved_at !== null)) class="border-saas-border-strong text-saas-navy focus:ring-saas-navy">
            <label for="approve_publication" class="text-sm font-semibold text-saas-navy-muted">Approve for public publication</label>
        </div>
        <div class="flex items-center gap-3 border border-saas-border p-4">
            <input id="is_featured" name="is_featured" type="checkbox" value="1" @checked(old('is_featured', $service->is_featured)) class="border-saas-border-strong text-saas-navy focus:ring-saas-navy">
            <label for="is_featured" class="text-sm font-semibold text-saas-navy-muted">Feature this service</label>
        </div>
        <div>
            <label for="duration" class="block text-sm font-semibold text-saas-navy-muted">Duration in minutes</label>
            <input id="duration" name="duration" type="number" min="1" value="{{ old('duration', $service->duration) }}" required class="mt-2 min-h-12 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
            @error('duration')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>
    <p class="-mt-3 text-xs leading-5 text-saas-navy-muted">A service appears publicly only when its research status is Verified, it is active, its category is active, and an administrator explicitly approves publication. Pricing approval is separate.</p>

    <div class="border-t border-saas-border pt-6">
        <label for="cover_image" class="block text-sm font-semibold text-saas-navy-muted">Cover image {{ $method === 'POST' ? '(required)' : '(upload to replace all images)' }}</label>
        <input id="cover_image" name="cover_image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" {{ $method === 'POST' ? 'required' : '' }} data-service-image-preview="cover-preview" class="mt-2 w-full border border-dashed border-saas-border-strong bg-saas-bg px-4 py-5 text-sm file:mr-4 file:border-0 file:bg-saas-navy file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white">
        <p class="mt-2 text-sm text-saas-navy-muted">JPG, JPEG, PNG, or WEBP. Max 2 MB.</p>
        <div id="cover-preview" class="mt-4 hidden overflow-hidden rounded-lg border border-saas-border bg-saas-bg">
            <img src="" alt="Selected cover preview" class="h-56 w-full object-cover">
        </div>
        @error('cover_image')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="gallery_images" class="block text-sm font-semibold text-saas-navy-muted">Gallery images</label>
        <input id="gallery_images" name="gallery_images[]" type="file" multiple accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-service-gallery-preview="gallery-preview" class="mt-2 w-full border border-dashed border-saas-border-strong bg-saas-bg px-4 py-5 text-sm file:mr-4 file:border-0 file:bg-saas-navy file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white">
        <p class="mt-2 text-sm text-saas-navy-muted">Up to 3 gallery images. JPG, JPEG, PNG, or WEBP. Max 2 MB each.</p>
        <div id="gallery-preview" class="mt-4 hidden grid gap-3 sm:grid-cols-3"></div>
        @error('gallery_images')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        @error('gallery_images.*')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-saas-border pt-6">
        <a href="{{ route('admin.services.index') }}" class="border border-saas-border-strong px-5 py-3 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Cancel</a>
        <button class="border border-saas-navy bg-saas-navy px-5 py-3 text-sm font-bold text-white transition hover:bg-white hover:text-saas-navy">{{ $button }}</button>
    </div>
</form>

<script>
const chargeApproval = document.querySelector('[data-cafe-charge-approval]');
const chargeInput = document.querySelector('[data-cafe-charge-input]');

const syncChargeRequirement = () => {
    if (chargeInput && chargeApproval) {
        chargeInput.required = chargeApproval.checked;
    }
};

chargeApproval?.addEventListener('change', syncChargeRequirement);
syncChargeRequirement();

document.querySelectorAll('[data-service-image-preview]').forEach((input) => {
    input.addEventListener('change', () => {
        const preview = document.getElementById(input.dataset.serviceImagePreview);
        const image = preview?.querySelector('img');
        const file = input.files?.[0];

        if (!preview || !image || !file) {
            preview?.classList.add('hidden');
            return;
        }

        image.src = URL.createObjectURL(file);
        preview.classList.remove('hidden');
    });
});

document.querySelectorAll('[data-service-gallery-preview]').forEach((input) => {
    input.addEventListener('change', () => {
        const preview = document.getElementById(input.dataset.serviceGalleryPreview);

        if (!preview) return;

        preview.innerHTML = '';
        Array.from(input.files || []).slice(0, 3).forEach((file) => {
            const wrapper = document.createElement('div');
            wrapper.className = 'overflow-hidden rounded-lg border border-saas-border bg-saas-bg';
            wrapper.innerHTML = `<img src="${URL.createObjectURL(file)}" alt="Selected gallery preview" class="h-36 w-full object-cover">`;
            preview.appendChild(wrapper);
        });

        preview.classList.toggle('hidden', !preview.children.length);
    });
});
</script>