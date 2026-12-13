@props(['inputId' => 'receipt', 'submitSelector' => '[data-receipt-submit]'])

<div class="mt-4 hidden border-2 border-ink bg-parchment-50 p-4 shadow-ink-sm" data-receipt-preview data-submit-selector="{{ $submitSelector }}">
    <div class="flex flex-col gap-4 sm:flex-row">
        <div class="flex h-28 w-full items-center justify-center border-2 border-ink bg-white sm:w-32" data-receipt-thumb>
            <span class="font-hand text-sm font-semibold text-ink-muted">Preview</span>
        </div>
        <div class="flex-1">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="font-hand font-semibold text-ink" data-receipt-name></p>
                    <p class="mt-1 font-hand text-sm text-ink-muted" data-receipt-meta></p>
                </div>
                <button type="button" class="bg-parchment-100 hover:bg-parchment-200 text-ink font-hand text-xs font-semibold px-3 py-2 rounded-lg border-2 border-ink shadow-ink-sm wobbly-btn" data-receipt-remove data-input-id="{{ $inputId }}">Remove</button>
            </div>
            <p class="mt-4 hidden border-2 border-accentYellow bg-accentYellow/10 px-3 py-2 font-hand text-sm font-bold text-accentYellow" data-receipt-warning>Maximum file size is 1 MB.</p>
        </div>
    </div>
</div>