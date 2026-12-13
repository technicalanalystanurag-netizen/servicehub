@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl space-y-8">
    <header class="flex flex-col gap-5 border-b-2 border-ink/10 pb-6 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="font-hand text-xs font-bold uppercase tracking-[0.24em] text-terracotta">Admin Workspace</p>
            <h1 class="mt-2 text-4xl font-semibold tracking-tight text-ink sm:text-5xl">Admin Workspace Dashboard</h1>
            <p class="mt-3 max-w-2xl text-base leading-7 text-ink-light">Live operational view of requests, operator capacity, service rates, and verified collections.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.requests') }}" class="inline-flex items-center justify-center border-2 border-ink bg-terracotta px-5 py-2.5 font-hand text-sm font-bold text-white shadow-ink-sm transition hover:bg-terracotta-dark">Open Request Queue</a>
            <a href="{{ route('admin.history') }}" class="inline-flex items-center justify-center border-2 border-ink bg-parchment-100 px-5 py-2.5 font-hand text-sm font-bold text-ink transition hover:bg-parchment-200">Work History</a>
        </div>
    </header>

    @include('admin.workspace._notices')

    <section aria-label="Primary metrics" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Active Requests</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-ink">{{ number_format($stats['active_requests']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">{{ number_format($stats['pending_requests']) }} awaiting first review</p>
        </div>
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Completed Records</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-forest">{{ number_format($stats['completed_total']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">{{ number_format($stats['bookings_total']) }} total bookings on record</p>
        </div>
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Platform Fees Collected</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-ink">₹{{ number_format($stats['collected_total'], 2) }}</p>
            <p class="mt-2 text-xs text-ink-muted">Paid or verified payments only</p>
        </div>
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Approved Operators</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-ink">{{ number_format($stats['operators_active']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">{{ number_format($stats['operators_pending']) }} pending verification</p>
        </div>
    </section>

    <section aria-label="Operational totals" class="grid gap-3 border-y-2 border-ink/10 py-5 sm:grid-cols-2 lg:grid-cols-4">
        <div class="flex items-center justify-between gap-4 px-1">
            <span class="font-hand text-xs font-bold uppercase tracking-[0.16em] text-ink-muted">Active Services</span>
            <span class="font-semibold text-ink">{{ number_format($stats['services_active']) }}</span>
        </div>
        <div class="flex items-center justify-between gap-4 px-1">
            <span class="font-hand text-xs font-bold uppercase tracking-[0.16em] text-ink-muted">Inactive Services</span>
            <span class="font-semibold text-ink">{{ number_format($stats['services_inactive']) }}</span>
        </div>
        <div class="flex items-center justify-between gap-4 px-1">
            <span class="font-hand text-xs font-bold uppercase tracking-[0.16em] text-ink-muted">This Month (Fees)</span>
            <span class="font-semibold text-ink">₹{{ number_format($stats['collected_month'], 2) }}</span>
        </div>
        <div class="flex items-center justify-between gap-4 px-1">
            <span class="font-hand text-xs font-bold uppercase tracking-[0.16em] text-ink-muted">Govt. Fees Recorded</span>
            <span class="font-semibold text-ink">₹{{ number_format($stats['govt_fees_recorded'], 2) }}</span>
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-3">
        <section class="min-w-0 xl:col-span-2" aria-labelledby="recent-requests-heading">
            <div class="border-2 border-ink bg-white shadow-ink-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-ink/10 px-5 py-4">
                    <div>
                        <h2 id="recent-requests-heading" class="font-hand text-lg font-bold text-ink">Recent Requests</h2>
                        <p class="mt-1 text-xs text-ink-muted">Newest active bookings across all services.</p>
                    </div>
                    <a href="{{ route('admin.requests') }}" class="text-sm font-semibold text-terracotta underline-offset-4 hover:underline">View queue</a>
                </div>
                @if($recentRequests->isEmpty())
                    <div class="px-5 py-12 text-center">
                        <p class="font-hand text-lg font-bold text-ink">No Active Requests</p>
                        <p class="mt-2 text-sm text-ink-muted">New bookings will appear here as soon as they are submitted.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-ink/10 text-left text-sm">
                            <thead class="bg-parchment-50">
                                <tr class="font-hand text-xs uppercase tracking-wider text-ink-muted">
                                    <th scope="col" class="px-5 py-3">Reference</th>
                                    <th scope="col" class="px-5 py-3">Customer</th>
                                    <th scope="col" class="px-5 py-3">Service</th>
                                    <th scope="col" class="px-5 py-3">Status</th>
                                    <th scope="col" class="px-5 py-3">Owner</th>
                                    <th scope="col" class="px-5 py-3 text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-ink/5">
                                @foreach($recentRequests as $booking)
                                    <tr class="align-top hover:bg-parchment-50/70">
                                        <td class="whitespace-nowrap px-5 py-4">
                                            <a href="{{ route('admin.bookings.show', $booking) }}" class="font-semibold text-ink underline-offset-4 hover:text-terracotta hover:underline">{{ $booking->tracking_code }}</a>
                                            <p class="mt-1 text-xs text-ink-muted">{{ $booking->created_at?->format('d M Y') }}</p>
                                        </td>
                                        <td class="px-5 py-4">
                                            <p class="font-medium text-ink">{{ $booking->customer_name }}</p>
                                            <p class="mt-1 text-xs text-ink-muted">••••••{{ substr((string) $booking->whatsapp_number, -4) }}</p>
                                        </td>
                                        <td class="px-5 py-4 text-ink-light">{{ $booking->service?->name ?? 'Service removed' }}</td>
                                        <td class="px-5 py-4"><x-status-badge :status="$booking->status" /></td>
                                        <td class="px-5 py-4 text-xs text-ink-light">
                                            @if($booking->currentOperator)
                                                {{ $booking->currentOperator->name }}
                                            @elseif($booking->claimedBy)
                                                {{ $booking->claimedBy->name }}
                                            @else
                                                Unassigned
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 text-right font-semibold text-ink">{{ $booking->total_amount !== null ? '₹'.number_format((float) $booking->total_amount, 2) : 'Pending confirmation' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="mt-6 border-2 border-ink bg-white shadow-ink-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-ink/10 px-5 py-4">
                    <div>
                        <h2 class="font-hand text-lg font-bold text-ink">Services &amp; Rates</h2>
                        <p class="mt-1 text-xs text-ink-muted">Current desk fees. Government portal fees are separate.</p>
                    </div>
                    <a href="{{ route('admin.services.index') }}" class="text-sm font-semibold text-terracotta underline-offset-4 hover:underline">Manage rates</a>
                </div>
                @if($serviceRates->isEmpty())
                    <p class="px-5 py-10 text-center text-sm text-ink-muted">No services configured yet.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-ink/10 text-left text-sm">
                            <thead class="bg-parchment-50">
                                <tr class="font-hand text-xs uppercase tracking-wider text-ink-muted">
                                    <th scope="col" class="px-5 py-3">Service</th>
                                    <th scope="col" class="px-5 py-3">Category</th>
                                    <th scope="col" class="px-5 py-3">Status</th>
                                    <th scope="col" class="px-5 py-3 text-right">Desk Fee</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-ink/5">
                                @foreach($serviceRates as $service)
                                    <tr class="hover:bg-parchment-50/70">
                                        <td class="px-5 py-3 font-medium text-ink">{{ $service->name }}</td>
                                        <td class="px-5 py-3 text-ink-light">{{ $service->category?->name ?? 'Uncategorised' }}</td>
                                        <td class="px-5 py-3">
                                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1 {{ $service->isPubliclyAvailable() ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-amber-50 text-amber-800 ring-amber-200' }}">{{ $service->publicationStatusLabel() }}</span>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3 text-right font-semibold text-ink">{{ $service->hasApprovedCafeCharge() ? '₹'.number_format((float) $service->cafe_service_charge, 2) : 'Pending admin approval' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        <aside class="space-y-6">
            <section class="border-2 border-ink bg-ink p-5 text-white shadow-ink-sm" aria-labelledby="earnings-heading">
                <h2 id="earnings-heading" class="font-hand text-lg font-bold">Earnings Breakdown</h2>
                <dl class="mt-4 space-y-4 text-sm">
                    <div class="flex items-baseline justify-between gap-3 border-b border-white/15 pb-3">
                        <dt class="text-white/70">Platform service fees</dt>
                        <dd class="font-caveat text-3xl font-semibold text-white">₹{{ number_format($stats['collected_total'], 2) }}</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-3 border-b border-white/15 pb-3">
                        <dt class="text-white/70">Government fees recorded</dt>
                        <dd class="font-caveat text-3xl font-semibold text-white">₹{{ number_format($stats['govt_fees_recorded'], 2) }}</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-3">
                        <dt class="text-white/70">This month</dt>
                        <dd class="font-semibold text-white">₹{{ number_format($stats['collected_month'], 2) }}</dd>
                    </div>
                </dl>
                <p class="mt-4 border-t border-white/15 pt-3 text-xs leading-5 text-white/60">Government fees are paid directly on the relevant portal and are not collected or recorded by this workspace. Only paid or verified bookings count toward platform fees; pending, rejected, and failed payments are excluded.</p>
            </section>

            <section class="border-2 border-ink bg-white shadow-ink-sm" aria-labelledby="roster-heading">
                <div class="flex items-center justify-between border-b-2 border-ink/10 px-5 py-4">
                    <h2 id="roster-heading" class="font-hand text-lg font-bold text-ink">Operator Roster</h2>
                    <a href="{{ route('admin.operators.activity') }}" class="text-sm font-semibold text-terracotta underline-offset-4 hover:underline">Desk</a>
                </div>
                @if($operatorRoster->isEmpty())
                    <p class="px-5 py-10 text-center text-sm text-ink-muted">No operators registered yet.</p>
                @else
                    <ul class="divide-y divide-ink/5">
                        @foreach($operatorRoster as $operator)
                            <li class="px-5 py-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-ink">{{ $operator->name }}</p>
                                        <p class="mt-0.5 truncate text-xs text-ink-muted">{{ $operator->specialization ?: 'General operator' }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-full px-2 py-1 text-[0.65rem] font-bold ring-1 {{ $operator->is_approved && $operator->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-50 text-slate-600 ring-slate-200' }}">{{ $operator->is_approved && $operator->is_active ? 'Available' : 'Inactive' }}</span>
                                </div>
                                <p class="mt-2 text-xs text-ink-muted">{{ $operator->active_workload }} active · {{ $operator->completed_work }} completed</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </aside>
    </div>

    <section class="border-2 border-ink bg-white shadow-ink-sm" aria-labelledby="activity-heading">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-ink/10 px-5 py-4">
            <div>
                <h2 id="activity-heading" class="font-hand text-lg font-bold text-ink">Latest Audit Activity</h2>
                <p class="mt-1 text-xs text-ink-muted">Append-only record of workspace events.</p>
            </div>
            <a href="{{ route('admin.audit') }}" class="text-sm font-semibold text-terracotta underline-offset-4 hover:underline">Full audit trail</a>
        </div>
        @if($recentActivity->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-ink-muted">No audit entries recorded yet.</p>
        @else
            <ul class="divide-y divide-ink/5">
                @foreach($recentActivity as $log)
                    <li class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-ink">{{ $log->description }}</p>
                            <p class="mt-1 text-xs text-ink-muted">{{ $log->actor_name ?? 'System' }} · {{ $log->created_at?->format('d M Y, H:i') }}@if($log->booking) · {{ $log->booking->tracking_code }}@endif</p>
                        </div>
                        <span class="w-fit shrink-0 rounded-full bg-parchment-100 px-2.5 py-1 text-[0.65rem] font-bold uppercase tracking-wide text-ink-light ring-1 ring-ink/10">{{ str_replace('.', ' · ', $log->action) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection
