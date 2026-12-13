# ServiceHub — Premium SaaS Design System (for remaining screens)

**Status:** Homepage redesigned (Phase 1). Remaining screens to follow this spec.
**Theme:** Light, premium SaaS. Deep navy primary + orange accent. White cards, subtle shadows.

## 1. Design Tokens (app.css @theme)
Use the `saas-*` tokens. Legacy `ink/parchment/terracotta/forest` tokens remain for not-yet-migrated screens; new screens must use `saas-*`.

### Colors
| Token | Hex | Usage |
|-------|-----|-------|
| `saas-bg` | #F8FAFC | Page background |
| `saas-surface` | #FFFFFF | Cards, panels, inputs |
| `saas-border` | #E2E8F0 | Default borders |
| `saas-border-strong` | #CBD5E1 | Emphasized borders |
| `saas-navy` | #0F172A | Primary text, headings, primary buttons |
| `saas-navy-light` | #1E293B | Secondary headings |
| `saas-navy-muted` | #334155 | Secondary text |
| `saas-slate` | #64748B | Muted text, placeholders |
| `saas-slate-light` | #94A3B8 | Disabled/hint text |
| `saas-orange` | #F97316 | Accent CTA, links, active states |
| `saas-orange-dark` | #EA580C | CTA hover |
| `saas-orange-light` | #FED7AA | Accent backgrounds |
| `saas-success` | #10B981 | Success states |
| `saas-danger` | #EF4444 | Error/destructive |
| `saas-warning` | #F59E0B | Warning |

### Typography
- Body: `font-saas` (Inter)
- Headings/display: `font-display` (Plus Jakarta Sans)
- Scale: display 2xl–4xl, heading xl–2xl, body base–lg, small sm–xs
- Weights: 400 body, 500 medium, 600 semibold, 700 bold

### Spacing & Radius
- Container: `max-w-7xl mx-auto px-4 sm:px-6 lg:px-8`
- Section rhythm: `py-16 md:py-24`
- Card padding: `p-6 md:p-8`
- Radius: buttons `rounded-xl`, cards `rounded-2xl`, inputs `rounded-lg`, pills `rounded-full`, modals `rounded-2xl`
- Shadows: cards `shadow-sm` (rest) → `shadow-md` (hover); modals `shadow-lg`; never hard offset shadows

### Icons
- Lucide via CDN (`https://unpkg.com/lucide@latest`), initialized with `lucide.createIcons()`.
- Use `<i data-lucide="icon-name" class="w-5 h-5"></i>`.

## 2. Component Patterns

### Buttons
- Primary: `bg-saas-orange hover:bg-saas-orange-dark text-white font-semibold rounded-xl shadow-sm hover:shadow-md transition px-5 py-2.5`
- Secondary: `bg-white border border-saas-border text-saas-navy font-semibold rounded-xl hover:bg-saas-bg transition px-5 py-2.5`
- Ghost: `text-saas-navy hover:bg-saas-bg rounded-xl px-4 py-2 transition`
- Destructive: `bg-saas-danger hover:bg-red-600 text-white ...`

### Cards
- `bg-saas-surface border border-saas-border rounded-2xl shadow-sm hover:shadow-md transition p-6`

### Inputs
- `bg-saas-surface border border-saas-border rounded-lg px-4 py-2.5 text-saas-navy placeholder:text-saas-slate focus:outline-none focus:ring-2 focus:ring-saas-orange focus:border-saas-orange transition`

### Badges
- `inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-saas-orange/10 text-saas-orange`

### Modals
- Backdrop: `fixed inset-0 bg-saas-navy/50 backdrop-blur-sm`
- Panel: `bg-saas-surface rounded-2xl shadow-lg p-6 md:p-8 max-w-lg w-full`

### Tables
- Header: `bg-saas-bg text-saas-slate text-xs uppercase tracking-wide`
- Row: `border-b border-saas-border hover:bg-saas-bg transition`

### Empty state
- Centered icon (Lucide, w-12 h-12, text-saas-slate-light) + title (font-display) + description + CTA

## 3. Layout Templates

### Customer (public)
- Sticky white navbar with navy text, orange CTA, shadow-sm
- Page bg `saas-bg`, content in `max-w-7xl`
- Dark navy footer with white text

### Admin
- Fixed left sidebar (navy bg, white text) with logo + nav links (active = orange left border + orange text)
- Top bar with breadcrumbs + user avatar
- Content area with `saas-bg`, cards for sections

### Provider / Operator
- Same as admin but with provider/operator branding; use `saas-navy` sidebar

## 4. Responsive Breakpoints
- Mobile: 360, 390 (stack, drawer nav, full-width buttons)
- Tablet: 768 (2-col grids, collapsible sidebar)
- Desktop: 1366, 1440, 1920 (full nav, multi-col)

## 5. Accessibility
- Contrast: navy on white ≥ 4.5:1; orange on white ≥ 3:1 for large text; use orange-dark for small text on white
- Focus rings: `focus:ring-2 focus:ring-saas-orange` on all interactive elements
- All images have alt; modals have role="dialog" + aria-modal
- Keyboard navigation for drawers/modals

## 6. Migration Order
1. ✅ Homepage (done)
2. Services catalog + detail
3. Booking create + apply
4. Tracking + custom task
5. Customer dashboard + profile
6. Admin layout + pages
7. Provider portal
8. Operator portal
Each step: capture before/after, preserve JS hooks, run verification checklist (build, view:clear, route:list, tests, responsive).
