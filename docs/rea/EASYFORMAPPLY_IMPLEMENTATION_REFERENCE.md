# EasyFormApply Implementation Reference

**Document status:** Reference only — not an implementation authorization  
**EasyFormApply capture date:** 2026-12-14  
**ServiceHub reference review date:** 2026-12-15  
**Scope:** Public EasyFormApply pages and captured client assets, compared with the current ServiceHub repository  
**Primary audience:** ServiceHub product, engineering, QA, security, and operations teams

> This document records what was observed in a public reference workflow, what ServiceHub already owns, what must not be copied, and what a future approved implementation would have to prove. It does **not** authorize or describe an EasyFormApply feature implementation in ServiceHub.

---

## 1. How to read this document

Every material evidence-status statement uses one of four labels. Normative requirements inherit the boundary label of their containing subsection:

- **OBSERVED** — directly visible in a captured public page, DOM, response, or client asset at the stated capture time.
- **INFERRED** — strongly implied by observed code, markup, or flow, but not proven at runtime.
- **NOT OBSERVED** — not demonstrated by the available public evidence. Absence from the capture is not proof that a capability does not exist.
- **NOT TRANSFERABLE** — observed in the reference but unsafe or inappropriate to copy into ServiceHub without separate product, legal, security, and architecture decisions.

The labels describe evidence quality, not implementation priority. A feature can be **OBSERVED** and still be **NOT TRANSFERABLE**.

### 1.1 Confidence limits

- **NOT OBSERVED** — Authenticated EasyFormApply administrator, operator, payment-gateway, storage, or government-portal behavior was not established.
- **NOT OBSERVED** — Server-side enforcement of the intent and request shapes visible in client-side JavaScript was not established.
- **OBSERVED** — Live pages and bundled scripts can change without notice; this document is a dated snapshot.
- **OBSERVED** — ServiceHub conclusions are grounded in the current local repository and its executable tests, not in assumptions about EasyFormApply's private backend.
- **NOT OBSERVED** — No Cashfree transaction, email delivery, WhatsApp delivery, official-portal filing, or production settlement was executed for this reference work.

### 1.2 Non-goals

This reference does not:

- **NOT TRANSFERABLE** — authorize implementation of an EasyFormApply-style feature;
- **NOT TRANSFERABLE** — prescribe EasyFormApply's visual identity or copy;
- **NOT TRANSFERABLE** — invent fees, tax rates, eligibility rules, approval guarantees, retention periods, refund guarantees, or processing times;
- **NOT TRANSFERABLE** — authorize official-portal submission or representation of ServiceHub as a government body;
- **NOT TRANSFERABLE** — replace ServiceHub's existing Booking, Quotation, Refund, Settlement, Document, replacement, status-history, or audit entities;
- **NOT TRANSFERABLE** — treat a client-side success state as payment, refund, deletion, authorization, or settlement proof.

---

## 2. Reference conclusion

### 2.1 Decision

**NOT TRANSFERABLE** — EasyFormApply is a useful catalogue and workflow reference, but its public implementation is not a safe ServiceHub blueprint. A future ServiceHub feature must reuse the existing server-owned domain model and add only an approved, testable vertical slice.

### 2.2 What the reference contributes

- **OBSERVED** — EasyFormApply exposes a service catalogue, service-specific intake, a customer-facing tracking concept, an operator/agent concept, and public policy pages.
- **OBSERVED** — The captured client assets contain service metadata, intake construction, payment calls, task-state rendering, and browser-side persistence paths.
- **INFERRED** — Some workflow rules can be reconstructed from those client paths, but the enforcing backend was not authenticated or observed.
- **NOT OBSERVED** — No authenticated EasyFormApply admin, agent, settlement, refund, document-vault, or portal-submission behavior was established by this reference.

### 2.3 What ServiceHub already provides

- **OBSERVED** — The current repository contains server-side catalogue and custom-task intake, encrypted customer-document storage, quotations, payment/refund/settlement services, status history, audit records, admin completion, public tracking, receipts, and a scheduled document-purge command. These are existing implementation surfaces to preserve, not proof that every path is correct or fully tested.
- **OBSERVED** — The stable current-tree focused command recorded in Section 8.4 completed with 79 passing tests and 359 assertions. Its selected pricing, quotation, payment, refund, settlement, document-access, and pricing-calculation tests are green in the reviewed local tree.
- **OBSERVED** — Both customer-accepted quotations and the fixed-price automatic-quotation path now persist a booking pricing snapshot and total. Focused coverage also proves mismatch reconciliation, exact booking/gateway transaction association, refundable-basis classification, service-specific settlement earning, and partial-refund settlement reduction.
- **OBSERVED** — Document download/stream authorization, revocation, customer ownership, and approved-replacement access are implemented; `DocumentAccessTest` passed in the focused run.
- **NOT OBSERVED** — No immutable customer-approved submission snapshot, durable data-deletion request/receipt, focused retention/purge test, browser/E2E result, or full-suite result was found for this review.

### 2.4 Approval boundary

- **NOT TRANSFERABLE** — This document does not authorize a new catalogue, intake schema, payment method, refund behavior, portal integration, or user-facing copy.
- **NOT TRANSFERABLE** — No reference observation substitutes for a separate product decision, acceptance criteria, threat model, data-retention decision, migration plan where applicable, and regression tests written before production code.


---

## 3. Source corpus and capture integrity

### 3.1 Public sources captured

**OBSERVED** — The following canonical pages were observed on 2026-12-14:

| Source | Purpose |
|---|---|
| `https://easyformapply.com/` | Homepage, catalogue entry points, public workflow, and script references |
| `https://easyformapply.com/services/` | Catalogue and service discovery |
| `https://easyformapply.com/services/pan-card-services/` | Representative service-specific catalogue/intake path |
| `https://easyformapply.com/services/custom-digital-tasks/` | Custom-task catalogue/intake path |
| `https://easyformapply.com/privacy-policy/` | Privacy and retention claims |
| `https://easyformapply.com/terms-and-conditions/` | Terms and service-positioning claims |
| `https://easyformapply.com/refund-cancellation-policy/` | Cancellation and refund claims |
| `https://easyformapply.com/data-deletion/` | Data-deletion request path and claims |
| `https://easyformapply.com/robots.txt` | Public crawl boundary and sitemap pointer |
| `https://easyformapply.com/sitemap.xml` | Canonical public route inventory |

The homepage loaded these first-party scripts:

- `https://easyformapply.com/services-data.js`
- `https://easyformapply.com/service-intake.js?v=3.9.1-fix`
- `https://easyformapply.com/app.js?v=3.9.2-services-fix`

It also referenced the Cashfree browser SDK, Firebase browser SDKs, and third-party advertising/runtime assets. Their presence is **OBSERVED**; their private server-side configuration and enforcement are **NOT OBSERVED**.

### 3.2 Local capture integrity

**OBSERVED** — The first-party capture is stored outside the repository under:

`C:\Users\LENOVO\AppData\Local\Temp\opencode\easyformapply-2026-12-14`

**OBSERVED** — A second live-page snapshot is stored under:

`C:\Users\LENOVO\AppData\Local\Temp\opencode\easyformapply-live-2026-12-14`

**OBSERVED SHA-256 values:**

| Captured file | SHA-256 |
|---|---|
| `app.js` | `d7c23116ef99a23bde4d966b50acf18448463f31b740420ad26ea07a62bed2a2` |
| `service-intake.js` | `2a9db7da6a27582f2c29b611f7a48f86b2f467ae0c4cad83b3dec118bc5ca2c7` |
| `services-data.js` | `315f8e07c2c08bd8aa80cad392d606929e2364f9d3d7ebbcfd646daa8eeaef92` |
| `index.html` | `0a8b08b1a48c7ab0168eade841299f1c9fc06b7b2791072a01b462ecb58db6d3` |
| `privacy.html` | `33bb8a58690363cd1a7f87463c99bd84c92ebfdf7230c008fa1a6fd28fd22804` |
| `terms.html` | `74e3ed26ad322128b26b7858ccd7bc0fdba31434d3d87a8f1591857d9390a3c6` |
| `refund.html` | `f8007952e9b7a7a77fa47094f3a13320999443a33d59cbcf0d867cf1b09c9268` |
| `deletion.html` | `617161d851514990dae2dae3b8b16f4809ba3bc57ed06fb5caf5539526e01c50` |
| `robots.txt` | `26c34528cdaa574a16cb9c6c3b8253445874703f3749d3c6a1fb87c31334a0c6` |
| `sitemap.xml` | `e59b2840cf52a2e2b42e933028233474640049e067f57ac0ad3f355de4c1e6a3` |

These hashes establish the identity of the inspected snapshot; they do not establish the current state of the live site after the capture date.

### 3.3 Method

- **OBSERVED** — Public HTML and first-party JavaScript were retrieved and hashed; canonical policy routes returned successful public responses; obsolete `.html` forms were not treated as current canonical routes.
- **OBSERVED** — Static inspection covered catalogue data, intake field construction, document upload calls, task-state rendering, tracking lookup, Cashfree client calls, policy text, and browser persistence references.
- **NOT OBSERVED** — No authenticated session, private API response, source-map disclosure, server-side code, database record, Cashfree settlement result, email inbox, WhatsApp message, or official-portal submission was available for verification.

### 3.4 Capture manifest

The manifest below is the minimum identity record for the inspected reference corpus. It identifies what was fetched and hashed; it does not make the corpus reproducible, authenticated, or current beyond the capture date.

