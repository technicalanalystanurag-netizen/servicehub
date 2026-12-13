# Performance baseline

Captured 2026-12-13 before application changes. This is a local-development baseline, not a production or field-user measurement.

## Environment

- Project: `C:\Users\LENOVO\Desktop\AI\servicehub`
- Laravel 12.62.0; PHP 8.3.36 CLI (`C:\xampp\php\php.ini`); Node 24.15.0
- SQLite: 8 bookings, 25 services, 6 users
- `.env`: `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://127.0.0.1:8011`, database cache/session, database queue
- Baseline requests used a dedicated local PHP server at `http://127.0.0.1:8013`; it was not the configured `APP_URL`.
- No `public/hot`; the compiled Vite manifest and content-hashed assets were present. No Vite dev server was listening.
- OPcache's extension DLL exists, but it is not loaded/enabled in the PHP runtime. PHP memory limit: 512M.
- CPU sampled at 100%; free memory was about 2,038 MiB of 16,087 MiB while other test processes were active. The timings are consequently noisy.
- `storage/logs/laravel.log` was about 10.23 MiB.

## HTTP route baseline

Four local HTTP samples were taken per route; `Median` is total request elapsed time, not server-only TTFB. Response bytes are UTF-8 body bytes.

| Route | Status | Median total (ms) | Response bytes |
|---|---:|---:|---:|
| `/` | 200 | 1,581 | 119,453 |
| `/services` | 200 | 1,610 | 87,218 |
| `/services/aadhaar-card` | 200 | 3,138* | 60,211 |
| `/services/aadhaar-card/apply` | 200 | 2,469* | 64,647 |
| `/login` | 200 | 1,431 | 60,019 |
| `/register` | 200 | 1,302 | 62,539 |
| `/track` | 200 | 1,352 | 56,232 |
| `/dashboard` (unauthenticated) | 302 | 1,226 | — |
| `/admin` (unauthenticated) | 302 | 1,216 | — |

`*` Single sample. Protected dashboards were also exercised through Laravel's in-process HTTP kernel with the existing admin user and an in-memory session; those timings are not comparable to the external HTTP timings.

## Browser and assets

- Homepage browser navigation: TTFB 2,231 ms; load 4,199 ms; LCP 4,270 ms (Poor); CLS 0.0000 (Good). INP was not measurable in this lab navigation; field INP requires real-user/RUM data.
- Compiled CSS: 107,345 bytes; JS: 60,896 bytes. Both use hashed filenames and were served from `public/build`.
- Homepage downloaded two Google Fonts stylesheets, an external Lucide script (about 1.2 s on the initial load), and Unsplash images. The first hero image transferred 121,719 bytes.
- No browser console errors or failed network requests were confirmed during the initial page inspection; no complete post-navigation console capture was available at this stage.

## Database baseline and observed bottlenecks

- `/services`: 20 SQL statements in the real SQLite-backed Laravel request. Twelve were separate `service_images` reads, one per catalog item: a confirmed N+1 caused by the page rendering each service's image relation without eager loading.
- `/admin`: 20 SQL statements. Its statistics issued separate total/status counts and repeated payment sums; the layout also counted pending bookings separately.
- `/dashboard` with admin role: 20 SQL statements, including repeated booking status counts.
- No application SQL query over 50 ms was observed in the instrumented dashboard requests. A database-backed session insert took 54.3 ms on one public request.
- `EXPLAIN QUERY PLAN` showed scans and temporary ordering for status/date and user/date booking lookups. The bookings table has only 8 rows, so no index was added based on this small dataset alone. Tracking-code lookup already uses its unique index.

## Process and configuration observations

- No development process was intentionally stopped. Multiple old/current PHP server and Playwright processes were present; only ports 8011 and 8013 responded during this capture. The application environment's queue connection is database-backed; no queue worker was identified.
- Production caching, OPcache, Redis, and server settings require deployment-specific validation; they were not forced into local development.

## Changes and after measurements

The after run used the same project and local PHP server approach. Four HTTP samples were taken per route again. The local machine was busy during the baseline, so latency differences are directional and are not attributed solely to the code changes.

