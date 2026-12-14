@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-saas-navy">Pending Operator Approvals</h1>
        <p class="text-saas-navy-muted">Review and approve new operator applications</p>
    </div>

    @if($pending->count() > 0)
        <div class="border border-saas-border bg-white rounded-lg shadow-sm overflow-x-auto">
            <table class="min-w-full divide-y divide-saas-border">
                <thead class="bg-saas-bg">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-saas-navy-muted uppercase">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-saas-navy-muted uppercase">Email</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-saas-navy-muted uppercase">Phone</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-saas-navy-muted uppercase">Specialization</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-saas-navy-muted uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-saas-border">
                    @foreach($pending as $operator)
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
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <form method="POST" action="{{ route('admin.operators.approve', $operator) }}" class="inline-block mr-2">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                        class="bg-saas-navy hover:bg-saas-navy-light text-white px-3 py-1.5 text-xs font-medium rounded-md transition">
                                        Approve
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.operators.reject', $operator) }}" class="inline-block">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                    class="bg-saas-navy hover:bg-saas-navy-light text-white px-3 py-1.5 text-xs font-medium rounded-md transition">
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
        <div class="bg-saas-bg border border-saas-border rounded-lg p-8 text-center">
            <i class="fa-solid fa-check-circle text-green-400 text-4xl mb-3"></i>
            <p class="text-saas-navy-muted">No pending operator approvals.</p>
        </div>
    @endif

    <a href="{{ route('admin.operators.index') }}" class="mt-6 inline-block text-saas-navy-muted hover:text-saas-navy text-sm font-medium">
        ← Back to All Operators
    </a>
</div>
@endsection
