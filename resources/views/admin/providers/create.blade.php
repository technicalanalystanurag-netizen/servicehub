@extends('layouts.app')

@section('content')
<section class="mx-auto max-w-4xl">
    <div class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Admin providers</p>
        <h1 class="mt-3 text-4xl font-semibold tracking-tight text-neutral-950">Create Provider</h1>
        <p class="mt-4 max-w-2xl leading-7 text-neutral-600">Add a worker or company that can be assigned to services and bookings.</p>
    </div>

    @include('admin.providers.form', [
        'action' => route('admin.providers.store'),
        'method' => 'POST',
        'button' => 'Create provider',
    ])
</section>
@endsection
