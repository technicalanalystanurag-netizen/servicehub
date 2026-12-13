# Order Tracking Specification — EasyFormApply Public Website

**Investigation date:** 2026-12-12  
**Tool:** REA 6.10.1 + agent-browser (Chrome 158.0.8127.107)  
**Method:** DOM inspection, REA `capture_browser_scenario`, static JS analysis, browser automation  
**Scope:** Public tracking flow only — no authentication, CAPTCHA bypass, admin/agent access, or private data access

---

## 1. Tracking Code Format

### 1.1 Pattern
```
TDP-XXXX-XXXX
```
- **Prefix:** `TDP-` (fixed, 4 chars)
- **Segment 1:** 4 alphanumeric chars (A-Z, 0-9)
- **Separator:** `-` (hyphen)
- **Segment 2:** 4 alphanumeric chars (A-Z, 0-9)
- **Total length:** 13 characters

### 1.2 Character Set
- Uppercase letters: A-Z (26)
- Digits: 0-9 (10)
- **Total:** 36 characters per position
- **Combinations:** 36^8 ≈ 2.8 trillion

### 1.3 Examples
| Source | Code |
|---|---|
| Placeholder (homepage quick track) | `e.g. TDP-XXXX-XXXX` |
| Placeholder (tracking modal) | `Enter Tracking Code (e.g. TDP-XXXX-XXXX)` |
| Placeholder (data deletion) | `e.g. TDP-K9X7-2M4P` |
| Receipt modal display | `receiptIdDisplay` (dynamic) |
| Synthetic test (REA scenario) | `REA-NO-SUCH-ORDER-20261212` (invalid format, triggered not-found) |

### 1.4 Normalization Function (from app.js)
```javascript
function normalizeTrackingCode(raw) {
  return (raw || '').trim().toUpperCase().replace(/[^A-Z0-9]/g, '');
}
```
- Trims whitespace
- Uppercases
- Removes non-alphanumeric (hyphens, spaces)
- **Input:** `tdp-k9x7-2m4p` → **Output:** `TDPK9X72M4P`
- **Lookup:** Compares against normalized stored codes

---

## 2. Tracking Entry Points (3 Observed)

### 2.1 Homepage Quick Track (Hero)
```html
<input 
  type="text" 
  id="homepageQuickTrackInput" 
  placeholder="e.g. TDP-XXXX-XXXX" 
  class="w-full md:w-64 bg-[#FAF5EA] border-2 border-ink rounded-xl px-3 py-2 text-sm font-mono uppercase font-bold text-ink focus:outline-none focus:ring-2 focus:ring-forest shadow-inner tracking-wider text-center sm:text-left"
  onkeydown="if(event.key==='Enter') handleHomepageQuickTrack()"
>
<button onclick="handleHomepageQuickTrack()">Track & Manage Docs ➔</button>
```
- **Trigger:** Enter key or button click
- **Handler:** `handleHomepageQuickTrack()` → reads input → `openTrackModalWithCode(code)`

### 2.2 Homepage "🔍 Track Order" Button
```html
<button onclick="openTrackModal()">🔍 Track Order</button>
```
- **Trigger:** Click
- **Handler:** `openTrackModal()` → opens empty modal → user enters code → `performOrderLookup()`

### 2.3 Receipt Modal "Track & Open"
```javascript
function trackNewlySubmittedOrder() {
  const idDisplay = document.getElementById('receiptIdDisplay');
  const code = idDisplay ? idDisplay.textContent.trim() : '';
  closeReceiptModal();
  if (code) {
    openTrackModalWithCode(code);
  } else {
    openTrackModal();
  }
}
```
- **Trigger:** Button in receipt modal after successful submission
- **Behavior:** Closes receipt, opens tracking modal with code pre-filled, auto-lookup

---

## 3. Tracking Modal (`#trackModal`)

