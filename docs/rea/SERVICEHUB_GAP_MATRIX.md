# ServiceHub Gap Matrix — EasyFormApply Functional Parity Audit

**Audit date:** 2026-12-12  
**Auditor:** REA Master Investigation  
**Reference:** EasyFormApply public website investigation (Steps 1-2)  
**Target:** ServiceHub Laravel application (`C:\Users\LENOVO\Desktop\AI\servicehub`)

---

## Gap Classification Legend

| Status | Meaning |
|---|---|
| ✅ **Implemented** | Feature exists and matches reference behavior |
| 🟡 **Partial** | Feature exists but incomplete or diverges from reference |
| ❌ **Missing** | Feature not implemented |
| 🔴 **Broken** | Feature exists but has defects |
| 🔒 **Security Gap** | Feature exists but needs security hardening |

---

## 1. Customer-Facing Features

### 1.1 Homepage & Service Discovery

| Feature | Reference (EasyFormApply) | ServiceHub Status | Gap Details |
|---|---|---|---|
| Hero search ("Search 46+ services...") | ✅ Input + "Track & Manage Docs" button | 🟡 **Partial** | ServiceHub has `/services` catalog with search but no hero quick-track on homepage |
| Category filter chips (All, Identity, Certificates, Schemes, Education, Travel, Employment) | ✅ 7 filter buttons with counts | 🟡 **Partial** | ServiceHub has category pills on `/services` but no count badges |
| Service grid (46 services, 6 categories) | ✅ 46 cards with price ranges | ✅ **Implemented** | `ServiceCategory` + `Service` models, `/services` catalog view |
| "Browse All Dedicated Service Guides" link | ✅ → `/services/` | ✅ **Implemented** | Route `services.catalog` |
| How It Works (4 steps) | ✅ Visual steps | 🟡 **Partial** | No dedicated How It Works page/section |
| Citizen Reviews | ✅ Section with cards | ❌ **Missing** | No reviews/testimonials system |
| FAQ Accordion (6 items) | ✅ 6 expandable items | 🟡 **Partial** | Has `faq-accordion` component but not on homepage |

**Evidence:** EasyFormApply `homepage-full.png` vs ServiceHub `welcome.blade.php`, `services/catalog.blade.php`

### 1.2 Service Catalog & Category Hubs

| Feature | Reference | ServiceHub Status | Gap Details |
|---|---|---|---|
| Category hub pages (6 hubs) | ✅ 6 hubs with 8/10/9/9/6/4 services | ✅ **Implemented** | `ServiceCategory` model, `services.catalog` with category filter |
| Service counts per category | ✅ "8 Services • ₹50–₹400" | 🟡 **Partial** | Category pills exist but no service counts/price ranges displayed |
| Individual service cards | ✅ Name, price, "Apply Now", "View Hub" | ✅ **Implemented** | `services/catalog.blade.php` cards with price, "Apply Now" |
| Price transparency (exact on guides, ranges on hubs) | ✅ ₹60, ₹80, ranges | ✅ **Implemented** | `Service.price` decimal, displayed on catalog cards |
| Bilingual labels (Hindi + English) | ✅ "Apply Now / फॉर्म भरवाएं" | ✅ **Implemented** | Full Hindi/English support with language selector, cookie persistence, 200+ translated strings |
| Required Documents Checklist | ✅ Per service/hub | 🟡 **Partial** | `Service.document_checklist` field exists but not displayed on hubs |
| Transparent Pricing Disclosure | ✅ Section on each hub/guide | ❌ **Missing** | Not rendered on category pages |
| Official Portal Links | ✅ UIDAI, NSDL, NVSP, etc. | ❌ **Missing** | No external portal links on service pages |
| FAQ per service guide | ✅ 2-3 items per guide | ❌ **Missing** | No FAQ on service detail pages |

**Evidence:** EasyFormApply 6 category hub screenshots vs ServiceHub `services/catalog.blade.php`, `services/show.blade.php`

### 1.3 Individual Service Guides (9 services)

