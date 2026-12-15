<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Service;
use App\Services\AuditLogger;
use App\Services\BookingNotificationService;
use App\Services\PricingCalculatorService;
use App\Services\TaxCalculationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuotationController extends Controller
{
    public const FEE_COMPARISON_TOLERANCE = 0.009;

    public function __construct(
        protected AuditLogger $audit,
        protected BookingNotificationService $notificationService
    ) {}

    /**
     * Admin: Create a quotation for a booking.
     * Only authorized admins can issue quotations.
     */
    public function store(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'service_description' => ['required', 'string', 'max:4000'],
            'processing_notes' => ['nullable', 'string', 'max:4000'],
            'terms' => ['nullable', 'string', 'max:4000'],
            'government_fee' => ['required', 'numeric', 'min:0'],
            'cafe_service_charge' => ['required', 'numeric', 'min:0'],
            'additional_charges' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'valid_until' => ['required', 'date', 'after_or_equal:today'],
            'service_id' => ['nullable', 'exists:services,id'],
        ]);

        // Resolve the service for this quotation (from validated input or booking)
        $service = $this->resolveQuotationService($validated, $booking);

        // Pricing components are validated and calculated by one shared path so
        // the quotation can never carry a price the catalogue path would reject.
        $pricing = $this->resolveQuotationPricing($validated, $service, [
            'government_fee' => (float) $validated['government_fee'],
            'cafe_service_charge' => (float) $validated['cafe_service_charge'],
            'additional_charges' => (float) ($validated['additional_charges'] ?? 0),
            'tax_amount' => (float) ($validated['tax_amount'] ?? 0),
            'discount_amount' => (float) ($validated['discount_amount'] ?? 0),
        ]);

        // Government fee must never automatically become Digital Cafe revenue.
        // It is stored separately and marked is_revenue=false on the item line.

        $govtFee = $pricing['government_fee'];
        $cafeCharge = $pricing['cafe_service_charge'];
        $additional = $pricing['additional_charges'];
        $tax = $pricing['tax_amount'];
        $discount = $pricing['discount_amount'];

        $totalPayable = $pricing['total_payable'];

        // Determine next version for this booking
        $latestVersion = Quotation::where('booking_id', $booking->id)->max('version') ?? 0;
        $nextVersion = $latestVersion + 1;

        $quotation = DB::transaction(function () use ($booking, $validated, $govtFee, $cafeCharge, $additional, $tax, $discount, $totalPayable, $nextVersion): Quotation {
            $quotation = Quotation::create([
                'reference_number' => (new Quotation)->generateReference(),
                'booking_id' => $booking->id,
                'customer_id' => $booking->user_id,
                'service_id' => $validated['service_id'] ?? $booking->service_id,
                'service_description' => $validated['service_description'],
                'processing_notes' => $validated['processing_notes'] ?? null,
                'terms' => $validated['terms'] ?? null,
                'government_fee' => $govtFee,
                'cafe_service_charge' => $cafeCharge,
                'additional_charges' => $additional,
                'tax_amount' => $tax,
                'discount_amount' => $discount,
                'total_payable' => $totalPayable,
                'currency' => 'INR',
                'valid_until' => $validated['valid_until'],
                'status' => Quotation::STATUS_DRAFT,
                'created_by' => auth()->id(),
                'version' => $nextVersion,
            ]);

            // Quotation line items - govt fee is NOT revenue
            QuotationItem::create([
                'quotation_id' => $quotation->id,
                'label' => 'Government fee',
                'type' => QuotationItem::TYPE_GOV_FEE,
                'amount' => $govtFee,
                'note' => 'Verified government fee - not Digital Cafe revenue',
                'is_revenue' => false,
            ]);
            QuotationItem::create([
                'quotation_id' => $quotation->id,
                'label' => 'Digital Cafe service charge',
                'type' => QuotationItem::TYPE_CAFE_CHARGE,
                'amount' => $cafeCharge,
                'note' => 'Approved service charge',
                'is_revenue' => true,
            ]);
            if ($additional > 0) {
                QuotationItem::create([
                    'quotation_id' => $quotation->id,
                    'label' => 'Additional charges',
                    'type' => QuotationItem::TYPE_ADDITIONAL,
                    'amount' => $additional,
                    'note' => $validated['processing_notes'] ?? null,
                    'is_revenue' => true,
                ]);
            }
            if ($tax > 0) {
                QuotationItem::create([
                    'quotation_id' => $quotation->id,
                    'label' => 'Applicable tax',
                    'type' => QuotationItem::TYPE_TAX,
                    'amount' => $tax,
                    'note' => 'Verified tax amount',
                    'is_revenue' => false,
                ]);
            }
            if ($discount > 0) {
                QuotationItem::create([
                    'quotation_id' => $quotation->id,
                    'label' => 'Discount',
                    'type' => QuotationItem::TYPE_DISCOUNT,
                    'amount' => $discount,
                    'note' => 'Admin-authorized discount',
                    'is_revenue' => false,
                ]);
            }

            $this->audit->log(
                'quotation.created',
                $quotation,
                "Quotation {$quotation->reference_number} created for booking {$booking->tracking_code}.",
                [
                    'quotation_id' => $quotation->id,
                    'booking_id' => $booking->id,
                    'total_payable' => $totalPayable,
                    'version' => $nextVersion,
                    'admin' => auth()->user()?->name,
                ]
            );

            return $quotation;
        });

        return back()->with('success', 'Quotation '.$quotation->reference_number.' created as draft.');
    }

    /**
     * Admin: View a quotation.
     */
    public function adminShow(Quotation $quotation): View|RedirectResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $quotation->load(['booking.service', 'booking.user', 'items', 'creator', 'revisions', 'previousVersion']);

        return view('admin.quotations.show', compact('quotation'));
    }

    /**
     * Admin: Revise a quotation. Creates a new version; old values remain unchanged.
     */
    public function update(Request $request, Quotation $quotation): RedirectResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        // Accepted quotations are immutable - must revise via new version instead
        if ($quotation->isAccepted()) {
            return back()->with('error', 'Accepted quotations cannot be revised. Create a new version instead.');
        }

        $validated = $request->validate([
            'service_description' => ['sometimes', 'required', 'string', 'max:4000'],
            'processing_notes' => ['nullable', 'string', 'max:4000'],
            'terms' => ['nullable', 'string', 'max:4000'],
            'government_fee' => ['sometimes', 'required', 'numeric', 'min:0'],
            'cafe_service_charge' => ['sometimes', 'required', 'numeric', 'min:0'],
            'additional_charges' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'valid_until' => ['sometimes', 'required', 'date', 'after_or_equal:today'],
            'service_id' => ['nullable', 'exists:services,id'],
        ]);

        $service = $this->resolveQuotationService($validated, null, $quotation);

        // Same shared pricing path as store(): eligibility, verified fees and
        // the canonical component calculation all apply to a revision.
        $pricing = $this->resolveQuotationPricing($validated, $service, [
            'government_fee' => (float) ($validated['government_fee'] ?? $quotation->government_fee),
            'cafe_service_charge' => (float) ($validated['cafe_service_charge'] ?? $quotation->cafe_service_charge),
            'additional_charges' => (float) ($validated['additional_charges'] ?? $quotation->additional_charges),
            'tax_amount' => (float) ($validated['tax_amount'] ?? $quotation->tax_amount),
            'discount_amount' => (float) ($validated['discount_amount'] ?? $quotation->discount_amount),
        ]);

        $govtFee = $pricing['government_fee'];
        $cafeCharge = $pricing['cafe_service_charge'];
        $additional = $pricing['additional_charges'];
        $tax = $pricing['tax_amount'];
        $discount = $pricing['discount_amount'];

        $totalPayable = $pricing['total_payable'];

        $nextVersion = $quotation->version + 1;

        $newQuotation = DB::transaction(function () use ($quotation, $validated, $govtFee, $cafeCharge, $additional, $tax, $discount, $totalPayable, $nextVersion): Quotation {
            // Mark the old quotation as revised (superseded)
            $quotation->update(['status' => Quotation::STATUS_REVISED]);

            $newQuotation = Quotation::create([
                'reference_number' => (new Quotation)->generateReference(),
                'booking_id' => $quotation->booking_id,
                'customer_id' => $quotation->customer_id,
                'service_id' => $validated['service_id'] ?? $quotation->service_id,
                'service_description' => $validated['service_description'] ?? $quotation->service_description,
                'processing_notes' => $validated['processing_notes'] ?? $quotation->processing_notes,
                'terms' => $validated['terms'] ?? $quotation->terms,
                'government_fee' => $govtFee,
                'cafe_service_charge' => $cafeCharge,
                'additional_charges' => $additional,
                'tax_amount' => $tax,
                'discount_amount' => $discount,
                'total_payable' => $totalPayable,
                'currency' => 'INR',
                'valid_until' => $validated['valid_until'] ?? $quotation->valid_until,
                'status' => Quotation::STATUS_DRAFT,
                'created_by' => auth()->id(),
                'revised_from' => $quotation->id,
                'version' => $nextVersion,
            ]);

            // Clone line items (old values unchanged)
            foreach ($quotation->items as $item) {
                QuotationItem::create([
                    'quotation_id' => $newQuotation->id,
                    'label' => $item->label,
                    'type' => $item->type,
                    'amount' => $item->amount,
                    'note' => $item->note,
                    'is_revenue' => $item->is_revenue,
                ]);
            }

            $this->audit->log(
                'quotation.revised',
                $newQuotation,
                "Quotation {$newQuotation->reference_number} created as revision v{$nextVersion} of {$quotation->reference_number}.",
                [
                    'quotation_id' => $newQuotation->id,
                    'previous_quotation_id' => $quotation->id,
                    'booking_id' => $quotation->booking_id,
                    'total_payable' => $totalPayable,
                    'version' => $nextVersion,
                    'admin' => auth()->user()?->name,
                ]
            );

            return $newQuotation;
        });

        return redirect()->route('admin.quotations.show', $newQuotation)
            ->with('success', 'Quotation revised as version '.$newQuotation->version.'. Customer approval required again.');
    }

    /**
     * Admin: Send a quotation to the customer (status draft -> sent).
     */
    public function send(Quotation $quotation): RedirectResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        if ($quotation->status !== Quotation::STATUS_DRAFT) {
            return back()->with('error', 'Only draft quotations can be sent.');
        }

        $quotation->update([
            'status' => Quotation::STATUS_SENT,
            'sent_at' => now(),
        ]);

        // Update booking status to reflect quotation sent
        $booking = $quotation->booking;
        $oldStatus = $booking->status;
        $booking->update(['status' => 'quotation_sent']);
        $this->recordBookingStatusHistory($booking, $oldStatus, 'quotation_sent', 'admin', auth()->id(), auth()->user()?->name, 'Quotation sent to customer.');

        $this->audit->log(
            'quotation.sent',
            $quotation,
            "Quotation {$quotation->reference_number} sent to customer for booking {$booking->tracking_code}.",
            ['quotation_id' => $quotation->id, 'booking_id' => $booking->id]
        );

        // Notify customer
        $this->notificationService->sendQuotationPrepared($quotation->booking, $quotation);

        return back()->with('success', 'Quotation '.$quotation->reference_number.' sent to customer.');
    }

    /**
     * Customer: View quotation details page.
     */
    public function show(Request $request, Booking $booking): View|RedirectResponse
    {
        abort_unless($request->user(), 403);
        abort_unless($booking->user_id === $request->user()->id, 403);

        // Customer sees the latest accepted-or-sent quotation
        $quotation = $booking->quotations()
            ->whereIn('status', [Quotation::STATUS_SENT, Quotation::STATUS_ACCEPTED, Quotation::STATUS_DECLINED, Quotation::STATUS_EXPIRED])
            ->with(['items', 'creator'])
            ->latest('version')
            ->first();

        if (! $quotation) {
            return back()->with('error', 'No quotation found for this booking.');
        }

        // If email verification is required by existing policy, enforce it
        if ($request->user()->email_verified_at === null) {
            return back()->with('error', 'Please verify your email address before viewing quotations.');
        }

        return view('bookings.quotation.show', compact('booking', 'quotation'));
    }

    /**
     * Customer: Accept a quotation. Idempotent - repeated acceptance is safe.
     */
    public function accept(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($request->user(), 403);
        abort_unless($booking->user_id === $request->user()->id, 403);

        if ($request->user()->email_verified_at === null) {
            return back()->with('error', 'Please verify your email address before accepting a quotation.');
        }

        $quotation = $booking->quotations()
            ->where('status', Quotation::STATUS_SENT)
            ->latest('version')
            ->first();

        // Idempotent: a repeated acceptance of the already accepted quotation
        // is not an error and must not create a second financial snapshot.
        if (! $quotation) {
            $accepted = $booking->quotations()
                ->where('status', Quotation::STATUS_ACCEPTED)
                ->latest('version')
                ->first();

            if ($accepted) {
                return back()->with('info', 'Quotation was already accepted.');
            }

            return back()->with('error', 'No active quotation to accept.');
        }

        if (! $quotation->canBeAccepted()) {
            return back()->with('error', 'This quotation has expired and cannot be accepted.');
        }

        return DB::transaction(function () use ($request, $booking, $quotation): RedirectResponse {
            // Idempotency: if already accepted, do nothing harmful
            if ($quotation->isAccepted()) {
                return back()->with('info', 'Quotation was already accepted.');
            }

            // Mark previous accepted (if any) - only one accepted per booking
            Quotation::where('booking_id', $booking->id)
                ->where('status', Quotation::STATUS_ACCEPTED)
                ->where('id', '!=', $quotation->id)
                ->update(['status' => Quotation::STATUS_REVISED]);

            $quotation->update([
                'status' => Quotation::STATUS_ACCEPTED,
                'accepted_at' => now(),
                'accepted_by_ip' => $request->ip(),
            ]);

            // Snapshot accepted values on booking for immutability
            $oldStatus = $booking->status;
            $operatorEarning = $booking->service
                ? $booking->service->calculateOperatorEarning((float) $quotation->cafe_service_charge)
                : null;

            $booking->update([
                'quotation_id' => $quotation->id,
                'quotation_version' => $quotation->version,
                'quotation_snapshot' => json_encode([
                    'reference_number' => $quotation->reference_number,
                    'government_fee' => $quotation->government_fee,
                    'cafe_service_charge' => $quotation->cafe_service_charge,
                    'additional_charges' => $quotation->additional_charges,
                    'tax_amount' => $quotation->tax_amount,
                    'discount_amount' => $quotation->discount_amount,
                    'total_payable' => $quotation->total_payable,
                    'currency' => $quotation->currency,
                    'operator_earning_rule' => $operatorEarning['rule'] ?? null,
                    'operator_earning_value' => $operatorEarning['value'] ?? null,
                    'operator_earning_amount' => $operatorEarning['operator_earning'] ?? null,
                    'company_share' => $operatorEarning['company_share'] ?? null,
                    'accepted_at' => now()->toIso8601String(),
                ]),
                'status' => 'quotation_accepted',
                'total_amount' => $quotation->total_payable,
            ]);

            $booking->refresh();

            $this->recordBookingStatusHistory(
                $booking, $oldStatus, 'quotation_accepted', 'customer', $request->user()->id,
                $request->user()->name, 'Customer accepted quotation '.$quotation->reference_number.
                '. Total payable: ?'.$quotation->total_payable
            );

            $this->audit->log(
                'quotation.accepted',
                $quotation,
                "Customer accepted quotation {$quotation->reference_number} for booking {$booking->tracking_code}.",
                [
                    'quotation_id' => $quotation->id,
                    'booking_id' => $booking->id,
                    'total_payable' => $quotation->total_payable,
                    'customer' => $request->user()->name,
                ]
            );

            // Notify admin of acceptance
            $this->notificationService->sendQuotationAccepted($booking, $quotation);

            return back()->with('success', 'Quotation accepted. You can now proceed to payment.');
        });
    }

    /**
     * Customer: Decline a quotation. Declined quotations cannot proceed to payment.
     */
    public function decline(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($request->user(), 403);
        abort_unless($booking->user_id === $request->user()->id, 403);

        $quotation = $booking->quotations()
            ->where('status', Quotation::STATUS_SENT)
            ->latest('version')
            ->first();

        if (! $quotation) {
            return back()->with('error', 'No active quotation to decline.');
        }

        if (! $quotation->canBeAccepted()) {
            return back()->with('error', 'This quotation has already been resolved.');
        }

        $quotation->update([
            'status' => Quotation::STATUS_DECLINED,
            'declined_at' => now(),
        ]);

        $oldStatus = $booking->status;
        $booking->update(['status' => 'quotation_declined']);

        $this->recordBookingStatusHistory(
            $booking, $oldStatus, 'quotation_declined', 'customer', $request->user()->id,
            $request->user()->name, 'Customer declined quotation '.$quotation->reference_number
        );

        $this->audit->log(
            'quotation.declined',
            $quotation,
            "Customer declined quotation {$quotation->reference_number} for booking {$booking->tracking_code}.",
            ['quotation_id' => $quotation->id, 'booking_id' => $booking->id, 'customer' => $request->user()->name]
        );

        $this->notificationService->sendQuotationDeclined($booking, $quotation);

        return back()->with('success', 'Quotation declined.');
    }

    /**
     * Customer: Request clarification on a quotation.
     */
    public function clarify(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($request->user(), 403);
        abort_unless($booking->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:2000'],
        ]);

        $quotation = $booking->quotations()
            ->whereIn('status', [Quotation::STATUS_SENT, Quotation::STATUS_ACCEPTED, Quotation::STATUS_DECLINED])
            ->latest('version')
            ->first();

        if (! $quotation) {
            return back()->with('error', 'No quotation found for this booking.');
        }

        $quotation->update([
            'processing_notes' => trim((string) ($quotation->processing_notes ?? ''))
                ."\nCustomer clarification request (".now()->toDateTimeString().'): '.$validated['note'],
        ]);

        $this->audit->log(
            'quotation.clarification_requested',
            $quotation,
            "Customer requested clarification on quotation {$quotation->reference_number}.",
            [
                'quotation_id' => $quotation->id,
                'booking_id' => $booking->id,
                'note' => $validated['note'],
                'customer' => $request->user()->name,
            ]
        );

        // Notify admin
        $this->notificationService->sendQuotationClarificationRequested($booking, $quotation, $validated['note']);

        return back()->with('success', 'Clarification request sent to admin.');
    }

    /**
     * Resolve the service that carries the price of a quotation.
     */
    private function resolveQuotationService(
        array $validated,
        ?Booking $booking = null,
        ?Quotation $quotation = null
    ): Service {
        $serviceId = $validated['service_id'] ?? $quotation?->service_id ?? $booking?->service_id;

        if ($serviceId) {
            $service = Service::find($serviceId);

            if ($service) {
                return $service;
            }
        }

        // A quotation may not carry a service itself, but its booking always
        // does, so the pricing rules can still be applied.
        $service = $booking?->service
            ?? $quotation?->service
            ?? $quotation?->booking?->service;

        if (! $service) {
            throw ValidationException::withMessages([
                'service_id' => 'A service is required before a quotation can be priced.',
            ]);
        }

        return $service;
    }

    /**
     * Validate the submitted pricing components and calculate them with the
     * canonical pricing calculator.
     *
     * The quotation path is where an admin sets the price a customer pays, so
     * every rule that protects that price is enforced here:
     *   - a discount is only allowed on a discount-eligible service
     *   - a fixed-price service keeps its approved catalogue charge
     *   - government fee and tax must use the officially verified values
     *
     * @param  array<string, float>  $components
     * @return array<string, float|string>
     */
    private function resolveQuotationPricing(array $validated, Service $service, array $components): array
    {
        $governmentFee = (float) $components['government_fee'];
        $cafeServiceCharge = (float) $components['cafe_service_charge'];
        $additionalCharges = (float) $components['additional_charges'];
        $taxAmount = (float) $components['tax_amount'];
        $discount = (float) $components['discount_amount'];

        if ($discount > 0 && ! $service->allowsDiscount()) {
            throw ValidationException::withMessages([
                'discount_amount' => 'This service is not eligible for a discount.',
            ]);
        }

        // A fixed-price service keeps its approved catalogue charge: the
        // quotation path may not re-price a fixed catalogue service.
        if ($service->isFixedPrice() && $service->hasApprovedCafeCharge()) {
            $approvedCharge = (float) $service->cafe_service_charge;

            if (abs($cafeServiceCharge - $approvedCharge) > self::FEE_COMPARISON_TOLERANCE) {
                throw ValidationException::withMessages([
                    'cafe_service_charge' => 'This is a fixed-price service. Its approved Digital Cafe charge (?'.number_format($approvedCharge, 2).') cannot be changed.',
                ]);
            }
        }

        // Business rule: Government fee and tax must use officially verified
        // values from the Service model. Reject mismatches instead of just
        // noting them.
        if ($service->hasVerifiedGovernmentFee() && abs($governmentFee - (float) $service->government_fee) > self::FEE_COMPARISON_TOLERANCE) {
            throw ValidationException::withMessages([
                'government_fee' => 'Government fee (?'.number_format($governmentFee, 2).') does not match the verified value (?'.number_format((float) $service->government_fee, 2).') for this service.',
            ]);
        }

        if ($service->hasVerifiedTaxAmount() && abs($taxAmount - (float) $service->tax_amount) > self::FEE_COMPARISON_TOLERANCE) {
            throw ValidationException::withMessages([
                'tax_amount' => 'Tax (?'.number_format($taxAmount, 2).') does not match the verified value (?'.number_format((float) $service->tax_amount, 2).') for this service.',
            ]);
        }

        return app(PricingCalculatorService::class)->calculateComponents(
            $governmentFee,
            $cafeServiceCharge,
            $additionalCharges,
            $taxAmount,
            $discount,
            (string) ($service->tax_treatment_type ?? TaxCalculationService::TREATMENT_NOT_APPLICABLE)
        );
    }

    private function recordBookingStatusHistory(
        Booking $booking,
        ?string $fromStatus,
        string $toStatus,
        string $actorType,
        ?int $actorId,
        ?string $actorName,
        ?string $note
    ): void {
        BookingStatusHistory::create([
            'booking_id' => $booking->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'actor_name' => $actorName,
            'note' => $note,
        ]);
    }
}
