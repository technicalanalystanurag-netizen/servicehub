<form method="GET" action="{{ route($baseRoute) }}" class="mb-6 border border-neutral-200 bg-white p-5 shadow-sm">
    <div class="grid gap-3 lg:grid-cols-[1fr_220px_auto_auto]">
        <input name="q" value="{{ $search }}" placeholder="{{ ($admin ?? false) ? 'Search user or service' : 'Search your bookings' }}" class="min-h-11 border-neutral-300 text-sm focus:border-neutral-950 focus:ring-neutral-950">
        <select name="status" class="min-h-11 border-neutral-300 text-sm focus:border-neutral-950 focus:ring-neutral-950">
            <option value="">All statuses</option>
            @foreach($statuses as $bookingStatus)
                <option value="{{ $bookingStatus }}" @selected($status === $bookingStatus)>{{ ucfirst(str_replace('_', ' ', $bookingStatus)) }}</option>
            @endforeach
        </select>
        <button class="border border-neutral-950 bg-neutral-950 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-white hover:text-neutral-950">Filter</button>
        @if($status || $search)
            <a href="{{ route($baseRoute) }}" class="border border-neutral-300 px-5 py-2.5 text-center text-sm font-semibold text-neutral-950 transition hover:border-neutral-950">Clear</a>
        @endif
    </div>
</form>

<div class="mb-5 flex flex-wrap gap-2 border-b border-neutral-200">
    <a href="{{ route($baseRoute, array_filter(['q' => $search])) }}" class="-mb-px border-b-2 px-1 pb-3 text-sm font-semibold {{ $status ? 'border-transparent text-neutral-500 hover:text-neutral-950' : 'border-neutral-950 text-neutral-950' }}">All</a>
    @foreach($statuses as $bookingStatus)
        <a href="{{ route($baseRoute, array_filter(['status' => $bookingStatus, 'q' => $search])) }}" class="-mb-px border-b-2 px-1 pb-3 text-sm font-semibold capitalize {{ $status === $bookingStatus ? 'border-neutral-950 text-neutral-950' : 'border-transparent text-neutral-500 hover:text-neutral-950' }}">{{ str_replace('_', ' ', $bookingStatus) }}</a>
    @endforeach
</div>
