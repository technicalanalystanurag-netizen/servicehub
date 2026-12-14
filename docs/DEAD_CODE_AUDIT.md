# Dead Code Audit

Date: 2026-12-14

Rule used: a class or view is only reported, not removed, unless its use is
checked against routes, container bindings, observers, commands, Blade
components, includes and tests.

## Confirmed unreferenced (retained)

| Item | Evidence | Decision |
| --- | --- | --- |
| `app/Services/WhatsAppTemplates.php` | `grep -rn WhatsAppTemplates app routes resources` returns only the class itself | Keep for now. It is small and may be used by the WhatsApp work in progress. Remove after the owner confirms. |

## Probably used through Blade (retained)

These views were flagged by a plain text search, but they are Blade components
(`<x-...>`), partials (`@include`) or layouts (`@extends`):

- `components/*` (category-pill, doc-slot, document-viewer, faq-accordion,
  ink-button, ink-card, ink-input, ink-select, notice-pill, receipt-slip,
  skeleton, stats-row, status-badge, track-pill, trust-badge)
- `partials/*` (flash, footer, ink-components, receipt-upload-preview)
- `admin/workspace/_notices`, `operator/earnings`, `operator/layout`,
  `errors/layout`

Verification: `grep -rn "x-category-pill\|@include('partials.flash')"` style
checks show them in layout files. They were not removed.

## Duplicate or empty files

| Item | Evidence | Decision |
| --- | --- | --- |
| `database/migrations/2026_12_14_073822_add_sla_fields_to_services.php` | `up()` and `down()` are empty | Kept. It is already recorded in the migrations table; deleting it would make the history inconsistent. |

## Removed in this run

None. No deletion was possible with strong enough evidence while a second
process was editing the repository.

## Safe removal procedure (for later)

1. Confirm no route, container binding, command, observer, Blade component or
   test references the item.
2. Run `php artisan route:list`, `php artisan test` and `npm run build`.
3. Remove one item per commit.
4. Keep the item in this document with the removal date.
