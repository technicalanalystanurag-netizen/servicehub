@props(['inputId' => 'receipt', 'submitSelector' => '[data-receipt-submit]'])

<div class="mt-4 hidden border border-neutral-200 bg-white p-4" data-receipt-preview data-submit-selector="{{ $submitSelector }}">
    <div class="flex flex-col gap-4 sm:flex-row">
        <div class="flex h-28 w-full items-center justify-center border border-neutral-200 bg-neutral-50 sm:w-32" data-receipt-thumb>
            <span class="text-sm font-semibold text-neutral-500">Preview</span>
        </div>
        <div class="flex-1">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="font-semibold text-neutral-950" data-receipt-name></p>
                    <p class="mt-1 text-sm text-neutral-500" data-receipt-meta></p>
                </div>
                <button type="button" class="border border-neutral-300 px-3 py-2 text-xs font-semibold text-neutral-950 transition hover:border-neutral-950" data-receipt-remove data-input-id="{{ $inputId }}">Remove</button>
            </div>
            <p class="mt-4 hidden border border-amber-200 bg-amber-50 px-3 py-2 text-sm font-medium text-amber-800" data-receipt-warning>Maximum file size is 1 MB.</p>
        </div>
    </div>
</div>
