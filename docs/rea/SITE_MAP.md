# Site Map — EasyFormApply Public Website

**Investigation date:** 2026-12-12  
**Tool:** REA 6.10.1 + agent-browser (Chrome 158.0.8127.107)  
**Method:** CDP passive inspection, driven browser scenarios, static bundle analysis  
**Scope:** Public pages only — no authentication, CAPTCHA bypass, admin/agent access, or private data access

## 1. Global Navigation Structure

### Header (persistent across all pages)
- **Logo/Brand:** "EasyFormApply – Online Cyber Cafe & Form Filling Desk" → `/`
- **Primary Nav Links:**
  - Services → `#servicesCatalog` (in-page anchor)
  - Service Hubs → `/services/`
  - How It Works → `#howItWorksSection` (in-page anchor)
- **Action Buttons:**
  - Custom Tasks → opens custom task intake form
  - 🔍 Track Order → opens tracking modal
  - Start My Task → opens service intake form
  - Operator Portal → `/agent` (operator login page)
  - Admin Portal → `/admin` (admin login page)

### Footer (persistent across all pages)
- **Brand:** "EasyFormApply – Online Cyber Cafe & Form Filling Desk HANDCRAFTED CYBER CAFE DESK • KOKAR, RANCHI"
- **Column: Our Services**
  - Competitive Exam Forms → `/services/competitive-exam-form-filling/`
  - Entrance Exam Forms → `/services/entrance-exam-form-filling/`
  - College Admissions → `/services/college-admission-form-filling/`
  - Scholarships (e-Kalyan) → `/services/scholarship-services/`
  - Govt Schemes & DBT → `/services/government-scheme-services/`
  - Passport & Certificates → `/services/passport-services/`
  - PAN Card Services → `/services/pan-card-services/`
  - All Services ➔ → `/services/`
- **Column: Exam Desks**
  - Jharkhand Exam Hub → `/jharkhand-government-exam-form-filling/`
  - JPSC Civil Services → `/jpsc-form-filling/`
  - JSSC CGL & Police → `/jssc-form-filling/`
  - SSC Exam Hub → `/ssc-exam-form-filling/`
  - SSC CGL Form Filling → `/ssc-cgl-form-filling/`
  - UPSC Online Desk → `/upsc-exam-form-filling/`
  - Bihar Govt Exams → `/bihar-government-exam-form-filling/`
  - Ranchi Local Guide ➔ → `/ranchi/`
- **Column: Policies & Info**
  - Privacy Policy → `/privacy/`
  - Terms of Service → `/terms/`
  - Refund Policy → `/refund-cancellation-policy/`
  - Data Deletion → `/data-deletion/`
  - About Us → `/about/`
  - How It Works → `/how-it-works/`
  - Contact Desk → `/contact/`
- **Column: Desk & Contact**
  - Address: Tunki Toli, Kokar, Ranchi, Jharkhand - 834001 (Google Maps link)
  - Phone: +91 92969 75194 (tel: link)
  - WhatsApp: `https://wa.me/919296975194?text=Namaste%20easyformapply%2C%20I%20need%20help%20with%20cyber%20cafe%20work`
- **Bottom bar:** Privacy Policy | Terms of Service | Refund Policy | Contact Desk | Operator Desk → `/agent` | Admin Portal → `/admin`

## 2. Page Inventory

