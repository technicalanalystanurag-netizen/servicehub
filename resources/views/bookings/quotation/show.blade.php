@extends('layouts.app')

@section('content')
    <section class="max-w-3xl mx-auto px-4 py-8 sm:px-6 lg:px-8">
        <!-- Breadcrumbs -->
        <nav class="mb-6 flex items-center gap-2 text-xs text-saas-slate">
            <a href="{{ route('home') }}" class="hover:text-saas-orange-text">Home</a>
            <span class="text-saas-orange">/</span>
            <a href="{{ route('bookings.index') }}" class="hover:text-saas-orange-text">My Bookings</a>
            <span class="text-saas-orange">/</span>
            <span>Quotation {{ $quotation->reference_number }}</span>
        </nav>

        <div class="bg-white border border-saas-border rounded-2xl shadow-sm overflow-hidden">
            <!-- Header -->
            <div class="bg-saas-bg p-6 border-b border-saas-border">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                    <div>
                        <h2 class="font-display text-xl font-bold text-saas-navy">Quotation Details</h2>
                        <p class="text-sm text-saas-slate">Booking <span class="font-mono font-bold text-saas-navy">{{ $booking->tracking_code }}</span> · {{ $booking->service?->name ?? 'Service Request' }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold
                            @if($quotation->isAccepted()) bg-saas-success/10 text-saas-success
                            @elseif($quotation->isDeclined()) bg-saas-danger/10 text-saas-danger
                            @elseif($quotation->isExpired()) bg-saas-warning/10 text-saas-warning
                            @else bg-saas-orange/10 text-saas-orange
                            @endif">
                            {{ $quotation->isAccepted() ? 'Accepted' : ($quotation->isDeclined() ? 'Declined' : ($quotation->isExpired() ? 'Expired' : 'Sent')) }}
                        </span>
                        @if($quotation->isAccepted() || $quotation->isDeclined() || $quotation->isExpired())
                        @else
                        <form method="POST" action="{{ route('bookings.quotation.accept', $booking) }}" class="inline">
                            @csrf
                            <button type="submit" class="btn-primary px-6 py-2.5 text-sm">Accept Quotation</button>
                        </form>
                        <form method="POST" action="{{ route('bookings.quotation.decline', $booking) }}" class="inline">
                            @csrf
                            <button type="submit" class="btn-outline px-6 py-2.5 text-sm">Decline</button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Quotation breakdown -->
            <div class="p-6">
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="bg-saas-bg p-4 rounded-xl border border-saas-border">
                        <p class="text-xs font-semibold uppercase tracking-widest text-saas-orange-text">Government Fee</p>
                        <p class="text-lg font-bold text-saas-navy tabular-nums">₹{{ number_format((float) $quotation->government_fee, 2) }}</p>
                    </div>
                    <div class="bg-saas-bg p-4 rounded-xl border border-saas-border">
                        <p class="text-xs font-semibold uppercase tracking-widest text-saas-orange-text">Digital Cafe Service Charge</p>
                        <p class="text-lg font-bold text-saas-navy tabular-nums">₹{{ number_format((float) $quotation->cafe_service_charge, 2) }}</p>
                    </div>
                    <div class="bg-saas-bg p-4 rounded-xl border border-saas-border">
                        <p class="text-xs font-semibold uppercase tracking-widest text-saas-orange-text">Total Payable</p>
                        <p class="text-xl font-bold text-saas-navy tabular-nums">₹{{ number_format((float) $quotation->total_payable, 2) }}</p>
                    </div>
                </div>

                @if((float) $quotation->tax_amount > 0 || (float) $quotation->discount_amount > 0 || (float) $quotation->additional_charges > 0)
                <div class="mt-6 p-4 rounded-xl border border-saas-border bg-white">
                    <h3 class="font-bold text-saas-navy text-sm mb-3">Breakdown</h3>
                    <table class="w-full text-sm">
                        <tbody class="divide-y">
                            <tr>
                                <td class="text-saas-slate">Government Fee</td>
                                <td class="text-right text-saas-navy tabular-nums">₹{{ number_format((float) $quotation->government_fee, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="text-saas-slate">Digital Cafe Service Charge</td>
                                <td class="text-right text-saas-navy tabular-nums">₹{{ number_format((float) $quotation->cafe_service_charge, 2) }}</td>
                            </tr>
                            @if((float) $quotation->additional_charges > 0)
                            <tr>
                                <td class="text-saas-slate">Additional Charges</td>
                                <td class="text-right text-saas-navy tabular-nums">₹{{ number_format((float) $quotation->additional_charges, 2) }}</td>
                            </tr>
                            @endif
                            @if((float) $quotation->tax_amount > 0)
                            <tr>
                                <td class="text-saas-slate">Applicable Tax</td>
                                <td class="text-right text-saas-navy tabular-nums">₹{{ number_format((float) $quotation->tax_amount, 2) }}</td>
                            </tr>
                            @endif
                            @if((float) $quotation->discount_amount > 0)
                            <tr>
                                <td class="text-saas-slate">Discount</td>
                                <td class="text-right text-saas-danger tabular-nums">-₹{{ number_format((float) $quotation->discount_amount, 2) }}</td>
                            </tr>
                            @endif
                            <tr class="font-bold border-t border-saas-border pt-3">
                                <td class="text-saas-navy">Total Payable</td>
                                <td class="text-right text-saas-navy tabular-nums">₹{{ number_format((float) $quotation->total_payable, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                @endif

                <div class="mt-6 p-4 rounded-xl border border-saas-border bg-white">
                    <h3 class="font-bold text-saas-navy text-sm mb-3">Validity &amp; Terms</h3>
                    <p class="text-sm text-saas-slate mb-1"><strong>Valid Until:</strong> {{ $quotation->valid_until?->format('d M Y') }}</p>
                    @if($quotation->terms)
                    <p class="text-sm text-saas-slate"><strong>Terms:</strong> {{ $quotation->terms }}</p>
                    @endif
                </div>

                @if($quotation->processing_notes)
                <div class="mt-4 p-4 rounded-xl border border-saas-border bg-white">
                    <h3 class="font-bold text-saas-navy text-sm mb-3">Processing Notes</h3>
                    <p class="text-sm text-saas-slate whitespace-pre-line">{{ $quotation->processing_notes }}</p>
                </div>
                @endif

                <!-- Action messages -->
                @if($quotation->isAccepted())
                <div class="mt-6 p-4 rounded-xl border border-saas-success/20 bg-saas-success/5">
                    <p class="text-sm text-saas-success">
                        <span class="font-semibold">Accepted.</span> This quotation is now locked and immutable. You can proceed to payment.
                    </p>
                </div>
                @elseif($quotation->isDeclined())
                <div class="mt-6 p-4 rounded-xl border border-saas-danger/20 bg-saas-danger/5">
                    <p class="text-sm text-saas-danger">
                        <span class="font-semibold">Declined.</span> This quotation cannot proceed to payment.
                    </p>
                </div>
                @elseif($quotation->isExpired())
                <div class="mt-6 p-4 rounded-xl border border-saas-warning/20 bg-saas-warning/5">
                    <p class="text-sm text-saas-warning">
                        <span class="font-semibold">Expired.</span> This quotation is no longer valid. Please contact support for a revised quotation.
                    </p>
                </div>
                @else
                <div class="mt-6 p-4 rounded-xl border border-saas-orange/20 bg-saas-orange/5">
                    <p class="text-sm text-saas-orange">
                        <span class="font-semibold">Awaiting your response.</span> Please accept or decline before the validity date.
                    </p>
                </div>
                @endif
            </div>
        </div>

        @if($quotation->isAccepted() && $booking->payment_status !== 'paid')
        <div class="mt-6 text-center">
            <form id="quotation-pay-form" method="POST" action="{{ route('bookings.payment.initiate', $booking) }}" class="inline">
                @csrf
                <button type="submit" class="btn-primary px-8 py-3">Proceed to Payment</button>
            </form>
            <p id="quotation-pay-error" class="mt-3 text-sm text-saas-danger hidden" role="alert"></p>
        </div>
        <script>
            (function () {
                var form = document.getElementById('quotation-pay-form');
                if (!form) return;
                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    var button = form.querySelector('button');
                    var errorBox = document.getElementById('quotation-pay-error');
                    button.disabled = true;
                    errorBox.classList.add('hidden');
                    fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                            'Accept': 'application/json'
                        },
                        credentials: 'same-origin'
                    }).then(function (response) {
                        return response.json().then(function (data) {
                            return { ok: response.ok, data: data };
                        });
                    }).then(function (result) {
                        if (result.ok && (result.data.payment_session_id || result.data.payment_link)) {
                            openCheckout(result.data, function (message) {
                                errorBox.textContent = message;
                                errorBox.classList.remove('hidden');
                                button.disabled = false;
                            });
                            return;
                        }
                        errorBox.textContent = result.data.error || 'Payment could not be started. Please try again.';
                        errorBox.classList.remove('hidden');
                        button.disabled = false;
                    }).catch(function () {
                        errorBox.textContent = 'Payment could not be started. Please try again.';
                        errorBox.classList.remove('hidden');
                        button.disabled = false;
                    });
                });

                // Cashfree's current integration opens the hosted checkout in the
                // browser with the payment session id and the Cashfree JS SDK.
                function openCheckout(data, onError) {
                    if (data.payment_link) {
                        window.location.href = data.payment_link;
                        return;
                    }
                    if (!data.payment_session_id) {
                        onError('Payment could not be started. Please try again.');
                        return;
                    }
                    loadCashfreeSdk(function () {
                        window.Cashfree({ mode: data.cashfree_mode || 'sandbox' }).checkout({
                            paymentSessionId: data.payment_session_id,
                            redirectTarget: '_self'
                        });
                    }, function () {
                        onError('The payment gateway could not be loaded. Check your connection and try again.');
                    });
                }

                function loadCashfreeSdk(onLoad, onError) {
                    if (window.Cashfree) {
                        onLoad();
                        return;
                    }
                    var script = document.createElement('script');
                    script.src = 'https://sdk.cashfree.com/js/v3/cashfree.js';
                    script.onload = onLoad;
                    script.onerror = onError;
                    document.head.appendChild(script);
                }
            })();
        </script>
        @endif
    </section>
@endsection
