# Project Architecture

Digital Cafe Online is a Laravel 12 monolith (PHP 8.3) with Blade views,
Tailwind CSS v4 and Vite. The database is SQLite in development.

## Request layers

```
routes/web.php
  -> Middleware: SecurityHeaders, LocalizationMiddleware,
     RateLimitPublicEndpoints, AdminMiddleware, OperatorMiddleware,
     EnsureEmailIsVerified, ActiveProviderMiddleware
  -> Controllers (app/Http/Controllers)
  -> Services (app/Services)
  -> Models (app/Models) -> SQLite / MySQL
  -> Views (resources/views, Blade + layouts.app)
```

## Controllers (28)

- Public: `PublicServiceController`, `PolicyController`, `LanguageController`.
- Customer: `DashboardController`, `BookingController`, `QuotationController`,
  `PaymentController`, `RefundController`, `DocumentController`,
  `DocumentReplacementController`, `ProfilePhotoController`, `ReceiptController`.
- Admin: `AdminWorkspaceController`, `AdminOperatorController`,
  `Admin\UserController`, `Admin\ProviderController`, `ServiceController`,
  `SettlementController`, `MailController`.
- Operator: `OperatorController`.
- Provider: `Provider\ProviderPortalController`, `Provider\Auth\ProviderSessionController`.
- Auth: `Auth\*` controllers.

## Service layer

| Service | Responsibility |
| --- | --- |
| `PricingCalculationService` | Fixed-price breakdown |
| `TaxCalculationService` | Tax rules and descriptions |
| `QuotationTransitionService` | Quotation state machine |
| `PaymentTransitionService` | Payment state machine |
| `RefundService` / `RefundTransitionService` | Refund request, approval, processing |
| `WorkTransitionService` | Operator work state machine |
| `SettlementTransitionService` | Settlement state machine |
| `SlaService` | SLA events and breaches |
| `BookingTransitionService` | Booking state machine |
| `CashfreeService` | Payment gateway wrapper |
| `BookingNotificationService` | Customer, admin, operator email |
| `WhatsAppCloudApiService`, `WhatsAppTemplates` | WhatsApp Cloud API |
| `AuditLogger` | Audit trail (`audit_logs`) |
| `DocumentService`, `DocumentReplacementService` | Private documents |
| `ReceiptService` | Receipt files |
| `ConsentManager`, `LocalizationService`, `MailConfigurator` | Support services |

## Data model (main tables)

`users`, `services`, `service_categories`, `service_images`, `providers`,
`operators`, `bookings`, `booking_documents`, `booking_status_histories`,
`quotations`, `quotation_items`, `payment_transactions`, `refunds`,
`sla_events`, `settlement_batches`, `settlement_items`,
`business_ledger_entries`, `audit_logs`, `notification_logs`, `mail_settings`.

## Money separation

Government fee, cafe service charge, additional charges, discount, tax,
customer total, operator earning, company share and gateway fees are stored in
separate columns. `BusinessLedgerEntry` records each component with an
`entry_type`; the government fee is never a revenue entry.

## Observers and commands

- `BookingObserver`: audit log, SLA event, auto quotation for fixed-price
  services, cache invalidation.
- `app/Console/Commands/OperatorAssignmentTimeoutCommand.php`: operator
  assignment timeout.

## Key invariants

1. All amounts are calculated on the server.
2. Payment state lives in `bookings.payment_status`; gateway values never write
   to `bookings.status`.
3. Each lifecycle has its own state machine class.
4. Documents are private and served through signed URLs.
