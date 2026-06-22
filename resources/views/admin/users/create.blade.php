@extends('layouts.app')

@section('content')
<section class="mx-auto max-w-4xl">
    <div class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Admin users</p>
        <h1 class="mt-3 text-4xl font-semibold tracking-tight text-neutral-950">Create User</h1>
        <p class="mt-4 max-w-2xl leading-7 text-neutral-600">Add an admin or user account with secure password hashing and role-based access.</p>
    </div>

    @include('admin.users.form', [
        'action' => route('admin.users.store'),
        'method' => 'POST',
        'button' => 'Create user',
    ])
</section>
@endsection
