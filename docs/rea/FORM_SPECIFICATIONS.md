# Form Specifications — EasyFormApply Public Website

**Investigation date:** 2026-12-12  
**Tool:** REA 6.10.1 + agent-browser (Chrome 158.0.8127.107)  
**Method:** DOM enumeration via browser automation, static JS analysis  
**Scope:** Public forms only — no authentication, CAPTCHA bypass, admin/agent access, or private data access

---

## 1. Complete Form Inventory (7 forms enumerated via DOM)

| # | Form ID | Form Name | Location | Purpose | Fields |
|---|---|---|---|---|---|
| 1 | `adminAuthForm` | Admin Authentication | `#adminAuthModal` | Admin login/registration | 5 |
| 2 | `adminCompleteTaskForm` | Admin Task Completion | `#adminCompleteModal` | Operator submits official receipt | 6 |
| 3 | `agentAuthForm` | Operator Authentication | `#agentAuthModal` | Operator login/registration | 9 |
| 4 | (unnamed) | Client Edit (Admin) | Admin panel | Edit citizen details | 6 |
| 5 | `intakeForm` | Service Intake (General) | `#intakeModal` | General service application | 6 |
| 6 | `adminServiceForm` | Service Management (Admin) | Admin panel | CRUD service catalog | 13 |
| 7 | `siIntakeForm` | Service-Specific Intake | `#siIntakeModal` / `#customIntakeModal` | Specific service / custom task | 5 |

---

## 2. Detailed Field Specifications

### 2.1 Form 1: Admin Authentication (`adminAuthForm`)

**Modal:** `#adminAuthModal`  
**Action:** None (handled by JS)  
**Method:** None  

| # | Field ID | Tag | Type | Name | Required | Placeholder | Attributes |
|---|---|---|---|---|---|---|---|
| 1 | `adminAuthNameInput` | INPUT | text | — | No | "e.g. Ramesh Chandra (Desk Lead)" | — |
| 2 | `adminAuthEmailInput` | INPUT | text | — | No | "Enter email or username" | — |
| 3 | `adminAuthPasswordInput` | INPUT | password | — | No | "Enter password" | — |
| 4 | `adminAuthConfirmPasswordInput` | INPUT | password | — | No | "Confirm password" | — |
| 5 | `adminAuthSubmitBtn` | BUTTON | submit | — | — | — | Text: "Authorize & Open Workspace" |

**Validation (inferred):** Email format, password match, non-empty on submit  
**Notes:** Dual-purpose login/registration form; confirm password only shown in registration mode

---

### 2.2 Form 2: Admin Task Completion (`adminCompleteTaskForm`)

**Modal:** `#adminCompleteModal`  
**Action:** None (handled by JS)  
**Method:** None  

| # | Field ID | Tag | Type | Name | Required | Placeholder | Accept | Attributes |
|---|---|---|---|---|---|---|---|---|
| 1 | `adminCompleteAckInput` | INPUT | text | — | No | "e.g. RU/EXAM/2026/99812 or ACK-JHAR-5542" | — | — |
| 2 | `adminCompleteFileInput` | INPUT | file | — | No | — | `image/*,application/pdf` | — |
| 3 | `adminCompleteRemarksInput` | TEXTAREA | — | — | No | "e.g. Your exam form has been successfully filled and fee paid. Official slip is attached." | — | — |
| 4 | `adminCompleteNotifyWa` | INPUT | checkbox | — | No | — | — | — |
| 5 | (unnamed) | BUTTON | button | — | — | — | — | Text: "Cancel" |
| 6 | `adminCompleteSubmitBtn` | BUTTON | submit | — | — | — | — | Text: "✓ Complete Task & Archive ➔" |

**Validation (inferred):** Acknowledgment number format, file type/size, remarks length  
**Notes:** Official government acknowledgment number (e.g., from portal submission receipt)

---

### 2.3 Form 3: Operator Authentication (`agentAuthForm`)

**Modal:** `#agentAuthModal`  
**Action:** None (handled by JS)  
**Method:** None  

