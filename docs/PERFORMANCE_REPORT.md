# Performance Report

Date: 2026-12-14

## Method

Local development server: `php artisan serve --port=8123`.
Measured with `curl -w "%{time_total}"` on loopback. These times are a
development baseline only. They are not production numbers.

## Baseline (before any performance change)

| Page | HTTP | Time |
| --- | --- | --- |
| `/` (home) | 200 | 1.58 s – 2.02 s (4 samples) |
| `/services` | 200 | 1.91 s – 2.64 s |
| `/login` | 200 | 1.75 s |
| `/track` | 200 | 1.66 s |
| `/services/caste-certificate` | 200 | 1.76 s |

Note: the first request of each page includes Blade compilation. Later samples
are warm.

## Code review findings

| Area | Finding | Status |
| --- | --- | --- |
| Service catalog | `with(['category', 'provider', 'images'])` and `paginate(12)` already used | OK |
| Category hub | Eager loading present, `paginate(16)` | OK |
| Booking tracking | `with(['service', 'documents', 'replacements', 'currentOperator'])` | OK |
| Settlement desk | `with(['operator', 'approver', 'processor', 'items.booking'])` and `paginate(15)` | OK |
| Admin stats | Cached (`Cache::forget` in `BookingObserver`) | OK |
| Refund list | `paginate(15)` | OK |

## Changes applied in this run

No performance code change was applied. The defects fixed in this run were
correctness bugs. No speed-up is claimed.

## Remaining risks

- `BookingObserver` writes an audit row, an SLA row and (for fixed-price
  services) a quotation on every booking create. This is correct behaviour but
  adds writes. Measure under load before changing.
- The Cashfree order call runs inside a database transaction. On slow networks
  this holds the SQLite write lock. On MySQL the impact is small; on SQLite it
  can time out under load. A later change can move the gateway call before the
  transaction.
- `php artisan optimize` (config, route and view cache) is not enabled in local
  development. Use it in production.

## Next measurement

Add a query counter (Laravel Debugbar or `DB::listen`) and record query counts
for the catalog, booking detail and admin dashboard pages.
