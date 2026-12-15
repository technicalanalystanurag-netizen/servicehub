@extends('operator.layout')

@section('content')
<div class="max-w-4xl mx-auto">

    <!-- Task Header -->
    <div class="bg-white p-6 rounded-lg shadow border border-gray-200 mb-6">
        <div class="flex justify-between items-start mb-4">
            <div>
                <h2 class="text-xl font-bold text-gray-900">Task Details</h2>
                <p class="text-sm text-gray-500">Tracking Code: <span class="font-mono font-bold">{{ $booking->tracking_code }}</span></p>
            </div>
            <span class="px-3 py-1 inline-flex leading-tight rounded-full text-sm font-medium
                @switch($booking->status)
                    @case('pending') bg-yellow-100 text-yellow-700 border border-yellow-200 @break
                    @case('accepted') bg-blue-100 text-blue-700 border border-blue-200 @break
                    @case('in_progress') bg-orange-100 text-orange-700 border border-orange-200 @break
                    @case('needs_info') bg-orange-100 text-orange-700 border border-orange-200 @break
                    @case('completed') bg-green-100 text-green-700 border border-green-200 @break
                    @case('rejected') bg-red-100 text-red-700 border border-red-200 @break
                @endswitch
                border
            >
                {{ ucfirst($booking->status) }}
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Customer Name</p>
                <p class="text-gray-900">{{ $booking->customer_name }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">WhatsApp</p>
                <p class="text-gray-900">{{ $booking->whatsapp_number }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Service</p>
                <p class="text-gray-900">{{ $booking->service->name }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Amount</p>
                <p class="text-gray-900">{{ $booking->total_amount !== null ? '₹'.number_format((float) $booking->total_amount, 2) : 'Charge pending confirmation' }}</p>
            </div>
            @if($booking->customer_notes)
                <div class="md:col-span-2">
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Customer Notes</p>
                    <p class="text-gray-700 italic">{{ $booking->customer_notes }}</p>
                </div>
            @endif
        </div>
    </div>

    <!-- Status Update -->
    <div class="bg-white p-6 rounded-lg shadow border border-gray-200 mb-6">
        <h3 class="text-lg font-bold text-gray-900 mb-4">Update Task Status</h3>
        <form method="POST" action="{{ route('operator.tasks.status', $booking) }}" class="space-y-4">
            @csrf
            @method('PATCH')
            <div>
                <label for="operator_task_status" class="block text-sm font-medium text-gray-700 mb-2">New Status</label>
                <select id="operator_task_status" name="status"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none">
                    <option value="accepted" {{ $booking->status === 'accepted' ? 'selected' : '' }}>Accepted</option>
                    <option value="in_progress" {{ $booking->status === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="needs_info" {{ $booking->status === 'needs_info' ? 'selected' : '' }}>Needs Information</option>
                    <option value="completed" {{ $booking->status === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="rejected" {{ $booking->status === 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>
            <div>
                <label for="operator_task_remarks" class="block text-sm font-medium text-gray-700 mb-2">Remarks (Optional)</label>
                <textarea id="operator_task_remarks" name="operator_remarks" rows="3"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none">{{ old('operator_remarks') }}</textarea>
            </div>
            <button type="submit"
                class="bg-orange-500 hover:bg-orange-600 text-white font-medium py-2 px-6 rounded-md transition">
                Update Status
            </button>
        </form>
    </div>

    <!-- Documents -->
    @if($booking->documents->count() > 0)
        <div class="bg-white p-6 rounded-lg shadow border border-gray-200 mb-6">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Uploaded Documents</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($booking->documents as $doc)
                    <div class="border border-gray-200 rounded-lg p-3">
                        <p class="text-xs font-semibold text-gray-500 uppercase mb-1">{{ $doc->document_label }}</p>
                        <p class="text-sm text-gray-700">{{ $doc->original_name }}</p>
                        @if(str_starts_with($doc->mime_type, 'image/'))
                            <img src="{{ $doc->url() }}" class="mt-2 w-full h-24 object-cover rounded border" alt="Document">
                        @else
                            <div class="mt-2 w-full h-24 bg-gray-100 border rounded flex items-center justify-center">
                                <i class="fa-solid fa-file-pdf text-gray-400"></i>
                            </div>
                        @endif
                        <a href="{{ $doc->url() }}" target="_blank" class="mt-2 text-sm text-orange-500 hover:underline block">View</a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Proof Upload -->
    @if(in_array($booking->status, ['in_progress', 'needs_info']))
        <div class="bg-white p-6 rounded-lg shadow border border-gray-200">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Upload Completion Proof</h3>
            <form method="POST" action="{{ route('operator.tasks.proof', $booking) }}" enctype="multipart/form-data">
                @csrf
                @method('PATCH')
                <div>
                    <label for="operator_task_proof" class="block text-sm font-medium text-gray-700 mb-2">Upload Final Slip / Result PDF</label>
                    <input id="operator_task_proof" type="file" name="proof_image" accept=".jpg,.jpeg,.png,.pdf" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none">
                </div>
                <p class="text-xs text-gray-500">Once uploaded, admin will review and mark as completed.</p>
                <button type="submit"
                    class="mt-4 bg-orange-500 hover:bg-orange-600 text-white font-medium py-2 px-6 rounded-md transition">
                    Submit Proof
                </button>
            </form>
        </div>
    @endif

    <a href="{{ route('operator.dashboard') }}" class="text-sm text-gray-500 hover:underline mt-4 inline-block">← Back to Dashboard</a>
</div>
@endsection