| Route | Before median total (ms) | After median total (ms) | Before bytes | After bytes |
|---|---:|---:|---:|---:|
| `/` | 1,581 | 1,445 | 119,453 | 118,962 |
| `/services` | 1,610 | 1,484 | 87,218 | 86,727 |
| `/login` | 1,431 | 1,415 | 60,019 | 59,528 |
| `/register` | 1,302 | 1,186 | 62,539 | 62,048 |
| `/track` | 1,352 | 1,296 | 56,232 | 55,741 |
| `/dashboard` (unauthenticated) | 1,226 | 1,166 | — | — |
| `/admin` (unauthenticated) | 1,216 | 954 | — | — |

Service detail and application-form pages returned 200 before and after. Their baseline was a single sample and after was a four-sample median, so those timings are not directly compared.

| Browser/asset metric | Before | After |
|---|---:|---:|
| Homepage TTFB | 2,231 ms | 1,117 ms |
| Homepage load | 4,199 ms | 2,065 ms |
| Homepage LCP | 4,270 ms (Poor) | 1,872 ms (Good) |
| Homepage CLS | 0.0000 (Good) | 0.0000 (Good) |
| Compiled CSS | 107,345 bytes | 108,287 bytes |
| Compiled JS | 60,896 bytes | 60,896 bytes |
| Hero image transfer | 121,719 bytes | 64,602 bytes |
| Google Fonts stylesheet requests | 2 | 1 |

The after browser run disabled browser cache. INP remains unmeasured; it needs real-user field data or a scripted interaction proxy. No console errors or failed network requests were captured in that run.

The service catalog now eager-loads images: the observed `service_images` reads fell from 12 to 1, and its in-process SQL count was 6 with an in-memory session. Admin workspace and classic admin dashboard counts fell from 20 to 13 statements each, using the same in-memory-session instrumentation. Dashboard metric assertions remained covered by Laravel tests.

Database-backed sessions added two reads and a write on the baseline catalog request; the insert took 54.3 ms in one sample. A local `file` session/cache configuration returned 200 without session SQL. No `.env` driver was changed. The 8-row bookings table did not justify adding indexes; no records were changed by the optimizations.

Verification completed before the later database anomaly:

- Targeted Laravel catalog/admin tests: 33 passed, 160 assertions.
- Full Laravel suite: 126 passed, 477 assertions.
- Playwright suite: 14 passed. The first attempt hit a Windows shell-path issue in the configured web-server command; rerunning against the dedicated E2E SQLite server passed.
- `npm run build`: passed; final manifest referenced content-hashed CSS and JS assets.
- `config:cache`, `route:cache`, `event:cache`, and `view:cache`: passed. Config/route/event caches were cleared afterward to preserve local development behavior.

## Production deployment notes

- Set `APP_ENV=production` and `APP_DEBUG=false`; keep secrets out of source control.
- Build optimized assets with `npm ci` and `npm run build`; deploy `public/build/manifest.json` and its hashed assets. The development server's asset-cache headers do not establish production web-server caching behavior.
- Run `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`, and `php artisan event:cache` during deployment; the commands were validated locally.
- Enable OPcache in the actual production web-SAPI `php.ini` (not only CLI), with appropriate memory and timestamp-validation settings. The XAMPP OPcache DLL was present but not loaded; no system PHP configuration was changed.
- Keep the database queue and run a supervised queue worker; do not switch mail/notification work to `sync`. Redis is a production option if multi-worker throughput or shared cache/session state requires it; it was not justified for the current single-developer SQLite setup.
- A local file session/cache store is an option to reduce SQLite session writes, but it was only tested, not applied. Never use a shared cache key for private customer data.

## Data-safety interruption

During the final audit, the configured primary file still resolved to `database/database.sqlite`, but it reported 0 services, 0 bookings, and 0 users, versus the captured baseline of 25, 8, and 6. A separate `artisan serve` on port 8012 and `artisan test` process appeared during this period. No reset, wipe, or restore was run by this performance task, and the cause cannot be established from the available evidence. Work stopped without attempting recovery or further database-backed testing. The initial queue audit had shown 12 pending jobs and 0 failed jobs; those jobs were not processed.

## Catalog expansion follow-up — 2026-12-13

