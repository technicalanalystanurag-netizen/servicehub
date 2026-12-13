# ServiceHub — UI Component Inventory

## 1. Existing Components (resources/views/components + partials)
| Component | File | Purpose |
|-----------|------|---------|
| avatar | `avatar.blade.php` | User avatar |
| category-pill | `category-pill.blade.php` | Category filter pill |
| doc-slot | `doc-slot.blade.php` | Document upload row |
| faq-accordion | `faq-accordion.blade.php` | FAQ `<details>` |
| ink-button | `ink-button.blade.php` | Primary CTA (terracotta) |
| ink-card | `ink-card.blade.php` | Card container |
| ink-input | `ink-input.blade.php` | Text input |
| ink-select | `ink-select.blade.php` | Select field |
| notice-pill | `notice-pill.blade.php` | Top notice bar |
| receipt-slip | `receipt-slip.blade.php` | Receipt with QR |
| stats-row | `stats-row.blade.php` | Stats grid |
| status-badge | `status-badge.blade.php` | Status badge |
| track-pill | `track-pill.blade.php` | Track order button |
| trust-badge | `trust-badge.blade.php` | Trust commitment row |
| ink-components partial | `partials/ink-components.blade.php` | Mobile drawer + component bundle |

## 2. Premium SaaS Design System (target)
New reusable components to standardize across screens. Class names are Tailwind utilities; no custom CSS required beyond tokens.

### Tokens (app.css @theme)
- Colors: `--color-navy` (#0F172A), `--color-navy-light` (#1E293B), `--color-navy-muted` (#475569), `--color-slate` (#64748B), `--color-orange` (#F97316), `--color-orange-dark` (#EA580C), `--color-orange-light` (#FED7AA), `--color-surface` (#FFFFFF), `--color-bg` (#F8FAFC), `--color-border` (#E2E8F0), `--color-success` (#10B981), `--color-danger` (#EF4444)
- Fonts: `--font-sans` (Inter), `--font-display` (Plus Jakarta Sans)
- Radius: `rounded-lg` (8), `rounded-xl` (12), `rounded-2xl` (16), `rounded-3xl` (24)
- Shadows: `shadow-sm`, `shadow-md`, `shadow-lg` (subtle, no hard ink shadows)
- Spacing scale: 4/8/12/16/24/32/48/64/96

### Components (to build as Blade partials / @components)
| Component | Spec |
|-----------|------|
| `saas-navbar` | White bg, navy text, orange CTA, sticky, shadow-sm, responsive mobile drawer |
| `saas-footer` | Dark navy bg, white text, 4-col links, social icons |
| `saas-button-primary` | Orange bg, white text, rounded-xl, shadow-sm, hover darken |
| `saas-button-secondary` | White bg, navy border/text, rounded-xl |
| `saas-button-ghost` | Transparent, navy text, hover bg-slate-100 |
| `saas-card` | White bg, border-slate-200, rounded-2xl, shadow-sm, hover shadow-md |
| `saas-input` | White bg, border-slate-300, rounded-lg, focus ring orange |
| `saas-select` | Same as input with chevron |
| `saas-badge` | Pill, colored bg/text, rounded-full |
| `saas-modal` | White panel, rounded-2xl, shadow-lg, backdrop blur |
| `saas-table` | Striped rows, hover, sticky header |
| `saas-empty-state` | Icon + title + description + CTA |
| `saas-skeleton` | Pulse placeholder |
| `saas-toast` | Top-right notification, auto-dismiss |
| `saas-kpi-card` | Icon + value + label + trend |
| `saas-timeline` | Vertical status steps |
| `saas-upload` | Drag-drop zone + file list |

### Icon System
- Lucide icons via CDN `https://unpkg.com/lucide@latest` + `lucide.createIcons()`.
- Use `data-lucide="..."` attributes in markup.

### Grid / Layout
- Container: `max-w-7xl mx-auto px-4 sm:px-6 lg:px-8`
- Section rhythm: `py-16 md:py-24`
- Card gaps: `gap-6 md:gap-8`

## 3. Migration Plan (screen by screen)
1. Homepage (this phase)
2. Services catalog + detail
3. Booking create + apply
4. Tracking + custom task
5. Customer dashboard/profile
6. Admin layout + pages
7. Provider portal
8. Operator portal
Each step: capture before/after, preserve hooks, run verification checklist.
