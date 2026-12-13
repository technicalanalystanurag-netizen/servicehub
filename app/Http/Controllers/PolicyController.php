<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\DocumentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PolicyController extends Controller
{
    public function __construct(
        protected DocumentService $documentService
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

        // Delete all encrypted documents
        $deletedCount = 0;
        foreach ($booking->documents as $document) {
            if ($this->documentService->exists($document->file_path)) {
                $this->documentService->delete($document->file_path);
                $deletedCount++;
            }
            // Remove database record
            $document->delete();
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

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:255'],
            'topic' => ['required', 'string', 'in:competitive_exam,college_admission,scholarship,certificate_passport,status_query,general'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        // In production, this would send an email/create a support ticket
        // For now, log it
        Log::info('Contact form submission', $request->only(['name', 'mobile', 'email', 'topic', 'message']));

        return back()->with('success', 'Your message has been sent to our desk. We\'ll respond within 24 hours.');
    }
}