The verified catalog was added after the measurements above. The primary SQLite file was read-only inspected before applying the additive migration: it contained 1 user, 0 bookings, 0 services, 0 categories, and 0 uploaded service/document records. A backup was saved outside the repository before applying the migration and the two scoped catalog seeders. Afterward, the user count remained 1 and booking/document counts remained 0; the database contains 45 services across 9 categories, with 36 active and 9 disabled pending admin/capability review.

Four GET samples per route were collected from the active local server at `http://127.0.0.1:8001`; the table reports the median of those samples. This is a current local snapshot, not a controlled comparison with the earlier run: the earlier server used port 8013 and had a different database state. Do not attribute the timing differences to code changes.

| Route | Status | Median TTFB (ms) | Median total (ms) | Median body bytes |
|---|---:|---:|---:|---:|
| `/` | 200 | 1,749 | 1,769 | 127,769 |
| `/services` | 200 | 1,244 | 1,250 | 109,678 |
| `/services/pan-card` | 200 | 1,206 | 1,212 | 63,525 |
| `/register` | 200 | 1,233 | 1,238 | 63,059 |
| `/login` | 200 | 1,078 | 1,084 | 60,539 |
| `/track` | 200 | 1,174 | 1,181 | 56,752 |
| `/services/pan-card/apply` | 302 | 1,059 | 1,068 | 402 |
| `/dashboard` (guest) | 302 | 1,019 | 1,028 | 354 |
| `/admin` (guest) | 302 | 980 | 990 | 354 |

The application route currently redirects because no cafe charge has been approved; this is intentional and prevents an unpriced service from being booked. Dashboard/admin timings are guest redirects, not authenticated dashboard timings.

The production Vite build completed successfully: CSS 112.37 kB (18.41 kB gzip) and JS 61.59 kB (22.12 kB gzip), both emitted with content hashes. `public/hot` is absent; the hashed CSS/JS and a local SVG returned HTTP 200 with correct MIME types. Browser smoke checks at 390 px and desktop width found no horizontal overflow, no console errors, no failed requests, and working local category illustrations. One initial integrated-browser run recorded LCP/CLS of 4,154 ms/0.0004 for home, 5,081 ms/0.0004 for the catalog, and 3,636 ms/0.0004 for a service detail. Warm repeats recorded 1,143 ms for home and 1,346 ms for the catalog. This spread indicates local cold/warm variability; these are not stable field-CWV measurements and are not compared to the prior browser run. INP remains unmeasured because it requires field data or a scripted interaction proxy.

The focused catalog test confirms eager loading uses one `service_images` query rather than one query per card. The final Laravel suite passed 143 tests and 573 assertions. No live query-count trace was taken for this follow-up. The Playwright E2E suite was not rerun: its existing server on port 8002 uses a separate `database/e2e.sqlite` that already contains 7 bookings, so it was left untouched.

## Final catalog expansion and validation — 2026-12-13

The final additive migration and scoped catalog seeders expanded the existing 45 services to 106 (61 new rows). The current SQLite database has 9 categories (6 active, 3 inactive), 1 user, 0 bookings, 0 booking documents and 0 publication-approved services. All cafe charges remain unapproved. The pre-change SQLite backup was created with SQLite's backup API; comparisons confirmed the existing users, bookings, booking documents, replacement records and notification logs were unchanged, and all 45 original service IDs remain.

The earlier HTTP and browser performance measurements above were not repeated after this catalog-only change. Database contents and the count of public services differ from the earlier measurements, so the existing timing tables must not be presented as a like-for-like current benchmark. The prior eager-loading regression test still verifies a single `service_images` query for catalog rendering; no new query-plan or real-user INP measurement was taken.

Final validation:

- Laravel: 146 tests passed, 590 assertions.
- Playwright: 14 tests passed against a fresh per-run SQLite database in the system temporary directory. The prior `database/e2e.sqlite` was not modified; the temporary database and server were cleaned up.
- Vite production build passed. Hashed assets: CSS 112.19 kB (18.40 kB gzip), JS 61.59 kB (22.12 kB gzip). `public/hot` is absent.
- Browser inspection confirmed the catalog's six category filters, transparent pending-fee states and local category illustration; the catalog content was constrained to the shared responsive max-width container.
