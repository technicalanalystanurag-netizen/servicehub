@extends('layouts.app')

@section('content')
<section class="mx-auto max-w-4xl">
    <div class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Admin users</p>
            <h1 class="mt-3 text-4xl font-semibold tracking-tight text-neutral-950">Edit User</h1>
            <p class="mt-4 max-w-2xl leading-7 text-neutral-600">Update account details, reset the password, or change role permissions.</p>
        </div>
        <a href="{{ route('admin.users.show', $user) }}" class="w-fit rounded-md border border-neutral-300 px-5 py-3 text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">View details</a>
    </div>

    @include('admin.users.form', [
        'action' => route('admin.users.update', $user),
        'method' => 'PUT',
        'button' => 'Update user',
    ])
</section>
@endsection
