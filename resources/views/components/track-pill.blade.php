@props(['onclick' => '', 'class' => ''])
@php
    $base = 'inline-flex h-10 items-center justify-center gap-1.5 whitespace-nowrap bg-parchment-50 hover:bg-parchment-200 text-forest font-hand text-sm font-bold px-3 rounded-xl border-2 border-ink shadow-ink-sm wobbly-btn';
    $classes = trim("{$base} {$class}");
@endphp
<button type="button" onclick="{{ $onclick }}" class="{{ $classes }}" aria-label="Track order by tracking code">
    <span aria-hidden="true">🔍</span> Track Order
</button>