### 3.1 Structure (DOM)
```html
<div id="trackModal" class="fixed inset-0 z-50 hidden">
  <div class="fixed inset-0 bg-black/50 backdrop-blur-sm"></div>
  <div class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full max-w-md mx-4 bg-white rounded-2xl p-6 z-50">
    <button class="absolute top-4 right-4 text-ink-muted hover:text-ink">✕</button>
    <h3 class="font-caveat text-2xl font-bold text-ink mb-4">Track & Manage Application</h3>
    <p class="font-hand text-sm text-ink-muted mb-4">Enter your unique code to track status, view operator notes, change/replace documents, or upload missing paperwork.</p>
    
    <input 
      type="text" 
      id="trackIdInput" 
      placeholder="Enter Tracking Code (e.g. TDP-XXXX-XXXX)" 
      class="w-full sm:flex-1 bg-[#FFFDF9] border-2 border-ink rounded-xl px-3 py-2 text-base font-mono uppercase focus:outline-none focus:ring-2 focus:ring-forest text-ink shadow-inner font-bold tracking-wider text-center sm:text-left"
      autocapitalize="characters" 
      autocomplete="off" 
      autocorrect="off" 
      spellcheck="false"
    >
    <button onclick="performOrderLookup()" class="w-full bg-forest text-white px-4 py-3 rounded-xl font-bold mt-4 hover:bg-forest-dark transition-colors">
      Track & Open
    </button>
    
    <!-- Empty State -->
    <div id="trackEmptyStatePrompt" class="hidden text-center py-8">
      <span class="text-4xl block mb-2">📋</span>
      <h4 class="font-caveat text-2xl font-bold text-ink">Enter Tracking Code to View Status</h4>
      <p class="font-hand text-sm text-ink-muted max-w-sm mx-auto">Please enter your unique Application / Tracking Code in the box above and click <b>Track &amp; Open</b>.</p>
    </div>
    
    <!-- Result Box -->
    <div id="trackResultBox" class="hidden">
      <!-- Rendered by performOrderLookup() on success -->
    </div>
  </div>
</div>
```

### 3.2 Input Attributes (Observed)
| Attribute | Value |
|---|---|
| `id` | `trackIdInput` |
| `type` | `text` |
| `placeholder` | `Enter Tracking Code (e.g. TDP-XXXX-XXXX)` |
| `autocapitalize` | `characters` |
| `autocomplete` | `off` |
| `autocorrect` | `off` |
| `spellcheck` | `false` |
| `class` | Includes `font-mono uppercase` for visual formatting |

---

## 4. Lookup Flow (`performOrderLookup()`)

### 4.1 Static JS Implementation (app.js lines ~11841–11950)
```javascript
async function performOrderLookup() {
  const inputEl = document.getElementById('trackIdInput');
  const rawCode = inputEl ? inputEl.value.trim() : '';
  const resBox = document.getElementById('trackResultBox');
  const emptyPrompt = document.getElementById('trackEmptyStatePrompt');

  // 1. Empty check
  if (!rawCode) {
    showToast("Please enter an Order Tracking Code (e.g. TDP-XXXX-XXXX)");
    if (resBox) resBox.classList.add('hidden');
    if (emptyPrompt) {
      emptyPrompt.classList.remove('hidden');
      emptyPrompt.innerHTML = `...`; // "Enter Tracking Code to View Status" prompt
    }
    if (inputEl) inputEl.focus();
    return;
  }

  // 2. Normalize
  const normSearch = normalizeTrackingCode(rawCode);

  // 3. Local task search (localStorage / IndexedDB)
  const tasks = getTasks();  // Returns array of task objects
  let task = tasks.find(t => normalizeTrackingCode(t.id) === normSearch);

  // 4. Backward compatibility: substring match
  if (!task) {
    task = tasks.find(t => t.id && normalizeTrackingCode(t.id).includes(normSearch));
  }

  // 5. Firestore live lookup (if Firebase initialized)
  if (!task && fbDb) {
    try {
      const docSnap = await fbDb.collection('tasks').doc(normSearch).get();
      if (docSnap.exists) {
        task = { id: docSnap.id, ...docSnap.data() };
      }
    } catch (e) {}
  }

  // 6. Not found: Show friendly alert, DO NOT create fake task
  if (!task) {
    currentTrackedTask = null;
    if (resBox) resBox.classList.add('hidden');
    if (emptyPrompt) {
      emptyPrompt.classList.remove('hidden');
      emptyPrompt.innerHTML = `
        <span class="text-4xl block mb-2">🔍</span>
        <h4 class="font-caveat text-2xl font-bold text-terracotta">No Application Found</h4>
        <p class="font-hand text-sm text-ink-muted max-w-sm mx-auto">No registered application found matching "<b>${escapeHtml(rawCode)}</b>". Please check your tracking code and try again.</p>
      `;
    }
    showToast(`No application found for "${rawCode}"`);
    return;
  }

  // 7. Found: Render result box
  if (emptyPrompt) emptyPrompt.classList.add('hidden');
  if (resBox) resBox.classList.remove('hidden');

  currentTrackedTask = task;
  stagedAdditionalTrackFiles = [];
  renderTrackStagedAdditionalList();

  // Populate result UI elements...
}
```

