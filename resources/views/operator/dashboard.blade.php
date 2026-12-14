@extends('operator.layout')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-saas-surface p-6 rounded-lg-xl shadow-sm border border-saas-border">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-saas-slate">Assigned Tasks</p>
                <h3 class="text-2xl font-bold text-saas-navy">{{ $stats['assigned'] }}</h3>
            </div>
            <div class="bg-saas-orange/10 text-saas-orange-text p-3 rounded-lg-xl">
                <i class="fa-solid fa-clipboard-list text-xl"></i>
            </div>
        </div>
    </div>

    <div class="bg-saas-surface p-6 rounded-lg-xl shadow-sm border border-saas-border">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-saas-slate">In Progress</p>
                <h3 class="text-2xl font-bold text-saas-navy">{{ $stats['in_progress'] }}</h3>
            </div>
            <div class="bg-saas-warning/10 text-saas-warning p-3 rounded-lg-xl">
                <i class="fa-solid fa-hourglass-half text-xl"></i>
            </div>
        </div>
    </div>

    <div class="bg-saas-surface p-6 rounded-lg-xl shadow-sm border border-saas-border">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-saas-slate">Needs Info</p>
                <h3 class="text-2xl font-bold text-saas-navy">{{ $stats['pending'] }}</h3>
            </div>
            <div class="bg-saas-orange/10 text-saas-orange-text p-3 rounded-lg-xl">
                <i class="fa-solid fa-circle-info text-xl"></i>
            </div>
        </div>
    </div>

    <div class="bg-saas-surface p-6 rounded-lg-xl shadow-sm border border-saas-border">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-saas-slate">Completed Today</p>
                <h3 class="text-2xl font-bold text-saas-navy">{{ $stats['completed_today'] }}</h3>
            </div>
            <div class="bg-saas-success/10 text-saas-success p-3 rounded-lg-xl">
                <i class="fa-solid fa-check-circle text-xl"></i>
            </div>
        </div>
    </div>
</div>

{{-- Document Replacements Pending Review --}}
@if(isset($pendingReplacements) && $pendingReplacements->count() > 0)
<div class="bg-saas-surface rounded-lg-xl shadow-sm border border-saas-border overflow-hidden mb-8">
    <div class="px-6 py-4 border-b border-saas-border flex justify-between items-center">
        <h2 class="text-lg font-bold text-saas-navy flex items-center gap-2">
            <svg class="w-5 h-5 text-saas-warning" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 014.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
            </svg>
            Document Replacements Pending Review
        </h2>
        <span class="bg-saas-warning/10 text-saas-warning px-3 py-1 rounded-lg-full text-sm font-bold">{{ $pendingReplacements->count() }}</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-saas-bg">
                <tr>
                    <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Tracking Code</th>
                    <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Customer</th>
                    <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Service</th>
                    <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Document</th>
                    <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Status</th>
                    <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Submitted</th>
                    <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @foreach($pendingReplacements as $replacement)
                    <tr>
                        <td class="px-6 py-4 font-mono text-sm">{{ $replacement->booking->tracking_code }}</td>
                        <td class="px-6 py-4">{{ $replacement->booking->customer_name }}</td>
                        <td class="px-6 py-4">{{ $replacement->booking->service->name }}</td>
                        <td class="px-6 py-4">{{ $replacement->originalDocument->document_label ?? 'Document' }}</td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-1 inline-flex leading-tight rounded-lg-full 
                                @switch($replacement->status)
                                    @case('staged') bg-saas-warning/10 text-saas-warning @break
                                    @case('under_review') bg-saas-orange/10 text-saas-orange-text @break
                                    @default bg-saas-bg text-saas-navy-muted @break
                                @endswitch
                            ">
                                {{ ucfirst(str_replace('_', ' ', $replacement->status)) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-saas-slate">{{ $replacement->created_at->format('d M Y, h:i A') }}</td>
                        <td class="px-6 py-4">
                            <a href="{{ route('operator.task', $replacement->booking) }}" class="text-saas-orange-text hover:underline text-sm font-medium">Review</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="bg-saas-surface rounded-lg-xl shadow-sm border border-saas-border overflow-hidden">
    <div class="px-6 py-4 border-b border-saas-border flex justify-between items-center">
        <h2 class="text-lg font-bold text-saas-navy">Recent Tasks</h2>
        <a href="{{ route('operator.tasks') }}" class="text-sm text-saas-orange-text hover:underline font-medium">View All Available</a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-saas-bg">
                <tr>
                    <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Tracking Code</th>
                    <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Customer</th>
                    <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Service</th>
                    <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Status</th>
                    <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse($recentTasks as $task)
                    @php
                        $statusClass = match($task->status) {
                            'pending' => 'bg-saas-warning/10 text-saas-warning',
                            'accepted' => 'bg-saas-orange/10 text-saas-orange-text',
                            'in_progress' => 'bg-saas-orange/10 text-saas-orange-text',
                            'needs_info' => 'bg-saas-orange/10 text-saas-orange-text',
                            'completed' => 'bg-saas-success/10 text-saas-success',
                            'rejected' => 'bg-saas-danger/10 text-saas-danger',
                            default => 'bg-saas-bg text-saas-navy-muted',
                        };
                    @endphp
                    <tr>
                        <td class="px-6 py-4 font-mono text-sm">{{ $task->booking->tracking_code }}</td>
                        <td class="px-6 py-4">{{ $task->booking->customer_name }}</td>
                        <td class="px-6 py-4">{{ $task->booking->service->name }}</td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-1 inline-flex leading-tight rounded-lg-full {{ $statusClass }}">
                                {{ ucfirst($task->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <a href="{{ route('operator.task', $task->booking) }}" class="text-saas-orange-text hover:underline text-sm font-medium">View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-saas-slate">
                            No recent tasks found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
