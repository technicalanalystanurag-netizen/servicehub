# Development Master Plan

Digital Cafe Online — safe path from the current build to production.

## Principles

1. Extend existing modules. Do not create parallel booking, payment or
   assignment systems.
2. Never run `migrate:fresh` or `db:wipe`. Never delete customer, booking or
   payment data.
3. Calculate all money on the server. Keep the government fee separate from
   revenue.
4. Every lifecycle has its own state machine.
5. Fix the root cause and add a regression test.
6. Do not commit or push without the owner's approval.

## Work order

| Step | Work | Done when |
| --- | --- | --- |
| 1 | Keep the PHP suite green | `php artisan test` exit 0 |
| 2 | Refund flow complete | request → approve → process, tests pass |
| 3 | Settlement flow | route names, Blade, commission config, browser check |
| 4 | Payment gateway | create order, hosted checkout, webhook, ledger |
| 5 | UI and UX | catalog, booking, quotation, payment, admin, operator screens |
| 6 | Reports | revenue, pending payment, refunds, SLA, settlements |
| 7 | Security | headers, signed downloads, rate limits, dependency audit |
| 8 | Performance | query counts, indexes, cached views, production config |
| 9 | Production readiness | backup, restore, queue, scheduler, SSL, monitoring |
| 10 | Final verification | suite, build, browser flows, document update |

## Current checkpoint

- Step 1: PASS (390 tests).
- Step 2: PASS for the API and state machine; UI missing.
- Step 3: PASS for pages; commission policy needs owner input.
- Steps 4–10: in progress or not tested.
