@if($errors->any())
    <div class="mb-6 rounded-lg border border-saas-danger/30 bg-saas-danger/5 p-4 text-sm text-saas-navy" role="alert">
        <span class="font-semibold text-saas-navy">Please review the following:</p>
        <ul class="mt-2 list-disc space-y-1 text-saas-navy">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if(session('warning'))
    <div class="mb-6 rounded-lg border border-saas-orange/30 bg-saas-orange/5 p-4 text-sm text-saas-navy" role="status">
        {{ session('warning') }}
    </div>
@endif
