@extends('layouts.app')

@section('content')
<section class="mb-8">
    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Admin users</p>
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-neutral-950">Users Management</h1>
            <p class="mt-5 max-w-2xl leading-7 text-neutral-600">Create accounts, assign roles, inspect booking history, and manage access across Digital Cafe Online.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="w-fit rounded-md border border-neutral-950 bg-neutral-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Add User</a>
    </div>
</section>

<form method="GET" action="{{ route('admin.users.index') }}" class="mb-6 rounded-lg border border-neutral-200 bg-white p-5 shadow-sm">
    <div class="grid gap-3 lg:grid-cols-[1fr_220px_auto_auto]">
        <input name="q" value="{{ $search }}" placeholder="Search name or email" class="min-h-11 border-neutral-300 text-sm focus:border-neutral-950 focus:ring-neutral-950">
        <select name="role" class="min-h-11 border-neutral-300 text-sm focus:border-neutral-950 focus:ring-neutral-950">
            <option value="">All roles</option>
            <option value="admin" @selected($role === 'admin')>Admin</option>
            <option value="user" @selected($role === 'user')>User</option>
        </select>
        <button class="rounded-md border border-neutral-950 bg-neutral-950 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Filter</button>
        @if($search || $role)
            <a href="{{ route('admin.users.index') }}" class="rounded-md border border-neutral-300 px-5 py-2.5 text-center text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">Clear</a>
        @endif
    </div>
</form>

<div class="overflow-x-auto rounded-lg border border-neutral-200 bg-white shadow-sm">
    <table class="min-w-full text-sm">
        <thead>
            <tr class="border-b border-neutral-200 bg-neutral-50 text-left text-xs font-semibold uppercase tracking-[0.16em] text-neutral-500">
                <th class="px-5 py-4">Avatar</th>
                <th class="px-5 py-4">Name</th>
                <th class="px-5 py-4">Email</th>
                <th class="px-5 py-4">Role</th>
                <th class="px-5 py-4">Total Bookings</th>
                <th class="px-5 py-4">Created Date</th>
                <th class="px-5 py-4">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-neutral-200">
            @forelse($users as $user)
                <tr class="hover:bg-neutral-50">
                    <td class="px-5 py-4"><x-avatar :user="$user" size="h-9 w-9" /></td>
                    <td class="px-5 py-4 font-semibold text-neutral-950">{{ $user->name }}</td>
                    <td class="px-5 py-4 text-neutral-600">{{ $user->email }}</td>
                    <td class="px-5 py-4"><span class="border border-neutral-200 px-2 py-1 text-xs font-semibold uppercase tracking-wide">{{ $user->role }}</span></td>
                    <td class="px-5 py-4">
                        <a href="{{ route('admin.users.bookings', $user) }}" class="{{ $user->bookings_count ? 'font-semibold text-neutral-950 underline decoration-neutral-300 underline-offset-4 hover:decoration-neutral-950' : 'text-neutral-400 hover:text-neutral-950' }}">
                            {{ $user->bookings_count }}
                        </a>
                    </td>
                    <td class="px-5 py-4 text-neutral-600">{{ $user->created_at->format('M d, Y') }}</td>
                    <td class="px-5 py-4">
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('admin.users.show', $user) }}" class="rounded-md border border-neutral-300 px-3 py-2 text-xs font-semibold text-neutral-950 transition hover:border-neutral-950">View</a>
                            <a href="{{ route('admin.users.edit', $user) }}" class="rounded-md border border-neutral-950 bg-neutral-950 px-3 py-2 text-xs font-semibold text-white transition hover:bg-white hover:text-neutral-950">Edit</a>
                            @if(! $user->is(auth()->user()))
                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm-delete data-confirm-title="Delete user?" data-confirm-message="Delete {{ $user->name }}? This will remove the account from Digital Cafe Online.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-md border border-red-700 px-3 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-50">Delete</button>
                                </form>
                            @else
                                <span class="px-3 py-2 text-xs text-neutral-400">Current user</span>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-5 py-12 text-center text-neutral-500">No users found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $users->links() }}</div>
@endsection