| Manifest field | Recorded value | Evidence boundary |
|---|---|---|
| Capture date | **OBSERVED** — 2026-12-14; date-level capture, with no authenticated session. | A later site state is outside this record. |
| Public source pages | **OBSERVED** — `https://easyformapply.com/`, `/services/`, `/services/pan-card-services/`, `/services/custom-digital-tasks/`, `/privacy-policy/`, `/terms-and-conditions/`, `/refund-cancellation-policy/`, `/data-deletion/`, `/robots.txt`, and `/sitemap.xml`. | Public pages only; no private or authenticated route was captured. |
| Hashed first-party corpus (`P`) | **OBSERVED** — `C:\Users\LENOVO\AppData\Local\Temp\opencode\easyformapply-2026-12-14`. | External, machine-local, and not committed to ServiceHub. |
| Live-page snapshot (`L`) | **OBSERVED** — `C:\Users\LENOVO\AppData\Local\Temp\opencode\easyformapply-live-2026-12-14`. | Snapshot only; no claim that it remains live-equivalent. |
| ServiceHub assessment fingerprint | **OBSERVED** — Repository baseline `HEAD` `830bf6b2cf3b063b0fb8544208dafdfde9e0d2d0` on branch `main` with a dirty working tree. Fingerprint of the files underpinning P0-1, recorded 2026-12-15: `app/Services/PaymentScreenshotService.php` SHA-256 `30740b6deed6880f0ab8a2e3745a9d80bfd57377898350f0103350e7b6e2c24f`; `app/Http/Controllers/PublicServiceController.php` SHA-256 `961db240b8f43bdd8cf5e6d7b68adfd21ac122828cf7f350d2737330d962aa33`; `resources/views/orders/track.blade.php` SHA-256 `0ac02104cceccad0d93dca723cef15cdb63a0c321d4aaf11618a38d99b0dcaa7`; `tests/Feature/PaymentScreenshotSecurityTest.php` SHA-256 `44b79dd6d809df84d6e04960c974c99c36ccf308e2b284942a0ae7a9f95917c4`. | **NOT OBSERVED** — The 18 watched-file hashes used for the 11:52 stable run were not retained as a reviewable artifact, and the working tree is dirty, so this fingerprint identifies a moment rather than a reproducible revision. Any P0/P1 row that is not re-verified against this fingerprint is as-of only. |
| Homepage asset: `index.html` | **OBSERVED** — source `https://easyformapply.com/`; SHA-256 `0a8b08b1a48c7ab0168eade841299f1c9fc06b7b2791072a01b462ecb58db6d3`. | Establishes the inspected homepage bytes, not backend behavior. |
| Catalogue asset: `services-data.js` | **OBSERVED** — source `https://easyformapply.com/services-data.js`; SHA-256 `315f8e07c2c08bd8aa80cad392d606929e2364f9d3d7ebbcfd646daa8eeaef92`. | Establishes static catalogue bytes, not authoritative price or availability. |
| Intake asset: `service-intake.js` | **OBSERVED** — source `https://easyformapply.com/service-intake.js?v=3.9.1-fix`; SHA-256 `2a9db7da6a27582f2c29b611f7a48f86b2f467ae0c4cad83b3dec118bc5ca2c7`. | Establishes client request shapes and UI transitions, not server enforcement. |
| Workflow asset: `app.js` | **OBSERVED** — source `https://easyformapply.com/app.js?v=3.9.2-services-fix`; SHA-256 `d7c23116ef99a23bde4d966b50acf18448463f31b740420ad26ea07a62bed2a2`. | Establishes client task/admin/tracking/persistence logic, not authorization, financial truth, or durable storage. |
| Additional captured files | **OBSERVED** — The policy pages, `robots.txt`, and `sitemap.xml` are hashed in Section 3.2. | Additional hashes identify bytes but do not expand the observed backend surface. |
| Reproducibility limits | **NOT OBSERVED** — No release identifier, immutable source snapshot, reproducible build, source map, server response transcript, authenticated browser trace, or signed capture attestation was available. | The corpus is a dated forensic reference, not a version-controlled dependency. |


---

## 4. Observed EasyFormApply workflow inventory

**OBSERVED** — The table below records the public/client-side workflow captured on 2026-12-14. `P` denotes the hashed first-party capture at `C:\Users\LENOVO\AppData\Local\Temp\opencode\easyformapply-2026-12-14`; `L` denotes the live HTML snapshot at `C:\Users\LENOVO\AppData\Local\Temp\opencode\easyformapply-live-2026-12-14`. The captured `P/index.html`, `P/deletion.html`, and `P/refund.html` are byte-identical to `L/homepage.html`, `L/data-deletion.html`, and `L/refund-cancellation-policy.html`. The privacy and terms variants differ only in canonical/Open Graph/breadcrumb URLs at lines 9, 14, and 27.

| Workflow item | Label | Capture evidence | Finding and boundary |
|---|---|---|---|
| Service catalogue and discovery | **OBSERVED** | `P/services-data.js:4-649`; `P/index.html:1002-1037`; `P/app.js:7968-8005,8048-8069` | The static catalogue contains 46 records across six categories with names, fee fields, status, descriptions, and checklist keys. The homepage exposes search, category filters, and dynamically rendered catalogue entries. This does not establish server-authoritative pricing or availability. |
| Homepage intake and checklist construction | **OBSERVED** | `P/index.html:3523-3613`; `P/app.js:10182-10228,10331-10377,11215-11344` | The form captures a selected or custom service, generated document checklist, JPG/PDF attachments, applicant name, and phone. Client code resolves the displayed fee, normalizes the phone number, generates a tracking code, and constructs a task with `PAYMENT_PENDING`, `PENDING`, and `awaiting_payment`. |
| Upload request and returned-URL handling | **OBSERVED** | `P/app.js:443-460,10230-10277,11260-11275`; `P/service-intake.js:565-608` | Files are read into Data URLs and posted as JSON to `POST /api/upload`; a returned `url` is copied onto the document. A separate helper can write to Firebase Storage under `documents/{taskId}/{fileName}` and return a download URL. The request shape is visible; no upload response was captured. |
| Browser task and document persistence | **OBSERVED** | `P/app.js:665-793,1194-1380`; `P/service-intake.js:936-957` | Tasks and Data URLs are written to `localStorage`, IndexedDB (`TDP_SecureVault_v1`), and an in-memory document vault. Synchronization is also attempted through `POST /api/tasks` and Firestore. Acceptance and security of those remote writes were **NOT OBSERVED**. |
| Cashfree checkout flow | **OBSERVED** | `P/app.js:11215-11507`; `P/service-intake.js:1034-1165` | The client posts to `/api/cashfree/create-order`, opens Cashfree checkout, then posts the order and task identifiers to `/api/cashfree/verify-order`. If the response contains `paid: true`, the browser sets `PAID`, changes the task to `todo`/`submitted`, creates a receipt number, and persists that state. Cancellation or a non-paid response sets `PAYMENT_FAILED`. |
| Server-side payment truth and settlement | **NOT OBSERVED** | `P/app.js:11422-11513`; `P/service-intake.js:1069-1127` | The available evidence ends with browser handling of a verification response. No captured gateway response, webhook, server-side state transition, amount/currency/order association, idempotency record, reconciliation, or settlement receipt was available. |
| Customer tracking and status rendering | **OBSERVED** | `P/app.js:11860-12002,12005-12089` | Tracking first searches browser tasks by normalized exact code and then by substring, with an exact Firestore fallback. The UI renders queued, pending/OTP, in-progress, missing-document, and completed states, operator instructions, and existing documents. This does not prove ownership or authorization enforcement. |
| Operator registration and approval states | **OBSERVED** | `P/app.js:2140-2239,2655-2812` | A new operator record is created as pending/unapproved. Client paths treat an operator as active, rejected, or pending and provide administrator approve/reject handlers that update browser state, Firestore `agents`/`users`, and `/api/agents/{id}/approve` or `/reject`. |
| Administrator assignment and status updates | **OBSERVED** | `P/app.js:2866-2922,6081-6136` | Assignment writes the selected operator, moves the task to `todo`, and synchronizes locally, to Firestore, and through `PUT /api/tasks/{id}`. Administrator status updates append `statusHistory` and use the same persistence paths. Server authorization for either operation was **NOT OBSERVED**. |
| Operator task filtering and transitions | **OBSERVED** | `P/app.js:8756-8793,9616-9758` | The operator workspace filters tasks by matching agent name, UID, or ID, then buckets them as newly assigned, in progress, pending/information-required, or completed. Operator transitions include `accepted`, `in_progress`, `pending`/`needs_information`/`missing_doc`, and `completed`, with operator instructions copied to the customer-facing task. |
| Administrator completion and acknowledgement | **OBSERVED** | `P/app.js:6145-6375` | The completion modal accepts an acknowledgement number, remarks, and an optional final document. Completion records `completedBy: Admin`, `completedByRole`, time, status history, and the acknowledgement, then synchronizes the task and optionally opens a WhatsApp completion chat. |
| Earnings credit and presentation | **OBSERVED** | `P/app.js:9616-9701,6860-6958` | Operator completion increments browser-stored task and earnings counters, increases `totalEarned`, and appends a breakup item marked `isPaid: true`. The administrator earnings dashboard renders stored totals, this-month counts, total amount, `paid`, `pending`, and per-task breakup values. |
| Settlement, payout, or bank transfer | **NOT OBSERVED** | `P/app.js:6860-6958`; searchable-token check in `P/app.js` for `settlement`, `payout`, `/api/payout`, and `/api/settlement` | The capture shows earnings presentation and client-side counters, but no settlement batch, payout request, reconciliation, transfer evidence, or payout receipt. This is an absence in the available public evidence, not proof that no private settlement implementation exists. |
| WhatsApp message initiation | **OBSERVED** | `P/service-intake.js:997-1013`; `P/app.js:6359-6367,6378-6545` | The site constructs `wa.me` links for intake confirmation and exposes templates for OTP requests, missing documents, in-progress updates, completion with an acknowledgement number, calls, and custom messages. The action opens WhatsApp in a new browser window. |
| Email or server notification delivery | **NOT OBSERVED** | Searchable-token check across `P/*.js` for `sendEmail`, `sendMail`, `emailjs`, `mailto:`, `/api/email`, and `/api/notification` | No email-sending function, notification endpoint, delivery receipt, retry record, or delivery state was present in the captured first-party JavaScript. |
| Published refund and cancellation policy | **OBSERVED** | `P/refund.html:116-153`; matching `L/refund-cancellation-policy.html` | The page claims a 100% refund before work begins, no refund after final submission, retry or refund after qualifying portal failure, automatic duplicate-payment refunds within 24–48 hours, and manual WhatsApp/email requests with a stated 2–4-business-day turnaround. These are published claims, not verified execution guarantees. |
| Refund request and execution workflow | **NOT OBSERVED** | `P/refund.html:145-153`; searchable-token check in `P/app.js` for `/api/refund` | The policy directs the customer to WhatsApp or email. No captured refund request object, administrator decision, gateway refund command, idempotency key, reconciliation, status transition, or refund receipt was found. |
| Self-service deletion request UI | **OBSERVED** | `P/deletion.html:116-150`; matching `L/data-deletion.html` | The page accepts an order code and mobile number and then displays “Erasure request recorded” and promises SMS/WhatsApp confirmation. The handler contains no `fetch`, persistence operation, or deletion API call. |
| Deletion, purge, and retention enforcement | **NOT OBSERVED** | `P/deletion.html:140-150`; `P/privacy.html:140-148` | The privacy policy claims an access-restricted vault and automatic deletion after receipt delivery, but no deletion receipt, server record, copy-by-copy purge evidence, retention timer, or durable confirmation was available. |
| Privacy, service-positioning, and outcome claims | **OBSERVED** | `P/privacy.html:117-159`; `P/terms.html:116-156`; `P/index.html:177-188`; grievance contact block at `P/privacy.html:209-220` | The pages claim DPDP-aligned handling, an encrypted temporary vault, auto-deletion, independent non-government status, separation of service and official fees, applicant preview/approval, and no guarantee of selection or outcome, and publish a grievance contact and postal address. These labels establish that the wording was published, not that the controls operate as described. |
| Actual official-portal filing or government receipt | **NOT OBSERVED** | `P/index.html:177-180`; `P/app.js:6455-6467` | The homepage FAQ and WhatsApp template describe portal filing and receipt delivery. The captured client contains status wording and message templates, but no authenticated portal interaction, submitted reference, receipt file, authority response, or verified government acknowledgement. |
| Browser-authoritative state and client-side administrator fallback | **NOT TRANSFERABLE** | `P/app.js:406-440,665-793,1194-1380,1955-1993` | The client embeds administrator authentication material, permits a browser-side fallback credential match, and stores task/document state in browser storage. These behaviors are directly visible but are unsafe patterns to copy into ServiceHub. |
| Separate service-page modal submission | **INFERRED** | `P/service-intake.js:220,864-1165,1271`; searchable token `goToSiReviewStep` | The modal markup and task/payment code support an intended two-step service intake, but the captured first-party JavaScript contains no definition of `goToSiReviewStep`; only its use/export is present. Successful submission from that modal was therefore not established from the capture. |

