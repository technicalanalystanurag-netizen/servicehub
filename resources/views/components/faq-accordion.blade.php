@props(['faqs' => [], 'class' => ''])
@php
    $containerClass = 'divide-y divide-ink/10 border-y border-ink/10';
    $classes = trim("{$containerClass} {$class}");
@endphp
<div class="{{ $classes }}">
    @foreach($faqs as $faq)
        <details class="group py-6">
            <summary class="flex cursor-pointer list-none items-center justify-between font-caveat text-xl font-bold text-ink">
                {{ $faq[0] }}
                <span class="text-ink-muted transition group-open:rotate-45">+</span>
            </summary>
            <p class="mt-4 max-w-2xl leading-7 text-ink-light">{{ $faq[1] }}</p>
        </details>
    @endforeach
</div>