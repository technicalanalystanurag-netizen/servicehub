# QA Project Context — Digital Cafe Online

Last checked: 2026-12-13. Facts below are sourced from repository files, the current CLI runtime, or the user's task. Unknown values are left explicit.

## Product

Digital Cafe Online is a web app for browsing digital-service assistance, submitting requests with documents, and tracking request status through customer, administrator, and operator workflows.

- Product type: public service-request and operations web application.
- User-provided local URL: `http://127.0.0.1:8001`.
- Runtime caveat: the listener on port 8001 was launched from `C:\Users\LENOVO\Desktop\AI\Degital-cafe`, not this repository. Do not treat it as a verified ServiceHub runtime or use it for mutating QA. The Playwright config starts this repository on port 8002 by default.
- Critical journeys: discover/search/filter a service; inspect service details and fees; register/verify/login; submit a service request with files; track a request; view customer dashboard and edit profile; administer bookings/documents/payments/refunds; assign and update operator work; receive test-only notifications.

## Tech Stack

- Backend: PHP 8.3.36 CLI and Laravel 12 (Composer manifest requires `^12.0`; prior environment audit reports Laravel 12.62.0).
- UI: Blade, Tailwind CSS 4, Vite 7; JavaScript/TypeScript for frontend and E2E tests.
- Database: SQLite. Current local CLI resolves `database/database.sqlite`; `phpunit.xml` uses SQLite `:memory:`.
- ORM: Eloquent.
- Current local cache/session/queue drivers: database-backed; default filesystem is local; default mailer is log. These values are from a read-only Laravel config query.
- Payments: Cashfree SDK is configured in `config/services.php`; production credentials were not read. QA must override credentials and use no real payment calls.
- Hosting/CDN/production monitoring: unknown.

## Test Stack

### Backend
- Framework: PHPUnit through `php artisan test`; Composer declares `phpunit/phpunit` `^11.5.50`.
- Location: `tests/Feature/` and `tests/Unit/`.
- Isolation: `phpunit.xml` sets SQLite `:memory:`, array mail, sync queue, and array cache/session.
- Prior evidence: the 2026-12-13 real-user QA report records 14 Playwright tests passing in an earlier run; rerun results belong in the current QA report.

### E2E / Browser
- Framework: `@playwright/test` 1.66.0 (installed version from `npm ls` and `npx playwright --version`; manifest range is `^1.66.0`).
- Config: `playwright.config.ts`; test directory `e2e-tests/`; Chromium project.
- Existing coverage: homepage/navigation, responsive homepage, auth, public booking/upload, and tracking.
- Existing harness creates a temporary SQLite DB by default. Before this QA task, its encrypted-document filesystem root was not isolated from normal app storage; QA must isolate it before uploads.

### Build
- Vite production build: `npm run build`.
- Accessibility and performance automation: no dedicated axe or load-test framework was detected in the inspected manifests.

## CI/CD

- No `.github/workflows/` files were found.
- CI provider, test gates, deployment blockers, report retention, and sharding: unknown.

## Environments

- Local developer environment: repository root `C:\Users\LENOVO\Desktop\AI\servicehub`; current SQLite database `database/database.sqlite`; existing `.env` is present and must not be overwritten or exposed.
- Isolated QA: not yet provisioned at context creation. QA must use a distinct SQLite file and storage root, fake/test-only email, disabled WhatsApp/payment credentials, and a visible test-mode indicator.
- Port 8001: current listener maps to the separate `Degital-cafe` project. Leave it untouched; use an isolated ServiceHub QA port instead.
- Staging and production URLs, parity, and integration credentials: unknown.

## Quality Goals

- Agreed coverage percentage, flake-rate threshold, suite-duration budget, and performance budgets: not found in inspected repository sources; treat as unknown, not as approved targets.
- Current task acceptance: isolated data/storage; synthetic-only records; truthful PASS/FAIL/WARNING/NOT TESTED results; no real messages, payments, or government submissions.

## Risk Areas

Incident history and likelihood data are unavailable; the following are proposed risk areas based on the code and user requirements, not claims about prior incidents.

| Area | Risk Level | Business Impact | Evidence / Notes |
|---|---|---|---|
| Customer booking, payment review, refund | Critical candidate | High: incorrect status or payment handling can affect customer funds and service delivery. | Booking, payment, and refund workflows exist in `app/Http/Controllers/` and related models; real payment testing is prohibited. |
| Uploaded identity/supporting documents | Critical candidate | High: exposure or misassociation of customer documents. | `DocumentService` encrypts files on the `documents_encrypted` disk; QA must use isolated storage and synthetic files. |
| Admin/operator authorization and assignment | Important candidate | High: unauthorized access or workflow changes. | Separate admin middleware and operator session/assignment checks are present. |
| Email/WhatsApp notifications | Important candidate | External side effects and privacy risk. | Notification code can send to configured recipients; QA must use array mail and blank WhatsApp credentials. |
| Public service publication/pricing | Important candidate | Misleading users if unverified services or fees appear public. | `Service::scopeActive()` requires active, verified, publicly approved services and active categories. |

## Team

- QA and development team size, specializations, and developer-to-QA ratio: unknown.
- QA engagement methodology: unknown.

## Conventions

- Laravel tests use `tests/Feature` and `tests/Unit`, PHPUnit `#[Test]`, model factories, and `RefreshDatabase`.
- Playwright specs use `e2e-tests/*.spec.ts`; page objects live in `e2e-tests/pages/`; shared fixtures live in `e2e-tests/fixtures.ts`.
- Prefer accessible `getByRole` / `getByLabel` selectors. Existing tests use name-attribute selectors only where form markup lacks accessible labels; document any remaining exception.
- Playwright workers are set to one because the PHP built-in server is single-threaded.
- Never use `waitForTimeout`; rely on Playwright auto-waiting and web-first assertions.
- Do not overwrite `.env`, reset the primary SQLite database, process queues against live data, or stop unknown processes.
