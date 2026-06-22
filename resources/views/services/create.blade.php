@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-2xl">
    <div class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Admin services</p>
        <h1 class="mt-3 text-4xl font-semibold tracking-tight text-neutral-950">Create Service</h1>
    </div>
    @include('services.form', [
        'action' => route('admin.services.store'),
        'method' => 'POST',
        'service' => new \App\Models\Service(),
        'providers' => $providers,
        'button' => 'Create service',
    ])
</div>
@endsection
