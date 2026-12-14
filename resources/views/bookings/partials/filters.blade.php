<form method="GET" action="{{ route($baseRoute) }}" class="mb-6 border border-saas-border bg-white p-5 shadow-sm">
    <div class="grid gap-3 lg:grid-cols-[1fr_220px_auto_auto]">
        <div class="flex flex-col gap-1">
            <label for="filter-q" class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Search</label>
            <input id="filter-q" name="q" value="{{ $search }}" placeholder="{{ ($admin ?? false) ? 'Search user or service' : 'Search your bookings' }}" class="min-h-11 border-saas-border-strong text-sm focus:border-saas-navy focus:ring-saas-navy">
        </div>
        <div class="flex flex-col gap-1">
            <label for="filter-status" class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Status</label>
            <select id="filter-status" name="status" class="min-h-11 border-saas-border-strong text-sm focus:border-saas-navy focus:ring-saas-navy">
                <option value="">All statuses</option>
                @foreach($statuses as $bookingStatus)
                    <option value="{{ $bookingStatus }}" @selected($status === $bookingStatus)>{{ ucfirst(str_replace('_', ' ', $bookingStatus)) }}</option>
                @endforeach
            </select>
        </div>
        <button class="border border-saas-navy bg-saas-navy px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-saas-navy-light hover:text-white">Filter</button>
        @if($status || $search)
            <a href="{{ route($baseRoute) }}" class="border border-saas-border px-5 py-2.5 text-center text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Clear</a>
        @endif
    </div>
</form>

<div class="mb-5 flex flex-wrap gap-2 border-b border-saas-border">
    <a href="{{ route($baseRoute, array_filter(['q' => $search])) }}" class="-mb-px border-b-2 px-1 pb-3 text-sm font-semibold {{ $status ? 'border-transparent text-saas-navy-muted hover:text-saas-navy' : 'border-saas-navy text-saas-navy' }}">All</a>
    @foreach($statuses as $bookingStatus)
        <a href="{{ route($baseRoute, array_filter(['status' => $bookingStatus, 'q' => $search])) }}" class="-mb-px border-b-2 px-1 pb-3 text-sm font-semibold capitalize {{ $status === $bookingStatus ? 'border-saas-navy text-saas-navy' : 'border-transparent text-saas-navy-muted hover:text-saas-navy' }}">{{ str_replace('_', ' ', $bookingStatus) }}</a>
    @endforeach
</div>
