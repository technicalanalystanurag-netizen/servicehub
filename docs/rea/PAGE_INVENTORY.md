# Page Inventory — EasyFormApply Public Website

**Investigation date:** 2026-12-12  
**Tool:** REA 6.10.1 + agent-browser (Chrome 158.0.8127.107)  
**Method:** CDP passive inspection, driven browser scenarios, static bundle analysis  
**Scope:** Public pages only — no authentication, CAPTCHA bypass, admin/agent access, or private data access

---

## 1. Homepage (`/`)

**Title:** EasyFormApply – Online Cyber Cafe & Govt Form Filling Services in Ranchi & India  
**URL:** https://easyformapply.com/  
**Evidence:** REA `inspect_web_page` (ev_d3ae0c88747ea99ea2a7d40e6e146eb44f9b261e17dc8f452dc876d90cfa75b5), `capture_web_screenshot` (ev_a150de650ded6c5eac331250e0764f9d37af332b01eafd05bdbeb9f14ff84103), `analyze_web_bundle` (ev_51f861c181418369994dcc53a3db9cba2fb471918816c0271ee742c205ac89d3), `capture_browser_scenario` (ev_ad4829e3a439d1c0dce16c49783fee69602c83cfa5ec11021c89b18ea2952a91), browser automation screenshots

### Layout & Component Hierarchy

