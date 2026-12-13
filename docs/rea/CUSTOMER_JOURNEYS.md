# Customer Journeys — EasyFormApply Public Website

**Investigation date:** 2026-12-12  
**Tool:** REA 6.10.1 + agent-browser (Chrome 158.0.8127.107)  
**Method:** CDP passive inspection, driven browser scenarios, static bundle analysis, DOM interaction  
**Scope:** Public pages only — no authentication, CAPTCHA bypass, admin/agent access, or private data access

---

## Journey 1: Service Discovery & Selection

### User Intent
"I need to apply for a PAN card / caste certificate / competitive exam form. I want to find the service, see the price, and start the application."

### Flow
```
Homepage (/) 
  → Hero search: "Search 46+ services & rates (e.g. SSC, PAN, Aadhaar, Caste, Train)..."
  → OR Category filter buttons: All (46), Identity (8), Certificates (10), Schemes (9), Education (9), Travel (6), Employment (4)
  → OR "Browse All Dedicated Service Guides & Full Catalog ➔" → /services/
  → Category Hub page (e.g., /services/identity-and-address-proof/)
    → Service cards with "Apply Now / फॉर्म भरवाएं ➔" buttons
    → Click → Opens service intake modal (#intakeModal or #siIntakeModal)
  → OR Individual Service Guide page (e.g., /services/pan-card-services/)
    → "Start Application Form (₹60)" button → Opens intake modal
```

### Key Observations
- **Multiple entry points:** Hero search, category filter chips, "Browse All" link, category hub cards, individual guide cards
- **Price transparency:** Category hubs show ranges (e.g., "₹50–₹400"), individual guides show exact price (₹60, ₹80)
- **Bilingual labels:** Hindi + English on buttons ("Apply Now / फॉर्म भरवाएं ➔")
- **External portal links:** Each category hub lists official government portals (UIDAI, NSDL, NVSP, etc.)
- **Required documents checklist:** Visible on category hubs and individual guides
- **FAQ integration:** Common questions answered on individual guides

### Evidence
- REA `inspect_web_page` on homepage, `/services/`, 6 category hubs
- Browser automation: category filter buttons clicked, service cards visible
- Screenshots: `homepage-full.png`, `services-page-full.png`, 6 category hub screenshots

### Confidence: **Observed**

---

## Journey 2: Service Application Submission (Intake Flow)

### User Intent
"I've chosen my service. Now I need to provide my details, upload documents, and submit."

### Flow
```
Service intake modal opens (via "Apply Now" button or "Start My Task" hero button)
  → #intakeModal or #siIntakeModal or #customIntakeModal
  → Form fields:
      • Service category select (intakeWorkSelect) OR pre-filled for specific service
      • Task description (intakeTaskDescription / customTaskDescription / siTaskDescription) — required
      • File upload (taskFileInput / siFileInput) — accept="image/*,application/pdf"
      • Applicant full name (intakeApplicantName / siApplicantName) — required
      • Mobile number (intakeApplicantPhone / siApplicantPhone) — tel, maxlength 14, required
  → Button: "Register & Submit Application ➔"
  → Expected: Creates task, generates tracking code (TDP-XXXX-XXXX), shows receipt modal
```

### Form Specifications (from DOM)

| Modal | Fields | Required | Validation |
|---|---|---|---|
| `#intakeModal` (general) | intakeWorkSelect (select), intakeTaskDescription (text), taskFileInput (file), intakeApplicantName (text), intakeApplicantPhone (tel) | All except file | HTML5 required, tel pattern |
| `#siIntakeModal` (service-specific) | siTaskDescription (text), siFileInput (file), siApplicantName (text), siApplicantPhone (tel) | All except file | HTML5 required, tel pattern |
| `#customIntakeModal` | customTaskDescription (text), siFileInput (file), siApplicantName (text), siApplicantPhone (tel) | All except file | HTML5 required, tel pattern |

