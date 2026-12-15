# EasyFormApply — Reference Logic Study (Reverse-Engineered)

**Prepared:** 14 December 2026
**Source:** Public pages of https://easyformapply.com/ (homepage, `/services/`, one in-depth service guide, `/how-it-works/`, `/terms/`, `/refund-cancellation-policy/`). No private admin/operator portals were accessed; the admin/agent UI below was observed from client-side markup embedded in the public homepage.
**Purpose:** Record the reference site's business logic — routes, taxonomy, pricing model, booking/tracking/receipt flows, role workspaces, and policies — as an actionable blueprint for Digital Cafe Online (`servicehub`).
**IP note:** This document records observed structure, flows, and behavior in our own words. It does not copy the reference site's copy, assets, logos, or code. All service names, fees, and portal links here are the reference's own content and must be re-verified/localized before use in our product.

---

## 1. Site map / routes

| Route | Role | Purpose |
|---|---|---|
| `/` | Public | Home: hero, quick apply, custom task form, service cards, 4-step explainer, trust/FAQ, track modal |
| `/services/` | Public | Full catalog: 6 category hubs + 9 in-depth service guides + exam-desk SEO hubs |
| `/services/{category}/` | Public | Category hub (e.g. `identity-and-address-proof`, `government-certificates`, `government-schemes`, `education-and-exams`, `travel-and-ticketing`, `employment-and-jobs`) |
| `/services/{service}/` | Public | Service detail: fee, doc checklist, fee-split disclosure, official portal links, FAQ, CTA |
| `/{exam-desk}/` | Public | SEO landing per commission (JSSC, JPSC, SSC, SSC-CGL, UPSC, Bihar, Jharkhand hub, Ranchi local) linking back to the master service page |
| `/how-it-works/`, `/about/`, `/contact/`, `/ranchi/` | Public | Info/SEO pages |
| `/privacy/`, `/terms/`, `/refund-cancellation-policy/`, `/data-deletion/` | Public | Policies (also renderable as in-page modals) |
| `/agent` | Operator | Login/register (Google or email); registration requires admin approval |
| `/admin` | Admin | Workspace dashboard (Google or email sign-in) |
| `/track` (deep link) | Public | Track modal on homepage; direct URL returned 404 in earlier probe — tracking is modal-driven, so deep-linkable route is a UX gap to fix in our product |

**Takeaway for servicehub:** our routes already match (`/services`, `/services/{slug}`, `/apply`, `/track`, operator + admin portals). The gap: `/track` must be a real deep-linkable page (ours is) and every visible CTA must resolve to it.

---

## 2. Catalog model (46 services / 6 categories)

Categories with counts and desk-fee ranges as published:

| Category | Count | Fee range | Examples |
|---|---:|---|---|
| Identity & Address Proof | 8 | ₹50–₹400 | PAN, Aadhaar PVC, Voter ID, DL slots, Passport, Ration |
| Government Certificates | 10 | ₹70–₹100 | Caste, Income, Domicile, Birth, Death, EWS, NCL, UDID, PCC |
| Government Schemes | 9 | ₹50–₹80 | PM-Kisan e-KYC, Ayushman, E-Shram, PMAY, Jan Dhan, APY, SSY |
| Education & Exams | 9 | ₹30–₹120 | SSC/UPSC/RRB/Banking, admissions, CUET/JEE/NEET, scholarships |
| Travel & Ticketing | 6 | ₹40–₹350 | IRCTC, flights/buses, RTO DL slots, hotels, insurance, visas |
| Employment & Jobs | 4 | ₹40–₹100 | Job portals, ATS resume, freelance profiles, photo/PDF resizing |

### Service card structure (homepage cards)
- Emoji icon, bilingual title (English + Hindi), short description.
- **Variant rate table**: a card lists 3–5 sub-services each with its own fee (e.g. "SSC CGL ₹80", "Banking ₹90", "Police ₹70"). So the unit of pricing is **service variant**, not just service.
- Apply CTA + link to the in-depth service guide.
- Per-variant links (SEO hubs).

