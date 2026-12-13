# Isolated QA environment

The scripts here use a dedicated SQLite database at `storage/qa/servicehub-qa.sqlite`, a separate Laravel storage root, a generated QA-only application key, array mail, disabled WhatsApp/payment credentials, and the database queue. They do not overwrite `.env` or touch the configured developer database.

Run from PowerShell in the repository:

```powershell
.\qa\setup.ps1
.\qa\start.ps1
```

Open `http://127.0.0.1:8021`. The site shows a QA TEST MODE banner. Generated demo credentials are kept in the ignored `storage/qa/demo-accounts.txt`; do not reuse them outside this local QA database. Run `php artisan qa:cleanup --yes` with the same environment set by `qa\qa-env.ps1` to remove only `is_test=true` records and their isolated encrypted documents.

Playwright uses its own temporary SQLite database and a unique QA storage root by default:

```powershell
npm run test:e2e
```

E2E never sends real email, WhatsApp messages, payments, or government submissions. The temporary database and storage are removed when the test server exits. PHPUnit uses the in-memory SQLite configuration from `phpunit.xml`.

The QA fixtures are synthetic. Government fees and official application URLs are deliberately left unset; the visible cafe charges are test values and not published prices.