```
<nav id="main-nav" class="fixed top-0 z-50">
  <div class="container mx-auto px-4">
    <a href="/" class="flex items-center gap-2">
      <img src="/logo.svg" alt="EasyFormApply – Online Cyber Cafe & Form Filling Desk" class="h-10 w-auto" />
    </a>
    <div class="flex items-center gap-4">
      <a href="#servicesCatalog">Services</a>
      <a href="/services/">Service Hubs</a>
      <button onclick="openCustomIntake()">Custom Tasks</button>
      <a href="#howItWorksSection">How It Works</a>
      <a href="#servicesCatalog">Services & Rates</a>
      <a href="#customerReviewsSection">Reviews</a>
      <button onclick="openTrackModal()">🔍 Track Order</button>
      <button onclick="openIntakeForm()">Start My Task</button>
      <a href="/agent">Operator Portal</a>
      <a href="/admin">Admin Portal</a>
    </div>
  </div>
</nav>

<header class="hero-section pt-32 pb-20">
  <div class="container mx-auto px-4 text-center">
    <h1 class="font-caveat text-5xl md:text-7xl font-bold text-ink mb-6">
      EasyFormApply – Online Cyber Cafe & Govt Form Filling Services in Ranchi & India
    </h1>
    <p class="font-hand text-lg text-ink-muted max-w-3xl mx-auto mb-10">
      Skip physical queues. Your digital paperwork fulfilled by certified cyber operators.
    </p>
    <div class="flex flex-col sm:flex-row gap-4 justify-center items-center mb-12">
      <input type="text" id="homepageQuickTrackInput" placeholder="e.g. TDP-XXXX-XXXX" 
             class="w-full md:w-64 bg-[#FAF5EA] border-2 border-ink rounded-xl px-3 py-2 text-sm font-mono uppercase font-bold text-ink focus:outline-none focus:ring-2 focus:ring-forest shadow-inner tracking-wider text-center sm:text-left"
             onkeydown="if(event.key==='Enter') handleHomepageQuickTrack()" />
      <button onclick="handleHomepageQuickTrack()" class="bg-forest text-white px-8 py-3 rounded-xl font-bold text-lg hover:bg-forest-dark transition-colors">
        Track & Manage Docs ➔
      </button>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-6 max-w-4xl mx-auto">
      <div class="bg-[#FFFDF9] border-2 border-ink rounded-2xl p-6">
        <h3 class="font-caveat text-xl font-bold text-ink mb-2">Pick or Describe</h3>
        <p class="font-hand text-sm text-ink-muted">Choose from 46+ services or type your custom task</p>
      </div>
      <div class="bg-[#FFFDF9] border-2 border-ink rounded-2xl p-6">
        <h3 class="font-caveat text-xl font-bold text-ink mb-2">Upload Photo / Files</h3>
        <p class="font-hand text-sm text-ink-muted">Phone photos of documents work perfectly</p>
      </div>
      <div class="bg-[#FFFDF9] border-2 border-ink rounded-2xl p-6">
        <h3 class="font-caveat text-xl font-bold text-ink mb-2">We Fill & Submit</h3>
        <p class="font-hand text-sm text-ink-muted">Certified operators handle portal entry & submission</p>
      </div>
      <div class="bg-[#FFFDF9] border-2 border-ink rounded-2xl p-6">
        <h3 class="font-caveat text-xl font-bold text-ink mb-2">Receive Receipt</h3>
        <p class="font-hand text-sm text-ink-muted">Official government slip on WhatsApp instantly</p>
      </div>
    </div>
  </div>
</header>

<section id="servicesCatalog" class="py-20 bg-[#FAF5EA]">
  <div class="container mx-auto px-4">
    <div class="flex flex-col sm:flex-row gap-4 justify-center items-center mb-12">
      <input type="text" id="serviceSearchInput" placeholder="Search 46+ services & rates (e.g. SSC, PAN, Aadhaar, Caste, Train)..." 
             class="w-full sm:flex-1 bg-[#FFFDF9] border-2 border-ink rounded-xl px-3 py-2 text-base font-mono uppercase focus:outline-none focus:ring-2 focus:ring-forest text-ink shadow-inner font-bold tracking-wider text-center sm:text-left" />
      <button onclick="openIntakeForm()" class="bg-forest text-white px-8 py-3 rounded-xl font-bold text-lg hover:bg-forest-dark transition-colors">
        Start My Task
      </button>
    </div>
    <h2 class="font-caveat text-4xl font-bold text-ink text-center mb-8">Choose a Service</h2>
    <div class="flex flex-wrap gap-4 justify-center mb-12">
      <button class="bg-white border-2 border-ink rounded-xl px-6 py-3 font-bold text-ink hover:border-forest hover:bg-[#FAF5EA] transition-all" data-category="competitive-exam">🎯 Competitive Exam प्रतियोगी परीक्षा फॉर्म</button>
      <button class="bg-white border-2 border-ink rounded-xl px-6 py-3 font-bold text-ink hover:border-forest hover:bg-[#FAF5EA] transition-all" data-category="entrance-exam">🎓 Entrance Exam Form प्रवेश परीक्षा फॉर्म</button>
      <button class="bg-white border-2 border-ink rounded-xl px-6 py-3 font-bold text-ink hover:border-forest hover:bg-[#FAF5EA] transition-all" data-category="admission">🏫 Admission Form Apply दाखिला / एडमिशन फॉर्म</button>
      <button class="bg-white border-2 border-ink rounded-xl px-6 py-3 font-bold text-ink hover:border-forest hover:bg-[#FAF5EA] transition-all" data-category="scholarship">💰 Scholarship (Govt) छात्रवृत्ति (केंद्र व राज्य)</button>
      <button class="bg-white border-2 border-ink rounded-xl px-6 py-3 font-bold text-ink hover:border-forest hover:bg-[#FAF5EA] transition-all" data-category="govt-schemes">🏛️ Govt Schemes सरकारी योजनाएं</button>
      <button class="bg-white border-2 border-ink rounded-xl px-6 py-3 font-bold text-ink hover:border-forest hover:bg-[#FAF5EA] transition-all" data-category="passport">🛂 Passport & Visa पासपोर्ट एवं वीजा</button>
    </div>
    <h2 class="font-caveat text-4xl font-bold text-ink text-center mb-6">Or, Describe a Custom Task</h2>
    <div class="max-w-2xl mx-auto mb-12">
      <input type="text" id="customTaskInput" placeholder="Enter the internet work you want to do (e.g. format resume, submit university form, check challan)..." 
             class="w-full bg-[#FFFDF9] border-2 border-ink rounded-xl px-4 py-3 text-base font-sans text-ink focus:outline-none focus:ring-2 focus:ring-forest" />
      <button onclick="handleCustomIntake()" class="w-full bg-terracotta text-white px-8 py-3 rounded-xl font-bold text-lg hover:bg-terracotta-dark transition-colors mt-4">
        Upload Documents & Go
      </button>
    </div>
    <h2 class="font-caveat text-4xl font-bold text-ink text-center mb-8">Services We Provide (सेवाएं जो हम प्रदान करते हैं)</h2>
    <a href="/services/" class="block text-center text-forest font-bold text-lg hover:underline mb-12">📚 Browse All Dedicated Service Guides & Full Catalog ➔</a>
    <input type="text" id="serviceFilterInput" placeholder="Search any service or rate (e.g. PAN, Aadhaar, Caste, Train, UPSC, SSC, Resume)..." 
           class="w-full max-w-md mx-auto mb-8 bg-[#FFFDF9] border-2 border-ink rounded-xl px-4 py-3 text-base font-sans text-ink focus:outline-none focus:ring-2 focus:ring-forest" />
    <div class="flex flex-wrap gap-4 justify-center mb-12">
      <button class="bg-forest text-white border-2 border-forest rounded-xl px-6 py-3 font-bold hover:bg-forest-dark transition-colors" data-filter="all">🌟 All Services (46)</button>
      <button class="bg-white border-2 border-ink rounded-xl px-6 py-3 font-bold text-ink hover:border-forest hover:bg-[#FAF5EA] transition-colors" data-filter="identity">🪪 Identity & Proof (8)</button>
      <button class="bg-white border-2 border-ink rounded-xl px-6 py-3 font-bold text-ink hover:border-forest hover:bg-[#FAF5EA] transition-colors" data-filter="certificates">📜 Govt Certificates (10)</button>
      <button class="bg-white border-2 border-ink rounded-xl px-6 py-3 font-bold text-ink hover:border-forest hover:bg-[#FAF5EA] transition-colors" data-filter="schemes">🌾 Govt Schemes (9)</button>
      <button class="bg-white border-2 border-ink rounded-xl px-6 py-3 font-bold text-ink hover:border-forest hover:bg-[#FAF5EA] transition-colors" data-filter="education">🎓 Education & Exams (9)</button>
      <button class="bg-white border-2 border-ink rounded-xl px-6 py-3 font-bold text-ink hover:border-forest hover:bg-[#FAF5EA] transition-colors" data-filter="travel">🚆 Travel & Tickets (6)</button>
      <button class="bg-white border-2 border-ink rounded-xl px-6 py-3 font-bold text-ink hover:border-forest hover:bg-[#FAF5EA] transition-colors" data-filter="employment">💼 Employment & Jobs (4)</button>
    </div>
    <!-- Service cards grid (46 services) -->
    <div id="serviceCardsContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <!-- Identity & Address Proof Services (8) -->
      <article class="service-card bg-white border-2 border-ink rounded-2xl p-6 hover:border-forest hover:shadow-lg transition-all" data-category="identity">
        <div class="flex items-start gap-4">
          <a href="/services/identity-and-address-proof/" class="text-ink hover:text-forest transition-colors">Identity & Address Proof Services ➔</a>
        </div>
        <h3 class="font-caveat text-xl font-bold text-ink mt-4 mb-2">PAN Card Application (New & Correction)</h3>
        <button class="w-full bg-forest text-white px-4 py-2 rounded-xl font-bold mt-4 hover:bg-forest-dark transition-colors">Apply Now / फॉर्म भरवाएं ➔</button>
        <a href="/services/identity-and-address-proof/" class="block mt-2 text-center text-forest font-bold hover:underline">📄 View Identity & Address Proof Services Hub ➔</a>
      </article>
      <!-- ... 45 more service cards ... -->
    </div>
  </div>
</section>

<section id="howItWorksSection" class="py-20 bg-white">
  <div class="container mx-auto px-4">
    <h2 class="font-caveat text-4xl font-bold text-ink text-center mb-12">⚙️ How It Works (4 Steps)</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
      <div class="text-center">
        <h4 class="font-caveat text-2xl font-bold text-ink mb-2">Pick or Describe</h4>
        <p class="font-hand text-ink-muted">Choose from 46+ services or type your custom task</p>
      </div>
      <div class="text-center">
        <h4 class="font-caveat text-2xl font-bold text-ink mb-2">Upload Photo / Files</h4>
        <p class="font-hand text-ink-muted">Phone photos of documents work perfectly</p>
      </div>
      <div class="text-center">
        <h4 class="font-caveat text-2xl font-bold text-ink mb-2">We Fill & Submit</h4>
        <p class="font-hand text-ink-muted">Certified operators handle portal entry & submission</p>
      </div>
      <div class="text-center">
        <h4 class="font-caveat text-2xl font-bold text-ink mb-2">Receive Receipt</h4>
        <p class="font-hand text-ink-muted">Official government slip on WhatsApp instantly</p>
      </div>
    </div>
  </div>
</section>

<section id="customerReviewsSection" class="py-20 bg-[#FAF5EA]">
  <div class="container mx-auto px-4">
    <h2 class="font-caveat text-4xl font-bold text-ink text-center mb-12">⭐ Citizen Reviews</h2>
    <!-- Review cards -->
  </div>
</section>

<footer class="bg-ink text-white py-16">
  <!-- Footer columns as described in SITE_MAP.md -->
</footer>

<!-- Modals -->
<div id="trackModal" class="fixed inset-0 z-50 hidden">
  <div class="fixed inset-0 bg-black/50 backdrop-blur-sm"></div>
  <div class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full max-w-md mx-4 bg-white rounded-2xl p-6 z-50">
    <button class="absolute top-4 right-4 text-ink-muted hover:text-ink">✕</button>
    <h3 class="font-caveat text-2xl font-bold text-ink mb-4">Track & Manage Application</h3>
    <p class="font-hand text-sm text-ink-muted mb-4">Enter your unique code to track status, view operator notes, change/replace documents, or upload missing paperwork.</p>
    <input type="text" id="trackIdInput" placeholder="Enter Tracking Code (e.g. TDP-XXXX-XXXX)" 
           class="w-full sm:flex-1 bg-[#FFFDF9] border-2 border-ink rounded-xl px-3 py-2 text-base font-mono uppercase focus:outline-none focus:ring-2 focus:ring-forest text-ink shadow-inner font-bold tracking-wider text-center sm:text-left"
           autocapitalize="characters" autocomplete="off" autocorrect="off" spellcheck="false" />
    <button onclick="performOrderLookup()" class="w-full bg-forest text-white px-4 py-3 rounded-xl font-bold mt-4 hover:bg-forest-dark transition-colors">
      Track & Open
    </button>
    <div id="trackEmptyStatePrompt" class="hidden text-center py-8">
      <span class="text-4xl block mb-2">📋</span>
      <h4 class="font-caveat text-2xl font-bold text-ink">Enter Tracking Code to View Status</h4>
      <p class="font-hand text-sm text-ink-muted max-w-sm mx-auto">Please enter your unique Application / Tracking Code in the box above and click <b>Track &amp; Open</b>.</p>
    </div>
    <div id="trackResultBox" class="hidden">
      <!-- Result content rendered by performOrderLookup() -->
    </div>
  </div>
</div>

<div id="receiptModal" class="fixed inset-0 z-50 hidden">
  <!-- Receipt modal content -->
</div>

<div id="intakeModal" class="fixed inset-0 z-50 hidden">
  <!-- Service intake form modal -->
</div>

<div id="customIntakeModal" class="fixed inset-0 z-50 hidden">
  <!-- Custom task intake form modal -->
</div>

<div id="siIntakeModal" class="fixed inset-0 z-50 hidden">
  <!-- Service-specific intake form modal -->
</div>

<div id="adminAuthModal" class="fixed inset-0 z-50 hidden">
  <!-- Admin authentication modal -->
</div>

<div id="adminCompleteModal" class="fixed inset-0 z-50 hidden">
  <!-- Admin task completion modal -->
</div>

<div id="agentAuthModal" class="fixed inset-0 z-50 hidden">
  <!-- Operator authentication modal -->
</div>
```

