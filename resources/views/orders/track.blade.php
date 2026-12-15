@extends('layouts.app')

@section('content')
<section class="mb-8">
    <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-saas-slate">Tracking</p>
            <h1 class="mt-2 max-w-3xl font-display text-4xl font-semibold tracking-tight text-saas-navy">Track Your Order</h1>
            <p class="mt-5 max-w-2xl leading-7 text-saas-slate">Enter your tracking code to check application status.</p>
        </div>
    </div>
</section>

<div class="max-w-xl mx-auto">
    @if(!$booking)
        <div class="bg-saas-surface border border-saas-border rounded-2xl shadow-sm p-6 mb-8">
            <form method="GET" action="{{ route('orders.track') }}">
                <div class="flex gap-2">
                    <label class="sr-only" for="trackCode">Tracking code</label>
                    <input type="text" id="trackCode" name="code" value="{{ old('code', $code) }}" placeholder="Enter tracking code (e.g., TDP-XXXX-XXXX)" autocomplete="off" spellcheck="false"
                        required
                        class="flex-1 bg-saas-surface border border-saas-border rounded-lg px-4 py-3 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition">
                    <button type="submit"
                        class="bg-saas-orange hover:bg-saas-orange-dark text-white px-6 py-3 text-sm font-semibold rounded-xl transition">
                        Track
                    </button>
                </div>
                @if($code && !$booking)
                    <div class="mt-3 bg-saas-danger/10 border border-saas-danger/30 text-saas-danger px-4 py-3 rounded-lg text-sm">
                        No application found with tracking code: <strong>{{ $code }}</strong>
                    </div>
                @endif
            </form>
        </div>
    @else
        <div class="bg-saas-surface border border-saas-border rounded-2xl shadow-sm p-6 mb-8">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h2 class="font-display text-xl font-bold text-saas-navy">Application Status</h2>
                    <p class="text-sm text-saas-slate">Tracking: <span class="font-mono font-bold text-saas-navy">{{ $booking->tracking_code }}</span></p>
                </div>
                <span class="px-3 py-1 inline-flex leading-tight rounded-full text-sm font-medium border
                    @switch($booking->status)
                        @case('pending') bg-saas-warning/10 text-saas-warning border-saas-warning/30 @break
                        @case('approved') bg-saas-orange/10 text-saas-orange-text border-saas-orange/30 @break
                        @case('in_progress') bg-saas-orange/10 text-saas-orange-text border-saas-orange/30 @break
                        @case('needs_info') bg-saas-orange/10 text-saas-orange-text border-saas-orange/30 @break
                        @case('completion_review') bg-saas-orange/10 text-saas-orange-text border-saas-orange/30 @break
                        @case('completed') bg-saas-success/10 text-saas-success border-saas-success/30 @break
                        @case('rejected') bg-saas-danger/10 text-saas-danger border-saas-danger/30 @break
                    @endswitch
                ">
                    {{ ucfirst(str_replace('_', ' ', $booking->status)) }}
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <div class="p-4 bg-saas-bg rounded-lg">
                    <p class="text-xs font-semibold text-saas-slate uppercase">Service</p>
                    <p class="text-saas-navy font-medium">{{ $booking->service->name }}</p>
                </div>
                <div class="p-4 bg-saas-bg rounded-lg">
                    <p class="text-xs font-semibold text-saas-slate uppercase">Amount</p>
                    <p class="text-saas-navy font-medium">{{ $booking->total_amount !== null ? '₹'.number_format((float) $booking->total_amount, 2) : 'To be confirmed after review' }}</p>
                </div>
                <div class="p-4 bg-saas-bg rounded-lg">
                    <p class="text-xs font-semibold text-saas-slate uppercase">Receipt No.</p>
                    <p class="text-saas-navy font-mono font-medium">{{ $booking->receipt_number }}</p>
                </div>
                <div class="p-4 bg-saas-bg rounded-lg">
                    <p class="text-xs font-semibold text-saas-slate uppercase">Operator</p>
                    <p class="text-saas-navy font-medium">{{ $booking->currentOperator->name ?? 'Not assigned' }}</p>
                </div>
                <div class="p-4 bg-saas-bg rounded-lg">
                    <p class="text-xs font-semibold text-saas-slate uppercase">Work Started</p>
                    <p class="text-saas-navy font-medium">{{ $booking->work_started_at ? $booking->work_started_at->format('d M Y, h:i A') : 'Not started yet' }}</p>
                </div>
                <div class="p-4 bg-saas-bg rounded-lg">
                    <p class="text-xs font-semibold text-saas-slate uppercase">Estimated Completion</p>
                    <p class="text-saas-navy font-medium">{{ $booking->estimated_completion_at ? $booking->estimated_completion_at->format('d M Y, h:i A') : 'Will be shared after review' }}</p>
                </div>
                <div class="p-4 bg-saas-bg rounded-lg">
                    <p class="text-xs font-semibold text-saas-slate uppercase">Submitted to Desk</p>
                    <p class="text-saas-navy font-medium">{{ $booking->customer_submitted_at ? $booking->customer_submitted_at->format('d M Y, h:i A') : 'Not submitted yet' }}</p>
                </div>
            </div>

            {{-- Fee Separation Disclosure --}}
            <div class="mb-6 p-4 bg-saas-warning/10 border border-saas-warning/30 rounded-lg">
                <div class="flex items-start gap-3">
                    <svg class="w-5 h-5 text-saas-warning flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 011-1h1a1 1 0 100-2H9z" clip-rule="evenodd"></path>
                    </svg>
                    <div>
                        <p class="text-sm font-semibold text-saas-warning">Fee Transparency Notice</p>
                        <p class="text-xs text-saas-slate mt-1">
                            <strong>Total payable:</strong> {{ $booking->total_amount !== null ? '₹'.number_format((float) $booking->total_amount, 2) : 'To be confirmed after review' }} — No payment is due until the charge is confirmed.<br>
                            <strong>Official Government Fee:</strong> {{ config('ui.disclosure.government_fee_inline') }}
                        </p>
                    </div>
                </div>
            </div>

            @if($requiresQuote)
                {{-- A manual-quote booking has no confirmed charge, so there is
                     nothing to pay and no payment evidence to upload yet. --}}
                <div class="mb-6 rounded-2xl border border-saas-border bg-saas-bg p-5">
                    <h3 class="text-lg font-bold text-saas-navy">Quote in progress</h3>
                    <p class="mt-1 text-sm text-saas-slate">This service is quoted after review. No charge is due until the quotation is confirmed, so there is nothing to pay yet. The confirmed charge appears on this page and is sent to you by email.</p>
                </div>
            @else
                {{-- Demo QR + Payment Screenshot + WhatsApp --}}
            <div class="mb-6 rounded-2xl border border-saas-border bg-saas-bg p-5">
                <h3 class="text-lg font-bold text-saas-navy">Step 2: Payment (Demo QR)</h3>
                <p class="mt-1 text-sm text-saas-slate">Scan this demo QR, pay the amount, then upload screenshot. You can also share screenshot on WhatsApp.</p>
                <div class="mt-4 grid gap-5 md:grid-cols-2 items-start">
                    <div class="rounded-xl border border-saas-border bg-white p-4 text-center">
                        @if(!empty($paymentQr))
                            <img src="{{ $paymentQr }}" alt="Demo payment QR" class="mx-auto h-52 w-52 rounded-lg border border-saas-border bg-white p-2">
                        @else
                            <div class="mx-auto flex h-52 w-52 items-center justify-center rounded-lg border border-dashed border-saas-border text-sm text-saas-slate">Demo QR unavailable</div>
                        @endif
                        <p class="mt-3 text-sm font-semibold text-saas-navy">Amount: {{ $booking->total_amount !== null ? 'Rs '.number_format((float) $booking->total_amount, 2) : 'To be confirmed' }}</p>
                        <p class="text-xs text-saas-slate">Demo UPI QR for testing flow</p>
                    </div>
                    <div>
                        @if($canUploadPaymentScreenshot)
                            <form method="POST" action="{{ route('bookings.payment-screenshot', $booking) }}" enctype="multipart/form-data" class="space-y-3">
                                @csrf
                                <label for="payment_screenshot" class="block text-sm font-medium text-saas-navy">Upload payment screenshot / PDF</label>
                                <input id="payment_screenshot" name="payment_screenshot" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" required class="block w-full rounded-lg border border-saas-border bg-white px-3 py-2 text-sm">
                                @error('payment_screenshot') <p class="text-xs text-saas-danger">{{ $message }}</p> @enderror
                                <button type="submit" class="w-full bg-saas-orange hover:bg-saas-orange-dark text-white px-5 py-3 text-sm font-semibold rounded-xl transition">Submit Payment Screenshot</button>
                            </form>
                        @endif

                        @if($booking->payment_screenshot_path)
                            <div class="mt-3 rounded-lg border border-saas-success/30 bg-saas-success/10 px-3 py-2 text-sm text-saas-success">
                                Screenshot uploaded {{ optional($booking->payment_screenshot_submitted_at)->diffForHumans() }}.
                                @if($paymentScreenshotUrl)
                                    <a href="{{ $paymentScreenshotUrl }}" target="_blank" class="underline font-medium">View</a>
                                @endif
                            </div>
                        @endif

                        @if(!empty($whatsappShareUrl))
                            <a href="{{ $whatsappShareUrl }}" target="_blank" class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-green-600 bg-green-600 px-5 py-3 text-sm font-semibold text-white hover:bg-green-700 transition">
                                Share Screenshot on WhatsApp
                            </a>
                            <p class="mt-2 text-xs text-saas-slate">WhatsApp will open with your tracking details. Attach the payment screenshot there and send.</p>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            {{-- Step 3: Final submit to the admin desk --}}
            <div class="mb-6 rounded-2xl border border-saas-border bg-saas-surface p-5">
                <h3 class="text-lg font-bold text-saas-navy">Step 3: Submit to Admin Desk</h3>
                @if($booking->customer_submitted_at)
                    <p class="mt-1 text-sm text-saas-slate">Submitted on {{ $booking->customer_submitted_at->format('d M Y, h:i A') }}. The admin has your full ticket — documents, work description, and payment proof.</p>
                @elseif(!empty($canSubmitRequest))
                    <p class="mt-1 text-sm text-saas-slate">@if($requiresQuote)Once your quotation is confirmed, submit the request so the desk can start the work. The admin then sees every detail you filled in.@else Once you have paid and attached the proof, submit the request. The admin then sees every detail you filled in and can start the work.@endif</p>
                    <form method="POST" action="{{ route('orders.submit', $booking) }}" class="mt-4">
                        @csrf
                        <button type="submit" class="w-full bg-saas-navy hover:bg-saas-navy-dark text-white px-5 py-3 text-sm font-semibold rounded-xl transition">Submit to Admin Desk</button>
                    </form>
                @else
                    <p class="mt-1 text-sm text-saas-slate">Waiting for the applicant to confirm this request. The desk has every detail you filled in and can start the work.</p>
                @endif
            </div>

            <div class="border-l border-saas-border pl-6 ml-2 space-y-6">
                <div class="relative">
                    <div class="flex items-center gap-3">
                        <div class="w-6 h-6 rounded-full bg-saas-success text-white text-xs flex items-center justify-center flex-shrink-0">✓</div>
                        <div>
                            <p class="text-sm font-semibold text-saas-navy">Service Request Received</p>
                            <p class="text-xs text-saas-slate">Your request is recorded. This status does not confirm an official portal submission.</p>
                        </div>
                    </div>
                </div>
                @if(in_array($booking->status, ['approved', 'in_progress', 'needs_info', 'completion_review', 'completed', 'rejected']))
                    <div class="relative">
                        <div class="flex items-center gap-3">
                            <div class="w-6 h-6 rounded-full bg-saas-success text-white text-xs flex items-center justify-center flex-shrink-0">✓</div>
                            <div>
                                <p class="text-sm font-semibold text-saas-navy">Operator Assigned</p>
                                <p class="text-xs text-saas-slate">A desk operator is assigned to your service request.</p>
                            </div>
                        </div>
                    </div>
                @endif
                @if(in_array($booking->status, ['in_progress', 'needs_info', 'completion_review', 'completed', 'rejected']))
                    <div class="relative">
                        <div class="flex items-center gap-3">
                            <div class="w-6 h-6 rounded-full bg-saas-warning text-white text-xs flex items-center justify-center flex-shrink-0">!</div>
                            <div>
                                <p class="text-sm font-semibold text-saas-navy">Request in Progress</p>
                                <p class="text-xs text-saas-slate">The Digital Cafe desk is preparing your requested service. This does not confirm an official portal submission.</p>
                            </div>
                        </div>
                    </div>
                @endif
                @if(in_array($booking->status, ['completed']))
                    <div class="relative">
                        <div class="flex items-center gap-3">
                            <div class="w-6 h-6 rounded-full bg-saas-success text-white text-xs flex items-center justify-center flex-shrink-0">✓</div>
                            <div>
                                <p class="text-sm font-semibold text-saas-navy">Desk Request Completed</p>
                                <p class="text-xs text-saas-slate">The desk marked this request complete. Check your tracking details for the latest update.</p>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            @if($booking->documents->count() > 0)
                <div class="mt-6 pt-6 border-t border-saas-border">
                    <h3 class="text-sm font-semibold text-saas-slate uppercase mb-3">Documents Received</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($booking->documents as $doc)
                            <div class="flex items-center gap-3 p-3 bg-saas-bg rounded-lg border border-saas-border">
                                <div class="w-10 h-10 bg-saas-border rounded flex items-center justify-center">
                                    <i data-lucide="file-text" class="w-5 h-5 text-saas-slate"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-saas-navy">{{ $doc->document_label }}</p>
                                    <p class="text-xs text-saas-slate">Uploaded</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-3 text-xs text-saas-slate">For privacy, document files are available to authorized staff only.</p>
                </div>
            @endif

            @if($booking->replacements->count() > 0)
                <div class="mt-6 pt-6 border-t border-saas-border">
                    <h3 class="text-sm font-semibold text-saas-slate uppercase mb-3">Document Replacements</h3>
                    <div class="space-y-3">
                        @foreach($booking->replacements as $replacement)
                            <div class="flex items-center gap-3 p-3 bg-saas-bg rounded-lg border border-saas-border">
                                <div class="w-10 h-10 bg-saas-warning/10 rounded flex items-center justify-center">
                                    <i data-lucide="refresh-cw" class="w-5 h-5 text-saas-warning"></i>
                                </div>
                                <div class="flex-1">
                                    <p class="text-xs font-medium text-saas-navy">Replacement for: {{ $replacement->originalDocument->document_label ?? 'Document' }}</p>
                                    <p class="text-xs text-saas-slate">File: {{ $replacement->original_name }}</p>
                                    <p class="text-xs text-saas-slate">
                                        Status: 
                                        <span class="px-2 py-0.5 rounded text-xs font-medium
                                            @switch($replacement->status)
                                                @case('staged') bg-saas-warning/10 text-saas-warning @break
                                                @case('under_review') bg-saas-orange/10 text-saas-orange-text @break
                                                @case('approved') bg-saas-success/10 text-saas-success @break
                                                @case('rejected') bg-saas-danger/10 text-saas-danger @break
                                                @case('committed') bg-saas-navy/10 text-saas-navy @break
                                            @endswitch
                                        ">
                                            {{ ucfirst(str_replace('_', ' ', $replacement->status)) }}
                                        </span>
                                    </p>
                                    @if($replacement->citizen_notes)
                                        <p class="text-xs text-saas-slate mt-1">Reason: {{ $replacement->citizen_notes }}</p>
                                    @endif
                                    @if($replacement->operator_notes)
                                        <p class="text-xs text-saas-navy mt-1">Operator: {{ $replacement->operator_notes }}</p>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2">
                                    @if($replacement->status === 'staged')
                                        <button onclick="cancelReplacement({{ $replacement->id }})" 
                                                class="text-xs text-saas-danger hover:underline">Cancel</button>
                                    @endif
                                    @if($replacement->status === 'approved')
                                        @if($canViewReplacementDocuments)
                                            <a href="{{ $replacement->stream_url }}" target="_blank"
                                               class="text-xs text-saas-navy hover:underline">View</a>
                                        @else
                                            <span class="text-xs text-saas-slate">Sign in to view</span>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if(!$booking->replacements->count() && $booking->documents->count() > 0)
                <div class="mt-6 pt-6 border-t border-saas-border">
                    <div class="text-center py-4">
                        <button onclick="openReplacementModal()" 
                                class="bg-saas-surface border-2 border-saas-border hover:border-saas-orange hover:bg-saas-orange/5 text-saas-navy px-6 py-3 text-sm font-medium rounded-xl transition inline-block wobbly-btn">
                            <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Upload Replacement Document
                        </button>
                        <p class="mt-2 text-xs text-saas-slate">Upload a corrected or updated document for operator review</p>
                    </div>
                </div>
            @endif

            <div class="mt-6 pt-6 border-t border-saas-border">
                <div class="flex flex-wrap gap-3 mb-4">
                    <a href="{{ route('orders.track', ['code' => $booking->tracking_code]) }}"
                        class="text-saas-slate hover:text-saas-navy text-sm font-medium flex items-center gap-1">
                        Track Another Order
                    </a>
                    @if(session('whatsapp_url'))
                        <a href="{{ session('whatsapp_url') }}" target="_blank"
                            class="bg-saas-success hover:bg-emerald-600 text-white px-6 py-3 text-sm font-medium rounded-xl transition inline-block">
                            Chat on WhatsApp
                        </a>
                    @endif
                </div>

                @if($booking->status === 'completed')
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('bookings.receipt.download', $booking) }}"
                            class="bg-saas-orange hover:bg-saas-orange-dark text-white px-6 py-3 text-sm font-medium rounded-xl transition inline-block wobbly-btn"
                            target="_blank">
                            <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                            </svg>
                            Download Receipt
                        </a>
                        <a href="{{ route('bookings.receipt.stream', $booking) }}"
                            class="bg-saas-navy hover:bg-saas-navy-dark text-white px-6 py-3 text-sm font-medium rounded-xl transition inline-block wobbly-btn"
                            target="_blank">
                            <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.058-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                            View Receipt
                        </a>
                        <a href="{{ route('bookings.receipt.preview', $booking) }}"
                            class="bg-saas-surface border border-saas-border hover:bg-saas-border text-saas-navy px-6 py-3 text-sm font-medium rounded-xl transition inline-block wobbly-btn"
                            target="_blank">
                            <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.058-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                            Print Preview
                        </a>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>

