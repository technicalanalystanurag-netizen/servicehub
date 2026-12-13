@props(['stats' => [], 'class' => ''])
@php
    $gridClass = 'grid gap-6 border-t border-ink/15 pt-8 sm:grid-cols-4';
    $classes = trim("{$gridClass} {$class}");
@endphp
<div class="{{ $classes }}">
    @foreach($stats as $stat)
        <div class="text-center">
            <p class="font-caveat text-5xl font-semibold tracking-tight text-ink">{{ $stat[0] }}</p>
            <p class="mt-3 font-hand text-sm font-semibold uppercase tracking-[0.2em] text-ink-muted">{{ $stat[1] }}</p>
        </div>
    @endforeach
</div>