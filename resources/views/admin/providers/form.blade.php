<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-6 rounded-lg border border-saas-border bg-white p-6 shadow-sm sm:p-8">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="grid gap-5 md:grid-cols-2">
        <div>
            <label for="name" class="block text-sm font-semibold text-saas-navy-muted">Provider name</label>
            <input id="name" name="name" value="{{ old('name', $provider->name) }}" required class="mt-2 min-h-12 w-full rounded-md border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">
            @error('name')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-semibold text-saas-navy-muted">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $provider->email) }}" required class="mt-2 min-h-12 w-full rounded-md border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">
            @error('email')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="phone" class="block text-sm font-semibold text-saas-navy-muted">Phone</label>
            <input id="phone" name="phone" value="{{ old('phone', $provider->phone) }}" required class="mt-2 min-h-12 w-full rounded-md border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">
            @error('phone')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="specialization" class="block text-sm font-semibold text-saas-navy-muted">Specialization</label>
            <input id="specialization" name="specialization" value="{{ old('specialization', $provider->specialization) }}" required class="mt-2 min-h-12 w-full rounded-md border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">
            @error('specialization')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="status" class="block text-sm font-semibold text-saas-navy-muted">Status</label>
            <select id="status" name="status" required class="mt-2 min-h-12 w-full rounded-md border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">
                @foreach($statuses as $option)
                    <option value="{{ $option }}" @selected(old('status', $provider->status) === $option)>{{ ucfirst($option) }}</option>
                @endforeach
            </select>
            @error('status')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-saas-navy-muted">Portal password</label>
            <input id="password" name="password" type="password" {{ $method === 'POST' ? 'required' : '' }} class="mt-2 min-h-12 w-full rounded-md border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">
            @if($method !== 'POST')
                <p class="mt-2 text-xs text-saas-navy-muted">Leave blank to keep the current password.</p>
            @endif
            @error('password')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-semibold text-saas-navy-muted">Confirm portal password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" {{ $method === 'POST' ? 'required' : '' }} class="mt-2 min-h-12 w-full rounded-md border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">
        </div>

        <div>
            <label for="profile_image" class="block text-sm font-semibold text-saas-navy-muted">Profile image</label>
            <input id="profile_image" name="profile_image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-provider-image-preview="provider-preview" class="mt-2 w-full rounded-md border border-saas-border bg-saas-bg px-4 py-4 text-sm file:mr-4 file:border-0 file:bg-saas-navy file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white">
            <p class="mt-2 text-xs text-saas-navy-muted">JPG, JPEG, PNG, or WEBP. Max 2 MB.</p>
            @error('profile_image')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div>
        <label for="description" class="block text-sm font-semibold text-saas-navy-muted">Description</label>
        <textarea id="description" name="description" rows="5" class="mt-2 w-full rounded-md border-saas-border-strong bg-white px-4 py-3 text-sm focus:border-saas-navy focus:ring-saas-navy">{{ old('description', $provider->description) }}</textarea>
        @error('description')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
    </div>

    <div id="provider-preview" class="{{ $provider->profile_image ? '' : 'hidden' }} overflow-hidden rounded-lg border border-saas-border bg-saas-bg">
        <img src="{{ $provider->profile_image ? $provider->profileImageUrl() : '' }}" alt="Provider image preview" class="h-64 w-full object-cover">
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-saas-border pt-6">
        <a href="{{ route('admin.providers.index') }}" class="rounded-md border border-saas-border-strong px-5 py-3 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Cancel</a>
        <button class="rounded-md border border-saas-navy bg-saas-navy px-5 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-saas-navy">{{ $button }}</button>
    </div>
</form>

<script>
document.querySelectorAll('[data-provider-image-preview]').forEach((input) => {
    input.addEventListener('change', () => {
        const preview = document.getElementById(input.dataset.providerImagePreview);
        const image = preview?.querySelector('img');
        const file = input.files?.[0];

        if (!preview || !image || !file) {
            return;
        }

        image.src = URL.createObjectURL(file);
        preview.classList.remove('hidden');
    });
});
</script>
