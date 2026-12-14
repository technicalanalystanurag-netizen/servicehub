@props(['type' => 'card', 'lines' => 3, 'class' => ''])

@php
    $base = 'animate-pulse bg-saas-bg rounded-xl';
    $classes = trim("{$base} {$class}");
@endphp

@switch($type)
    @case('card')
        <div class="{{ $classes }} overflow-hidden">
            <div class="aspect-[4/3]"></div>
            <div class="p-5 space-y-3">
                <div class="h-5 w-3/4 rounded"></div>
                <div class="h-4 w-1/2 rounded"></div>
                @for($i = 0; $i < $lines; $i++)
                    <div class="h-4 rounded {{ $loop->last ? 'w-1/2' : 'w-3/4' }}"></div>
                @endfor
                <div class="mt-4 flex gap-2">
                    <div class="flex-1 h-10 rounded"></div>
                    <div class="flex-1 h-10 rounded"></div>
                </div>
            </div>
        </div>
        @break

    @case('table-row')
        <tr class="{{ $classes }}">
            @for($i = 0; $i < $lines; $i++)
                <td class="px-6 py-4">
                    <div class="h-4 w-full rounded"></div>
                </td>
            @endfor
        </tr>
        @break

    @case('list-item')
        <div class="{{ $classes }} p-4 space-y-2">
            @for($i = 0; $i < $lines; $i++)
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full"></div>
                    <div class="flex-1 space-y-1">
                        <div class="h-4 w-3/4 rounded"></div>
                        <div class="h-3 w-1/2 rounded"></div>
                    </div>
                </div>
            @endfor
        </div>
        @break

    @case('service-card')
        <article class="{{ $classes }} group flex flex-col overflow-hidden">
            <div class="aspect-[4/3]"></div>
            <div class="p-5 space-y-3">
                <div class="h-5 w-3/4 rounded"></div>
                <div class="h-4 w-1/2 rounded"></div>
                <div class="h-4 w-1/2 rounded"></div>
                <div class="h-4 w-1/3 rounded"></div>
                <div class="mt-3 flex gap-2">
                    <div class="flex-1 h-10 rounded"></div>
                    <div class="flex-1 h-10 rounded"></div>
                </div>
            </div>
        </article>
        @break

    @default
        <div class="{{ $classes }} h-20"></div>
@endswitch