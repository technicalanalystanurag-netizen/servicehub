<?php

namespace Database\Seeders;

use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

class ServiceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Identity & Documents',
                'hindi_name' => 'पहचान व दस्तावेज',
                'slug' => 'identity-and-documents',
                'emoji' => '🪪',
                'description' => 'Applicant-led online assistance for identity records and document updates. Regulated biometric services are handled only by authorized centres.',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'Government Certificates',
                'hindi_name' => 'सरकारी प्रमाण पत्र',
                'slug' => 'government-certificates',
                'emoji' => '📜',
                'description' => 'Application guidance for Uttar Pradesh certificates and e-District services. Eligibility, documents, fees and approvals are set by the relevant department.',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'Government Schemes',
                'hindi_name' => 'सरकारी योजनाएं',
                'slug' => 'government-schemes',
                'emoji' => '🌾',
                'description' => 'Help navigating official scheme portals; eligibility and benefit approval remain with the administering department.',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'Education & Exams',
                'hindi_name' => 'शिक्षा व परीक्षा',
                'slug' => 'education-and-exams',
                'emoji' => '🎓',
                'description' => 'Applicant-led exam, admission and scholarship form assistance. Notices, eligibility and official charges vary by institution and application cycle.',
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'name' => 'Digital & Cyber Cafe Services',
                'hindi_name' => 'डिजिटल व साइबर कैफे सेवाएं',
                'slug' => 'digital-and-cyber-cafe-services',
                'emoji' => '💻',
                'description' => 'Document preparation, printing, scanning, typing and related digital desk services. Cafe charges are shown only after admin approval.',
                'sort_order' => 6,
                'is_active' => true,
            ],
            [
                'name' => 'Employment & Jobs',
                'hindi_name' => 'रोजगार व नौकरी',
                'slug' => 'employment-and-jobs',
                'emoji' => '💼',
                'description' => 'Assistance with official Uttar Pradesh employment registration and recruitment forms; job selection is never guaranteed.',
                'sort_order' => 5,
                'is_active' => true,
            ],
            [
                'name' => 'Travel & Ticketing',
                'hindi_name' => 'यात्रा व टिकट बुकिंग',
                'slug' => 'travel-and-ticketing',
                'emoji' => '🚆',
                'description' => 'Ticketing information and booking assistance only where an authorized booking channel is available.',
                'sort_order' => 7,
                'is_active' => false,
            ],
            [
                'name' => 'Utility Bills & Recharge',
                'hindi_name' => 'बिल भुगतान व रिचार्ज',
                'slug' => 'utility-bills-and-recharge',
                'emoji' => '⚡',
                'description' => 'Bill-payment and recharge services require a verified payment partner and are not enabled until configured.',
                'sort_order' => 8,
                'is_active' => false,
            ],
            [
                'name' => 'Business & Tax Assistance',
                'hindi_name' => 'व्यवसाय व कर सहायता',
                'slug' => 'business-and-tax',
                'emoji' => '📊',
                'description' => 'Information about official business and tax portals. Regulated or restricted filings remain unavailable until reviewed.',
                'sort_order' => 9,
                'is_active' => false,
            ],
        ];

        foreach ($categories as $category) {
            ServiceCategory::updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
