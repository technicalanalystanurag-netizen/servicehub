# Unknown Behavior — EasyFormApply Public Website

**Investigation date:** 2026-12-12  
**Tool:** REA 6.10.1 + agent-browser (Chrome 158.0.8127.107)  
**Method:** CDP passive inspection, driven browser scenarios, static bundle analysis, DOM interaction  
**Scope:** Public pages only — no authentication, CAPTCHA bypass, admin/agent access, or private data access

---

## 1. Categorically Unknown (Access-Protected)

### 1.1 Admin Portal (`/admin/`)
- **Access:** Requires authentication (`#adminAuthModal`)
- **Observed:** Login modal structure only (name, email, password, confirm password)
- **Unknown:**
  - Dashboard layout and metrics
  - Service catalog CRUD UI (`#adminServiceForm` observed in DOM but not exercised)
  - Task management (assignment, status override, bulk actions)
  - Operator management (creation, role assignment, performance)
  - Analytics/revenue reports
  - Settings (pricing, categories, checklists, notifications)
  - Audit logs
  - Backup/restore

### 1.2 Operator Portal (`/agent/`)
- **Access:** Requires authentication (`#agentAuthModal`)
- **Observed:** Login/registration modal structure (email, password, signup fields)
- **Unknown:**
  - Task queue (assigned, available, completed)
  - Form filling interface (official portal automation)
  - Document viewer (citizen uploads)
  - Communication with citizen (notes, WhatsApp notify)
  - Completion workflow (`#adminCompleteModal` observed but operator equivalent unknown)
  - Earnings/payout dashboard
  - Schedule/availability management
  - Performance metrics (completion rate, avg time, ratings)

### 1.3 Authenticated User Features
- **My Applications:** Persistent dashboard across devices (Firestor sync)
- **Saved forms/drafts:** Not observed in public UI
- **Payment history:** Not observed
- **Profile management:** Not observed
- **Notification preferences:** Not observed

---

## 2. Behavior Inferred from Static Code Only (Not Observed at Runtime)

### 2.1 Form Submission & Task Creation
| Function | Static Evidence | Runtime Unknowns |
|---|---|---|
| `handleIntakeSubmit()` | app.js line 1237, service-intake.js | Payload validation, error handling, duplicate detection |
| `uploadFiles()` | service-intake.js | Chunked upload, progress, failure retry, max size |
| `createTask()` | app.js line 1418 | ID generation, Firestore write, local cache update |
| `openReceiptModal()` | app.js | Receipt PDF generation (client vs server) |
| Tracking code generation | Inferred from `normalizeTrackingCode()` | Collision handling, uniqueness guarantee |

### 2.2 Payment Flow (Cashfree)
| Step | Static Evidence | Runtime Unknowns |
|---|---|---|
| `createCashfreeOrder()` | app.js line 11429 | Amount calculation, metadata, webhook registration |
| `verifyCashfreePayment()` | app.js line 11458 | Signature verification, idempotency, failure handling |
| Cashfree SDK init | `https://sdk.cashfree.com` loaded | Hosted fields vs embedded, error codes |
| Payment status sync | Inferred | Real-time update to task, operator notification |

### 2.3 Operator Assignment & Workflow
| Aspect | Static Evidence | Runtime Unknowns |
|---|---|---|
| Task queue polling | `/api/tasks` fetch in app.js | Assignment algorithm (round-robin, skill-based, location) |
| Operator acceptance | Inferred from `#adminCompleteModal` | Timeout, re-assignment, workload balancing |
| Form filling automation | Not in static code | Browser automation vs manual, success rate |
| Official portal errors | Not in static code | Retry logic, fallback, citizen notification |

### 2.4 Document Handling
| Aspect | Static Evidence | Runtime Unknowns |
|---|---|---|
| `/api/upload` response | `uploadFiles()` in service-intake.js | File ID format, storage backend, CDN |
| Encrypted vault | Privacy Policy claim | Encryption algorithm, key management, access control |
| Auto-deletion trigger | "Queued for auto-deletion" | TTL, cron job, event-driven, failure handling |
| Self-service purge | `/data-deletion/` form | Verification (code+mobile), async vs sync, confirmation |
| Replacement staging | `stagedAdditionalTrackFiles` | Commit timing, conflict resolution, operator review |

### 2.5 Real-Time Sync (Firestore)
| Aspect | Static Evidence | Runtime Unknowns |
|---|---|---|
| Listen channel | 6 transactions to `firestore.googleapis.com/Listen/channel` | Reconnection logic, offline queue, conflict resolution |
| `getTasks()` local cache | Referenced in `performOrderLookup()` | Storage (localStorage vs IndexedDB), TTL, size limit |
| Cross-device sync | Firestore fallback in lookup | Latency, offline support, merge strategy |
| Real-time status updates | Status badge elements in DOM | Push vs poll, subscription management |

---