{{-- Document Replacement Modal --}}
@if($booking)
<div id="replacementModal" class="fixed inset-0 z-[80] hidden items-center justify-center bg-ink/50 backdrop-blur-sm px-4" onclick="if(event.target===this) closeReplacementModal()">
    <div class="w-full max-w-md bg-white border-2 border-ink rounded-2xl p-6 shadow-ink-lg relative" onclick="event.stopPropagation()">
        <button onclick="closeReplacementModal()" class="absolute top-3 right-3 w-8 h-8 rounded-full bg-parchment-100 border-2 border-ink flex items-center justify-center font-bold text-ink hover:bg-terracotta hover:text-white transition-colors cursor-pointer">✕</button>
        <div class="text-center mb-4">
            <div class="w-12 h-12 mx-auto rounded-xl bg-saas-warning/10 border-2 border-saas-warning flex items-center justify-center text-2xl shadow-ink-sm">🔄</div>
            <h3 class="mt-3 font-caveat text-2xl font-bold text-saas-navy">Upload Replacement Document</h3>
            <p class="mt-1 font-hand text-sm text-ink-muted">Upload a corrected or updated document for operator review</p>
        </div>
        <form id="replacementForm" class="space-y-4" enctype="multipart/form-data" action="{{ route('bookings.documents.replacements.store', $booking) }}">
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            
            <div>
                <label for="replacementOriginalDocId" class="block font-bold text-sm text-ink mb-1">Select Document to Replace <span class="text-red-600">*</span></label>
                <select id="replacementOriginalDocId" name="original_document_id" required
                        class="w-full bg-white border-2 border-ink rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-forest text-ink">
                    <option value="" disabled selected>Select a document to replace</option>
                </select>
            </div>
            
            <div>
                <label for="replacementFile" class="block font-bold text-sm text-ink mb-1">Replacement File <span class="text-red-600">*</span></label>
                <input type="file" id="replacementFile" name="replacement_file" required accept="image/*,application/pdf"
                       class="w-full bg-white border-2 border-ink rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-forest text-ink">
                <p class="mt-1 text-xs text-saas-slate">Accepted: JPG, PNG, PDF (max 25MB)</p>
            </div>
            
            <div>
                <label for="replacementNotes" class="block font-bold text-sm text-ink mb-1">Reason for Replacement <span class="text-red-600">*</span></label>
                <textarea id="replacementNotes" name="citizen_notes" rows="3" required
                          class="w-full bg-white border-2 border-ink rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-forest text-ink resize-none"
                          placeholder="Explain why this document needs to be replaced (e.g., wrong document uploaded, name mismatch, blurry scan, expired document)"></textarea>
            </div>
            
            <div class="pt-2">
                <button type="submit" class="w-full bg-saas-warning hover:bg-yellow-600 text-white font-bold text-lg py-3 rounded-xl border-2 border-ink shadow-ink wobbly-btn">
                    <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                    </svg>
                    Stage Replacement for Review ➔
                </button>
            </div>
                </form>
    </div>