### 4.1 What the public and client-only evidence cannot prove

| Unproven area | Label | Evidence boundary |
|---|---|---|
| Server-side role, ownership, and assignment authorization | **NOT OBSERVED** | Client checks and writes in `P/app.js:2655-2812,6081-6136,8756-8793` do not expose server enforcement. |
| Upload durability, encryption, access restriction, or URL confidentiality | **NOT OBSERVED** | `P/app.js:443-460,10268-10277` shows client upload calls but not backend storage controls or response headers. |
| Cashfree amount, currency, order association, webhook authenticity, idempotency, or settlement | **NOT OBSERVED** | `P/app.js:11422-11513` contains only browser-side request and response handling. |
| Refund approval, gateway execution, duplicate prevention, or reconciliation | **NOT OBSERVED** | `P/refund.html:145-153` supplies manual request channels only. |
| Deletion from every copy, retention enforcement, or confirmation delivery | **NOT OBSERVED** | `P/deletion.html:140-150` changes only the page message. |
| Earnings-ledger correctness, operator share, or payout | **NOT OBSERVED** | `P/app.js:9616-9701,6860-6958` shows browser counters and presentation only. |
| WhatsApp or email delivery, including a receipt or acknowledgement actually sent | **NOT OBSERVED** | `P/app.js:6378-6545` opens `wa.me`; no message-delivery evidence exists. |
| Actual government-portal submission or authenticity of a receipt/reference | **NOT OBSERVED** | `P/index.html:177-180` and `P/app.js:6455-6467` contain claims and templates only. |
| Acceptance and security of Firestore/API persistence | **NOT OBSERVED** | `P/app.js:1232-1245,1301-1380` shows client synchronization requests and writes, not backend responses or Firestore rules. |

### 4.2 Evidence-labeled symbol and asset index

`P` and `L` retain the meanings defined at the start of Section 4. The semantics below are paraphrases of observed behavior; no proprietary source is reproduced. Presence of a symbol does not prove that its backend, authorization, durability, or business outcome works.

| Symbol or asset | Label | Evidence location | Inferred semantics | Transfer boundary |
|---|---|---|---|---|
| `app.js` | **OBSERVED** | `P/app.js`; SHA-256 in Section 3.4 | **INFERRED** — Client bundle containing task persistence, tracking, administrator views, operator transitions, completion, earnings presentation, and WhatsApp-link initiation. | **NOT TRANSFERABLE** — Browser authority, embedded fallback authentication, and client persistence are not a ServiceHub design. |
| `service-intake.js` | **OBSERVED** | `P/service-intake.js`; SHA-256 in Section 3.4 | **INFERRED** — Client bundle for the separate service-modal intake, document requests, task persistence, Cashfree order/verification calls, and message-link construction. | **NOT TRANSFERABLE** — Client request shapes do not define ServiceHub server contracts. |
| `services-data.js` | **OBSERVED** | `P/services-data.js:4-649`; SHA-256 in Section 3.4 | **INFERRED** — Static catalogue records with service names, categories, fees, status, descriptions, and checklist references. | **NOT OBSERVED** — Server-authoritative prices, eligibility, availability, and jurisdiction were not established. |
| `index.html` | **OBSERVED** | `P/index.html:1002-1037,3523-3613`; SHA-256 in Section 3.4 | **INFERRED** — Public catalogue/search shell and the primary intake/checklist form. | **NOT TRANSFERABLE** — Layout, copy, fee presentation, and localisations require ServiceHub-owned design and policy decisions. |
| `uploadFileToFirebaseStorage` | **OBSERVED** | `P/app.js:443-465` | **INFERRED** — Uploads a browser-held file to a task-scoped Firebase Storage path and returns a Firebase download URL. | **NOT OBSERVED** — URL authorization, retention, encryption-at-rest controls, and server acceptance were not established. |
| `generateSecureTrackingCode` | **OBSERVED** | `P/app.js:590-602` | **INFERRED** — Builds an eight-character, two-group tracking code in browser code using `Math.random`. | **NOT OBSERVED** — Server uniqueness, lookup authorization, collision handling, and resistance to enumeration were not established. |
| `getTasks` / `saveTasks` | **OBSERVED** | `P/app.js:1194-1230,1248-1380` | **INFERRED** — Reads, normalizes, and persists task collections in memory, `localStorage`, and IndexedDB; document data can also enter an in-memory vault. | **NOT TRANSFERABLE** — Browser storage is neither a durable system of record nor an authorization boundary. |
| `syncTasksFromServer` | **OBSERVED** | `P/app.js:1232-1246` | **INFERRED** — Attempts a task-list request, then replaces the browser cache when a successful response shape is returned; otherwise it falls back to local tasks. | **NOT OBSERVED** — Endpoint authorization, consistency, and conflict resolution were not established. |
| `handleApproveAgent` / `handleRejectAgent` | **OBSERVED** | `P/app.js:2655-2812` | **INFERRED** — Update operator approval state locally, attempt Firestore writes, and call approve/reject API paths. | **NOT TRANSFERABLE** — Local approval and best-effort remote writes cannot grant ServiceHub authority. |
| `setAdminTaskStatus` | **OBSERVED** | `P/app.js:6081-6137` | **INFERRED** — Changes a task status, appends browser status history, persists it, and attempts Firestore and REST synchronization. | **NOT TRANSFERABLE** — A client status history is not server-owned workflow or audit evidence. |
| `submitAdminCompleteTask` | **OBSERVED** | `P/app.js:6240-6375`; modal anchors at `P/app.js:6145-6201` | **INFERRED** — Captures an acknowledgement number, remarks, and optional final document; marks the browser task complete and attempts document, Firestore, REST, and WhatsApp-link side effects. | **NOT OBSERVED** — A user-entered acknowledgement or browser completion does not prove authority acceptance, document durability, delivery, or settlement. |
| `renderAdminEarningsDashboard` | **OBSERVED** | `P/app.js:6862-6958` | **INFERRED** — Renders operator task counts, `totalEarned`, paid/pending totals, and per-task breakup values from browser-held agent records. | **NOT OBSERVED** — No server ledger, approved earning rule, reconciliation, or payout evidence was present. |
| `fetchEasyServices` | **OBSERVED** | `P/app.js:7001-7099` | **INFERRED** — Resolves services from an embedded static set, browser cache, Firestore, `/api/services`, and `/services.json` fallbacks in that order. | **NOT OBSERVED** — The winning source and any server-side price authority were not established. |
| `view-admin-auth`, `view-admin-workspace`, `view-admin-earnings`, `adminCompleteTaskModal`, `directWhatsAppModal` | **OBSERVED** | `P/app.js:1529-1537,6182-6201,6422-6432` | **INFERRED** — DOM anchors for administrator authentication, workspace, earnings, completion, and direct-message interfaces. | **NOT OBSERVED** — DOM presence does not prove access control, state validity, or delivery. |
| `goToSiReviewStep` | **OBSERVED** | Use/export at `P/service-intake.js:220,1271`; no definition in the captured file | **INFERRED** — The separate service-modal form intends to advance to a review step. | **NOT OBSERVED** — The symbol's use/export is visible, but successful modal review and submission were not established. |
| `/api/upload`, `/api/tasks`, `/api/agents/{id}/approve`, `/api/agents/{id}/reject`, `/api/cashfree/create-order`, `/api/cashfree/verify-order` | **OBSERVED** | `P/app.js:2726-2733,6120-6128,6335-6350`; `P/service-intake.js:595-608,945-957,1041-1127` | **INFERRED** — Visible client request paths and payloads for uploads, task persistence, operator decisions, and Cashfree order/verification. | **NOT OBSERVED** — Responses, authentication, authorization, validation, idempotency, and financial truth were not captured. |
| Administrator credential fallback | **OBSERVED** | `P/app.js:406-440` | **INFERRED** — The client contains a hard-coded administrator sign-in fallback and can use browser-stored passwords. | **NOT TRANSFERABLE** — Secrets, role checks, and privileged transitions must remain server-owned. The captured bytes contain what appear to be live plaintext credentials — redact them when quoting and do not reproduce them in issues, commits, logs, or chat. |

---

## 5. ServiceHub capabilities that must be retained

The following inventory is **OBSERVED** in the current ServiceHub tree. It identifies existing capability surfaces to preserve when a future reference-inspired capability is considered; it does **not** claim that every surface is correct, complete, or green. The proof column states the narrow evidence available from this review.