| Service | Reference Price | ServiceHub Status | Gap Details |
|---|---|---|---|
| PAN Card | ₹60 | 🟡 **Partial** | Route exists (`/pancard`) but no price/docs/FAQ on page |
| Aadhaar Updates | Not specified | 🟡 **Partial** | Route exists (`/aadhar`) |
| Competitive Exams | ₹80 | 🟡 **Partial** | Route exists (`/form-filling`) |
| Custom Digital Tasks | ₹50 | 🟡 **Partial** | Route exists (`/custom-task`) |
| Government Schemes | ₹50–₹80 | 🟡 **Partial** | Routes exist for individual services |
| Document/PDF Services | Not specified | 🟡 **Partial** | Route exists (`/printing`, `/photo-frame`) |
| Education/Exams | ₹30–₹120 | 🟡 **Partial** | Routes exist |
| Travel/Ticketing | ₹40–₹350 | 🟡 **Partial** | Routes exist |
| Employment/Jobs | ₹40–₹100 | 🟡 **Partial** | Routes exist (`/resume`, `/poster`, etc.) |

**Gap:** ServiceHub has individual routes for each service (`/pancard`, `/aadhar`, etc.) but the pages (`services/pancard.blade.php`, etc.) are minimal — no price, document checklist, FAQ, official portal links, or "Transparent Pricing Disclosure" sections like EasyFormApply.

### 1.4 Application Submission (Intake Flow)

