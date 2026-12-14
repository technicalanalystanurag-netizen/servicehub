@props(['name', 'id' => null, 'label' => null, 'placeholder' => '', 'type' => 'text', 'value' => null, 'required' => false, 'error' => null, 'class' => '', 'autocomplete' => null])
@php
    $id = $id ?? $name;
    $inputClass = 'w-full min-h-12 bg-parchment-50 border-2 border-ink rounded-xl px-4 py-3 font-sans text-ink placeholder:text-ink-muted/70 focus:outline-none focus:ring-2 focus:ring-forest focus:border-forest transition-all';
    $labelClass = 'block font-hand font-bold text-sm text-ink mb-2';
    $errorClass = 'mt-2 text-sm font-hand font-bold text-red-600';
@endphp
<div class="{{ $class }}">
    @if($label)
        <label for="{{ $id }}" class="{{ $labelClass }}">{{ $label }} @if($required)<span class="text-terracotta">*</span>@endif</label>
    @endif
    <div class="relative">
        <input
            type="{{ $type }}"
            name="{{ $name }}"
            id="{{ $id }}"
            value="{{ old($name, $value) }}"
            placeholder="{{ $placeholder }}"
            class="{{ $inputClass }} {{ $type === 'password' ? 'pr-12' : '' }}"
            @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @if($required) required aria-required="true" @endif
            @if($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        >
        @if($type === 'password')
            <button type="button" class="absolute inset-y-0 right-0 flex items-center px-3 text-ink-muted hover:text-ink transition-colors" onclick="const i=document.getElementById('{{ $id }}'); if(i){ i.type = i.type === 'password' ? 'text' : 'password'; this.setAttribute('aria-label', i.type === 'password' ? 'Show password' : 'Hide password'); }" aria-label="Show password">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
            </button>
        @endif
    </div>
    @if($error)
        <p id="{{ $id }}-error" class="{{ $errorClass }}" role="alert">{{ $error }}</p>
    @endif
</div>