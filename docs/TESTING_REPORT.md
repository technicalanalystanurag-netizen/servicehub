# Testing Report

Date: 2026-12-14

## Commands run

| Command | Result |
| --- | --- |
| `php artisan test --compact` | 390 passed, 1359 assertions, exit 0 |
| `composer validate --no-check-publish` | Valid |
| `npm run build` | PASS |
| `php artisan migrate --status` | All migrations ran |
| `php artisan route:list` | 6 settlement routes, no duplicate route names |

## Test levels

### Unit and feature (PHPUnit)

Covered areas:

- Pricing and tax separation (`PricingCalculationServiceTest`, `ServicePricingTest`).
- Quotation lifecycle and versions (`QuotationLifecycleTest`, `QuotationTransitionServiceTest`).
- Payment webhook and state separation (`PaymentControllerWebhookTest`).
- Refund lifecycle (`RefundControllerTest`, `RefundTransitionServiceTest`).
- Work and SLA (`WorkTransitionServiceTest`, `SlaServiceTest`).
- Settlement (`SettlementTransitionServiceTest`, `SettlementPageTest`).
- Auth, catalog, documents, operator portal (`AuthTest`, `PublicServiceCatalogTest`,
  `DocumentRevocationTest`, `OperatorTest`).
- End-to-end PHP lifecycle (`DigitalCafeLifecycleTest`, 23 steps).

### Integration

- Cashfree webhook uses a mocked `CashfreeService`.
- Mail uses the `array` transport in `phpunit.xml`.
- Queue is `sync`, cache is `array`, database is SQLite `:memory:`.

### Browser E2E

NOT TESTED in this pass. Playwright specs exist (`e2e-tests/`,
`playwright.e2e.config.ts`) but no server was started for them.

### Security tests

- Cross-customer quotation access returns 403 (`QuotationLifecycleTest`).
- Settlement page rejects non-admin users (`SettlementPageTest`).
- Refund rejects other customers and non-admin approval (`RefundControllerTest`).
- Document download uses signed URLs.

## Test isolation

`phpunit.xml` sets `DB_DATABASE=:memory:`, so tests never touch
`database/database.sqlite`. A file copy of the local database was made before
any migration: `storage/backups/database-20261214-131615.sqlite`.

## Not covered / risks

- No real Cashfree sandbox request was sent (no credentials).
- No email or WhatsApp message was sent.
- Playwright not run.
