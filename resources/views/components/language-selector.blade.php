@php
    $locales = \App\Services\LocalizationService::getSupportedLocales();
    $currentLocale = app()->getLocale();
    $currentLabel = $currentLocale === 'hi' ? 'हिं' : 'EN';
@endphp

{{-- Language Selector (server-side form; the previous Alpine version rendered empty without Alpine) --}}
<form method="POST" action="{{ route('language.switch') }}" class="relative inline-flex">
    @csrf
    <input type="hidden" name="redirect" value="{{ url()->current() }}">
    <label for="localeSelector" class="sr-only">Select language</label>
    <select
        id="localeSelector"
        name="locale"
        onchange="this.form.submit()"
        class="h-10 w-[4.25rem] cursor-pointer appearance-none rounded-xl border-2 border-ink bg-saas-surface pl-2 pr-6 text-sm font-semibold text-saas-navy transition-colors hover:bg-saas-border focus:outline-none focus:ring-2 focus:ring-forest"
        aria-label="Select language"
    >
        @foreach($locales as $code => $locale)
            <option value="{{ $code }}" @selected($currentLocale === $code)>{{ $locale['native'] }}</option>
        @endforeach
    </select>
    <span class="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 text-[10px] text-saas-slate" aria-hidden="true">
        ▾
    </span>
    <span class="sr-only">{{ $currentLabel }}</span>
</form>
