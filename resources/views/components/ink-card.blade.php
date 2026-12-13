@props(['class' => '', 'hover' => false, 'bordered' => true])
@php
    $base = 'bg-white';
    $border = $bordered ? 'border-2 border-ink' : 'border-2 border-transparent';
    $shadow = 'shadow-ink-sm';
    $hoverClass = $hover ? 'hover:-translate-y-0.5 hover:shadow-ink transition-all duration-300' : '';
    $classes = trim("{$base} {$border} {$shadow} {$hoverClass} {$class}");
@endphp
<div class="{{ $classes }}">{{ $slot }}</div>