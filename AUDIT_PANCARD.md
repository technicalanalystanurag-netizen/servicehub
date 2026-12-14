# Accessibility & Design System Audit

**Page:** `resources/views/services/pancard.blade.php`  
**Audited against:** `design-tokens.json` + WCAG 2.2 Level AA + GIGW 3.0  
**Auditor:** Design System Review  
**Date:** 2026-12-13

---

## Executive Summary

| Metric | Result |
|--------|--------|
| Design system token compliance | **Low** — uses Tailwind defaults, not tokens |
| WCAG 2.2 AA violations | **Multiple** (focus removal, contrast, label association) |
| GIGW 3.0 compliance | **Partial** |
| Recommended action | Refactor to use design tokens + fix a11y violations |

---

## 1. Design System Token Compliance

### ❌ Not Using Design Tokens

The page uses raw Tailwind utility classes instead of the design tokens defined in `design-tokens.json` and `resources/css/app.css`.

| Element | Current (Tailwind default) | Design System Token | Issue |
|---------|---------------------------|---------------------|-------|
| Page heading color | `text-neutral-950` | `--color-saas-navy` (#0F172A) | Wrong brand color |
| Section heading color | `text-neutral-950` | `--color-saas-navy` | Wrong brand color |
| Body text color | `text-neutral-600` / `text-neutral-700` | `--color-saas-slate` (#64748B) | Wrong text color |
| Hint/helper text | `text-neutral-500` / `text-neutral-400` | `--color-saas-slate-light` | Wrong text color |
| Required asterisk | `text-red-500` | `--color-saas-danger` (#EF4444) | Close but not token |
| Card background | `bg-white` | `--color-saas-surface` | OK but not token |
| Card border | `border-neutral-200` | `--color-saas-border` (#E2E8F0) | Close but not token |
| Card radius | `rounded-lg` | `--radius-xl` (0.75rem) | Not token |
| Card padding | `p-6` | spacing `6` (1.5rem) | OK but not token |
| Button bg | `bg-neutral-950` | `--color-saas-navy` | Wrong brand color |
| Button hover | `hover:bg-neutral-800` | `--color-saas-navy-light` | Wrong brand color |
| Button text | `text-white` | `#FFFFFF` | OK |
| Submit button bg | `bg-white` | `--color-saas-surface` | OK but not token |
| Submit button text | `text-neutral-950` | `--color-saas-navy` | Wrong brand color |
| Focus ring | `focus:ring-neutral-950` | `--focus-ring` (2px solid saas-navy) | Wrong color |
| Focus outline | `outline-none` | **Must have visible focus** | ❌ A11Y violation |

### Tokens NOT Defined but Used

The page uses these Tailwind values that have no design-system equivalent yet:
- `text-neutral-950` (#030712) — darker than saas-navy (#0F172A)
- `text-neutral-600` (#4b5563) — different from saas-slate (#64748B)
- `bg-neutral-50` (#f9fafb) — lighter than saas-bg (#F8FAFC)
- `border-neutral-300` (#d1d5db) — different from saas-border (#E2E8F0)

---

## 2. WCAG 2.2 AA Violations

### Critical: Focus Indicator Removed

**Lines 29, 34, 39, 47, 55, 60, 66:**
```html
class="... outline-none"
```
`outline-none` removes the visible focus indicator on all form inputs. Keyboard users cannot see which field is focused.

**Fix:** Remove `outline-none` and rely on the `focus:ring-2 focus:ring-...` classes, or add a custom focus-visible style matching `--focus-ring: 2px solid color-saas-navy`.

### Serious: Label-Input Association

**Lines 27-28, 32-33, 37-38:**
Labels exist but have no `for` attribute, and inputs have no matching `id`. Screen readers cannot programmatically associate the label with its input.

**Fix:** Add `for="fullName"` on the label and `id="fullName"` on the input, etc.

### Serious: Contrast — Hint Text

**Line 40:** `text-neutral-400` (#9ca3af) on white background = ~3.7:1 contrast.  
**Line 67:** `text-neutral-400` (#9ca3af) on white background = ~3.7:1.  
**Line 96-98:** `text-neutral-400` tip text on white = ~3.7:1.

WCAG 2.2 AA requires ≥ 4.5:1 for normal text.

**Fix:** Change hint/helper text to `text-saas-slate` (#64748B, ~5.4:1 against white) or darker.

### Moderate: Required Field Indicator Not Explained Upfront

**Lines 27, 32, 37, 45, 53, 58:** Required fields marked with `*` (`text-red-500`) but no upfront notice explaining what `*` means.

**GIGW 3.0 requirement:** "If all the fields of the form are mandatory it may be pointed out at the beginning."

**Fix:** Add a notice above the form: `* Fields marked with * are required`.

### Moderate: No Skip-to-Content Link

The page has no skip-to-content link for keyboard users to bypass the header/nav.

**Fix:** Add a skip link at the top of the page pointing to `#main-content`.

### Moderate: No Landmark Regions

The form sections (Applicant Details, Document Uploads, Submit) are `<div>` elements, not `<section>` or `<fieldset>` landmarks. Screen reader users cannot navigate by region.

**Fix:** Wrap each logical section in `<section aria-label="...">` or use `<fieldset><legend>` for form groups.

---

## 3. GIGW 3.0 Compliance

| Requirement | Status | Detail |
|-------------|--------|--------|
| Labels and instructions provided | ⚠️ Partial | Labels present but not programmatically associated |
| Mandatory fields identified at start | ❌ No | `*` used but no upfront explanation |
| Clear and simple language | ✅ Yes | Field labels are clear |
| Feedback on user action | ⚠️ Partial | No inline error states visible in template |
| Form fields properly aligned | ✅ Yes | Grid layout used |
| Label placement | ✅ Yes | Labels above fields |
| Error handling facilities | ❌ No | No error message markup in template |

---

## 4. Recommended Refactor

Here's how the header section should look after refactoring to design tokens:

```blade
<!-- Before -->
<h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-neutral-950">PAN Card Service</h1>

<!-- After -->
<h1 class="max-w-3xl text-5xl font-semibold tracking-tight text-saas-navy">PAN Card Service</h1>
```

```blade
<!-- Before: label not associated, outline removed, wrong colors -->
<label class="block text-sm font-medium text-neutral-700 mb-1">Full Name <span class="text-red-500">*</span></label>
<input type="text" name="name" required
    class="w-full px-3 py-2 border border-neutral-300 rounded-md focus:ring-2 focus:ring-neutral-950 focus:border-neutral-950 outline-none">

<!-- After: associated, focus visible, design tokens -->
<label for="applicant-name" class="block text-sm font-medium text-saas-slate mb-1">
    Full Name <span class="text-saas-danger">*</span>
</label>
<input type="text" id="applicant-name" name="name" required aria-required="true"
    class="w-full px-4 py-3 border border-saas-border rounded-xl focus:ring-2 focus:ring-saas-navy focus:border-saas-navy">
```

---

## 5. Action Plan

| Priority | Task | Effort |
|----------|------|--------|
| 1 | Remove `outline-none` from all inputs; ensure visible focus ring | 15 min |
| 2 | Add `for`/`id` association on all labels and inputs | 30 min |
| 3 | Add upfront required-field notice (`* Fields marked with * are required`) | 10 min |
| 4 | Fix hint text contrast (`text-neutral-400` → `text-saas-slate`) | 10 min |
| 5 | Replace Tailwind neutral colors with design system tokens | 45 min |
| 6 | Wrap form sections in `<section>` / `<fieldset>` landmarks | 20 min |
| 7 | Add skip-to-content link | 10 min |
| 8 | Re-run axe accessibility audit; confirm 0 violations | 20 min |

**Estimated total:** ~2.5 hours

---

## 6. Files

- `resources/views/services/pancard.blade.php` — page to refactor
- `design-tokens.json` — source of truth for token values
- `DESIGN.md` — design system documentation
- `resources/css/app.css` — `@theme` custom properties + `@layer components`
