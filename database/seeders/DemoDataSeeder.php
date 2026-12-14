<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\DocumentReplacement;
use App\Models\Operator;
use App\Models\OperatorBooking;
use App\Models\Refund;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->createUsers();
        $this->createOperators();
        $this->createBookings();
        $this->createDocuments();
        $this->createReplacements();
        $this->createRefunds();
        $this->createOperatorBookings();
    }

    private function createUsers(): void
    {
        // Admin user
        User::updateOrCreate(
            ['email' => 'admin@servicehub.test'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        // Customer users
        $customers = [
            ['name' => 'Rajesh Kumar', 'email' => 'rajesh@demo.com'],
            ['name' => 'Priya Sharma', 'email' => 'priya@demo.com'],
            ['name' => 'Amit Patel', 'email' => 'amit@demo.com'],
            ['name' => 'Sneha Singh', 'email' => 'sneha@demo.com'],
            ['name' => 'Vikram Yadav', 'email' => 'vikram@demo.com'],
            ['name' => 'Anita Verma', 'email' => 'anita@demo.com'],
            ['name' => 'Rohit Gupta', 'email' => 'rohit@demo.com'],
            ['name' => 'Kavya Reddy', 'email' => 'kavya@demo.com'],
        ];

        foreach ($customers as $c) {
            User::updateOrCreate(
                ['email' => $c['email']],
                [
                    'name' => $c['name'],
                    'password' => Hash::make('password'),
                    'role' => 'customer',
                    'email_verified_at' => now(),
                ]
            );
        }
    }

    private function createOperators(): void
    {
        $operators = [
            [
                'name' => 'Priya Sharma',
                'email' => 'operator1@servicehub.test',
                'phone' => '9876543210',
                'whatsapp_number' => '919876543210',
                'specialization' => 'general',
                'is_approved' => true,
                'is_active' => true,
                'approved_at' => now()->subDays(30),
                'password' => Hash::make('password'),
            ],
            [
                'name' => 'Rahul Verma',
                'email' => 'operator2@servicehub.test',
                'phone' => '9876543211',
                'whatsapp_number' => '919876543211',
                'specialization' => 'schemes',
                'is_approved' => true,
                'is_active' => true,
                'approved_at' => now()->subDays(25),
                'password' => Hash::make('password'),
            ],
            [
                'name' => 'Anjali Singh',
                'email' => 'operator3@servicehub.test',
                'phone' => '9876543212',
                'whatsapp_number' => '919876543212',
                'specialization' => 'exams',
                'is_approved' => true,
                'is_active' => true,
                'approved_at' => now()->subDays(20),
                'password' => Hash::make('password'),
            ],
            [
                'name' => 'Vikram Patel',
                'email' => 'operator4@servicehub.test',
                'phone' => '9876543213',
                'whatsapp_number' => '919876543213',
                'specialization' => 'passport',
                'is_approved' => true,
                'is_active' => true,
                'approved_at' => now()->subDays(15),
                'password' => Hash::make('password'),
            ],
            [
                'name' => 'Sneha Gupta',
                'email' => 'operator5@servicehub.test',
                'phone' => '9876543214',
                'whatsapp_number' => '919876543214',
                'specialization' => 'ticketing',
                'is_approved' => true,
                'is_active' => true,
                'approved_at' => now()->subDays(10),
                'password' => Hash::make('password'),
            ],
        ];

        foreach ($operators as $op) {
            Operator::updateOrCreate(
                ['email' => $op['email']],
                $op
            );
        }
    }

    private function createBookings(): void
    {
        $customers = User::where('role', 'customer')->get();
        $services = Service::where('is_active', true)
            ->where('public_approved_at', '!=', null)
            ->get();
        $statuses = ['pending', 'approved', 'in_progress', 'completed', 'completed', 'completed', 'rejected'];

        $bookingData = [
            ['service' => 'pan-card-application', 'customer' => 'rajesh@demo.com', 'status' => 'completed', 'days_ago' => 2],
            ['service' => 'aadhaar-updates-downloads-pvc', 'customer' => 'priya@demo.com', 'status' => 'completed', 'days_ago' => 5],
            ['service' => 'voter-id-registration-correction', 'customer' => 'amit@demo.com', 'status' => 'in_progress', 'days_ago' => 1],
            ['service' => 'driving-license-learning-permanent', 'customer' => 'sneha@demo.com', 'status' => 'approved', 'days_ago' => 3],
            ['service' => 'passport-application-renewal', 'customer' => 'vikram@demo.com', 'status' => 'pending', 'days_ago' => 0],
            ['service' => 'caste-certificate', 'customer' => 'anita@demo.com', 'status' => 'completed', 'days_ago' => 10],
            ['service' => 'income-certificate', 'customer' => 'rohit@demo.com', 'status' => 'completed', 'days_ago' => 15],
            ['service' => 'pm-kisan-samman-nidhi', 'customer' => 'kavya@demo.com', 'status' => 'completed', 'days_ago' => 20],
            ['service' => 'ayushman-bharat-health-card', 'customer' => 'rajesh@demo.com', 'status' => 'in_progress', 'days_ago' => 1],
            ['service' => 'government-job-applications', 'customer' => 'priya@demo.com', 'status' => 'pending', 'days_ago' => 0],
            ['service' => 'irctc-train-ticket', 'customer' => 'amit@demo.com', 'status' => 'completed', 'days_ago' => 2],
            ['service' => 'pmay-housing-scheme', 'customer' => 'sneha@demo.com', 'status' => 'rejected', 'days_ago' => 7],
        ];

        foreach ($bookingData as $index => $data) {
            $customer = $customers->where('email', $data['customer'])->first();
            $service = $services->where('slug', $data['service'])->first();

            if (! $customer || ! $service) {
                continue;
            }

            $bookingDate = now()->subDays($data['days_ago']);
            $trackingCode = 'TDP-'.Str::upper(Str::random(4)).'-'.Str::upper(Str::random(4));
            $receiptNumber = 'RCP-'.Str::upper(Str::random(8));

            $booking = Booking::updateOrCreate(
                ['tracking_code' => $trackingCode],
                [
                    'user_id' => $customer->id,
                    'customer_name' => $customer->name,
                    'whatsapp_number' => $customer->phone,
                    'customer_email' => $customer->email,
                    'service_id' => $service->id,
                    'provider_id' => $service->provider_id,
                    'tracking_code' => $trackingCode,
                    'receipt_number' => $receiptNumber,
                    'total_amount' => $service->cafe_service_charge ?? 100,
                    'booking_date' => $bookingDate->toDateString(),
                    'booking_time' => $bookingDate->format('H:i'),
                    'status' => $data['status'],
                    'payment_status' => in_array($data['status'], ['completed', 'in_progress', 'approved']) ? 'paid' : 'pending',
                    'customer_notes' => 'Demo booking for '.$service->name,
                    'completed_at' => in_array($data['status'], ['completed']) ? $bookingDate->addHours(rand(1, 24)) : null,
                ]
            );

            // Create some operator bookings
            if (in_array($data['status'], ['approved', 'in_progress', 'completed'])) {
                $operators = Operator::where('is_approved', true)->where('is_active', true)->get();
                if ($operators->count() > 0) {
                    $operator = $operators->random();
                    OperatorBooking::updateOrCreate(
                        ['booking_id' => $booking->id, 'operator_id' => $operator->id],
                        [
                            'status' => $data['status'] === 'completed' ? 'completed' : $data['status'],
                            'accepted_at' => $bookingDate->addMinutes(rand(10, 120)),
                            'completed_at' => $data['status'] === 'completed' ? $bookingDate->addHours(rand(2, 24)) : null,
                        ]
                    );
                }
            }
        }
    }

    private function createDocuments(): void
    {
        $bookings = Booking::all();
        $documentTypes = [
            'aadhaar' => 'Aadhaar Card / ID Proof',
            'photo' => 'Passport Size Photo',
            'signature' => 'Candidate Signature',
            'marksheet' => 'Marksheet / Certificate',
            'other' => 'Other Document',
        ];

        foreach ($bookings as $booking) {
            if ($booking->status === 'pending') {
                continue;
            }

            $numDocs = rand(2, 4);
            $types = array_rand($documentTypes, $numDocs);
            $types = is_array($types) ? $types : [$types];

            foreach ($types as $type) {
                BookingDocument::updateOrCreate(
                    [
                        'booking_id' => $booking->id,
                        'document_type' => $type,
                    ],
                    [
                        'document_label' => $documentTypes[$type],
                        'file_path' => "booking_documents/{$booking->id}/{$type}_demo.pdf",
                        'original_name' => "{$documentTypes[$type]}.pdf",
                        'mime_type' => 'application/pdf',
                        'file_size' => rand(100000, 500000),
                        'is_verified' => $booking->status === 'completed',
                        'verification_note' => $booking->status === 'completed' ? 'Document verified by operator' : null,
                    ]
                );
            }
        }
    }

    private function createReplacements(): void
    {
        $bookings = Booking::where('status', 'completed')->get();
        $documentTypes = [
            'aadhaar' => 'Aadhaar Card / ID Proof',
            'photo' => 'Passport Size Photo',
            'signature' => 'Candidate Signature',
        ];

        foreach ($bookings->take(5) as $booking) {
            $doc = $booking->documents()->where('document_type', 'aadhaar')->first();
            if (! $doc) {
                continue;
            }

            DocumentReplacement::updateOrCreate(
                [
                    'booking_id' => $booking->id,
                    'original_document_id' => $doc->id,
                ],
                [
                    'submitted_by_user_id' => $booking->user_id,
                    'encrypted_path' => "replacements/{$booking->id}/aadhaar_replacement.pdf",
                    'original_name' => 'Aadhaar Card Replacement.pdf',
                    'mime_type' => 'application/pdf',
                    'file_size' => rand(100000, 500000),
                    'status' => ['staged', 'under_review', 'approved', 'committed'][array_rand(['staged', 'under_review', 'approved', 'committed'])],
                    'citizen_notes' => 'Original document was blurry, uploading clearer version',
                    'operator_notes' => 'Replacement approved, document is clear',
                    'reviewed_by_operator_id' => Operator::inRandomOrder()->first()?->id,
                    'reviewed_at' => now()->subDays(rand(1, 5)),
                    'committed_at' => now()->subDays(rand(0, 2)),
                ]
            );
        }
    }

    private function createRefunds(): void
    {
        $completedBookings = Booking::where('status', 'completed')->whereNotNull('total_amount')->get();
        $reasons = ['cancelled_by_customer', 'operator_unavailable', 'service_unavailable', 'duplicate_payment'];

        foreach ($completedBookings->take(3) as $booking) {
            $reason = $reasons[array_rand($reasons)];
            $refundAmount = $booking->total_amount * (rand(50, 100) / 100);

            Refund::updateOrCreate(
                [
                    'booking_id' => $booking->id,
                    'reason' => $reason,
                ],
                [
                    'refund_amount' => $refundAmount,
                    'customer_notes' => 'Customer requested refund for '.$reason,
                    'status' => ['pending', 'approved', 'completed'][array_rand(['pending', 'approved', 'completed'])],
                    'requested_by' => 'customer',
                    'approved_by' => User::where('role', 'admin')->first()?->id,
                    'approved_at' => now()->subDays(rand(1, 10)),
                    'completed_at' => now()->subDays(rand(0, 5)),
                    'cashfree_refund_id' => 'CF-RFD-'.Str::upper(Str::random(10)),
                ]
            );
        }
    }

    private function createOperatorBookings(): void
    {
        // This is handled in createBookings()
    }
}