### Forms & Inputs (Homepage)

| Form / Component | Fields | Validation | Action |
|---|---|---|---|
| Quick Track (hero) | `homepageQuickTrackInput` (text, placeholder "e.g. TDP-XXXX-XXXX") | Enter key → `handleHomepageQuickTrack()` | Opens tracking modal with code |
| Service Search | `serviceSearchInput` (text, placeholder "Search 46+ services & rates...") | Live filter on input → `handleServiceFilterChange()` | Filters service cards |
| Custom Task | `customTaskInput` (text, placeholder "Enter the internet work you want to do...") | Button click → `handleCustomIntake()` | Opens custom intake modal |
| Service Filter | `serviceFilterInput` (text, placeholder "Search any service or rate...") | Live filter on input → `handleWorkReqFilterChange()` | Filters service cards |
| Category Filter Buttons | 7 buttons: All (46), Identity (8), Certificates (10), Schemes (9), Education (9), Travel (6), Employment (4) | Click → filters visible cards by `data-category` | Client-side filtering |

### Buttons & Links

| Element | Type | Action |
|---|---|---|
| Track & Manage Docs ➔ | Button | Opens tracking modal, triggers `performOrderLookup()` if input has value |
| Start My Task | Button | Opens service intake modal (`openIntakeForm()`) |
| 🔍 Track Order | Button | Opens tracking modal (`openTrackModal()`) |
| Custom Tasks | Button | Opens custom intake modal (`openCustomIntake()`) |
| Operator Portal | Link | `/agent` (auth required) |
| Admin Portal | Link | `/admin` (auth required) |
| Service card "Apply Now" | Button | Opens service-specific intake modal |
| Service card "View Hub" | Link | Category hub page |

