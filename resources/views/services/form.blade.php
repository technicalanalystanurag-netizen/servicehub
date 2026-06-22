<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-6 border border-neutral-200 bg-white p-6 shadow-sm sm:p-8">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div>
        <label for="name" class="block text-sm font-semibold text-neutral-700">Service name</label>
        <input id="name" name="name" value="{{ old('name', $service->name) }}" required class="mt-2 min-h-12 w-full border-neutral-300 bg-white px-4 focus:border-neutral-950 focus:ring-neutral-950">
        @error('name')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="provider_id" class="block text-sm font-semibold text-neutral-700">Provider</label>
        <select id="provider_id" name="provider_id" required class="mt-2 min-h-12 w-full border-neutral-300 bg-white px-4 focus:border-neutral-950 focus:ring-neutral-950">
            <option value="">Select provider</option>
            @foreach($providers as $provider)
                <option value="{{ $provider->id }}" @selected(old('provider_id', $service->provider_id) == $provider->id)>
                    {{ $provider->name }} - {{ $provider->specialization }}
                </option>
            @endforeach
        </select>
        @if($providers->isEmpty())
            <p class="mt-2 text-sm text-red-600">Create a provider before adding services.</p>
        @endif
        @error('provider_id')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="description" class="block text-sm font-semibold text-neutral-700">Description</label>
        <textarea id="description" name="description" rows="5" required class="mt-2 w-full border-neutral-300 bg-white px-4 py-3 focus:border-neutral-950 focus:ring-neutral-950">{{ old('description', $service->description) }}</textarea>
        @error('description')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label for="price" class="block text-sm font-semibold text-neutral-700">Price</label>
            <input id="price" name="price" type="number" step="0.01" min="0" value="{{ old('price', $service->price) }}" required class="mt-2 min-h-12 w-full border-neutral-300 bg-white px-4 focus:border-neutral-950 focus:ring-neutral-950">
            @error('price')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="duration" class="block text-sm font-semibold text-neutral-700">Duration in minutes</label>
            <input id="duration" name="duration" type="number" min="1" value="{{ old('duration', $service->duration) }}" required class="mt-2 min-h-12 w-full border-neutral-300 bg-white px-4 focus:border-neutral-950 focus:ring-neutral-950">
            @error('duration')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="border-t border-neutral-200 pt-6">
        <label for="cover_image" class="block text-sm font-semibold text-neutral-700">Cover image {{ $method === 'POST' ? '(required)' : '(upload to replace all images)' }}</label>
        <input id="cover_image" name="cover_image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" {{ $method === 'POST' ? 'required' : '' }} data-service-image-preview="cover-preview" class="mt-2 w-full border border-dashed border-neutral-300 bg-neutral-50 px-4 py-5 text-sm file:mr-4 file:border-0 file:bg-neutral-950 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white">
        <p class="mt-2 text-sm text-neutral-500">JPG, JPEG, PNG, or WEBP. Max 2 MB.</p>
        <div id="cover-preview" class="mt-4 hidden overflow-hidden rounded-lg border border-neutral-200 bg-neutral-50">
            <img src="" alt="Selected cover preview" class="h-56 w-full object-cover">
        </div>
        @error('cover_image')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="gallery_images" class="block text-sm font-semibold text-neutral-700">Gallery images</label>
        <input id="gallery_images" name="gallery_images[]" type="file" multiple accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-service-gallery-preview="gallery-preview" class="mt-2 w-full border border-dashed border-neutral-300 bg-neutral-50 px-4 py-5 text-sm file:mr-4 file:border-0 file:bg-neutral-950 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white">
        <p class="mt-2 text-sm text-neutral-500">Up to 3 gallery images. JPG, JPEG, PNG, or WEBP. Max 2 MB each.</p>
        <div id="gallery-preview" class="mt-4 hidden grid gap-3 sm:grid-cols-3"></div>
        @error('gallery_images')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        @error('gallery_images.*')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-neutral-200 pt-6">
        <a href="{{ route('admin.services.index') }}" class="border border-neutral-300 px-5 py-3 text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">Cancel</a>
        <button class="border border-neutral-950 bg-neutral-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">{{ $button }}</button>
    </div>
</form>

<script>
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
            wrapper.className = 'overflow-hidden rounded-lg border border-neutral-200 bg-neutral-50';
            wrapper.innerHTML = `<img src="${URL.createObjectURL(file)}" alt="Selected gallery preview" class="h-36 w-full object-cover">`;
            preview.appendChild(wrapper);
        });

        preview.classList.toggle('hidden', !preview.children.length);
    });
});
</script>