| # | Field ID | Tag | Type | Name | Required | Placeholder | Attributes |
|---|---|---|---|---|---|---|---|
| 1 | `agentLoginEmailInput` | INPUT | text | — | No | "e.g. operator@easyformapply.com or Name" | — |
| 2 | `agentPasscodeInput` | INPUT | password | — | No | "Enter password" | — |
| 3 | `agentSignupNameInput` | INPUT | text | — | No | "e.g. Ramesh Kumar" | — |
| 4 | `agentSignupEmailInput` | INPUT | email | — | No | "e.g. ramesh.operator@gmail.com" | — |
| 5 | `agentSignupPhoneInput` | INPUT | tel | — | No | "e.g. 9296975194" | `maxlength="10"` |
| 6 | `agentSignupRoleInput` | SELECT | — | — | No | — | Options not enumerated |
| 7 | `agentSignupPinInput` | INPUT | password | — | No | "Enter password (min. 6 characters)" | — |
| 8 | `agentSignupPinConfirmInput` | INPUT | password | — | No | "Confirm password" | — |
| 9 | `agentAuthSubmitBtn` | BUTTON | submit | — | — | — | Text: "Enter Operator Workspace ➜" |

**Validation (inferred):** Email format, phone 10 digits, password min 6 chars, password match  
**Notes:** Combined login/registration; role select for operator type

---

### 2.4 Form 4: Client Edit (Admin) — Unnamed Form

**Location:** Admin panel (observed in DOM)  
**Action:** None  
**Method:** None  

| # | Field ID | Tag | Type | Name | Required | Placeholder | Attributes |
|---|---|---|---|---|---|---|---|
| 1 | `editCandidateName` | INPUT | text | — | **Yes** | — | `required` |
| 2 | `editPhone` | INPUT | text | — | **Yes** | — | `required` |
| 3 | `editRequestType` | INPUT | text | — | **Yes** | "e.g. college form apply" | `required` |
| 4 | `editNotes` | TEXTAREA | — | — | No | "Notes for citizen or operator instructions..." | — |
| 5 | (unnamed) | BUTTON | button | — | — | — | Text: "Cancel" |
| 6 | (unnamed) | BUTTON | submit | — | — | — | Text: "Save Client Details" |

**Validation:** HTML5 `required` on 3 fields  
**Notes:** Admin edits citizen/application details

---

### 2.5 Form 5: Service Intake — General (`intakeForm`)

**Modal:** `#intakeModal`  
**Action:** None  
**Method:** None  
**Trigger:** "Start My Task" hero button, "Apply Now" on category hubs  

| # | Field ID | Tag | Type | Name | Required | Placeholder | Attributes |
|---|---|---|---|---|---|---|---|
| 1 | `intakeWorkSelect` | SELECT | — | — | No | — | Service category options |
| 2 | `intakeTaskDescription` | INPUT | text | — | **Yes** | "Or type your specific work here (जैसे: मुझे SSC GD फॉर्म भरवाना है)..." | `required` |
| 3 | `taskFileInput` | INPUT | file | — | No | — | `accept="image/*,application/pdf"` |
| 4 | `intakeApplicantName` | INPUT | text | — | **Yes** | "Enter your full name" | `required` |
| 5 | `intakeApplicantPhone` | INPUT | tel | — | **Yes** | "Enter 10-digit mobile number" | `required`, `maxlength="14"` |
| 6 | `intakeSubmitBtn` | BUTTON | submit | — | — | — | Text: "Register & Submit Application ➔" |

**Validation:** HTML5 `required` on 4 fields, tel input with maxlength  
**File accept:** Images and PDF only  
**Notes:** Bilingual placeholder (Hindi + English)

---

### 2.6 Form 6: Service Management (Admin) (`adminServiceForm`)

**Modal:** Admin panel  
**Action:** None  
**Method:** None  

