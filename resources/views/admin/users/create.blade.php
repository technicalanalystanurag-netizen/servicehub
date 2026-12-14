@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-4xl">
    <div class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-navy-muted">Admin users</p>
            <h1 class="mt-3 text-4xl font-semibold tracking-tight text-saas-navy">Create User</h1>
            <p class="mt-4 max-w-2xl leading-7 text-saas-slate">Add an admin or user account with secure password hashing and role-based access.</p>
        </div>
        <a href="{{ route('admin.users.index') }}" class="w-fit rounded-md border border-saas-navy bg-saas-navy px-5 py-2.5 text-sm font-bold text-white transition hover:bg-white hover:text-saas-navy">Back to users</a>
    </div>

    @include('admin.users.form', [
        'action' => route('admin.users.store'),
        'method' => 'POST',
        'button' => 'Create user',
    ])
</section>
@endsection