### Service detail (guide) page structure
1. Standard service fee banner (₹X per application).
2. Commission/exam desk guides (sub-links).
3. **Required Documents Checklist** (6–8 items, phone-photo friendly).
4. **Transparent Pricing Disclosure** — split into: operator service fee (covers data entry, photo/signature resizing, verification, WhatsApp receipt) vs **official portal fee paid directly to the authority**.
5. Turnaround SLA: "submitted within 2–6 working hours of document receipt" (stated as an internal estimate).
6. **Official Portals (External Links)** — direct links to the real government portals for self-verification.
7. FAQ (3 accordion items: what we do / fee split / no-guarantee).
8. CTA with the fee shown: "Start Application Form (₹80)".

**servicehub mapping:** our `Service` + `ServiceCategory` already support this. Missing/weak: per-variant pricing rows, published doc-checklist per service, official-portal link fields, fee-split disclosure block, SLA field. See §9 for the field list.

---

## 3. Booking intake (customer)

Two first-class intake paths:

**A. Catalog service** — service card/guide → Apply → intake form.
**B. Custom task** — homepage "describe your task" box (Hindi/English) + document uploads → same registration flow.

Intake form fields (observed):
- Work/service picker (~25 named variants + "Other / type below" free text).
- Required documents checklist (auto-checked per service preset).
- Uploads: images (JPG/PNG) or PDF, **25 MB limit**, drag & drop, bulk select, per-slot camera prompts (Aadhaar front/back, passport photo, signature, marksheet, other).
- Full legal name + WhatsApp number (primary contact; no email required for guests).
- Submit → registration receipt.

**Receipt (registration slip) fields:** receipt number (`EFA-REC-…`), tracking ID (`TDP-0000`), applicant name, WhatsApp, service description, payment status (verified/paid), amount, Cashfree order/ref, **verification QR** (points back to the site for authenticity + live progress), disclaimer that this registers the request with the desk only.

**servicehub mapping:** our `TDP-` tracking codes and receipt module already mirror this. Gaps: QR verification on receipts, WhatsApp-first intake for guests, 25 MB upload cap parity (ours is 25 MB per file — verify), per-service doc-checklist presets on the booking form.

---

## 4. Order lifecycle (state machine)

Admin-visible statuses (single list, used across admin queue, review modal, and tracking):

```
submitted → under_review → assigned → accepted_by_agent → in_progress
        → needs_information → completed
                 ↘ rejected ↘ cancelled
```

- **under_review**: admin inspects documents before assignment.
- **assigned → accepted_by_agent**: operator confirms taking the task (two-step assignment).
- **needs_information**: desk asks citizen for clearer photos/OTP/missing doc (customer sees it in tracking).
- **completed**: requires an official acknowledgement/ref number + optional result slip upload; completing archives the task and fires the WhatsApp completion notice.
- Tracking timeline shown to citizen: Application Received & Stamped → Operator Assigned → Form Processing (with operator note) → Completed.

**servicehub mapping:** our lifecycle (`pending → quotation_sent → quotation_accepted → paid → approved → in_progress → completion_review → completed`, plus `needs_info`→`pending`, `rejected`, `cancelled`) is a superset (it adds the quotation/payment gates). Differences to reconcile:
1. Reference has an explicit **under_review** admin inspection step before assignment; ours is the admin workspace claim/accept step — ensure it stays before operator assignment.
2. Reference splits **assigned → accepted_by_agent**; ours collapses into one assignment with `accepted` status — acceptable, but the customer-visible timeline should still show both moments.
3. Reference treats completion as *submission proof + acknowledgement number*; ours uses proof upload + admin review — keep both the acknowledgement ref and the proof review.

---

## 5. Pricing & money logic