| Capability surface | Label | Current ServiceHub fact | Proof/status in this review |
|---|---|---|---|
| Searchable catalogue, category hubs, and service detail | **OBSERVED** | `PublicServiceController`; `resources/views/services/catalog.blade.php`; category and service-detail views. | **OBSERVED** — Source reviewed; the focused command in Section 8.4 did not cover the catalogue suite. |
| Custom-task quote request | **OBSERVED** | `PublicServiceController::customTaskStore`; `resources/views/services/custom-task.blade.php`. | **OBSERVED** — The page states that submission files no official form and charges no fee; source reviewed, not covered by the focused command. |
| Encrypted customer-document storage and access | **OBSERVED** | `DocumentService`; `DocumentController`; signed/revocable download and stream paths; role and assignment-presence checks. | **OBSERVED** — `DocumentAccessTest` passed in the focused run. Payment screenshots use a separate storage path; see P0-1 in Section 8.2 for the superseded and current state. |
| Quotation acceptance and booking snapshot | **OBSERVED** | `QuotationController::accept` persists `quotation_snapshot`, total, version, and audit/history evidence for customer-accepted quotations; `BookingObserver` does the equivalent for an automatically accepted fixed-price quotation. | **OBSERVED** — Source reviewed; the fixed-price snapshot/total regression and quotation lifecycle tests passed in the focused run. |
| Payment, transaction, receipt, and ledger state | **OBSERVED** | `PaymentController`; `PaymentTransitionService`; `CashfreeService`; `ReceiptService`; payment and ledger models. Payment evidence mismatch is routed to reconciliation and transaction lookup is bound to the booking and gateway order. | **OBSERVED** — Focused mismatch, cross-booking transaction, snapshot-divergence, and gateway-return tests passed. Receipt, ledger, idempotency, and live-gateway behavior still require broader verification. |
| Refund request, gateway, state machine, and ledger | **OBSERVED** | `RefundService`; `RefundTransitionService`; `RefundController`; `PaymentController` refund-webhook handling. Verified full/partial classification is based on the server-calculated refundable basis, and an administrator can reconcile an already-processing refund against authoritative gateway status. | **OBSERVED** — Focused verified-full-refund classification, processing-refund reconciliation, pending/mismatch handling, webhook, idempotency, and settlement-exclusion cases passed. Live-gateway behavior remains unverified. |
| Settlement eligibility, batch/item records, and ledger | **OBSERVED** | `SettlementController`; settlement transition service; settlement and ledger models. Calculation uses the accepted snapshot, service-specific earning rule, and the verified refund amount. | **OBSERVED** — Focused service-specific earning and partial-refund reduction tests passed. Broader batch, approval, processing, reversal, and payout paths were not exercised by the focused command. |
| Operator assignment and execution | **OBSERVED** | `OperatorController`; `OperatorBooking`; operator views and middleware. | **OBSERVED** — Source reviewed; not comprehensively covered by the focused command. |
| Admin review and completion | **OBSERVED** | `BookingController::processComplete`; status-history, audit, notification, and completion-view paths. | **OBSERVED** — Source and adjacent focused tests reviewed; not a blanket proof of every admin path. |
| Public tracking | **OBSERVED** | `PublicServiceController::track` performs an exact tracking-code lookup and renders status, amount, receipt, operator, documents, and payment UI. | **OBSERVED** — The route is unauthenticated and currently exposes a write path for payment screenshots; source reviewed, and tracking tests were outside the focused command. |
| Status history and audit evidence | **OBSERVED** | `BookingStatusHistory`, `AuditLog`, `AuditLogger`, and transactionally guarded completion/payment/refund paths. | **OBSERVED** — Source reviewed; not comprehensive proof across every mutation. |
| Scheduled document retention purge | **OBSERVED** | `PurgeExpiredDocuments` defaults to 30 days after completion and is scheduled daily in `routes/console.php`. | **NOT OBSERVED** — No focused purge/retention test was found in the reviewed test set. |
| Independent-platform disclosure | **OBSERVED** | Multiple public surfaces state that ServiceHub is an independent digital service and not a government portal or affiliated government department. | **OBSERVED** — Source reviewed. The independent-platform disclosure is present, but filing, fee, receipt, and submission wording conflicts across public surfaces and is assessed as P1-6 in Section 8.3. The data-deletion copy has a separate policy mismatch in Section 8.2. |
| Immutable customer-approved submission snapshot | **NOT OBSERVED** | No model, field, service, or migration implementing an attributable immutable approval snapshot was found. The apply-flow migration adds payment-screenshot and work-start fields only. | **NOT OBSERVED** — No proof exists; this is a precondition for any separately approved external-submission workflow, not an authorization to build one. |
| Durable data-deletion request and certificate | **NOT OBSERVED** | `PolicyController::submitDeletion` deletes document rows/files immediately, writes an application log entry, and returns a session-only random certificate identifier. | **OBSERVED** — No durable request row, PDF certificate, WhatsApp delivery, immutable audit record, or copy-by-copy purge proof was found. |

**NOT TRANSFERABLE** — The point is not feature-for-feature parity. The point is to preserve one coherent, server-owned system rather than create a second catalogue, a second truth model for money, or a second document lifecycle beside the existing one.


---

## 6. Reference patterns that are not transferable

**NOT TRANSFERABLE** — The following reference behaviors must not be copied into ServiceHub merely because they appear in the captured assets:

| Reference behavior or temptation | Label | ServiceHub rule |
|---|---|---|
| Copying EasyFormApply's visual identity, copy, or layout | **NOT TRANSFERABLE** | Use ServiceHub's own design system and truthful product language. |
| Shipping credentials, API keys, or payment configuration in browser code | **NOT TRANSFERABLE** | Secrets and gateway calls remain server-side; browser code receives no privileged credential. |
| Treating `localStorage`, IndexedDB, Firestore listeners, or other browser persistence as the system of record | **NOT TRANSFERABLE** | Bookings, money, documents, assignments, status history, and audit evidence remain server-owned. |
| Performing authorization, deletion, refund, settlement, or completion checks only in JavaScript | **NOT TRANSFERABLE** | Every sensitive action is authorized and validated on the server. |
| Calculating the payable amount in the browser or changing it after quotation acceptance | **NOT TRANSFERABLE** | The accepted server-side fee snapshot is immutable and reused by payment, receipt, refund, ledger, and earnings. |
| Looking up a tracking record by substring, client-visible email, or local cache | **NOT TRANSFERABLE** | Use the issued tracking identifier and the server's authorization and ownership checks. |
| Treating a browser success callback or Cashfree redirect as proof of payment | **NOT TRANSFERABLE** | Verify the server-side gateway result and reconcile the exact amount and currency. |
| Treating a locally created refund request as a completed refund | **NOT TRANSFERABLE** | A refund becomes terminal only from verified matching gateway evidence. |
| Copying unsupported services, eligibility statements, fees, taxes, retention periods, or approval claims | **NOT TRANSFERABLE** | Only approved ServiceHub catalogue data and verified policy text may be published. |
| Leaving review, rejection, replacement, or refund handlers undefined in the client | **NOT TRANSFERABLE** | Every state transition must have a server endpoint, explicit authorization, idempotency rules, audit evidence, and tests. |
| Representing the service as a government department or official portal | **NOT TRANSFERABLE** | Publish the independent-platform and no-government-affiliation disclosure wherever a user could infer otherwise. |


---

## 7. Immutable ServiceHub invariants

These are required product and engineering invariants, not optional parity targets. They describe the end state that any separately approved ServiceHub change must preserve; they are not a claim that every invariant is currently satisfied. Current violations and missing proof are identified in Section 8. In this section, **OBSERVED** marks an invariant already present in ServiceHub; **NOT TRANSFERABLE** marks a boundary that conflicting reference behavior must not cross.

### 7.1 Roles and domain ownership

1. **NOT TRANSFERABLE** — Keep customer, operator/provider, and administrator capabilities distinct. An operator may act only on an active assignment; an administrator may review, approve, settle, and audit but does not impersonate a customer. The current active-assignment exception is recorded as P1-2 in Section 8.3.
2. **NOT TRANSFERABLE** — Retain ServiceHub's Booking, Quotation, QuotationItem, PaymentTransaction, Refund, BookingDocument, DocumentReplacement, OperatorBooking, SettlementBatch, SettlementItem, BusinessLedgerEntry, BookingStatusHistory, AuditLog, and NotificationLog responsibilities.
3. **NOT TRANSFERABLE** — Do not replace these entities with a generic browser task object or a client-only status list.

### 7.2 Money and fee snapshot

1. **NOT TRANSFERABLE** — Server code calculates every amount. Browser-supplied totals are never authoritative.
2. **NOT TRANSFERABLE** — Government/third-party amounts, Digital Cafe service revenue, tax, discounts, and additional charges remain distinguishable. Digital Cafe revenue must never be presented as government or third-party fee income.
3. **NOT TRANSFERABLE** — Once a customer accepts a quotation, its fee snapshot is immutable and is the source for catalogue-to-quotation comparison, payment, receipt, refund calculation, ledger entries, and operator earnings.
4. **NOT TRANSFERABLE** — No fee, tax rate, eligibility rule, government amount, discount, or processing guarantee may be invented or silently changed after acceptance.
5. **NOT TRANSFERABLE** — A discrepancy between catalogue pricing, quotation, booking total, gateway amount, or settlement earning is a reconciliation failure, not a reason to mutate an accepted snapshot silently.

### 7.3 Payment and refund truth

1. **NOT TRANSFERABLE** — A payment is paid only after server-side reconciliation verifies the gateway association, amount, currency, and order.
2. **NOT TRANSFERABLE** — Webhook authenticity, order association, idempotency, amount, and currency are verified before state changes. Frontend success is never proof.
3. **NOT TRANSFERABLE** — Booking workflow state and payment state remain separate. A failed, expired, pending, or disputed payment does not by itself rewrite workflow status.
4. **NOT TRANSFERABLE** — A refund may become terminal only from a verified Cashfree status or a verified matching refund webhook. Pending, approval, on-hold, and uncertain outcomes remain processing and enter reconciliation.
5. **NOT TRANSFERABLE** — Refund reversal, booking refund status, payment status, ledger state, and settlement eligibility change only from matching verified gateway evidence.
6. **NOT TRANSFERABLE** — Reusing the same merchant refund ID and idempotency key prevents duplicate financial commands.

### 7.4 Documents and privacy

1. **NOT TRANSFERABLE** — Uploaded identity and supporting documents are encrypted at rest, authorized per customer/operator/admin role and assignment, and isolated across customers.
2. **NOT TRANSFERABLE** — Downloads use signed, revocable access paths. Revocation must be enforced by the download and streaming paths, not only hidden in the UI.
3. **NOT TRANSFERABLE** — Replacement is staged and reviewed; the original is not deleted before the replacement is durably committed. The audit trail preserves who requested, staged, reviewed, and committed it.
4. **NOT TRANSFERABLE** — Retention, deletion, and purge behavior must match published policy and be auditable. A browser purge button is not proof of deletion.
5. **NOT TRANSFERABLE** — Logs, URLs, filenames, browser storage, notifications, and analytics must not expose identity-document content, credentials, or guest personal data.

