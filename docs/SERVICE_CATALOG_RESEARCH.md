# Digital Cafe Online Service Catalog

**Research scope:** Uttar Pradesh first, with appropriate India-wide services  
**Reference review:** 2026-12-13  
**Catalog implementation:** Laravel `Service` / `ServiceCategory` records; no new catalog tables

## Existing catalog audit

Before expansion, the local SQLite database contained 45 services across 9 categories. Thirty-six had the legacy `is_active` flag set, but none had an admin-approved Digital Cafe charge and there were no bookings. The six requested categories are now the only active public categories. Travel, utility/recharge and business/tax categories remain stored but inactive.

The expanded catalog contains the 95 requested service types plus 3 retained, relevant legacy candidates and 8 optional travel, utility and business/tax records: 106 records total. Existing IDs and service-to-booking relationships are preserved. Legacy combined listings were aligned to a single requested service only when the row had no bookings and had not been edited since creation; granular services are separate records. Marriage/land-record and basic computer/internet legacy records remain unpublished for admin review.

No service, booking, uploaded document or category record was deleted. The database was not reset. No current service is publicly available until it passes the publication gate described below.

Final database verification found 15 identity/document, 12 certificate, 10 scheme, 25 education/exam, 11 employment and 25 digital/cyber-cafe records. The remaining 8 travel, utility and business/tax candidates are in inactive categories. All 106 service rows have no publication approval timestamp, and all Digital Cafe charges remain unapproved. The 45 pre-existing service IDs remain present; 61 new rows were added.

## Six-category catalog

| Category | Requested services | Notes |
|---|---:|---|
| Identity & Document Services | 15 | PAN, Aadhaar PVC ordering only where permitted, voter services, driving-licence steps, Passport Seva steps and ration-card applications. No Aadhaar enrolment or biometric-update claim. |
| Government Certificates | 10 | UP certificates, OBC NCL, UDID, police clearance and other e-District assistance. Two existing marriage/land-record candidates remain unpublished separately. |
| Government Schemes | 10 | PM-Kisan, Ayushman, e-Shram, PMAY, pensions, Jan Dhan, APY, Sukanya Samriddhi and UP scheme/scholarship navigation. No benefit or approval guarantee. |
| Education & Exam Services | 25 | Competitive recruitment, entrance examinations, institution admissions, scholarships, admit cards, results and migration/transcript assistance. Cycle-specific services remain unavailable until current notices are verified. |
| Employment & Job Services | 11 | UP Rojgar Sangam, private job profiles, resume/CV, cover-letter, job-application and freelancing profile assistance. No job or interview guarantee. |
| Digital & Cyber Cafe Services | 24 | Online forms/registration, document/PDF operations, photo/signature formatting, typing, downloads, print/copy, appointment, data-entry and custom quote requests. A legacy basic-computer candidate remains unpublished. |

UP-specific services use official state portals where identified. Central services use the relevant national authority. Jharkhand-specific services, categories and competitor prices are not included.

## Research and official-source register

