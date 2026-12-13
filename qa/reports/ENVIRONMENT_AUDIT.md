# Environment Audit Report — ServiceHub

**Date:** 2026-12-11  
**Project Root:** C:\Users\LENOVO\Desktop\AI\servicehub  
**Local URL:** http://localhost:8001

## System Environment

| Component | Version | Status |
|-----------|---------|--------|
| PHP | 8.3.36 (CLI, ZTS Visual C++ 2019 x64) | ✅ |
| Composer | 2.11.2 | ✅ |
| Node.js | v24.15.0 | ✅ |
| npm | 11.12.1 | ✅ |
| Laravel Framework | 12.62.0 | ✅ |
| Database | SQLite (database/database.sqlite) | ✅ |
| APP_ENV | local | ✅ |
| APP_DEBUG | true | ⚠️ (debug mode on) |
| APP_URL | http://127.0.0.1:8011 | ✅ |

## Installed Composer Dependencies (Key)
- laravel/framework: ^12.0
- laravel/tinker: ^2.10.1
- fakerphp/faker: ^1.23
- laravel/breeze: ^2.4
- laravel/pail: ^1.2.2
- laravel/pint: ^1.24
- laravel/sail: ^1.41
- mockery/mockery: ^1.6
- nunomaduro/collision: ^8.6
- phpunit/phpunit: ^11.5.50

## Installed NPM Dependencies
- @tailwindcss/vite: ^4.0.0
- axios: ^1.11.0
- concurrently: ^9.0.1
- laravel-vite-plugin: ^2.0.0
- tailwindcss: ^4.0.0
- vite: ^7.0.7

## Installed MCP Servers
| Server | Status |
|--------|--------|
| context7 | connected |
| fast-anything | connected |
| firecrawl | connected |
| playwright | connected |
| chrome-devtools | connected |
| rea | connected |

## Git Status
- **Modified files:** 20
- **Untracked files:** 42
- No commits pending, no dirty state issues detected

## Database
- Driver: sqlite
- Database file: `database/database.sqlite` (196,608 bytes)
- Migrations: 22 migration files present
- Seeders: UserFactory, ServiceCategorySeeder, OperatorSeeder exist

## Test Infrastructure
- **Test framework:** PHPUnit (via `php artisan test`)
- **Test directory:** `tests/`
  - `tests/Feature/ExampleTest.php` (32KB)
  - `tests/Unit/ExampleTest.php` (2KB)
  - `tests/TestCase.php`
- **Factories:** `database/factories/UserFactory.php` only (no Service, Booking, Operator factories yet)
- **Test script:** `composer test` → `php artisan config:clear --ansi && php artisan test`
- **Current test result:** 31 passed, 1 risky (142 assertions), ~14s duration

## Routes Summary (98 total routes)
| Group | Count | Example Routes |
|-------|-------|----------------|
| Public (guest) | ~12 | `/`, `/services`, `/services/{service}`, `/services/{service}/apply`, `/online-form`, `/custom-task`, `/track`, `/pancard`, `/aadhar`, etc. |
| Auth | 4 | `/register`, `/login`, `/logout` |
| Customer (auth) | ~15 | `/dashboard`, `/profile`, `/bookings`, `/services` |
| Admin (auth + admin middleware) | ~25 | `/admin/*`, `/admin/providers/*`, `/admin/services/*`, `/admin/users/*`, `/admin/operators/*` |
| Provider (auth:provider) | ~10 | `/provider/*` |
| Operator (guest/auth) | ~12 | `/operator/login`, `/operator/register`, `/operator/dashboard`, `/operator/tasks/*` |

## Existing Test Coverage (ExampleTest.php)
- Landing page loads for guests
- Admin cannot access customer booking create
- Customer cannot access admin routes
- Customer can only view own booking
- Customer booking requires receipt and sets payment review
- Receipt upload rejects files over one MB
- Customer can reupload receipt after rejection
- Admin can view users management
- Admin can create/update user details and role
- Regular user cannot access user management routes
- Admin can create/update/delete provider
- Provider with assigned service cannot be deleted
- Booking stores provider from selected service
- Provider can login to portal
- Provider submits proof and admin approves completion
- Admin can send proof back and provider can resubmit
- Provider actions are locked until admin approves payment
- Provider cannot view another provider's booking
- Inactive provider is redirected out of portal
- Admin cannot delete self
- Admin cannot remove last admin role
- Admin service delete form uses delete method spoofing
- Admin can delete service with method spoofed post
- Admin can delete service image with method spoofed post
- Admin can delete booking with method spoofed post
- Admin can delete customer with method spoofed post
- Authenticated user can upload profile photo
- Profile photo rejects invalid or large files
- Authenticated user can remove profile photo

## Gaps Identified
1. **No ServiceFactory** — only UserFactory exists
2. **No BookingFactory** — no factory for bookings
3. **No OperatorFactory** — no factory for operators
4. **No ServiceCategoryFactory** — no factory for service categories
5. **No BookingDocumentFactory** — no factory for booking documents
6. **No Playwright E2E tests** — only PHPUnit backend tests
7. **No accessibility testing** — no axe-core setup
8. **No performance testing** — no k6 setup
9. **No security scanning** — no OWASP ZAP setup
10. **No coverage reporting** — no coverage threshold configured

## Safety Constraints (Non-Negotiable)
- No `migrate:fresh`, `db:wipe`, `DROP DATABASE`, or destructive reset
- No deletion of existing files or Git changes
- No `.env` or database config modification without approval
- No production data access
- No real customer identity documents or payment details
- Use synthetic test accounts and documents only
- No real payments, refunds, government submissions, SMS or emails
- Use sandbox integrations or mocked external services
- Never expose secrets in reports, screenshots or logs
- No commit, push, or deploy without explicit approval

## Next Steps
1. Create TOOL_READINESS.md
2. Create ROUTE_INVENTORY.md
3. Create MODULE_INVENTORY.md
4. Create ROLE_PERMISSION_MATRIX.md
5. Create DATABASE_RELATIONSHIP_AUDIT.md
6. Generate test cases in qa/test-cases/
7. Run backend tests
8. Run Playwright E2E tests
9. Run security and performance tests
10. Produce final QA report
