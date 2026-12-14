@extends('layouts.app')

@section('content')
    <section class="max-w-5xl mx-auto px-4 py-8 sm:px-6 lg:px-8">
        <!-- Breadcrumbs -->
        <nav class="mb-6 flex items-center gap-2 text-xs text-saas-slate">
            <a href="{{ route('dashboard') }}" class="hover:text-saas-orange-text">Admin</a>
            <span class="text-saas-orange">/</span>
            <a href="{{ route('admin.settlements.index') }}" class="hover:text-saas-orange-text">Settlements</a>
            <span class="text-saas-orange">/</span>
            <span>{{ $settlement->reference_number }}</span>
        </nav>

        <div class="bg-white border border-saas-border rounded-2xl shadow-sm overflow-hidden">
            <!-- Header -->
            <div class="bg-saas-bg p-6 border-b border-saas-border">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                    <div>
                        <h2 class="font-display text-xl font-bold text-saas-navy">Settlement {{ $settlement->reference_number }}</h2>
                        <p class="text-sm text-saas-slate">Operator: <span class="font-semibold text-saas-navy">{{ $settlement->operator?->name }}</span> ({{ $settlement->operator?->specialization }})</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold
                            @if($settlement->status === 'pending_review') bg-saas-orange/10 text-saas-orange
                            @elseif($settlement->status === 'approved') bg-saas-success/10 text-saas-success
                            @elseif($settlement->status === 'processing') bg-saas-warning/10 text-saas-warning
                            @elseif($settlement->status === 'paid') bg-saas-success/10 text-saas-success
                            @elseif($settlement->status === 'failed') bg-saas-danger/10 text-saas-danger
                            @elseif($settlement->status === 'reversed') bg-saas-slate/10 text-saas-slate
                            @endif">
                            {{ ucfirst(str_replace('_', ' ', $settlement->status)) }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Summary -->
            <div class="p-6">
                <div class="grid gap-4 sm:grid-cols-4 mb-6">
                    <div class="bg-saas-bg p-4 rounded-xl border border-saas-border">
                        <p class="text-xs font-bold uppercase tracking-widest text-saas-orange-text">Gross Service Revenue</p>
                        <p class="text-lg font-bold text-saas-navy tabular-nums">?{{ number_format((float) $settlement->gross_service_revenue, 2) }}</p>
                    </div>
                    <div class="bg-saas-bg p-4 rounded-xl border border-saas-border">
                        <p class="text-xs font-bold uppercase tracking-widest text-saas-orange-text">Operator Payable</p>
                        <p class="text-lg font-bold text-saas-navy tabular-nums">?{{ number_format((float) $settlement->operator_payable, 2) }}</p>
                    </div>
                    <div class="bg-saas-bg p-4 rounded-xl border border-saas-border">
                        <p class="text-xs font-bold uppercase tracking-widest text-saas-orange-text">Company Share</p>
                        <p class="text-lg font-bold text-saas-navy tabular-nums">?{{ number_format((float) $settlement->company_share, 2) }}</p>
                    </div>
                    <div class="bg-saas-bg p-4 rounded-xl border border-saas-border">
                        <p class="text-xs font-bold uppercase tracking-widest text-saas-orange-text">Net Collection</p>
                        <p class="text-lg font-bold text-saas-navy tabular-nums">?{{ number_format((float) $settlement->net_collection, 2) }}</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-4">
                    <div class="bg-saas-bg p-4 rounded-xl border border-saas-border">
                        <p class="text-xs font-bold uppercase tracking-widest text-saas-orange-text">Tax Liability</p>
                        <p class="text-lg font-bold text-saas-navy tabular-nums">?{{ number_format((float) $settlement->tax_liability, 2) }}</p>
                    </div>
                    <div class="bg-saas-bg p-4 rounded-xl border border-saas-border">
                        <p class="text-xs font-bold uppercase tracking-widest text-saas-orange-text">Gateway Fees</p>
                        <p class="text-lg font-bold text-saas-navy tabular-nums">?{{ number_format((float) $settlement->gateway_fees, 2) }}</p>
                    </div>
                    <div class="bg-saas-bg p-4 rounded-xl border border-saas-border">
                        <p class="text-xs font-bold uppercase tracking-widest text-saas-orange-text">Approved By</p>
                        <p class="text-lg font-bold text-saas-navy">{{ $settlement->approver?->name ?? 'Pending' }}</p>
                    </div>
                    <div class="bg-saas-bg p-4 rounded-xl border border-saas-border">
                        <p class="text-xs font-bold uppercase tracking-widest text-saas-orange-text">Processed By</p>
                        <p class="text-lg font-bold text-saas-navy">{{ $settlement->processor?->name ?? 'Pending' }}</p>
                    </div>
                </div>

                @if($settlement->notes)
                <div class="mt-6 p-4 rounded-xl border border-saas-border bg-white">
                    <h3 class="font-bold text-saas-navy text-sm mb-3">Notes</h3>
                    <p class="text-sm text-saas-slate whitespace-pre-line">{{ $settlement->notes }}</p>
                </div>
                @endif

                @if($settlement->reversal_reason)
                <div class="mt-4 p-4 rounded-xl border border-saas-danger/20 bg-saas-danger/5">
                    <h3 class="font-bold text-saas-danger text-sm mb-3">Reversal Reason</h3>
                    <p class="text-sm text-saas-slate">{{ $settlement->reversal_reason }}</p>
                </div>
                @endif
            </div>

            <!-- Settlement items -->
            <div class="border-t border-saas-border">
                <div class="p-6">
                    <h3 class="font-bold text-saas-navy text-sm mb-4">Settlement Items ({{ $settlement->items->count() }})</h3>
                    <table class="w-full text-sm divide-y divide-saas-border">
                        <thead>
                            <tr class="bg-saas-bg">
                                <th class="px-4 py-3 text-left text-xs font-semibold text-saas-slate">Booking</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-saas-slate">Service</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-saas-slate">Cafe Charge</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-saas-slate">Operator Earning</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-saas-slate">Company Share</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold text-saas-slate">Commission</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($settlement->items as $item)
                            <tr>
                                <td class="px-4 py-3 text-saas-navy font-mono">{{ $item->booking->tracking_code }}</td>
                                <td class="px-4 py-3 text-saas-slate">{{ $item->booking->service?->name ?? 'N/A' }}</td>
                                <td class="px-4 py-3 text-right text-saas-navy tabular-nums">?{{ number_format((float) $item->cafe_service_charge, 2) }}</td>
                                <td class="px-4 py-3 text-right text-saas-navy tabular-nums">?{{ number_format((float) $item->operator_earning, 2) }}</td>
                                <td class="px-4 py-3 text-right text-saas-navy tabular-nums">?{{ number_format((float) $item->company_share, 2) }}</td>
                                <td class="px-4 py-3 text-center text-saas-slate">{{ $item->commission_value }}%</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="bg-saas-bg font-bold border-t border-saas-border">
                                <td class="px-4 py-3 text-right text-saas-navy" colspan="2">Totals</td>
                                <td class="px-4 py-3 text-right text-saas-navy tabular-nums">?{{ number_format(array_sum($settlement->items->map->cafe_service_charge->all()), 2) }}</td>
                                <td class="px-4 py-3 text-right text-saas-navy tabular-nums">?{{ number_format(array_sum($settlement->items->map->operator_earning->all()), 2) }}</td>
                                <td class="px-4 py-3 text-right text-saas-navy tabular-nums">?{{ number_format(array_sum($settlement->items->map->company_share->all()), 2) }}</td>
                                <td class="px-4 py-3 text-center text-saas-slate"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Actions -->
            <div class="bg-white p-6 border-t border-saas-border">
                <div class="flex flex-col sm:flex-row gap-3 justify-end">
                    @if($settlement->status === 'pending_review')
                    <form method="POST" action="{{ route('admin.settlements.approve', $settlement) }}" class="inline">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn-primary px-8 py-2.5">Approve Settlement</button>
                    </form>
                    @elseif($settlement->status === 'approved')
                    <form method="POST" action="{{ route('admin.settlements.process', $settlement) }}" class="inline">
                        @csrf
                        @method('PATCH')
                        <label class="form-label block mb-2 text-sm font-medium text-saas-slate">Processing Evidence (e.g., bank transfer reference):</label>
                        <input type="text" name="evidence" class="form-input w-full sm:w-64 mb-3 sm:mb-0" placeholder="Bank transfer reference / UTR" required>
                        <button type="submit" class="btn-primary px-8 py-2.5">Mark as Paid</button>
                    </form>
                    @elseif($settlement->status === 'paid')
                    <form method="POST" action="{{ route('admin.settlements.reverse', $settlement) }}" class="inline">
                        @csrf
                        @method('PATCH')
                        <label class="form-label block mb-2 text-sm font-medium text-saas-slate">Reversal Reason:</label>
                        <input type="text" name="reversal_reason" class="form-input w-full sm:w-64 mb-3 sm:mb-0" placeholder="Reason for reversal" required>
                        <button type="submit" class="btn-outline px-8 py-2.5 text-saas-danger">Reverse Settlement</button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