### Static JS Evidence (app.js, service-intake.js)
- `handleIntakeSubmit()` — collects form data, uploads files, creates task via `/api/tasks`
- `uploadFiles()` — posts to `/api/upload`, returns file IDs
- `createTask()` — posts to `/api/tasks` with task data + file IDs
- On success: `openReceiptModal(task)` — generates tracking code (TDP-XXXX-XXXX)
- Tracking code format: `TDP-` + 4 chars + `-` + 4 chars (e.g., `TDP-K9X7-2M4P`)
- Receipt modal: `#receiptModal` with `receiptIdDisplay` showing tracking code
- `trackNewlySubmittedOrder()` — closes receipt, opens tracking modal with code

### Confidence
- **Form structure:** **Observed** (DOM snapshot, 7 forms enumerated)
- **Submission flow:** **Inferred from static JS** (app.js lines 1237, 1418, 6285, 7061, 8615, 11429, 11458 — fetch calls to `/api/tasks`, `/api/upload`)
- **Tracking code generation:** **Inferred** (static code `generateTrackingCode()` in app.js, receipt modal `receiptIdDisplay`)
- **Actual submission:** **Unknown** (not tested with real data per safety rules)

---

## Journey 3: Document Upload & Management

### User Intent
"I need to upload my Aadhaar, marksheet, photo, or other documents. I want to know what's accepted and what happens to my files."

### Flow
```
Service intake modal / Custom intake modal / Service-specific modal
  → File input: <input type="file" accept="image/*,application/pdf" id="taskFileInput" / siFileInput>
  → User selects files (phone photos, PDFs)
  → On submit: uploadFiles() → POST /api/upload (multipart/form-data)
  → Returns file IDs → attached to task creation
  → Tracking modal (#trackModal) shows document list with:
      • Document name, type, upload timestamp
      • "Download" button
      • "Replace" button (stagedAdditionalTrackFiles)
      • "Delete" button (operator/admin only?)
```

### Document Handling (from Privacy Policy & FAQ #3)
- **Digital Shredder Protocol:** Encrypted temporary vault during processing
- **Auto-deletion:** After receipt delivered to WhatsApp, files queued for deletion
- **Data Deletion Protocol page:** Self-service purge by tracking code + mobile
- **Never sold/rented/monetized:** Explicit commitment in FAQ #3

### Static JS Evidence
- `stagedAdditionalTrackFiles` array in tracking modal for replacement uploads
- `renderTrackStagedAdditionalList()` — shows staged replacements
- File accept: `image/*,application/pdf` (DOM attribute)
- Upload endpoint: `/api/upload` (static bundle candidate)