### Loading / Error / Success States

- **Tracking modal empty state:** Shows prompt "Enter Tracking Code to View Status"
- **Tracking not found:** Shows "No Application Found" with code, suggests checking code
- **Tracking found:** Renders result box with task title, code, status badge, timeline (Submitted → Operator Assigned → Processing → Completed), operator instructions, document list, download/print buttons
- **Toast notifications:** `showToast()` for errors (empty code, not found) and successes
- **Modal transitions:** CSS class `.hidden` toggles; `updateBodyScrollLock()` manages body scroll

### Static Bundle Findings (REA `analyze_web_bundle`)

**Scripts observed (8):**
1. `animations.js?v=3.3` (4,270 bytes) — scroll reveals, micro-interactions
2. `service-intake.js?v=3.9.1-fix` (63,779 bytes) — intake forms, file upload, tracking
3. Inline scripts (4x, 64 bytes each) — likely config/initialization
4. `pixel-config.js` (2,977 bytes) — tracking pixels
5. `app.js?v=3.9.2-services-fix` (577,461 bytes) — main application logic

**Endpoint candidates (13):**
- `/api/upload` — file upload
- `/api/tasks` — task CRUD
- `/api/cashfree/create-order` — payment order creation
- `/api/cashfree/verify-order` — payment verification
- `/api/agents` — agent/operator endpoints
- `/api/auth/admin` — admin authentication
- `/api/services` — service catalog
- `/services.json` — static service catalog
- `/api/auth/agent` — agent authentication

**Limitations:** Static string candidates only; runtime reachability not verified. No source maps fetched.

---

## 2. Service Catalog Page (`/services/`)

**Title:** All Online Form Filling Services | EasyFormApply Digital Desk  
**URL:** https://easyformapply.com/services  
**Evidence:** REA `inspect_web_page`, `capture_web_screenshot`, browser automation

### Layout & Component Hierarchy

