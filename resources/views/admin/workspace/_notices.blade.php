@if($errors->any())
    <div class="mb-6 border-2 border-terracotta bg-terracotta/10 px-5 py-4" role="alert">
        <p class="font-hand text-sm font-bold text-terracotta">Please review the following:</p>
        <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-ink">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if(session('warning'))
    <div class="mb-6 border-2 border-amber-400 bg-amber-50 px-5 py-4 text-sm font-medium text-amber-900" role="status">
        {{ session('warning') }}
    </div>
@endif