| # | Field ID | Tag | Type | Name | Required | Placeholder | Attributes |
|---|---|---|---|---|---|---|---|
| 1 | `editServiceId` | INPUT | hidden | — | No | — | — |
| 2 | `editServiceName` | INPUT | text | — | **Yes** | "e.g. PAN Card Application (New & Correction)" | `required` |
| 3 | `editServiceIcon` | INPUT | text | — | No | "e.g. 💳, 🪪, 🌾" | — |
| 4 | `editServiceHindi` | INPUT | text | — | No | "e.g. नया पैन कार्ड एवं नाम/पता सुधार" | — |
| 5 | `editServiceCategory` | SELECT | — | — | **Yes** | — | Category options, `required` |
| 6 | `editServiceRate` | INPUT | number | — | **Yes** | "80" | `required`, `min="10"`, `max="50000"` |
| 7 | `editServiceRange` | INPUT | text | — | No | "e.g. ₹50 - ₹100" | — |
| 8 | `editServiceChecklistKey` | SELECT | — | — | No | — | Checklist template options |
| 9 | `editServiceDescription` | TEXTAREA | — | — | No | "Brief details about what the cyber desk handles..." | — |
| 10 | `editServiceActive` | INPUT | checkbox | — | No | — | — |
| 11 | `editServicePopular` | INPUT | checkbox | — | No | — | — |
| 12 | (unnamed) | BUTTON | button | — | — | — | Text: "Cancel" |
| 13 | `adminSaveServiceBtn` | BUTTON | submit | — | — | — | Text: "Save Service & Update Website" |

**Validation:** HTML5 `required` on 3 fields, number min/max on rate  
**Notes:** Full service catalog CRUD; rate in rupees (₹10–₹50,000)

---

### 2.7 Form 7: Service-Specific Intake (`siIntakeForm`)

**Modals:** `#siIntakeModal` (service-specific), `#customIntakeModal` (custom task)  
**Action:** None  
**Method:** None  
**Trigger:** Individual service guide "Start Application Form (₹XX)" button, Custom task "Upload Documents & Go"

| # | Field ID | Tag | Type | Name | Required | Placeholder | Attributes |
|---|---|---|---|---|---|---|---|
| 1 | `siTaskDescription` | INPUT | text | — | **Yes** | "e.g. SSC CGL 2026 Online Form / CUET UG Application" | `required` |
| 2 | `siFileInput` | INPUT | file | — | No | — | `accept="image/*,application/pdf"` |
| 3 | `siApplicantName` | INPUT | text | — | **Yes** | "Enter your full name" | `required` |
| 4 | `siApplicantPhone` | INPUT | tel | — | **Yes** | "Enter 10-digit mobile number" | `required`, `maxlength="14"` |
| 5 | `siSubmitBtn` | BUTTON | submit | — | — | — | Text: "Register & Submit Application ➔" |

**Validation:** HTML5 `required` on 3 fields, tel input with maxlength  
**File accept:** Images and PDF only  
**Notes:** Used for both specific service applications and custom tasks

---

## 3. Additional Public Forms (Non-Modal)

### 3.1 Homepage Quick Track
**Location:** Hero section, `#homepageQuickTrackInput`  
**Field:** Single text input, placeholder "e.g. TDP-XXXX-XXXX"  
**Action:** Enter key → `handleHomepageQuickTrack()` → opens tracking modal with code  
**Validation:** Non-empty check in `handleHomepageQuickTrack()`

### 3.2 Service Search / Filter Inputs
| Input ID | Location | Purpose | Event Handler |
|---|---|---|---|
| `serviceSearchInput` | Homepage services section | Search 46+ services | `handleServiceFilterChange()` on input |
| `serviceFilterInput` | Category hub pages | Search any service/rate | `handleWorkReqFilterChange()` on input |
| `customTaskInput` | Homepage custom task section | Describe custom work | `handleCustomIntake()` on button click |
| `trackIdInput` | Tracking modal | Enter tracking code | `performOrderLookup()` on button click |
| `homepageQuickTrackInput` | Hero quick track | Quick tracking code entry | Enter key → `handleHomepageQuickTrack()` |
| `workReqSearchInput` | Operator/admin panel | Search requests by ID/name/mobile | `handleWorkReqFilterChange()` |