## 3. Behavior Not Covered by Static Analysis

### 3.1 Dynamic/Computed URLs
- **Constructed endpoints:** Template strings with variables not captured as literals
- **Pagination/cursor URLs:** Not present in static strings
- **Webhook callback URLs:** Cashfree, Firebase Functions not in client bundle

### 3.2 Server-Side Logic
| Domain | Unknown |
|---|---|
| Task validation rules | Required fields, format, business rules |
| Duplicate detection | Same citizen + same service within timeframe |
| Pricing calculation | Base fee + document count + urgency + location |
| Tax/GST handling | Invoice generation, compliance |
| Refund eligibility | Policy text only; actual criteria, approval flow |
| SLA enforcement | Operator response time, completion deadlines |

### 3.3 Error Handling & Edge Cases
| Scenario | Unknown |
|---|---|
| Network offline during submission | Queue, retry, user notification |
| Official portal down/maintenance | Fallback, citizen communication, SLA pause |
| Payment gateway timeout | Order expiry, refund, status |
| File upload virus/malware | Scanning, quarantine, rejection |
| Tracking code collision | `TDP-XXXX-XXXX` uniqueness guarantee |
| Concurrent task edits | Operator + citizen simultaneous changes |
| Data deletion during processing | Purge request while operator working |

### 3.4 Security & Compliance
| Aspect | Unknown |
|---|---|
| Authentication | JWT, session, Firebase Auth, custom |
| Authorization | Role-based (admin, operator, citizen), resource ownership |
| Audit logging | Admin actions, operator actions, data access |
| Encryption at rest | Vault, Firestore, backups |
| Key rotation | Schedule, algorithm, HSM |
| Penetration testing | Frequency, scope, remediation |
| DPDP compliance | Data Protection Officer, breach notification |

---

## 4. Behavior Contradicted by Evidence (Observed vs Claimed)

| Claim (Policy/FAQ) | Observed Evidence | Status |
|---|---|---|
| "Official government receipt slip directly on WhatsApp" | WhatsApp link in footer/contact; no API observed | **Unverified** |
| "Auto-deletion after receipt delivery" | Policy claim; no deletion trigger observed | **Unverified** |
| "Encrypted temporary vault" | Policy claim; no crypto observed | **Unverified** |
| "Never sell, rent, or monetize citizen data" | AdSense + Facebook SDK + Google Analytics present | **Partial conflict** (third-party tracking exists) |
| "Nominal technical service fee (₹30–₹120)" | Prices observed: ₹60, ₹80, ranges match | **Consistent** |
| "Not affiliated with any government agency" | Explicit in FAQ #2, Terms Section 1 | **Consistent** |
| "No guarantee of selection" | FAQ #6, Terms Section 4 | **Consistent** |
| "Separation of fees" | Terms Section 2, FAQ #2 | **Consistent** |

---

## 5. Missing Pages / Features (Linked but Not Inspected)

| Page / Feature | Link Source | Reason Not Inspected |
|---|---|---|
| `/how-it-works/` | Footer, homepage | Linked but not visited |
| `/about/` | Footer | Linked but not visited |
| `/ranchi/` | Footer, exam desks | Linked but not visited |
| `/jharkhand-government-exam-form-filling/` | Exam desks | Linked but not visited |
| `/jpsc-form-filling/` | Exam desks | Linked but not visited |
| `/jssc-form-filling/` | Exam desks | Linked but not visited |
| `/ssc-exam-form-filling/` | Exam desks | Linked but not visited |
| `/ssc-cgl-form-filling/` | Exam desks | Linked but not visited |
| `/upsc-exam-form-filling/` | Exam desks | Linked but not visited |
| `/bihar-government-exam-form-filling/` | Exam desks | Linked but not visited |
| `/services/entrance-exam-form-filling/` | Service catalog | Linked but not visited |
| `/services/college-admission-form-filling/` | Service catalog | Linked but not visited |
| `/services/scholarship-services/` | Service catalog | Linked but not visited |
| `/services/government-scheme-services/` | Service catalog | Linked but not visited |
| `/services/passport-services/` | Service catalog | Linked but not visited |
| `/services/document-and-pdf-services/` | Service catalog | Linked but not visited |
| `/services/custom-digital-tasks/` | Service catalog | Linked but not visited |
| 7 remaining individual service guides | Service catalog | 2 of 9 inspected (PAN, Competitive) |

---

## 5. Dynamic UI States Not Exercised

| State | Trigger | Not Tested |
|---|---|---|
| Loading spinners | Form submission, payment, lookup | No real submission |
| Validation errors (inline) | Invalid email, phone, required fields | No invalid input submitted |
| Payment success/failure | Cashfree callback | No payment initiated |
| Task status transitions | Operator actions | No operator access |
| Document replacement commit | Staged → confirmed | No staging exercised |
| Self-service purge success | `/data-deletion/` submit | No purge requested |
| Cross-device sync | Firestore real-time | Single browser only |
| Offline/online toggle | Network loss | Not simulated |
| Rate limiting / 429 | Rapid requests | Not tested |
| CSP violations | Inline scripts, eval | Not triggered |

