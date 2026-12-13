# UI Bug Fix Report — ServiceHub

**Date:** 2026-12-12
**Scope:** Visual contrast (white/invisible text on cream backgrounds), Tailwind 4 token emission, footer/nav/admin sidebar, responsive layout.
**Project:** Laravel 12 + Blade + Tailwind CSS 4 + Vite 7

## 1. Issues Found

- Cream background (`#FAF5EA`) with low-contrast / white text in footer (headings, links, phone, address, copyright) — invisible.
- Tailwind 4 utilities `bg-ink`, `text-ink`, `text-ink-light`, `text-ink-muted`, `bg-parchment-100`, `bg-terracotta`, `text-forest`, `border-ink` not emitting because theme tokens used the Tailwind v3 `-DEFAULT` suffix (`--color-ink-DEFAULT`, `--color-terracotta-DEFAULT`, `--color-forest-DEFAULT`), which Tailwind v4 does not turn into bare utilities.
- Admin sidebar nav links (`text-ink/70`) and muted labels (`text-ink/50`) had low contrast on parchment sidebar.
- Provider nav links used `text-ink/70`.
- Footer bottom links and separators used `text-white/40`.

## 2. Color / Token Corrections

`resources/css/app.css` `@theme` block:
- `--color-ink-DEFAULT` → `--color-ink` (`#28221D`)
- `--color-terracotta-DEFAULT` → `--color-terracotta` (`#D78252`)
- `--color-forest-DEFAULT` → `--color-forest` (`#264D3B`)
- Retained: `--color-ink-light` (`#4E443B`), `--color-ink-muted` (`#7B6F63`), `--color-parchment-100` (`#FAF5EA`), `--color-terracotta-dark` (`#BF6B3D`), `--color-terracotta-light` (`#EAA982`), `--color-forest-hover` (`#1B3A2C`).

Footer (`resources/views/partials/footer.blade.php`):
- Body text `text-white/85`, links `text-white/90`, headings `text-terracotta-light`, copyright/bottom links `text-white/70`, separators `text-white/40`, borders `border-white/15` on dark `bg-ink` footer.

Layout (`resources/views/layouts/app.blade.php`):
- Admin sidebar nav links `text-ink/70` → `text-ink-light`; muted labels `text-ink/50` → `text-ink-muted`.
- Provider nav links `text-ink/70` → `text-ink-light`.

## 3. Files Changed

- `resources/css/app.css` — token suffix fix.
- `resources/views/layouts/app.blade.php` — contrast fixes.
- `resources/views/partials/footer.blade.php` — dark footer with readable white text (rewritten earlier).
- `docs/UI_BUG_FIX_REPORT.md` — this report.

## 4. Build / Test Results

- `npm run build`: ✅ passes — CSS `65.26 kB` (gzip 11.58 kB), JS `60.40 kB` (gzip 21.73 kB).
- Emitted utilities verified present: `.bg-ink`, `.text-ink`, `.text-ink-light`, `.text-ink-muted`, `.bg-parchment-100`, `.bg-terracotta`, `.text-forest`, `.border-ink`.
- `php artisan view:clear`: ✅ OK.
- `php artisan route:list`: ✅ 97 routes.
- `php artisan test`: ✅ 31 passed, 1 risky (pre-existing `test_admin_service_delete_form_uses_delete_method_spoofing` — output buffering, not caused by this change), 0 failures, 142 assertions.

## 5. Remaining / Known Gaps

- Admin/operator pages still use many `text-neutral-950`/`bg-white` (hundreds of occurrences); not normalized — scoped to cream/white-on-cream bug only.
- Unused theme tokens (`ink-faint`, `parchment-400`, `terracotta-text`, `forest-light`, `accentPurple`, `accentPink`) are tree-shaken by Tailwind v4 because not referenced in views; add usage or keep as documentation only.
- No screenshots captured (no browser tooling invoked in this run); visual verification recommended at 360×800, 390×844, 768×1024, 1366×768, 1920×1080.
- `.home.html` scratch copy of `/home` may be deleted.