### 7.5 Customer consent and final submission

1. **NOT TRANSFERABLE** — Before final external submission, capture a customer-approved snapshot of the critical fields: applicant identity details, service, destination category, declared inputs, fee components, total, and any customer-supplied declaration required for the approved workflow.
2. **NOT TRANSFERABLE** — The approved snapshot must be immutable, attributable, and linked to the booking, document set, quotation, and audit event.
3. **NOT TRANSFERABLE** — An official-portal submission may only be described after it is actually performed and verified. Before then, disclose that no official filing has occurred.

### 7.6 Public disclosure and localisation

1. **NOT TRANSFERABLE** — ServiceHub is an independent digital service and cyber cafe assistance platform, not a government department or official government portal.
2. **NOT TRANSFERABLE** — Application approval is decided by the relevant authority; ServiceHub must not promise approval or a processing time it cannot guarantee.
3. **NOT TRANSFERABLE** — Localise catalogue content for Uttar Pradesh and India using verified service and policy facts. Do not import Jharkhand- or Ranchi-specific services, office assumptions, fees, or eligibility merely because they appear in the reference.
4. **NOT TRANSFERABLE** — Privacy, retention, cancellation, refund, data-deletion, and no-government-affiliation disclosures must be truthful, accessible, and consistent with implemented behavior.


---

## 8. Current P0 and P1 implementation gaps

### 8.1 Assessment method and priority

- **P0** identifies a current ServiceHub defect that can misstate or change money, expose sensitive data, or publish an unfulfilled privacy/security promise.
- **P1** identifies a material integrity, authorization, maintainability, or validation gap that should be closed before future feature scope relies on the affected surface.
- **NOT TRANSFERABLE** — Priority applies to ServiceHub's current behavior, not to EasyFormApply parity. The reference column is comparison context only and does not authorize an implementation or define a ServiceHub fee, tax, eligibility, approval, retention, refund, or processing rule.
- **OBSERVED** — The assessment uses the dated public capture, the current dirty ServiceHub tree, and the focused PHP run recorded in Section 8.4. Uncommitted source is treated as current local state, not as released production behavior.
- **NOT OBSERVED** — The required-proof columns in Sections 8.2 and 8.3 identify closure evidence not established by this review. They are not implementation authorization and do not select a fee, tax, eligibility, approval, retention, refund, or processing policy.

### 8.2 P0 — current financial, privacy, and policy-integrity defects

| ID / current area | EasyFormApply reference observation | Current ServiceHub fact | Gap and risk | Required proof |
|---|---|---|---|---|
| **P0-1 — Payment screenshots use public storage and an unauthenticated write route** | **OBSERVED** — The reference posts file data and handles returned public download URLs. **NOT TRANSFERABLE** — Publicly addressable identity or payment evidence without ServiceHub authorization is not an acceptable storage model. | **SUPERSEDED (post-2026-12-15 11:52) — remediated in the current tree; the original observation is retained for audit.** **OBSERVED (as originally observed)** — `PublicServiceController::submitPaymentScreenshot` stores uploads on Laravel's `public` disk, and the public tracking view links them with `asset('storage/...')`. The tracking and screenshot routes use only the route-bound tracking code; the write route has no customer-authentication or assignment check and replaces the stored screenshot path. The upload changes an unpaid booking to `pending_review`, not `paid`. **OBSERVED (current tree)** — `app/Services/PaymentScreenshotService.php` stores the upload through `DocumentService::storeEncrypted()` on the private `documents_encrypted` disk; `PublicServiceController` aborts with 403 unless the requester owns the booking or presents a valid signed tracking link; a screenshot that was already submitted is not overwritten; and `resources/views/orders/track.blade.php` exposes no `asset('storage/...')` link. `tests/Feature/PaymentScreenshotSecurityTest.php` covers encrypted storage, the no-overwrite rule, and the absence of a public asset URL. | **OBSERVED** — P0 as originally assessed: financial evidence could be exposed through a public URL, and possession of a tracking code permitted an unauthenticated replacement of that evidence. **OBSERVED (current tree)** — Those clauses are remediated; the remaining exposure in this area is the separate public-read projection assessed as P1-3. | Store payment evidence in a private/encrypted service; expose it only through an authorized, revocable download/stream path; bind writes and reads to the booking and actor; and add cross-customer, unauthorized-write, replacement, and public-URL tests. A `storage` URL must not resolve the evidence. **OBSERVED** — `PaymentScreenshotSecurityTest` now exists as that proof; it sits outside the Section 8.4 focused command. |
| **P0-2 — Data-deletion page promises unsupported outcomes** | **OBSERVED** — The reference deletion page changes a success message and contains no `fetch`, persistence operation, or deletion API call. **NOT OBSERVED** — A durable deletion request, purge, receipt, or confirmation delivery. | **OBSERVED** — ServiceHub's deletion page promises completion within 24 hours, WhatsApp confirmation, a unique PDF certificate, an immutable audit trail, anonymization of retained records, and seven-year billing retention. `PolicyController::submitDeletion` instead immediately deletes document files/rows, writes an application-log entry, and returns a random certificate identifier only in the redirect session. | **OBSERVED** — P0: published privacy/deletion outcomes exceed the implementation. There is no durable request record, ownership-verified request history, generated certificate artifact, delivery proof, immutable audit row, or demonstrated copy-by-copy purge. | Either implement and test an approved durable request/receipt/purge workflow, or revise the page to describe only behavior that exists. Proof must cover request persistence, actor/ownership checks, exact purge scope, retained-record handling, certificate artifact/access, delivery state, and audit evidence. |

### 8.3 P1 — integrity, authorization, and validation gaps

| ID / current area | EasyFormApply reference observation | Current ServiceHub fact | Gap and risk | Required proof |
|---|---|---|---|---|
| **P1-1 — Pricing authority remains fragmented** | **OBSERVED** — The reference uses static catalogue data and several browser fallbacks for service data. **NOT OBSERVED** — A single server-authoritative price policy. | **OBSERVED** — `PricingCalculationService` supplies the fixed-price observer and settlement earning calculation, while `QuotationController` independently reconstructs quotation totals. `PricingCalculatorService` is a separate display/verification helper with no demonstrated call site outside its own file in the reviewed tree. | **OBSERVED** — P1: multiple calculators and pricing shapes can drift even though the focused snapshot and earning-rule regressions pass. | One versioned server-side calculation contract must feed catalogue projections, quotations, acceptance, payment, receipt, refund, ledger, and settlement. A contract test must prove every consumer reads the same versioned breakdown and that the unused helper is removed or explicitly non-authoritative. |
| **P1-2 — Document assignment and replacement boundaries** | **OBSERVED** — The reference performs document access and administrator actions in client code. **NOT TRANSFERABLE** — Client checks cannot establish ServiceHub access or audit authority. | **OBSERVED** — `DocumentController::authorizeDocumentAccess` allows an operator with any `OperatorBooking` row for the booking; it does not require an active assignment state. `DocumentReplacementController::commit` requires an operator session but does not bind the commit to that operator's assignment; the admin route invokes the same controller. `DocumentReplacementService::commitReplacement` deletes the original encrypted file before updating the original row, and replacement actions are recorded in application logs rather than the durable audit-log boundary. | **OBSERVED** — P1: a former or unrelated assignment can retain document access; replacement authorization and provenance are incomplete; and a database failure after filesystem deletion can leave the row and file out of sync. | Tests must distinguish active from historical assignment, authorize commit by the responsible operator or administrator, preserve the original until the replacement is durably committed, and record requester, reviewer, committer, subject, booking, action, and outcome in the durable audit model without exposing content. |
| **P1-3 — Public tracking discloses more than necessary** | **OBSERVED** — The reference tracking path searches browser tasks and renders documents and operator instructions. **NOT OBSERVED** — Strong ownership enforcement. | **OBSERVED** — ServiceHub's exact-code lookup is server-side, but the unauthenticated public view reveals amount, receipt number, operator name, document metadata, dates, and status. The tracking code is the only presented read factor. | **OBSERVED** — P1: possession of a tracking code grants a broad read surface. The unauthenticated payment-evidence write is the separate P0-1 issue. | Define and test the minimum public tracking projection. Require an appropriate additional factor for sensitive data, avoid disclosing receipt/operator/document metadata unless necessary, and record security-relevant read events without publishing guest personal data. |
| **P1-4 — Immutable customer-approved submission snapshot is absent** | **OBSERVED** — The reference privacy/terms pages publish applicant preview/approval claims. **NOT OBSERVED** — A verified immutable approval record or authoritative external submission. | **NOT OBSERVED** — No attributable immutable snapshot of approved applicant inputs, service, destination category, declarations, fee components, total, currency, and document set was found. The apply-flow migration adds payment-screenshot and work-start fields only. Current custom-task copy says no official form is filed and no fee is charged. | **OBSERVED** — P1: no current official filing is claimed, but a future external-submission flow would lack the evidence needed to prove what the customer approved and what was submitted. | If external submission is separately approved later, require versioned approval, re-approval on change, linkage to booking/quotation/documents/audit, and an end-to-end proof that submitted inputs equal the approved snapshot. This row does not authorize such a workflow. |
| **P1-5 — Retention purge lacks focused executable proof** | **OBSERVED** — The reference privacy page publishes automatic-deletion claims. **NOT OBSERVED** — A retention timer, purge job, or evidence of copy-by-copy deletion. | **OBSERVED** — `PurgeExpiredDocuments` defaults to 30 days after completion and is scheduled daily. **NOT OBSERVED** — No test was found for cutoff selection, file/row deletion, failure handling, replacement files, audit output, or retention exceptions. | **OBSERVED** — P1: the scheduled command exists, but the chosen period is not proven to match an approved policy and the lifecycle is not regression-protected. | Product/legal approval must select the policy; tests must prove only in-scope completed bookings and files are purged, failures are observable, retained records follow policy, and dry-run/live behavior is safe. |
| **P1-6 — Public official-filing, fee, and receipt wording is not aligned** | **OBSERVED** — The reference publishes portal-filing, fee-separation, and no-guarantee wording, but no private enforcement was established. | **OBSERVED** — The public homepage advertises official-portal filing, certified operators submitting forms, official government receipts, and WhatsApp delivery. The terms page describes a technical intermediary that helps citizens submit on government portals. The tracking view says an official government fee is paid directly "during submission" while also saying its status does not confirm a portal submission. The custom-task page says it is a quote request only, that no official form is filed, and that no fee is charged. The receipt template also describes processing on an official government portal. | **OBSERVED** — P1: the public service boundary, fee treatment, submission event, and receipt meaning differ by surface. A reader can infer an official filing, pass-through fee, official receipt, or successful government processing without a service-specific approved disclosure and verified event. | Approve and test a service-specific disclosure matrix that distinguishes ServiceHub service charge, independently payable government/third-party amount, customer-paid amount, quote-only intake, operator-assisted submission, and verified authority receipt. Each public route and document must use the approved state vocabulary, and no surface may imply an official filing, official receipt, or guaranteed outcome beyond verified evidence. |
| **P1-7 — Cross-layer verification was not executed** | **NOT OBSERVED** — No authenticated EasyFormApply end-to-end execution was captured. | **NOT OBSERVED** — This reference task did not run the full PHP suite, browser E2E suite, frontend build, formatter, static analysis, migration round-trip, live gateway transaction, email delivery test, or production-like settlement flow. The reviewed source is dirty and uncommitted. | **NOT OBSERVED** — P1: the green focused command cannot establish repository-wide, browser/runtime, or released-production readiness. | Before any separately approved implementation is merged, run the repository's required focused and full quality gates on a disposable environment and record commands, exit codes, counts, fixture identities, cleanup, and diff review. |

