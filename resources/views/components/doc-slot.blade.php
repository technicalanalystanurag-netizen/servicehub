@props(['id', 'icon', 'label', 'hindi' => '', 'accept' => 'image/*,application/pdf', 'multiple' => false, 'dashed' => false, 'required' => false])
@php
    $containerClass = 'bg-saas-bg border-2 rounded-xl p-3 flex items-center justify-between gap-3 shadow-sm';
    $containerClass .= $dashed ? ' border-dashed border-saas-border' : ' border-saas-border';
    $inputId = "slot-input-{$id}";
@endphp
<div class="{{ $containerClass }}" id="slot-container-{{ $id }}">
    <div class="flex items-center gap-3 min-w-0 flex-1">
        <span class="text-xl flex-shrink-0">{{ $icon }}</span>
        <div class="min-w-0">
            <b class="text-sm block text-saas-navy leading-tight truncate">{{ $label }}</b>
            @if($hindi)
                <span class="text-[11px] text-saas-slate block leading-none">{{ $hindi }}</span>
            @endif
        </div>
    </div>
    <div class="flex items-center gap-1.5 flex-shrink-0" id="slot-action-{{ $id }}">
        <label for="{{ $inputId }}" class="bg-saas-surface hover:bg-saas-bg text-saas-navy font-semibold text-xs px-3 py-1.5 rounded-lg border border-saas-border shadow-sm cursor-pointer flex items-center gap-1 active:scale-95 transition-transform [touch-action:manipulation] [-webkit-tap-highlight-color:transparent]">
            <input type="file" id="{{ $inputId }}" name="{{ $id }}" accept="{{ $accept }}" @if($multiple) multiple @endif @if($required) required aria-required="true" @endif class="sr-only pointer-events-none" aria-describedby="{{ $inputId }}-hint" onchange="handleDocSlotUpload(event, '{{ $id }}')">
            <span>{{ $multiple ? '📁 Upload Files' : '📷 Upload Photo/PDF' }}</span>
        </label>
        <span id="{{ $inputId }}-hint" class="text-xs text-saas-slate">Accepted: {{ $accept }}. Max 1 MB.</span>
    </div>
</div>