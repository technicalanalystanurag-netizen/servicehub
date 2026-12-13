@props(['name', 'id' => null, 'label' => null, 'options' => [], 'placeholder' => 'Select...', 'required' => false, 'error' => null, 'class' => ''])
@php
    $id = $id ?? $name;
    $selectClass = 'w-full min-h-12 bg-saas-surface border border-saas-border rounded-xl px-4 py-3 font-saas text-saas-navy focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition-all appearance-none bg-no-repeat bg-right pr-10';
    $labelClass = 'block text-sm font-medium text-saas-navy mb-2';
    $errorClass = 'mt-2 text-sm font-medium text-saas-danger';
@endphp
<div class="{{ $class }}">
    @if($label)
        <label for="{{ $id }}" class="{{ $labelClass }}">{{ $label }} @if($required)<span class="text-terracotta">*</span>@endif</label>
    @endif
    <select name="{{ $name }}" id="{{ $id }}" class="{{ $selectClass }}" @if($required) required @endif @if($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
        <option value="" disabled @if(!old($name) && !$slot) selected @endif>{{ $placeholder }}</option>
        @foreach($options as $option)
            <option value="{{ $option['value'] }}" @selected(old($name) == $option['value'] || $slot == $option['value'])>{{ $option['label'] }}</option>
        @endforeach
    </select>
    @if($error)
        <p id="{{ $id }}-error" class="{{ $errorClass }}" role="alert">{{ $error }}</p>
    @endif
</div>