### 3.3 Contact Form (`/contact/`)
**Location:** `/contact/` page  
**Fields:**

| Field | Type | Required | Options/Placeholder |
|---|---|---|---|
| Your Full Name | text | Yes | — |
| WhatsApp / Mobile Number | text | Yes | — |
| Email Address | email | Yes | — |
| Service or Topic | select | Yes | 6 options: Competitive Exam, College Admission, Scholarship, Govt Certificate/Passport, Application Status/Correction, General Inquiry |
| How Can We Assist You? | textarea | Yes | — |
| **Submit** | button | — | "Send Message to Desk ✉️" |

---

## 4. Tracking Code Format & Validation

### Format
- **Pattern:** `TDP-XXXX-XXXX` (3 chars prefix, hyphen, 4 chars, hyphen, 4 chars)
- **Character set:** Alphanumeric (A-Z, 0-9), uppercase
- **Examples:** `TDP-K9X7-2M4P`, `TDP-XXXX-XXXX` (placeholder)

### Normalization Function (from app.js)
```javascript
function normalizeTrackingCode(raw) {
  return (raw || '').trim().toUpperCase().replace(/[^A-Z0-9]/g, '');
}
```

### Validation Points
1. **Homepage quick track:** Non-empty check → `showToast()` if empty
2. **Tracking modal:** Non-empty check → `showToast()` if empty
3. **Lookup:** Normalized → local task search → Firestore fallback
4. **Data deletion:** Tracking code + mobile number → purge request

---

## 5. File Upload Specifications

### Accepted Types (all file inputs)
```html
accept="image/*,application/pdf"
```

### Upload Endpoints (Static Analysis)
| Endpoint | Method | Purpose | Called From |
|---|---|---|---|
| `/api/upload` | POST (multipart) | Upload citizen documents, returns file IDs | `uploadFiles()` in service-intake.js / app.js |
| `/api/tasks` | POST (JSON) | Create task with file IDs | `createTask()` after upload |
| `/api/cashfree/create-order` | POST | Create payment order | `createCashfreeOrder()` |
| `/api/cashfree/verify-order` | POST | Verify payment callback | `verifyCashfreePayment()` |

### File Handling Flow (Inferred)
1. User selects files in intake modal
2. On submit: `uploadFiles()` → POST `/api/upload` per file
3. Server returns file IDs (array)
4. `createTask()` → POST `/api/tasks` with task data + file IDs
5. Task created with tracking code (TDP-XXXX-XXXX)
6. Receipt modal shown with tracking code
7. Files stored in encrypted temporary vault (per Privacy Policy)
8. Auto-deletion after WhatsApp receipt delivery (Digital Shredder Protocol)

### Constraints (Inferred)
- Max file size: Not specified in DOM (likely server-enforced)
- Max files per submission: Not specified
- Allowed: JPEG, PNG, PDF (per `accept` attribute)
- Not allowed: Executables, archives, other formats

---

## 6. Validation Patterns Summary

### Client-Side (HTML5 + JS)
| Field Type | Validation |
|---|---|
| Required text | `required` attribute + JS non-empty check |
| Email | `type="email"` + JS format check |
| Tel (mobile) | `type="tel"`, `maxlength="14"` / `"10"`, JS 10-digit check |
| Password | `type="password"`, `minlength="6"` (signup), JS match check |
| File | `accept="image/*,application/pdf"`, JS type/size check (inferred) |
| Tracking code | JS `normalizeTrackingCode()` + non-empty |
| Acknowledgment number | JS format check (inferred: alphanumeric with hyphens) |
| Number (rate) | `type="number"`, `min="10"`, `max="50000"` |

### Server-Side (Inferred from Static JS)
- Task creation: Required fields, valid file IDs, valid tracking code format
- Payment: Cashfree webhook verification, order ID matching
- Admin completion: Valid acknowledgment number, file present, task exists
- Data deletion: Valid tracking code + mobile match, task ownership

---

## 7. Error & Success States (Observed/Inferred)

