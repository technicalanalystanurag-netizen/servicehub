<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Receipt - {{ $booking->tracking_code }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        @page {
            margin: 20mm 15mm;
            @bottom-center {
                content: "Page " counter(page) " of " counter(pages);
                font-size: 10pt;
                color: #666;
            }
        }

        body {
            font-family: 'DejaVu Sans', 'Noto Sans', Arial, sans-serif;
            font-size: 11pt;
            line-height: 1.5;
            color: #1a1a2e;
            background: white;
        }

        .receipt-container {
            max-width: 100%;
            padding: 20px;
        }

        /* Header */
        .header {
            text-align: center;
            border-bottom: 3px solid #2d6a4f;
            padding-bottom: 20px;
            margin-bottom: 25px;
        }

        .logo {
            max-width: 120px;
            margin-bottom: 10px;
        }

        .company-name {
            font-family: 'Georgia', serif;
            font-size: 28pt;
            font-weight: bold;
            color: #1a1a2e;
            margin-bottom: 5px;
            letter-spacing: 1px;
        }

        .tagline {
            font-size: 11pt;
            color: #4a4a6a;
            font-style: italic;
        }

        .receipt-title {
            background: #2d6a4f;
            color: white;
            padding: 12px 20px;
            font-size: 16pt;
            font-weight: bold;
            text-align: center;
            letter-spacing: 2px;
            margin: 25px 0;
            border-radius: 4px;
        }

        /* Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        .info-box {
            background: #f8f9fa;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            padding: 15px;
        }

        .info-box.full-width {
            grid-column: span 2;
        }

        .info-label {
            font-size: 8pt;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #6b7280;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .info-value {
            font-size: 11pt;
            font-weight: 500;
            color: #1a1a2e;
            word-break: break-word;
        }

        .info-value.mono {
            font-family: 'Courier New', monospace;
            font-weight: bold;
            letter-spacing: 1px;
            font-size: 12pt;
            color: #2d6a4f;
        }

        /* Service Details */
        .section-title {
            font-size: 13pt;
            font-weight: bold;
            color: #1a1a2e;
            border-bottom: 2px solid #2d6a4f;
            padding-bottom: 8px;
            margin: 25px 0 15px;
        }

        .service-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
            font-size: 10pt;
        }

        .service-table th,
        .service-table td {
            border: 1px solid #d0d0d0;
            padding: 10px 12px;
            text-align: left;
        }

        .service-table th {
            background: #2d6a4f;
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 9pt;
            letter-spacing: 0.5px;
        }

        .service-table tr:nth-child(even) td {
            background: #f8fafc;
        }

        .service-table .text-right {
            text-align: right;
        }

        .service-table .text-center {
            text-align: center;
        }

        /* Amount Summary */
        .amount-summary {
            background: #f0fdf4;
            border: 2px solid #2d6a4f;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .amount-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #dcfce7;
        }

        .amount-row:last-child {
            border-bottom: none;
            font-weight: bold;
            font-size: 12pt;
            color: #2d6a4f;
        }

        .amount-label {
            color: #166534;
        }

        .amount-value {
            font-weight: 600;
        }

        .amount-value.total {
            font-size: 13pt;
            color: #2d6a4f;
        }

        /* Status Badge */
        .status-badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 9pt;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pending { background: #fef3c7; color: #92400e; }
        .status-approved { background: #dbeafe; color: #1e40af; }
        .status-in_progress { background: #dbeafe; color: #1e40af; }
        .status-completed { background: #dcfce7; color: #166534; }
        .status-rejected { background: #fee2e2; color: #991b1b; }

        /* Timeline */
        .timeline {
            position: relative;
            padding-left: 20px;
            margin: 25px 0;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 8px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #d1d5db;
        }

        .timeline-item {
            position: relative;
            padding-bottom: 20px;
            padding-left: 20px;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: -20px;
            top: 4px;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            border: 3px solid white;
        }

        .timeline-item.completed::before { background: #2d6a4f; border-color: #2d6a4f; }
        .timeline-item.current::before { background: #2d6a4f; border-color: #2d6a4f; box-shadow: 0 0 0 3px rgba(45, 106, 79, 0.2); }
        .timeline-item.pending::before { background: white; border-color: #d1d5db; }

        .timeline-time {
            font-size: 9pt;
            color: #6b7280;
            margin-bottom: 2px;
        }

        .timeline-title {
            font-weight: 600;
            color: #1a1a2e;
            margin-bottom: 2px;
        }

        .timeline-desc {
            font-size: 9.5pt;
            color: #6b7280;
        }

        /* Documents */
        .documents-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }

        .doc-card {
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            padding: 12px;
            background: #fafafa;
        }

        .doc-name {
            font-weight: 500;
            font-size: 9.5pt;
            color: #1a1a2e;
            margin-bottom: 4px;
            word-break: break-word;
        }

        .doc-meta {
            font-size: 8pt;
            color: #6b7280;
        }

        /* Footer */
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
            text-align: center;
            font-size: 9pt;
            color: #6b7280;
        }

        .footer-links {
            margin-top: 10px;
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .footer-links a {
            color: #2d6a4f;
            text-decoration: none;
            font-size: 9pt;
        }

        .footer-links a:hover {
            text-decoration: underline;
        }

        .watermark {
            position: fixed;
            bottom: 30px;
            right: 30px;
            font-size: 60pt;
            color: rgba(45, 106, 79, 0.05);
            font-weight: bold;
            transform: rotate(-15deg);
            pointer-events: none;
            z-index: -1;
        }

        .qr-code {
            width: 80px;
            height: 80px;
            margin: 0 auto 10px;
        }

        @media print {
            .no-print {
                display: none !important;
            }
        }

        .preview-notice {
            background: #fef3c7;
            border: 1px solid #f59e0b;
            border-radius: 6px;
            padding: 12px;
            text-align: center;
            color: #92400e;
            font-weight: 500;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="watermark">OFFICIAL</div>
    
    <div class="receipt-container">
        @if (isset($preview) && $preview)
            <div class="preview-notice">PREVIEW MODE - This is not an official receipt</div>
        @endif

        <header class="header">
            <img src="{{ asset('images/service_hub_logo.png') }}" alt="Digital Cafe Online" class="logo" onerror="this.style.display='none'">
            <div class="company-name">Digital Cafe Online</div>
            <div class="tagline">Official Cyber Cafe & Government Form Filing Services</div>
        </header>

        <div class="receipt-title">Official Receipt & Acknowledgment</div>

        {{-- The QR is generated locally: a remote QR service (api.qrserver.com)
             made every receipt generation a network-dependent request, which
             stalled payment confirmation for minutes whenever the third-party
             endpoint was slow or unreachable. SVG output keeps the generator
             pure-PHP (the PNG backend requires ext-imagick, which is not
             guaranteed on every host), and DomPDF renders SVG natively. --}}
        @php
            $qrPayload = (isset($preview) && $preview)
                ? 'PREVIEW MODE'
                : route('orders.track', ['code' => $booking->tracking_code]);
            $qrDataUri = 'data:image/svg+xml;base64,'.base64_encode(
                \SimpleSoftwareIO\QrCode\Facades\QrCode::size(160)->generate($qrPayload)
            );
        @endphp
        <div style="text-align: center; margin-bottom: 20px;">
            <img src="{{ $qrDataUri }}" alt="Track Order QR Code" class="qr-code">
        </div>

        <!-- Primary Info Grid -->
        <div class="info-grid">
            <div class="info-box">
                <div class="info-label">Tracking Code</div>
                <div class="info-value mono">{{ $booking->tracking_code }}</div>
            </div>

            <div class="info-box">
                <div class="info-label">Receipt Number</div>
                <div class="info-value mono">{{ $booking->receipt_number }}</div>
            </div>

            <div class="info-box">
                <div class="info-label">Application Date</div>
                <div class="info-value">{{ $booking->created_at->format('d M Y, h:i A') }}</div>
            </div>

            <div class="info-box">
                <div class="info-label">Status</div>
                <div class="info-value">
                    <span class="status-badge status-{{ $booking->status }}">
                        {{ ucfirst(str_replace('_', ' ', $booking->status)) }}
                    </span>
                </div>
            </div>

            <div class="info-box">
                <div class="info-label">Applicant Name</div>
                <div class="info-value">{{ $booking->customer_name }}</div>
            </div>

            <div class="info-box">
                <div class="info-label">WhatsApp / Mobile</div>
                <div class="info-value">{{ $booking->whatsapp_number }}</div>
            </div>

            <div class="info-box">
                <div class="info-label">Service</div>
                <div class="info-value">{{ $booking->service->name ?? 'Custom Task' }}</div>
            </div>

            <div class="info-box">
                <div class="info-label">Total Collected</div>
                <div class="info-value mono">{{ $breakdown['available'] ? $breakdown['currency'].number_format((float) $breakdown['total'], 2) : 'Unavailable' }}</div>
            </div>

            @if ($booking->currentOperator)
            <div class="info-box">
                <div class="info-label">Assigned Operator</div>
                <div class="info-value">{{ $booking->currentOperator->name }}</div>
            </div>
            @endif

            <div class="info-box full-width">
                <div class="info-label">Customer Notes</div>
                <div class="info-value">{{ $booking->customer_notes ?? '—' }}</div>
            </div>
        </div>

        <!-- Service Details Table -->
        <h3 class="section-title">Service Details</h3>
        <table class="service-table">
            <thead>
                <tr>
                    <th style="width: 34%;">Service</th>
                    <th style="width: 18%;">Category</th>
                    <th class="text-center" style="width: 18%;">Digital Cafe Service Charge</th>
                    <th class="text-center" style="width: 15%;">Government Fee</th>
                    <th class="text-center" style="width: 15%;">Total Collected</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ $booking->service->name ?? 'Custom Digital Task' }}</td>
                    <td>{{ $booking->service->category->name ?? 'General' }}</td>
                    <td class="text-center">{{ $breakdown['available'] ? $breakdown['currency'].number_format((float) $breakdown['cafe_service_charge'], 2) : 'Unavailable' }}</td>
                    <td class="text-center">{{ $breakdown['available'] ? $breakdown['currency'].number_format((float) $breakdown['government_fee'], 2) : 'Unavailable' }}</td>
                    <td class="text-center">{{ $breakdown['available'] ? $breakdown['currency'].number_format((float) $breakdown['total'], 2) : 'Unavailable' }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Payment Breakdown -->
        <h3 class="section-title">Payment Breakdown</h3>
        <div class="amount-summary">
            @if ($breakdown['available'])
                <div class="amount-row">
                    <span class="amount-label">Government Fee <small style="color:#166534;">(included in the total collected)</small></span>
                    <span class="amount-value">{{ $breakdown['currency'].number_format((float) $breakdown['government_fee'], 2) }}</span>
                </div>
                <div class="amount-row">
                    <span class="amount-label">Digital Cafe Service Charge</span>
                    <span class="amount-value">{{ $breakdown['currency'].number_format((float) $breakdown['cafe_service_charge'], 2) }}</span>
                </div>
                <div class="amount-row">
                    <span class="amount-label">Additional Charges</span>
                    <span class="amount-value">{{ $breakdown['currency'].number_format((float) $breakdown['additional_charges'], 2) }}</span>
                </div>
                <div class="amount-row">
                    <span class="amount-label">Tax</span>
                    <span class="amount-value">{{ $breakdown['currency'].number_format((float) $breakdown['tax_amount'], 2) }}</span>
                </div>
                <div class="amount-row">
                    <span class="amount-label">Discount</span>
                    <span class="amount-value">{{ $breakdown['currency'].number_format((float) $breakdown['discount_amount'], 2) }}</span>
                </div>
                <div class="amount-row">
                    <span class="amount-label">Total Collected by Digital Cafe Online</span>
                    <span class="amount-value total">{{ $breakdown['currency'].number_format((float) $breakdown['total'], 2) }}</span>
                </div>
                @if ($breakdown['reference_number'])
                    <div class="amount-row">
                        <span class="amount-label">Accepted Quotation</span>
                        <span class="amount-value">{{ $breakdown['reference_number'] }}</span>
                    </div>
                @endif
            @else
                <div class="amount-row">
                    <span class="amount-label">Government Fee</span>
                    <span class="amount-value">Unavailable</span>
                </div>
                <div class="amount-row">
                    <span class="amount-label">Digital Cafe Service Charge</span>
                    <span class="amount-value">Unavailable</span>
                </div>
                <div class="amount-row">
                    <span class="amount-label">Additional Charges</span>
                    <span class="amount-value">Unavailable</span>
                </div>
                <div class="amount-row">
                    <span class="amount-label">Tax</span>
                    <span class="amount-value">Unavailable</span>
                </div>
                <div class="amount-row">
                    <span class="amount-label">Discount</span>
                    <span class="amount-value">Unavailable</span>
                </div>
                <div class="amount-row">
                    <span class="amount-label">Total Collected by Digital Cafe Online</span>
                    <span class="amount-value total">Unavailable</span>
                </div>
                <p style="margin-top: 12px; font-size: 8.5pt; color:#166534;">
                    No accepted pricing snapshot is recorded for this booking, so every fee component is reported as unavailable.
                </p>
            @endif
        </div>

        <!-- Timeline -->
        <h3 class="section-title">Application Timeline</h3>
        <div class="timeline">
            <div class="timeline-item completed">
                <div class="timeline-time">{{ $booking->created_at->format('d M Y, h:i A') }}</div>
                <div class="timeline-title">Application Submitted</div>
                <div class="timeline-desc">Your application was received and queued for processing.</div>
            </div>

            @if (in_array($booking->status, ['approved', 'in_progress', 'needs_info', 'completion_review', 'completed']))
                @php
                    $assignedAt = $booking->operatorAssignments->where('status', 'accepted')->first()?->accepted_at;
                @endphp
                <div class="timeline-item {{ $booking->status === 'approved' ? 'current' : 'completed' }}">
                    <div class="timeline-time">{{ $assignedAt ? $assignedAt->format('d M Y, h:i A') : '—' }}</div>
                    <div class="timeline-title">Operator Assigned</div>
                    <div class="timeline-desc">A certified cyber operator has been assigned to your application.</div>
                </div>
            @else
                <div class="timeline-item pending">
                    <div class="timeline-time">Pending</div>
                    <div class="timeline-title">Operator Assignment</div>
                    <div class="timeline-desc">Waiting for an available operator to be assigned.</div>
                </div>
            @endif

            @if (in_array($booking->status, ['in_progress', 'needs_info', 'completion_review', 'completed']))
                <div class="timeline-item {{ $booking->status === 'in_progress' || $booking->status === 'needs_info' ? 'current' : 'completed' }}">
                    <div class="timeline-time">—</div>
                    <div class="timeline-title">Form Processing</div>
                    <div class="timeline-desc">Your application is being processed on the official government portal.</div>
                </div>
            @else
                <div class="timeline-item pending">
                    <div class="timeline-time">Pending</div>
                    <div class="timeline-title">Form Processing</div>
                    <div class="timeline-desc">Waiting for operator to begin form submission.</div>
                </div>
            @endif

            @if ($booking->status === 'completed')
                @php
                    $completedAt = $booking->operatorAssignments->where('status', 'completed')->first()?->completed_at ?? $booking->completed_at;
                @endphp
                <div class="timeline-item completed">
                    <div class="timeline-time">{{ $completedAt ? $completedAt->format('d M Y, h:i A') : $booking->updated_at->format('d M Y, h:i A') }}</div>
                    <div class="timeline-title">Completed</div>
                    <div class="timeline-desc">Your application has been successfully submitted. @if ($booking->whatsapp_notified) Official receipt delivered via WhatsApp. @endif</div>
                </div>
            @else
                <div class="timeline-item pending">
                    <div class="timeline-time">Pending</div>
                    <div class="timeline-title">Completion</div>
                    <div class="timeline-desc">Awaiting official submission confirmation and receipt generation.</div>
                </div>
            @endif
        </div>

        <!-- Documents -->
        @if ($booking->documents->count() > 0)
        <h3 class="section-title">Submitted Documents</h3>
        <div class="documents-list">
            @foreach ($booking->documents as $doc)
            <div class="doc-card">
                <div class="doc-name">{{ $doc->document_label }}: {{ $doc->original_name }}</div>
                <div class="doc-meta">
                    Type: {{ $doc->mime_type }} | Size: {{ $doc->file_size ? number_format($doc->file_size / 1024, 1) . ' KB' : '—' }}
                    @if ($doc->is_verified) | <span style="color:#2d6a4f;">✓ Verified</span> @endif
                </div>
            </div>
            @endforeach
        </div>
        @endif

        <!-- Footer -->
        <footer class="footer">
            <p><strong>Digital Cafe Online Cyber Cafe Desk</strong></p>
            <p>Uttar Pradesh, India (address to be updated)</p>
            <p>✉️ {{ config('ui.business.email', 'support@digitalcafeonline.in') }}@if(config('ui.business.phone')) | 📞 {{ config('ui.business.phone') }}@endif</p>
            
            <div class="footer-links">
                <a href="{{ url('/privacy') }}">Privacy Policy</a>
                <a href="{{ url('/terms') }}">Terms of Service</a>
                <a href="{{ url('/refund-cancellation-policy') }}">Refund Policy</a>
                <a href="{{ url('/data-deletion') }}">Data Deletion</a>
                <a href="{{ url('/contact') }}">Contact Us</a>
            </div>

            <p style="margin-top: 15px; font-size: 8pt; color: #9ca3af;">
                This is an official receipt generated by Digital Cafe Online.
                Digital Cafe Online is an independent service provider and not affiliated with any government agency.
                @if ($breakdown['available'])
                    The government fee shown in the breakdown is included in the total collected by Digital Cafe Online and is not Digital Cafe Online revenue.
                @else
                    No fee breakdown can be shown because no accepted pricing snapshot is recorded for this booking.
                @endif
            </p>

            <p style="margin-top: 10px; font-size: 8pt; color: #9ca3af;">
                Generated on {{ $generatedAt->format('d M Y, h:i A') }} | Tracking: {{ $booking->tracking_code }} | Receipt: {{ $booking->receipt_number }}
            </p>
        </footer>
    </div>

    @if (!isset($preview) || !$preview)
    <script>
        // Auto-print on load for official receipts
        window.addEventListener('load', function() {
            // Small delay to ensure QR code and styles are fully rendered
            setTimeout(function() {
                window.print();
            }, 500);
        });
    </script>
    @endif
</body>
</html>