```
<nav>...</nav>  <!-- Same persistent header -->

<main>
  <section class="hero">
    <h1>Online Cyber Cafe & Digital Services</h1>
    <nav class="breadcrumb">Home / All Services / Ranchi Hub / How It Works / Contact</nav>
    <button>Start a Task</button>
  </section>

  <section id="categoryGrid">
    <h2>Browse by Service Category (श्रेणी अनुसार सेवाएं)</h2>
    <div class="grid gap-6">
      <!-- 6 Category Cards -->
      <a href="/services/identity-and-address-proof/" class="category-card">
        <h3>Identity & Address Proof</h3>
        <p>🪪 8 Services • ₹50–₹400</p>
        <p>PAN Card (New/Correction), Aadhaar PVC card, Voter ID, Driving License test slots, Passport & Ration Cards.</p>
        <span>Explore Category Guide ➔</span>
      </a>
      <a href="/services/government-certificates/" class="category-card">
        <h3>Government Certificates</h3>
        <p>📜 10 Services • ₹70–₹100</p>
        <p>Caste (SC/ST/OBC), Income, Domicile (Niwas), Birth, Death, EWS, NCL, UDID Disability & Police Clearance (PCC).</p>
        <span>Explore Category Guide ➔</span>
      </a>
      <a href="/services/government-schemes/" class="category-card">
        <h3>Government Schemes</h3>
        <p>🌾 9 Services • ₹50–₹80</p>
        <p>PM-Kisan (e-KYC), Ayushman Bharat ₹5L Golden Card, E-Shram, PMAY Housing, Jan Dhan, APY & Sukanya Samriddhi.</p>
        <span>Explore Category Guide ➔</span>
      </a>
      <a href="/services/education-and-exams/" class="category-card">
        <h3>Education & Exams</h3>
        <p>🎓 9 Services • ₹30–₹120</p>
        <p>Sarkari Naukri (UPSC/SSC/Railway), College Admissions, CUET/JEE/NEET, Scholarships (e-Kalyan/NSP) & Admit Cards.</p>
        <span>Explore Category Guide ➔</span>
      </a>
      <a href="/services/travel-and-ticketing/" class="category-card">
        <h3>Travel & Ticketing</h3>
        <p>🚆 6 Services • ₹40–₹350</p>
        <p>IRCTC Train booking (Sleeper/AC), Flight & Interstate bus booking, RTO DL test slots & International Visas.</p>
        <span>Explore Category Guide ➔</span>
      </a>
      <a href="/services/employment-and-jobs/" class="category-card">
        <h3>Employment & Jobs</h3>
        <p>💼 4 Services • ₹40–₹100</p>
        <p>Job portals (Naukri/LinkedIn), ATS Resume creation, Freelancing profiles & Photo/Signature/PDF resizing.</p>
        <span>Explore Category Guide ➔</span>
      </a>
    </div>
  </section>

  <section id="inDepthGuides">
    <h2>In-Depth Portal Requirements & Guides</h2>
    <div class="grid gap-6">
      <!-- 9 Individual Service Guides -->
      <article class="guide-card">
        <h2>Competitive Exam Form Filling</h2>
        <a href="/services/competitive-exam-form-filling/">Full Details & Pricing ➔</a>
        <button>Apply Now ➔</button>
      </article>
      <article class="guide-card">
        <h2>Entrance Exam Form Filling</h2>
        <a href="/services/entrance-exam-form-filling/">Full Details & Pricing ➔</a>
        <button>Apply Now ➔</button>
      </article>
      <article class="guide-card">
        <h2>College & School Admissions</h2>
        <a href="/services/college-admission-form-filling/">Full Details & Pricing ➔</a>
        <button>Apply Now ➔</button>
      </article>
      <article class="guide-card">
        <h2>Scholarship Application Services</h2>
        <a href="/services/scholarship-services/">Full Details & Pricing ➔</a>
        <button>Apply Now ➔</button>
      </article>
      <article class="guide-card">
        <h2>Government Scheme Applications</h2>
        <a href="/services/government-scheme-services/">Full Details & Pricing ➔</a>
        <button>Apply Now ➔</button>
      </article>
      <article class="guide-card">
        <h2>Passport Application Services</h2>
        <a href="/services/passport-services/">Full Details & Pricing ➔</a>
        <button>Apply Now ➔</button>
      </article>
      <article class="guide-card">
        <h2>PAN Card Services</h2>
        <a href="/services/pan-card-services/">Full Details & Pricing ➔</a>
        <button>Apply Now ➔</button>
      </article>
      <article class="guide-card">
        <h2>Document & PDF Preparation</h2>
        <a href="/services/document-and-pdf-services/">Full Details & Pricing ➔</a>
        <button>Apply Now ➔</button>
      </article>
      <article class="guide-card">
        <h2>Custom Digital Tasks</h2>
        <a href="/services/custom-digital-tasks/">Full Details & Pricing ➔</a>
        <button>Apply Now ➔</button>
      </article>
    </div>
  </section>

  <section id="examDesks">
    <h2>Dedicated Government Examination Desks</h2>
    <div class="grid gap-6">
      <!-- 7 Exam Desk Cards -->
      <a href="/jharkhand-government-exam-form-filling/">
        <h3>Jharkhand Exam Hub</h3>
        <p>Complete overview of JSSC & JPSC recruitments, local language Paper 2, and domicile guidelines.</        <span>Explore State Desk →</span>
      </a>
      <a href="/jpsc-form-filling/">
        <h3>JPSC Civil Services</h3>
        <p>Combined Civil Services (Deputy Collector, DSP), CDPO, and Assistant Engineer recruitments.</        <span>View JPSC Details →</span>
      </a>
      <a href="/jssc-form-filling/">
        <h3>JSSC Form Filling</h3>
        <p>JSSC CGL, Jharkhand Police Constable (JCCE), Excise Constable, and Municipal Services.</        <span>View JSSC Details →</span>
      </a>
      <a href="/ssc-exam-form-filling/">
        <h3>SSC Exam Hub</h3>
        <p>New ssc.gov.in portal OTR, live webcam photo compliance, CGL, CHSL, MTS, and GD Constable.
        <span>View SSC Guide →</span>
      </a>
      <a href="/ssc-cgl-form-filling/">
        <h3>SSC CGL Form Filling</h3>
        <p>Specialized post preference sequence (ASO, GST Inspector, Sub-Inspector CBI) and exam center booking.
        <span>View CGL Details →</span>
      </a>
      <a href="/upsc-exam-form-filling/">
        <h3>UPSC Online Desk</h3>
        <p>Civil Services (CSE IAS/IPS), CDS, NDA, CAPF, OTR registration, and photo date stamp formatting.
        <span>View UPSC Guide →</span>
      </a>
      <a href="/bihar-government-exam-form-filling/">
        <h3>Bihar Govt Exams</h3>
        <p>BPSC (Civil Services & Teacher TRE), BSSC Inter/CGL, CSBC Police Constable, and BPSSC Daroga.
        <span>View Bihar Desk →</span>
      </a>
    </div>
    <a href="/ranchi/">Ranchi Local Guide ➔</a>
  </section>

  <section class="cta">
    <h2>Need Help With Any Online Application?</h2>
    <button>Start Application Form</button>
    <a href="https://wa.me/919296975194">WhatsApp Desk (+91 92969 75194)</a>
  </section>
</main>

<footer>...</footer>
```

### Key Observations

- **6 Category Hubs** with service counts and price ranges displayed
- **9 Individual Service Guides** with "Full Details & Pricing" links and "Apply Now" buttons
- **7 Exam Desk Cards** linking to state/central exam hub pages
- **Price transparency:** Each category shows price range (e.g., "₹50–₹400", "₹70–₹100")
- **Service counts:** Identity (8), Certificates (10), Schemes (9), Education (9), Travel (6), Employment (4) = 46 total

