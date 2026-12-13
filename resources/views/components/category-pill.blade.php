@props(['name', 'active' => false, 'onclick' => '', 'icon' => '', 'class' => ''])
@php
    $base = 'flex-shrink-0 px-4 py-2 rounded-xl shadow-ink-sm cursor-pointer whitespace-nowrap active:scale-95 transition-all font-hand font-bold text-sm border-2';
    $active ? $variant = 'bg-forest text-white border-ink' : $variant = 'bg-parchment-100 text-ink border-ink';
    $classes = trim("{$base} {$variant} {$class}");
@endphp
<button type="button" onclick="{{ $onclick }}" class="{{ $classes }}">{{ $icon }} {{ $name }}</button>