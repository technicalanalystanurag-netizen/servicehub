@extends('layouts.app')

@section('content')
    <section class="max-w-6xl mx-auto px-4 py-8 sm:px-6 lg:px-8">
        <!-- Breadcrumbs -->
        <nav class="mb-6 flex items-center gap-2 text-xs text-saas-slate">
            <a href="{{ route('dashboard') }}" class="hover:text-saas-orange-text">Admin</a>
            <span class="text-saas-orange">/</span>
            <span>Settlement Desk</span>
        </nav>

        <h2 class="font-display text-xl font-bold text-saas-navy mb-2">Settlement Desk</h2>
        <p class="text-sm text-saas-slate mb-6">Calculate, approve, and process operator settlements.</p>

        <!-- Stats -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-8">
            <div class="bg-white p-5 rounded-xl border border-saas-border shadow-sm">
                <p class="text-xs font-bold uppercase tracking-widest text-saas-orange-text">Pending Review</p>
                <p class="text-2xl font-bold text-saas-navy tabular-nums">{{ $stats['pending_review'] }}</p>
            </div>
            <div class="bg-white p-5 rounded-xl border border-saas-border shadow-sm">
                <p class="text-xs font-bold uppercase tracking-widest text-saas-orange-text">Approved</p>
                <p class="text-2xl font-bold text-saas-navy tabular-nums">{{ $stats['approved'] }}</p>
            </div>
            <div class="bg-white p-5 rounded-xl border border-saas-border shadow-sm">
                <p class="text-xs font-bold uppercase tracking-widest text-saas-orange-text">Processing</p>
                <p class="text-2xl font-bold text-saas-navy tabular-nums">{{ $stats['processing'] }}</p>
            </div>
            <div class="bg-white p-5 rounded-xl border border-saas-border shadow-sm">
                <p class="text-xs font-bold uppercase tracking-widest text-saas-orange-text">Operator Payable Balance</p>
                <p class="text-2xl font-bold text-saas-navy tabular-nums">₹{{ number_format((float) $stats['operator_payable_balance'], 2) }}</p>
            </div>
        </div>

        <!-- Calculate settlement form -->
        <div class="bg-white border border-saas-border rounded-2xl shadow-sm p-6 mb-8">
            <h3 class="font-bold text-saas-navy text-sm mb-4">Calculate New Settlement</h3>
            <form method="POST" action="{{ route('admin.settlements.calculate') }}">
                @csrf
                <div class="grid gap-4 sm:grid-cols-3 items-end">
                    <div>
                        <label class="form-label">Operator</label>
                        <select name="operator_id" class="form-input w-full" required>
                            <option value="">Select an approved operator</option>
                            @foreach(App\Models\Operator::approved()->orderBy('name')->get() as $operator)
                                <option value="{{ $operator->id }}">{{ $operator->name }} ({{ $operator->specialization }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-sm-2">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" rows="3" class="form-input w-full" placeholder="Optional notes for this settlement"></textarea>
                    </div>
                    <div class="col-span-3 sm:col-span-1">
                        <button type="submit" class="btn-primary w-full">Calculate Settlement</button>
                    </div>
                </div>
                <p class="form-hint mt-3">Includes completed, paid bookings assigned to this operator that have not yet been settled.</p>
            </form>
        </div>

        <!-- Settlement list -->
        <div class="bg-white border border-saas-border rounded-2xl shadow-sm overflow-hidden">
            <div class="p-6 border-b border-saas-border">
                <h3 class="font-bold text-saas-navy text-sm">Settlement Batches</h3>
            </div>
            <table class="w-full text-sm divide-y divide-saas-border">
                <thead>
                    <tr class="bg-saas-bg">
                        <th class="px-4 py-3 text-left text-xs font-semibold text-saas-slate">Reference</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-saas-slate">Operator</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-saas-slate">Status</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-saas-slate">Operator Payable</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-saas-slate">Company Share</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-saas-slate">Net Collection</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-saas-slate">Created</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-saas-slate">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($settlements as $settlement)
                    <tr>
                        <td class="px-4 py-3 text-saas-navy font-mono">{{ $settlement->reference_number }}</td>
                        <td class="px-4 py-3 text-saas-slate">{{ $settlement->operator?->name }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded text-xs font-semibold
                                @if($settlement->status === 'pending_review') bg-saas-orange/10 text-saas-orange
                                @elseif($settlement->status === 'approved') bg-saas-success/10 text-saas-success
                                @elseif($settlement->status === 'processing') bg-saas-warning/10 text-saas-warning
                                @elseif($settlement->status === 'paid') bg-saas-success/10 text-saas-success
                                @elseif($settlement->status === 'failed') bg-saas-danger/10 text-saas-danger
                                @elseif($settlement->status === 'reversed') bg-saas-slate/10 text-saas-slate
                                @endif">
                                {{ ucfirst(str_replace('_', ' ', $settlement->status)) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right text-saas-navy tabular-nums">₹{{ number_format((float) $settlement->operator_payable, 2) }}</td>
                        <td class="px-4 py-3 text-right text-saas-navy tabular-nums">₹{{ number_format((float) $settlement->company_share, 2) }}</td>
                        <td class="px-4 py-3 text-right text-saas-navy tabular-nums">₹{{ number_format((float) $settlement->net_collection, 2) }}</td>
                        <td class="px-4 py-3 text-saas-slate">{{ $settlement->created_at?->format('d M Y, H:i') }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.settlements.show', $settlement) }}" class="text-sm font-semibold text-saas-orange-text hover:underline">View</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-saas-slate">No settlement batches yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
            {{ $settlements->links() }}
        </div>
    </section>
@endsection
