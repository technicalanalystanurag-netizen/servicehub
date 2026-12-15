<x-email-shell :title="'Quotation Prepared - '.$quotation->reference_number">
    <p>Hello {{ $booking->customer_name ?? $booking->service?->name ?? 'Customer' }},</p>

    <p>A quotation has been prepared for your service request.</p>

    <table class="details">
        <tr>
            <td><strong>Booking:</strong></td>
            <td>{{ $booking->tracking_code }}</td>
        </tr>
        <tr>
            <td><strong>Quotation Reference:</strong></td>
            <td>{{ $quotation->reference_number }}</td>
        </tr>
        <tr>
            <td><strong>Service:</strong></td>
            <td>{{ $quotation->service_description }}</td>
        </tr>
        <tr>
            <td><strong>Government Fee:</strong></td>
            <td>&#8377;{{ number_format((float) $quotation->government_fee, 2) }}</td>
        </tr>
        <tr>
            <td><strong>Digital Cafe Service Charge:</strong></td>
            <td>&#8377;{{ number_format((float) $quotation->cafe_service_charge, 2) }}</td>
        </tr>
        @if((float) $quotation->tax_amount > 0)
        <tr>
            <td><strong>Applicable Tax:</strong></td>
            <td>&#8377;{{ number_format((float) $quotation->tax_amount, 2) }}</td>
        </tr>
        @endif
        @if((float) $quotation->discount_amount > 0)
        <tr>
            <td><strong>Discount:</strong></td>
            <td>-&#8377;{{ number_format((float) $quotation->discount_amount, 2) }}</td>
        </tr>
        @endif
        <tr>
            <td><strong>Total Payable:</strong></td>
            <td><strong>&#8377;{{ number_format((float) $totalPayable, 2) }}</strong></td>
        </tr>
        <tr>
            <td><strong>Valid Until:</strong></td>
            <td>{{ $validUntil }}</td>
        </tr>
    </table>

    <p>
        <a class="button" href="{{ $quotationUrl }}">View Quotation</a>
    </p>

    <p>Please review the quotation and accept or decline it from your account. The quotation is valid until {{ $validUntil }}.</p>

    <p>Thank you,<br><strong>Digital Cafe Online</strong></p>
</x-email-shell>
