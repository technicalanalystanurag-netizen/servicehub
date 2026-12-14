@extends('layouts.app')

@section('content')
<section class="mb-8">
    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-navy-muted">Admin Contact Submissions</p>
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-saas-navy">Citizen Messages</h1>
            <p class="mt-5 max-w-2xl leading-7 text-saas-slate">View and manage all contact form submissions from citizens.</p>
        </div>
        <a href="{{ route('admin.contact-submissions.index') }}" class="w-fit rounded-md border border-saas-border-strong px-5 py-3 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Refresh</a>
    </div>
</section>

<!-- Stats Cards -->
<section class="grid gap-4 md:grid-cols-2 lg:grid-cols-5 mb-8">
    <article class="rounded-xl border border-saas-border bg-saas-surface p-6 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-slate-light">Total Submissions</p>
        <p class="mt-4 text-3xl font-semibold tracking-tight text-saas-navy">{{ $stats['total'] }}</p>
    </article>
    <article class="rounded-xl border border-saas-border bg-saas-surface p-6 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-orange-text">New</p>
        <p class="mt-4 text-3xl font-semibold tracking-tight text-saas-orange">{{ $stats['new'] }}</p>
    </article>
    <article class="rounded-xl border border-saas-border bg-saas-surface p-6 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Read</p>
        <p class="mt-4 text-3xl font-semibold tracking-tight text-saas-navy">{{ $stats['read'] }}</p>
    </article>
    <article class="rounded-xl border border-saas-border bg-saas-surface p-6 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy">Replied</p>
        <p class="mt-4 text-3xl font-semibold tracking-tight text-saas-navy">{{ $stats['replied'] }}</p>
    </article>
    <article class="rounded-xl border border-saas-border bg-saas-surface p-6 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Closed</p>
        <p class="mt-4 text-3xl font-semibold tracking-tight text-saas-navy">{{ $stats['closed'] }}</p>
    </article>
</section>

<!-- Filters -->
<form method="GET" action="{{ route('admin.contact-submissions.index') }}" class="mb-8 rounded-xl border border-saas-border bg-saas-surface p-6 shadow-sm">
    <div class="grid gap-4 md:grid-cols-4">
        <div>
            <label for="q" class="block text-sm font-semibold text-saas-navy-muted mb-1">Search</label>
            <input type="text" id="q" name="q" value="{{ $filters['q'] }}" placeholder="Name, email, mobile, message..."
                class="mt-2 min-h-11 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
        </div>
        <div>
            <label for="status" class="block text-sm font-semibold text-saas-navy-muted mb-1">Status</label>
            <select id="status" name="status" class="mt-2 min-h-11 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
                <option value="">All statuses</option>
                <option value="new" @selected($filters['status'] === 'new')>New</option>
                <option value="read" @selected($filters['status'] === 'read')>Read</option>
                <option value="replied" @selected($filters['status'] === 'replied')>Replied</option>
                <option value="closed" @selected($filters['status'] === 'closed')>Closed</option>
            </select>
        </div>
        <div>
            <label for="topic" class="block text-sm font-semibold text-saas-navy-muted mb-1">Topic</label>
            <select id="topic" name="topic" class="mt-2 min-h-11 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
                <option value="">All topics</option>
                @foreach($topics as $key => $label)
                    <option value="{{ $key }}" @selected($filters['topic'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end">
            <button class="mt-2 w-full rounded-md border border-saas-navy bg-saas-navy px-5 py-3 text-sm font-bold text-white transition hover:bg-white hover:text-saas-navy">Filter</button>
        </div>
    </div>
</form>

<!-- Submissions Table -->
<div class="overflow-x-auto rounded-xl border border-saas-border bg-white shadow-sm">
    <table class="min-w-full text-sm">
        <thead class="bg-saas-bg">
            <tr class="border-b border-saas-border text-left text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">
                <th class="px-5 py-3">Name</th>
                <th class="px-5 py-3">Email</th>
                <th class="px-5 py-3">Mobile</th>
                <th class="px-5 py-3">Topic</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3">Date</th>
                <th class="px-5 py-4">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-saas-border">
            @forelse($submissions as $submission)
                <tr class="align-top hover:bg-saas-bg">
                    <td class="px-5 py-4">
                        <div class="font-semibold text-saas-navy">{{ $submission->name }}</div>
                        <div class="mt-1 text-xs text-saas-navy-muted">{{ $submission->email }}</div>
                    </td>
                    <td class="px-5 py-4 font-mono text-saas-navy">{{ $submission->mobile }}</td>
                    <td class="px-5 py-4 text-saas-slate">{{ $topics[$submission->topic] ?? $submission->topic }}</td>
                    <td class="px-5 py-4">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold
                            @switch($submission->status)
                                @case('new') bg-saas-orange/10 text-saas-orange @break
                                @case('read') bg-saas-navy/10 text-saas-navy @break
                                @case('replied') bg-saas-orange/10 text-saas-orange-text @break
                                @case('closed') bg-saas-navy-muted/10 text-saas-navy-muted @break
                            @endswitch
                        ">
                            {{ ucfirst($submission->status) }}
                        </span>
                    </td>
                    <td class="px-5 py-4 font-mono text-saas-slate">{{ $submission->created_at->format('d M Y, h:i A') }}</td>
                    <td class="px-5 py-4">
                        <a href="{{ route('admin.contact-submissions.show', $submission) }}"
                            class="rounded-md border border-saas-border-strong px-3 py-2 text-xs font-semibold text-saas-navy transition hover:border-saas-navy">View</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-5 py-12 text-center text-saas-navy-muted">No contact submissions found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $submissions->links() }}</div>
@endsection