### 8.4 Focused executable evidence and current-state classification

The non-destructive focused command run for this reference was:

```text
php artisan test --compact tests/Feature/QuotationLifecycleTest.php tests/Feature/PaymentSnapshotIntegrityTest.php tests/Feature/CashfreeRefundLifecycleTest.php tests/Feature/DocumentAccessTest.php tests/Feature/SettlementFinancialIntegrityTest.php tests/Feature/ServicePricingTest.php tests/Feature/PricingCalculationServiceTest.php
```

Complete output from the stable current-tree rerun was retained outside the repository at `C:\Users\LENOVO\AppData\Local\Temp\servicehub-easyformapply-focused-tests-stable-2026-12-15.txt`.

| Evidence item | Label | Interpretation |
|---|---|---|
| Current focused command result | **OBSERVED** — Exit code `0`; `79 passed (359 assertions)`; duration `63.97s`. | The selected pricing, quotation, payment, refund, settlement, document-access, and pricing-calculation scope is green in the reviewed local tree. It is not release or production proof. |
| Stable-run check | **OBSERVED** — SHA-256 values for 18 watched source and focused-test files were unchanged before and after the successful run. | The recorded result was not produced while a watched file changed during execution. This is not a whole-repository change detector. |
| Covered financial integrity | **OBSERVED** — The selected suite passes fixed-price snapshot/total, payment amount/currency mismatch reconciliation, cross-booking transaction rejection, booking-snapshot divergence reconciliation, gateway-return mismatch reconciliation, verified refundable-basis classification, processing-refund reconciliation, service-specific settlement earning, and partial-refund settlement reduction. | These focused regressions support the corresponding current source behavior. Live-gateway, receipt, ledger, batch, payout, and full-suite behavior remain outside this command. |
| Covered document access | **OBSERVED** — `DocumentAccessTest` passed in the focused run. | Passing coverage supports the current signed/revocable customer, operator, provider, administrator, and approved-replacement paths. It does not prove active-assignment status checks, replacement commit authority/audit, or purge behavior. |
| Superseded same-day runs | **OBSERVED** — An earlier run against a different working-tree state exited `2` with `9 failed, 65 passed (303 assertions)` at `C:\Users\LENOVO\AppData\Local\Temp\servicehub-easyformapply-focused-tests.txt`. An intermediate run exited `2` with `3 failed, 76 passed (348 assertions)` at `C:\Users\LENOVO\AppData\Local\Temp\servicehub-easyformapply-focused-tests-final-2026-12-15.txt`; its three errors reported that `RefundService::reconcileProcessingRefund()` was undefined while that method was concurrently added to the current source file. | **NOT OBSERVED** — Those earlier failure sets are not used to classify the stable current source. The stable current-tree rerun supersedes them for this document. A further same-day intermediate artifact exists at `C:\Users\LENOVO\AppData\Local\Temp\servicehub-easyformapply-focused-tests-rerun-2026-12-15.txt` (09:45) reporting `75 passed (339 assertions)`; it is also superseded, and the focused scope grew from 75 to 79 tests before the stable run. **NOT OBSERVED** — The retained files contain no exit-code record, so the asserted exit codes (`0`, `2`) are not independently evidenced by those artifacts. |
| Verification not performed | **NOT OBSERVED** — No full-suite, browser, formatter, static-analysis, migration-round-trip, live-gateway, email-delivery, or production-like settlement run was performed for this reference task. | The document's ServiceHub conclusions must not be read as release readiness or production verification. |

---

## 9. Dependency-ordered, test-first recommendations

**NOT TRANSFERABLE** — The recommendations below are dependency-ordered for a **future separately approved** ServiceHub change. They are not a request to implement EasyFormApply behavior. Sections 9.1–9.5 consolidate contracts with focused regression coverage that is now green while identifying any broader completion work still outstanding; Sections 9.6–9.9 address remaining gaps or missing proof. A remaining-gap unit starts with a failing regression test; a preserved-contract unit retains and extends its passing coverage.

### 9.1 Preserve the canonical fee-snapshot contract

**Regression tests to retain**

- A fixed-price service produces the same immutable amount breakdown when rendered in catalogue, quoted by an administrator, accepted by a customer, paid, receipted, refunded, ledgered, and settled.
- A manual-quote service cannot also act as a fixed-price service, and a discount is rejected when the service is not discount-eligible.
- Government/third-party amounts, Digital Cafe service revenue, tax, discounts, and additional charges remain separate in every artifact.

**Implementation boundary**

Define one versioned snapshot shape and one server-side calculator. Catalogue projections, administrator quotations, customer acceptance, payment creation, receipt generation, refund calculation, ledger entries, and operator earnings must consume that shape rather than independently reconstructing totals.

**Completion evidence**

- Focused pricing/quotation/payment/refund/settlement tests pass with both fixed and manual-quote fixtures.
- A mismatch test proves an accepted snapshot cannot be silently changed.
- The browser cannot influence a payable amount or fee component.

### 9.2 Keep catalogue and quotation creation aligned

**Regression tests to retain**

- A catalogue service and its administrator quotation cannot produce different totals, currencies, fee components, or eligibility outcomes for the same server-owned service configuration.
- A discount-eligibility change or service-pricing mode conflict fails closed rather than producing two valid totals.
- Public catalogue rendering does not fail when a service lacks an approved Cafe charge.

**Implementation boundary**

Use one repository/service query and one pricing policy for catalogue projections and quotation creation. Keep manual-quote catalogue entries visibly quote-required without fabricating a fixed fee.

**Completion evidence**

- Catalogue and quotation feature tests assert identical server-calculated breakdowns.
- The invalid service/category and manual-quote cases have explicit regression coverage.
- No view calls a method or accessor that the current collection shape cannot satisfy.

### 9.3 Keep payment and receipt bound to the accepted snapshot

**Regression tests to retain**

- Payment initiation uses the accepted quotation amount/currency and rejects a mismatched local request.
- The return page reconciles the server-side gateway result and does not trust the browser success flag.
- A duplicate success callback does not create a second receipt, ledger entry, or payment transaction.
- The receipt displays the same immutable fee breakdown as the accepted quotation.

**Implementation boundary**

Keep gateway order creation outside the database transaction but inside the public JSON error boundary. Reconcile order, payment, amount, and currency server-side. Generate or reuse one receipt document idempotently.

**Completion evidence**

- Payment tests cover success, failure, expiry, duplicate callback, mismatch, and receipt reuse.
- Webhook tests use the actual Cashfree envelope shape and require valid raw-body signature verification.
- A receipt regression compares every displayed amount with the accepted snapshot.

### 9.4 Keep refund, ledger, and transaction state bound to verified gateway evidence

**Regression tests to retain**

- A local refund request, approval, manual payout, or pending gateway result cannot become terminal.
- Reconciling an already-processing refund fetches authoritative gateway status, does not issue a second refund command, and keeps pending or mismatched evidence non-terminal.
- A signed refund webhook for the wrong refund, order, payment, amount, or currency cannot change money state and instead enters reconciliation.
- A verified full refund creates exactly one reversal and changes the booking/payment/refund states consistently.
- A verified partial refund cannot be recorded as a full refund.

**Implementation boundary**

Use the stable merchant refund identifier and idempotency key for both the Cashfree command and local lookup. Treat only a matching verified gateway result as terminal. Keep unresolved refunds out of settlement.

**Completion evidence**

- Cashfree sandbox tests cover create, fetch, pending, success, partial success, rejected/cancelled, mismatch, duplicate delivery, and reconciliation paths.
- A migration round-trip proves status mapping and the indexes required by earlier rollback migrations.
- Ledger, transaction, booking, and settlement assertions run in the same focused suite.

### 9.5 Reconcile operator earnings and settlement with the snapshot

**Regression tests to retain**

- A service with a fixed operator earning, percentage-of-Cafe-charge earning, or custom earning rule produces the documented server-side amount.
- Government/third-party fees never enter operator earnings.
- A booking with an unresolved refund, unapproved amount, or mismatched snapshot is excluded from settlement.

**Implementation boundary**

Calculate operator earnings from the immutable snapshot and the approved earning rule. Keep the settlement batch, item, approval, processing, and reversal records linked to the booking and operator.

**Completion evidence**

- Settlement feature tests cover every earning rule and every exclusion condition.
- The batch total equals the sum of its item totals and links to the source ledger entries.
- A reversal is traceable without rewriting the original revenue history.

### 9.6 Close document authorization and lifecycle gaps

**First failing tests**

- A customer cannot read another customer's document — **already green in `DocumentAccessTest`**; the remaining gap in this bullet is the operator active-assignment restriction, which still needs a failing test.
- An operator can read only an active-assignment document; an admin action is separately authorized.
- A revoked signed URL fails through both download and stream paths, including a cached URL.
- Replacement authorization, staging, approval, commit, and original-file deletion are ordered and audited.
- Retention and deletion jobs remove only the files and rows covered by the approved policy and produce evidence.

**Implementation boundary**

