@component('components::mail', ['color' => '#c2410c'])
@slot('title')
Quotation Accepted - {{ $quotation->reference_number }}
@endslot

<p>Hello Admin,</p>

<p>A customer has accepted a quotation for booking <strong>{{ $booking->tracking_code }}</strong>.</p>

<table>
    <tr>
        <td><strong>Quotation Reference:</strong></td>
        <td>{{ $quotation->reference_number }}</td>
    </tr>
    <tr>
        <td><strong>Total Payable:</strong></td>
        <td><strong>?{{ number_format((float) $totalPayable, 2) }}</strong></td>
    </tr>
    <tr>
        <td><strong>Customer:</strong></td>
        <td>{{ $booking->customer_name ?? $booking->user?->name ?? 'N/A' }}</td>
    </tr>
</table>

<p>
    <a href="{{ $trackingUrl }}" style="background:#c2410c;color:#ffffff;padding:12px 24px;text-decoration:none;border-radius:6px;display:inline-block;">
        Track Order
    </a>
</p>

<p>The booking is now ready for payment initiation.</p>

<p>Thank you,<br><strong>Digital Cafe Online</strong></p>

@endcomponent
