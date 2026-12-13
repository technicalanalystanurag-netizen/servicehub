@props(['href' => null, 'type' => 'button', 'disabled' => false, 'class' => '', 'outline' => false])
@php
    $base = 'inline-flex items-center justify-center gap-2 font-hand font-bold px-6 py-3 rounded-2xl border-2 border-ink shadow-ink transition-all duration-200 active:scale-95 wobbly-btn';
    $outline ? $variant = 'bg-parchment-100 hover:bg-parchment-200 text-ink border-ink' : $variant = 'bg-terracotta hover:bg-terracotta-dark text-white border-ink';
    $disabledClass = $disabled ? 'opacity-50 cursor-not-allowed pointer-events-none' : '';
    $classes = trim("{$base} {$variant} {$class} {$disabledClass}");
@endphp
@if($href)
    <a href="{{ $href }}" class="{{ $classes }}" {{ $disabled ? 'aria-disabled="true" tabindex="-1"' : '' }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" class="{{ $classes }}" {{ $disabled ? 'disabled' : '' }}>{{ $slot }}</button>
@endif