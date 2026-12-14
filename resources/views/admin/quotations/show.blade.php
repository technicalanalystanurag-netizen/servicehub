@extends('layouts.app')

@section('content')
    <section class="max-w-4xl mx-auto px-4 py-8 sm:px-6 lg:px-8">
        <!-- Breadcrumbs -->
        <nav class="mb-6 flex items-center gap-2 text-xs text-saas-slate">
            <a href="{{ route('dashboard') }}" class="hover:text-saas-orange-text">Admin</a>
            <span class="text-saas-orange">/</span>
            <a href="{{ route('bookings.index') }}" class="hover:text-saas-orange-text">Bookings</a>
            <span class="text-saas-orange">/</span>
            <span>Quotation {{ $quotation->reference_number }}</span>
        </nav>

        <div class="bg-white border border-saas-border rounded-2xl shadow-sm overflow-hidden">
            <!-- Header -->
            <div class="bg-saas-bg p-6 border-b border-saas-border">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                    <div>
                        <h2 class="font-display text-xl font-bold text-saas-navy">Quotation Management</h2>
                        <p class="text-sm text-saas-slate">Booking <span class="font-mono font-bold text-saas-navy">{{ $quotation->booking->tracking_code }}</span> · Version {{ $quotation->version }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold
                            @if($quotation->isAccepted()) bg-saas-success/10 text-saas-success
                            @elseif($quotation->isDeclined()) bg-saas-danger/10 text-saas-danger
                            @elseif($quotation->isExpired()) bg-saas-warning/10 text-saas-warning
                            @elseif($quotation->status === 'sent') bg-saas-orange/10 text-saas-orange
                            @else bg-saas-slate/10 text-saas-slate
                            @endif">
                            {{ ucfirst(str_replace('_', ' ', $quotation->status)) }}
                        </span>
                        @if($quotation->status === 'draft')
                        <form method="POST" action="{{ route('admin.quotations.send', $quotation) }}" class="inline" style="display:inline">
                            @csrf
                            <button type="submit" class="btn-primary px-6 py-2.5 text-sm">Send to Customer</button>
                        </form>
                        @elseif($quotation->status === 'sent')
                        <form method="POST" action="{{ route('admin.quotations.update', $quotation) }}" class="inline">
                            @csrf
                            @method('PUT')
                            <button type="submit" class="btn-outline px-6 py-2.5 text-sm">Revise</button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Quotation form (editable when draft) -->
            <div class="p-6">
                <form method="POST" action="{{ $quotation->status === 'draft' ? route('admin.quotations.update', $quotation) : '#' }}" @if($quotation->status !== 'draft') disabled @endif>
                    @csrf
                    @if($quotation->status === 'draft') @method('PUT') @endif

                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="col-span-full">
                            <label class="form-label">Service Description</label>
                            <textarea name="service_description" rows="3" class="form-input {{ $errors->has('service_description') ? 'form-input-error' : '' }}" required>{{ old('service_description', $quotation->service_description) }}</textarea>
                            @error('service_description') <p class="form-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="form-label">Government Fee (₹)</label>
                            <input type="number" step="0.01" name="government_fee" value="{{ old('government_fee', $quotation->government_fee) }}" class="form-input {{ $errors->has('government_fee') ? 'form-input-error' : '' }}" required placeholder="0.00">
                            <p class="form-hint">Stored separately - never becomes Digital Cafe revenue.</p>
                            @error('government_fee') <p class="form-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="form-label">Digital Cafe Service Charge (₹)</label>
                            <input type="number" step="0.01" name="cafe_service_charge" value="{{ old('cafe_service_charge', $quotation->cafe_service_charge) }}" class="form-input {{ $errors->has('cafe_service_charge') ? 'form-input-error' : '' }}" required placeholder="0.00">
                            @error('cafe_service_charge') <p class="form-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="form-label">Additional Charges (₹)</label>
                            <input type="number" step="0.01" name="additional_charges" value="{{ old('additional_charges', $quotation->additional_charges) }}" class="form-input" placeholder="0.00">
                        </div>

                        <div>
                            <label class="form-label">Tax Amount (₹)</label>
                            <input type="number" step="0.01" name="tax_amount" value="{{ old('tax_amount', $quotation->tax_amount) }}" class="form-input" placeholder="0.00">
                        </div>

                        <div>
                            <label class="form-label">Discount (₹)</label>
                            <input type="number" step="0.01" name="discount_amount" value="{{ old('discount_amount', $quotation->discount_amount) }}" class="form-input" placeholder="0.00">
                        </div>

                        <div>
                            <label class="form-label">Valid Until</label>
                            <input type="date" name="valid_until" value="{{ old('valid_until', $quotation->valid_until?->format('Y-m-d')) }}" class="form-input {{ $errors->has('valid_until') ? 'form-input-error' : '' }}" required>
                            @error('valid_until') <p class="form-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="col-span-full">
                            <label class="form-label">Terms &amp; Processing Notes</label>
                            <textarea name="processing_notes" rows="4" class="form-input">{{ old('processing_notes', $quotation->processing_notes) }}</textarea>
                        </div>

                        <div class="col-span-full">
                            <label class="form-label">Customer Terms</label>
                            <textarea name="terms" rows="3" class="form-input">{{ old('terms', $quotation->terms) }}</textarea>
                        </div>
                    </div>

                    @if($quotation->status === 'draft')
                    <div class="mt-6 flex gap-3">
                        <button type="submit" class="btn-primary px-8 py-3">Save Quotation</button>
                        <a href="{{ route('bookings.index') }}" class="btn-outline px-8 py-3">Cancel</a>
                    </div>
                    @endif
                </form>

                @if($quotation->status !== 'draft')
                <div class="mt-6 p-4 rounded-xl border border-saas-border bg-white">
                    <h3 class="font-bold text-saas-navy text-sm mb-3">Quotation Values (Immutable Once Accepted)</h3>
                    <table class="w-full text-sm divide-y">
                        <tbody>
                            <tr>
                                <td class="text-saas-slate py-2">Government Fee</td>
                                <td class="text-right text-saas-navy tabular-nums py-2">₹{{ number_format((float) $quotation->government_fee, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="text-saas-slate py-2">Digital Cafe Service Charge</td>
                                <td class="text-right text-saas-navy tabular-nums py-2">₹{{ number_format((float) $quotation->cafe_service_charge, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="text-saas-slate py-2">Total Payable</td>
                                <td class="text-right font-bold text-saas-navy tabular-nums py-2">₹{{ number_format((float) $quotation->total_payable, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
        </div>

        <!-- Revision history -->
        @if($quotation->revisions->count() > 0)
        <div class="mt-6">
            <h3 class="font-bold text-saas-navy text-sm mb-3">Revision History</h3>
            <div class="bg-white border border-saas-border rounded-xl overflow-hidden">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-saas-bg">
                            <th class="px-4 py-2 text-left text-xs font-semibold text-saas-slate">Reference</th>
                            <th class="px-4 py-2 text-left text-xs font-semibold text-saas-slate">Version</th>
                            <th class="px-4 py-2 text-left text-xs font-semibold text-saas-slate">Status</th>
                            <th class="px-4 py-2 text-left text-xs font-semibold text-saas-slate">Total Payable</td>
                            <th class="px-4 py-2 text-left text-xs font-semibold text-saas-slate">Created By</th>
                            <th class="px-4 py-2 text-left text-xs font-semibold text-saas-slate">Created At</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach([$quotation->previousVersion, ...$quotation->revisions] as $rev)
                        @if($rev)
                        <tr>
                            <td class="px-4 py-3 text-saas-navy font-mono">{{ $rev->reference_number }}</td>
                            <td class="px-4 py-3 text-saas-slate">v{{ $rev->version }}</td>
                            <td class="px-4 py-3 text-saas-slate">{{ ucfirst(str_replace('_', ' ', $rev->status)) }}</td>
                            <td class="px-4 py-3 text-right text-saas-navy tabular-nums">₹{{ number_format((float) $rev->total_payable, 2) }}</td>
                            <td class="px-4 py-3 text-saas-slate">{{ $rev->creator?->name ?? 'Admin' }}</td>
                            <td class="px-4 py-3 text-saas-slate">{{ $rev->created_at?->format('d M Y, H:i') }}</td>
                        </tr>
                        @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </section>
@endsection
