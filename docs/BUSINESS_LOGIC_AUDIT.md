# Digital Cafe Business Logic — Audit and Status

Date: 2026-12-14
Scope: Phase 0 audit plus verification of the uncommitted quotation and payment work.
Database: existing SQLite file, all migrations already applied. No reset command was run.

## 1. Existing architecture (verified by inspection)

| Area | Implementation |
| --- | --- |
| Framework | Laravel 12, Blade, Tailwind v4, Vite |
| Customer auth | `AuthController` set, email verification, sessions |
| Service catalog | `Service`, `ServiceCategory`, `ServiceImage`, fixed price and `manual_quote` request mode |
| Bookings | `Booking` model, `BookingController`, document upload, tracking code, proof review |
| Providers | `Provider` guard and provider portal (kept separate from operators) |
| Operators | `Operator` table, `OperatorBooking` assignment table, operator portal |
| Payments | `PaymentController` + `CashfreeService`, webhook, server-side return reconciliation |
| Refunds | `Refund`, `RefundController`, `RefundService`, gateway refund webhook |
| Notifications | `BookingNotificationService`, `AdminNotificationService`, `NotificationLog` |
| Documents | private storage, `DocumentController`, signed download route, replacement history |
| Audit | `AuditLogger` writing `audit_logs` |

## 2. Work already present in the working tree before this audit

Uncommitted models, migrations, controllers and views for quotations, payment
transactions, business ledger entries, settlement batches/items and booking
status history. These migrations are already applied to the local SQLite file.

A second process was writing state-machine services and integration tests while
this audit ran (files changed between 10:29 and 10:54). Those files are not part
of this audit and still fail. Do not run a destructive reset to "clean" them.

## 3. Defects found and fixed in this pass

| # | Defect | Fix | Evidence |
| --- | --- | --- | --- |
| 1 | Payment webhook failure wrote a gateway value into `bookings.status` (`payment_failed`) | Payment events now change only `payment_status`; workflow status is untouched | `PaymentControllerWebhookTest` 5/5 pass |
| 2 | `Booking::$fillable` did not include `quotation_id`, `quotation_version`, `quotation_snapshot`, `payment_confirmed_at`, so acceptance silently lost the financial snapshot | Fields added to fillable and cast | `QuotationLifecycleTest` acceptance test |
| 3 | `QuotationController` used `BookingStatusHistory` without importing it, so send/accept/decline crashed | Import added | quotation tests |
| 4 | Repeated quotation acceptance returned an error instead of being idempotent | Accept now returns an informational message when the quotation is already accepted | idempotency test |
| 5 | Quotation status history captured `from_status` after the update | Captured before the update | inspection |
| 6 | Quotation views used `<x-layout>`, which does not exist in this project | Replaced with `@extends('layouts.app')` in 3 views | customer view test returns 200 |
| 7 | Customer accept/decline were `<a href>` links to POST routes | Replaced with CSRF-protected forms | rendered view test |
| 8 | Admin "Revise" button was a link to a PUT route | Replaced with a POST form plus `@method('PUT')` | inspection |
| 9 | Payment page link pointed at a POST route | Replaced with a form and fetch call with CSRF | not exercised in a browser |
| 10 | Currency showed `?` because of a broken encoding | Restored `₹` in both quotation views | view assertion |
| 11 | `BookingNotificationService` used the `Queueable` and `SerializesModels` traits without imports, so quotation emails crashed the request | Imports added | quotation send test |
| 12 | `CashfreeService` used `Cashfree::SANDBOX`; the SDK defines these as instance properties, so payment initiation always failed with a 500 | Uses integer environment values 0/1 | payment initiation test resolves the real service |
| 13 | Cashfree SDK constructor runs a broken Sentry block (undefined `$env`) that reports to a hardcoded DSN | Error analytics disabled (last constructor argument `false`) | payment initiation test |

## 4. Added tests

`tests/Feature/QuotationLifecycleTest.php`: 12 tests, 75 assertions.
Covered: draft creation with separated components, admin-only creation, send,
customer view, acceptance with immutable snapshot, repeated acceptance,
cross-customer isolation, declined quotation, expired quotation, revision
versioning, revision of an accepted quotation blocked, payment blocked without
acceptance, payment order linked to the accepted quotation, and ledger
separation of government fee, service charge and tax.

## 5. Results

| Check | Result |
| --- | --- |
| Quotation lifecycle tests | PASS — 12/12, 75 assertions |
| Webhook payment tests | PASS — 5/5 |
| `npm run build` | PASS — Vite build completed |
| Full PHPUnit suite | FAIL — 19 failed, 313 passed, at 10:52 |
| Playwright E2E | NOT TESTED — no server started in this pass |
| Browser check of quotation pages | NOT TESTED — HTTP render checked only |

All 19 failures are in the concurrently written state-machine services and
`DigitalCafeLifecycleTest`. They are not in the quotation, payment webhook or
refund code paths verified above.

## 6. Open items

1. Settlement commission is hardcoded to 80% in `SettlementController`. The
   briefing forbids hardcoded commission. It must read a configured rate.
2. Settlement routes are named `settlements.*`, but the controller redirects to
   `admin.settlements.show`. Check this before using the settlement desk.
3. Quotations do not move to `expired` on a schedule; expiry is evaluated at
   acceptance time only.
4. Booking `status` still receives quotation stage values
   (`quotation_sent`, `quotation_accepted`). Decide whether these belong in the
   workflow status or in a separate dimension.
5. No Playwright run and no visual review of the quotation pages.
6. Do not commit or push without approval.
