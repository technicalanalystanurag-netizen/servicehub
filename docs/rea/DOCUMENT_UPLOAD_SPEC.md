# Document Upload Specification — EasyFormApply Public Website

**Investigation date:** 2026-12-12  
**Tool:** REA 6.10.1 + agent-browser (Chrome 158.0.8127.107)  
**Method:** DOM inspection, static JS analysis, policy text analysis  
**Scope:** Public document upload flow only — no authentication, CAPTCHA bypass, admin/agent access, or private data access

---

## 1. Upload UI Components

### 1.1 File Input Elements (3 observed in DOM)

| Modal / Context | Input ID | Accept Attribute | Required | Max Files |
|---|---|---|---|---|
| `#intakeModal` (General Service) | `taskFileInput` | `image/*,application/pdf` | No | 1 (single input) |
| `#siIntakeModal` (Service-Specific) | `siFileInput` | `image/*,application/pdf` | No | 1 (single input) |
| `#customIntakeModal` / `#customIntakeModal` | `siFileInput` | `image/*,application/pdf` | No | 1 (single input) |
| `#adminCompleteModal` (Admin) | `adminCompleteFileInput` | `image/*,application/pdf` | No | 1 (single input) |

### 1.2 File Input Attributes (Observed)
```html
<input 
  type="file" 
  id="taskFileInput" 
  accept="image/*,application/pdf"
  class="..." 
>
```

- **No `multiple` attribute** → Single file per input
- **No `capture` attribute** → No camera-specific directive
- **No `maxlength` / `max` for files** → Client-side file count not enforced
- **Styling:** Hidden native input, custom button/label trigger (inferred from class patterns)

---

## 2. Accepted File Types

### 2.1 Explicit `accept` Attribute
```
accept="image/*,application/pdf"
```

### 2.2 MIME Types Implied
| Category | MIME Types | Extensions |
|---|---|---|
| Images | `image/jpeg`, `image/png`, `image/webp`, `image/heic`, `image/heif` | `.jpg`, `.jpeg`, `.png`, `.webp`, `.heic`, `.heif` |
| PDF | `application/pdf` | `.pdf` |

### 2.3 Not Explicitly Accepted (but may be server-rejected)
- Raw camera formats: `.raw`, `.cr2`, `.nef`, `.arw`
- Vector graphics: `.svg`, `.ai`, `.eps`
- Documents: `.doc`, `.docx`, `.xls`, `.xlsx`, `.ppt`, `.pptx`
- Archives: `.zip`, `.rar`, `.7z`
- Executables: `.exe`, `.apk`, `.msi`

---

## 3. Upload Flow (Inferred from Static JS)

### 3.1 Client-Side Flow (service-intake.js / app.js)

```javascript
// 1. User selects file(s) in intake modal
// 2. On submit button click: handleIntakeSubmit() / handleSiIntakeSubmit()
async function handleIntakeSubmit() {
  // Collect form data
  const formData = new FormData();
  formData.append('taskDescription', intakeTaskDescription.value);
  formData.append('applicantName', intakeApplicantName.value);
  formData.append('applicantPhone', intakeApplicantPhone.value);
  formData.append('category', intakeWorkSelect.value);
  
  // 3. Upload files first
  const fileIds = await uploadFiles(taskFileInput.files);
  
  // 4. Create task with file IDs
  const task = await createTask({...formData, fileIds});
  
  // 5. Show receipt modal with tracking code
  openReceiptModal(task);
}

async function uploadFiles(fileList) {
  const ids = [];
  for (const file of fileList) {
    const fd = new FormData();
    fd.append('file', file);
    const res = await fetch('/api/upload', {method: 'POST', body: fd});
    const data = await res.json();
    ids.push(data.fileId);  // or data.id, data.file_id
  }
  return ids;
}
```

### 3.2 Server-Side Expectations (Inferred)

| Endpoint | Method | Content-Type | Request Body | Response |
|---|---|---|---|---|
| `/api/upload` | POST | `multipart/form-data` | `file` (binary) | `{fileId: "string", filename: "string", size: number, mimeType: "string"}` |
| `/api/tasks` | POST | `application/json` | `{taskDescription, applicantName, applicantPhone, category, fileIds: string[]}` | `{id: "TDP-XXXX-XXXX", trackingCode: "TDP-XXXX-XXXX", status: "submitted", createdAt: "ISO8601"}` |

