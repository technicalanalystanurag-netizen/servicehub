<?php

namespace App\Http\Controllers;

use App\Mail\ContactSubmissionNotification;
use App\Models\Booking;
use App\Models\ContactSubmission;
use App\Models\User;
use App\Services\DocumentDeletionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PolicyController extends Controller
{
    public function __construct(
        protected DocumentDeletionService $deletionService
    ) {}

    public function privacy(): View
    {
        return view('policies.privacy');
    }

    public function terms(): View
    {
        return view('policies.terms');
    }

    public function refund(): View
    {
        return view('policies.refund');
    }

    public function dataDeletion(): View
    {
        return view('policies.data-deletion');
    }

    public function submitDeletion(Request $request): RedirectResponse
    {
        $request->validate([
            'tracking_code' => ['required', 'string', 'regex:/^TDP-[A-Z0-9]{4}-[A-Z0-9]{4}$/'],
            'mobile_number' => ['required', 'string', 'digits:10'],
        ]);

        $trackingCode = $request->input('tracking_code');
        $mobileNumber = $request->input('mobile_number');

        $booking = Booking::with('documents')->where('tracking_code', $trackingCode)->first();

        if (! $booking) {
            return back()->withErrors(['tracking_code' => 'No application found with this tracking code.'])->withInput();
        }

        if ($booking->whatsapp_number !== $mobileNumber) {
            return back()->withErrors(['mobile_number' => 'Mobile number does not match the registered number for this application.'])->withInput();
        }

        // Delete all encrypted documents. The rows are kept as tombstones and
        // every deletion is recorded in the audit trail, so the erasure stays
        // provable after the bytes are gone.
        $deletedCount = 0;
        foreach ($booking->documents as $document) {
            $this->deletionService->deleteBookingDocument(
                $document,
                null,
                'customer_erasure'
            );
            $deletedCount++;
        }

        // Log the deletion for audit
        Log::info('Citizen data deletion requested', [
            'tracking_code' => $trackingCode,
            'mobile_number' => $mobileNumber,
            'documents_deleted' => $deletedCount,
            'booking_id' => $booking->id,
        ]);

        // Generate deletion certificate (simplified)
        $certificateId = 'DEL-'.strtoupper(Str::random(12));

        return redirect()->route('data.deletion')
            ->with('success', "Data deletion completed. {$deletedCount} document(s) permanently purged.")
            ->with('certificate_id', $certificateId)
            ->with('deleted_count', $deletedCount);
    }

    public function contact(): View
    {
        return view('policies.contact');
    }

    public function submitContact(Request $request): RedirectResponse
    {
        if (app()->environment('qa')) {
            return back()->withErrors(['contact' => 'The contact form is disabled in this isolated QA environment.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:255'],
            'topic' => ['required', 'string', 'in:competitive_exam,college_admission,scholarship,certificate_passport,status_query,general'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        // Store the contact submission in database
        $submission = ContactSubmission::create([
            'name' => $validated['name'],
            'mobile' => $validated['mobile'],
            'email' => $validated['email'],
            'topic' => $validated['topic'],
            'message' => $validated['message'],
            'status' => 'new',
        ]);

        // Send email notification to admin
        $adminEmail = $this->getAdminEmail();
        if (! empty($adminEmail)) {
            try {
                Mail::to($adminEmail)->send(new ContactSubmissionNotification($submission, $adminEmail));
                Log::info('Contact submission email sent to admin', [
                    'submission_id' => $submission->id,
                    'admin_email' => $adminEmail,
                ]);
            } catch (\Exception $e) {
                Log::error('Failed to send contact submission email to admin', [
                    'submission_id' => $submission->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('Contact form submission stored', [
            'submission_id' => $submission->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'topic' => $validated['topic'],
        ]);

        return back()->with('success', 'Your message has been sent to our desk. We\'ll respond within 24 hours.');
    }

    /**
     * Get the configured admin notification email.
     */
    private function getAdminEmail(): string
    {
        $configured = config('services.admin_notifications.email');

        if (! empty($configured)) {
            return $configured;
        }

        // Fall back to first admin user's email
        $admin = User::where('role', 'admin')->first();

        return $admin?->email ?? '';
    }
}
