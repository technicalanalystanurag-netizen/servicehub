@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-4xl">
    <div class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-navy-muted">Admin services</p>
            <h1 class="mt-3 text-4xl font-semibold tracking-tight text-saas-navy">Edit Service</h1>
            <p class="mt-4 max-w-2xl leading-7 text-saas-slate">Update service details, pricing, service area, and service availability.</p>
        </div>
        <a href="{{ route('admin.services.index') }}" class="w-fit rounded-md border border-saas-border-strong px-5 py-3 text-sm font-bold text-saas-navy transition hover:border-saas-navy">Back to services</a>
    </div>

    @if($service->images->isNotEmpty())
        <section class="mb-8 border border-saas-border rounded-lg shadow-sm">
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-saas-navy">Current images</h2>
                    <p class="mt-1 text-sm text-saas-navy-muted">First image is used as the cover. Adjust sort order and save to reorder.</p>
                </div>
                <a href="{{ route('admin.services.create') }}" class="border border-saas-border-strong rounded-md px-3 py-2 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Add image</a>
            </div>
            <form method="POST" action="{{ route('admin.services.images.reorder', $service) }}" class="space-y-4">
                @csrf
                @method('PATCH')
                @foreach($service->images as $image)
                    <div class="grid gap-4 border border-saas-border rounded-lg p-3 sm:grid-cols-[96px_1fr_120px] sm:items-center">
                        <img src="{{ $image->url() }}" alt="Service image" class="h-24 w-24 object-cover">
                        <div>
                            <p class="text-sm font-medium text-saas-navy">{{ $loop->first ? 'Cover image' : 'Gallery image' }}</p>
                            <p class="mt-1 text-xs text-saas-navy-muted">Lower sort order appears first.</p>
                        </div>
                        <input type="number" min="0" name="sort_orders[{{ $image->id }}]" value="{{ $image->sort_order }}" class="w-full border border-saas-border-strong bg-white text-sm focus:border-saas-navy focus:ring-saas-navy">
                    </div>
                @endforeach
                <button class="border border-saas-navy bg-saas-navy px-4 py-2 text-sm font-semibold text-white transition hover:bg-white hover:text-saas-navy">Save image order</button>
            </form>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach($service->images as $image)
                    <form method="POST" action="{{ route('admin.services.images.destroy', $service, $image) }}" data-confirm-delete data-confirm-title="Delete service image?" data-confirm-message="Delete this service image? This action cannot be undone.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full border border-red-700 px-4 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-50">Delete {{ $loop->first ? 'cover' : 'gallery' }} image #{{ $loop->iteration }}</button>
                    </form>
                @endforeach
            </div>
        </section>
    @endif

    @include('services.form', [
        'action' => route('admin.services.update', $service),
        'method' => 'PUT',
        'service' => $service,
        'providers' => $providers,
        'button' => 'Update service',
    ])
</div>
@endsection