### 4.2 Lookup Priority Order
1. **Exact match** (normalized) in local tasks
2. **Substring match** (normalized) in local tasks — backward compatibility
3. **Firestore exact match** by document ID (normalized code)
4. **Not found** → Friendly error, no fake task creation

### 4.3 Data Sources
| Source | Type | Scope | Freshness |
|---|---|---|---|
| `getTasks()` | Local (localStorage/IndexedDB) | Current browser session + persisted | Immediate |
| `fbDb.collection('tasks').doc()` | Cloud Firestore | All tasks (cross-device) | Real-time |

---

## 5. Result Rendering (Found State)

### 5.1 UI Elements Populated (from static JS)
```javascript
const titleEl = document.getElementById('trackResultTitle');
const codeEl = document.getElementById('trackResultCode');
const badgeEl = document.getElementById('trackResultBadge');
const notesEl = document.getElementById('trackResultNotes');
const step2 = document.getElementById('trackTimelineStep2');
const step3 = document.getElementById('trackTimelineStep3');
const instBox = document.getElementById('trackOperatorInstructionBox');
const instText = document.getElementById('trackOperatorInstructionText');

if (titleEl) titleEl.textContent = `${task.requestType || task.taskName} - ${task.applicant}`;
if (codeEl) codeEl.textContent = task.id;
```

### 5.2 Status Badge & Timeline (Inferred)
| Status Value | Badge Text | Timeline Steps |
|---|---|---|
| `submitted` | "Submitted" | Step 1: ✓ Submitted, Step 2: ⏳ Awaiting Operator, Step 3: ⏳ Processing, Step 4: ⏳ Completed |
| `operator_assigned` | "Operator Assigned" | Step 1: ✓ Submitted, Step 2: ✓ Operator Assigned, Step 3: ⏳ Processing, Step 4: ⏳ Completed |
| `processing` | "Processing" | Step 1: ✓ Submitted, Step 2: ✓ Operator Assigned, Step 3: ✓ Processing, Step 4: ⏳ Completed |
| `completed` | "Completed ✓" | All steps ✓, shows receipt download/print |

### 5.3 Additional Result Sections (Inferred from DOM structure)
- **Operator Instructions Box:** `trackOperatorInstructionText` — operator notes for citizen
- **Document List:** Download, Replace, Delete buttons per document
- **Staged Replacements:** `renderTrackStagedAdditionalList()` — citizen-staged replacement files
- **Actions:** "Download Receipt", "Print Slip", "Go to Top"

---

## 6. Error States (Observed + Inferred)

### 6.1 Empty Input
```
Trigger: performOrderLookup() with empty trackIdInput
Toast: "Please enter an Order Tracking Code (e.g. TDP-XXXX-XXXX)"
UI: Shows trackEmptyStatePrompt ("Enter Tracking Code to View Status")
Focus: Returns to trackIdInput
```

### 6.2 Not Found (Observed via REA Scenario + Browser Automation)
```
Test Code: "REA-NO-SUCH-ORDER-20261212"
Toast: "No application found for "REA-NO-SUCH-ORDER-20261212""
UI: 
  - trackEmptyStatePrompt visible
  - Icon: 🔍
  - Heading: "No Application Found" (terracotta color)
  - Message: 'No registered application found matching "REA-NO-SUCH-ORDER-20261212". Please check your tracking code and try again.'
  - trackResultBox hidden
```

**Evidence:** REA `capture_browser_scenario` (ev_ad4829e3...) + browser automation screenshot `tracking-not-found.png`

### 6.3 Firestore Error (Inferred)
- Silent `catch (e) {}` — falls back to local-only result
- No user-facing error for Firestore unavailability

---

## 7. Document Management in Tracking Modal

### 7.1 Document List (Inferred from Static JS)
```javascript
// Each document rendered with:
{
  name: "aadhaar_front.jpg",
  type: "image/jpeg",
  uploadedAt: "2026-12-10T10:30:00Z",
  downloadUrl: "/api/files/...",
  replaceable: true
}
```

### 7.2 Actions per Document
| Action | Button | Handler | Notes |
|---|---|---|---|
| Download | "Download" | Direct link to `/api/files/{fileId}` | Opens in new tab |
| Replace | "Replace" | Opens file picker → adds to `stagedAdditionalTrackFiles` | Staged for next operator sync |
| Delete | "Delete" | (Operator only) | Removes from task |

