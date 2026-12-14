# Digital Cafe Online — Design System

**Tokens:** `design-tokens.json`  
**CSS custom properties:** `resources/css/app.css` (`@theme` block)  
**Standard:** WCAG 2.2 Level AA + GIGW 3.0  
**Last updated:** 2026-12-13

---

## 1. Purpose

This document is the single source of truth for the Digital Cafe Online design system. Every new component, page, or form must use the tokens below instead of hard-coded values. This keeps color contrast, typography, spacing, and component behavior consistent across the app and guarantees accessibility compliance.

---

## 2. Token Naming Convention

All tokens follow the pattern:

```
--color-{category}-{name}          (colors)
--font-{name}                      (font families)
--radius-{size}                    (border radius)
--shadow-{name}                    (box shadows)
--component-{component}-{state}    (component-level overrides)
```

Categories:
- `brand` — primary / secondary brand colors
- `semantic` — success / danger / warning / info
- `surface` — backgrounds, borders
- `text` — ink, slate, muted
- `parchment` / `terracotta` / `forest` / `accent` — accent palettes

---

## 3. Color Palette

| Token | Value | Use |
|-------|-------|-----|
| `--color-saas-navy` | `#0F172A` | Primary brand, headings, outline buttons |
| `--color-saas-orange` | `#F97316` | Primary actions, primary buttons |
| `--color-saas-orange-dark` | `#EA580C` | Primary button hover |
| `--color-saas-success` | `#10B981` | Success states |
| `--color-saas-danger` | `#EF4444` | Error / destructive states |
| `--color-saas-warning` | `#F59E0B` | Warning banners, info alerts |
| `--color-saas-bg` | `#F8FAFC` | Page background |
| `--color-saas-surface` | `#FFFFFF` | Card / modal backgrounds |
| `--color-saas-border` | `#E2E8F0` | Input borders, card borders |
| `--color-saas-slate` | `#64748B` | Body text, secondary text |

**Contrast rule:** All text on color backgrounds must meet ≥ 4.5:1 (normal text) or ≥ 3:1 (large text). Do not use `--color-saas-orange` (#F97316) as a background for white text — it fails at 2.14:1. Use `--color-saas-orange-dark` or a darker variant instead.

---

## 4. Typography

### Font families

| Token | Stack | Use |
|-------|-------|-----|
| `--font-sans` | Outfit, Noto Sans Devanagari, system-ui | Body and UI text |
| `--font-saas` | Inter, system-ui | SaaS-style premium UI |
| `--font-display` | Plus Jakarta Sans, Inter | Large display headings |
| `--font-hindi` | Kalam, Noto Sans Devanagari | Hindi / Devanagari content |
| `--font-hand` | Patrick Hand, Kalam | Decorative / handwritten accents |
| `--font-caveat` | Caveat | Decorative accents |
| `--font-mono` | Courier Prime | Code / monospace |

### Hindi / vernacular content

- Always wrap Hindi text in `lang="hi"` so screen readers use the correct pronunciation.
- Use `--font-hindi` or `--font-sans` (which includes Noto Sans Devanagari) for Hindi blocks.
- Hindi line-height should be ≥ 1.8 (Devanagari needs more vertical space).

### Font weights

| Token | Value | Use |
|-------|-------|-----|
| normal | 400 | Body text |
| medium | 500 | Labels, subtle emphasis |
| semibold | 600 | Buttons, section headings |
| bold | 700 | Page headings |
| extrabold | 800 | Display headings |

---

## 5. Spacing, Radius, Shadows

### Spacing (rem)

Use Tailwind spacing scale: `1`=0.25rem … `16`=4rem. Common values:
- `py-3 px-6` — standard button padding
- `p-6` — standard card padding
- `gap-3` / `gap-4` — form field spacing
- `mb-6` — section bottom margin

### Border radius

| Token | Value | Use |
|-------|-------|-----|
| `--radius-xl` | 0.75rem | Buttons, inputs |
| `--radius-2xl` | 1rem | Cards |
| `--radius-3xl` | 1.5rem | Large containers, modals |
| `--radius-full` | 9999px | Pills, avatars |

### Shadows

| Token | Value | Use |
|-------|-------|-----|
| `--shadow-ink-sm` | 2px 2px 0 #28221D | Small decorative offset |
| `--shadow-ink` | 3px 3px 0 #28221D | Standard offset shadow |
| `--shadow-ink-md` | 4px 4px 0 #28221D | Medium cards |
| `--shadow-ink-lg` | 6px 6px 0 #28221D | Large raised elements |

---

## 6. Component Tokens

### Buttons

Use the existing classes in `resources/css/app.css`:

- `.btn-primary` — orange background, white text, `rounded-xl`, shadow
- `.btn-outline` — navy border, navy text, fills on hover

**Accessible button variant** (used on the Manrega page): `bg-green-700 text-white`, `hover:bg-green-800`, focus ring `2px solid green-200`. Minimum contrast 4.7:1.

### Cards

Use `.card-modern`: white background, `border-saas-border`, `rounded-2xl`, `p-6`, hover shadow lift.

### Alerts

Never rely on color alone. Every alert must include:
- An icon (`<i class="fa-solid fa-circle-info">` or similar)
- Visible text describing the message
- `role="alert"` on info/error boxes
- Left border accent color

| Variant | Background | Border left | Text |
|---------|-----------|-------------|------|
| info | `#FEF3C7` | 4px `#F59E0B` | `#92400E` |
| success | `#D1FAE5` | 4px `#10B981` | dark green |
| error | `#FEE2E2` | 4px `#EF4444` | dark red |

---

## 7. Accessibility Requirements (WCAG 2.2 AA + GIGW 3.0)

All new UI must satisfy:

1. **Skip-to-content link** — visible on focus at the top of every page.
2. **Focus indicators** — `2px solid` contrasting ring, never `outline: none` without a replacement.
3. **Form labels** — every `<input>` has a visible `<label for="id">` matched to `id`. Required fields marked `*` plus `aria-required="true"`, with an upfront notice explaining the `*`.
4. **Landmarks** — all page content inside `<header>`, `<main>`, `<footer>`, `<section aria-label="…">`, or `<div role="region">`.
5. **Language** — Hindi blocks use `lang="hi"`; English blocks use `lang="en"`.
6. **Touch targets** — minimum 44×44 px.
7. **Color not alone** — status or meaning never conveyed by color alone; always pair with icon + text.
8. **Contrast** — ≥ 4.5:1 normal text, ≥ 3:1 large text.

---

## 8. How to Add a New Component

1. Pick tokens from `design-tokens.json` (do not invent new hex values).
2. Add component CSS under `@layer components` in `resources/css/app.css`.
3. Use `@apply` with existing utility classes where possible.
4. Write the HTML with semantic elements (`<button>`, `<label>`, `<fieldset>`, `<legend>`).
5. Run the accessibility audit (axe-core + Playwright) and confirm 0 violations.
6. Register the component in this DESIGN.md.

---

## 9. Updating Tokens

1. Edit `design-tokens.json` first (source of truth).
2. Mirror changes into the `@theme` block in `resources/css/app.css`.
3. Run `npm run build` (Vite) so Tailwind compiles the new custom properties.
4. Re-run the accessibility audit on affected pages.
5. Update this DESIGN.md if naming or usage changes.

---

## 10. Files

| File | Purpose |
|------|---------|
| `design-tokens.json` | Machine-readable token values |
| `resources/css/app.css` | `@theme` custom properties + `@layer components` |
| `resources/views/services/manrega-job-card-assist.blade.php` | Reference implementation (accessible, bilingual) |
