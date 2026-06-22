@if(session('success'))
    <div class="mb-6 border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-800">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="mb-6 border border-red-200 bg-red-50 px-5 py-4 text-sm font-medium text-red-800">
        {{ session('error') }}
    </div>
@endif
