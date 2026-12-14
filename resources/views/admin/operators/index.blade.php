@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-saas-navy">Operator Management</h1>
        <a href="{{ route('admin.operators.pending') }}" class="bg-saas-navy hover:bg-saas-navy-light text-white px-4 py-2 text-sm font-medium rounded-md transition">
            Pending Approvals
        </a>
    </div>

    <div class="border border-saas-border bg-white rounded-lg shadow-sm overflow-x-auto">
        <table class="min-w-full divide-y divide-saas-border">
            <thead class="bg-saas-bg">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-saas-navy-muted uppercase">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-saas-navy-muted uppercase">Email</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-saas-navy-muted uppercase">Phone</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-saas-navy-muted uppercase">Specialization</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-saas-navy-muted uppercase">Status</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-saas-navy-muted uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-saas-border">
                @forelse($operators as $operator)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-saas-navy">{{ $operator->name }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-saas-navy-muted">{{ $operator->email }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-saas-navy-muted">{{ $operator->phone ?? '-' }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-saas-navy-muted">{{ ucfirst($operator->specialization ?? 'general') }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($operator->is_approved && $operator->is_active)
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                    Active
                                </span>
                            @elseif($operator->is_approved && !$operator->is_active)
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                    Inactive
                                </span>
                            @else
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                    Not Approved
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <form method="POST" action="{{ route('admin.operators.toggle', $operator) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                    class="text-xs {{ $operator->is_active ? 'text-red-600' : 'text-green-600' }} hover:underline">
                                    {{ $operator->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-saas-navy-muted">No operators found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $operators->links() }}
</div>
@endsection