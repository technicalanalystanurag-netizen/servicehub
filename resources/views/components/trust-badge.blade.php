@props(['icon', 'title', 'desc' => '', 'class' => ''])
@php
    $cardClass = 'flex items-center justify-between py-5 border-y border-ink/15';
    $classes = trim("{$cardClass} {$class}");
@endphp
<div class="{{ $classes }}">
    <p class="font-hand text-lg font-medium">{{ $title }}</p>
    <span class="text-forest font-bold">✓</span>
</div>
@if($desc)
    <p class="mt-1 text-sm text-ink-muted">{{ $desc }}</p>
@endif