---

## 3. Category Hub Pages (6 inspected)

### 3.1 Identity & Address Proof (`/services/identity-and-address-proof/`)

**Title:** Identity & Address Proof Services (पहचान व पता प्रमाण) | EasyFormApply  
**Services (8):**
1. PAN Card Application (New & Correction) — "Apply for PAN / फॉर्म भरवाएं ➔"
2. Aadhaar Updates / Downloads & PVC Card — "Order PVC / डाउनलोड करवाएं ➔"
3. Voter ID Registration & Correction — "Apply for Voter ID / फॉर्म भरवाएं ➔"
4. Driving License (Learning & Permanent) — "Apply for DL / स्लॉट बुक करवाएं ➔"
5. Passport Application & Renewal service — "Apply for Passport / अपॉइंटमेंट बुक करें ➔"
6. Ration Card Services (New / Member Addition) — "Apply for Ration Card / सदस्य जोड़ें ➔"
7. Senior Citizen Card Application — "Apply for Card / फॉर्म भरवाएं ➔"
8. Marriage Certificate Online service — "Apply for Marriage Cert / फॉर्म भरवाएं ➔"

**Common sections:** Required Documents Checklist, Transparent Pricing Disclosure, Official Government Portals (UIDAI, NSDL, NVSP, Parivahan)

### 3.2 Government Certificates (`/services/government-certificates/`)

**Title:** Government Certificate Services (सरकारी प्रमाण पत्र) | EasyFormApply  
**Services (10):**
1. Caste Certificate (SC/ST/OBC/SEBC)
2. Income Certificate (Family Income Proof)
3. Domicile / Residential Certificate (Niwas Praman Patra)
4. Birth Certificate Online Application
5. Death Certificate Online Application
6. Economically Weaker Section (EWS) Certificate
7. Non-Creamy Layer (NCL) Certificate
8. Disability Certificate (Swavlamban UDID Card)
9. Character Certificate Application
10. Police Clearance Certificate (PCC) service

**Official Portals:** Jharsewa (Jharkhand), RTPS ServicePlus (Bihar), e-District UP, Swavlamban UDID

### 3.3 Government Schemes (`/services/government-schemes/`)

**Title:** Government Scheme Registrations (सरकारी योजनाएं) | EasyFormApply  
**Services (9):**
1. PM-Kisan Samman Nidhi (e-KYC & New Registration)
2. Ayushman Bharat Golden Card (₹5 Lakh Health Cover)
3. E-Shram Card Registration & Profile Update
4. Pradhan Mantri Awas Yojana (PMAY Gramin & Urban)
5. PM Jan Dhan Yojana Zero Balance Bank Account
6. Atal Pension Yojana (APY) Enrollment
7. Sukanya Samriddhi Yojana (SSY)
8. Kisan Credit Card (KCC) Online Application
9. MGNREGA Job Card Application & Status Check

**Official Portals:** PM-Kisan, Ayushman Bharat, E-Shram, PMAY

### 3.4 Education & Exams (`/services/education-and-exams/`)

**Title:** Educational & Examination Services (परीक्षा व दाखिला) | EasyFormApply  
**Services (9):**
1. Government Job (Sarkari Naukri) Form Filling
2. College & University Admission Forms (UG/PG)
3. Entrance Exams (NEET, JEE, CUET, B.Ed, CLAT)
4. Scholarship Applications (NSP, e-Kalyan & State Portals)
5. Admit Card & Result Checking / Color Print Slip
6. NIOS Open Schooling 10th & 12th Admission
7. IGNOU Admission, Re-registration & Exam Form
8. Degree / Diploma Verification & Transcript Requests
9. Educational Loans (Vidya Lakshmi Portal)

**Official Portals:** SSC, UPSC, NTA, Chancellor Portal Jharkhand

### 3.5 Travel & Ticketing (`/services/travel-and-ticketing/`)

**Title:** Travel & Ticketing Services (यात्रा एवं टिकट) | EasyFormApply  
**Services (6):**
1. Train Ticket Booking (IRCTC Sleeper & AC)
2. Flight & Interstate Bus Ticket Booking
3. Driving License Test Slot Booking (RTO)
4. Hotel & Tour Package Bookings
5. Travel Insurance Services
6. International Visa Applications

**Official Portals:** IRCTC NextGen, NTES, Parivahan Sarathi, Indian Visa Online

### 3.6 Employment & Jobs (`/services/employment-and-jobs/`)

**Title:** Employment & Recruitment Services (रोजगार एवं भर्ती) | EasyFormApply  
**Services (4):**
1. Private Job Portal Registrations (Naukri, LinkedIn)
2. Resume & Cover Letter Creation (ATS Friendly)
3. Freelancing & Work-from-Home Registrations
4. Document & PDF Resizing / Photo Formatting

**Official Portals:** Naukri.com, LinkedIn, National Career Service (NCS), Upwork

---

## 4. Individual Service Guide Pages (2 inspected)

### 4.1 PAN Card Services (`/services/pan-card-services/`)

**Title:** Online PAN Card Application & Correction service | EasyFormApply  
**Price:** "Start Application Form (₹60)" button  
**Sections:**
- Applications & Portals Supported
- Required Documents Checklist
- Transparent Pricing Disclosure
- Official Portals (Protean NSDL e-Gov, UTIITSL PAN Services)
- FAQ (2 items: e-PAN timeline, name correction with mismatched Aadhaar/10th marksheet)

### 4.2 Competitive Exam Form Filling (`/services/competitive-exam-form-filling/`)

