@extends('layouts.app')

@section('content')
<section class="mb-8">
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-neutral-950">Document Inspection</h1>
            <p class="mt-5 max-w-2xl leading-7 text-neutral-600">Review and verify uploaded documents for this booking.</p>
        </div>
        <a href="{{ route('admin.operators.bookings') }}" class="bg-neutral-950 hover:bg-neutral-800 text-white px-6 py-2 text-sm font-medium rounded-md transition">
            Back to Bookings
        </a>
    </div>
</section>

<section class="mb-8">
    <div class="grid gap-8 lg:grid-cols-3">
        <div>
            <h2 class="text-lg font-semibold text-neutral-950 mb-4">Booking Details</h2>
            <dl class="space-y-4">
                <div class="flex justify-between border-b border-neutral-100 pb-2">
                    <dt class="text-sm text-neutral-500">Tracking Code</dt>
                    <dd class="text-sm font-semibold text-neutral-950 font-mono">{{ $document->booking->tracking_code }}</dd>
                </div>
                <div class="flex justify-between border-b border-neutral-100 pb-2">
                    <dt class="text-sm text-neutral-500">Customer Name</dt>
                    <dd class="text-sm font-semibold text-neutral-950">{{ $document->booking->customer_name }}</dd>
                </div>
                <div class="flex justify-between border-b border-neutral-100 pb-2">
                    <dt class="text-sm text-neutral-500">WhatsApp</dt>
                    <dd class="text-sm font-semibold text-neutral-950">{{ $document->booking->whatsapp_number }}</dd>
                </div>
                <div class="flex justify-between border-b border-neutral-100 pb-2">
                    <dt class="text-sm text-neutral-500">Service</dt>
                    <dd class="text-sm font-semibold text-neutral-950">{{ $document->booking->service->name ?? 'Digital Cafe Online' }}</dd>
                </div>
                <div class="flex justify-between border-b border-neutral-100 pb-2">
                    <dt class="text-sm text-neutral-500">Amount</dt>
                    <dd class="text-sm font-semibold text-neutral-950">{{ $document->booking->total_amount !== null ? '₹'.number_format((float) $document->booking->total_amount, 2) : 'Charge pending confirmation' }}</dd>
                </div>
                <div class="flex justify-between border-b border-neutral-100 pb-2">
                    <dt class="text-sm text-neutral-500">Booking Status</dt>
                    <dd class="text-sm font-semibold 
                        @switch($document->booking->status)
                            @case('pending') text-yellow-700 @break
                            @case('approved') text-blue-700 @break
                            @case('in_progress') text-orange-700 @break
                            @case('needs_info') text-orange-700 @break
                            @case('completed') text-green-700 @break
                            @case('rejected') text-red-700 @break
                        @endswitch">{{ ucfirst(str_replace('_', ' ', $document->booking->status)) }}</dd>
                </div>
            </dl>
        </div>

        <div>
            <h2 class="text-lg font-semibold text-neutral-950 mb-4">Document Details</h2>
            <div class="border border-neutral-200 rounded-lg p-4 bg-neutral-50">
                <div class="flex items-center gap-4 mb-4">
                    <img src="{{ $document->url() }}" alt="{{ $document->original_name }}" class="w-24 h-24 object-cover rounded-lg border border-neutral-200">
                    <div>
                        <p class="text-sm font-medium text-neutral-950">{{ $document->document_label }}</h5>
                        <p class="text-xs text-neutral-500">{{ $document->original_name }}</p>
                        <p class="text-xs text-neutral-400">{{ $document->mime_type }}</p>
                        <p class="text-xs text-neutral-400">{{ number_format($document->file_size ?? 0 / 1024, 2) }} KB</p>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <h2 class="text-lg font-semibold text-neutral-950 mb-4">Verification</h2>
            <form method="POST" action="{{ route('admin.operators.documents.verify', $document) }}">
                @csrf
                @method('PATCH')

                <div class="space-y-4">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="is_verified" value="1" id="verified" 
                            @if(old('is_verified', $document->is_verified)) checked @endif
                            class="w-4 h-4 text-neutral-600 border-neutral-300 focus:ring-neutral-500">
                        <label for="verified" class="text-sm font-medium text-neutral-900 cursor-pointer">
                            Verified ✓
                        </label>
                    </div>
                    <div class="flex items-center gap-3">
                        <input type="radio" name="is_verified" value="0" id="rejected" 
                            @if(!old('is_verified', $document->is_verified)) checked @endif
                            class="w-4 h-4 text-neutral-600 border-neutral-300 focus:ring-neutral-500">
                        <label for="rejected" class="text-sm font-medium text-neutral-900 cursor-pointer">
                            Rejected ✗
                        </label>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-neutral-700 mb-1">Verification Note</label>
                        <textarea name="verification_note" rows="3" 
                            class="w-full px-3 py-2 border border-neutral-300 rounded-md focus:ring-2 focus:ring-neutral-950 focus:border-neutral-950 outline-none">{{ old('verification_note', $document->verification_note) }}</textarea>
                    </div>

                    <button type="submit"
                        class="bg-neutral-950 hover:bg-neutral-800 text-white font-medium py-2 px-6 rounded-md transition w-full">
                        Submit Verification
                    </button>
                </div>
            </form>

            @if($document->is_verified !== null)
                <div class="mt-6 p-4 rounded-lg border 
                    @if($document->is_verified) bg-green-50 border-green-200 text-green-800 @else bg-red-50 border-red-200 text-red-800 @endif">
                    <p class="text-sm font-semibold">{{ $document->is_verified ? 'Document Verified ✓' : 'Document Rejected ✗' }}</p>
                    @if($document->verification_note)
                        <p class="text-sm text-neutral-600 mt-1">{{ $document->verification_note }}</p>
                    @endif
                </div>
            @endif
        </div>
    </div>
</section>

@endsection