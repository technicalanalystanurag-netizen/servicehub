# Public Network Observations — EasyFormApply Public Website

**Investigation date:** 2026-12-12  
**Tool:** REA 6.10.1 `capture_browser_scenario` + `analyze_web_bundle` + browser automation  
**Method:** CDP network capture during driven browser scenario, static bundle endpoint analysis  
**Scope:** Public network behavior only — no authentication, CAPTCHA bypass, admin/agent access, or private data access

---

## 1. REA Browser Scenario Capture (Primary Evidence)

### 1.1 Scenario: Synthetic Tracking Lookup
**Evidence ID:** `ev_ad4829e3a439d1c0dce16c49783fee69602c83cfa5ec11021c89b18ea2952a91`  
**Duration:** 19,089 ms  
**Steps:** 4 (all completed)  
**Network Transactions:** 55  
**Capture Config:** DOM, accessibility, URL, screenshot at end; network events with response bodies

### 1.2 Transactions by Origin

| Origin | Transactions | Resource Types | Notes |
|---|---|---|---|
| `https://firestore.googleapis.com` | 6 | fetch (Listen channel) | Real-time Firestore sync via long-polling |
| `https://easyformapply.com` | 11 | document, script, stylesheet, xhr, fetch | Main site resources |
| `https://fonts.googleapis.com` | 1 | stylesheet | Google Fonts CSS |
| `https://fonts.gstatic.com` | 15 | font | Google Fonts binary (woff2) |
| `https://cdn.tailwindcss.com` | 2 | script | Tailwind CDN |
| `https://connect.facebook.net` | 2 | script | Facebook SDK |
| `https://pagead2.googlesyndication.com` | 4 | script, iframe | Google AdSense |
| `https://googleads.g.doubleclick.net` | 2 | script | Google Ads |
| `https://ep1.adtrafficquality.google` | 2 | script | Ad traffic quality |
| `https://ep2.adtrafficquality.google` | 3 | script | Ad traffic quality |
| `https://sdk.cashfree.com` | 1 | script | Cashfree payment SDK |
| `https://api.qrserver.com` | 1 | image | QR code generation |
| `https://www.google.com` | 1 | script | Google services |
| `https://www.gstatic.com` | 4 | script, font | Google static assets |

### 1.3 Key Observations

#### Firestore Listen Channel (6 transactions)
- **Pattern:** Long-polling HTTP/2 to `https://firestore.googleapis.com/google.firestore.v1.Firestore/Listen/channel`
- **Parameters:** `VER=8`, `database=projects%2Fproject-2-8d3ef%2Fdatabases%2F(default)`, `RID`, `SID`, `AID`, `zx`
- **Behavior:** Real-time sync for task updates across devices
- **Authentication:** `X-HTTP-Session-Id` header, no Authorization Bearer in captured requests
- **Response:** Streaming protocol (not standard JSON)

#### EasyFormApply API (Inferred from static bundle, not observed in scenario)
- **Endpoints from static analysis:** `/api/upload`, `/api/tasks`, `/api/cashfree/create-order`, `/api/cashfree/verify-order`, `/api/services`, `/api/auth/admin`, `/api/auth/agent`
- **Not observed in scenario:** Scenario only did tracking lookup (no form submission, no payment)

#### Third-Party Services
| Service | Purpose | Domains |
|---|---|---|
| Google Fonts | Typography | `fonts.googleapis.com`, `fonts.gstatic.com` |
| Tailwind CSS | Utility CSS (CDN) | `cdn.tailwindcss.com` |
| Facebook SDK | Social integration | `connect.facebook.net` |
| Google AdSense | Advertising | `pagead2.googlesyndication.com`, `googleads.g.doubleclick.net` |
| Ad Traffic Quality | Ad validation | `ep1.adtrafficquality.google`, `ep2.adtrafficquality.google` |
| Cashfree | Payment gateway | `sdk.cashfree.com` (SDK), API endpoints inferred |
| QR Server | QR code generation | `api.qrserver.com` |
| Google Static | Various | `www.google.com`, `www.gstatic.com` |

---

## 2. Static Bundle Endpoint Analysis (REA `analyze_web_bundle`)

### 2.1 Evidence
**Evidence ID:** `ev_51f861c181418369994dcc53a3db9cba2fb471918816c0271ee742c205ac89d3`  
**Scripts Analyzed:** 8  
**Endpoint Candidates:** 13

### 2.2 Endpoint Candidates (String Literals in JS)

