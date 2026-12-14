# Technical Debt

Date: 2026-12-14

| # | Item | Evidence | Risk | Suggested fix |
| --- | --- | --- | --- | --- |
| 1 | Operator commission default is 80% | `config/services.php` `commission.operator_percent` | Financial policy risk | Owner sets `COMMISSION_OPERATOR_PERCENT` after approval |
| 2 | Cashfree order is created inside a DB transaction | `PaymentController::initiate` | SQLite lock under load | Create the gateway order first, then write the transaction row |
| 3 | Payment webhook invalid signature returns 500 | `DigitalCafeLifecycleTest` step 10 | Monitoring noise | Return 401 |
| 4 | Refund endpoints have no UI | `RefundController` is JSON only | Customers cannot request refunds from the site | Add a refund panel to the booking page |
| 5 | Empty migration `2026_12_14_073822_add_sla_fields_to_services` | Empty `up()`/`down()` | Confusing history | Leave; or add a documented note |
| 6 | `WhatsAppTemplates` is unreferenced | grep shows no usage | Dead code | Confirm with owner, then delete |
| 7 | Local SQLite while production is MySQL | `.env`, `config/database.php` | Behaviour differs (enum checks, locking) | Run migrations and the suite on MySQL before release |
| 8 | No CI pipeline observed | No `.github/workflows` found | Regressions reach main | Add a workflow that runs `php artisan test` and `npm run build` |
| 9 | Playwright not run in this pass | No server started | UI regressions untested | Run `npx playwright test --config playwright.e2e.config.ts` |
| 10 | Concurrent editor in the repository | Another process committed `60c0c31` and changed `e2e-tests/pages/service-catalog.page.ts` | Conflicting edits | Work in one session at a time |

## Debt fixed in this run

- Open database transaction on payment errors.
- Broken Cashfree SDK method calls.
- Settlement route-name mismatch and Blade syntax error.
- Refund circular dependency and missing columns.
- Invalid refund transition on approval.
- NOT NULL enum writes on service update.
