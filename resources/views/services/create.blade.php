@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-4xl">
    <div class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-navy-muted">Admin services</p>
            <h1 class="mt-3 text-4xl font-semibold tracking-tight text-saas-navy">Create Service</h1>
            <p class="mt-4 max-w-2xl leading-7 text-saas-slate">Add a service that providers can offer to customers.</p>
        </div>
        <a href="{{ route('admin.services.index') }}" class="w-fit rounded-md border border-saas-border-strong px-5 py-3 text-sm font-bold text-saas-navy transition hover:border-saas-navy">Back to services</a>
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