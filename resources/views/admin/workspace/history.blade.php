@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl space-y-8">
    <header class="border-b-2 border-ink/10 pb-6">
        <p class="font-hand text-xs font-bold uppercase tracking-[0.24em] text-terracotta">Archive &amp; Ledger</p>
        <h1 class="mt-2 text-4xl font-semibold tracking-tight text-ink sm:text-5xl">Work History &amp; Archive</h1>
        <p class="mt-3 max-w-3xl text-base leading-7 text-ink-light">Official Audit Trail — Completed Applications, Operator Activity Logs &amp; Result Records.</p>
    </header>

    @include('admin.workspace._notices')

    <section aria-label="Archive summary" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Archived Records</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-ink">{{ number_format($summary['records']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">Matching the current filters</p>
        </div>
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Completed</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-forest">{{ number_format($summary['completed']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">Successful service records</p>
        </div>
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Platform Fees</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-ink">₹{{ number_format($summary['collected'], 2) }}</p>
            <p class="mt-2 text-xs text-ink-muted">Paid or verified only</p>
        </div>
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Operators Involved</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-ink">{{ number_format($summary['operators']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">Distinct assigned operators</p>
        </div>
    </section>

    <section class="border-2 border-ink bg-white shadow-ink-sm" aria-labelledby="history-filters-heading">
        <div class="border-b-2 border-ink/10 px-5 py-4">
            <h2 id="history-filters-heading" class="font-hand text-lg font-bold text-ink">Search &amp; Filter</h2>
            <p class="mt-1 text-xs text-ink-muted">Search reference, acknowledgement number, customer name, or phone.</p>
        </div>
        <form method="GET" action="{{ route('admin.history') }}" class="grid gap-4 px-5 py-5 md:grid-cols-2 xl:grid-cols-4">
            <div class="xl:col-span-2">
                <label for="history-q" class="mb-1.5 block font-hand text-xs font-bold uppercase tracking-wider text-ink-muted">Search</label>
                <input id="history-q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Reference / name / phone / acknowledgement" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2.5 text-sm text-ink placeholder:text-ink-faint focus:border-terracotta focus:outline-none focus:ring-1 focus:ring-terracotta">
            </div>
            <div>
                <label for="history-handled-by" class="mb-1.5 block font-hand text-xs font-bold uppercase tracking-wider text-ink-muted">Handled By</label>
                <select id="history-handled-by" name="handled_by" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2.5 text-sm text-ink focus:border-terracotta focus:outline-none">
                    <option value="">Admin &amp; Operator</option>
                    <option value="operator" @selected($filters['handled_by'] === 'operator')>Operator assigned</option>
                    <option value="admin" @selected($filters['handled_by'] === 'admin')>Admin only</option>
                </select>
            </div>
            <div>
                <label for="history-operator" class="mb-1.5 block font-hand text-xs font-bold uppercase tracking-wider text-ink-muted">Operator</label>
                <select id="history-operator" name="operator_id" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2.5 text-sm text-ink focus:border-terracotta focus:outline-none">
                    <option value="">All operators</option>
                    @foreach($operators as $operator)
                        <option value="{{ $operator->id }}" @selected((string) $filters['operator_id'] === (string) $operator->id)>{{ $operator->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="history-category" class="mb-1.5 block font-hand text-xs font-bold uppercase tracking-wider text-ink-muted">Category</label>
                <select id="history-category" name="category_id" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2.5 text-sm text-ink focus:border-terracotta focus:outline-none">
                    <option value="">All categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $filters['category_id'] === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="history-service" class="mb-1.5 block font-hand text-xs font-bold uppercase tracking-wider text-ink-muted">Service</label>
                <select id="history-service" name="service_id" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2.5 text-sm text-ink focus:border-terracotta focus:outline-none">
                    <option value="">All services</option>
                    @foreach($services as $service)
                        <option value="{{ $service->id }}" @selected((string) $filters['service_id'] === (string) $service->id)>{{ $service->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="history-from" class="mb-1.5 block font-hand text-xs font-bold uppercase tracking-wider text-ink-muted">From Date</label>
                <input id="history-from" name="date_from" type="date" value="{{ $filters['date_from'] }}" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2.5 text-sm text-ink focus:border-terracotta focus:outline-none">
            </div>
            <div>
                <label for="history-to" class="mb-1.5 block font-hand text-xs font-bold uppercase tracking-wider text-ink-muted">To Date</label>
                <input id="history-to" name="date_to" type="date" value="{{ $filters['date_to'] }}" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2.5 text-sm text-ink focus:border-terracotta focus:outline-none">
            </div>
            <div>
                <label for="history-sort" class="mb-1.5 block font-hand text-xs font-bold uppercase tracking-wider text-ink-muted">Sort</label>
                <select id="history-sort" name="sort" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2.5 text-sm text-ink focus:border-terracotta focus:outline-none">
                    <option value="newest" @selected($filters['sort'] === 'newest')>Newest first</option>
                    <option value="oldest" @selected($filters['sort'] === 'oldest')>Oldest first</option>
                    <option value="amount_desc" @selected($filters['sort'] === 'amount_desc')>Amount: high to low</option>
                    <option value="amount_asc" @selected($filters['sort'] === 'amount_asc')>Amount: low to high</option>
                </select>
            </div>
            <div class="flex items-end gap-3 md:col-span-2 xl:col-span-4">
                <button type="submit" class="border-2 border-ink bg-terracotta px-5 py-2.5 font-hand text-sm font-bold text-white shadow-ink-sm transition hover:bg-terracotta-dark">Apply Filters</button>
                <a href="{{ route('admin.history') }}" class="border-2 border-ink bg-parchment-100 px-5 py-2.5 font-hand text-sm font-bold text-ink transition hover:bg-parchment-200">Reset</a>
            </div>
        </form>
    </section>

    <section class="border-2 border-ink bg-white shadow-ink-sm" aria-labelledby="history-records-heading">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-ink/10 px-5 py-4">
            <div>
                <h2 id="history-records-heading" class="font-hand text-lg font-bold text-ink">Archived Records</h2>
                <p class="mt-1 text-xs text-ink-muted">Completed, rejected, and cancelled applications with their operator trail.</p>
            </div>
            <span class="rounded-full bg-parchment-100 px-3 py-1 text-xs font-semibold text-ink-light ring-1 ring-ink/10">{{ number_format($records->total()) }} records</span>
        </div>

        @if($records->isEmpty())
            <div class="px-5 py-16 text-center">
                <p class="font-hand text-2xl font-bold text-ink">No Completed Work Records Found</p>
                <p class="mx-auto mt-2 max-w-md text-sm text-ink-muted">Adjust or reset the filters. Completed applications will be archived here automatically.</p>
                <a href="{{ route('admin.history') }}" class="mt-5 inline-flex items-center justify-center border-2 border-ink bg-parchment-100 px-5 py-2.5 font-hand text-sm font-bold text-ink transition hover:bg-parchment-200">Clear Filters</a>
            </div>
        @else
            <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Archived work records, scrollable table">
                <table class="min-w-full divide-y divide-ink/10 text-left text-sm">
                    <thead class="bg-parchment-50">
                        <tr class="font-hand text-xs uppercase tracking-wider text-ink-muted">
                            <th scope="col" class="px-5 py-3">Reference</th>
                            <th scope="col" class="px-5 py-3">Customer</th>
                            <th scope="col" class="px-5 py-3">Service</th>
                            <th scope="col" class="px-5 py-3">Operator</th>
                            <th scope="col" class="px-5 py-3">Handled By</th>
                            <th scope="col" class="px-5 py-3">Submitted</th>
                            <th scope="col" class="px-5 py-3">Completed</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3 text-right">Amount</th>
                            <th scope="col" class="px-5 py-3 text-right">Govt Fee</th>
                            <th scope="col" class="px-5 py-3">Result Slip</th>
                            <th scope="col" class="px-5 py-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink/5">
                        @foreach($records as $record)
                            <tr class="align-top hover:bg-parchment-50/70">
                                <td class="whitespace-nowrap px-5 py-4">
                                    <a href="{{ route('admin.bookings.show', $record) }}" class="font-semibold text-ink underline-offset-4 hover:text-terracotta hover:underline">{{ $record->tracking_code }}</a>
                                    @if($record->receipt_number)
                                        <p class="mt-1 text-xs text-ink-muted">ACK {{ $record->receipt_number }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-ink">{{ $record->customer_name }}</p>
                                    <p class="mt-1 text-xs text-ink-muted">••••••{{ substr((string) $record->whatsapp_number, -4) }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="text-ink-light">{{ $record->service?->name ?? 'Service removed' }}</p>
                                    <p class="mt-1 text-xs text-ink-muted">{{ $record->service?->category?->name ?? 'Uncategorised' }}</p>
                                </td>
                                <td class="px-5 py-4 text-ink-light">{{ $record->currentOperator?->name ?? '—' }}</td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $record->operatorAssignments->isNotEmpty() ? 'bg-blue-50 text-blue-700 ring-blue-200' : 'bg-parchment-100 text-ink-light ring-ink/10' }}">{{ $record->operatorAssignments->isNotEmpty() ? 'Operator' : 'Admin' }}</span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-xs text-ink-muted">
                                    <p>{{ $record->created_at?->format('d M Y') ?? '—' }}</p>
                                    <p class="mt-1 text-[0.7rem]">{{ $record->created_at?->format('h:i A') }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-xs text-ink-muted">
                                    @if($record->completed_at)
                                        <p>{{ $record->completed_at->format('d M Y') }}</p>
                                        <p class="mt-1 text-[0.7rem]">{{ $record->completed_at->format('h:i A') }}</p>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-5 py-4"><x-status-badge :status="$record->status" /></td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <p class="font-semibold text-ink">{{ $record->total_amount !== null ? '₹'.number_format((float) $record->total_amount, 2) : 'Pending confirmation' }}</p>
                                    <p class="mt-1 text-xs text-ink-muted">{{ str_replace('_', ' ', $record->payment_status) }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right text-xs text-ink-muted" title="Government fees are paid directly on the official portal and are not recorded in this workspace.">—</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    @if($record->proofImageUrl())
                                        <a href="{{ $record->proofImageUrl() }}" target="_blank" rel="noopener" class="text-xs font-semibold text-ink underline-offset-4 hover:text-terracotta hover:underline">View slip</a>
                                    @else
                                        <span class="text-xs text-ink-muted">Not issued</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-col gap-1.5">
                                        <a href="{{ route('admin.bookings.show', $record) }}" class="text-xs font-semibold text-ink underline-offset-4 hover:text-terracotta hover:underline">View record</a>
                                        <a href="{{ route('admin.audit', ['q' => $record->tracking_code]) }}" class="text-xs font-semibold text-terracotta underline-offset-4 hover:underline">Audit trail</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="border-t border-ink/10 px-5 py-2.5 text-[0.7rem] leading-5 text-ink-muted">
                Government fees are paid directly on the official government portal and are not collected or recorded by this workspace. Amounts shown are the customer-facing desk amount.
            </p>
            <div class="border-t-2 border-ink/10 px-5 py-4">
                {{ $records->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