**Title:** Competitive Exam Form Filling | SSC, JSSC, UPSC, Railway | EasyFormApply  
**Price:** "Start Application Form (₹80)" button  
**Dedicated Examination Desks:** All SSC Exams, SSC CGL Guide, Jharkhand Hub, JSSC, JPSC, UPSC Online Application Guide, Bihar Exams Guide  
**Sections:**
- Required Documents Checklist
- Transparent Pricing Disclosure
- Official Portals (SSC, UPSC, JSSC Jharkhand, Railway RRB)
- FAQ (3 items: how EasyFormApply helps, desk fee vs official fee, no guarantee of admit card/selection)

---

## 5. Policy Pages (4 inspected)

### 5.1 Privacy Policy (`/privacy/`)

**Title:** Privacy Policy & Citizen Data Protection | EasyFormApply  
**Key Sections:**
1. Commitment to Citizen Privacy
2. What Information We Collect
3. The Digital Shredder Protocol (Data Retention & Deletion) → links to `/data-deletion/`
4. How We Use Your Data
5. Cookies, Web Beacons & Third-Party Advertising (Google AdSense) — opt-out links
6. Grievance Redressal & Privacy Officer

### 5.2 Terms of Service (`/terms/`)

**Title:** Terms of Service | EasyFormApply  
**Key Sections:**
1. Independent Service Provider Notice
2. Separation of Fees (desk fee vs official fee)
3. Applicant Accuracy & Verification Responsibilities
4. No Guarantee of Selection or Outcome
5. Governing Law & Jurisdiction

### 5.3 Refund & Cancellation Policy (`/refund-cancellation-policy/`)

**Title:** Refund & Cancellation Policy | EasyFormApply  
**Key Sections:**
1. Cancellation by Candidate
2. Failed Portal Submissions & Server Downtime
3. Duplicate Payments
4. How to Request a Refund

### 5.4 Data Deletion Protocol (`/data-deletion/`)

**Title:** Citizen Data Deletion Protocol & Request | EasyFormApply  
**Self-Service Form:**
- Tracking Code input (e.g. TDP-K9X7-2M4P)
- Mobile Number input (e.g. 9876543210)
- Button: "Purge My Uploaded Documents Immediately ➔"

---

## 6. Contact Page (`/contact/`)

**Title:** Contact EasyFormApply | Cyber Cafe Desk in Kokar, Ranchi & India  
**Contact Information:**
- Address: Tunki Toli, Kokar, Ranchi - 834001 (Google Maps link)
- Phone: +91 92969 75194 (tel: link)
- WhatsApp: `https://wa.me/919296975194?text=Namaste%20easyformapply%2C%20I%20need%20help%20with%20cyber%20cafe%20work`
- Email: support@easyformapply.com

**Contact Form:**
| Field | Type | Required | Options |
|---|---|---|---|
| Your Full Name | text | Yes | — |
| WhatsApp / Mobile Number | text | Yes | — |
| Email Address | email | Yes | — |
| Service or Topic | select | Yes | Competitive Exam Form, College/University Admission, Scholarship, Govt Certificate/Passport, Application Status/Correction, General Inquiry |
| How Can We Assist You? | textarea | Yes | — |
| **Submit** | Button | — | "Send Message to Desk ✉️" |

---

## 7. FAQ Accordion Content (Homepage, all 6 expanded)

| # | Question | Answer Summary |
|---|---|---|
| 1 | How does the EasyFormApply online cyber cafe service work? | Choose service, upload phone photos/docs, certified operators fill/submit on official portal, receive official receipt on WhatsApp |
| 2 | Is EasyFormApply an official government portal or agency? | **No.** Independent private digital documentation service desk. NOT affiliated with any government commission, university, or department. Charges nominal technical service fee (₹30–₹120). Official govt fees paid directly to respective office. |
| 3 | Are my uploaded Aadhaar cards, marksheets, and personal documents safe? | Yes. Digital Shredder Protocol (DPDP aligned). Encrypted temporary vault for form completion only. Auto-deletion after receipt delivery. Never sold/rented/monetized. |
| 4 | Which areas in Ranchi and Jharkhand does EasyFormApply serve? | Physical: Tunki Toli, Kokar, Ranchi - 834001; areas: Lalpur, Morabadi, Harmu, Kanke Road, Doranda, Hatia, Bariatu, Ratu Road, Namkum. Digital: all Jharkhand districts and pan-India. |
| 5 | How will I receive my confirmation receipt and application slip? | Authentic PDF acknowledgment with unique tracking code dispatched to WhatsApp immediately after submission. Live status on website via order code. |
| 6 | Can EasyFormApply guarantee job selection or exam approval? | **No.** Assists only with technical form data-entry, document compression, portal submission. Eligibility, admit card, scrutiny, final selection determined entirely by examining authority/university/govt commission. |

---

## 8. Modal Forms (observed in DOM, not submitted)

### 8.1 Tracking Modal (`#trackModal`)
- Input: `trackIdInput` (text, placeholder "Enter Tracking Code (e.g. TDP-XXXX-XXXX)")
- Button: "Track & Open" → `performOrderLookup()`
- Empty state: Prompt to enter code
- Not found: "No Application Found" with code, retry suggestion
- Found: Task title, code, status badge, timeline, operator instructions, document list, download/print

