@extends('layouts.app')

@section('content')
<section class="mb-8">
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-saas-navy">Message Details</h1>
            <p class="mt-5 max-w-2xl leading-7 text-saas-slate">View and reply to this contact form submission.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.contact-submissions.index') }}"
                class="rounded-md border border-saas-border-strong px-5 py-3 text-sm font-semibold text-saas-navy transition hover:border-saas-navy">Back to all messages</a>
        </div>
    </div>
</section>

<!-- Submission Info -->
<section class="grid gap-8 lg:grid-cols-[1fr_360px]">
    <div>
        <div class="rounded-xl border border-saas-border bg-saas-surface p-6 shadow-sm mb-6">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-saas-border pb-4 mb-4">
                <div>
                    <h2 class="text-lg font-bold text-saas-navy">{{ $submission->name }}</h2>
                    <p class="mt-1 text-sm text-saas-slate">{{ $submission->email }} · {{ $submission->mobile }}</p>
                </div>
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
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Topic</p>
                    <p class="mt-1 text-saas-slate">{{ $topics[$submission->topic] ?? $submission->topic ?? 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Submitted</p>
                    <p class="mt-1 font-mono text-saas-navy">{{ $submission->created_at->format('d M Y, h:i A') }}</p>
                </div>
                @if($submission->replied_at)
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Replied At</p>
                        <p class="mt-1 font-mono text-saas-slate">{{ $submission->replied_at->format('d M Y, h:i A') }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Replied By</p>
                        <p class="mt-1 text-saas-slate">{{ $submission->replier?->name ?? 'N/A' }}</p>
                    </div>
                @endif
            </div>

            <div class="mt-6 border-t border-saas-border pt-6">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-saas-navy-muted">Message</p>
                <div class="mt-2 p-4 rounded-lg border border-saas-border bg-white text-saas-navy whitespace-pre-wrap">{{ $submission->message }}</div>
            </div>
        </div>

        <!-- Reply Form -->
        <div class="rounded-xl border border-saas-border bg-saas-surface p-6 shadow-sm">
            <h2 class="text-lg font-bold text-saas-navy mb-4">Admin Response</h2>

            <form method="POST" action="{{ route('admin.contact-submissions.status', $submission) }}" class="space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="status" class="block text-sm font-semibold text-saas-navy-muted mb-1">Status</label>
                    <select id="status" name="status"
                        class="mt-2 min-h-11 w-full border-saas-border-strong bg-white px-4 focus:border-saas-navy focus:ring-saas-navy">
                        <option value="new" @selected($submission->status === 'new')>New</option>
                        <option value="read" @selected($submission->status === 'read')>Read</option>
                        <option value="replied" @selected($submission->status === 'replied')>Replied</option>
                        <option value="closed" @selected($submission->status === 'closed')>Closed</option>
                    </select>
                </div>

                <div>
                    <label for="admin_response" class="block text-sm font-semibold text-saas-navy-muted mb-1">Admin Response</label>
                    <textarea id="admin_response" name="admin_response" rows="5"
                        class="mt-2 w-full border-saas-border-strong bg-white px-4 py-3 focus:border-saas-navy focus:ring-saas-navy">{{ old('admin_response', $submission->admin_response) }}</textarea>
                    <p class="mt-1 text-xs text-saas-navy-muted">Enter your reply to the citizen.</p>
                </div>

                <button type="submit"
                    class="rounded-md border border-saas-navy bg-saas-navy px-5 py-3 text-sm font-bold text-white transition hover:bg-white hover:text-saas-navy">
                    Update Status & Save Response
                </button>
            </form>
        </div>
    </div>

    @if($submission->admin_response)
        <div class="rounded-xl border border-saas-border bg-saas-bg p-6 shadow-sm">
            <div class="flex items-center gap-3 mb-3">
                <span class="text-xs font-bold text-saas-navy">Admin Response</span>
                <span class="text-xs font-bold text-saas-navy-muted">{{ $submission->replied_at->format('d M Y, h:i A') }}</span>
            </div>
            <div class="p-4 rounded-lg border border-saas-border bg-white text-saas-navy whitespace-pre-wrap">{{ $submission->admin_response }}</div>
        </div>
    @endif
</section>
@endsection
