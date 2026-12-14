<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-6 rounded-lg border border-saas-border bg-white p-6 shadow-sm sm:p-8">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="grid gap-5 md:grid-cols-2">
        <div>
            <label for="name" class="block text-sm font-semibold text-saas-navy-muted">Name</label>
            <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="mt-2 min-h-12 w-full rounded-md border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">
            @error('name')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-semibold text-saas-navy-muted">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="mt-2 min-h-12 w-full rounded-md border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">
            @error('email')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-saas-navy-muted">Password</label>
            <input id="password" name="password" type="password" {{ $method === 'POST' ? 'required' : '' }} class="mt-2 min-h-12 w-full rounded-md border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">
            @if($method !== 'POST')
                <p class="mt-2 text-xs text-saas-navy-muted">Leave blank to keep the current password.</p>
            @endif
            @error('password')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-semibold text-saas-navy-muted">Confirm Portal Password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" {{ $method === 'POST' ? 'required' : '' }} class="mt-2 min-h-12 w-full rounded-md border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">
        </div>

        <div>
            <label for="role" class="block text-sm font-semibold text-saas-navy-muted">Role</label>
            <select id="role" name="role" required class="mt-2 min-h-12 w-full rounded-md border-saas-border-strong bg-white px-4 text-sm focus:border-saas-navy focus:ring-saas-navy">
                @foreach($roles as $role)
                    <option value="{{ $role }}" @selected(old('role', $user->role) === $role)>{{ ucfirst($role) }}</option>
                @endforeach
            </select>
            @error('role')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="flex flex-wrap justify-end gap-3 border-t border-saas-border pt-6">
        <a href="{{ route('admin.users.index') }}" class="rounded-md border border-saas-border-strong px-5 py-3 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Cancel</a>
        <button class="rounded-md border border-saas-navy bg-saas-navy px-5 py-3 text-sm font-bold text-white transition hover:bg-white hover:text-saas-navy">{{ $button }}</button>
    </div>
</form>
