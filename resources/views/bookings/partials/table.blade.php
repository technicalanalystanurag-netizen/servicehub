<div class="border border-saas-border bg-white shadow-sm">
    @if($bookings->isEmpty())
        <div class="p-14 text-center">
            <p class="text-2xl font-semibold text-saas-navy">No bookings found</p>
            <p class="mt-3 text-saas-navy-muted">{{ $admin ? 'Bookings matching your filters will appear here.' : 'Your bookings will appear here after you request a service.' }}</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-saas-border bg-saas-bg text-left text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">
                        @if($admin)<th class="px-5 py-4">User</th>@endif
                        <th class="px-5 py-4">Service</th>
                        <th class="px-5 py-4">Provider</th>
                        <th class="px-5 py-4">Date</th>
                        <th class="px-5 py-4">Booking</th>
                        <th class="px-5 py-4">Payment</th>
                        <th class="px-5 py-4">Receipt</th>
                        <th class="px-5 py-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-saas-border">
                    @foreach($bookings as $booking)
                        @php
                            $receiptDocument = $booking->receiptDocument();
                            $receiptUrl = $receiptDocument?->url();
                            $isReceiptImage = $receiptDocument
                                ? (str_starts_with((string) $receiptDocument->mime_type, 'image/')
                                    || in_array(strtolower(pathinfo((string) $receiptDocument->original_name, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'], true))
                                : false;
                        @endphp
                        <tr class="transition hover:bg-saas-bg">
                            @if($admin)
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-saas-navy">{{ $booking->user->name }}</p>
                                    <p class="mt-1 text-xs text-saas-navy-muted">{{ $booking->user->email }}</p>
                                </td>
                            @endif
                            <td class="px-5 py-4 font-semibold text-saas-navy">{{ $booking->service->name }}</td>
                            <td class="px-5 py-4 text-saas-slate">
                                @if($booking->provider)
                                    <p class="font-semibold text-saas-navy">{{ $booking->provider->name }}</p>
                                    <p class="mt-1 text-xs text-saas-navy-muted">{{ $booking->provider->specialization }}</p>
                                @else
                                    <span class="text-xs text-saas-navy-muted">Provider pending</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-saas-slate">{{ $booking->booking_date->format('M d, Y') }}<br>{{ substr($booking->booking_time, 0, 5) }}</td>
                            <td class="px-5 py-4"><x-status-badge :status="$booking->status" /></td>
                            <td class="px-5 py-4"><x-status-badge :status="$booking->payment_status" /></td>
                            <td class="px-5 py-4">
                                @if($receiptUrl)
                                    <p class="mb-2 text-xs font-semibold text-saas-slate">{{ $isReceiptImage ? 'Image receipt' : 'PDF receipt' }}</p>
                                    <span class="mb-2 inline-flex border border-saas-border px-2 py-1 text-[10px] font-semibold uppercase tracking-wide text-saas-slate">{{ $isReceiptImage ? 'Image' : 'PDF' }}</span>
                                    <a href="{{ $receiptUrl }}" target="_blank" class="border border-saas-border-strong px-3 py-2 text-xs font-semibold text-saas-navy transition hover:border-saas-navy">Open</a>
                                @else
                                    <span class="text-xs text-saas-navy-muted">No receipt</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" class="border border-saas-border-strong px-3 py-2 text-xs font-semibold text-saas-navy transition hover:border-saas-navy" data-drawer-open="booking-{{ $booking->id }}">Quick view</button>
                                    <a href="{{ $admin ? route('admin.bookings.show', $booking) : route('bookings.show', $booking) }}" class="border border-saas-border-strong px-3 py-2 text-xs font-semibold text-saas-navy transition hover:border-saas-navy">Open</a>
                                </div>

                                <div id="booking-{{ $booking->id }}" class="fixed inset-0 z-50 hidden" data-drawer>
                                    <button type="button" class="absolute inset-0 bg-black/40" data-drawer-close aria-label="Close booking details"></button>
                                    <aside class="absolute right-0 top-0 h-full w-full max-w-md overflow-y-auto bg-white p-8 shadow-2xl">
                                        <div class="flex items-start justify-between gap-4">
                                            <div>
                                                <p class="text-sm font-semibold uppercase tracking-[0.2em] text-saas-navy-muted">Booking detail</p>
                                                <h3 class="mt-3 text-3xl font-semibold tracking-tight">{{ $booking->service->name }}</h3>
                                            </div>
                                            <button type="button" class="border border-saas-border-strong px-3 py-2 text-sm font-semibold" data-drawer-close>Close</button>
                                        </div>
                                        <dl class="mt-8 divide-y divide-saas-border border-y border-saas-border">
                                            @if($admin)
                                                <div class="py-4">
                                                    <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">User</dt>
                                                    <dd class="mt-1 font-semibold">{{ $booking->user->name }}</dd>
                                                </div>
                                            @endif
                                            <div class="py-4">
                                                <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Provider</dt>
                                                <dd class="mt-1 font-semibold">{{ $booking->provider?->name ?? 'Provider pending' }}</dd>
                                            </div>
                                            <div class="py-4">
                                                <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Date and time</dt>
                                                <dd class="mt-1 font-semibold">{{ $booking->booking_date->format('M d, Y') }} at {{ substr($booking->booking_time, 0, 5) }}</dd>
                                            </div>
                                            <div class="grid grid-cols-2 gap-4 py-4">
                                                <div>
                                                    <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Booking</dt>
                                                    <dd class="mt-2"><x-status-badge :status="$booking->status" /></dd>
                                                </div>
                                                <div>
                                                    <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Payment</dt>
                                                    <dd class="mt-2"><x-status-badge :status="$booking->payment_status" /></dd>
                                                </div>
                                            </div>
                                            <div class="py-4">
                                                <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Receipt</dt>
                                                <dd class="mt-3">
                                                    @if($receiptUrl && $isReceiptImage)
                                                        <p class="mb-3 text-sm font-semibold text-saas-slate">Image receipt</p>
                                                        <img src="{{ $receiptUrl }}" alt="Payment receipt" class="max-h-64 w-full border border-saas-border object-contain">
                                                        <a href="{{ $receiptUrl }}" target="_blank" class="mt-3 inline-flex border border-saas-border-strong px-3 py-2 text-xs font-semibold text-saas-navy">Open image</a>
                                                    @elseif($receiptUrl)
                                                        <p class="mb-3 text-sm font-semibold text-saas-slate">PDF receipt</p>
                                                        <a href="{{ $receiptUrl }}" target="_blank" class="inline-flex border border-saas-navy bg-saas-navy px-3 py-2 text-xs font-semibold text-white">Open PDF receipt</a>
                                                    @else
                                                        <span class="text-sm text-saas-navy-muted">No receipt uploaded.</span>
                                                    @endif
                                                </dd>
                                            </div>
                                            @if($booking->payment_review_note)
                                                <div class="py-4">
                                                    <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Review note</dt>
                                                    <dd class="mt-1 leading-7 text-saas-slate">{{ $booking->payment_review_note }}</dd>
                                                </div>
                                            @endif
                                        </dl>

                                        @if($admin)
                                            <div class="mt-6 space-y-4">
                                                @if($booking->payment_status === 'pending_review')
                                                    <form method="POST" action="{{ route('admin.bookings.review-payment', $booking) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="decision" value="approved">
                                                        <button class="w-full border border-saas-navy bg-saas-navy px-4 py-3 text-sm font-semibold text-white transition hover:bg-saas-navy-light hover:text-white">Approve payment</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('admin.bookings.review-payment', $booking) }}" class="space-y-3">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="decision" value="rejected">
                                                        <textarea name="payment_review_note" rows="3" required placeholder="Rejection note required" class="w-full border-saas-border-strong text-sm focus:border-saas-navy focus:ring-saas-navy"></textarea>
                                                        <button class="w-full border border-red-700 px-4 py-3 text-sm font-semibold text-red-700 transition hover:bg-red-50">Reject payment</button>
                                                    </form>
                                                @else
                                                    <div class="rounded-lg border border-saas-border bg-saas-bg p-4">
                                                        <p class="text-sm font-semibold text-saas-navy">Payment review is complete.</p>
                                                    </div>
                                                @endif
                                                <form method="POST" action="{{ route('admin.bookings.destroy', $booking) }}" data-confirm-delete data-confirm-title="Delete booking?" data-confirm-message="Delete the booking for {{ $booking->service->name }}? This action cannot be undone.">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="w-full border border-red-700 bg-red-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-red-50">Delete booking</button>
                                                </form>
                                            </div>
                                        @endif
                                    </aside>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="mt-6">{{ $bookings->links() }}</div>

<script>
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-drawer-open]');
    if (opener) {
        document.getElementById(opener.dataset.drawerOpen)?.classList.remove('hidden');
    }

    if (event.target.closest('[data-drawer-close]')) {
        event.target.closest('[data-drawer]')?.classList.add('hidden');
    }
});
</script>
