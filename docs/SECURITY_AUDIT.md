# Security Audit

Date: 2026-12-14

## Checked

| Control | Evidence | Result |
| --- | --- | --- |
| Admin routes | `Route::middleware('admin')` groups in `routes/web.php` | PASS |
| Settlement access | `abort_unless($user->isAdmin(), 403)` + test | PASS |
| Refund approval | admin-only check + test | PASS |
| Customer isolation (quotation) | cross-customer access returns 403 in `QuotationLifecycleTest` | PASS |
| Refund ownership | another customer receives 403 in `RefundControllerTest` | PASS |
| Private documents | signed URL middleware and `hasValidSignature()` in `DocumentController` | PASS |
| CSRF | enabled everywhere; only `payment/webhook` is exempt | PASS |
| Webhook throttle | `throttle:30,1` on `/payment/webhook` | PASS |
| Webhook signature | verified through `CashfreeService::verifyWebhookSignature` | PASS |
| CSP | `SecurityHeaders` sets a policy that allows only listed origins | PASS |
| Security headers | HSTS in production, X-Frame-Options DENY, nosniff, referrer policy | PASS |
| Mass assignment | models use `$fillable` | PASS |
| Secrets in repo | `.env` is local and git-ignored; Cashfree values are placeholders | WARNING (real keys not configured) |
| Rate limits | public endpoints and login use throttles | PASS |

## Notes

- The Cashfree error-analytics flag is disabled in the SDK constructor. The
  SDK's analytics code reads an undefined `$env` and reports to a hardcoded
  Sentry DSN.
- `APP_DEBUG=true` is correct for local only. Set `APP_DEBUG=false` in production.
- The payment webhook returns HTTP 500 for an invalid signature. This is
  recorded by `DigitalCafeLifecycleTest` step 10. Consider returning 401 later;
  it is not a vulnerability.

## Open items

- No dependency vulnerability scan was run (`composer audit` needs network).
- No penetration testing was done.