- **Fee split is contractual**: operator service fee (₹30–₹120 typical; cards show up to ₹400) is separate from official portal fees, which the citizen pays directly to the authority. Every service page repeats this disclosure.
- **Per-variant pricing** within a service card.
- **Payment gateway**: Cashfree (order ID + gateway ref shown on receipt and admin payment-verification panel).
- **Duplicate-payment rule**: auto-flagged, refunded to original method within 24–48 h.
- **Operator payouts**: admin earnings dashboard per agent — total completed tasks, this-month count, total earned, **paid vs pending share**, per-task breakup (job title, completion date, status, share/earned). Implies a configurable operator share percentage and a settlement ledger.

**servicehub mapping:** already implemented (quotation snapshot, business ledger with `is_revenue=false` gov-fee lines, settlement batches with operator %, reversal corrections). Keep: per-variant fee rows (`cafe_service_charge` per variant), and make the earnings view match "paid vs pending" language.

---

## 6. Customer tracking & document management (Citizen Desk)

Track modal features:
- Enter unique tracking code → status timeline + current stage.
- **Operator note / action required** banner.
- Current documents list with **Change / Replace** per file.
- **Add missing documents** (up to 25 MB, JPG/PNG/PDF) when the desk requests them.
- Optional message/note back to the operator.
- "Save Documents & Notify Operator".

**servicehub mapping:** our track page has timeline + operator notes; document replacement exists in the operator flow (`DocumentReplacement`). Gap: customer-facing replace/upload on the tracking page itself and the note-back-to-operator channel.

---

## 7. Operator workspace logic

- Login via Google or email; **new operators are pending until admin approves** (approval-gate page with "check if approved yet" and WhatsApp fast-approval).
- Dashboard: Assigned / In Progress / Pending / Completed-Today counters + earnings ledger (day/week/month).
- Task detail:
  - Client info (name, phone, requested work, tracking ref, booking & delivery), quick-copy buttons.
  - Status update select: Accepted / In Progress / **Needs Information (waiting for citizen OTP)** / Completed.
  - Progress remark posting; instructions field **visible to the citizen**.
  - **Completed application proof / final slip upload** (PDF or image).
  - **Operator scratchpad** (private notes: portal links, ref numbers).
  - Original uploaded documents: full download/zoom/print (no protection blockers).
  - Edit client booking details modal.
- WhatsApp helpers: 1-click templates (Ask OTP, Missing Doc, In Progress, Completed + slip & ack number, Call request, Custom).

**servicehub mapping:** operator task page already has status select, remarks, proof upload. Gaps: operator-visible-to-citizen "instructions" field, WhatsApp 1-click template set (ours builds a wa.me URL on completion — extend to the other templates), scratchpad.

---

## 8. Admin workspace logic

- Global stats: total requests, unassigned, pending; live sync.
- Incoming requests queue with filters: status (all states above), service, agent (unassigned only / assigned only).
- Application review modal:
  - **Payment & billing verification**: receipt no, service amount, Cashfree order ID, gateway/bank ref, verification time, stamped receipt link.
  - Status control (full enum), candidate notes, **admin-only private notes**, status/assignment timeline (server audit log), agent progress updates feed.
  - Operator assignment with confirm dialog; quick-assign by custom name.
- Operator verification & approvals desk (pending approvals list).
- Services & rates management: add/edit service (name, emoji, Hindi title, category, **desk fee + typical range note**, document-checklist preset, description/portal details, active flag, featured badge) — "instantly pushed live to the customer portal".
- Work history/archive: audit ledger of completed tasks with filters (operator, date range), counts by completed-by (admin vs operators), total settled fee value, print ledger.
- Complete-task modal: official acknowledgement/registration/ref number (visible to citizen), final slip upload (optional), closing remarks → WhatsApp completion notice.
- Earnings dashboard: per-operator ledger with paid/pending split and per-task share.

