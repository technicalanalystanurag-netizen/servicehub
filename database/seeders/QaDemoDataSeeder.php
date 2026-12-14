<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\NotificationLog;
use App\Models\Operator;
use App\Models\OperatorBooking;
use App\Models\Refund;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Support\QaEnvironment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Idempotent QA-only demo data.
 *
 * Safety rules:
 *  - Refuses to run unless the configured SQLite database and storage are isolated QA locations.
 *  - Every record it creates is tagged is_test = true.
 *  - Emails use the reserved .test domain; phone values are unroutable dummy data.
 *  - All prices here are synthetic QA fixtures, not published product prices.
 */
class QaDemoDataSeeder extends Seeder
{
    private const FIXTURE_TIMESTAMP = '2026-12-01 09:00:00';

    private string $password;

    /** Deterministic booking matrix: 18 records across every active status. */
    private const BOOKING_STATUSES = [
        'pending', 'approved', 'in_progress', 'needs_info', 'completion_review',
        'completed', 'rejected', 'cancelled', 'pending', 'approved',
        'in_progress', 'completed', 'needs_info', 'rejected', 'pending',
        'completed', 'approved', 'completed',
    ];

    public function run(): void
    {
        QaEnvironment::assertIsolated();
        $this->password = (string) env('QA_DEMO_PASSWORD');
        if (strlen($this->password) < 12) {
            throw new RuntimeException('QA_DEMO_PASSWORD must contain at least 12 characters.');
        }

        $admin = $this->seedAdmin();
        $customers = $this->seedCustomers();
        $operators = $this->seedOperators($admin);
        $services = $this->publishQaServices($admin);
        $bookableServices = $services->where('request_mode', '!=', 'manual_quote')->values();

        if ($bookableServices->isEmpty()) {
            throw new RuntimeException('No synthetic QA services are available for booking.');
        }

        $this->seedBookings($customers, $bookableServices, $operators, $admin);

        $this->command?->info('QA demo data ready.');
        $this->command?->table(
            ['Record type', 'Rows'],
            [
                ['QA users', User::where('is_test', true)->count()],
                ['QA operators', Operator::where('is_test', true)->count()],
                ['QA bookings', Booking::where('is_test', true)->count()],
                ['QA documents', BookingDocument::where('is_test', true)->count()],
                ['QA assignments', OperatorBooking::where('is_test', true)->count()],
                ['QA notification logs', NotificationLog::where('is_test', true)->count()],
                ['QA audit entries', AuditLog::where('is_test', true)->count()],
            ]
        );
    }

    private function seedAdmin(): User
    {
        $admin = User::updateOrCreate(
            ['email' => 'qa.admin@example.test'],
            [
                'name' => 'QA Administrator 01',
                'password' => Hash::make($this->password),
                'role' => 'admin',
                'email_verified_at' => $this->seededAt(),
                'is_test' => true,
            ]
        );

        return $admin;
    }

    /** @return array<int, User> */
    private function seedCustomers(): array
    {
        $customers = [];

        for ($i = 1; $i <= 8; $i++) {
            $customers[] = User::updateOrCreate(
                ['email' => sprintf('qa.customer%02d@example.test', $i)],
                [
                    'name' => sprintf('QA Customer %02d', $i),
                    'password' => Hash::make($this->password),
                    'role' => 'user',
                    'email_verified_at' => $this->seededAt(),
                    'is_test' => true,
                ]
            );
        }

        return $customers;
    }

    /** @return array<int, Operator> */
    private function seedOperators(User $admin): array
    {
        $operators = [];

        foreach ([
            ['01', 'QA Operator 01', 'general'],
            ['02', 'QA Operator 02', 'certificates'],
        ] as [$suffix, $name, $specialization]) {
            $operators[] = Operator::updateOrCreate(
                ['email' => 'qa.operator'.$suffix.'@example.test'],
                [
                    'name' => $name,
                    'phone' => '000000000'.(int) $suffix,
                    'whatsapp_number' => '000000000'.(int) $suffix,
                    'specialization' => $specialization,
                    'password' => Hash::make($this->password),
                    'is_approved' => true,
                    'is_active' => true,
                    'approved_at' => $this->seededAt(),
                    'approved_by' => $admin->id,
                    'approval_notes' => 'QA fixture operator. Synthetic account only.',
                    'is_test' => true,
                ]
            );
        }

        return $operators;
    }