### 8.2 Service Intake Modal (`#intakeModal`)
- Select: `intakeWorkSelect` (service category)
- Input: `intakeTaskDescription` (text, required, placeholder "Or type your specific work here...")
- File: `taskFileInput` (file, accept "image/*,application/pdf")
- Input: `intakeApplicantName` (text, required)
- Input: `intakeApplicantPhone` (tel, maxlength 14, required)
- Button: "Register & Submit Application ➔"

### 8.3 Custom Intake Modal (`#customIntakeModal`)
- Input: `customTaskDescription` (text, required, placeholder "e.g. SSC CGL 2026 Online Form / CUET UG Application")
- File: `siFileInput` (file, accept "image/*,application/pdf")
- Input: `siApplicantName` (text, required)
- Input: `siApplicantPhone` (tel, required)
- Button: "Register & Submit Application ➔"

### 8.4 Admin Auth Modal (`#adminAuthModal`)
- Input: `adminAuthNameInput` (text, placeholder "e.g. Ramesh Chandra (Desk Lead)")
- Input: `adminAuthEmailInput` (text, placeholder "Enter email or username")
- Input: `adminAuthPasswordInput` (password, placeholder "Enter password")
- Input: `adminAuthConfirmPasswordInput` (password, placeholder "Confirm password")
- Button: "Authorize & Open Workspace"

### 8.5 Admin Complete Task Modal (`#adminCompleteModal`)
- Input: `adminCompleteAckInput` (text, placeholder "e.g. RU/EXAM/2026/99812 or ACK-JHAR-5542")
- File: `adminCompleteFileInput` (file, accept "image/*,application/pdf")
- Textarea: `adminCompleteRemarksInput` (placeholder "e.g. Your exam form has been successfully filled and fee paid. Official slip is attached.")
- Checkbox: `adminCompleteNotifyWa` (Notify via WhatsApp)
- Buttons: "Cancel" / "✓ Complete Task & Archive ➔"

### 8.6 Agent Auth Modal (`#agentAuthModal`)
- Input: `agentLoginEmailInput` (text, placeholder "e.g. operator@easyformapply.com or Name")
- Input: `agentPasscodeInput` (password, placeholder "Enter password")
- Signup fields: Name, Email, Phone (tel, maxlength 10), Role (select), Password, Confirm Password
- Button: "Enter Operator Workspace ➜"

---

## 9. Evidence Confidence Summary

| Page / Component | Confidence | Primary Evidence |
|---|---|---|
| Homepage structure, nav, hero, services grid, modals, FAQs | **Observed** | REA `inspect_web_page`, `capture_web_screenshot`, `capture_browser_scenario`, browser automation, DOM eval |
| Service catalog page, category cards, guide cards, exam desks | **Observed** | REA `inspect_web_page`, `capture_web_screenshot`, browser automation |
| 6 Category hub pages | **Observed** | REA `inspect_web_page`, `capture_web_screenshot`, browser automation |
| 2 Individual service guides | **Observed** | REA `inspect_web_page`, `capture_web_screenshot`, browser automation |
| 4 Policy pages | **Observed** | REA `inspect_web_page`, `capture_web_screenshot`, browser automation |
| Contact page | **Observed** | REA `inspect_web_page`, `capture_web_screenshot`, browser automation |
| FAQ accordion content (all 6) | **Observed** | Browser DOM eval, screenshots |
| Static JS bundle endpoints | **Observed (static only)** | REA `analyze_web_bundle` (13 candidates) |
| Browser scenario (tracking flow) | **Observed** | REA `capture_browser_scenario` (55 transactions) |
| Admin/Operator portals | **Unknown (not accessed)** | Buttons visible; `/agent`, `/admin` return login forms; not accessed per safety rules |
| Private user data | **Unknown (not accessed)** | No auth, no CAPTCHA bypass, no real form submission |
| Payment processing internals | **Inferred (static only)** | Cashfree endpoints in static bundle; no runtime observation |
| Firestore/Cloud Functions | **Inferred (static only)** | `fbDb.collection('tasks').doc()` in app.js; not executed |

---

## 10. Screenshots Captured

| File | Description |
|---|---|
| `homepage-full.png` | Full homepage scroll |
| `homepage-faq-expanded.png` | Homepage with all 6 FAQs expanded |
| `services-page-full.png` | Full service catalog page |
| `identity-proof-category-full.png` | Identity & Address Proof category hub |
| `government-certificates-full.png` | Government Certificates category hub |
| `government-schemes-full.png` | Government Schemes category hub |
| `education-exams-full.png` | Education & Exams category hub |
| `travel-ticketing-full.png` | Travel & Ticketing category hub |
| `employment-jobs-full.png` | Employment & Jobs category hub |
| `pan-card-service-full.png` | PAN Card individual service guide |
| `competitive-exam-service-full.png` | Competitive Exam individual service guide |
| `privacy-policy-full.png` | Privacy Policy page |
| `terms-of-service-full.png` | Terms of Service page |
| `refund-policy-full.png` | Refund & Cancellation Policy page |
| `data-deletion-full.png` | Data Deletion Protocol page |
| `contact-page-full.png` | Contact page |
| `tracking-not-found.png` | Tracking modal with "No Application Found" state |

---

## 11. REA Evidence Bundle

**Path:** `C:\Users\LENOVO\Desktop\AI\servicehub\docs\rea\evidence\rea-homepage-evidence-bundle.json`  
**Records:** 6 (list_browser_targets, inspect_web_page, analyze_web_bundle, inspect_analysis_view x2, capture_web_screenshot, capture_browser_scenario)  
**Exported scripts:** `C:\Users\LENOVO\AppData\Local\Temp\opencode\rea-easyformapply-homepage-scripts-v2\files` (8 scripts)