| # | URL | Title | Category | Evidence Source |
|---|---|---|---|---|
| 1 | `/` | EasyFormApply – Online Cyber Cafe & Govt Form Filling Services in Ranchi & India | Homepage | REA `inspect_web_page`, `capture_web_screenshot`, `analyze_web_bundle`, browser automation |
| 2 | `/services/` | All Online Form Filling Services \| EasyFormApply Digital Desk | Service Catalog | REA `inspect_web_page`, `capture_web_screenshot`, browser automation |
| 3 | `/services/identity-and-address-proof/` | Identity & Address Proof Services (पहचान व पता प्रमाण) \| EasyFormApply | Category Hub | REA `inspect_web_page`, `capture_web_screenshot`, browser automation |
| 4 | `/services/government-certificates/` | Government Certificate Services (सरकारी प्रमाण पत्र) \| EasyFormApply | Category Hub | REA `inspect_web_page`, `capture_web_screenshot`, browser automation |
| 5 | `/services/government-schemes/` | Government Scheme Registrations (सरकारी योजनाएं) \| EasyFormApply | Category Hub | REA `inspect_web_page`, `capture_web_screenshot`, browser automation |
| 6 | `/services/education-and-exams/` | Educational & Examination Services (परीक्षा व दाखिला) \| EasyFormApply | Category Hub | REA `inspect_web_page`, `capture_web_screenshot`, browser automation |
| 7 | `/services/travel-and-ticketing/` | Travel & Ticketing Services (यात्रा एवं टिकट) \| EasyFormApply | Category Hub | REA `inspect_web_page`, `capture_web_screenshot`, browser automation |
| 8 | `/services/employment-and-jobs/` | Employment & Jobs Services (रोजगार एवं भर्ती) \| EasyFormApply | Category Hub | REA `inspect_web_page`, `capture_web_screenshot`, browser automation |
| 9 | `/services/pan-card-services/` | Online PAN Card Application & Correction service \| EasyFormApply | Individual Service | REA `inspect_web_page`, `capture_web_screenshot`, browser automation |
| 10 | `/services/competitive-exam-form-filling/` | Competitive Exam Form Filling \| SSC, JSSC, UPSC, Railway \| EasyFormApply | Individual Service | REA `inspect_web_page`, `capture_web_screenshot`, browser automation |
| 11 | `/privacy/` | Privacy Policy & Citizen Data Protection \| EasyFormApply | Policy | REA `inspect_web_page`, `capture_web_screenshot`, browser automation |
| 12 | `/terms/` | Terms of Service \| EasyFormApply | Policy | REA `inspect_web_page`, `capture_web_screenshot`, browser automation |
| 13 | `/refund-cancellation-policy/` | Refund & Cancellation Policy \| EasyFormApply | Policy | REA `inspect_web_page`, `capture_web_screenshot`, browser automation |
| 14 | `/data-deletion/` | Citizen Data Deletion Protocol & Request \| EasyFormApply | Policy | REA `inspect_web_page`, `capture_web_screenshot`, browser automation |
| 15 | `/contact/` | Contact EasyFormApply \| Cyber Cafe Desk in Kokar, Ranchi & India | Contact | REA `inspect_web_page`, `capture_web_screenshot`, browser automation |

## 3. Cross-Page Navigation Links (observed in DOM)

### Category Hub Cross-References (each hub links to others)
- Identity & Address Proof → `/services/government-certificates/`, `/services/government-schemes/`, `/services/education-and-exams/`, `/services/travel-and-ticketing/`, `/services/employment-and-jobs/`
- Government Certificates → `/services/identity-and-address-proof/`, `/services/government-schemes/`, etc.
- All hubs link to "View All 9 Services & Guides ➔" → `/services/`

### Individual Service Cross-References
- PAN Card Services page links to all category hubs and other individual services
- Competitive Exam Form Filling links to Jharkhand Hub, JSSC, JPSC, UPSC, Bihar Exams, SSC, CGL

### Policy Cross-References
- All policy pages link to each other in footer
- Homepage FAQs reference Privacy Policy, Terms, Refund Policy, Data Deletion

## 4. In-Page Anchors (Homepage)

| Anchor | Section |
|---|---|
| `#servicesCatalog` | Services & Rates |
| `#howItWorksSection` | How It Works (4 Steps) |
| `#customerReviewsSection` | Citizen Reviews |
| `#customSection` | Custom Internet Chores |

## 5. External Links (observed, not followed)

### Official Government Portals
- UIDAI (Aadhaar) → `https://uidai.gov.in`
- NSDL Protean (PAN) → `https://protean-tinpan.co.in`
- NVSP Voters Portal → `https://voters.eci.gov.in`
- Parivahan Sarathi (DL) → `https://parivahan.gov.in`
- Jharsewa (Jharkhand) → `https://jharsewa.jharkhand.gov.in`
- RTPS ServicePlus (Bihar) → `https://serviceonline.bihar.gov.in`
- e-District UP → `https://edistrict.up.gov.in`
- Swavlamban UDID → `https://www.swavlambancard.gov.in`
- PM-Kisan Portal → `https://pmkisan.gov.in`
- Ayushman Bharat Portal → `https://pmjay.gov.in`
- E-Shram Portal → `https://eshram.gov.in`
- PMAY Housing Portal → `https://pmayg.nic.in`
- IRCTC NextGen → `https://irctc.co.in`
- NTES → `https://enquiry.indianrail.gov.in`
- Indian Visa Online → `https://indianvisaonline.gov.in`
- SSC Official → `https://ssc.gov.in`
- UPSC Official → `https://upsc.gov.in`
- NTA → `https://nta.ac.in`
- Chancellor Portal Jharkhand → `https://jharkhand.chancellor.gov.in`
- Naukri.com → `https://www.naukri.com`
- LinkedIn → `https://www.linkedin.com`
- NCS → `https://www.ncs.gov.in`
- Upwork → `https://www.upwork.com`

