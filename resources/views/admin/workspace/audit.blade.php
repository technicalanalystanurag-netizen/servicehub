@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl space-y-8">
    <header class="flex flex-col gap-5 border-b-2 border-ink/10 pb-6 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="font-hand text-xs font-bold uppercase tracking-[0.24em] text-terracotta">Append-Only Ledger</p>
            <h1 class="mt-2 text-4xl font-semibold tracking-tight text-ink sm:text-5xl">Audit Trail</h1>
            <p class="mt-3 max-w-3xl text-base leading-7 text-ink-light">Every administrative and operator action recorded with actor, timestamp and change context. Entries cannot be edited or deleted.</p>
        </div>
        <a href="{{ route('admin.history') }}" class="inline-flex w-fit items-center justify-center border-2 border-ink bg-parchment-100 px-5 py-2.5 font-hand text-sm font-bold text-ink transition hover:bg-parchment-200">Work History</a>
    </header>

    @include('admin.workspace._notices')

    <section aria-label="Audit metrics" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Total Entries</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-ink">{{ number_format($stats['total']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">Append-only records</p>
        </div>
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Recorded Today</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-forest">{{ number_format($stats['today']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">{{ now()->format('d M Y') }}</p>
        </div>
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Administrator Actions</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-ink">{{ number_format($stats['admin']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">Admin-attributed entries</p>
        </div>
        <div class="border-2 border-ink bg-white p-5 shadow-ink-sm">
            <p class="font-hand text-xs font-bold uppercase tracking-[0.18em] text-ink-muted">Operator Actions</p>
            <p class="mt-2 font-caveat text-5xl font-semibold leading-none text-terracotta">{{ number_format($stats['operator']) }}</p>
            <p class="mt-2 text-xs text-ink-muted">Operator-attributed entries</p>
        </div>
    </section>

    <section class="border-2 border-ink bg-white shadow-ink-sm" aria-labelledby="audit-filters-heading">
        <div class="border-b-2 border-ink/10 px-5 py-4">
            <h2 id="audit-filters-heading" class="font-hand text-lg font-bold text-ink">Search &amp; Filter</h2>
            <p class="mt-1 text-xs text-ink-muted">Search description, actor, action or booking reference. Passwords, OTPs, tokens and document contents are never stored.</p>
        </div>
        <form method="GET" action="{{ route('admin.audit') }}" class="grid gap-4 px-5 py-5 md:grid-cols-2 xl:grid-cols-4">
            <div class="xl:col-span-2">
                <label for="audit-q" class="mb-1.5 block font-hand text-xs font-bold uppercase tracking-wider text-ink-muted">Search</label>
                <input id="audit-q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Description / actor / action / reference" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2.5 text-sm text-ink placeholder:text-ink-faint focus:border-terracotta focus:outline-none focus:ring-1 focus:ring-terracotta">
            </div>
            <div>
                <label for="audit-action" class="mb-1.5 block font-hand text-xs font-bold uppercase tracking-wider text-ink-muted">Action</label>
                <select id="audit-action" name="action" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2.5 text-sm text-ink focus:border-terracotta focus:outline-none">
                    <option value="">All actions</option>
                    @foreach($actions as $action)
                        <option value="{{ $action }}" @selected($filters['action'] === $action)>{{ $action }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="audit-actor" class="mb-1.5 block font-hand text-xs font-bold uppercase tracking-wider text-ink-muted">Actor Type</label>
                <select id="audit-actor" name="actor_type" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2.5 text-sm text-ink focus:border-terracotta focus:outline-none">
                    <option value="">All actors</option>
                    <option value="admin" @selected($filters['actor_type'] === 'admin')>Administrator</option>
                    <option value="operator" @selected($filters['actor_type'] === 'operator')>Operator</option>
                    <option value="system" @selected($filters['actor_type'] === 'system')>System</option>
                </select>
            </div>
            <div>
                <label for="audit-from" class="mb-1.5 block font-hand text-xs font-bold uppercase tracking-wider text-ink-muted">From Date</label>
                <input id="audit-from" name="date_from" type="date" value="{{ $filters['date_from'] }}" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2.5 text-sm text-ink focus:border-terracotta focus:outline-none">
            </div>
            <div>
                <label for="audit-to" class="mb-1.5 block font-hand text-xs font-bold uppercase tracking-wider text-ink-muted">To Date</label>
                <input id="audit-to" name="date_to" type="date" value="{{ $filters['date_to'] }}" class="w-full border-2 border-ink/20 bg-parchment-50 px-3 py-2.5 text-sm text-ink focus:border-terracotta focus:outline-none">
            </div>
            <div class="flex items-end gap-3 md:col-span-2 xl:col-span-2">
                <button type="submit" class="border-2 border-ink bg-terracotta px-5 py-2.5 font-hand text-sm font-bold text-white shadow-ink-sm transition hover:bg-terracotta-dark">Apply Filters</button>
                <a href="{{ route('admin.audit') }}" class="border-2 border-ink bg-parchment-100 px-5 py-2.5 font-hand text-sm font-bold text-ink transition hover:bg-parchment-200">Reset</a>
            </div>
        </form>
    </section>

    <section class="border-2 border-ink bg-white shadow-ink-sm" aria-labelledby="audit-log-heading">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-ink/10 px-5 py-4">
            <div>
                <h2 id="audit-log-heading" class="font-hand text-lg font-bold text-ink">Activity Ledger</h2>
                <p class="mt-1 text-xs text-ink-muted">Newest entries first. Immutable once written.</p>
            </div>
            <span class="rounded-full bg-parchment-100 px-3 py-1 text-xs font-semibold text-ink-light ring-1 ring-ink/10">{{ number_format($logs->total()) }} entries</span>
        </div>

        @if($logs->isEmpty())
            <div class="px-5 py-16 text-center">
                <p class="font-hand text-2xl font-bold text-ink">No Audit Entries Found</p>
                <p class="mx-auto mt-2 max-w-md text-sm text-ink-muted">Actions will appear here as soon as bookings, operators or services are changed.</p>
                <a href="{{ route('admin.audit') }}" class="mt-5 inline-flex items-center justify-center border-2 border-ink bg-parchment-100 px-5 py-2.5 font-hand text-sm font-bold text-ink transition hover:bg-parchment-200">Clear Filters</a>
            </div>
        @else
            <ul class="divide-y divide-ink/5">
                @foreach($logs as $log)
                    <li class="px-5 py-4">
                        <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                            <div class="min-w-0 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wide ring-1
                                        @if($log->actor_type === 'admin') bg-blue-50 text-blue-700 ring-blue-200
                                        @elseif($log->actor_type === 'operator') bg-forest/10 text-forest ring-forest/30
                                        @else bg-parchment-100 text-ink-light ring-ink/10 @endif">
                                        {{ $log->actor_type }}
                                    </span>
                                    <code class="rounded bg-parchment-100 px-2 py-0.5 text-[11px] font-semibold text-ink-light">{{ $log->action }}</code>
                                    @if($log->booking)
                                        <a href="{{ route('admin.bookings.show', $log->booking) }}" class="text-[11px] font-semibold text-terracotta underline-offset-4 hover:underline">{{ $log->booking->tracking_code }}</a>
                                    @endif
                                </div>
                                <p class="text-sm leading-6 text-ink">{{ $log->description }}</p>
                                <p class="text-xs text-ink-muted">
                                    {{ $log->actor_name ?: 'System' }}
                                    @if($log->ip_address)
                                        &middot; {{ $log->ip_address }}
                                    @endif
                                </p>
                                @if(! empty($log->meta))
                                    <details class="mt-1">
                                        <summary class="cursor-pointer text-xs font-semibold text-ink-light underline-offset-4 hover:text-terracotta hover:underline">Change context</summary>
                                        <dl class="mt-2 grid gap-1.5 rounded border border-ink/10 bg-parchment-50 p-3 text-xs sm:grid-cols-2">
                                            @foreach($log->meta as $key => $value)
                                                <div class="min-w-0">
                                                    <dt class="font-semibold uppercase tracking-wide text-ink-muted">{{ str_replace(['_', '.'], ' ', (string) $key) }}</dt>
                                                    <dd class="break-words text-ink-light">
                                                        @if(is_array($value) || is_object($value))
                                                            {{ json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}
                                                        @elseif(is_bool($value))
                                                            {{ $value ? 'true' : 'false' }}
                                                        @elseif($value === null || $value === '')
                                                            &mdash;
                                                        @else
                                                            {{ $value }}
                                                        @endif
                                                    </dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    </details>
                                @endif
                            </div>
                            <p class="shrink-0 whitespace-nowrap text-xs font-medium text-ink-muted">{{ $log->created_at?->format('d M Y, H:i:s') }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="border-t-2 border-ink/10 px-5 py-4">
                {{ $logs->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