### 7.3 Staged Replacements
```javascript
let stagedAdditionalTrackFiles = [];

function renderTrackStagedAdditionalList() {
  // Renders staged files with remove buttons
  // Sent to operator on next task update
}
```

---

## 8. Receipt & Completion Flow

### 8.1 Receipt Modal (`#receiptModal`)
- **Triggered by:** Successful task creation (`openReceiptModal(task)`)
- **Displays:** Tracking code in `receiptIdDisplay`
- **Actions:** "Track & Open" → `trackNewlySubmittedOrder()`

### 8.2 Completion States (Inferred)
| Status | Citizen View | Operator Action |
|---|---|---|
| `submitted` | "Submitted — Awaiting Operator Assignment" | — |
| `operator_assigned` | "Operator Assigned — [Operator Name]" | Operator accepts task |
| `processing` | "Processing — Form being filled on official portal" | Operator fills/submits |
| `completed` | "Completed ✓ — Receipt delivered to WhatsApp" | Operator uploads official receipt via `#adminCompleteModal` |

### 8.3 Official Receipt Upload (Admin)
```html
<!-- #adminCompleteModal -->
<input id="adminCompleteAckInput" placeholder="e.g. RU/EXAM/2026/99812 or ACK-JHAR-5542">
<input type="file" id="adminCompleteFileInput" accept="image/*,application/pdf">
<textarea id="adminCompleteRemarksInput" placeholder="e.g. Your exam form has been successfully filled and fee paid. Official slip is attached.">
<input type="checkbox" id="adminCompleteNotifyWa"> Notify via WhatsApp
<button>✓ Complete Task & Archive ➔</button>
```

---

## 9. Evidence Confidence Matrix

| Aspect | Confidence | Evidence |
|---|---|---|
| Tracking code format (`TDP-XXXX-XXXX`) | **Observed** | Placeholders in 3 locations, static JS normalization |
| 3 entry points (hero, button, receipt) | **Observed** | DOM inspection, static JS handlers |
| Modal structure (`#trackModal`) | **Observed** | DOM snapshot, browser automation |
| Input attributes (`trackIdInput`) | **Observed** | DOM attributes enumerated |
| Normalization function | **Observed (static)** | `normalizeTrackingCode()` in app.js |
| Lookup priority (local → substring → Firestore) | **Observed (static)** | `performOrderLookup()` in app.js |
| Not-found state UI | **Observed** | REA scenario + browser automation + screenshot |
| Empty input toast | **Observed (static)** | `showToast()` call in app.js |
| Found state rendering | **Inferred (static)** | DOM element IDs referenced in app.js |
| Status badge/timeline | **Inferred (static)** | Status values referenced, badge/text elements |
| Document list & actions | **Inferred (static)** | `stagedAdditionalTrackFiles`, `renderTrackStagedAdditionalList()` |
| Receipt modal flow | **Inferred (static)** | `openReceiptModal()`, `trackNewlySubmittedOrder()` |
| Admin completion flow | **Observed (DOM)** | `#adminCompleteModal` structure |
| Firestore integration | **Observed (static)** | `fbDb.collection('tasks').doc()` in app.js |
| Local task storage (`getTasks()`) | **Inferred (static)** | Referenced in `performOrderLookup()` |
| Auto-deletion trigger | **Observed (policy)** | Privacy Policy Section 3 |
| Actual tracking with real code | **Unknown** | Not tested (safety) |
| Cross-device sync | **Inferred** | Firestore fallback in lookup |
| Real-time status updates | **Unknown** | Not observed |

---

## 10. Limitations

1. **No real tracking code tested:** Only synthetic `REA-NO-SUCH-ORDER-20261212` (invalid format)
2. **Found state not observed:** Only not-found state captured via REA scenario
3. **Firestore real-time behavior unknown:** Fallback only; primary path not exercised
4. **Status transition timing unknown:** No observed transitions between submitted → assigned → processing → completed
5. **Operator assignment mechanism unknown:** How tasks route to operators
5. **Receipt PDF generation unknown:** Client-side or server-side?
6. **WhatsApp delivery mechanism unknown:** Direct API or manual?
7. **Document download URLs unknown:** `/api/files/...` pattern inferred
8. **Replace/Delete confirmation flows unknown:** Buttons observed; handlers not traced
9. **Mobile number validation in data deletion unknown:** Format enforcement not observed
10. **Rate limiting on lookup unknown:** Not tested