    /** @return \Illuminate\Support\Collection<int, Service> */
    private function publishQaServices(User $admin)
    {
        $categories = [];
        foreach ([
            ['qa-identity', 'QA Identity Assistance', '🪪'],
            ['qa-certificates', 'QA Certificates', '📄'],
            ['qa-education', 'QA Education Forms', '🎓'],
            ['qa-career', 'QA Career Services', '📝'],
            ['qa-travel', 'QA Travel Information', '🧳'],
            ['qa-digital-cafe', 'QA Digital Cafe Tasks', '💻'],
        ] as $position => [$slug, $name, $emoji]) {
            $categories[$slug] = ServiceCategory::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'hindi_name' => null,
                    'emoji' => $emoji,
                    'description' => 'QA TEST DATA — synthetic service category, not an official service.',
                    'is_active' => true,
                    'sort_order' => $position + 1,
                    'is_test' => true,
                ]
            );
        }

        $services = [];
        foreach ([
            ['qa-pan-card', 'PAN Card Assistance', 'qa-identity', 49, 'standard'],
            ['qa-voter-id', 'Voter ID Assistance', 'qa-identity', 59, 'standard'],
            ['qa-income-certificate', 'Income Certificate Assistance', 'qa-certificates', 69, 'standard'],
            ['qa-caste-certificate', 'Caste Certificate Assistance', 'qa-certificates', 69, 'standard'],
            ['qa-passport-assistance', 'Passport Assistance', 'qa-identity', 99, 'standard'],
            ['qa-up-exam-form', 'UP Exam Form Assistance', 'qa-education', 79, 'standard'],
            ['qa-resume-creation', 'Resume Creation', 'qa-career', 89, 'standard'],
            ['qa-custom-digital-task', 'Custom Digital Task', 'qa-digital-cafe', null, 'manual_quote'],
        ] as $position => [$slug, $name, $categorySlug, $charge, $requestMode]) {
            $services[] = Service::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'hindi_name' => null,
                    'category_id' => $categories[$categorySlug]->id,
                    'provider_id' => null,
                    'short_description' => 'QA TEST DATA — synthetic assistance listing.',
                    'description' => 'QA TEST DATA — synthetic workflow fixture only. Not an official government service, fee, or submission.',
                    'document_checklist' => "QA TEST DOCUMENT — NOT VALID FOR GOVERNMENT USE\nNo real identity documents are required.",
                    'price' => $charge ?? 0,
                    'cafe_service_charge' => $charge,
                    'cafe_charge_approved_at' => $charge === null ? null : $this->seededAt(),
                    'cafe_charge_approved_by' => $charge === null ? null : $admin->id,
                    'government_fee' => null,
                    'government_fee_note' => null,
                    'government_fee_source_url' => null,
                    'government_fee_verified_at' => null,
                    'tax_amount' => null,
                    'tax_source_url' => null,
                    'tax_verified_at' => null,
                    'request_mode' => $requestMode,
                    'public_approved_at' => $this->seededAt(),
                    'public_approved_by' => $admin->id,
                    'verification_status' => 'verified',
                    'research_source_url' => null,
                    'research_verified_at' => null,
                    'is_featured' => $position === 0,
                    'is_active' => true,
                    'duration' => 30,
                    'is_test' => true,
                ]
            );
        }

        return collect($services);
    }

    /**
     * @param  array<int, User>  $customers
     * @param  \Illuminate\Support\Collection<int, Service>  $services
     * @param  array<int, Operator>  $operators
     */
    private function seedBookings(array $customers, $services, array $operators, User $admin): void
    {
        foreach (self::BOOKING_STATUSES as $index => $status) {
            $customer = $customers[$index % count($customers)];
            $service = $services[$index % $services->count()];
            $operator = $operators[$index % count($operators)];
            $trackingCode = sprintf('TDP-QA%02d-%04d', intdiv($index, 100) + 1, $index + 1);
            $createdAt = $this->seededAt()->subDays(18 - $index)->setTime(9 + ($index % 8), 15);

            $booking = Booking::updateOrCreate(
                ['tracking_code' => $trackingCode],
                [
                    'user_id' => $customer->id,
                    'customer_name' => $customer->name,
                    'whatsapp_number' => sprintf('000000%04d', $index + 10),
                    'customer_email' => $customer->email,
                    'service_id' => $service->id,
                    'provider_id' => null,
                    'claimed_by' => in_array($status, ['in_progress', 'completion_review', 'completed', 'needs_info'], true) ? $admin->id : null,
                    'claimed_at' => in_array($status, ['in_progress', 'completion_review', 'completed', 'needs_info'], true) ? $createdAt->copy()->addHour() : null,
                    'receipt_number' => 'QA-RCPT-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                    'total_amount' => $service->cafe_service_charge,
                    'payment_method' => 'qa-test-no-payment',
                    'payment_status' => in_array($status, ['completed', 'approved', 'in_progress', 'completion_review'], true) ? 'paid' : 'pending_review',
                    'booking_date' => $createdAt->copy()->addDays(2)->toDateString(),
                    'booking_time' => sprintf('%02d:00', 10 + ($index % 6)),
                    'customer_notes' => 'Synthetic QA request #'.($index + 1).'. Do not process with a real government portal.',
                    'status' => $status,
                    'completed_at' => $status === 'completed' ? $createdAt->copy()->addDays(3) : null,
                    'is_test' => true,
                ]
            );

            // Backdate for realistic history/ordering without re-firing observers.
            DB::table('bookings')->where('id', $booking->id)->update([
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
            $booking->refresh();

            $this->seedDocuments($booking, $index);
            $this->seedAssignment($booking, $operator, $status, $createdAt);
            $this->seedHistory($booking, $customer, $admin, $operator, $status, $createdAt);
        }

        $refundBooking = Booking::query()->where('is_test', true)->where('payment_status', 'paid')->first();
        if ($refundBooking) {
            Refund::query()->updateOrCreate(
                ['booking_id' => $refundBooking->id],
                [
                    'refund_amount' => $refundBooking->total_amount,
                    'reason' => 'customer_request',
                    'customer_notes' => 'QA TEST DATA — synthetic refund scenario; no real payment was made.',
                    // The refunds status enum has used the lifecycle names
                    // (requested, under_review, ...) since 2026-12-14.
                    'status' => 'requested',
                    'requested_by' => 'customer',
                    'requested_at' => $this->seededAt(),
                    'is_test' => true,
                ]
            );
        }
    }

    private function seedDocuments(Booking $booking, int $index): void
    {
        $documents = [
            ['aadhaar', 'Aadhaar Card / ID Proof (QA)', $this->dummyPdf($index)],
            ['photo', 'Passport Size Photo (QA)', $this->dummyPng()],
        ];

        foreach ($documents as [$type, $label, $content]) {
            if (BookingDocument::where('booking_id', $booking->id)->where('document_type', $type)->exists()) {
                continue;
            }

            $path = $booking->id.'/'.$type.'/'.Str::uuid().'.enc';
            Storage::disk('documents_encrypted')->put($path, Crypt::encryptString($content));

            BookingDocument::create([
                'booking_id' => $booking->id,
                'document_type' => $type,
                'document_label' => $label,
                'file_path' => $path,
                'original_name' => $type === 'photo' ? 'qa-photo.png' : 'qa-document.pdf',
                'mime_type' => $type === 'photo' ? 'image/png' : 'application/pdf',
                'file_size' => strlen($content),
                'is_verified' => $index % 4 === 0,
                'verification_note' => $index % 4 === 0 ? 'QA fixture: marked verified for workflow coverage.' : null,
                'is_test' => true,
            ]);
        }
    }

    private function seedAssignment(Booking $booking, Operator $operator, string $status, $createdAt): void
    {
        if (! in_array($status, ['approved', 'in_progress', 'needs_info', 'completion_review', 'completed'], true)) {
            return;
        }

        $assignmentStatus = match ($status) {
            'approved' => 'accepted',
            'needs_info' => 'needs_info',
            'completed', 'completion_review' => 'completed',
            default => 'in_progress',
        };

        OperatorBooking::firstOrCreate(
            ['booking_id' => $booking->id, 'operator_id' => $operator->id],
            [
                'status' => $assignmentStatus,
                'operator_remarks' => 'QA fixture assignment for '.$status.' workflow state.',
                'accepted_at' => $createdAt->copy()->addHours(2),
                'completed_at' => $assignmentStatus === 'completed' ? $createdAt->copy()->addDays(3) : null,
                'is_test' => true,
            ]
        );
    }

    private function seedHistory(Booking $booking, User $customer, User $admin, Operator $operator, string $status, $createdAt): void
    {
        $entries = [
            [
                'actor_type' => 'user',
                'actor_id' => $customer->id,
                'actor_name' => $customer->name,
                'action' => 'booking.created',
                'description' => "Booking {$booking->tracking_code} created from the QA customer journey.",
                'created_at' => $createdAt,
            ],
        ];

        if (in_array($status, ['approved', 'in_progress', 'needs_info', 'completion_review', 'completed'], true)) {
            $entries[] = [
                'actor_type' => 'user',
                'actor_id' => $admin->id,
                'actor_name' => $admin->name,
                'action' => 'booking.assigned',
                'description' => "Booking {$booking->tracking_code} assigned to {$operator->name}.",
                'created_at' => $createdAt->copy()->addHours(1),
            ];
        }

        if ($status === 'rejected') {
            $entries[] = [
                'actor_type' => 'user',
                'actor_id' => $admin->id,
                'actor_name' => $admin->name,
                'action' => 'booking.rejected',
                'description' => "Booking {$booking->tracking_code} rejected: QA test reason — applicant details incomplete.",
                'created_at' => $createdAt->copy()->addHour(),
            ];
        }

        if ($status === 'completed') {
            $entries[] = [
                'actor_type' => 'operator',
                'actor_id' => $operator->id,
                'actor_name' => $operator->name,
                'action' => 'booking.completed',
                'description' => "Booking {$booking->tracking_code} completed by QA operator.",
                'created_at' => $createdAt->copy()->addDays(3),
            ];
        }

        foreach ($entries as $entry) {
            AuditLog::firstOrCreate(
                [
                    'booking_id' => $booking->id,
                    'action' => $entry['action'],
                    'description' => $entry['description'],
                ],
                $entry + ['is_test' => true]
            );
        }

        NotificationLog::firstOrCreate(
            [
                'booking_id' => $booking->id,
                'event_type' => 'booking_created',
                'channel' => 'email',
            ],
            [
                'recipient' => $customer->email,
                'delivery_status' => 'logged',
                'provider_reference' => 'qa-log-mailer',
                'attempt_count' => 1,
                'sent_at' => $createdAt,
                'is_test' => true,
            ]
        );
    }

    private function dummyPdf(int $seed): string
    {
        $text = 'QA TEST DOCUMENT - NOT VALID FOR GOVERNMENT USE - Fixture '.($seed + 1);

        return "%PDF-1.4\n"
            ."1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n"
            ."2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n"
            ."3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n"
            ."4 0 obj\n<< /Length 90 >>\nstream\nBT /F1 12 Tf 72 720 Td ({$text}) Tj ET\nendstream\nendobj\n"
            ."5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n"
            ."trailer\n<< /Root 1 0 R >>\n%%EOF\n";
    }

    private function dummyPng(): string
    {
        // 1x1 transparent PNG. Carries no identity information.
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=');
    }

    private function seededAt(): CarbonImmutable
    {
        return CarbonImmutable::parse(self::FIXTURE_TIMESTAMP);
    }

}
