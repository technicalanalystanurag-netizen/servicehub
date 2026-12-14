# QA Project Context — ServiceHub (Digital Cafe Online)

## Product
- **Name:** ServiceHub (Digital Cafe Online)
- **Purpose:** Laravel service platform for online service catalog, booking, tracking, receipts, operator/admin flows — matches EasyFormApply-style service catalog/category/booking/tracking/receipt/operator/admin flows.
- **Type:** SaaS / web application (Laravel + Blade + Tailwind)
- **Production URL:** Not yet deployed (local development)
- **Staging URL:** None configured
- **Development URL:** http://127.0.0.1:8011
- **Critical user journeys:**
  1. Customer creates service request → Admin reviews → Quotation created → Customer accepts → Payment (Cashfree sandbox) → Payment confirmed → Operator assigned → Operator processes → Completion review → Settlement
  2. Customer views quotation details and accepts/declines
  3. Admin assigns approved operator to paid booking
  4. Operator accepts task, updates progress, submits completion proof
  5. Admin approves completion and marks settlement processed
  6. Customer tracks order by tracking code
  7. Admin dashboard metrics and settlement desk

## Tech Stack
- **Frontend:** Blade templates, Tailwind CSS v4, Vite, Alpine.js/lucide icons
- **Backend:** Laravel 12.62.0, PHP 8.3.36, REST-style routes, controllers, services
- **Database:** SQLite (local), existing migrations through 2026_12_14_200000
- **Cache/Queue:** Redis (SESSION_DRIVER, QUEUE_CONNECTION, CACHE_STORE), database fallback
- **Hosting:** Local development (php artisan serve), Docker setup in progress (Dockerfile + docker-compose.yml)
- **Monitoring:** Laravel Pulse installed/configured, Sentry config added (package install unresolved due to cashfree conflict)
- **Payments:** Cashfree PG SDK (sandbox), webhook signature verification

## Test Stack
- **Framework:** PHPUnit (Laravel's built-in testing)
- **Config Location:** `phpunit.xml` (Laravel default)
- **Test Directory:** `tests/Feature/`, `tests/Unit/`
- **E2E:** None configured yet (Playwright mentioned in project instructions but not installed)
- **Database for tests:** SQLite (in-memory via RefreshDatabase trait)
- **Factories:** User, Booking, Service, ServiceCategory, Operator, OperatorBooking, Quotation, PaymentTransaction, SettlementBatch, BookingStatusHistory, Refund, BookingDocument
- **Mocked services:** CashfreeService (Mockery), Mail (Mailtrap config, array mailer in testing)

## CI/CD
- **Platform:** GitHub Actions (`.github/workflows/ci.yml`)
- **Runs on:** Every push/PR
- **Blocks deploy:** CI must pass before merge (no auto-deploy configured yet)
- **Artifacts:** None currently saved

## Environments
- **Environments:** Local (SQLite) only; no staging/production yet
- **Mock services:** Cashfree sandbox mode for QA; Mailtrap SMTP config for email (array/log mailer in testing)
- **Environment parity:** Local SQLite mirrors production structure; third-party APIs (Cashfree, WhatsApp) use sandbox/dummy credentials

## Quality Goals
- **Coverage targets:** None explicitly set; existing suite has 179→332 tests (902→1206 assertions) after lifecycle implementation
- **Flake tolerance:** Not yet measured; 4 previously-flaky tests (PublicServiceCatalogTest, RateLimitResponseTest, ServicePricingTest) now pass individually and in full suite
- **Suite duration:** ~42 seconds for full suite (332 tests)
- **Metrics tracked:** None yet (no QA dashboard or coverage reporting configured)

## Risk Areas
| Area | Risk Level | Business Impact | Notes |
|------|-----------|----------------|-------|
| Payment webhook (Cashfree) | Critical | High | Signature verification, amount/currency match, idempotency — directly affects revenue |
| Quotation lifecycle | Critical | High | Accepted quotes immutable, revisions create new versions, expired quotes rejected |
| Operator assignment | Important | High | Only approved operators, no duplicate active assignments, locking for concurrent updates |
| Settlement | Important | High | Only eligible paid/completed bookings, no duplicate settlements, reversal creates correction record |
| Email notifications | Monitor | Medium | Mailtrap sandbox in QA; real SMTP in production; email failure must not break business flow |
| Document access | Important | Medium | Encrypted at rest, signed URLs, authorization checks on download/stream |

## Team
- **QA engineers:** None dedicated (developer-owned testing)
- **Developer-to-QA ratio:** Effectively infinite (solo/dev owns all tests)
- **Methodology:** Shift-left (TDD-style: tests written alongside implementation)
- **QA engagement:** During spec and implementation; tests written as part of feature delivery

## Conventions
- **Test file naming:** `*Test.php` in `tests/Feature/` and `tests/Unit/`
- **Test organization:** Feature tests grouped by domain (PaymentControllerWebhookTest, DigitalCafeLifecycleTest, AdminWorkspaceTest, etc.)
- **Branching strategy:** Main branch; feature work uncommitted locally; no PR/Push yet
- **Selector strategy:** N/A (no E2E yet); Blade views use semantic classes + Tailwind
- **Test-data strategy:** Factories (model factories) with `RefreshDatabase` trait for isolation
- **Naming:** `step_*` for lifecycle steps, `security_*` for security tests

## Done When
- `.agents/qa-project-context.md` exists with all nine sections (✓ complete)
- All sections contain evidenced values or explicit unknowns (✓ complete)

## Next Recommended Skill
- **playwright-automation** — set up E2E tests for the critical user journeys (none configured yet)
- **test-strategy** — define multi-quarter QA direction using Risk Areas and Quality Goals above
