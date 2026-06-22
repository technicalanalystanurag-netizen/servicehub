@props(['status'])

@php
    $classes = [
        'pending' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'pending_review' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'approved' => 'bg-blue-50 text-blue-700 ring-blue-200',
        'confirmed' => 'bg-blue-50 text-blue-700 ring-blue-200',
        'in_progress' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
        'completion_review' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'rejected' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'cancelled' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'completed' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'available' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'busy' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'inactive' => 'bg-slate-50 text-slate-700 ring-slate-200',
        'admin' => 'bg-neutral-950 text-white ring-neutral-950',
        'user' => 'bg-slate-50 text-slate-700 ring-slate-200',
    ][$status] ?? 'bg-slate-50 text-slate-700 ring-slate-200';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex rounded-full px-3 py-1 text-xs font-bold capitalize ring-1 '.$classes]) }}>
    {{ str_replace('_', ' ', $status) }}
</span>