Keep document content encrypted at rest, authorize every access path, bind signed URLs to the intended document, and treat staging and commit as separate states. Public storage must not hold identity documents, payment receipts, or completion proofs.

**Completion evidence**

- Cross-customer, wrong-operator, expired/revoked, replacement, purge, and deletion tests pass.
- Signed download and stream tests prove equivalent enforcement.
- Audit records identify actor, subject, booking, action, and outcome without exposing document content.

### 9.7 Add an immutable customer-approved submission snapshot before any external action

**First failing tests**

- A final-submission attempt without an approved snapshot is rejected.
- Changing applicant identity, service, destination category, declared inputs, fee components, total, currency, or required declaration after approval invalidates the submission and requires a new approval.
- The approval record is attributable and linked to the booking, quotation, document set, and audit trail.

**Implementation boundary**

Persist a versioned, immutable approval snapshot and make the external command consume only that snapshot. Keep external references and responses separate from the approval event.

**Completion evidence**

- Approval, re-approval, tamper, and no-approval tests pass.
- An end-to-end test proves the submitted amount and critical inputs equal the approved snapshot.
- No browser field or later operator edit can rewrite the approved version.

### 9.8 Align public disclosure and localisation with executable behavior

**First failing tests**

- Catalogue, privacy, cancellation/refund, data-deletion, and no-government-affiliation copy matches the implemented route behavior and tested state vocabulary.
- Unsupported reference services, fees, eligibility rules, retention periods, turnaround times, and official claims are absent from ServiceHub catalogue and policy data.
- A service configured for manual quotation cannot publish a fabricated fixed amount.

**Implementation boundary**

Use reviewed ServiceHub copy and Uttar Pradesh/India source data. Treat every policy claim as a contract with an implementation and test.

**Completion evidence**

- Public-route feature tests cover canonical links and truthful disclosure text.
- Catalogue data review records the authority and approval for each fee/eligibility field.
- No page labels a ServiceHub receipt as an official government receipt without verified authority evidence.

### 9.9 Verify the complete vertical slice in isolation

**First failing test**

- The isolated lifecycle fixture is pinned to one explicit tracking code; the harness fails rather than silently choosing another eligible booking.

**Required verification**

1. Focused PHP tests for pricing, payment, refund, ledger, settlement, documents, approval, and disclosure.
2. A disposable Playwright run with server identity verification, explicit fixture selection, isolated database/storage, and unconditional cleanup.
3. A rollback/reapply migration proof on a disposable database.
4. The full PHP suite, frontend build, formatter, dependency validation, and whitespace/diff checks.
5. A fresh source-grounded code/security review of the complete diff.

**Completion evidence**

- Every command exits successfully with captured counts or hashes.
- The disposable runtime leaves no owned database, storage artifact, result directory, or listening port.
- The review has no unresolved Critical or Important finding.

---

## 10. Localisation, disclosure, and policy constraints

### 10.1 Catalogue localisation boundary

- **NOT TRANSFERABLE** — Localise ServiceHub catalogue content for Uttar Pradesh and India using verified service, eligibility, fee, and policy facts. A reference entry is not evidence that the same service, fee, office, jurisdiction, or applicant category applies in ServiceHub's operating area.
- **NOT TRANSFERABLE** — Do not import Ranchi-, Jharkhand-, or reference-specific service names, government-fee values, office assumptions, turnaround times, or eligibility text without an independent source and product approval.
- **NOT TRANSFERABLE** — A catalogue service must have one server-owned pricing mode. `standard`, `manual_quote`, fixed pricing, and custom pricing must not be stored as conflicting combinations that produce different totals on different surfaces.
- **NOT TRANSFERABLE** — Discount eligibility is part of the service's server-owned pricing contract. Catalogue, quotation creation, acceptance, and the immutable snapshot must all enforce the same rule.

### 10.2 Money and government-affiliation disclosures

- **NOT TRANSFERABLE** — Present government or third-party amounts separately from Digital Cafe service revenue in catalogue, quotation, payment, receipt, refund, ledger, and operator earnings. Never label a pass-through amount as Digital Cafe income.
- **NOT TRANSFERABLE** — State that ServiceHub is an independent digital service and cyber cafe assistance platform. Do not use a government identity, seal, department name, official-receipt label, or wording that implies government authority.
- **NOT TRANSFERABLE** — Do not claim that an application is approved, filed, accepted, or guaranteed to succeed until the relevant authority or verified portal response proves it.
- **NOT TRANSFERABLE** — A Cashfree success screen, browser return redirect, WhatsApp link, or locally generated acknowledgement number is not proof of official filing, payment, delivery, or approval.

### 10.3 Policy truth table

**NOT TRANSFERABLE** — The following table is a ServiceHub publication gate. It does not transfer a reference policy or choose a new retention period, refund rule, fee, or processing promise.

| Topic | Publishable only when supported by implementation | Prohibited claim |
|---|---|---|
| Privacy and retention | The implemented encryption, authorization, download, revocation, retention, and deletion paths have passing tests and auditable evidence. | “Automatic deletion,” “zero retention,” or “secure vault” based only on UI wording or a browser purge action. |
| Cancellation and refund | The refund policy distinguishes request, review, gateway processing, verified success, partial refund, rejection, and reconciliation states and states only service-controlled timing. | A guaranteed percentage, guaranteed turnaround, “instant refund,” or promise of a gateway result ServiceHub cannot guarantee. |
| Data deletion | The customer receives a durable request record, identity/ownership verification, processing outcome, copy-by-copy purge evidence, and a retention decision. | “Erasure request recorded” without a server-side request, owner verification, purge, or receipt. |
| Receipts and acknowledgements | The receipt represents the ServiceHub transaction only, uses the immutable amount snapshot, and is downloadable only through an authorized revocable path. | “Official government receipt” for a ServiceHub-generated document without verified authority evidence. |
| Email and WhatsApp | The message identifies the booking/tracking identifier and states what is actually delivered; link initiation is described as initiation. | A sent-message, read-receipt, or delivery guarantee based only on opening a `wa.me` URL. |
| Final submission | A customer-approved immutable snapshot exists before submission, the submission itself is verified, and the resulting reference is retained. | “Filed,” “submitted,” or “approved” before the external action and evidence exist. |

### 10.4 Customer approval before external submission

**NOT TRANSFERABLE** — A future external-submission workflow, if separately approved, must follow this order:

1. Create or select the server-side service and quotation.
2. Build one immutable fee and input snapshot containing applicant identity fields, service, destination category, declared inputs, fee components, total, currency, and required declarations.
3. Present that snapshot for explicit customer approval through an authenticated or privacy-safe review surface.
4. Store the approved snapshot, approver identity, approval time, source document set, and version immutably.
5. Permit the external submission only from that approved snapshot.
6. Record the external reference, response, receipt, failure, and reconciliation evidence separately from the approval event.

**NOT TRANSFERABLE** — A browser checkbox, an operator instruction, a document upload, or a client-generated preview is not the approved snapshot.

---

## 11. Residual unknowns and prohibited assumptions

**NOT OBSERVED** — The following questions remain open because the public capture does not answer them. They must be resolved by current authoritative sources, local implementation evidence, or an approved test environment—not by analogy with EasyFormApply.

| Unknown | Label | What would resolve it |
|---|---|---|
| Whether EasyFormApply's private APIs authorize roles, ownership, assignments, documents, refunds, or deletion | **NOT OBSERVED** | Authenticated backend/API contract evidence, API authorization tests, and server logs from an authorized environment. |
| Whether EasyFormApply's `/api/upload`, `/api/tasks`, Firestore, and Cashfree endpoints accept and secure the browser requests shown in the capture | **NOT OBSERVED** | Successful and failed response captures plus server-side authorization, storage, idempotency, and signature-verification evidence. |
| Whether EasyFormApply performs server-side Cashfree amount, currency, order-association, webhook, reconciliation, or settlement checks | **NOT OBSERVED** | Gateway webhook captures, server reconciliation code/contracts, and a verified sandbox transaction. |
| Whether EasyFormApply actually executes refunds, deletes data, retains records, sends email/WhatsApp, or settles operator earnings | **NOT OBSERVED** | Durable request records, gateway transaction evidence, delivery receipts, purge evidence, and settlement records. |
| Which authority, service, fee, jurisdiction, and eligibility facts apply to ServiceHub's Uttar Pradesh/India catalogue | **NOT OBSERVED** | Current authoritative service and policy sources plus product approval of each catalogue item. |
| What retention period and deletion SLA ServiceHub can truthfully promise | **NOT OBSERVED** | An approved retention schedule, implemented purge/deletion jobs, legal/privacy review, and executable evidence. |
| Whether a government portal accepts a particular ServiceHub workflow and what reference or receipt it returns | **NOT OBSERVED** | An authorized integration test or controlled submission with verified authority evidence. |

### 11.1 Prohibited assumptions

**NOT TRANSFERABLE** — The following assumptions are invalid even when they appear plausible in the reference:

1. **NOT TRANSFERABLE** — “The browser says `paid`, so the server payment is paid.” Payment truth requires verified server-side gateway evidence.
2. **NOT TRANSFERABLE** — “The task is stored locally or in Firestore, so it is durable and authorized.” Browser persistence is neither the system of record nor proof of access control.
3. **NOT TRANSFERABLE** — “The client displayed a fee, so that fee is the accepted fee.” Only the server-owned immutable quotation snapshot is authoritative.
4. **NOT TRANSFERABLE** — “The policy promises a refund window, so ServiceHub must promise the same window.” A published reference claim is not ServiceHub's policy or a processing guarantee.
5. **NOT TRANSFERABLE** — “The completion form collected an acknowledgement number, so a government acknowledgement exists.” The field is user-entered unless independently verified.
6. **NOT TRANSFERABLE** — “The earnings counter increased, so settlement is correct.” Settlement requires server ledger, operator-share, approval, and payout evidence.
7. **NOT TRANSFERABLE** — “The deletion page displayed a success message, so data was deleted.” Durable deletion and purge evidence are required.
8. **NOT TRANSFERABLE** — “The WhatsApp link opened, so the customer was notified.” Link initiation is not delivery evidence.
9. **NOT TRANSFERABLE** — “No backend behavior was observed, so none exists.” **NOT OBSERVED** is an evidence boundary, not proof of absence.
10. **NOT TRANSFERABLE** — “A missing review handler is harmless.” An undefined handler means the corresponding transition is unverified and cannot be copied or published.

---

## 12. Local evidence index

