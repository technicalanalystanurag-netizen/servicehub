@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl space-y-8">
    <header class="flex flex-col gap-5 border-b-2 border-ink/10 pb-6 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="font-hand text-xs font-bold uppercase tracking-[0.24em] text-terracotta">Operator Desk</p>
            <h1 class="mt-2 text-4xl font-semibold tracking-tight text-ink sm:text-5xl">Operator Verification &amp; Activity</h1>
            <p class="mt-3 max-w-2xl text-base leading-7 text-ink-light">Approve applications, manage suspensions, and monitor workload derived from real assignment records.</p>
        </div>
        <a href="{{ route('admin.requests') }}" class="inline-flex w-fit items-center justify-center border-2 border-ink bg-parchment-100 px-5 py-2.5 font-hand text-sm font-bold text-ink transition hover:bg-parchment-200">Incoming Requests</a>
    </header>

    @include('admin.workspace._notices')

    <section aria-label="Operator metrics" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Total Operators</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-ink">{{ number_format($stats['total']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">All registered accounts</p>
        </div>
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Approved &amp; Active</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-forest">{{ number_format($stats['approved']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">Available for assignment</p>
        </div>
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Pending Verification</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-terracotta">{{ number_format($stats['pending']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">Awaiting a decision</p>
        </div>
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Suspended</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-ink">{{ number_format($stats['suspended']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">Approved but deactivated</p>
        </div>
    </section>

    <section class="border-2 border-ink bg-white shadow-ink-sm" aria-labelledby="verification-heading">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-ink/10 px-5 py-4">
            <div>
                <h2 id="verification-heading" class="font-hand text-lg font-bold text-ink">Verification Queue</h2>
                <p class="mt-1 text-xs text-ink-muted">Approve or reject with a recorded reason. Decisions are audit-logged.</p>
            </div>
            <span class="rounded-full bg-parchment-100 px-3 py-1 text-xs font-semibold text-ink-light ring-1 ring-ink/10">{{ $verificationQueue->count() }} waiting</span>
        </div>
        @if($verificationQueue->isEmpty())
            <p class="px-5 py-12 text-center text-sm text-ink-muted">No operator applications are waiting for verification.</p>
        @else
            <ul class="divide-y divide-ink/5">
                @foreach($verificationQueue as $operator)
                    <li class="px-5 py-5">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div class="min-w-0">
                                <p class="font-semibold text-ink">{{ $operator->name }}</p>
                                <p class="mt-1 text-xs text-ink-muted">{{ $operator->email }} · {{ $operator->phone ?: 'No phone' }}</p>
                                <p class="mt-1 text-xs text-ink-muted">Specialization: {{ $operator->specialization ?: 'General operator' }}</p>
                                <p class="mt-1 text-xs text-ink-muted">Applied {{ $operator->created_at?->format('d M Y, H:i') }}</p>
                            </div>
                            <div class="flex flex-col gap-3 sm:flex-row lg:shrink-0">
                                <form method="POST" action="{{ route('admin.operators.approve', $operator) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="approval_notes" value="Approved from operator desk.">
                                    <button type="submit" class="w-full border-2 border-forest bg-forest px-4 py-2 font-hand text-sm font-bold text-white transition hover:opacity-90 sm:w-auto">Approve</button>
                                </form>
                                <details class="min-w-0 sm:min-w-64">
                                    <summary class="cursor-pointer border-2 border-terracotta px-4 py-2 text-center font-hand text-sm font-bold text-terracotta transition hover:bg-terracotta hover:text-white">Reject</summary>
                                    <form method="POST" action="{{ route('admin.operators.reject', $operator) }}" class="mt-3 flex flex-col gap-2" onsubmit="return confirm('Reject this operator application?');">
                                        @csrf
                                        @method('PATCH')
                                        <label for="verify-reason-{{ $operator->id }}" class="text-xs font-semibold text-ink-light">Reason (required)</label>
                                        <textarea id="verify-reason-{{ $operator->id }}" name="approval_notes" rows="2" required maxlength="1000" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2 text-sm text-ink focus:border-terracotta focus:outline-none"></textarea>
                                        <button type="submit" class="w-fit border border-terracotta bg-terracotta px-4 py-2 text-xs font-semibold text-white transition hover:bg-terracotta-dark">Confirm rejection</button>
                                    </form>
                                </details>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="border-2 border-ink bg-white shadow-ink-sm" aria-labelledby="roster-heading">
        <div class="flex flex-col gap-4 border-b-2 border-ink/10 px-5 py-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h2 id="roster-heading" class="font-hand text-lg font-bold text-ink">Operator Activity</h2>
                <p class="mt-1 text-xs text-ink-muted">Workload and completion counts come from operator assignment records, not estimates.</p>
            </div>
            <form method="GET" action="{{ route('admin.operators.activity') }}" class="flex flex-wrap gap-2">
                <label for="operator-q" class="sr-only">Search operators</label>
                <input id="operator-q" name="q" type="search" value="{{ $search }}" placeholder="Name, email, or phone" class="w-56 border-2 border-ink/20 bg-parchment-50 px-3 py-2 text-sm text-ink placeholder:text-ink-faint focus:border-terracotta focus:outline-none">
                <button type="submit" class="border-2 border-ink bg-parchment-100 px-4 py-2 font-hand text-sm font-bold text-ink transition hover:bg-parchment-200">Search</button>
                @if($search !== '')
                    <a href="{{ route('admin.operators.activity') }}" class="px-3 py-2 text-sm font-semibold text-ink-muted underline-offset-4 hover:text-terracotta hover:underline">Reset</a>
                @endif
            </form>
        </div>

        @if($operators->isEmpty())
            <p class="px-5 py-14 text-center text-sm text-ink-muted">No operators match this search.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-ink/10 text-left text-sm">
                    <thead class="bg-parchment-50">
                        <tr class="font-hand text-xs uppercase tracking-wider text-ink-muted">
                            <th scope="col" class="px-5 py-3">Operator</th>
                            <th scope="col" class="px-5 py-3">Role</th>
                            <th scope="col" class="px-5 py-3">Workload</th>
                            <th scope="col" class="px-5 py-3">Available</th>
                            <th scope="col" class="px-5 py-3">Completed</th>
                            <th scope="col" class="px-5 py-3">Last Activity</th>
                            <th scope="col" class="px-5 py-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink/5">
                        @foreach($operators as $operator)
                            <tr class="align-top hover:bg-parchment-50/70">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-ink">{{ $operator->name }}</p>
                                    <p class="mt-1 text-xs text-ink-muted">{{ $operator->email }}</p>
                                    <p class="mt-1 text-xs text-ink-muted">{{ $operator->phone ? '••••••'.substr((string) $operator->phone, -4) : 'No phone' }}</p>
                                </td>
                                <td class="px-5 py-4 text-ink-light">{{ $operator->specialization ?: 'General operator' }}</td>
                                <td class="px-5 py-4">
                                    <span class="font-semibold text-ink">{{ $operator->active_workload }}</span>
                                    <span class="text-xs text-ink-muted">/ {{ $operator->total_work }} assigned</span>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $operator->is_approved && $operator->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-50 text-slate-600 ring-slate-200' }}">{{ $operator->is_approved && $operator->is_active ? 'Available' : 'Unavailable' }}</span>
                                </td>
                                <td class="px-5 py-4 font-semibold text-ink">{{ $operator->completed_work }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-xs text-ink-muted">{{ $operator->last_activity_at ? \Illuminate\Support\Carbon::parse($operator->last_activity_at)->format('d M Y, H:i') : 'No activity' }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap gap-1.5">
                                        @if(! $operator->is_approved)
                                            <form method="POST" action="{{ route('admin.operators.approve', $operator) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="approval_notes" value="Approved from operator desk.">
                                                <button type="submit" class="border border-forest bg-forest px-2.5 py-1 text-xs font-semibold text-white transition hover:opacity-90">Approve</button>
                                            </form>
                                        @endif
                                        @if($operator->is_approved)
                                            <form method="POST" action="{{ route('admin.operators.toggle', $operator) }}" onsubmit="return confirm('{{ $operator->is_active ? 'Suspend this operator? They cannot receive new assignments.' : 'Reactivate this operator?' }}');">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="border px-2.5 py-1 text-xs font-semibold transition {{ $operator->is_active ? 'border-terracotta text-terracotta hover:bg-terracotta hover:text-white' : 'border-forest bg-forest text-white hover:opacity-90' }}">{{ $operator->is_active ? 'Suspend' : 'Reactivate' }}</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t-2 border-ink/10 px-5 py-4">
                {{ $operators->links() }}
            </div>
        @endif
    </section>

    <section class="border-2 border-ink bg-white shadow-ink-sm" aria-labelledby="rejected-heading">
        <div class="border-b-2 border-ink/10 px-5 py-4">
            <h2 id="rejected-heading" class="font-hand text-lg font-bold text-ink">Rejected Applications</h2>
            <p class="mt-1 text-xs text-ink-muted">Most recent rejected or revoked operator applications with recorded reasons.</p>
        </div>
        @if($rejectedApplications->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-ink-muted">No rejected or revoked applications on record.</p>
        @else
            <ul class="divide-y divide-ink/5">
                @foreach($rejectedApplications as $operator)
                    <li class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <p class="font-medium text-ink">{{ $operator->name }}</p>
                            <p class="mt-1 text-xs text-ink-muted">{{ $operator->email }} · {{ $operator->approved_at?->format('d M Y, H:i') }}</p>
                            <p class="mt-1 text-sm text-ink-light">{{ $operator->approval_notes ?: 'No reason recorded.' }}</p>
                        </div>
                        <x-status-badge status="rejected" class="shrink-0" />
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection
