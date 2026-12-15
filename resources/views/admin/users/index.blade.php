@extends('layouts.app')

@section('content')
@php
    // Resolve guards explicitly: the default guard changes while a provider is
    // authenticated, so auth()->user() must not be assumed to be a web user.
    $webUser = auth()->guard('web')->user();
@endphp

<div class="mx-auto max-w-7xl space-y-8">
    <header class="flex flex-col gap-5 border-b-2 border-ink/10 pb-6 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="font-hand text-xs font-bold uppercase tracking-[0.24em] text-saas-navy">Admin users</p>
            <h1 class="mt-2 text-4xl font-semibold tracking-tight text-saas-navy sm:text-5xl">Users Management</h1>
            <p class="mt-3 max-w-2xl text-base leading-7 text-saas-slate">Create accounts, assign roles, inspect booking history, and manage access across Digital Cafe Online.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="w-fit rounded-md border border-saas-navy bg-saas-navy px-5 py-2.5 text-sm font-bold text-white transition hover:bg-white hover:text-saas-navy">Add User</a>
    </header>

    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-6 rounded-lg border border-saas-border bg-white p-5 shadow-sm">
        <div class="grid gap-3 lg:grid-cols-[1fr_220px_auto_auto]">
            <input name="q" value="{{ $search }}" placeholder="Search name or email" class="min-h-11 border-saas-border-strong text-sm focus:border-saas-navy focus:ring-saas-navy">
            <div class="flex flex-col gap-1">
                <label for="role" class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Role</label>
                <select id="role" name="role" class="min-h-11 border-saas-border-strong text-sm focus:border-saas-navy focus:ring-saas-navy">
                    <option value="">All roles</option>
                    <option value="admin" @selected($role === 'admin')>Admin</option>
                    <option value="user" @selected($role === 'user')>User</option>
                </select>
            </div>
            <button class="rounded-md border border-saas-navy bg-saas-navy px-5 py-2.5 text-sm font-bold text-white transition hover:bg-white hover:text-saas-navy">Filter</button>
            @if($search || $role)
                <a href="{{ route('admin.users.index') }}" class="rounded-md border border-saas-border-strong px-5 py-2.5 text-center text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Clear</a>
            @endif
        </div>
    </form>

    <div class="overflow-x-auto rounded-lg border border-saas-border bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-saas-bg">
                <tr class="font-hand text-xs uppercase tracking-wider text-saas-navy-muted">
                    <th scope="col" class="px-5 py-3">Avatar</th>
                    <th scope="col" class="px-5 py-3">Name</th>
                    <th scope="col" class="px-5 py-3">Email</th>
                    <th scope="col" class="px-5 py-3">Role</th>
                    <th scope="col" class="px-5 py-3">Total Bookings</th>
                    <th scope="col" class="px-5 py-3">Created Date</th>
                    <th scope="col" class="px-5 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-saas-border">
                @forelse($users as $user)
                    <tr class="align-top hover:bg-saas-bg">
                        <td class="whitespace-nowrap px-5 py-4">
                            <a href="{{ route('admin.users.show', $user) }}" class="font-semibold text-saas-navy underline-offset-4 hover:text-saas-navy hover:underline">{{ $user->name }}</a>
                            <p class="mt-1 text-xs text-saas-navy-muted">{{ $user->email }}</p>
                        </td>
                        <td class="px-5 py-4 text-saas-navy-muted">{{ $user->role }}</td>
                        <td class="px-5 py-4 text-saas-navy-muted">{{ $user->bookings_count }}</td>
                        <td class="px-5 py-4 text-saas-navy-muted">{{ $user->created_at?->format('d M Y') }}</td>
                        <td class="px-5 py-4">
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('admin.users.show', $user) }}" class="rounded-md border border-saas-border-strong px-3 py-2 text-xs font-semibold text-saas-navy transition hover:border-saas-navy">View</a>
                                <a href="{{ route('admin.users.edit', $user) }}" class="rounded-md border border-saas-navy bg-saas-navy px-3 py-2 text-xs font-semibold text-white transition hover:bg-white hover:text-saas-navy">Edit</a>
                                @if(! $user->is($webUser))
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm-delete data-confirm-title="Delete user?" data-confirm-message="Delete {{ $user->name }}? This will remove the account from Digital Cafe Online.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="border border-red-700 px-3 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-50">Delete</button>
                                    </form>
                                @else
                                    <span class="px-3 py-2 text-xs text-saas-navy-muted">Current user</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-saas-navy-muted">No users found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">{{ $users->links() }}</div>
    </div>
@endsection