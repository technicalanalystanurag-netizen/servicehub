@extends('operator.layout')

@section('content')
<div class="bg-white rounded-lg shadow border border-gray-200 overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
        <h2 class="text-lg font-bold text-gray-900">Available Tasks</h2>
        <p class="text-sm text-gray-500">{{ $unassigned->total() }} unassigned bookings</p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left font-medium text-gray-700">Tracking Code</th>
                    <th class="px-6 py-3 text-left font-medium text-gray-700">Customer</th>
                    <th class="px-6 py-3 text-left font-medium text-gray-700">WhatsApp</th>
                    <th class="px-6 py-3 text-left font-medium text-gray-700">Service</th>
                    <th class="px-6 py-3 text-left font-medium text-gray-700">Amount</th>
                    <th class="px-6 py-3 text-left font-medium text-gray-700">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse($unassigned as $booking)
                    <tr data-tracking-code="{{ $booking->tracking_code }}">
                        <td class="px-6 py-4 font-mono text-sm">{{ $booking->tracking_code }}</td>
                        <td class="px-6 py-4">{{ $booking->customer_name }}</td>
                        <td class="px-6 py-4">{{ $booking->whatsapp_number }}</td>
                        <td class="px-6 py-4">{{ $booking->service->name }}</td>
                        <td class="px-6 py-4">{{ $booking->total_amount !== null ? '₹'.number_format((float) $booking->total_amount, 2) : 'Charge pending confirmation' }}</td>
                        <td class="px-6 py-4">
                            <form method="POST" action="{{ route('operator.tasks.assign', $booking) }}" class="inline">
                                @csrf
                                <button type="submit"
                                    class="bg-orange-500 hover:bg-orange-600 text-white text-xs font-medium py-1.5 px-3 rounded-md transition">
                                    Assign to Me
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                            No unassigned tasks available.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $unassigned->links() }}
</div>
@endsection