### Payment / Third-Party
- Cashfree SDK → `https://sdk.cashfree.com`
- Google AdSense / Ads → `https://pagead2.googlesyndication.com`, `https://googleads.g.doubleclick.net`
- Facebook Connect → `https://connect.facebook.net`
- Google Fonts → `https://fonts.googleapis.com`, `https://fonts.gstatic.com`
- Tailwind CDN → `https://cdn.tailwindcss.com`
- QR Server → `https://api.qrserver.com`
- Firestore → `https://firestore.googleapis.com`

## 6. Site Map Diagram (textual)

```
/
├── #servicesCatalog (in-page)
├── #howItWorksSection (in-page)
├── #customerReviewsSection (in-page)
├── #customSection (in-page)
├── /services/
│   ├── /services/identity-and-address-proof/
│   ├── /services/government-certificates/
│   ├── /services/government-schemes/
│   ├── /services/education-and-exams/
│   ├── /services/travel-and-ticketing/
│   ├── /services/employment-and-jobs/
│   └── Individual service guides:
│       ├── /services/pan-card-services/
│       ├── /services/competitive-exam-form-filling/
│       └── (others linked but not fully inspected)
├── /privacy/
├── /terms/
├── /refund-cancellation-policy/
├── /data-deletion/
├── /contact/
├── /agent (Operator Portal - auth required)
├── /admin (Admin Portal - auth required)
├── /how-it-works/ (linked, not inspected)
├── /about/ (linked, not inspected)
├── /ranchi/ (linked, not inspected)
├── /jharkhand-government-exam-form-filling/ (linked, not inspected)
├── /jpsc-form-filling/ (linked, not inspected)
├── /jssc-form-filling/ (linked, not inspected)
├── /ssc-exam-form-filling/ (linked, not inspected)
├── /ssc-cgl-form-filling/ (linked, not inspected)
├── /upsc-exam-form-filling/ (linked, not inspected)
├── /bihar-government-exam-form-filling/ (linked, not inspected)
└── /services/... (other individual service guides linked from category hubs)
```

## 7. Evidence Confidence

| Observation Type | Confidence | Evidence |
|---|---|---|
| Homepage DOM structure, navigation, forms | **Observed** | REA `inspect_web_page` (ev_d3ae0c88...), browser snapshot, screenshots |
| Category hub pages structure | **Observed** | REA `inspect_web_page`, browser snapshots, screenshots (6 hubs) |
| Individual service pages | **Observed** | REA `inspect_web_page`, browser snapshots, screenshots (2 services) |
| Policy pages structure | **Observed** | REA `inspect_web_page`, browser snapshots, screenshots (4 policies) |
| Contact page form | **Observed** | REA `inspect_web_page`, browser snapshot |
| FAQ accordion content | **Observed** | Browser DOM eval, screenshots (6 FAQs expanded) |
| Static JS bundle endpoints | **Observed** | REA `analyze_web_bundle` (ev_51f861c1...), 13 endpoint candidates |
| Browser scenario tracking flow | **Observed** | REA `capture_browser_scenario` (ev_ad4829e3...), 55 network transactions |
| Service catalog counts | **Inferred** | Homepage text: "46+ services", hub text: "8/10/9/9/6/4 services" |
| Admin/operator portals | **Unknown (not accessed)** | Buttons visible; `/agent`, `/admin` return login forms; not accessed per safety rules |
| Private user data | **Unknown (not accessed)** | No auth, no CAPTCHA bypass, no form submission with real data |
| Payment processing internals | **Inferred (static only)** | Cashfree create-order/verify-order endpoints in static bundle; no runtime observation |
| Firestore live lookup | **Inferred (static only)** | `fbDb.collection('tasks').doc()` in app.js; not executed |

## 8. Limitations

- Only 2 of 9+ individual service guides fully inspected (PAN Card, Competitive Exam)
- State-specific exam desks (Jharkhand, JSSC, JPSC, SSC, UPSC, Bihar) linked but not inspected
- `/how-it-works/`, `/about/`, `/ranchi/` linked but not inspected
- No authentication, CAPTCHA, or access-control bypass attempted
- No private customer data, admin/operator areas, or real form submissions observed
- Static JS analysis: endpoints are string candidates; runtime reachability not verified
- Firestore/Cloud Functions: backend behavior inferred from static code only
- Payment gateway: Cashfree endpoints visible; actual flow not observed
