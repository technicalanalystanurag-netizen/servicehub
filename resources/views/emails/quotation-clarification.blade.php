<x-email-shell :title="'Quotation Clarification Requested - '.$quotation->reference_number">
    <p>Hello Admin,</p>

    <p>A customer has requested clarification on a quotation for booking <strong>{{ $booking->tracking_code }}</strong>.</p>

    <table class="details">
        <tr>
            <td><strong>Quotation Reference:</strong></td>
            <td>{{ $quotation->reference_number }}</td>
        </tr>
        <tr>
            <td><strong>Customer:</strong></td>
            <td>{{ $booking->customer_name ?? $booking->user?->name ?? 'N/A' }}</td>
        </tr>
    </table>

    <p><strong>Customer Note:</strong></p>
    <p>{{ $note }}</p>

    <p>
        <a class="button" href="{{ $trackingUrl }}">Track Order</a>
    </p>

    <p>Thank you,<br><strong>Digital Cafe Online</strong></p>
</x-email-shell>