| Endpoint | Mechanism | Script | Line(s) | Inferred Purpose |
|---|---|---|---|---|
| `/api/upload` | `call:fetch` | service-intake.js | 595 | File upload |
| `/api/tasks` | `call:fetch` | service-intake.js | 945 | Task CRUD |
| `/api/cashfree/create-order` | `call:fetch` | service-intake.js | 1041 | Payment order creation |
| `/api/cashfree/verify-order` | `call:fetch` | service-intake.js | 1069 | Payment verification |
| `/api/tasks` | `call:fetch` | app.js | 1237 | Task CRUD |
| `/api/agents` | `call:fetch` | app.js | 1418 | Operator management |
| `/api/auth/admin` | `call:fetch` | app.js | 1885 | Admin authentication |
| `/api/upload` | `call:fetch` | app.js | 6285 | File upload |
| `/api/services` | `call:fetch` | app.js | 7061 | Service catalog |
| `/services.json` | `call:fetch` | app.js | 7080 | Static service data |
| `/api/auth/agent` | `call:fetch` | app.js | 8615 | Operator authentication |
| `/api/cashfree/create-order` | `call:fetch` | app.js | 11429 | Payment order creation |
| `/api/cashfree/verify-order` | `call:fetch` | app.js | 11458 | Payment verification |

### 2.3 Limitations
- **String literals only:** Dynamic/constructed URLs not captured
- **No runtime verification:** Candidates may be dead code, conditional, or never executed
- **No request/response shapes:** Static analysis cannot infer payloads
- **Authentication unknown:** Headers, tokens not visible in static strings
- **Error handling unknown:** Retry, timeout, fallback not inferable

---

## 3. Resource Loading Patterns

### 3.1 Critical Path Resources (Homepage)
1. **HTML Document** → `https://easyformapply.com/`
2. **Stylesheets:**
   - `https://cdn.tailwindcss.com` (Tailwind CDN)
   - `https://fonts.googleapis.com/css2?family=...` (Google Fonts CSS)
3. **Scripts (async/defer):**
   - `https://cdn.tailwindcss.com` (Tailwind compiler)
   - `https://connect.facebook.net/en_US/sdk.js` (Facebook SDK)
   - `/animations.js?v=3.3` (Local, 4.27 KB)
   - `/service-intake.js?v=3.9.1-fix` (Local, 63.78 KB)
   - `/pixel-config.js` (Local, 2.98 KB)
   - `/app.js?v=3.9.2-services-fix` (Local, 577.46 KB)
4. **Fonts (15 requests):**
   - `https://fonts.gstatic.com/s/...` (woff2, multiple families)
5. **Images:**
   - Logo, service icons (local)
6. **Third-Party (async):**
   - Google AdSense, Facebook SDK, Cashfree SDK

### 3.2 Resource Sizes (from static bundle)
| Script | Size | Purpose |
|---|---|---|
| `animations.js?v=3.3` | 4,270 bytes | Scroll reveals, micro-interactions |
| `service-intake.js?v=3.9.1-fix` | 63,779 bytes | Intake forms, file upload, tracking |
| `pixel-config.js` | 2,977 bytes | Tracking pixels config |
| `app.js?v=3.9.2-services-fix` | 577,461 bytes | Main application logic |
| Inline scripts (4x) | 64 bytes each | Config/initialization |

---

## 4. Payment Network Behavior (Inferred)

### 4.1 Cashfree Integration
- **SDK Load:** `https://sdk.cashfree.com` (1 transaction in scenario)
- **Endpoints (static):**
  - `/api/cashfree/create-order` → Creates payment order
  - `/api/cashfree/verify-order` → Verifies payment callback
- **Flow (inferred):**
  1. User submits application → task created with `pending_payment` status
  2. Frontend calls `/api/cashfree/create-order` with amount, order ID
  3. Cashfree returns `payment_session_id` / order token
  4. Cashfree hosted checkout / embedded form renders
  4. User completes payment → Cashfree webhook → `/api/cashfree/verify-order`
  5. Server verifies signature → updates task to `payment_completed`
  6. Operator assignment proceeds

### 4.2 Security (Inferred)
- Cashfree SDK handles PCI compliance
- Webhook signature verification on server
- No card data touches EasyFormApply servers (hosted fields)

---

## 5. Real-Time & WebSocket Behavior

### 5.1 Firestore Listen Channel (Not WebSocket)
- **Protocol:** HTTP/2 long-polling (not WebSocket)
- **Endpoint:** `https://firestore.googleapis.com/google.firestore.v1.Firestore/Listen/channel`
- **Pattern:** Client opens channel → Server holds connection → Pushes updates → Client reconnects
- **Parameters:** `RID` (request ID), `SID` (session ID), `AID` (ack ID), `zx` (cache buster)

### 5.2 No Native WebSockets Observed
- No `ws://` or `wss://` connections in scenario
- No Socket.io, SignalR, or raw WebSocket traffic
- Real-time via Firestore long-polling only

---

## 6. Ad & Analytics Network Behavior

### 6.1 Google AdSense (4 transactions)
- **Domains:** `pagead2.googlesyndication.com`, `googleads.g.doubleclick.net`
- **Resources:** Ad scripts, iframe ad units
- **Cookies:** DoubleClick, Google Ads cookies (not captured in scenario)

