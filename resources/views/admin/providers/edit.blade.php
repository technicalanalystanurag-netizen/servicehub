@extends('layouts.app')

@section('content')
<section class="mx-auto max-w-4xl">
    <div class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-navy-muted">Admin providers</p>
            <h1 class="mt-3 text-4xl font-semibold tracking-tight text-saas-navy">Edit Provider</h1>
            <p class="mt-4 max-w-2xl leading-7 text-saas-slate">Update provider details, status, specialization, or profile image.</p>
        </div>
        <a href="{{ route('admin.providers.show', $provider) }}" class="w-fit rounded-md border border-saas-border-strong px-5 py-3 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">View details</a>
    </div>

    @include('admin.providers.form', [
        'action' => route('admin.providers.update', $provider),
        'method' => 'PUT',
        'button' => 'Update provider',
    ])
</section>
@endsection