---

## 11. REA Evidence References

| Evidence | ID | Description |
|---|---|---|
| DOM page inspection | `ev_d3ae0c88747ea99ea2a7d40e6e146eb44f9b261e17dc8f452dc876d90cfa75b5` | Homepage with tracking modal structure |
| Browser scenario (not-found) | `ev_ad4829e3a439d1c0dce16c49783fee69602c83cfa5ec11021c89b18ea2952a91` | Synthetic code → not-found state, 55 transactions |
| Static bundle analysis | `ev_51f861c181418369994dcc53a3db9cba2fb471918816c0271ee742c205ac89d3` | `performOrderLookup()`, `normalizeTrackingCode()`, Firestore calls |
| Browser automation | — | Filled `homepageQuickTrackInput`, clicked "Track & Manage Docs ➔", waited for "No Application Found" |
| Screenshot | `tracking-not-found.png` | Visual confirmation of not-found state |
| Exported scripts | `C:\Users\LENOVO\AppData\Local\Temp\opencode\rea-easyformapply-homepage-scripts-v2\files` | service-intake.js, app.js with tracking logic |

---

## 12. Test Scenario (REA `capture_browser_scenario`)

### Scenario Definition
```json
{
  "browser": {
    "mode": "launch",
    "executable_path": "C:\\Users\\LENOVO\\.agent-browser\\browsers\\chrome-158.0.8127.107\\chrome.exe"
  },
  "start_url": {"url": "https://easyformapply.com/"},
  "actions": [
    {"step_id": "enter-synthetic-missing-code", "action": "fill", "timeout_ms": 15000, "locator": {"kind": "css", "selector": "#homepageQuickTrackInput"}, "value": {"source": "literal", "value": "REA-NO-SUCH-ORDER-20261212"}},
    {"step_id": "lookup-synthetic-missing-code", "action": "click", "timeout_ms": 15000, "locator": {"kind": "role", "role": "button", "name": "Track & Manage Docs ➔"}},
    {"step_id": "wait-for-tracking-modal", "action": "wait_for", "timeout_ms": 15000, "locator": {"kind": "css", "selector": "#trackEmptyStatePrompt"}, "state": "visible"},
    {"step_id": "allow-lookup-to-settle", "action": "wait_for_timeout", "duration_ms": 3000}
  ],
  "capture": {
    "after_each_step": [],
    "at_end": ["dom", "accessibility", "url", "screenshot"],
    "events": ["network"],
    "network": {"request_body": false, "response_body": true, "header_values": false}
  }
}
```

### Result Summary
- **Duration:** 19,089 ms
- **Steps:** 4 (all completed)
- **Network:** 55 transactions (6 Firestore Listen channel, 11 easyformapply.com, 15 fonts, 5 images, etc.)
- **Final State:** "No Application Found" visible in accessibility tree
- **Evidence ID:** `ev_ad4829e3a439d1c0dce16c49783fee69602c83cfa5ec11021c89b18ea2952a91`

---

## 13. Suggested Test Cases for ServiceHub Implementation

| Test Case | Input | Expected Result |
|---|---|---|
| Valid tracking code (format) | `TDP-A1B2-C3D4` | Normalizes to `TDPA1B2C3D4`, lookup executed |
| Valid tracking code (lowercase) | `tdp-a1b2-c3d4` | Normalizes to `TDPA1B2C3D4`, lookup executed |
| Tracking code with spaces | ` TDP-A1B2-C3D4 ` | Normalizes to `TDPA1B2C3D4`, lookup executed |
| Empty input | `` | Toast: "Please enter an Order Tracking Code..." |
| Non-existent code | `TDP-ZZZZ-ZZZZ` | "No Application Found" with code displayed |
| Substring match (backward compat) | `A1B2` | Matches `TDP-A1B2-C3D4` if exact fails |
| Real code from receipt | `receiptIdDisplay` value | Opens modal with code pre-filled, auto-lookup |
| Cross-device lookup | Code created on Device A | Found on Device B via Firestore |
| Document replacement staging | Click "Replace" in tracking modal | File added to `stagedAdditionalTrackFiles` |
| Receipt download | Click "Download Receipt" in completed task | PDF downloaded / opened |
| Data deletion purge | Valid code + mobile on `/data-deletion/` | Files purged, confirmation shown |
