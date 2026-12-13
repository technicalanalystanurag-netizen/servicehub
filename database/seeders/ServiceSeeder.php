<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    private const CHECKLIST_NOTICE = 'The official portal determines the applicant-specific document checklist; confirm it before submission.';

    private const ELIGIBILITY_NOTICE = 'Eligibility and approval are determined by the relevant authority; verify current rules on the official portal.';

    private const TAX_NOTICE = 'GST/tax treatment has not been verified. No combined total is shown.';

    public function run(): void
    {
        $categories = ServiceCategory::query()->get()->keyBy('slug');
        $portalService = function (
            string $name,
            string $hindiName,
            string $slug,
            string $category,
            string $description,
            int $duration,
            ?string $portal = null,
            string $verification = 'requires_admin_review',
            bool $active = false,
            ?string $eligibility = null,
            ?string $processing = null,
        ): array {
            return [
                'name' => $name,
                'hindi_name' => $hindiName,
                'slug' => $slug,
                'category' => $category,
                'short_description' => str($description)->limit(180)->toString(),
                'description' => $description,
                'document_checklist' => self::CHECKLIST_NOTICE,
                'duration' => $duration,
                'is_featured' => false,
                'is_active' => $active,
                'verification_status' => $verification,
                'official_application_url' => $portal,
                'research_source_url' => $portal,
                'research_verified_at' => $verification === 'partially_verified' || $verification === 'verified'
                    ? '2026-12-13'
                    : null,
                'government_fee_note' => 'No current official fee amount was verified; check the linked portal before payment.',
                'government_fee_source_url' => null,
                'government_fee_verified_at' => null,
                'eligibility' => $eligibility ?: self::ELIGIBILITY_NOTICE,
                'processing_notes' => $processing,
                'tax_treatment_note' => self::TAX_NOTICE,
            ];
        };

        $services = [
            // Identity and documents
            $portalService('Aadhaar Online Assistance', 'आधार ऑनलाइन सहायता', 'aadhaar-card', 'identity-and-documents',
                'Help with applicant-led Aadhaar portal tasks and document preparation. New enrolment and biometric updates are available only at an authorized Aadhaar centre.',
                30, 'https://uidai.gov.in/', 'requires_admin_review', false,
                'Aadhaar eligibility and available update options are determined by UIDAI.',
                'The applicant must attend an authorized centre for any required biometric capture.'),
            $portalService('PAN Card Application / Correction', 'पैन कार्ड आवेदन / संशोधन', 'pan-card', 'identity-and-documents',
                'Assistance preparing a PAN application or correction through an authorized official channel. Portal charges and delivery options vary.',
                30, 'https://tinpan.proteantech.in/', 'partially_verified'),
            $portalService('Voter ID Application / Correction', 'मतदाता पहचान पत्र आवेदन / संशोधन', 'voter-id-card', 'identity-and-documents',
                'Applicant-led help with voter registration, electoral-roll corrections and application status through the Election Commission portal.',
                30, 'https://voters.eci.gov.in/', 'partially_verified'),
            $portalService('Driving Licence Application Assistance', 'ड्राइविंग लाइसेंस आवेदन सहायता', 'driving-license', 'identity-and-documents',
                'Help navigating the official transport portal for eligible learner or driving-licence services. Tests and approvals remain with the transport authority.',
                45, 'https://parivahan.gov.in/parivahan/', 'requires_admin_review'),
            $portalService('Passport Application Assistance', 'पासपोर्ट आवेदन सहायता', 'passport-application', 'identity-and-documents',
                'Assistance with the Passport Seva application steps. The applicant must follow current appointment, document and in-person verification requirements.',
                45, 'https://www.passportindia.gov.in/psp', 'partially_verified', false,
                'Indian citizenship and case-specific eligibility are assessed by Passport Seva.',
                'Passport fees depend on booklet, applicant, service type and normal/Tatkaal selection; verify at Passport Seva.'),

            // Uttar Pradesh certificates and public services
            $portalService('Caste Certificate Application Assistance', 'जाति प्रमाण पत्र आवेदन सहायता', 'caste-certificate', 'government-certificates',
                'Help preparing an application through Uttar Pradesh e-District / e-Sathi. Issuance is decided by the competent authority.',
                45, 'https://edistrict.up.gov.in/edistrictup/', 'partially_verified'),
            $portalService('Income Certificate Application Assistance', 'आय प्रमाण पत्र आवेदन सहायता', 'income-certificate', 'government-certificates',
                'Help preparing an Uttar Pradesh income-certificate application. Required evidence and fee must be confirmed for the applicant and district.',
                40, 'https://edistrict.up.gov.in/edistrictup/', 'partially_verified'),
            $portalService('Domicile / Residence Certificate Assistance', 'निवास प्रमाण पत्र आवेदन सहायता', 'domicile-certificate', 'government-certificates',
                'Help navigating the Uttar Pradesh residence-certificate application. Approval is made by the relevant authority.',
                40, 'https://edistrict.up.gov.in/edistrictup/', 'partially_verified'),
            $portalService('Birth Certificate Assistance', 'जन्म प्रमाण पत्र सहायता', 'birth-certificate', 'government-certificates',
                'Guidance for the applicable birth-record service through the relevant local authority or Uttar Pradesh e-District.',
                40, 'https://edistrict.up.gov.in/edistrictup/', 'partially_verified'),
            $portalService('Death Certificate Assistance', 'मृत्यु प्रमाण पत्र सहायता', 'death-certificate', 'government-certificates',
                'Guidance for locating the applicable local death-registration service and preparing its application.',
                40, 'https://edistrict.up.gov.in/edistrictup/', 'partially_verified'),
            $portalService('Marriage Certificate Assistance', 'विवाह प्रमाण पत्र सहायता', 'marriage-certificate', 'government-certificates',
                'Help locating the relevant Uttar Pradesh marriage-registration process. Applicable rules and supporting documents vary by case.',
                45, 'https://edistrict.up.gov.in/edistrictup/', 'partially_verified'),
            $portalService('EWS Certificate Assistance', 'ईडब्ल्यूएस प्रमाण पत्र सहायता', 'ews-certificate', 'government-certificates',
                'Guidance for checking the applicable Economically Weaker Section certificate service and its current requirements.',
                40, 'https://edistrict.up.gov.in/edistrictup/', 'partially_verified'),
            $portalService('Khatauni / Land Record Assistance', 'खतौनी / भूमि अभिलेख सहायता', 'khatauni-land-record', 'government-certificates',
                'Help locating official Uttar Pradesh land-record and e-District services. This does not certify ownership or replace an official record.',
                30, 'https://edistrict.up.gov.in/edistrictup/', 'partially_verified'),

            // Government schemes
            $portalService('PM-Kisan e-KYC / Status Assistance', 'पीएम-किसान ई-केवाईसी / स्थिति सहायता', 'pm-kisan-ekyc', 'government-schemes',
                'Help checking PM-Kisan status and navigating applicant-led e-KYC. Benefits and eligibility are decided by the scheme authority.',
                30, 'https://pmkisan.gov.in/', 'partially_verified', false,
                'The scheme authority applies current eligibility and exclusion rules.',
                'Biometric e-KYC is available only through CSC VLE or another authorized login; this cafe does not claim that authorization.'),
            $portalService('Ayushman Bharat Beneficiary Assistance', 'आयुष्मान भारत लाभार्थी सहायता', 'ayushman-card', 'government-schemes',
                'Help checking the official PM-JAY beneficiary portal and preparing the applicant-led next steps. Eligibility is not guaranteed.',
                30, 'https://beneficiary.nha.gov.in/', 'partially_verified'),
            $portalService('e-Shram Registration Assistance', 'ई-श्रम पंजीकरण सहायता', 'esharam-card', 'government-schemes',
                'Applicant-led guidance for e-Shram registration and account updates through the Ministry of Labour and Employment portal.',
                30, 'https://eshram.gov.in/indexmain', 'partially_verified'),
            $portalService('UP Ration Card Assistance', 'उत्तर प्रदेश राशन कार्ड सहायता', 'ration-card', 'government-schemes',
                'Help locating the applicable Uttar Pradesh public distribution or e-District service. Changes and eligibility are decided by the department.',
                40, 'https://edistrict.up.gov.in/edistrictup/', 'partially_verified'),
            $portalService('UP Pension Application Assistance', 'उत्तर प्रदेश पेंशन आवेदन सहायता', 'pension-application', 'government-schemes',
                'Help finding an applicable pension service on the Uttar Pradesh e-District portal and preparing the applicant checklist.',
                45, 'https://edistrict.up.gov.in/edistrictup/', 'partially_verified'),

            // Education, examinations and employment
            $portalService('SSC Examination Form Assistance', 'एसएससी परीक्षा फॉर्म सहायता', 'ssc-exam-form', 'education-and-exams',
                'Applicant-led form preparation for current SSC recruitment notices. Eligibility, deadlines and examination charges follow each notice.',
                45, 'https://ssc.gov.in/', 'requires_admin_review'),
            $portalService('UPSC Examination Form Assistance', 'यूपीएससी परीक्षा फॉर्म सहायता', 'upsc-form', 'education-and-exams',
                'Applicant-led form preparation for current UPSC notices. Confirm eligibility, documents and charges in the active notification.',
                50, 'https://upsc.gov.in/', 'requires_admin_review'),
            $portalService('NEET UG Application Assistance', 'नीट यूजी आवेदन सहायता', 'neet-form', 'education-and-exams',
                'Help preparing an application for the active NEET UG cycle. Eligibility and official charges vary by the current information bulletin.',
                45, 'https://exams.nta.ac.in/NEET/', 'requires_admin_review'),
            $portalService('JEE / CUET / Railway Exam Assistance', 'जेईई / सीयूईटी / रेलवे परीक्षा सहायता', 'jee-cuet-railway-form', 'education-and-exams',
                'Applicant-led help with current entrance or recruitment forms. Each examination has separate notices, eligibility and official charges.',
                50, 'https://exams.nta.ac.in/', 'requires_admin_review'),
            $portalService('College Admission Form Assistance', 'कॉलेज प्रवेश फॉर्म सहायता', 'college-admission', 'education-and-exams',
                'Help completing a selected institution’s admission form. Admission, seat allocation, eligibility and deadlines are controlled by that institution.',
                50, null, 'requires_admin_review'),
            $portalService('UP Scholarship Application Assistance', 'उत्तर प्रदेश छात्रवृत्ति आवेदन सहायता', 'up-scholarship-application', 'education-and-exams',
                'Help navigating the Uttar Pradesh scholarship portal. The portal states that students must complete OTR before applying for the relevant session.',
                45, 'https://scholarship.up.gov.in/', 'partially_verified'),
            $portalService('Admit Card / Result Download Assistance', 'प्रवेश पत्र / परिणाम डाउनलोड सहायता', 'admit-card-result-download', 'education-and-exams',
                'Help locating an official exam or institution admit-card/result page. Publication dates and access rules vary by examination.',
                20, null, 'requires_admin_review'),
            $portalService('Job Application Form Assistance', 'नौकरी आवेदन फॉर्म सहायता', 'job-application', 'employment-and-jobs',
                'Help preparing an application for a current recruitment notice. The applicant remains responsible for confirming eligibility and final submission.',
                40, 'https://sewayojan.up.nic.in/', 'partially_verified'),
            $portalService('UP Rojgaar Sangam Registration Assistance', 'रोजगार संगम पंजीकरण सहायता', 'up-employment-registration', 'employment-and-jobs',
                'Help with job-seeker profile registration and navigation on the Uttar Pradesh Rojgaar Sangam portal.',
                30, 'https://sewayojan.up.nic.in/', 'partially_verified'),
            $portalService('Resume / CV Preparation', 'रिज्यूमे / सीवी तैयार करना', 'resume-cv-preparation', 'employment-and-jobs',
                'Formatting and preparing a resume or CV from information supplied and approved by the customer.',
                45, null, 'requires_admin_review'),

            // Digital and cyber cafe desk services
            $portalService('Online Form Filling', 'ऑनलाइन फॉर्म भरना', 'online-form-filling', 'digital-and-cyber-cafe-services',
                'Applicant-led assistance entering information into a selected online form. The customer reviews and approves all details before submission.',
                30, null, 'requires_admin_review'),
            $portalService('Document Printing', 'दस्तावेज प्रिंट करना', 'document-printing', 'digital-and-cyber-cafe-services',
                'Print customer-provided documents. Paper type, colour and per-page charge require admin confirmation before booking.',
                15, null, 'requires_admin_review'),
            $portalService('Document Scanning', 'दस्तावेज स्कैन करना', 'document-scanning', 'digital-and-cyber-cafe-services',
                'Scan customer-provided documents into a digital file. Per-page charge and file-delivery method require admin confirmation.',
                15, null, 'requires_admin_review'),
            $portalService('Photocopy / Xerox', 'फोटोकॉपी / ज़ेरॉक्स', 'photocopy-xerox', 'digital-and-cyber-cafe-services',
                'Photocopy customer-provided documents. Paper size, colour and per-page charge require admin confirmation.',
                10, null, 'requires_admin_review'),
            $portalService('Photo / Signature Resizing', 'फोटो / हस्ताक्षर का आकार बदलना', 'photo-signature-resizing', 'digital-and-cyber-cafe-services',
                'Resize customer-provided photos or signatures to the dimensions and file limits published by the relevant portal.',
                20, null, 'requires_admin_review'),
            $portalService('PDF Merge / Compress / Format', 'पीडीएफ जोड़ना / छोटा करना / फॉर्मेट करना', 'pdf-document-formatting', 'digital-and-cyber-cafe-services',
                'Basic document conversion, merging and compression for customer-provided files. The customer must review the final document.',
                20, null, 'requires_admin_review'),
            $portalService('Typing / Application Drafting', 'टाइपिंग / आवेदन लेखन', 'typing-application-drafting', 'digital-and-cyber-cafe-services',
                'Type or format customer-provided text and simple applications. Legal advice and certification are not provided.',
                30, null, 'requires_admin_review'),
            $portalService('Email / Document Upload Assistance', 'ईमेल / दस्तावेज अपलोड सहायता', 'email-document-upload', 'digital-and-cyber-cafe-services',
                'Basic help using the customer’s own email or uploading documents to a portal. Passwords and one-time codes remain under customer control.',
                20, null, 'requires_admin_review'),
            $portalService('Basic Computer / Internet Assistance', 'बेसिक कंप्यूटर / इंटरनेट सहायता', 'basic-computer-internet', 'digital-and-cyber-cafe-services',
                'Basic computer and internet access assistance. Session duration and charges require admin confirmation.',
                30, null, 'requires_admin_review'),

            // Travel, utility, and business candidates require capability checks
            $portalService('IRCTC Train Ticket Assistance', 'आईआरसीटीसी ट्रेन टिकट सहायता', 'irctc-train-ticket', 'travel-and-ticketing',
                'Candidate service only. Booking is disabled until the business confirms it has an authorized channel and publishes applicable charges.',
                20, 'https://www.irctc.co.in/nget/train-search', 'requires_admin_review', false,
                'Passenger and booking conditions are controlled by IRCTC.',
                'No agency authorization or partner arrangement was verified.'),
            $portalService('Bus / Flight Ticket Assistance', 'बस / फ्लाइट टिकट सहायता', 'bus-flight-ticket', 'travel-and-ticketing',
                'Candidate service only. Booking remains disabled until a provider, authorization and fee schedule are verified.',
                30, null, 'requires_admin_review', false),
            $portalService('Utility Bill Payment Assistance', 'यूटिलिटी बिल भुगतान सहायता', 'utility-bill-payment', 'utility-bills-and-recharge',
                'Candidate service only. No bill-payment provider or payment authorization is configured; do not collect customer payment through this listing.',
                15, 'https://www.uppcl.org/', 'requires_admin_review', false),
            $portalService('Mobile / DTH Recharge Assistance', 'मोबाइल / डीटीएच रिचार्ज सहायता', 'mobile-dth-recharge', 'utility-bills-and-recharge',
                'Candidate service only. Enable only after an authorized recharge provider and customer fee schedule are confirmed.',
                10, null, 'requires_admin_review', false),
            $portalService('Udyam Registration Information', 'उद्यम पंजीकरण जानकारी', 'udyam-registration-information', 'business-and-tax',
                'Information-only candidate. The official portal states registration is free and that private systems, agencies or persons are not authorized to undertake MSME registration.',
                20, 'https://udyamregistration.gov.in/', 'verified', false,
                'The enterprise must meet the current MSME classification and portal requirements.',
                'Do not offer registration as a paid third-party service; the official portal provides the process.'),
            $portalService('GST Portal Assistance', 'जीएसटी पोर्टल सहायता', 'gst-portal-assistance', 'business-and-tax',
                'Inactive candidate pending tax/legal review and verification of the business’s authority to provide the requested filing assistance.',
                45, 'https://www.gst.gov.in/', 'requires_admin_review', false),
            $portalService('Income Tax Return Assistance', 'आयकर रिटर्न सहायता', 'income-tax-return-assistance', 'business-and-tax',
                'Inactive candidate pending tax/legal review, service scope and qualification checks.',
                60, 'https://www.incometax.gov.in/iec/foportal/', 'requires_admin_review', false),
            $portalService('FSSAI Application Information', 'एफएसएसएआई आवेदन जानकारी', 'fssai-application-information', 'business-and-tax',
                'Inactive candidate pending verification of the application type, fee schedule and permissible assistance scope.',
                45, 'https://foscos.fssai.gov.in/', 'requires_admin_review', false),
        ];

        foreach ($services as &$serviceData) {
            if ($serviceData['slug'] === 'udyam-registration-information') {
                $serviceData['government_fee'] = 0;
                $serviceData['government_fee_note'] = 'The official portal states that Udyam registration is free and private agencies are not authorized to undertake MSME registration.';
                $serviceData['government_fee_source_url'] = 'https://udyamregistration.gov.in/';
                $serviceData['government_fee_verified_at'] = '2026-12-13';
            }
        }
        unset($serviceData);

        foreach ($services as $serviceData) {
            $categoryId = $categories->get($serviceData['category'])?->id;
            unset($serviceData['category']);

            $service = Service::query()->firstOrNew(['slug' => $serviceData['slug']]);
            if ($service->exists) {
                if ($service->category_id === null && $categoryId !== null) {
                    $service->category_id = $categoryId;
                    $service->save();
                }

                continue;
            }

            $service->fill(array_merge($serviceData, [
                'category_id' => $categoryId,
                'provider_id' => null,
                'price' => 0,
                'cafe_service_charge' => null,
                'cafe_charge_approved_at' => null,
                'cafe_charge_approved_by' => null,
            ]));
            $service->save();
        }
    }
}