**servicehub mapping:** admin workspace/requests/history/audit exist; quotation+settlement cover the financial side. Gaps: admin payment-verification panel surfacing Cashfree refs (we have transactions — expose), "featured" service badge, checklist presets in service admin.

---

## 9. Extracted data-model blueprint (for reference parity)

```text
Service
  slug, name_en, name_hi, emoji_icon, category_id
  desk_fee (₹)               // per service; variants below
  fee_range_note             // "₹30–₹120 typical"
  document_checklist (json)  // ordered items; presets: Standard ID & Photo, PAN Card,
                             // Competitive Exam, Entrance Exam, College Admission,
                             // Scholarship & Bonafide, Scheme/Ration, Passport/Address, PDF Resizing
  description, portal_details
  official_portal_urls (json)
  sla_hours                  // internal estimate, not a guarantee
  is_active, is_featured

ServiceVariant (new in ours)
  service_id, label_en, label_hi, desk_fee, is_active

Booking
  tracking_code (TDP-…), receipt_number
  customer_name, whatsapp_number, service/variant_id
  request_description (custom task text)
  documents[] (type, file, original_name, replaced_from_id, audit)
  payment: gateway_order_id, gateway_ref, receipt, status
  acknowledgement_ref        // official portal ref, shown to citizen
  status (lifecycle enum), status_history[], operator_notes_public,
  admin_notes_private, scratchpad (operator-only)

Operator
  email, name, whatsapp, specialization enum, is_approved, is_active
  earnings: per-task share, paid vs pending

NotificationLog
  template enum: ask_otp | missing_doc | in_progress | completed | call_request | custom
  channel: whatsapp; delivery states queued/sent/failed
```

---

## 10. Policy logic (what our product must state)

1. **Independent-provider notice** on every page: private desk, not a government portal/agency; service fee covers typing/ resizing/ submission support.
2. **Fee separation**: service fee vs official portal fee paid directly to the authority (repeat on every service page, terms, receipt).
3. **Preview-and-approval before final submission**: operator shares a draft/verifies critical fields (name, father's name, DOB, category, percentages); **customer must approve before final submission**; liability disclaimer for applicant-supplied inaccuracies. → In servicehub this is the quotation accept + (future) field-preview snapshot.
4. **No outcome guarantee**: no promise of admit card, admission, selection, or scheme approval — never use "zero rejection"/"error-free" claims (the reference's own marketing contradicts its terms here; we must not replicate that conflict).
5. **Refund rules**:
   - Cancel **before work starts** → 100% refund.
   - After official submission + acknowledgement → service fee non-refundable.
   - Portal failure/deadline → retry or 100% refund of the service fee; full transaction logs provided for official-gateway grievances.
   - Duplicate payment → auto-flag, refund 24–48 h.
   - Refund turnaround 2–4 business days to original method.
6. **Privacy/retention**: documents isolated & encrypted; deleted after application completion; explicit data-deletion request path. Must be backed by real jobs/audit (our P0 item).
7. Jurisdiction wording matches the operator's home state — ours must use our own registered location.

---

## 11. Priority adaptations for servicehub (delta list)

1. Per-variant pricing rows + published doc-checklist + official-portal links + SLA field on `Service` (admin CRUD already manages rates "instantly live").
2. Receipt QR verification + acknowledgement-ref field surfaced in tracking timeline.
3. Customer-side document replace/upload + note-to-operator on the tracking page.
4. Customer preview/approval snapshot of critical fields before external submission (acceptance scenario E).
5. WhatsApp template set for operators (OTP / missing doc / in progress / completed / call).
6. Featured-badge + fee-range-note in service admin; earnings view wording "paid vs pending".
7. `/track` deep-link discipline: every "Track" CTA → real route; refresh/back-safe.
8. UP localization of the taxonomy (per the UP-first adaptation plan in the implementation report) — do not import Jharkhand examples.