---

## 6. Third-Party Integrations (Behavior Unknown)

| Integration | Observed | Behavior Unknown |
|---|---|---|
| Cashfree Payments | SDK load, endpoints | Checkout flow, webhooks, refunds, disputes |
| Firebase/Firestore | Listen channel, doc lookup | Auth, rules, functions, hosting |
| Google AdSense | Script loads | Ad targeting, revenue, consent mode |
| Facebook SDK | Script load | Login, sharing, pixel tracking |
| Google Fonts / Tailwind CDN | Resource loads | Performance, fallback, privacy |
| QR Server | Image request | Generation params, caching |
| WhatsApp Business API | Link only | Template messages, opt-in, delivery receipts |

---

## 7. Confidence Matrix: Known vs Unknown

| Category | Known (Observed) | Inferred (Static) | Unknown (Not Observed) |
|---|---|---|---|
| Public UI (homepage, catalog, hubs, guides, policies, contact) | ✅ Complete | — | — |
| Public forms (7 modals, contact, tracking, quick track) | ✅ DOM structure | Validation, submission | Server processing |
| Tracking code format & lookup | ✅ Format, normalization | Priority (local→Firestore) | Real codes, collisions |
| Document upload UI | ✅ Inputs, accept types | Endpoint, flow | Server storage, deletion |
| Payment integration | SDK load, endpoints | Flow (inferred) | Actual transaction |
| Admin/Operator portals | ✅ Login modals only | — | All authenticated features |
| Real-time sync | Firestore Listen channel | Local cache + fallback | Conflict resolution, offline |
| Document auto-deletion | Policy claim | — | Trigger, timing, verification |
| Third-party tracking | AdSense, FB, GA scripts | — | Data shared, consent |
| Security headers | Not captured | — | CSP, HSTS, cookies |
| Error handling | Toast function | Static calls | Runtime behavior |

---

## 8. Risk Assessment for ServiceHub Implementation

| Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|
| Tracking code collision | Low (2.8T combos) | High (data leakage) | Use UUIDv7 or add checksum |
| Auto-deletion not working | Medium | High (privacy violation) | Implement explicit TTL + audit log |
| Payment webhook failure | Medium | High (revenue loss) | Idempotency keys, retry queue, manual reconciliation |
| Firestore sync conflict | Low | Medium (data inconsistency) | Last-write-wins + manual merge UI |
| Third-party tracking violation | High (AdSense/FB present) | Medium (DPDP) | Consent mode v2, disable for logged-in |
| Official portal changes | High (external dependency) | High (submission failure) | Abstraction layer, monitoring, fallback |
| Operator assignment fairness | Unknown | Medium (operator churn) | Transparent algorithm, metrics |
| Document replacement race | Low | Medium (wrong doc submitted) | Optimistic locking, operator confirmation |

---

## 9. Recommendations for ServiceHub

1. **Implement explicit tracking code format** with checksum (e.g., `SHUB-XXXX-XXXX-X` with Luhn)
2. **Build document vault with:** AES-256 encryption, TTL-based auto-deletion, audit log, self-service purge API
3. **Design payment flow with:** Idempotency keys, webhook signature verification, manual refund capability
4. **Create operator dashboard with:** Task queue, form automation, document viewer, communication log
5. **Admin panel with:** Service CRUD, operator management, analytics, audit log
6. **Real-time sync via:** WebSocket (Socket.io) or Server-Sent Events (simpler than Firestore)
7. **Consent management for:** AdSense, Facebook, Analytics (GDPR/DPDP compliant)
8. **Comprehensive error handling:** User-facing messages, retry logic, dead letter queue
9. **Observability:** Structured logging, distributed tracing, metrics (latency, error rate, conversion)
10. **Security:** CSP, HSTS, secure cookies, rate limiting, input validation, penetration testing

---

## 10. Evidence Gaps Summary

| Gap | Severity | Action for ServiceHub |
|---|---|---|
| No real tracking code tested | High | Generate test codes in staging, verify lookup |
| No form submission tested | High | Implement end-to-end test with synthetic data |
| No payment flow tested | High | Use Cashfree test mode, verify webhooks |
| No admin/operator access | High | Build auth + role-based access from scratch |
| Auto-deletion unverified | High | Implement with explicit TTL + monitoring |
| Cross-device sync unverified | Medium | Test with multiple browsers/devices |
| Document replacement flow | Medium | Build staging → commit with operator review |
| Third-party consent | High (legal) | Implement CMP (Consent Management Platform) |
| Rate limiting / abuse protection | Medium | Implement from day one |
| Observability / debugging | Medium | Structured logs, tracing, metrics |