### 6.2 Ad Traffic Quality (5 transactions)
- **Domains:** `ep1.adtrafficquality.google`, `ep2.adtrafficquality.google`
- **Purpose:** Bot detection, ad fraud prevention

### 6.3 Facebook SDK (2 transactions)
- **Domain:** `connect.facebook.net`
- **Purpose:** Social plugins, login, tracking pixel

### 6.4 Google Analytics / Tag Manager
- **Not directly observed** in scenario (may be in inline scripts)
- **Likely present:** `gtag`, `dataLayer` in inline scripts (not captured in static bundle)

---

## 7. Security Headers & Cookies (Observed in Scenario)

### 7.1 Response Headers (Sample)
| Header | Value | Notes |
|---|---|---|
| `content-security-policy` | Not observed in scenario | May be present on main document |
| `x-frame-options` | Not observed | |
| `strict-transport-security` | Not observed | HTTPS enforced |
| `access-control-allow-origin` | `*` (on some API) | CORS on Firebase endpoints |
| `access-control-allow-credentials` | `true` (on Firestore) | Credentials allowed |

### 7.2 Cookie Behavior
- **Not captured in scenario** (cookies excluded from network capture config)
- **Likely cookies:** Session, Firebase auth, AdSense, DoubleClick, Facebook
- **Tracking code persistence:** localStorage/IndexedDB (not cookies)

---

## 8. Performance Indicators (Scenario)

| Metric | Value |
|---|---|
| Scenario duration | 19,089 ms |
| Network transactions | 55 |
| Unique origins | 14 |
| Firestore Listen transactions | 6 (long-polling) |
| Font loads | 15 (Google Fonts) |
| Ad/Analytics transactions | 11 |
| Main document load | ~9,109 ms (step 0) |
| Fill + click + wait | ~3,000 ms (steps 1-3) |
| Settle wait | 3,853 ms (step 4) |

---

## 9. Confidence Matrix

| Observation | Confidence | Evidence |
|---|---|---|
| Firestore long-polling for real-time sync | **Observed** | 6 transactions to `firestore.googleapis.com/Listen/channel` |
| Static endpoint candidates (13) | **Observed (static)** | REA `analyze_web_bundle` string literal extraction |
| Payment via Cashfree | **Inferred (static)** | SDK load + endpoint candidates |
| Google Fonts / Tailwind CDN | **Observed** | Direct transactions in scenario |
| AdSense / Facebook SDK | **Observed** | Transactions in scenario |
| Actual API payloads | **Unknown** | Not captured (scenario config: response_body only, no form submissions) |
| Authentication headers | **Unknown** | Not visible in captured transactions |
| Error responses | **Unknown** | No error-triggering actions in scenario |
| Rate limiting | **Unknown** | Not tested |
| WebSocket usage | **Not observed** | No ws:// connections; Firestore uses long-polling |

---

## 10. Limitations

1. **Single scenario only:** Tracking lookup with synthetic code; no form submission, payment, admin actions
2. **No authenticated traffic:** Admin/operator portals not accessed
3. **Request bodies not captured:** Config had `request_body: false`
4. **Cookies excluded:** Not in network capture
5. **Static endpoints unverified:** String literals may be dead code
6. **Dynamic URLs missed:** Constructed URLs not in static analysis
7. **Error paths unobserved:** No 4xx/5xx responses captured
8. **Real tracking code not used:** Synthetic invalid code only
9. **Cross-device sync not exercised:** Firestore fallback only
10. **Payment flow completely unobserved:** SDK loaded but no transaction initiated

---

## 11. REA Evidence References

| Evidence | ID | Description |
|---|---|---|
| Browser scenario capture | `ev_ad4829e3a439d1c0dce16c49783fee69602c83cfa5ec11021c89b18ea2952a91` | 55 transactions, 19s duration |
| Static bundle analysis | `ev_51f861c181418369994dcc53a3db9cba2fb471918816c0271ee742c205ac89d3` | 13 endpoint candidates from 8 scripts |
| Exported scripts | `C:\Users\LENOVO\AppData\Local\Temp\opencode\rea-easyformapply-homepage-scripts-v2\files` | 8 scripts for manual analysis |
| Page inspection | `ev_d3ae0c88747ea99ea2a7d40e6e146eb44f9b261e17dc8f452dc876d90cfa75b5` | DOM + resource inventory |

---

## 12. Suggested Network Tests for ServiceHub

| Test | Description |
|---|---|
| Form submission → `/api/tasks` | Verify payload shape, response tracking code |
| File upload → `/api/upload` | Verify multipart handling, file ID return |
| Payment order → `/api/cashfree/create-order` | Verify order creation, session ID |
| Payment verify → `/api/cashfree/verify-order` | Verify webhook signature validation |
| Firestore sync | Verify real-time task updates across tabs |
| AdSense integration | Verify ad slots render, no console errors |
| CORS headers | Verify API allows frontend origin |
| Rate limiting | Verify 429 on rapid requests |
| Error handling | Verify 4xx/5xx shapes, user-facing messages |
