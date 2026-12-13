@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-neutral-950">Pending Operator Approvals</h1>
        <p class="text-neutral-500">Review and approve new operator applications</p>
    </div>

    @if($pending->count() > 0)
        <div class="border border-neutral-200 bg-white rounded-lg shadow-sm overflow-x-auto">
            <table class="min-w-full divide-y divide-neutral-200">
                <thead class="bg-neutral-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-neutral-500 uppercase">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-neutral-500 uppercase">Email</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-neutral-500 uppercase">Phone</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-neutral-500 uppercase">Specialization</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-neutral-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-neutral-200">
                    @foreach($pending as $operator)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-neutral-950">{{ $operator->name }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-neutral-500">{{ $operator->email }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-neutral-500">{{ $operator->phone ?? '-' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-neutral-500">{{ ucfirst($operator->specialization ?? 'general') }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <form method="POST" action="{{ route('admin.operators.approve', $operator) }}" class="inline-block mr-2">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                        class="bg-neutral-950 hover:bg-neutral-800 text-white px-3 py-1.5 text-xs font-medium rounded-md transition">
                                        Approve
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.operators.reject', $operator) }}" class="inline-block">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                        class="bg-red-500 hover:bg-red-600 text-white px-3 py-1.5 text-xs font-medium rounded-md transition">
                                        Reject
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="bg-neutral-50 border border-neutral-200 rounded-lg p-8 text-center">
            <i class="fa-solid fa-check-circle text-green-400 text-4xl mb-3"></i>
            <p class="text-neutral-500">No pending operator approvals.</p>
        </div>
    @endif

    <a href="{{ route('admin.operators.index') }}" class="mt-6 inline-block text-neutral-600 hover:text-neutral-900 text-sm font-medium">
        ← Back to All Operators
    </a>
</div>
@endsection
