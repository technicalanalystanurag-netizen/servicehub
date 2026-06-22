@extends('layouts.app')

@section('content')
<section class="mx-auto max-w-4xl">
    <div class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Admin providers</p>
            <h1 class="mt-3 text-4xl font-semibold tracking-tight text-neutral-950">Edit Provider</h1>
            <p class="mt-4 max-w-2xl leading-7 text-neutral-600">Update provider details, status, specialization, or profile image.</p>
        </div>
        <a href="{{ route('admin.providers.show', $provider) }}" class="w-fit rounded-md border border-neutral-300 px-5 py-3 text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">View details</a>
    </div>

    @include('admin.providers.form', [
        'action' => route('admin.providers.update', $provider),
        'method' => 'PUT',
        'button' => 'Update provider',
    ])
</section>
@endsection
