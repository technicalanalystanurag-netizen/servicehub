@props([
    'user',
    'size' => 'h-10 w-10',
])

<span {{ $attributes->merge(['class' => "relative inline-flex {$size} shrink-0 overflow-hidden rounded-full border border-neutral-200 bg-neutral-100 align-middle"]) }}>
    <img
        src="{{ $user->profilePhotoUrl() }}"
        alt="{{ $user->name }} avatar"
        class="h-full w-full object-cover"
        loading="lazy"
        onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
    >
    <span class="hidden flex h-full w-full items-center justify-center text-xs font-semibold text-neutral-600">
        {{ $user->initials() }}
    </span>
</span>
