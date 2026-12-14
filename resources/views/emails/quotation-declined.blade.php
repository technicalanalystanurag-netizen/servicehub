@component('components::mail', ['color' => '#c2410c'])
@slot('title')
Quotation Declined - {{ $quotation->reference_number }}
@endslot

<p>Hello Admin,</p>

<p>A customer has declined a quotation for booking <strong>{{ $booking->tracking_code }}</strong>.</p>

<table>
    <tr>
        <td><strong>Quotation Reference:</strong></td>
        <td>{{ $quotation->reference_number }}</td>
    </tr>
    <tr>
        <td><strong>Customer:</strong></td>
        <td>{{ $booking->customer_name ?? $booking->user?->name ?? 'N/A' }}</td>
    </tr>
</table>

<p>The quotation has been declined and cannot proceed to payment.</p>

<p>Thank you,<br><strong>Digital Cafe Online</strong></p>

@endcomponent
