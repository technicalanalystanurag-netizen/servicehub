# Business Logic

## Fixed-price services

1. Customer requests a service from the public catalog.
2. `BookingObserver` creates an accepted quotation (version 1) with the price
   snapshot: government fee, cafe charge, tax, discount and total.
3. Customer pays the quotation total.
4. Operations assign, process and deliver the work.

## Manual-quotation services

`pricing_type = manual_quote` or `request_mode = manual_quote`.

1. Customer sends a request; no automatic quotation is created.
2. Admin creates a draft quotation (version 1).
3. Admin sends it. Version history is kept; a revision creates version N+1 and
   marks version N as `revised`.
4. Customer accepts or declines. Expired quotations cannot be accepted.
5. Acceptance links the quotation to the booking (`quotation_id`,
   `quotation_version`, `quotation_snapshot`).
6. Payment uses the accepted quotation amount only.

## Payment rules

- Payment requires an accepted quotation and at least one valid amount.
- `PaymentController::initiate` creates a `PaymentTransaction` and a Cashfree
  order inside one database transaction.
- Gateway status is stored in `payment_status`. It never writes to
  `bookings.status`.
- The webhook is the source of truth. Signature verification is done by the
  Cashfree SDK.
- A successful payment writes ledger rows: government fee, cafe revenue, tax
  liability and customer payment.

## Refund rules (after this run)

States: `requested → under_review → approved → processing → refunded`
(with `rejected` and `failed` branches).

- A paid booking can request a refund.
- Only an admin can approve, reject or process.
- Approval stops at `approved`; money is only recorded as returned after
  `processRefund()`.
- The refund amount cannot exceed the captured amount.
- Government fee refundability follows the reason and work progress in
  `RefundService::calculateRefundAmount()`.

## Money separation

Government fee, cafe service charge, additional charges, discount, tax,
customer total, operator earning and company share are separate values.
The government fee is never revenue.

## SLA

`SlaService` records events with a due time and a breach flag. A service can
override the default SLA with `services.sla_hours`.

## Settlement

`SettlementController::calculate` builds a batch per operator. Operator earning
uses `config('services.commission.operator_percent')`, default 80%.
This default needs business approval.

## State machines

| Machine | Class |
| --- | --- |
| Booking | `BookingTransitionService` |
| Quotation | `QuotationTransitionService` |
| Payment | `PaymentTransitionService` |
| Work | `WorkTransitionService` |
| Refund | `RefundTransitionService` |
| Settlement | `SettlementTransitionService` |
