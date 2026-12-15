<x-email-shell :title="'Quotation Accepted - '.$quotation->reference_number">
    <p>Hello Admin,</p>

    <p>A customer has accepted a quotation for booking <strong>{{ $booking->tracking_code }}</strong>.</p>

    <table class="details">
        <tr>
            <td><strong>Quotation Reference:</strong></td>
            <td>{{ $quotation->reference_number }}</td>
        </tr>
        <tr>
            <td><strong>Total Payable:</strong></td>
            <td><strong>&#8377;{{ number_format((float) $totalPayable, 2) }}</strong></td>
        </tr>
        <tr>
            <td><strong>Customer:</strong></td>
            <td>{{ $booking->customer_name ?? $booking->user?->name ?? 'N/A' }}</td>
        </tr>
    </table>

    <p>
        <a class="button" href="{{ $trackingUrl }}">Track Order</a>
    </p>

    <p>The booking is now ready for payment initiation.</p>

    <p>Thank you,<br><strong>Digital Cafe Online</strong></p>
</x-email-shell>