**OBSERVED** — The index below identifies the local artifacts used to compare the public reference with ServiceHub. Paths refer to the current dirty working tree reviewed on 2026-12-15, not a released production snapshot. No Graphify artifacts or external capture directories are committed.

| Local evidence | What it establishes | Current status / limit |
|---|---|---|
| `app/Observers/BookingObserver.php` | Fixed-price automatic-quotation creation and the pricing snapshot copied back to the booking. | **OBSERVED** — Persists quotation ID/version, an immutable amount/earning snapshot, and the recalculated booking total. The focused fixed-price snapshot/total regression passed. |
| `app/Http/Controllers/QuotationController.php` | Administrator quotation rules and customer acceptance, including the accepted booking snapshot, total, history, and audit records. | **OBSERVED** — Customer acceptance persists the snapshot and total; the focused quotation-lifecycle coverage passed. |
| `app/Models/Quotation.php`; `app/Services/PricingCalculationService.php` | Quotation state, pricing breakdown, tax treatment, and service-specific operator earning rules. | **OBSERVED** — The observer and settlement calculation use the server-side pricing/earning services, and focused pricing coverage passed. **NOT OBSERVED** — The broader one-calculation contract in P1-1 is not yet proven across every financial consumer. |
| `app/Services/PricingCalculatorService.php` | A separate display/verification helper for approved Cafe charge, verified government fee, and display totals. | **OBSERVED** — No call site outside the file was found; it is not evidence of a second financial authority. |
| `app/Http/Controllers/PaymentController.php` | Payment initiation, gateway return, signed webhook dispatch, amount/currency/order checks, receipt/ledger side effects, and refund-webhook dispatch. | **OBSERVED** — Evidence mismatches enter reconciliation, and transaction lookup is bound to the booking and gateway order. The focused mismatch, cross-booking, snapshot-divergence, and gateway-return cases passed. Live-gateway behavior remains unverified. |
| `app/Services/CashfreeService.php`; `app/Services/PaymentTransitionService.php` | Installed Cashfree SDK calls, raw-body webhook signature verification, gateway field mapping, and payment/booking state separation. | **OBSERVED** — Supporting service and transition boundaries are used by the focused payment path; a live gateway transaction was not executed. |
| `app/Services/RefundService.php`; `app/Services/RefundTransitionService.php`; `app/Http/Controllers/RefundController.php` | Refund amount calculation, verified-gateway application, refund state machine, booking/payment/ledger updates, administrator reconciliation of a processing refund, status history, and audit evidence. | **OBSERVED** — Full/partial classification uses the server-calculated refundable basis, and `reconcileProcessingRefund` fetches authoritative gateway status without issuing a second refund command. The focused refund lifecycle cases passed; live sandbox execution was not performed. |
| `app/Http/Controllers/SettlementController.php` | Settlement eligibility, partial-refund reduction, service-specific earning calculation, batch/item creation, and operator-payable ledger entries. | **OBSERVED** — Focused partial-refund reduction, service-specific earning, and tax-separation cases passed. Broader batch approval, processing, reversal, and payout paths were not exercised by the focused command. |
| `app/Http/Controllers/PublicServiceController.php` | Public catalogue/custom-task intake, encrypted customer-document upload, exact-code tracking, duplicate tracking-code prevention, and no-official-filing disclosure. | **OBSERVED** — Payment screenshots are stored through `PaymentScreenshotService` (encrypted), gated on booking owner or a valid signed tracking link; see P0-1. |
| `resources/views/orders/track.blade.php` | Public tracking projection, amount/receipt/operator/document display, and demo payment UI. | **OBSERVED** — No customer/assignment factor is presented for the read surface. **OBSERVED** — The public `storage` link for payment screenshots described in earlier revisions is gone; see P0-1. |
| `app/Http/Controllers/PolicyController.php`; `resources/views/policies/data-deletion.blade.php` | Data-deletion validation, immediate document deletion, application-log entry, session-only certificate identifier, and the page's 24-hour/WhatsApp/PDF/immutable-audit/retention claims. | **OBSERVED** — The page promises more durable outcomes than the controller supplies. |
| `app/Console/Commands/PurgeExpiredDocuments.php`; `routes/console.php` | Default 30-day post-completion document purge and daily `Asia/Kolkata` schedule. | **OBSERVED** — Command and schedule exist. **NOT OBSERVED** — No focused purge/retention test was found in the reviewed set. |
| `app/Services/DocumentService.php`; `app/Services/DocumentReplacementService.php`; `app/Http/Controllers/DocumentController.php`; `app/Http/Controllers/DocumentReplacementController.php` | Encrypted storage, signed/revocable download and stream paths, customer/operator/provider/admin access, approved-replacement public access, and replacement staging/review/commit. | **OBSERVED** — Focused document-access coverage passed. Operator-assignment status and replacement commit audit/authorization remain gaps in Section 8.3. |
| `app/Http/Controllers/BookingController.php`; `resources/views/admin/bookings/process-show.blade.php` | Admin completion source-state guard, row lock/transaction, status history, actor-attributed audit, completion notification, and completion controls. | **OBSERVED** — Source reviewed; the admin-processing test was outside the focused command. |
| `routes/web.php` | Public/admin route contracts and route ordering, including tracking, payment screenshot, webhook, document, receipt, refund, and admin processing routes. | **OBSERVED** — The focused gateway-return case reached its assertion and passed. Broader route behavior was not comprehensively exercised. |
| `app/Models/Booking.php`; `database/migrations/2026_12_15_025614_add_apply_flow_fields_to_bookings_table.php` | Existing booking snapshot/financial fields and the new apply-flow fields. | **OBSERVED** — The migration adds payment-screenshot and work-start fields only; **NOT OBSERVED** — No immutable customer-approved submission snapshot was found. |
| `tests/Feature/PaymentSnapshotIntegrityTest.php` | Expected fixed-price snapshot/total, mismatch reconciliation, cross-booking transaction rejection, snapshot-divergence reconciliation, and gateway-return reconciliation. | **OBSERVED** — Passed in the current-tree focused run. |
| `tests/Feature/CashfreeRefundLifecycleTest.php` | Expected verified refund success, partial success, pending/uncertain outcomes, matching rules, nested webhook envelopes, idempotency, refundable-basis classification, and settlement exclusion. | **OBSERVED** — Passed in the 2026-12-15 11:52 focused run; this file was modified afterwards and has not been re-verified against that fingerprint. |
| `tests/Feature/SettlementFinancialIntegrityTest.php` | Expected partial-refund settlement reduction, service-specific operator earning, and tax separation. | **OBSERVED** — Passed in the 2026-12-15 11:52 focused run; this file was modified afterwards and has not been re-verified against that fingerprint. |
| `tests/Feature/DocumentAccessTest.php` | Expected signed URL ownership/use, approved-replacement public stream access, cross-customer replacement denial, and customer staging behavior. | **OBSERVED** — Passed in the focused run. |
| `tests/Feature/PaymentScreenshotSecurityTest.php` | Expected encrypted storage for payment evidence, an owner-or-signed-link write gate, no overwrite of an existing screenshot, and no public `storage` asset URL. | **NOT OBSERVED** — This file postdates the Section 8.4 focused command and is not represented as passing evidence here. It is the regression proof for the superseded P0-1 clauses and must be re-run before that row is closed. |
| `tests/Feature/QuotationLifecycleTest.php`; `tests/Feature/ServicePricingTest.php`; `tests/Feature/PricingCalculationServiceTest.php` | Quotation lifecycle, service-pricing, tax, and earning-rule expectations included in the focused command. | **OBSERVED** — Passed in the focused run. `QuotationLifecycleTest` was modified after the 2026-12-15 11:52 run and has not been re-verified against that fingerprint; `ServicePricingTest` and `PricingCalculationServiceTest` predate it. |
| `tests/Feature/RefundControllerTest.php`; `tests/Feature/RefundMigrationSafetyTest.php`; `tests/Feature/AdminBookingProcessingTest.php`; `tests/Feature/BookingEmailNotificationTest.php`; `tests/Feature/OrderTrackingTest.php`; `tests/Feature/PublicServiceCatalogTest.php` | Refund authorization/migration, admin completion/notification, tracking, and catalogue expectations outside the focused command. | **NOT OBSERVED** — These files were not run in the focused command and are not represented as passing evidence here. |
| `e2e-tests/support/run-disposable.mjs`; `e2e-tests/support/disposable-runtime.mjs`; `e2e-tests/support/fixture-pin.mjs`; `e2e-tests/support/global-setup.ts`; `e2e-tests/digital-cafe-lifecycle.spec.ts` | Disposable runtime identity, port ownership, explicit fixture selection, password fail-closed behavior, cleanup, and an intended quotation-to-settlement browser journey. | **NOT OBSERVED** — The browser/E2E suite was not executed for this reference task. |
| `docs/IMPLEMENTATION_PROGRESS.md` | Dated implementation and verification log. | **OBSERVED** — Supporting evidence only; not a substitute for current source or executable tests. |
| `docs/EASYFORMAPPLY_REFERENCE_LOGIC.md` | Earlier exploratory reference artifact. | **OBSERVED** — Preserve for provenance; use this document for the final reference-only decision and evidence labels. |
| `docs/rea/SERVICEHUB_GAP_MATRIX.md` | Older investigation material. | **OBSERVED** — Historical/stale where it conflicts with the current dirty tree, source, or focused test output; re-verify before reuse. |

### 12.1 External capture locations

| Capture | Location | Integrity |
|---|---|---|
| Hashed first-party corpus (`P`) | `C:\Users\LENOVO\AppData\Local\Temp\opencode\easyformapply-2026-12-14` | **OBSERVED** — SHA-256 values are listed in Sections 3.2 and 3.4. |
| Live HTML snapshot (`L`) | `C:\Users\LENOVO\AppData\Local\Temp\opencode\easyformapply-live-2026-12-14` | **OBSERVED** — Public-page evidence only; the matching-page relationships are described in Section 4. |

### 12.2 Reference-document authority

- **OBSERVED** — This document is the canonical reference-only EasyFormApply comparison and ServiceHub remediation-priority reference for this change set.
- **OBSERVED** — `docs/EASYFORMAPPLY_REFERENCE_LOGIC.md` remains a historical exploratory artifact.
- **OBSERVED** — `docs/rea/SERVICEHUB_GAP_MATRIX.md` remains historical/stale unless its claims are re-verified against the current source and tests.
- **NOT TRANSFERABLE** — No document in this repository authorizes implementation of EasyFormApply behavior.
