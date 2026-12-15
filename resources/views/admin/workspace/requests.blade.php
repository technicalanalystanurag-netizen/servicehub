@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl space-y-8">
    <header class="flex flex-col gap-5 border-b-2 border-ink/10 pb-6 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="font-hand text-xs font-bold uppercase tracking-[0.24em] text-saas-navy">Live Queue</p>
            <h1 class="mt-2 text-4xl font-semibold tracking-tight text-ink sm:text-5xl">Incoming Requests</h1>
            <p class="mt-3 max-w-2xl text-base leading-7 text-ink-light">Review, self-assign, route to an operator, request documents, and complete active applications.</p>
        </div>
        <a href="{{ route('admin.workspace') }}" class="inline-flex w-fit items-center justify-center border-2 border-ink bg-parchment-100 px-5 py-2.5 font-hand text-sm font-bold text-ink transition hover:bg-parchment-200">My Workspace</a>
    </header>

    @include('admin.workspace._notices')

    <section aria-label="Queue metrics" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Pending Review</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-ink">{{ number_format($stats['pending']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">Awaiting acceptance</p>
        </div>
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">In Progress</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-ink">{{ number_format($stats['in_progress']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">Active processing</p>
        </div>
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Completion Review</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-ink">{{ number_format($stats['completion_review']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">Proof waiting for approval</p>
        </div>
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Unassigned</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-saas-navy">{{ number_format($stats['unassigned']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">No operator assignment</p>
        </div>
    </section>

    <section class="border-2 border-ink bg-white shadow-ink-sm" aria-labelledby="request-filters-heading">
        <div class="border-b-2 border-ink/10 px-5 py-4">
            <h2 id="request-filters-heading" class="font-hand text-lg font-bold text-ink">Filter Queue</h2>
        </div>
        <form method="GET" action="{{ route('admin.requests') }}" class="grid gap-4 px-5 py-5 md:grid-cols-2 xl:grid-cols-4">
            <div class="xl:col-span-2">
                <label for="requests-q" class="mb-1.5 block font-hand text-xs font-bold uppercase tracking-wider text-ink-muted">Search</label>
                <input id="requests-q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Reference / customer / phone / acknowledgement" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2.5 text-sm text-ink placeholder:text-ink-faint focus:border-saas-navy focus:outline-none">
            </div>
            <div>
                <label for="requests-status" class="mb-1.5 block font-hand text-xs font-bold uppercase tracking-wider text-ink-muted">Status</label>
                <select id="requests-status" name="status" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2.5 text-sm text-ink focus:border-saas-navy focus:outline-none">
                    <option value="">All active</option>
                    @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'in_progress' => 'In progress', 'completion_review' => 'Completion review'] as $value => $label)
                        <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="requests-assignment" class="mb-1.5 block font-hand text-xs font-bold uppercase tracking-wider text-ink-muted">Assignment</label>
                <select id="requests-assignment" name="assignment" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2.5 text-sm text-ink focus:border-saas-navy focus:outline-none">
                    <option value="">Any assignment</option>
                    <option value="unassigned" @selected($filters['assignment'] === 'unassigned')>No operator</option>
                    <option value="assigned" @selected($filters['assignment'] === 'assigned')>Operator assigned</option>
                    <option value="mine" @selected($filters['assignment'] === 'mine')>Self-assigned to me</option>
                    <option value="unclaimed" @selected($filters['assignment'] === 'unclaimed')>Not self-assigned</option>
                </select>
            </div>
            <div>
                <label for="requests-category" class="mb-1.5 block font-hand text-xs font-bold uppercase tracking-wider text-ink-muted">Category</label>
                <select id="requests-category" name="category_id" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2.5 text-sm text-ink focus:border-saas-navy focus:outline-none">
                    <option value="">All categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $filters['category_id'] === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="requests-service" class="mb-1.5 block font-hand text-xs font-bold uppercase tracking-wider text-ink-muted">Service</label>
                <select id="requests-service" name="service_id" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2.5 text-sm text-ink focus:border-saas-navy focus:outline-none">
                    <option value="">All services</option>
                    @foreach($services as $service)
                        <option value="{{ $service->id }}" @selected((string) $filters['service_id'] === (string) $service->id)>{{ $service->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="requests-sort" class="mb-1.5 block font-hand text-xs font-bold uppercase tracking-wider text-ink-muted">Sort</label>
                <select id="requests-sort" name="sort" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2.5 text-sm text-ink focus:border-saas-navy focus:outline-none">
                    <option value="newest" @selected($filters['sort'] === 'newest')>Newest first</option>
                    <option value="oldest" @selected($filters['sort'] === 'oldest')>Oldest first</option>
                    <option value="amount_desc" @selected($filters['sort'] === 'amount_desc')>Amount: high to low</option>
                    <option value="amount_asc" @selected($filters['sort'] === 'amount_asc')>Amount: low to high</option>
                </select>
            </div>
            <div class="flex items-end gap-3 md:col-span-2 xl:col-span-4">
                <button type="submit" class="border-2 border-ink bg-saas-navy px-5 py-2.5 font-hand text-sm font-bold text-white shadow-ink-sm transition hover:opacity-90">Apply Filters</button>
                <a href="{{ route('admin.requests') }}" class="border-2 border-ink bg-parchment-100 px-5 py-2.5 font-hand text-sm font-bold text-ink transition hover:bg-parchment-200">Reset</a>
            </div>
        </form>
    </section>

    <section class="border-2 border-ink bg-white shadow-ink-sm" aria-labelledby="request-list-heading">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-ink/10 px-5 py-4">
            <div>
                <h2 id="request-list-heading" class="font-hand text-lg font-bold text-ink">Active Applications</h2>
                <p class="mt-1 text-xs text-ink-muted">Every action is recorded in the append-only audit trail.</p>
            </div>
            <span class="rounded-full bg-parchment-100 px-3 py-1 text-xs font-semibold text-ink-light ring-1 ring-ink/10">{{ number_format($requests->total()) }} requests</span>
        </div>

        @if($requests->isEmpty())
            <div class="px-5 py-16 text-center">
                <p class="font-hand text-2xl font-bold text-ink">No Active Requests Match</p>
                <p class="mx-auto mt-2 max-w-md text-sm text-ink-muted">Clear the filters to see the full queue, or wait for new bookings to arrive.</p>
                <a href="{{ route('admin.requests') }}" class="mt-5 inline-flex items-center justify-center border-2 border-ink bg-parchment-100 px-5 py-2.5 font-hand text-sm font-bold text-ink transition hover:bg-parchment-200">Clear Filters</a>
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
                            <th scope="col" class="min-w-[19rem] px-5 py-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink/5">
                        @foreach($requests as $booking)
                            @php
                                $claimedByMe = (int) $booking->claimed_by === (int) auth()->id();
                                $owner = $booking->currentOperator?->name ?? $booking->claimedBy?->name;
                            @endphp
                            <tr class="align-top hover:bg-parchment-50/70">
                                <td class="whitespace-nowrap px-5 py-4">
                                    <a href="{{ route('admin.bookings.show', $booking) }}" class="font-semibold text-ink underline-offset-4 hover:text-saas-navy hover:underline">{{ $booking->tracking_code }}</a>
                                    <p class="mt-1 text-xs text-ink-muted">{{ $booking->created_at?->format('d M Y') }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-ink">{{ $booking->customer_name }}</p>
                                    <p class="mt-1 text-xs text-ink-muted">••••••{{ substr((string) $booking->whatsapp_number, -4) }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="text-ink-light">{{ $booking->service?->name ?? 'Service removed' }}</p>
                                    <p class="mt-1 text-xs text-ink-muted">{{ $booking->service?->category?->name ?? 'Uncategorised' }}</p>
                                </td>
                                <td class="px-5 py-4"><x-status-badge :status="$booking->status" /></td>
                                <td class="px-5 py-4 text-xs text-ink-light">
                                    {{ $owner ?? 'Unassigned' }}
                                    @if($booking->claimed_by)
                                        <p class="mt-1 text-ink-muted">{{ $claimedByMe ? 'Self-assigned to you' : 'Claimed by admin' }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-semibold text-ink">{{ $booking->total_amount !== null ? '₹'.number_format((float) $booking->total_amount, 2) : 'Pending confirmation' }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap gap-1.5">
                                        <a href="{{ route('admin.bookings.show', $booking) }}" class="border border-ink/30 px-2.5 py-1 text-xs font-semibold text-ink transition hover:border-ink hover:bg-parchment-100">View</a>
                                        @if($claimedByMe)
                                            <form method="POST" action="{{ route('admin.requests.release', $booking) }}" onsubmit="return confirm('Release this request back to the queue?');">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="border border-ink/30 px-2.5 py-1 text-xs font-semibold text-ink-light transition hover:border-saas-navy hover:text-saas-navy">Release</button>
                                            </form>
                                        @elseif($booking->claimed_by === null)
                                            <form method="POST" action="{{ route('admin.requests.claim', $booking) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="border border-saas-navy bg-saas-navy px-2.5 py-1 text-xs font-semibold text-white transition hover:opacity-90">Self assign</button>
                                            </form>
                                        @endif
                                        @if($booking->status === 'pending')
                                            <form method="POST" action="{{ route('admin.requests.accept', $booking) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="border border-forest bg-forest px-2.5 py-1 text-xs font-semibold text-white transition hover:opacity-90">Accept</button>
                                            </form>
                                        @endif
                                        @if($booking->status === 'approved')
                                            <form method="POST" action="{{ route('admin.requests.progress', $booking) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="border border-ink bg-ink px-2.5 py-1 text-xs font-semibold text-white transition hover:opacity-90">Start</button>
                                            </form>
                                        @endif
                                        @if(in_array($booking->status, ['in_progress', 'completion_review'], true))
                                            <form method="POST" action="{{ route('admin.requests.complete', $booking) }}" onsubmit="return confirm('Mark this request as completed and archive it?');">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="border border-forest bg-forest px-2.5 py-1 text-xs font-semibold text-white transition hover:opacity-90">Complete</button>
                                            </form>
                                        @endif
                                    </div>

                                    <div class="mt-3 space-y-1.5 border-t border-ink/10 pt-2 text-xs text-ink-light">
                                        <p class="font-semibold text-ink">Submitted details</p>
                                        <p>
                                            <span class="text-ink-muted">Describe Specific Work:</span>
                                            {{ $booking->work_description ? \Illuminate\Support\Str::limit($booking->work_description, 140) : 'Not provided' }}
                                        </p>
                                        @if($booking->other_work)
                                            <p><span class="text-ink-muted">Other Work:</span> {{ $booking->other_work }}</p>
                                        @endif
                                        <p>
                                            <span class="text-ink-muted">Documents:</span>
                                            {{ $booking->documents->isNotEmpty() ? $booking->documents->pluck('document_label')->join(', ') : 'None uploaded' }}
                                        </p>
                                        <p>
                                            <span class="text-ink-muted">Payment screenshot:</span>
                                            {{ $booking->payment_screenshot_path ? 'Uploaded' : 'Not uploaded' }}
                                        </p>
                                        <p>
                                            <span class="text-ink-muted">Submitted to desk:</span>
                                            {{ $booking->customer_submitted_at ? $booking->customer_submitted_at->format('d M Y, H:i') : 'Waiting for customer' }}
                                        </p>
                                    </div>

                                    <details class="mt-3 border-t border-ink/10 pt-2">
                                        <summary class="cursor-pointer text-xs font-semibold text-ink-muted underline-offset-4 hover:text-saas-navy hover:underline">Assign, reject, or request documents</summary>
                                        <div class="mt-3 space-y-4">
                                            <form method="POST" action="{{ route('admin.requests.assign', $booking) }}" class="flex flex-col gap-2">
                                                @csrf
                                                @method('PATCH')
                                                <label for="operator-{{ $booking->id }}" class="text-xs font-semibold text-ink-light">Assign to operator</label>
                                                <div class="flex flex-wrap gap-2">
                                                    <select id="operator-{{ $booking->id }}" name="operator_id" required class="min-w-0 flex-1 border-2 border-ink/20 bg-parchment-50 px-2 py-1.5 text-xs text-ink focus:border-saas-navy focus:outline-none">
                                                        <option value="">Select operator…</option>
                                                        @foreach($operators as $operator)
                                                            <option value="{{ $operator->id }}" @selected((int) $booking->currentOperator?->id === $operator->id)>{{ $operator->name }}</option>
                                                        @endforeach
                                                    </select>
                                                    <button type="submit" class="border border-ink bg-parchment-100 px-3 py-1.5 text-xs font-semibold text-ink transition hover:bg-parchment-200">Assign</button>
                                                </div>
                                                <input name="notes" type="text" maxlength="2000" placeholder="Assignment note (optional)" class="w-full border-2 border-ink/20 bg-parchment-50 px-2 py-1.5 text-xs text-ink placeholder:text-ink-faint focus:border-saas-navy focus:outline-none">
                                            </form>

                                            <form method="POST" action="{{ route('admin.requests.documents', $booking) }}" class="flex flex-col gap-2">
                                                @csrf
                                                @method('PATCH')
                                                <label for="documents-{{ $booking->id }}" class="text-xs font-semibold text-ink-light">Request documents</label>
                                                <div class="flex flex-wrap gap-2">
                                                    <input id="documents-{{ $booking->id }}" name="note" type="text" required maxlength="1000" placeholder="Which documents are needed?" class="min-w-0 flex-1 border-2 border-ink/20 bg-parchment-50 px-2 py-1.5 text-xs text-ink placeholder:text-ink-faint focus:border-saas-navy focus:outline-none">
                                                    <button type="submit" class="border border-ink bg-parchment-100 px-3 py-1.5 text-xs font-semibold text-ink transition hover:bg-parchment-200">Request</button>
                                                </div>
                                            </form>

                                            <form method="POST" action="{{ route('admin.requests.reject', $booking) }}" class="flex flex-col gap-2" onsubmit="return confirm('Reject this request? The reason will be recorded permanently.');">
                                                @csrf
                                                @method('PATCH')
                                                <label for="reason-{{ $booking->id }}" class="text-xs font-semibold text-saas-navy">Reject with reason</label>
                                                <div class="flex flex-wrap gap-2">
                                                    <input id="reason-{{ $booking->id }}" name="reason" type="text" required minlength="3" maxlength="1000" placeholder="Reason for rejection" class="min-w-0 flex-1 border-2 border-terracotta/40 bg-parchment-50 px-2 py-1.5 text-xs text-ink placeholder:text-ink-faint focus:border-saas-navy focus:outline-none">
                                                    <button type="submit" class="border border-saas-navy bg-saas-navy px-3 py-1.5 text-xs font-semibold text-white transition hover:opacity-90">Reject</button>
                                                </div>
                                            </form>
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t-2 border-ink/10 px-5 py-4">
                {{ $requests->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