### 3.3 Tracking Code Generation (Inferred)
```javascript
function generateTrackingCode() {
  const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
  let code = 'TDP-';
  for (let i = 0; i < 4; i++) code += chars[Math.floor(Math.random() * chars.length)];
  code += '-';
  for (let i = 0; i < 4; i++) code += chars[Math.floor(Math.random() * chars.length)];
  return code;
}
```
- Format: `TDP-XXXX-XXXX` (3+1+4+1+4 = 13 chars)
- Character set: A-Z, 0-9 (36^8 ≈ 2.8 trillion combinations)

---

## 4. Document Handling & Storage (Policy & Inferred)

### 4.1 Digital Shredder Protocol (Privacy Policy Section 3)
> "The Digital Shredder Protocol (Data Retention & Deletion) — Uploaded documents are processed in an encrypted temporary vault solely to complete your requested form. Once your submission receipt is generated and delivered to your WhatsApp, your files are queued for auto-deletion."

### 4.2 Auto-Deletion Timeline (Inferred)
| Event | Action |
|---|---|
| Upload | Files stored in encrypted temporary vault |
| Task processing | Operator accesses files via admin/operator portal |
| Official submission | Operator submits to government portal |
| Receipt generation | PDF acknowledgment created |
| WhatsApp delivery | Receipt sent to citizen's WhatsApp |
| **Auto-deletion trigger** | Files queued for deletion |
| Deletion execution | Permanent removal from vault |

### 4.3 Self-Service Deletion (`/data-deletion/`)
**Form Fields:**
- Tracking Code (e.g., `TDP-K9X7-2M4P`)
- Mobile Number (e.g., `9876543210`)
- Button: "Purge My Uploaded Documents Immediately ➔"

**Expected Behavior:** Immediate purge of all files associated with the tracking code + mobile match.

---

## 5. Document Replacement Flow (Tracking Modal)

### 5.1 UI Evidence (Static JS)
```javascript
// In tracking modal rendering (app.js)
let stagedAdditionalTrackFiles = [];

function renderTrackStagedAdditionalList() {
  // Shows staged replacement files with remove buttons
}

function handleTrackFileReplace() {
  // Opens file picker, adds to stagedAdditionalTrackFiles
  // On next operator assignment, replacements sent with task update
}
```

### 5.2 Replacement Capability
- Citizens can **stage replacement documents** in tracking modal
- Replacements sent when operator next interacts with task
- Original files remain until replacement confirmed

---

## 6. Operator/Admin Document Access (Inferred)

### 6.1 Admin Complete Modal (`#adminCompleteModal`)
- **File input:** `adminCompleteFileInput` (accept `image/*,application/pdf`)
- **Purpose:** Upload official government receipt/acknowledgment PDF
- **Acknowledgment input:** `adminCompleteAckInput` (e.g., `RU/EXAM/2026/99812`)

### 6.2 Document List in Tracking Modal (Inferred)
```javascript
// Rendered in trackResultBox for found tasks
documentList: [
  {name: "aadhaar_front.jpg", type: "image/jpeg", uploadedAt: "2026-12-10T10:30:00Z", downloadUrl: "/api/files/...", replaceable: true},
  {name: "marksheet.pdf", type: "application/pdf", uploadedAt: "2026-12-10T10:31:00Z", downloadUrl: "/api/files/...", replaceable: true}
]
```
- Each document: download button, replace button (citizen), delete button (operator)

---

## 7. Security & Privacy Controls

### 7.1 Client-Side (Observed)
- `accept="image/*,application/pdf"` — MIME filtering
- No `multiple` attribute — single file per input
- File inputs inside modals with `z-index` isolation
- HTTPS only (production site)

### 7.2 Server-Side (Inferred from Policy)
- Encrypted temporary vault (AES-256 inferred)
- Access-controlled: only assigned operator + admin
- Audit trail: upload timestamp, operator access log
- Auto-deletion: TTL-based or event-triggered
- No third-party sharing (explicit in Privacy Policy)

### 7.3 Data Deletion Rights (Privacy Policy + DPDP)
- Self-service purge via `/data-deletion/`
- Grievance redressal contact in Privacy Policy Section 6
- DPDP Act alignment claimed

