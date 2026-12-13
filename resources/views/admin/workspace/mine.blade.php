@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl space-y-8">
    <header class="flex flex-col gap-5 border-b-2 border-ink/10 pb-6 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="font-hand text-xs font-bold uppercase tracking-[0.24em] text-terracotta">Personal Desk</p>
            <h1 class="mt-2 text-4xl font-semibold tracking-tight text-ink sm:text-5xl">My Workspace</h1>
            <p class="mt-3 max-w-2xl text-base leading-7 text-ink-light">Requests you have self-assigned, pending operator verifications, and your recent audit activity.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.requests') }}" class="inline-flex items-center justify-center border-2 border-ink bg-terracotta px-5 py-2.5 font-hand text-sm font-bold text-white shadow-ink-sm transition hover:bg-terracotta-dark">Find Requests</a>
            <a href="{{ route('admin.operators.activity') }}" class="inline-flex items-center justify-center border-2 border-ink bg-parchment-100 px-5 py-2.5 font-hand text-sm font-bold text-ink transition hover:bg-parchment-200">Operator Desk</a>
        </div>
    </header>

    @include('admin.workspace._notices')

    <section aria-label="My metrics" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Assigned to Me</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-ink">{{ number_format($stats['claimed_active']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">Active requests in my desk</p>
        </div>
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Completed by Me</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-forest">{{ number_format($stats['claimed_completed']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">Self-assigned records completed</p>
        </div>
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">My Audit Actions</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-ink">{{ number_format($stats['my_actions']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">Immutable entries attributed to me</p>
        </div>
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Pending Operators</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-ink">{{ number_format($stats['pending_operators']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">Awaiting verification</p>
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-3">
        <section class="xl:col-span-2" aria-labelledby="claimed-heading">
            <div class="border-2 border-ink bg-white shadow-ink-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-ink/10 px-5 py-4">
                    <div>
                        <h2 id="claimed-heading" class="font-hand text-lg font-bold text-ink">My Assigned Requests</h2>
                        <p class="mt-1 text-xs text-ink-muted">Self-assigned active bookings. Release when handing back to the queue.</p>
                    </div>
                    <a href="{{ route('admin.requests', ['assignment' => 'mine']) }}" class="text-sm font-semibold text-terracotta underline-offset-4 hover:underline">Open in queue</a>
                </div>
                @if($claimedRequests->isEmpty())
                    <div class="px-5 py-14 text-center">
                        <p class="font-hand text-xl font-bold text-ink">Your Desk Is Clear</p>
                        <p class="mx-auto mt-2 max-w-md text-sm text-ink-muted">Self-assign a request from the incoming queue to build your personal workload.</p>
                        <a href="{{ route('admin.requests') }}" class="mt-5 inline-flex items-center justify-center border-2 border-ink bg-terracotta px-5 py-2.5 font-hand text-sm font-bold text-white shadow-ink-sm transition hover:bg-terracotta-dark">Browse Requests</a>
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
                                    <th scope="col" class="px-5 py-3">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-ink/5">
                                @foreach($claimedRequests as $booking)
                                    <tr class="align-top hover:bg-parchment-50/70">
                                        <td class="whitespace-nowrap px-5 py-4">
                                            <a href="{{ route('admin.bookings.show', $booking) }}" class="font-semibold text-ink underline-offset-4 hover:text-terracotta hover:underline">{{ $booking->tracking_code }}</a>
                                            <p class="mt-1 text-xs text-ink-muted">{{ $booking->claimed_at?->format('d M Y, H:i') }}</p>
                                        </td>
                                        <td class="px-5 py-4">
                                            <p class="font-medium text-ink">{{ $booking->customer_name }}</p>
                                            <p class="mt-1 text-xs text-ink-muted">••••••{{ substr((string) $booking->whatsapp_number, -4) }}</p>
                                        </td>
                                        <td class="px-5 py-4 text-ink-light">{{ $booking->service?->name ?? 'Service removed' }}</td>
                                        <td class="px-5 py-4"><x-status-badge :status="$booking->status" /></td>
                                        <td class="px-5 py-4">
                                            <div class="flex flex-wrap gap-1.5">
                                                @if($booking->status === 'approved')
                                                    <form method="POST" action="{{ route('admin.requests.progress', $booking) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="border border-ink bg-parchment-100 px-2.5 py-1 text-xs font-semibold text-ink transition hover:bg-parchment-200">Start</button>
                                                    </form>
                                                @endif
                                                @if(in_array($booking->status, ['in_progress', 'completion_review'], true))
                                                    <form method="POST" action="{{ route('admin.requests.complete', $booking) }}" onsubmit="return confirm('Mark this request as completed and archive it?');">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="border border-forest bg-forest px-2.5 py-1 text-xs font-semibold text-white transition hover:opacity-90">Complete</button>
                                                    </form>
                                                @endif
                                                <form method="POST" action="{{ route('admin.requests.release', $booking) }}" onsubmit="return confirm('Release this request back to the queue?');">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="border border-ink/30 px-2.5 py-1 text-xs font-semibold text-ink-light transition hover:border-terracotta hover:text-terracotta">Release</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="border-t-2 border-ink/10 px-5 py-4">
                        {{ $claimedRequests->links() }}
                    </div>
                @endif
            </div>
        </section>

        <aside class="space-y-6">
            <section class="border-2 border-ink bg-white shadow-ink-sm" aria-labelledby="pending-operators-heading">
                <div class="flex items-center justify-between border-b-2 border-ink/10 px-5 py-4">
                    <h2 id="pending-operators-heading" class="font-hand text-lg font-bold text-ink">Verification Queue</h2>
                    <a href="{{ route('admin.operators.activity') }}" class="text-sm font-semibold text-terracotta underline-offset-4 hover:underline">All</a>
                </div>
                @if($pendingOperators->isEmpty())
                    <p class="px-5 py-10 text-center text-sm text-ink-muted">No operator applications waiting.</p>
                @else
                    <ul class="divide-y divide-ink/5">
                        @foreach($pendingOperators as $operator)
                            <li class="px-5 py-4">
                                <p class="font-semibold text-ink">{{ $operator->name }}</p>
                                <p class="mt-0.5 text-xs text-ink-muted">{{ $operator->specialization ?: 'General operator' }} · {{ $operator->email }}</p>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <form method="POST" action="{{ route('admin.operators.approve', $operator) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="border border-forest bg-forest px-3 py-1.5 text-xs font-semibold text-white transition hover:opacity-90">Approve</button>
                                    </form>
                                    <details class="w-full">
                                        <summary class="cursor-pointer text-xs font-semibold text-terracotta underline-offset-4 hover:underline">Reject with reason</summary>
                                        <form method="POST" action="{{ route('admin.operators.reject', $operator) }}" class="mt-2 flex flex-col gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <label for="reject-reason-{{ $operator->id }}" class="text-xs font-medium text-ink-light">Reason (required)</label>
                                            <textarea id="reject-reason-{{ $operator->id }}" name="approval_notes" rows="2" required maxlength="1000" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2 text-sm text-ink focus:border-terracotta focus:outline-none"></textarea>
                                            <button type="submit" class="w-fit border border-terracotta bg-terracotta px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-terracotta-dark">Reject application</button>
                                        </form>
                                    </details>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="border-2 border-ink bg-white shadow-ink-sm" aria-labelledby="my-activity-heading">
                <div class="border-b-2 border-ink/10 px-5 py-4">
                    <h2 id="my-activity-heading" class="font-hand text-lg font-bold text-ink">My Recent Actions</h2>
                </div>
                @if($myActivity->isEmpty())
                    <p class="px-5 py-10 text-center text-sm text-ink-muted">Your audit activity will appear here.</p>
                @else
                    <ol class="divide-y divide-ink/5">
                        @foreach($myActivity as $log)
                            <li class="px-5 py-3">
                                <p class="text-sm text-ink">{{ $log->description }}</p>
                                <p class="mt-1 text-xs text-ink-muted">{{ $log->created_at?->format('d M Y, H:i') }}</p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </aside>
    </div>
</div>
@endsection