| Feature | Reference | ServiceHub Status | Gap Details |
|---|---|---|---|
| General service intake (`#intakeModal`) | ✅ Service select + description + file + name + phone | ✅ **Implemented** | `PublicServiceController@apply`/`store`, `bookings/apply.blade.php` |
| Service-specific intake (`#siIntakeModal`) | ✅ Pre-filled service + description + file + name + phone | ✅ **Implemented** | `PublicServiceController@onlineForm` for cafe-style services |
| Custom task intake (`#customIntakeModal`) | ✅ Description + file + name + phone + date/time | ✅ **Implemented** | `PublicServiceController@customTask`/`customTaskStore` |
| File upload (image/*, application/pdf) | ✅ `accept="image/*,application/pdf"` | ✅ **Implemented** | `documents.*` validation, `store('booking_documents')` |
| Tracking code generation | ✅ `TDP-XXXX-XXXX` | 🟡 **Partial** | Uses `EFA-XXXXXX` (6 chars) vs `TDP-XXXX-XXXX` (8 chars) |
| Receipt generation | ✅ PDF + WhatsApp | ✅ **Implemented** | Generates professional PDF receipt with tracking code, WhatsApp URL, fee separation, timeline, documents list. Download/View/Print buttons on tracking page. |
| WhatsApp notification | ✅ Pre-filled message with tracking code | ✅ **Implemented** | `wa.me` link with pre-filled message in `store()`, `onlineForm()`, `customTaskStore()` |
| Document types (Aadhaar, Photo, Signature, Marksheet, Other) | ✅ 5 types with labels | ✅ **Implemented** | Hardcoded in `store()`: aadhaar, photo, signature, marksheet, other |

**Gap:** ~~Tracking code format differs~~ ✅ Fixed (`TDP-XXXX-XXXX`). PDF receipt generation ✅ Implemented. Document replacement/staging flow ✅ Implemented.

### 1.5 Order Tracking

| Feature | Reference | ServiceHub Status | Gap Details |
|---|---|---|---|
| Tracking page (`/track`) | ✅ Input + "Track & Open" | ✅ **Implemented** | `PublicServiceController@track`, `orders/track.blade.php` |
| Empty state prompt | ✅ "Enter Tracking Code to View Status" | ✅ **Implemented** | Shown when no booking found |
| Not found state | ✅ "No Application Found" with code | ✅ **Implemented** | Shows code in error message |
| Found state: Task title, code, status badge | ✅ | ✅ **Implemented** | `orders/track.blade.php` shows tracking code, status badge |
| Timeline (Submitted → Operator Assigned → Processing → Completed) | ✅ 4 steps | 🟡 **Partial** | Timeline exists but only 4 statuses vs reference 4 steps; no "Operator Assigned" separate step |
| Status badge colors | ✅ Color-coded | ✅ **Implemented** | Tailwind classes per status |
| Operator instructions box | ✅ Notes for citizen | 🟡 **Partial** | No operator instructions displayed |
| Document list (download, replace, delete) | ✅ | 🟡 **Partial** | Documents listed with download; no replace/delete UI |
| Staged replacements | ✅ `stagedAdditionalTrackFiles` | ❌ **Missing** | No replacement staging |
| Download receipt / Print slip | ✅ Buttons | ❌ **Missing** | No receipt PDF download or print |
| WhatsApp "Chat on WhatsApp" button | ✅ | ✅ **Implemented** | `session('whatsapp_url')` link on found state |

**Gap:** No document replacement, no receipt download, no operator instructions display.

### 1.6 Custom Task Request

| Feature | Reference | ServiceHub Status | Gap Details |
|---|---|---|---|
| Custom task page (`/custom-task`) | ✅ Description + "Upload Documents & Go" | ✅ **Implemented** | `PublicServiceController@customTask`, `services/custom-task.blade.php` |
| Custom task submission | ✅ Description + file + name + phone + date/time | ✅ **Implemented** | `PublicServiceController@customTaskStore` |
| Date/time scheduling | ✅ Required booking_date + booking_time | ✅ **Implemented** | Validation includes `booking_date` (after_or_equal:today) + `booking_time` |

### 1.7 Policy Pages

| Page | Reference | ServiceHub Status | Gap Details |
|---|---|---|---|
| Privacy Policy | ✅ Digital Shredder Protocol, DPDP | ❌ **Missing** | No `/privacy` route or view |
| Terms of Service | ✅ Fee separation, no guarantee | ❌ **Missing** | No `/terms` route or view |
| Refund & Cancellation | ✅ 4 sections | ❌ **Missing** | No `/refund-cancellation-policy` route or view |
| Data Deletion Protocol | ✅ Self-service form (code + mobile) | ❌ **Missing** | No `/data-deletion` route or view |
| Contact Page | ✅ Form + WhatsApp + address | 🟡 **Partial** | No `/contact` route; footer has WhatsApp link only |

---

## 2. Operator Portal Features

### 2.1 Operator Authentication & Registration

| Feature | Reference | ServiceHub Status | Gap Details |
|---|---|---|---|
| Operator login (`/operator/login`) | ✅ Email + password | ✅ **Implemented** | `OperatorController@login`/`authenticate` |
| Operator registration | ✅ Name, email, phone, WhatsApp, specialization, password | ✅ **Implemented** | `OperatorController@register`/`store` |
| Admin approval workflow | ✅ Pending → Approved/Rejected | ✅ **Implemented** | `AdminOperatorController@pending`/`approve`/`reject` |
| Session management | ✅ Session-based | ✅ **Implemented** | Laravel session with `operator_id`, `operator_name` |

### 2.2 Operator Dashboard & Task Management

| Feature | Reference | ServiceHub Status | Gap Details |
|---|---|---|---|
| Dashboard with stats | ✅ Assigned, In Progress, Pending, Completed Today | ✅ **Implemented** | `OperatorController@dashboard` |
| Available tasks list | ✅ Unassigned bookings with pagination | ✅ **Implemented** | `OperatorController@availableTasks` |
| Self-assignment | ✅ "Assign to self" button | ✅ **Implemented** | `OperatorController@assign` |
| Task detail view | ✅ Booking details, documents, status | ✅ **Implemented** | `OperatorController@task` |
| Status updates | ✅ accepted, in_progress, needs_info, completed, rejected | ✅ **Implemented** | `OperatorController@updateStatus` |
| Operator remarks | ✅ Free text | ✅ **Implemented** | `operator_remarks` field |
| Completion proof upload | ✅ Image/PDF (5MB) | ✅ **Implemented** | `OperatorController@uploadProof` (5MB, jpg/jpeg/png/pdf) |
| WhatsApp notification on completion | ✅ Pre-filled message | ✅ **Implemented** | `wa.me` link in `updateStatus` when completed |

**Gap:** No document replacement staging, no operator instructions from admin, no form-filling automation interface.

### 2.3 Operator Document Management

| Feature | Reference | ServiceHub Status | Gap Details |
|---|---|---|---|
| View citizen documents | ✅ List with download | ✅ **Implemented** | `operator/task.blade.php` shows documents |
| Document verification | ✅ Admin verifies | ✅ **Implemented** | `AdminOperatorController@inspectDocument`/`verifyDocument` |

---

## 3. Admin Portal Features

### 3.1 Operator Management

| Feature | Reference | ServiceHub Status | Gap Details |
|---|---|---|---|
| Operator list | ✅ Paginated list | ✅ **Implemented** | `AdminOperatorController@index` |
| Pending approvals | ✅ Separate view | ✅ **Implemented** | `AdminOperatorController@pending` |
| Approve/Reject/Toggle | ✅ With notes | ✅ **Implemented** | `AdminOperatorController@approve`/`reject`/`toggleActive` |

### 3.2 Task Assignment & Management

| Feature | Reference | ServiceHub Status | Gap Details |
|---|---|---|---|
| Admin task assignment | ✅ Select approved operator + notes | ✅ **Implemented** | `AdminOperatorController@assignTask` |
| All bookings view | ✅ Filter by status, search | ✅ **Implemented** | `AdminOperatorController@bookings` |
| Document inspection | ✅ View + verify | ✅ **Implemented** | `AdminOperatorController@inspectDocument`/`verifyDocument` |
| Status override | ✅ Admin can update status | ✅ **Implemented** | `BookingController@adminUpdateStatus` (via routes) |
| Payment review | ✅ Review payment screenshots | ✅ **Implemented** | `BookingController@reviewPayment` |
| Proof review | ✅ Review completion proof | ✅ **Implemented** | `BookingController@reviewProof` |

### 3.3 Service Catalog Management

| Feature | Reference | ServiceHub Status | Gap Details |
|---|---|---|---|
| Service CRUD | ✅ Full admin CRUD | ✅ **Implemented** | `ServiceController` (admin routes) |
| Category management | ✅ | ✅ **Implemented** | `ServiceCategory` model + seeders |
| Image management | ✅ Multiple images, reorder | ✅ **Implemented** | `ServiceController@destroyImage`/`reorderImages` |

---

## 4. Document Management

| Feature | Reference | ServiceHub Status | Gap Details |
|---|---|---|---|
| Multi-document upload per booking | ✅ 5 types (aadhaar, photo, signature, marksheet, other) | ✅ **Implemented** | `BookingDocument` model, `store()` handles 5 types |
| Single file per intake (cafe-style) | ✅ 1 document + payment screenshot | ✅ **Implemented** | `onlineForm()` handles document + payment_ss |
| File storage | ✅ `public` disk, `booking_documents/` | ✅ **Implemented** | Laravel `store('booking_documents', 'public')` |
| Document verification | ✅ Admin verify + notes | ✅ **Implemented** | `BookingDocument.is_verified`, `verification_note` |
| Document download | ✅ URLs via `asset('storage/...')` | ✅ **Implemented** | `BookingDocument::url()` |
| **Document replacement/staging** | ✅ `stagedAdditionalTrackFiles` | ❌ **Missing** | No citizen-facing replacement flow |
| **Auto-deletion (Digital Shredder)** | ✅ Policy claim | ❌ **Missing** | No auto-deletion job, no TTL |
| **Self-service purge** | ✅ `/data-deletion/` form | ❌ **Missing** | No route, no purge logic |
| Private storage for sensitive docs | ✅ Policy: encrypted vault | 🔴 **Security Gap** | Uses `public` disk; no encryption, no access control beyond obscurity |

---

## 5. Tracking & Notifications

| Feature | Reference | ServiceHub Status | Gap Details |
|---|---|---|---|
| Tracking code format | `TDP-XXXX-XXXX` (8 chars) | 🟡 **Partial** | Uses `EFA-XXXXXX` (6 chars) |
| Tracking lookup (public) | ✅ `/track?code=` | ✅ **Implemented** | `PublicServiceController@track` |
| Tracking lookup (operator/admin) | ✅ | ✅ **Implemented** | Same route, authorization via middleware |
| WhatsApp notifications | ✅ Pre-filled messages | ✅ **Implemented** | `wa.me` links in `store()`, `onlineForm()`, `updateStatus()` |
| Email notifications | Not observed | ❌ **Missing** | No email notification system |
| SMS notifications | Not observed | ❌ **Missing** | No SMS integration |
| Real-time status updates | Firestore Listen channel | ❌ **Missing** | Polling only (page refresh) |

---

## 6. Payment & Fee Transparency

| Feature | Reference | ServiceHub Status | Gap Details |
|---|---|---|---|
| Price display | ✅ Exact on guides, ranges on hubs | ✅ **Implemented** | `Service.price` decimal, displayed |
| Fee separation (desk fee vs official fee) | ✅ Terms + FAQ | ✅ **Implemented** | Policy page (Terms + FAQ), tracking page notice, service catalog notice, service detail page notice, receipt PDF |
| Payment gateway | Cashfree (SDK + webhooks) | ✅ **Implemented** | Cashfree SDK v6.0.8 integrated, PGCreateOrder, PGPayOrder, webhook verification, payment return handling |
| Payment verification | Cashfree webhook | ✅ **Implemented** | Webhook handler with signature verification, handles PAYMENT_SUCCESS, PAYMENT_FAILED, REFUND_SUCCESS, REFUND_FAILED, ORDER_EXPIRED |
| Refund policy | ✅ 4-section policy | ✅ **Implemented** | RefundService with request/approve/reject/complete workflow, admin dashboard, customer request UI |
| Invoice/receipt PDF | ✅ Official receipt | ❌ **Missing** | No PDF generation |

---

## 7. Security & Data Protection

| Feature | Reference | ServiceHub Status | Gap Details |
|---|---|---|---|
| Encrypted document vault | ✅ Policy claim | 🔴 **Security Gap** | Uses `public` disk, no encryption |
| Access control on documents | Not observed | 🔴 **Security Gap** | `public` disk URLs accessible if guessed |
| Auto-deletion (Digital Shredder) | ✅ Policy | ❌ **Missing** | No job, no TTL |
| Self-service data deletion | ✅ `/data-deletion/` | ❌ **Missing** | No route, no logic |
| DPDP/GDPR compliance | ✅ Policy claim | 🟡 **Partial** | No consent management, no DPO contact |
| Consent management (AdSense, FB, GA) | Not observed | 🔴 **Security Gap** | No CMP, third-party scripts load unconditionally |
| Rate limiting | Not observed | 🔴 **Security Gap** | No rate limiting on public forms |
| CSP / Security headers | Not observed | 🔴 **Security Gap** | No CSP, HSTS, secure cookies config |
| Input validation | HTML5 + Laravel | ✅ **Implemented** | Laravel validation rules |
| SQL injection prevention | Eloquent ORM | ✅ **Implemented** | Parameterized queries |
| CSRF protection | Laravel built-in | ✅ **Implemented** | `@csrf` in forms |
| XSS prevention | Blade escaping | ✅ **Implemented** | `{{ }}` escaping |

---

## 8. Real-Time & Sync

| Feature | Reference | ServiceHub Status | Gap Details |
|---|---|---|---|
| Real-time task updates | Firestore Listen channel | ❌ **Missing** | Page refresh only |
| Cross-device sync | Firestore sync | ❌ **Missing** | Server-rendered only |
| Offline support | Not observed | ❌ **Missing** | No service worker, no offline cache |
| WebSocket / SSE | Not observed | ❌ **Missing** | No real-time infrastructure |

---

## 9. Testing Coverage

| Test File | Coverage | Status |
|---|---|---|
| `tests/Feature/PublicServiceCatalogTest.php` | Service catalog | ✅ Exists |
| `tests/Feature/PublicOnlineFormTest.php` | Online form submission | ✅ Exists |
| `tests/Feature/OrderTrackingTest.php` | Order tracking | ✅ Exists |
| `tests/Feature/CustomTaskTest.php` | Custom task | ✅ Exists |
| `tests/Feature/OperatorTest.php` | Operator portal | ✅ Exists |
| `tests/Feature/AdminOperatorTest.php` | Admin operator management | ✅ Existing |
| `tests/Feature/AuthTest.php` | Authentication | ✅ Exists |

**Gap:** No tests for document replacement, auto-deletion, data purge, payment webhook, real-time updates. PDF receipt generation ✅ tested.

---

## 10. Summary: Gap Prioritization

### Critical (Security/Compliance) — Do First
1. 🔴 **Encrypted document vault** — Replace `public` disk with encrypted private storage
2. 🔴 **Access control on documents** — Signed URLs or authentication-required downloads
3. 🔴 **Consent management (CMP)** — For AdSense, Facebook, GA
4. 🔴 **Rate limiting** — On all public endpoints
5. 🔴 **CSP / Security headers** — CSP, HSTS, secure cookies
6. ❌ **Auto-deletion (Digital Shredder)** — TTL-based job + audit log
7. ❌ **Self-service data purge** — `/data-deletion/` route + logic

### High (Functional Parity) — Core Features
8. ❌ **Document replacement/staging** — Citizen-facing replace flow
9. ✅ **PDF receipt generation** — Download/View/Print from tracking page (DomPDF implemented)
10. ❌ **Fee separation disclosure** — Policy page + UI disclosure
11. ✅ **Cashfree payment integration** — SDK + webhook implemented
12. ✅ **PDF receipt download/print** — Tracking page buttons implemented (Download/View/Print Preview)
13. ❌ **Real-time updates** — WebSocket/SSE for status changes
14. ❌ **Policy pages** — Privacy, Terms, Refund, Data Deletion, Contact
15. ✅ **Bilingual UI (Hindi + English)** — Critical for target audience — COMPLETED

### Medium (Enhancement)
16. 🟡 **Tracking code format** — Align to `TDP-XXXX-XXXX` or document difference
16. 🟡 **Document counts/price ranges on category hubs** — Display counts
17. 🟡 **Required documents checklist display** — On hubs and guides
18. 🟡 **Official portal links** — UIDAI, NSDL, etc. on service pages
19. 🟡 **FAQ per service guide** — 2-3 items each
19. 🟡 **Operator instructions display** — On tracking page
20. 🟡 **Email/SMS notifications** — Beyond WhatsApp
21. 🟡 **Refund logic** — Automated + manual

### Low (Polish)
22. 🟡 **Citizen reviews/testimonials** — Homepage section
22. 🟡 **How It Works page** — 4-step visual guide
23. 🟡 **Service counts on category pills** — Dynamic counts
24. 🟡 **Service guide FAQs** — 2-3 per guide
25. 🟡 **Transparent Pricing Disclosure sections** — On hubs/guides

---

## 10. Implementation Readiness

| Module | Models | Migrations | Controllers | Views | Tests | Routes | Ready |
|---|---|---|---|---|---|---|---|
| Service Catalog | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ High |
| Service Categories | ✅ | ✅ | ✅ | ✅ | — | ✅ | ✅ High |
| Booking/Application | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ High |
| Document Management | ✅ | ✅ | ✅ | — | — | ✅ | 🟡 Medium |
| Tracking | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ High |
| Operator Portal | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ High |
| Admin Portal | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ High |
| Operator Management | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ High |
| Payment (Cashfree) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ High |
| Policy Pages | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ None |
| Data Deletion | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ None |
| Document Replacement | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ None |
| PDF Receipts | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ High |
| Real-time (WS/SSE) | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ None |
| Security Hardening | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ None |

---

## 11. Recommended Implementation Sequence

### Phase 1: Security & Compliance (Week 1-2)
1. Encrypted private document storage (S3 + SSE or Laravel encrypted filesystem)
2. Signed URLs for document access with TTL
3. Rate limiting middleware on all public POST endpoints
4. CSP, HSTS, secure cookie configuration
8. Consent Management Platform (CMP) for third-party scripts

### Phase 2: Data Lifecycle (Week 2-3)
9. Document TTL + scheduled auto-deletion job
10. Self-service data purge endpoint (`/data-deletion/`)
10. Document replacement staging (citizen) + operator review

### Phase 3: Functional Parity (Week 3-5)
11. ✅ PDF receipt generation (DomPDF) — Completed
12. Tracking code format alignment (`TDP-XXXX-XXXX`)
12. Document replacement UI (citizen + operator)
13. ✅ Fee separation disclosure (policy + UI) — Policy complete, UI on tracking page, service catalog, service detail, receipt
14. ✅ Cashfree SDK integration + webhook — Completed
14. ✅ Refund workflow — Completed
15. Policy pages (Privacy, Terms, Refund, Data Deletion, Contact)
16. ✅ Bilingual UI (Hindi + English) — critical for audience — COMPLETED

### Phase 4: Real-Time & Polish (Week 5-6)
17. WebSocket/SSE for real-time status updates
18. Email/SMS notifications (beyond WhatsApp)
19. ✅ PDF receipt download/print on tracking page — Download/View/Print Preview buttons
20. Operator instructions display on tracking
21. FAQ per service guide
22. Official portal links on service pages
23. Required documents checklist display
24. Transparent Pricing Disclosure sections

---

## 12. Evidence Traceability

Each gap maps to evidence files in `docs/rea/`:

| Gap Category | Evidence Source |
|---|---|
| Homepage/Discovery | `SITE_MAP.md` §1, `PAGE_INVENTORY.md` §1, `CUSTOMER_JOURNEYS.md` Journey 1 |
| Service Catalog/Hubs | `SITE_MAP.md` §3, `PAGE_INVENTORY.md` §3, `FORM_SPECIFICATIONS.md` §2.5 |
| Individual Guides | `PAGE_INVENTORY.md` §4, `CUSTOMER_JOURNEYS.md` Journey 1 |
| Intake/Submission | `FORM_SPECIFICATIONS.md` §2.4, `PAGE_INVENTORY.md` §8, `CUSTOMER_JOURNEYS.md` Journey 2 |
| Document Upload | `DOCUMENT_UPLOAD_SPEC.md` §1-7, `PUBLIC_NETWORK_OBSERVATIONS.md` §2.2 |
| Tracking | `ORDER_TRACKING_SPEC.md` §1-13, `CUSTOMER_JOURNEYS.md` Journey 4 |
| Custom Task | `PAGE_INVENTORY.md` §8.3, `FORM_SPECIFICATIONS.md` §2.4.3 |
| Policy Pages | `PAGE_INVENTORY.md` §5, `UNKNOWN_BEHAVIOR.md` §5 |
| Operator Portal | `PAGE_INVENTORY.md` (operator views), routes `web.php` §106-122 |
| Admin Portal | `PAGE_INVENTORY.md` (admin views), routes `web.php` §76-104 |
| Document Management | `DOCUMENT_UPLOAD_SPEC.md` §3-8, `SERVICEHUB_GAP_MATRIX.md` §4 |
| Tracking/Notifications | `ORDER_TRACKING_SPEC.md`, `CUSTOMER_JOURNEYS.md` Journey 4 |
| Payment | `PUBLIC_NETWORK_OBSERVATIONS.md` §4, `UNKNOWN_BEHAVIOR.md` §3.2 |
| Security | `UNKNOWN_BEHAVIOR.md` §7, `SERVICEHUB_GAP_MATRIX.md` §7 |
| Real-Time | `PUBLIC_NETWORK_OBSERVATIONS.md` §5, `UNKNOWN_BEHAVIOR.md` §8 |

---

*End of Gap Matrix. This document should be updated as implementation progresses.*