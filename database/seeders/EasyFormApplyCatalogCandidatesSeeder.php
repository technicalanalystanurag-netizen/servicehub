<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

class EasyFormApplyCatalogCandidatesSeeder extends Seeder
{
    private const SOURCE_URL = 'https://easyformapply.com/#servicesCatalog';

    private const REVIEW_NOTICE = 'This service name was found in a third-party catalog. Independently verify local availability, the official process, any required authorization, scope and fees before enabling it.';

    public function run(): void
    {
        $categories = ServiceCategory::query()->get()->keyBy('slug');

        $candidates = [
            [
                'name' => 'Tenant Verification Assistance',
                'hindi_name' => 'किरायेदार सत्यापन सहायता',
                'slug' => 'tenant-verification-assistance',
                'category' => 'government-certificates',
                'short_description' => 'Candidate listing for locating the applicable local tenant-verification process.',
                'description' => 'A candidate listing for help finding a local tenant-verification process. Availability and requirements depend on the relevant police or local authority; do not collect personal documents until the process is confirmed.',
                'duration' => 30,
            ],
            [
                'name' => 'Certificate and Degree Verification Guidance',
                'hindi_name' => 'प्रमाणपत्र व डिग्री सत्यापन मार्गदर्शन',
                'slug' => 'certificate-degree-verification-guidance',
                'category' => 'education-and-exams',
                'short_description' => 'Candidate listing for locating a board or institution’s verification process.',
                'description' => 'Guidance for finding a certificate or degree verification process for a named institution. Verification channels, required evidence, fees and results are controlled by the issuing board or institution.',
                'duration' => 40,
            ],
            [
                'name' => 'Hotel and Tour Booking Enquiry',
                'hindi_name' => 'होटल व यात्रा बुकिंग पूछताछ',
                'slug' => 'hotel-tour-booking-enquiry',
                'category' => 'travel-and-ticketing',
                'short_description' => 'Unpublished candidate listing pending confirmation of a booking provider and service scope.',
                'description' => 'Candidate listing only. No hotel or tour booking provider, authorization, cancellation terms or fee schedule has been verified; do not accept payment or represent a reservation as confirmed.',
                'duration' => 30,
            ],
            [
                'name' => 'Travel Insurance Information',
                'hindi_name' => 'यात्रा बीमा जानकारी',
                'slug' => 'travel-insurance-information',
                'category' => 'travel-and-ticketing',
                'short_description' => 'Unpublished candidate listing pending verification of an authorized insurance channel.',
                'description' => 'Candidate information listing only. Insurance products, policy terms, eligibility and sales authorization have not been verified; do not provide coverage advice or accept an insurance application.',
                'duration' => 30,
            ],
            [
                'name' => 'International Visa Application Guidance',
                'hindi_name' => 'अंतरराष्ट्रीय वीज़ा आवेदन मार्गदर्शन',
                'slug' => 'international-visa-application-guidance',
                'category' => 'travel-and-ticketing',
                'short_description' => 'Unpublished candidate listing pending country-specific process and authorization review.',
                'description' => 'Candidate listing only. Visa rules, application channels and supporting documents vary by destination and applicant. No immigration advice, representation or visa outcome is offered.',
                'duration' => 45,
            ],
        ];

        foreach ($candidates as $candidate) {
            $categoryId = $categories->get($candidate['category'])?->id;

            if ($categoryId === null) {
                throw new \RuntimeException('Missing service category for '.$candidate['slug'].'. Run ServiceCategorySeeder first.');
            }

            unset($candidate['category']);

            Service::query()->firstOrCreate(
                ['slug' => $candidate['slug']],
                array_merge($candidate, [
                    'category_id' => $categoryId,
                    'provider_id' => null,
                    'document_checklist' => 'Requirements have not been verified. Confirm the official process before collecting documents.',
                    'price' => 0,
                    'cafe_service_charge' => null,
                    'cafe_charge_approved_at' => null,
                    'cafe_charge_approved_by' => null,
                    'government_fee' => null,
                    'government_fee_note' => 'No current official fee amount or fee schedule was verified.',
                    'government_fee_source_url' => null,
                    'government_fee_verified_at' => null,
                    'eligibility' => 'Eligibility and approval are determined by the relevant authority or provider; verify the current requirements before offering assistance.',
                    'official_application_url' => null,
                    'processing_notes' => self::REVIEW_NOTICE,
                    'tax_treatment_note' => 'Tax treatment has not been verified. No combined total is shown.',
                    'tax_amount' => null,
                    'tax_source_url' => null,
                    'tax_verified_at' => null,
                    'request_mode' => 'standard',
                    'public_approved_at' => null,
                    'public_approved_by' => null,
                    'verification_status' => 'requires_admin_review',
                    'research_source_url' => self::SOURCE_URL,
                    'research_verified_at' => null,
                    'is_featured' => false,
                    'is_active' => false,
                ])
            );
        }
    }
}