The [EasyFormApply homepage](https://easyformapply.com/) and [service directory](https://easyformapply.com/services/) were reviewed for category organization, service-guide navigation, fee separation, document transparency and the customer journey. They were used only as research references. No competitor copy, prices, logo, images, branding, reviews or backend code is used in the Digital Cafe catalog.

The project applies the general discovery pattern through its own homepage, dedicated category guides at `/services/categories/{slug}`, and service detail pages. These pages use the project's catalog records, Uttar Pradesh scope, approved fee data and original local illustrations. Tracking, protected document replacement, custom quote requests and operator review remain in the existing application flows. No unverified testimonials, delivery guarantees or privacy claims were added.

Official landing pages were checked where available. A successful page fetch confirms the portal/page identity, not current cycle availability, a particular applicant’s eligibility, a document checklist, a fee, or business authorization.

| Authority / portal | Catalog use | Research limit / publication status |
|---|---|---|
| [UIDAI](https://uidai.gov.in/) | Aadhaar PVC-ordering guidance | Portal identity checked; PVC service availability must be confirmed. No enrolment or biometric services offered. |
| [Protean PAN](https://tinpan.proteantech.in/) | PAN new/correction assistance | Portal checked; current applicant-specific process and fee remain to verify. |
| [Election Commission Voters' Services](https://voters.eci.gov.in/) | Voter new/correction/status/download assistance | Portal checked; eligibility and approvals remain with the Commission. |
| [Parivahan](https://parivahan.gov.in/parivahan/) | Learner, licence application and renewal navigation | Portal checked; service-specific tests, documents and charges remain to verify. |
| [Passport Seva](https://www.passportindia.gov.in/psp) | Fresh, re-issue and appointment steps | Portal checked; category, booklet, normal/Tatkaal and applicant differences affect fees and process. |
| [UP e-District](https://edistrict.up.gov.in/edistrictup/) | Candidate UP certificate, ration-card and pension navigation | Page retrieval failed through the research proxy; no exact service availability, documents or fees claimed. |
| [UDID](https://swavlambancard.gov.in/) | Disability-certificate / UDID candidate | Portal returned 403 content; no requirements or fees inferred. |
| [PM-Kisan](https://pmkisan.gov.in/) | Registration and e-KYC navigation | Portal checked; eligibility and benefit approval remain with the scheme authority. |
| [Ayushman beneficiary portal](https://beneficiary.nha.gov.in/) | Beneficiary lookup guidance | Portal checked; a listing does not establish eligibility. |
| [e-Shram](https://eshram.gov.in/indexmain) | Registration and account-update assistance | Portal checked; current applicant requirements remain to verify. |
| [UP Scholarship](https://scholarship.up.gov.in/) | UP Scholarship assistance | Page retrieval failed through the research proxy; session dates, documents and eligibility are not asserted. |
| [UPPSC](https://uppsc.up.nic.in/) | UPPSC application assistance | Portal checked; no current recruitment cycle is asserted. |
| [UPSSSC](https://upsssc.gov.in/) | UPSSSC application assistance | Page retrieval failed through the research proxy; current notices and application links require review. |
| [UP Police Recruitment Board](https://uppbpb.gov.in/) | UP Police application assistance | Portal checked; no current recruitment cycle is asserted. |
| [UP Rojgar Sangam](https://sewayojan.up.nic.in/) | Job-seeker registration navigation | Portal checked; registration does not guarantee employment. |
| [National Scholarship Portal](https://scholarships.gov.in/) | National scholarship navigation | Portal checked; scheme eligibility, dates and verification requirements vary. |
| [SSC](https://ssc.gov.in/), [UPSC](https://upsc.gov.in/), and [NTA](https://exams.nta.ac.in/) | Candidate examination-form services | Portal links are candidates only; current notices, cycles, fees and required documents need admin review before activation. |

Other proposed portal links in the catalog are marked for admin review when the current page or applicable notice was not verified. A URL alone is not treated as evidence that the business may provide the service.

## Pricing and verification

| Component | Current catalog rule |
|---|---|
| Government fee | A numeric fee is shown only when an official source URL and verification date are stored. Otherwise the display is “Varies” or “check the official portal.” |
| Digital Cafe service charge | All charges remain pending until an administrator enters and approves an amount. Competitor desk fees are not copied. |
| Applicable tax | Amount remains unknown until an administrator records the amount (including verified zero, if applicable), source URL and check date. |
| Total payable | Calculated only when the government fee, approved cafe charge and applicable tax each have a verified amount and source. Otherwise it is not calculated. |
| Applicant variation | Admin fee notes can record variation by service, applicant type, category or current notice. No variation is guessed in seed data. |

The only exact official-fee amount retained in the legacy catalog is Udyam registration at ₹0 from its official portal. That information-only record remains in an inactive business/tax category and is not offered as a paid registration service. No exact fee has been inferred for the six active categories.

## Admin approval and request workflows

- New service rows are inactive and have no public approval timestamp.
- Public queries require the service to be active, its category to be active, its research status to be `verified`, and an administrator approval timestamp.
- Admin service editing keeps publication approval separate from cafe-charge approval. Official fee and tax amounts require source URLs and verification dates.
- Publication, cafe-charge, government-fee and tax changes are recorded in the existing audit log.
- Standard catalog requests are tracked as Digital Cafe requests; the form explicitly states it does not file an application with an authority.
- Custom digital paperwork uses a manual quote/operator-review flow with no price or official application submitted until the operator confirms the scope.
- Legacy generic pages redirect to a reviewed catalog service or the catalog; the old generic POST endpoint does not create an unverified booking.

## Image provenance

Catalog services use local, original category illustrations with category-appropriate alt text. No external images, competitor logo, government emblem or approval badge is used. See [SERVICE_IMAGE_ATTRIBUTIONS.md](./SERVICE_IMAGE_ATTRIBUTIONS.md) for the asset and rights register.
