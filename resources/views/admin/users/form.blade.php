<form method="POST" action="{{ $action }}" class="space-y-6 rounded-lg border border-neutral-200 bg-white p-6 shadow-sm sm:p-8">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="grid gap-5 md:grid-cols-2">
        <div>
            <label for="name" class="block text-sm font-semibold text-neutral-700">Name</label>
            <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="mt-2 min-h-12 w-full rounded-md border-neutral-300 px-4 text-sm focus:border-neutral-950 focus:ring-neutral-950">
            @error('name')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-semibold text-neutral-700">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="mt-2 min-h-12 w-full rounded-md border-neutral-300 px-4 text-sm focus:border-neutral-950 focus:ring-neutral-950">
            @error('email')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-neutral-700">Password</label>
            <input id="password" name="password" type="password" {{ $method === 'POST' ? 'required' : '' }} class="mt-2 min-h-12 w-full rounded-md border-neutral-300 px-4 text-sm focus:border-neutral-950 focus:ring-neutral-950">
            @if($method !== 'POST')
                <p class="mt-2 text-xs text-neutral-500">Leave blank to keep the current password.</p>
            @endif
            @error('password')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-semibold text-neutral-700">Confirm Password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" {{ $method === 'POST' ? 'required' : '' }} class="mt-2 min-h-12 w-full rounded-md border-neutral-300 px-4 text-sm focus:border-neutral-950 focus:ring-neutral-950">
        </div>

        <div>
            <label for="role" class="block text-sm font-semibold text-neutral-700">Role</label>
            <select id="role" name="role" required class="mt-2 min-h-12 w-full rounded-md border-neutral-300 px-4 text-sm focus:border-neutral-950 focus:ring-neutral-950">
                @foreach($roles as $role)
                    <option value="{{ $role }}" @selected(old('role', $user->role) === $role)>{{ ucfirst($role) }}</option>
                @endforeach
            </select>
            @error('role')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="flex flex-wrap justify-end gap-3 border-t border-neutral-200 pt-6">
        <a href="{{ route('admin.users.index') }}" class="rounded-md border border-neutral-300 px-5 py-3 text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">Cancel</a>
        <button class="rounded-md border border-neutral-950 bg-neutral-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">{{ $button }}</button>
    </div>
</form>
