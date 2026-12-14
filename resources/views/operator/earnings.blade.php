@extends('operator.layout')

@section('content')
<div class="space-y-8">
    <!-- Earnings Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-saas-surface p-6 rounded-lg-xl shadow-sm border border-saas-border">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-saas-slate">Today's Earnings</p>
                    <h3 class="text-2xl font-bold text-saas-navy mt-1">₹{{ number_format($earnings['today'], 2) }}</h3>
                </div>
                <div class="bg-saas-orange/10 text-saas-orange-text p-3 rounded-lg-xl">
                    <i data-lucide="calendar-day" class="w-6 h-6"></i>
                </div>
            </div>
        </div>

        <div class="bg-saas-surface p-6 rounded-lg-xl shadow-sm border border-saas-border">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-saas-slate">This Week</p>
                    <h3 class="text-2xl font-bold text-saas-navy mt-1">₹{{ number_format($earnings['week'], 2) }}</h3>
                </div>
                <div class="bg-saas-success/10 text-saas-success p-3 rounded-lg-xl">
                    <i data-lucide="calendar-week" class="w-6 h-6"></i>
                </div>
            </div>
        </div>

        <div class="bg-saas-surface p-6 rounded-lg-xl shadow-sm border border-saas-border">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-saas-slate">This Month</p>
                    <h3 class="text-2xl font-bold text-saas-navy mt-1">₹{{ number_format($earnings['month'], 2) }}</h3>
                </div>
                <div class="bg-saas-navy/10 text-saas-navy p-3 rounded-lg-xl">
                    <i data-lucide="calendar" class="w-6 h-6"></i>
                </div>
            </div>
        </div>

        <div class="bg-saas-surface p-6 rounded-lg-xl shadow-sm border border-saas-border">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-saas-slate">Lifetime Total</p>
                    <h3 class="text-2xl font-bold text-saas-navy mt-1">₹{{ number_format($earnings['lifetime'], 2) }}</h3>
                </div>
                <div class="bg-saas-orange/10 text-saas-orange-text p-3 rounded-lg-xl">
                    <i data-lucide="trending-up" class="w-6 h-6"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Payout Status -->
    <div class="bg-saas-surface rounded-lg-xl shadow-sm border border-saas-border overflow-hidden">
        <div class="px-6 py-4 border-b border-saas-border flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-lg font-bold text-saas-navy flex items-center gap-2">
                <i data-lucide="credit-card" class="w-5 h-5 text-saas-orange-text"></i>
                Payout Status
            </h2>
            <div class="flex items-center gap-4">
                <span class="inline-flex items-center gap-2 px-4 py-2 rounded-lg-full bg-saas-success/10 text-saas-success font-medium">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                    Paid: ₹{{ number_format($payout['paid'], 2) }}
                </span>
                <span class="inline-flex items-center gap-2 px-4 py-2 rounded-lg-full bg-saas-warning/10 text-saas-warning font-medium">
                    <i data-lucide="clock" class="w-4 h-4"></i>
                    Pending: ₹{{ number_format($payout['pending'], 2) }}
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-saas-bg">
                    <tr>
                        <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Period</th>
                        <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Earned</th>
                        <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Paid</th>
                        <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Pending</th>
                        <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Payout Date</th>
                        <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach($payoutHistory as $payout)
                        <tr>
                            <td class="px-6 py-4 font-mono text-sm">{{ $payout->period }}</td>
                            <td class="px-6 py-4 font-semibold text-saas-navy">₹{{ number_format($payout->earned, 2) }}</td>
                            <td class="px-6 py-4 text-saas-success">₹{{ number_format($payout->paid, 2) }}</td>
                            <td class="px-6 py-4 text-saas-warning">₹{{ number_format($payout->pending, 2) }}</td>
                            <td class="px-6 py-4 text-sm text-saas-slate">{{ $payout->payout_date ? $payout->payout_date->format('d M Y') : '—' }}</td>
                            <td class="px-6 py-4">
                                @switch($payout->status)
                                    @case('paid')
                                        <span class="px-2 py-1 inline-flex leading-tight rounded-lg-full bg-saas-success/10 text-saas-success">Paid</span>
                                        @break
                                    @case('pending')
                                        <span class="px-2 py-1 inline-flex leading-tight rounded-lg-full bg-saas-warning/10 text-saas-warning">Pending</span>
                                        @break
                                    @case('processing')
                                        <span class="px-2 py-1 inline-flex leading-tight rounded-lg-full bg-saas-orange/10 text-saas-orange-text">Processing</span>
                                        @break
                                    @default
                                        <span class="px-2 py-1 inline-flex leading-tight rounded-lg-full bg-saas-bg text-saas-navy-muted">Pending</span>
                                @endswitch
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Work History & Ledger -->
    <div class="bg-saas-surface rounded-lg-xl shadow-sm border border-saas-border overflow-hidden">
        <div class="px-6 py-4 border-b border-saas-border flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-lg font-bold text-saas-navy flex items-center gap-2">
                <i data-lucide="clipboard-list" class="w-5 h-5 text-saas-orange-text"></i>
                Work History & Earnings Ledger
            </h2>
            <div class="flex items-center gap-2">
                <a href="{{ route('operator.earnings.export') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-saas-navy text-white text-sm font-medium hover:bg-saas-navy-light transition">
                    <i data-lucide="download" class="w-4 h-4"></i>
                    Export CSV
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-saas-bg">
                    <tr>
                        <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Date</th>
                        <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Tracking Code</th>
                        <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Customer</th>
                        <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Service</th>
                        <th class="px-6 py-3 text-right font-medium text-saas-navy-muted">Amount</th>
                        <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Payout Status</th>
                        <th class="px-6 py-3 text-left font-medium text-saas-navy-muted">Completed</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($workHistory as $task)
                        <tr class="hover:bg-saas-bg/50 transition-colors">
                            <td class="px-6 py-4 text-sm text-saas-slate">{{ $task->completed_at ? $task->completed_at->format('d M Y') : '—' }}</td>
                            <td class="px-6 py-4 font-mono text-sm">{{ $task->booking->tracking_code }}</td>
                            <td class="px-6 py-4">{{ $task->booking->customer_name }}</td>
                            <td class="px-6 py-4">{{ $task->booking->service->name }}</td>
                            <td class="px-6 py-4 font-semibold text-saas-navy text-right">₹{{ number_format($task->operator_share ?? $task->booking->total_amount ?? 0, 2) }}</td>
                            <td class="px-6 py-4">
                                @switch($task->payout_status ?? 'pending')
                                    @case('paid')
                                        <span class="px-2 py-1 inline-flex leading-tight rounded-lg-full bg-saas-success/10 text-saas-success">Paid</span>
                                        @break
                                    @case('pending')
                                        <span class="px-2 py-1 inline-flex leading-tight rounded-lg-full bg-saas-warning/10 text-saas-warning">Pending</span>
                                        @break
                                    @case('processing')
                                        <span class="px-2 py-1 inline-flex leading-tight rounded-lg-full bg-saas-orange/10 text-saas-orange-text">Processing</span>
                                        @break
                                    @default
                                        <span class="px-2 py-1 inline-flex leading-tight rounded-lg-full bg-saas-bg text-saas-navy-muted">Pending</span>
                                @endswitch
                            </td>
                            <td class="px-6 py-4 text-sm text-saas-slate">{{ $task->completed_at ? $task->completed_at->format('d M Y') : '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-saas-slate">
                                No completed tasks yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            {{ $workHistory->links() }}
        </div>
    </div>

    <!-- Performance Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-saas-surface p-6 rounded-lg-xl shadow-sm border border-saas-border">
            <h3 class="text-lg font-bold text-saas-navy mb-4 flex items-center gap-2">
                <i data-lucide="target" class="w-5 h-5 text-saas-orange-text"></i>
                Performance Metrics
            </h3>
            <div class="space-y-4">
                <div>
                    <div class="flex justify-between text-sm mb-1">
                        <span class="text-saas-slate">Completion Rate</span>
                        <span class="font-semibold text-saas-navy">{{ $metrics['completion_rate'] }}%</span>
                    </div>
                    <div class="h-2 bg-saas-bg rounded-full overflow-hidden">
                        <div class="h-full bg-saas-orange rounded-full transition-all duration-500" style="width: {{ $metrics['completion_rate'] }}%"></div>
                    </div>
                </div>
                <div>
                    <div class="flex justify-between text-sm mb-1">
                        <span class="text-saas-slate">Avg. Completion Time</span>
                        <span class="font-semibold text-saas-navy">{{ $metrics['avg_completion_hours'] }} hrs</span>
                    </div>
                    <div class="h-2 bg-saas-bg rounded-full overflow-hidden">
                        <div class="h-full bg-saas-success rounded-full transition-all duration-500" style="width: {{ min(100, 100 - ($metrics['avg_completion_hours'] / 48 * 100)) }}%"></div>
                    </div>
                </div>
                <div>
                    <div class="flex justify-between text-sm mb-1">
                        <span class="text-saas-slate">Customer Rating</span>
                        <span class="font-semibold text-saas-navy">{{ $metrics['avg_rating'] }}/5.0</span>
                    </div>
                    <div class="h-2 bg-saas-bg rounded-full overflow-hidden">
                        <div class="h-full bg-saas-warning rounded-full transition-all duration-500" style="width: {{ ($metrics['avg_rating'] / 5) * 100 }}%"></div>
                    </div>
                </div>
                <div>
                    <div class="flex justify-between text-sm mb-1">
                        <span class="text-saas-slate">On-Time Delivery</span>
                        <span class="font-semibold text-saas-navy">{{ $metrics['on_time_rate'] }}%</span>
                    </div>
                    <div class="h-2 bg-saas-bg rounded-full overflow-hidden">
                        <div class="h-full bg-saas-navy rounded-full transition-all duration-500" style="width: {{ $metrics['on_time_rate'] }}%"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-saas-surface p-6 rounded-lg-xl shadow-sm border border-saas-border">
            <h3 class="text-lg font-bold text-saas-navy mb-4 flex items-center gap-2">
                <i data-lucide="bar-chart-2" class="w-5 h-5 text-saas-orange-text"></i>
                Monthly Earnings Trend
            </h3>
            <div class="h-48 relative">
                <canvas id="earningsChart"></canvas>
            </div>
        </div>

        <div class="bg-saas-surface p-6 rounded-lg-xl shadow-sm border border-saas-border">
            <h3 class="text-lg font-bold text-saas-navy mb-4 flex items-center gap-2">
                <i data-lucide="pie-chart" class="w-5 h-5 text-saas-orange-text"></i>
                Earnings by Service Category
            </h3>
            <div class="h-48 relative">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    lucide.createIcons();
    
    // Earnings Trend Chart
    const earningsCtx = document.getElementById('earningsChart');
    if (earningsCtx) {
        new Chart(earningsCtx, {
            type: 'line',
            data: {
                labels: @json($chartData['labels']),
                datasets: [{
                    label: 'Earnings (₹)',
                    data: @json($chartData['earnings']),
                    borderColor: '#ea580c',
                    backgroundColor: 'rgba(234, 88, 12, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#ea580c',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1e1e2e',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: '#ea580c',
                        borderWidth: 1,
                        padding: 12,
                        callbacks: {
                            label: (ctx) => `₹${ctx.parsed.y.toLocaleString()}`
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: 'rgba(30, 30, 46, 0.1)' },
                        ticks: { color: '#6b7280' }
                    },
                    y: {
                        grid: { color: 'rgba(30, 30, 46, 0.1)' },
                        ticks: { 
                            color: '#6b7280',
                            callback: (value) => '₹' + value.toLocaleString()
                        }
                    }
                },
                interaction: { intersect: false, mode: 'index' }
            }
        });
    }

    // Category Chart
    const categoryCtx = document.getElementById('categoryChart');
    if (categoryCtx) {
        new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: @json($chartData['categoryLabels']),
                datasets: [{
                    data: @json($chartData['categoryData']),
                    backgroundColor: [
                        '#ea580c', '#1e1e2e', '#2d6a4f', '#1e40af', '#92400e', '#7c3aed', '#0891b2', '#be123c'
                    ],
                    borderWidth: 0,
                    hoverOffset: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#6b7280',
                            padding: 16,
                            font: { size: 12 },
                            usePointStyle: true,
                            pointStyle: 'circle'
                        }
                    },
                    tooltip: {
                        backgroundColor: '#1e1e2e',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        padding: 12,
                        callbacks: {
                            label: (ctx) => {
                                const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                                const percent = ((ctx.parsed / total) * 100).toFixed(1);
                                return `${ctx.label}: ₹${ctx.parsed.toLocaleString()} (${percent}%)`;
                            }
                        }
                    }
                },
                cutout: '60%',
            }
        });
    }
});
</script>
@endsection