</div>
@endif

@if($booking)
<script>
    // Document Replacement Modal Functions
    window.openReplacementModal = () => {
        // Populate the document select dropdown
        const select = document.getElementById('replacementOriginalDocId');
        select.innerHTML = '<option value="" disabled selected>Select a document to replace</option>';
        
        @if($booking)
        @foreach($booking->documents as $doc)
        select.innerHTML += `<option value="{{ $doc->id }}">{{ $doc->document_label }} ({{ $doc->original_name }})</option>`;
        @endforeach
        @endif
        
        const modal = document.getElementById('replacementModal');
        modal?.classList.remove('hidden');
        modal?.classList.add('flex');
        document.getElementById('replacementOriginalDocId')?.focus();
    };
    
    window.closeReplacementModal = () => {
        const modal = document.getElementById('replacementModal');
        modal?.classList.add('hidden');
        modal?.classList.remove('flex');
        document.getElementById('replacementForm')?.reset();
    };
    
    window.cancelReplacement = async (replacementId) => {
        if (!confirm('Are you sure you want to cancel this replacement request?')) return;
        
        try {
            const response = await fetch(`{{ route('bookings.documents.replacements.cancel', ['booking' => $booking->id, 'replacement' => '__ID__']) }}`.replace('__ID__', replacementId), {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
                },
            });
            
            const data = await response.json();
            if (data.success) {
                alert('Replacement cancelled successfully');
                location.reload();
            } else {
                alert('Error: ' + (data.error || 'Failed to cancel replacement'));
            }
        } catch (e) {
            alert('Error: ' + e.message);
        }
    };
    
    // Handle form submission
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('replacementForm');
        if (form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                
                const formData = new FormData(form);
                const submitBtn = form.querySelector('button[type="submit"]');
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<svg class="w-5 h-5 inline mr-2 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 014.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg> Staging...';
                
                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: formData,
                    });
                    
                    const data = await response.json();
                    if (data.success) {
                        alert('Replacement document staged for operator review!');
                        closeReplacementModal();
                        location.reload();
                    } else {
                        alert('Error: ' + (data.error || 'Failed to stage replacement'));
                    }
                } catch (e) {
                    alert('Error: ' + e.message);
                } finally {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg> Stage Replacement for Review ➔';
                }
            });
        }
    });
</script>
@endif
@endsection