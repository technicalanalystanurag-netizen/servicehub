# Role & Permission Matrix — ServiceHub

**Date:** 2026-12-11

## User Roles

| Role | Guard | Middleware | Description |
|------|-------|------------|-------------|
| Guest | None | None | Unauthenticated visitor |
| Customer | web | `auth` | Registered customer user |
| Provider | provider | `auth:provider` + `provider.active` | Service provider |
| Operator | operator | `operator` | Service desk operator |
| Admin | web | `admin` | System administrator |

## Route Access Matrix

| Route | Guest | Customer | Provider | Operator | Admin |
|-------|-------|----------|----------|----------|-------|
| `/` | ✅ | ✅ | ✅ | ✅ | ✅ |
| `/services` | ✅ | ✅ | ✅ | ✅ | ✅ |
| `/services/{service}` | ✅ | ✅ | ✅ | ✅ | ✅ |
| `/services/{service}/apply` (GET) | ✅ | ✅ | ✅ | ✅ | ✅ |
| `/services/{service}/apply` (POST) | ❌ (redirect to login) | ✅ | ✅ | ✅ | ✅ |
| `/online-form` (POST) | ❌ | ✅ | ✅ | ✅ | ✅ |
| `/custom-task` (GET/POST) | ✅ | ✅ | ✅ | ✅ | ✅ |
| `/track` | ✅ | ✅ | ✅ | ✅ | ✅ |
| `/pancard`, `/aadhar`, etc. | ✅ | ✅ | ✅ | ✅ | ✅ |
| `/dashboard` | ❌ redirect to login | ✅ | ✅ | ✅ | ✅ |
| `/profile` | ❌ | ✅ | ✅ | ✅ | ✅ |
| `/bookings` | ❌ | ✅ | ❌ | ❌ | ❌ |
| `/bookings/create` | ❌ | ✅ | ❌ | ❌ | ❌ |
| `/bookings/{booking}` | ❌ | ✅ (own only) | ❌ | ❌ | ✅ (admin) |
| `/admin/*` | ❌ | ❌ | ❌ | ❌ | ✅ |
| `/provider/*` | ❌ | ❌ | ✅ | ❌ | ❌ |
| `/operator/*` | ❌ (login/register only) | ❌ | ❌ | ✅ | ❌ |

## Permission Details

### Customer Role
- Can: view services, submit bookings, view own bookings, upload receipts, edit profile
- Cannot: access admin routes, access provider routes, access operator routes, view other users' bookings

### Provider Role
- Can: access provider dashboard, view own bookings, accept/reject bookings, update booking status
- Cannot: access admin routes, access customer bookings creation, access operator routes

### Operator Role
- Can: access operator dashboard, view available tasks, assign tasks to self, update task status, upload proof
- Cannot: access admin routes, access customer routes, access provider routes

### Admin Role
- Can: access all admin routes, manage users, manage providers, manage services, manage bookings, manage operators, inspect documents, verify documents
- Cannot: access provider routes (separate guard), access operator routes (separate guard)

## Authentication Guards

| Guard | Provider | Used By |
|-------|----------|---------|
| web | Eloquent | Customer, Admin |
| provider | Eloquent | Provider |
| operator | Eloquent | Operator |

### Auth Guard Configuration
- `config/auth.php` defines guards: web, provider, operator
- Password resets: NOT implemented (no password reset routes)
- Email verification: NOT enforced (email_verified_at nullable)

## Authorization Checks in Code

| Location | Check | Purpose |
|----------|-------|---------|
| BookingController@create | `auth()->user()->isAdmin()` → redirect to dashboard | Prevent admin from creating customer bookings |
| BookingController@show | `$booking->user_id === auth()->id()` → 403 | Customer can only view own booking |
| BookingController@adminIndex | `auth()->middleware('admin')` | Admin only |
| ProviderPortalController | `auth:provider` + `provider.active` | Provider must be active |
| OperatorController | `operator` middleware | Operator must be authenticated |
| AdminOperatorController | `admin` middleware | Admin only |

### Missing Authorization Checks
| Route | Issue | Risk |
|-------|-------|------|
| `/bookings/{booking}` (customer) | Only checks user_id match | Customer could potentially access another booking if they guess ID — but check exists |
| `/admin/bookings/{booking}` | Admin middleware only | Admin can view any booking — expected |
| `/operator/tasks/{booking}` | Checks operator assignment | Operator can only access assigned tasks — good |
| `/services/{service}/apply` (POST) | No rate limiting | Could be abused for spam |

## Security Gaps
1. **No rate limiting** on public forms (online-form, custom-task, register, login)
2. **No password reset** functionality implemented
3. **No email verification** enforced
4. **No CSRF token regeneration** on login
5. **No account lockout** after failed login attempts
6. **No file type validation** beyond MIME type check
7. **No file size validation** beyond 25MB limit

## Next Steps
1. Create DATABASE_RELATIONSHIP_AUDIT.md
2. Create test cases in qa/test-cases/
3. Run backend tests
4. Run Playwright E2E tests
