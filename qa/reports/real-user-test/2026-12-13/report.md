# Browser User-Flow QA: Digital Cafe Online

| Field | Value |
|-------|-------|
| **Date** | 2026-12-13 |
| **App URL** | http://127.0.0.1:8020 |
| **Session** | servicehub-user-test-b7b47db867d5 |
| **Scope** | Isolated local customer journey; home, service discovery, category guides, request submission, order tracking, responsive behavior and browser errors |

## Summary

| Severity | Count |
|----------|-------|
| Critical | 0 |
| High | 1 |
| Medium | 3 |
| Low | 1 |
| **Total** | **5** |

## Walkthrough Results

- Passed: catalog opens, search finds the seeded service, category guide and service detail pages render, and required fields block an empty request.
- Passed: a synthetic guest request with a harmless 1×1 PNG uploads and submits; the app returns a tracking code and the direct tracking URL shows the pending request and received document.
- Passed: isolated seeded customer sign-in reaches `/dashboard`.
- Passed: category page at 390 × 844 has no horizontal overflow; the mobile menu opens.
- Failed: submitting a valid code through `/track` does not complete the lookup (ISSUE-005).
- Browser diagnostics: no uncaught browser errors or failed/4xx/5xx requests were observed. The console showed informational consent-manager initialization logs. External Google Fonts and unpkg Lucide assets were requested successfully; no WhatsApp, payment, or government portal links were opened.
- Video capture was unavailable because the browser recorder requires ffmpeg, which is not installed; screenshots are included for each finding.

## Test Boundaries

- This was a simulated browser walkthrough, not a recruited human-user study.
- The app ran against a disposable SQLite database with only one seeded, published service. The test did not touch customer records or the primary database.
- Email was configured to an in-memory test mailer and WhatsApp credentials were blank. Real email/WhatsApp delivery, payment processing, government submissions, and live service-provider operations were intentionally not tested.
- Existing validation from the prior task: Laravel 152 tests / 715 assertions, Playwright 14 tests, and Vite production build passed. They were not rerun during this browser walkthrough.

## Issues

### ISSUE-001: Tracking page uses ambiguous application-submitted wording

| Field | Value |
|-------|-------|
| **Severity** | low |
| **Category** | content |
| **URL** | http://127.0.0.1:8020/track?code=TDP-5S38-OXHB |
| **Repro Video** | N/A (static wording on the tracking page) |

**Description**

After a guest request is recorded, the success notice clearly says no application was filed with an official portal. The same tracking page then says “Application Received” and “Your application has been submitted.” This can confuse customers about whether the official government application was actually filed. Use wording such as “Service request received” consistently until an operator really submits the application to the official portal.

**Repro Steps**

1. Open the public service catalog, choose the seeded “Online Form Filling” service, then select “Request service.”
2. Submit the form with synthetic customer details and a harmless test image in the isolated local environment.
3. On the returned tracking page, compare the success notice with the status heading and message.
   ![Tracking page wording](screenshots/issue-001.png)

---

### ISSUE-002: Hindi selection leaves the catalog interface in English

| Field | Value |
|-------|-------|
| **Severity** | medium |
| **Category** | functional |
| **URL** | http://127.0.0.1:8020/services |
| **Repro Video** | N/A (static result after language selection) |

**Description**

Selecting “हिंदी” updates the language selector, but the catalog title, search controls, category navigation, process instructions, and most other interface copy remain in English. A Hindi-speaking customer can reasonably expect the language selector to translate the page.

**Repro Steps**

1. Open the public service catalog.
2. Select “हिंदी” in the language selector.
3. **Observe:** the selector says Hindi while the catalog and its instructions remain English.
   ![Hindi language selected while catalog remains English](screenshots/issue-002.png)

---

### ISSUE-003: Mobile navigation contains stale, irrelevant actions

| Field | Value |
|-------|-------|
| **Severity** | medium |
| **Category** | ux |
| **URL** | http://127.0.0.1:8020/services/categories/digital-and-cyber-cafe-services |
| **Repro Video** | Unavailable (ffmpeg missing; screenshot evidence included) |

**Description**

At a mobile viewport, the navigation drawer shows “Custom Internet Chores,” “Citizen Reviews,” “Start My Task,” and other copy unrelated to the public service catalog. “Custom Internet Chores” navigates to the homepage rather than opening a custom request flow. This makes the primary mobile navigation misleading and leaves the expected action unclear.

**Repro Steps**

1. Open a category page at a mobile viewport (390 × 844).
2. Open the navigation menu.
3. Select “Custom Internet Chores.”
4. **Observe:** the browser returns to the homepage; no custom request form opens.
   ![Mobile menu with unrelated actions](screenshots/issue-003.png)

---

### ISSUE-004: Customer dashboard retains generic marketplace copy

| Field | Value |
|-------|-------|
| **Severity** | medium |
| **Category** | content |
| **URL** | http://127.0.0.1:8020/dashboard |
| **Repro Video** | N/A (static dashboard content) |

**Description**

After customer sign-in, the dashboard promotes “Find Trusted Services Near You,” “Popular ways to get work done,” “Trusted Providers,” and “Verified Reviews.” This copy does not describe the Digital Cafe request-and-tracking workflow and looks like an unrelated generic marketplace template. A customer dashboard should orient users around their service requests, status, documents, and next steps.

**Repro Steps**

1. Sign in with the isolated seeded customer account.
2. Observe the dashboard after redirect to `/dashboard`.
   ![Generic marketplace language on customer dashboard](screenshots/issue-004.png)

---

### ISSUE-005: Track page ignores valid tracking-code submission

| Field | Value |
|-------|-------|
| **Severity** | high |
| **Category** | functional |
| **URL** | http://127.0.0.1:8020/track |
| **Repro Video** | Unavailable (ffmpeg missing; screenshot evidence included) |

**Description**

Entering `TDP-5S38-OXHB`—a code generated by a successful synthetic request—and selecting “Track” leaves the browser on `/track` with no result and no validation/error message. Pressing Enter has the same outcome. The same code works when the tracking URL is opened directly, so the public tracking-code form itself is not completing the lookup.

**Repro Steps**

1. Open `/track`.
2. Enter `TDP-5S38-OXHB` and select “Track” (or press Enter).
3. **Observe:** the form remains unchanged; no tracking result or error appears.
   ![Tracking code entered with no result](screenshots/issue-005.png)

---