### Toast Notifications (`showToast()`)
| Trigger | Message | Type |
|---|---|---|
| Empty tracking input | "Please enter an Order Tracking Code (e.g. TDP-XXXX-XXXX)" | Error |
| Tracking not found | `No application found for "${rawCode}"` | Error |
| Empty quick track | "Please enter your unique Order / Tracking Code" | Error |
| Empty custom task | (inferred similar) | Error |
| Copy to clipboard | `✓ Copied ${label}: "${text}"` | Success |
| Form submission success | (inferred) | Success |
| Payment verified | (inferred) | Success |

### Modal States
| Modal | Empty State | Loading | Success | Error |
|---|---|---|---|---|
| `#trackModal` | "Enter Tracking Code to View Status" prompt | `performOrderLookup()` in progress | `#trackResultBox` with task details, timeline, docs | "No Application Found" with entered code |
| `#receiptModal` | — | Task creation in progress | Tracking code display, "Track & Open" button | (inferred) |
| `#intakeModal` / `#siIntakeModal` | Form fields empty | Submission in progress | Opens `#receiptModal` | Toast error |
| `#adminCompleteModal` | Fields empty | Completion in progress | Task archived, citizen notified | Toast error |

---

## 8. Accessibility Attributes (Observed)

| Element | Attributes |
|---|---|
| Tracking input | `autocapitalize="characters"`, `autocomplete="off"`, `autocorrect="off"`, `spellcheck="false"`, `class="font-mono uppercase"` |
| File inputs | `accept="image/*,application/pdf"` |
| Required fields | `required` attribute (HTML5) |
| Tel inputs | `type="tel"`, `maxlength="14"` or `"10"` |
| Buttons | Descriptive text with icons (→, ✓, ➔) |
| Modal close | `✕` button with click handler |
| Select options | Native `<select>` with `<option>` children |

---

## 9. Bilingual Support (Hindi + English)

All primary action buttons and key labels include Hindi translations:
- "Apply Now / फॉर्म भरवाएं ➔"
- "Start My Task" / "Apply Now"
- "Track & Manage Docs ➔" / "Track & Open"
- "Upload Documents & Go"
- "Order PVC / डाउनलोड करवाएं ➔"
- "Apply for PAN / फॉर्म भरवाएं ➔"
- Placeholders: "Or type your specific work here (जैसे: मुझे SSC GD फॉर्म भरवाना है)..."

---

## 10. Confidence Matrix

| Specification | Confidence | Evidence |
|---|---|---|
| Form count (7 modal forms) | **Observed** | DOM enumeration via browser automation |
| Field IDs, types, attributes | **Observed** | DOM enumeration |
| Required fields (HTML5) | **Observed** | `required` attributes in DOM |
| Placeholders & labels | **Observed** | DOM attribute values |
| File accept types | **Observed** | `accept` attributes in DOM |
| Validation patterns (JS) | **Inferred** | Static JS analysis (app.js, service-intake.js) |
| Upload endpoints | **Observed (static)** | REA `analyze_web_bundle` candidates |
| Submission flow | **Inferred** | Static JS fetch calls, modal structure |
| Error/success messages | **Partial** | Toast calls in static JS, not-found state observed |
| Tracking code format | **Inferred** | Static JS `normalizeTrackingCode()`, placeholder text |
| Server-side validation | **Unknown** | Not tested |

---

## 11. Limitations

1. **No form submission tested:** Safety rules prohibit real data submission, CAPTCHA bypass
2. **Server validation unknown:** Only client-side HTML5/JS observed
3. **File size limits unknown:** Not in DOM; server-enforced
4. **Max files per submission unknown:** Not specified
5. **Admin/Operator forms not fully exercised:** Auth required; only DOM structure observed
6. **Payment form not observed:** Cashfree likely uses hosted fields/iframe
6. **CAPTCHA/bot protection unknown:** Not triggered in synthetic interaction
7. **Real tracking codes not observed:** Only synthetic test code used
8. **Multi-file upload handling unknown:** Single file input observed; multiple may be sequential