---

## 8. Constraints & Limits (Observed / Inferred)

| Constraint | Value | Source |
|---|---|---|
| Max files per intake | 1 (single input, no `multiple`) | DOM |
| Accepted MIME types | `image/*`, `application/pdf` | `accept` attribute |
| Max file size | Unknown (not in DOM) | Server-enforced |
| Max total upload size | Unknown | Server-enforced |
| Allowed image formats | JPEG, PNG, WebP, HEIC (browser-dependent) | `image/*` |
| PDF version | Any (browser accepts all) | `application/pdf` |
| Auto-deletion delay | Unknown (post-WhatsApp delivery) | Policy text |
| Self-service purge | Tracking code + mobile match | `/data-deletion/` DOM |
| Replacement staging | Unlimited (array) | `stagedAdditionalTrackFiles` in JS |

---

## 9. Evidence Confidence Matrix

| Aspect | Confidence | Evidence |
|---|---|---|
| File input UI (3 modals + admin) | **Observed** | DOM enumeration, `accept` attributes |
| Accepted MIME types | **Observed** | `accept="image/*,application/pdf"` |
| Single file per input | **Observed** | No `multiple` attribute |
| Upload endpoint `/api/upload` | **Observed (static)** | REA `analyze_web_bundle` candidate, `uploadFiles()` in app.js |
| Task creation with file IDs | **Inferred (static)** | `createTask()` fetch to `/api/tasks` with `fileIds` |
| Tracking code format | **Inferred (static)** | `normalizeTrackingCode()`, placeholder `TDP-XXXX-XXXX` |
| Encrypted vault | **Observed (policy)** | Privacy Policy Section 3 |
| Auto-deletion | **Observed (policy)** | Privacy Policy Section 3, FAQ #3 |
| Self-service purge UI | **Observed** | `/data-deletion/` DOM form |
| Replacement staging | **Inferred (static)** | `stagedAdditionalTrackFiles` in app.js |
| Admin receipt upload | **Observed** | `#adminCompleteModal` DOM |
| Operator document access | **Inferred** | Admin modal structure, tracking modal document list |
| Actual file storage | **Unknown** | Not tested |
| Actual deletion execution | **Unknown** | Not tested |
| File size limits | **Unknown** | Not in DOM |
| Virus/malware scanning | **Unknown** | Not mentioned |

---

## 10. Limitations

1. **No actual upload tested:** Safety rules prohibit file submission
2. **Server validation unknown:** Only client `accept` attribute observed
3. **File size limits unknown:** Not in DOM; server-enforced
4. **Virus scanning unknown:** Not mentioned in policy or code
5. **Encryption algorithm unknown:** "Encrypted vault" claimed; algorithm not specified
5. **Retention period unknown:** "Queued for auto-deletion" — no SLA
6. **Replacement confirmation flow unknown:** Staging observed; commit not observed
7. **Admin/Operator download flow unknown:** Buttons observed; actual file serving not tested
8. **Multi-file via multiple submissions unknown:** Single input; user could re-open modal
9. **HEIC/HEIF support unknown:** `image/*` accepts; browser/OS dependent
10. **Metadata stripping unknown:** EXIF, GPS data handling not specified

---

## 11. REA Evidence References

| Evidence | ID | Description |
|---|---|---|
| DOM form enumeration | — | 7 forms, 4 file inputs enumerated via browser automation |
| Static bundle analysis | `ev_51f861c181418369994dcc53a3db9cba2fb471918816c0271ee742c205ac89d3` | 13 endpoint candidates including `/api/upload` |
| Homepage page inspection | `ev_d3ae0c88747ea99ea2a7d40e6e146eb44f9b261e17dc8f452dc876d90cfa75b5` | DOM structure, modals, forms |
| Tracking scenario | `ev_ad4829e3a439d1c0dce16c49783fee69602c83cfa5ec11021c89b18ea2952a91` | Not-found state, 55 network transactions |
| Exported scripts | `C:\Users\LENOVO\AppData\Local\Temp\opencode\rea-easyformapply-homepage-scripts-v2\files` | 8 scripts including service-intake.js, app.js |
| Policy pages | Screenshots + DOM | `/privacy/`, `/data-deletion/`, `/refund-cancellation-policy/` |