### Confidence
- **File input UI:** **Observed** (DOM: 3 file inputs with `accept="image/*,application/pdf"`)
- **Upload endpoint:** **Observed (static)** (REA `analyze_web_bundle` candidate `/api/upload`)
- **Processing/retention:** **Observed (policy text)** (Privacy Policy section 3, FAQ #3)
- **Replacement flow:** **Inferred (static JS)** (`stagedAdditionalTrackFiles` in app.js tracking modal)

---

## Journey 4: Order Tracking & Status Lookup

### User Intent
"I submitted an application. I want to check its status, see operator notes, download receipt, or replace documents."

### Flow
```
Homepage hero: Quick Track input (homepageQuickTrackInput) + "Track & Manage Docs ➔"
  OR Homepage "🔍 Track Order" button → opens #trackModal
  OR Receipt modal "Track & Open" button → opens #trackModal with code pre-filled
  → #trackModal:
      • Input: trackIdInput (placeholder "Enter Tracking Code (e.g. TDP-XXXX-XXXX)")
      • Button: "Track & Open" → performOrderLookup()
  → performOrderLookup():
      1. Normalize code (uppercase, remove spaces)
      2. Search local tasks (getTasks() from localStorage/indexedDB)
      3. Fallback: Firestore live lookup `fbDb.collection('tasks').doc(normSearch).get()`
      4. If not found: Show "No Application Found" with entered code
      5. If found: Render #trackResultBox with:
          - Task title + applicant name
          - Tracking code badge
          - Status badge (Submitted / Operator Assigned / Processing / Completed)
          - Timeline steps with timestamps
          - Operator instructions box
          - Document list (download, replace, delete)
          - "Download Receipt" button
          - "Print Slip" button
          - "Go to Top" button
```

### Tracking Code Format
- Pattern: `TDP-XXXX-XXXX` (4 chars, hyphen, 4 chars)
- Example: `TDP-K9X7-2M4P`, `TDP-XXXX-XXXX` (placeholder)
- Normalization: `normalizeTrackingCode()` in app.js — uppercase, remove non-alphanumeric

### Status States (from static JS)
1. **Submitted** — task created, awaiting operator assignment
2. **Operator Assigned** — operator accepted task
3. **Processing** — operator working on form submission
4. **Completed** — official receipt generated, delivered to WhatsApp

### Error States
- Empty input: Toast "Please enter an Order Tracking Code (e.g. TDP-XXXX-XXXX)"
- Not found: "No Application Found" with entered code, retry suggestion
- Firestore error: Silent catch, falls back to local search

### Evidence
- **REA `capture_browser_scenario`** (ev_ad4829e3...): Tested with synthetic code `REA-NO-SUCH-ORDER-20261212` → "No Application Found" state confirmed
- **Browser automation:** Filled `homepageQuickTrackInput`, clicked "Track & Manage Docs ➔", waited for "No Application Found" — success
- **Screenshot:** `tracking-not-found.png`
- **Static JS:** `performOrderLookup()` in app.js (lines 11841–11950+), Firestore lookup, local task search

### Confidence
- **UI flow:** **Observed** (DOM, browser automation, REA scenario)
- **Not-found state:** **Observed** (REA scenario + browser automation)
- **Found state rendering:** **Inferred (static JS)** (app.js `renderTrackResult()` lines 11900+)
- **Firestore integration:** **Inferred (static JS)** (`fbDb.collection('tasks').doc()`)
- **Local task storage:** **Inferred (static JS)** (`getTasks()` — likely localStorage/indexedDB)

---

## Journey 5: Custom Task Request

### User Intent
"I have a task that's not in the service catalog (format resume, check challan, submit university form). I want to describe it and get it done."

### Flow
```
Homepage: "Or, Describe a Custom Task" section
  → Input: customTaskInput (placeholder "Enter the internet work you want to do (e.g. format resume, submit university form, check challan)...")
  → Button: "Upload Documents & Go" → handleCustomIntake()
  → Opens #customIntakeModal (same as #siIntakeModal)
  → Form: siTaskDescription (required), siFileInput (file), siApplicantName (required), siApplicantPhone (required)
  → Button: "Register & Submit Application ➔"
  → Same submission flow as Journey 2
```

### Evidence
- **DOM:** Hero custom task input + button, `#customIntakeModal` / `#siIntakeModal` form structure
- **Static JS:** `handleCustomIntake()` opens custom intake modal

### Confidence: **Observed** (UI), **Inferred** (submission flow same as Journey 2)

---

## Journey 6: Customer Approval of Form Details

### User Intent
"Before the operator submits to the government portal, I want to review and approve the filled form."

### Flow (Inferred from static JS & admin/operator modals)
```
Operator fills form on official portal
  → Operator opens #adminCompleteModal (or operator equivalent)
  → Input: adminCompleteAckInput (official acknowledgment number, e.g. RU/EXAM/2026/99812)
  → File: adminCompleteFileInput (official receipt PDF/image)
  → Textarea: adminCompleteRemarksInput (instructions for citizen)
  → Checkbox: adminCompleteNotifyWa (send to WhatsApp)
  → Button: "✓ Complete Task & Archive ➔"
  → System: Updates task status to "completed", sends receipt to citizen WhatsApp
  → Citizen receives: PDF acknowledgment with tracking code on WhatsApp
  → Citizen can: View in #trackModal, download receipt, print slip
```

### Evidence
- **DOM:** `#adminCompleteModal` with acknowledgment input, file upload, remarks, WhatsApp notify checkbox
- **Static JS:** `completeTaskAndArchive()` in app.js (inferred from modal structure)
- **Privacy Policy / FAQ #5:** "Authentic PDF acknowledgment receipt stamped with your unique tracking code is generated and dispatched to your WhatsApp immediately"

### Confidence: **Inferred** (admin/operator flow not directly observed; no auth access)

---

## Journey 7: Payment & Fee Transparency

### User Intent
"I want to know exactly what I'm paying for — the service fee vs the official government fee."

### Flow
```
Category hub / Individual service guide
  → Price displayed: "₹60" (PAN), "₹80" (Competitive Exam), ranges on hubs
  → "Transparent Pricing Disclosure" section on every hub/guide
  → Terms of Service Section 2: "Separation of Fees"
  → FAQ #2: "Does the ₹80 desk fee include the official exam fee?" → "No. We charge a nominal technical service fee (₹30–₹120) for operator typing, scanning, photo sizing, and portal submission. Official government application fees are paid directly to the respective office."
```

### Static JS Evidence (Cashfree integration)
- Endpoints: `/api/cashfree/create-order`, `/api/cashfree/verify-order`
- `createCashfreeOrder()` — creates payment order
- `verifyCashfreePayment()` — verifies payment, updates task
- Cashfree SDK loaded from `https://sdk.cashfree.com`

### Confidence
- **Price display:** **Observed** (category hubs, individual guides)
- **Fee separation policy:** **Observed** (Terms, FAQ #2)
- **Payment integration:** **Observed (static)** (REA `analyze_web_bundle` candidates, Cashfree SDK in scripts)
- **Actual payment flow:** **Unknown** (not tested per safety rules)

---

## Journey 8: Data Deletion & Privacy Control

### User Intent
"I want my uploaded documents deleted immediately."

### Flow
```
Privacy Policy → "Digital Shredder Protocol" section → links to /data-deletion/
  OR Direct: /data-deletion/
  → Self-Service Data Erasure Request form:
      • Tracking Code input (e.g. TDP-K9X7-2M4P)
      • Mobile Number input (e.g. 9876543210)
      • Button: "Purge My Uploaded Documents Immediately ➔"
  → Expected: Immediate deletion of uploaded files from vault
```

### Evidence
- **DOM:** `/data-deletion/` page with tracking code + mobile inputs, purge button
- **Privacy Policy Section 3:** "Digital Shredder Protocol (Data Retention & Deletion)"
- **FAQ #3:** "Uploaded documents are processed in an encrypted temporary vault solely to complete your requested form. Once your submission receipt is generated and delivered to your WhatsApp, your files are queued for auto-deletion."

### Confidence
- **Self-service UI:** **Observed** (DOM on `/data-deletion/`)
- **Auto-deletion policy:** **Observed** (Privacy Policy, FAQ #3)
- **Actual deletion execution:** **Unknown** (not tested per safety rules)

---

## Journey 9: Contact & Support

### User Intent
"I have a question / grievance / need help with my application."

### Flow
```
Footer / Contact page → /contact/
  → Contact info: Address (Tunki Toli, Kokar, Ranchi), Phone (+91 92969 75194), WhatsApp, Email (support@easyformapply.com)
  → Contact form:
      • Name (required)
      • Mobile (required)
      • Email (required)
      • Service/Topic select (6 options)
      • Message textarea (required)
      • Submit → "Send Message to Desk ✉️"
  → WhatsApp direct: https://wa.me/919296975194?text=Namaste%20easyformapply%2C%20I%20need%20help%20with%20cyber%20cafe%20work
```

### Evidence
- **DOM:** `/contact/` page with all contact info and form
- **Screenshot:** `contact-page-full.png`

### Confidence: **Observed**

---

## Journey 10: Refund Request

### User Intent
"I paid but the submission failed / I want to cancel. How do I get a refund?"

### Flow
```
Refund Policy page (/refund-cancellation-policy/)
  → Section 1: Cancellation by Candidate
  → Section 2: Failed Portal Submissions & Server Downtime
  → Section 3: Duplicate Payments
  → Section 4: How to Request a Refund
```

### Evidence
- **DOM:** `/refund-cancellation-policy/` page with 4 sections
- **Screenshot:** `refund-policy-full.png`

### Confidence: **Observed** (policy text), **Unknown** (actual refund process)

---

## Cross-Journey Observations

### Consistent Patterns
1. **Tracking code (TDP-XXXX-XXXX)** — central identifier across submission, tracking, receipt, deletion
2. **WhatsApp delivery** — primary channel for receipts, notifications, support
3. **Bilingual UI** — Hindi + English on all primary actions
4. **Price transparency** — exact prices on guides, ranges on hubs, fee separation explained
5. **Digital Shredder Protocol** — consistent data handling narrative
6. **Official portal links** — every service links to government source

### Technical Architecture (Inferred from Static Analysis)
- **Frontend:** Vanilla JS (app.js 577KB), modular (service-intake.js, animations.js, pixel-config.js)
- **Backend:** Firebase/Firestore (`fbDb` in app.js), Cashfree for payments
- **File upload:** `/api/upload` → returns file IDs
- **Task CRUD:** `/api/tasks` (create, read, update)
- **Auth:** `/api/auth/admin`, `/api/auth/agent` (admin/operator portals)
- **State:** Local tasks in `getTasks()` (localStorage/indexedDB), Firestore sync

### Confidence Matrix

| Journey | UI Flow | Backend Logic | Payment | Data Handling |
|---|---|---|---|---|
| 1. Service Discovery | **Observed** | N/A | N/A | N/A |
| 2. Application Submission | **Observed** | **Inferred (static JS)** | N/A | **Observed (UI)** |
| 3. Document Upload | **Observed** | **Inferred (static JS)** | N/A | **Observed (policy)** |
| 4. Order Tracking | **Observed** | **Inferred (static JS)** | N/A | **Observed (UI)** |
| 5. Custom Task | **Observed** | **Inferred** | N/A | **Observed (UI)** |
| 6. Customer Approval | **Unknown** | **Inferred (admin modal)** | N/A | **Inferred** |
| 7. Payment & Fees | **Observed** | **Inferred (static JS)** | **Inferred (static)** | N/A |
| 8. Data Deletion | **Observed** | **Unknown** | N/A | **Observed (policy)** |
| 9. Contact/Support | **Observed** | N/A | N/A | N/A |
| 10. Refund | **Observed (policy)** | **Unknown** | **Unknown** | N/A |

---

## Evidence Sources by Journey

| Journey | REA Evidence | Browser Automation | Static Analysis |
|---|---|---|---|
| 1. Discovery | `inspect_web_page` (homepage, /services/, 6 hubs) | Category filters, navigation | — |
| 2. Submission | DOM forms (7 forms), modal structure | — | `analyze_web_bundle` endpoints, app.js fetch calls |
| 3. Upload | DOM file inputs (3), accept attributes | — | `/api/upload` endpoint, `uploadFiles()` in app.js |
| 4. Tracking | `#trackModal` DOM, REA `capture_browser_scenario` (not-found) | Filled input, clicked button, waited for "No Application Found" | `performOrderLookup()`, `normalizeTrackingCode()`, Firestore lookup |
| 5. Custom Task | DOM custom intake section, modal | — | `handleCustomIntake()` |
| 6. Approval | — | — | `#adminCompleteModal` DOM, `completeTaskAndArchive()` inferred |
| 7. Payment | Price display on pages, FAQ #2, Terms | — | Cashfree endpoints, SDK, `createCashfreeOrder()` |
| 8. Deletion | `/data-deletion/` DOM form | — | Privacy Policy Section 3, FAQ #3 |
| 9. Contact | `/contact/` DOM form, contact info | — | — |
| 10. Refund | `/refund-cancellation-policy/` DOM | — | — |

---

## Limitations & Unknowns

1. **No authenticated flows tested:** Admin portal (`/admin`), Operator portal (`/agent`), real payment, real submission
2. **No CAPTCHA/bot protection tested:** Not triggered in synthetic interactions
3. **Fallback behaviors unknown:** Offline, server downtime, payment failure, Firestore unavailable
4. **Real tracking codes not observed:** Only synthetic `REA-NO-SUCH-ORDER-20261212` tested
5. **Operator assignment logic unknown:** How tasks route to operators
6. **Receipt PDF generation unknown:** Server-side or client-side?
7. **WhatsApp API integration unknown:** Direct API or manual?
8. **Data deletion execution unknown:** Self-service form observed; backend deletion not verified
9. **Refund process unknown:** Policy text only; no actual request flow observed
10. **Multi-device/session sync unknown:** localStorage vs Firestore conflict resolution
