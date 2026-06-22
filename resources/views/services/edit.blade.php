@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-2xl">
    <div class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-neutral-500">Admin services</p>
        <h1 class="mt-3 text-4xl font-semibold tracking-tight text-neutral-950">Edit Service</h1>
    </div>

    @if($service->images->isNotEmpty())
        <section class="mb-8 border border-neutral-200 bg-white p-6 shadow-sm">
            <div class="mb-5">
                <h2 class="text-xl font-semibold">Current images</h2>
                <p class="mt-1 text-sm text-neutral-500">First image is used as the cover. Adjust sort order and save to reorder.</p>
            </div>
            <form method="POST" action="{{ route('admin.services.images.reorder', $service) }}" class="space-y-4">
                @csrf
                @method('PATCH')
                @foreach($service->images as $image)
                    <div class="grid gap-4 border border-neutral-200 p-3 sm:grid-cols-[96px_1fr_120px] sm:items-center">
                        <img src="{{ $image->url() }}" alt="Service image" class="h-24 w-24 object-cover">
                        <div>
                            <p class="text-sm font-semibold text-neutral-950">{{ $loop->first ? 'Cover image' : 'Gallery image' }}</p>
                            <p class="mt-1 text-xs text-neutral-500">Lower sort order appears first.</p>
                        </div>
                        <input type="number" min="0" name="sort_orders[{{ $image->id }}]" value="{{ $image->sort_order }}" class="w-full border-neutral-300 text-sm focus:border-neutral-950 focus:ring-neutral-950">
                    </div>
                @endforeach
                <button class="border border-neutral-950 bg-neutral-950 px-4 py-2 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Save image order</button>
            </form>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach($service->images as $image)
                    <form method="POST" action="{{ route('admin.services.images.destroy', [$service, $image]) }}" data-confirm-delete data-confirm-title="Delete service image?" data-confirm-message="Delete this service image? This action cannot be undone.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full border border-red-200 px-4 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50">Delete {{ $loop->first ? 'cover' : 'gallery' }} image #{{ $loop->iteration }}</button>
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
