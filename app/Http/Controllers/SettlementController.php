<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BusinessLedgerEntry;
use App\Models\Operator;
use App\Models\Refund;
use App\Models\SettlementBatch;
use App\Models\SettlementItem;
use App\Services\AuditLogger;
use App\Services\PricingCalculationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SettlementController extends Controller
{
    public function __construct(protected AuditLogger $audit) {}

    /**
     * Admin: View settlement desk - pending settlements awaiting approval.
     */
    public function index(Request $request): View
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $settlements = SettlementBatch::with(['operator', 'approver', 'processor', 'items.booking'])
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'pending_review' => SettlementBatch::pendingReview()->count(),
            'approved' => SettlementBatch::approved()->count(),
            'processing' => SettlementBatch::where('status', SettlementBatch::STATUS_PROCESSING)->count(),
            'paid' => SettlementBatch::paid()->count(),
            'operator_payable_balance' => (float) SettlementBatch::whereIn('status', ['pending_review', 'approved', 'processing'])->sum('operator_payable'),
        ];

        return view('admin.settlements.index', compact('settlements', 'stats'));
    }

    /**
     * Admin: Calculate and create a settlement batch for an operator.
     */
    public function calculate(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'operator_id' => ['required', 'integer', Rule::exists('operators', 'id')],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $operator = Operator::approved()->find($validated['operator_id']);
        if (! $operator) {
            throw ValidationException::withMessages([
                'operator_id' => 'Select an approved and active operator.',
            ]);
        }

        // Prevent duplicate pending settlement for the same operator
        $existing = SettlementBatch::where('operator_id', $operator->id)
            ->where('status', 'pending_review')
            ->first();
        if ($existing) {
            return back()->with('error', 'Operator already has a pending settlement batch.');
        }

        // Find eligible completed, paid bookings assigned to this operator that haven't been settled
        $eligibleBookings = Booking::whereHas('operatorAssignments', function ($query) use ($operator) {
            $query->where('operator_id', $operator->id)
                ->where('status', 'completed');
        })
            ->whereIn('payment_status', ['paid', 'partially_refunded'])
            ->where('status', 'completed')
            ->whereDoesntHave('refunds', function ($query) {
                $query->whereIn('status', [
                    'requested',
                    'under_review',
                    'approved',
                    'processing',
                ]);
            })
            ->whereDoesntHave('settlementItems') // not yet settled
            ->with('service') // eager-load the service to avoid N+1 queries
            ->get();

        if ($eligibleBookings->isEmpty()) {
            return back()->with('error', 'No eligible completed and paid bookings for this operator.');
        }

        // Aggregate the completed refunds of every eligible booking in a single
        // query instead of asking for each booking's refunds one by one.
        $completedRefundTotals = Refund::whereIn('booking_id', $eligibleBookings->modelKeys())
            ->whereIn('status', ['partially_refunded', 'refunded'])
            ->groupBy('booking_id')
            ->selectRaw('booking_id, SUM(refund_amount) AS total')
            ->pluck('total', 'booking_id');

        $grossRevenue = 0.0;
        $operatorPayable = 0.0;
        $companyShare = 0.0;
        $taxLiability = 0.0;
        $items = [];
        $skipped = [];

        foreach ($eligibleBookings as $booking) {
            $snapshot = json_decode((string) $booking->quotation_snapshot, true);
            $snapshot = is_array($snapshot) ? $snapshot : [];

            // Settlement money comes from the immutable accepted snapshot only.
            // Live catalogue data is never re-priced here, and booking.total_amount
            // is never used because it contains the government fee.
            $pricing = $this->resolveSnapshotPricing($snapshot);
            if ($pricing === null) {
                $skipped[] = $this->skippedBooking($booking, $this->snapshotProblem($snapshot));

                continue;
            }

            $completedRefundAmount = round((float) ($completedRefundTotals[$booking->id] ?? 0.00), 2);

            // A refund is spread across the refundable cafe service charge and
            // its tax. The government fee is never refundable and never revenue.
            $allocation = $this->allocateRefund(
                $pricing['cafe_service_charge'],
                $pricing['tax_amount'],
                $completedRefundAmount
            );

            $settleableCafeCharge = $allocation['cafe_remaining'];
            $taxAfterRefund = $allocation['tax_remaining'];

            if ($settleableCafeCharge <= 0) {
                $skipped[] = $this->skippedBooking(
                    $booking,
                    $completedRefundAmount > 0
                        ? 'fully refunded - no remaining service revenue to settle'
                        : 'no remaining service revenue to settle'
                );

                continue;
            }

            $earning = app(PricingCalculationService::class)->calculateOperatorEarningForRule(
                $settleableCafeCharge,
                $pricing['operator_earning_rule'],
                $pricing['operator_earning_value'],
                $booking->service_id
            );
            $operatorEarning = (float) $earning['operator_earning'];
            $companyShareAmount = (float) $earning['company_share'];

            $grossRevenue += $settleableCafeCharge;
            $operatorPayable += $operatorEarning;
            $companyShare += $companyShareAmount;
            $taxLiability += $taxAfterRefund;

            $items[] = [
                'booking' => $booking,
                'cafe_service_charge' => $settleableCafeCharge,
                'operator_earning' => $operatorEarning,
                'company_share' => $companyShareAmount,
                'commission_basis' => $earning['rule'],
                'commission_value' => $earning['value'],
            ];
        }

        if ($items === []) {
            return back()->with('error', $this->noEligibleBookingsMessage($skipped));
        }

        $grossRevenue = round($grossRevenue, 2);
        $operatorPayable = round($operatorPayable, 2);
        $companyShare = round($companyShare, 2);
        $taxLiability = round($taxLiability, 2);

        // Gross service revenue already excludes government fees and tax, so tax
        // is reported as a separate liability rather than subtracted twice.
        $netCollection = round($grossRevenue, 2);

        $settlement = DB::transaction(function () use ($operator, $validated, $grossRevenue, $operatorPayable, $companyShare, $taxLiability, $netCollection, $items, $skipped): SettlementBatch {
            $settlement = SettlementBatch::create([
                'reference_number' => (new SettlementBatch)->generateReference(),
                'operator_id' => $operator->id,
                'approved_by' => null,
                'processed_by' => null,
                'gross_service_revenue' => $grossRevenue,
                'operator_payable' => $operatorPayable,
                'company_share' => $companyShare,
                'tax_liability' => $taxLiability,
                'gateway_fees' => 0.00,
                'net_collection' => $netCollection,
                'status' => SettlementBatch::STATUS_PENDING_REVIEW,
                'notes' => $this->settlementNotes($validated['notes'] ?? null, $skipped),
            ]);

            foreach ($items as $item) {
                SettlementItem::create([
                    'settlement_batch_id' => $settlement->id,
                    'booking_id' => $item['booking']->id,
                    'operator_id' => $operator->id,
                    'cafe_service_charge' => $item['cafe_service_charge'],
                    'operator_earning' => $item['operator_earning'],
                    'company_share' => $item['company_share'],
                    'commission_basis' => $item['commission_basis'],
                    'commission_value' => $item['commission_value'],
                ]);

                // Ledger entry for operator payable
                BusinessLedgerEntry::create([
                    'entry_type' => BusinessLedgerEntry::TYPE_OPERATOR_PAYABLE,
                    'booking_id' => $item['booking']->id,
                    'settlement_batch_id' => $settlement->id,
                    'operator_id' => $operator->id,
                    'customer_id' => $item['booking']->user_id,
                    'amount' => $item['operator_earning'],
                    'currency' => 'INR',
                    'direction' => BusinessLedgerEntry::DIRECTION_CREDIT,
                    'description' => 'Operator payable for booking '.$item['booking']->tracking_code,
                    'reference' => $settlement->reference_number,
                    'recorded_at' => now(),
                    'recorded_by' => auth()->id(),
                ]);
            }

            $this->audit->log(
                'settlement.calculated',
                $settlement,
                "Settlement batch {$settlement->reference_number} calculated for operator {$operator->name}.",
                [
                    'settlement_id' => $settlement->id,
                    'operator_id' => $operator->id,
                    'operator' => $operator->name,
                    'operator_payable' => $operatorPayable,
                    'company_share' => $companyShare,
                    'item_count' => count($items),
                    'skipped_booking_count' => count($skipped),
                    'admin' => auth()->user()?->name,
                ]
            );

            return $settlement;
        });

        $message = 'Settlement batch '.$settlement->reference_number.' created and pending approval.';
        if ($skipped !== []) {
            $message .= ' '.count($skipped).' booking(s) were skipped and are listed in the batch notes.';
        }

        return redirect()->route('admin.settlements.show', $settlement)->with('success', $message);
    }

    /**
     * Resolve the immutable financial terms of an accepted quotation snapshot.
     *
     * Returns null when the snapshot is missing or incomplete, because a
     * settlement may never be priced from live catalogue data.
     *
     * @param  array<string, mixed>  $snapshot
     * @return array{cafe_service_charge: float, tax_amount: float, operator_earning_rule: string, operator_earning_value: float}|null
     */
    protected function resolveSnapshotPricing(array $snapshot): ?array
    {
        if ($snapshot === []) {
            return null;
        }

        foreach (['cafe_service_charge', 'tax_amount', 'operator_earning_rule', 'operator_earning_value'] as $key) {
            if (! array_key_exists($key, $snapshot) || $snapshot[$key] === null) {
                return null;
            }
        }

        if (! is_numeric($snapshot['cafe_service_charge'])
            || ! is_numeric($snapshot['tax_amount'])
            || ! is_numeric($snapshot['operator_earning_value'])) {
            return null;
        }

        $rule = (string) $snapshot['operator_earning_rule'];
        if (! in_array($rule, ['fixed_amount', 'percentage_of_cafe_charge', 'custom'], true)) {
            return null;
        }

        return [
            'cafe_service_charge' => round((float) $snapshot['cafe_service_charge'], 2),
            'tax_amount' => round((float) $snapshot['tax_amount'], 2),
            'operator_earning_rule' => $rule,
            'operator_earning_value' => round((float) $snapshot['operator_earning_value'], 2),
        ];
    }

    /**
     * Explain why an accepted snapshot could not be used to price a settlement.
     *
     * @param  array<string, mixed>  $snapshot
     */
    protected function snapshotProblem(array $snapshot): string
    {
        if ($snapshot === []) {
            return 'no accepted pricing snapshot';
        }

        $labels = [
            'cafe_service_charge' => 'cafe service charge',
            'tax_amount' => 'tax amount',
            'operator_earning_rule' => 'operator earning rule',
            'operator_earning_value' => 'operator earning value',
        ];

        $missing = [];
        foreach ($labels as $key => $label) {
            if (! array_key_exists($key, $snapshot) || $snapshot[$key] === null) {
                $missing[] = $label;
            }
        }

        if ($missing !== []) {
            return 'accepted pricing snapshot is incomplete (missing '.implode(', ', $missing).')';
        }

        return 'accepted pricing snapshot is invalid';
    }

    /**
     * Allocate a completed refund across the refundable cafe service charge and
     * its tax, pro-rata.
     *
     * The government fee is never refundable and never revenue, so it is not
     * part of the allocation basis.
     *
     * Rounding rule (single, documented): the cafe share of the refund is
     * rounded to two decimals and the tax share receives the remainder. The two
     * shares therefore always add back up to exactly the refund, and the
     * remaining cafe + tax basis always equals the original basis minus the
     * refund - no paisa is created or lost.
     *
     * @return array{cafe_refund: float, tax_refund: float, cafe_remaining: float, tax_remaining: float}
     */
    protected function allocateRefund(float $cafeCharge, float $tax, float $refund): array
    {
        $cafeCharge = max(0.00, round($cafeCharge, 2));
        $tax = max(0.00, round($tax, 2));
        $basis = round($cafeCharge + $tax, 2);
        $refund = max(0.00, min(round($refund, 2), $basis));

        if ($basis <= 0.0 || $refund <= 0.0) {
            return [
                'cafe_refund' => 0.00,
                'tax_refund' => 0.00,
                'cafe_remaining' => $cafeCharge,
                'tax_remaining' => $tax,
            ];
        }

        $cafeRefund = round($refund * ($cafeCharge / $basis), 2);
        $taxRefund = round($refund - $cafeRefund, 2);

        return [
            'cafe_refund' => $cafeRefund,
            'tax_refund' => $taxRefund,
            'cafe_remaining' => round($cafeCharge - $cafeRefund, 2),
            'tax_remaining' => round($tax - $taxRefund, 2),
        ];
    }

    /**
     * @return array{tracking_code: string, booking_id: int, reason: string}
     */
    protected function skippedBooking(Booking $booking, string $reason): array
    {
        return [
            'tracking_code' => (string) $booking->tracking_code,
            'booking_id' => (int) $booking->id,
            'reason' => $reason,
        ];
    }

    /**
     * @param  array<int, array{tracking_code: string, booking_id: int, reason: string}>  $skipped
     */
    protected function noEligibleBookingsMessage(array $skipped): string
    {
        $message = 'No eligible completed and paid bookings for this operator.';

        if ($skipped !== []) {
            $message .= ' Skipped '.count($skipped).' booking(s): '.$this->skipSummary($skipped);
        }

        return $message;
    }

    /**
     * @param  array<int, array{tracking_code: string, booking_id: int, reason: string}>  $skipped
     */
    protected function skipSummary(array $skipped): string
    {
        return implode('; ', array_map(
            fn (array $skip): string => $skip['tracking_code'].' - '.$skip['reason'],
            $skipped
        ));
    }

    /**
     * Keep every skipped booking visible to the operator on the batch page.
     *
     * @param  array<int, array{tracking_code: string, booking_id: int, reason: string}>  $skipped
     */
    protected function settlementNotes(?string $notes, array $skipped): ?string
    {
        if ($skipped === []) {
            return $notes;
        }

        $lines = array_map(
            fn (array $skip): string => '- '.$skip['tracking_code'].' (booking #'.$skip['booking_id'].'): '.$skip['reason'],
            $skipped
        );

        $skipBlock = 'Skipped bookings ('.count($skipped).'):'."\n".implode("\n", $lines);

        $combined = implode("\n\n", array_filter([(string) $notes, $skipBlock]));

        return $combined === '' ? null : $combined;
    }

    /**
     * Admin: Show a settlement batch.
     */
    public function show(SettlementBatch $settlement): View|RedirectResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $settlement->load(['operator', 'approver', 'processor', 'items.booking.service']);

        return view('admin.settlements.show', compact('settlement'));
    }

    /**
     * Admin: Approve a settlement batch.
     */
    public function approve(Request $request, SettlementBatch $settlement): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        if (! $settlement->canBeApproved()) {
            return back()->with('error', 'This settlement cannot be approved.');
        }

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $settlement->update([
            'status' => SettlementBatch::STATUS_APPROVED,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'notes' => trim((string) ($settlement->notes ?? ''))."\n".($validated['notes'] ?? ''),
        ]);

        $this->audit->log(
            'settlement.approved',
            $settlement,
            "Settlement batch {$settlement->reference_number} approved.",
            [
                'settlement_id' => $settlement->id,
                'operator_id' => $settlement->operator_id,
                'operator_payable' => $settlement->operator_payable,
                'admin' => auth()->user()?->name,
            ]
        );

        return back()->with('success', 'Settlement approved.');
    }

    /**
     * Admin: Mark a settlement as processed (paid to operator).
     */
    public function process(Request $request, SettlementBatch $settlement): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        if (! $settlement->canBeMarkedPaid()) {
            return back()->with('error', 'Only approved settlements can be marked processed.');
        }

        $validated = $request->validate([
            'evidence' => ['required', 'string', 'max:2000'], // bank transfer reference, etc.
        ]);

        DB::transaction(function () use ($settlement, $validated): void {
            $settlement->update([
                'status' => SettlementBatch::STATUS_PAID,
                'processed_by' => auth()->id(),
                'processed_at' => now(),
                'notes' => trim((string) ($settlement->notes ?? ''))."\nProcessed evidence: ".$validated['evidence'],
            ]);

            // Ledger entry for settlement paid
            BusinessLedgerEntry::create([
                'entry_type' => BusinessLedgerEntry::TYPE_SETTLEMENT_PAID,
                'settlement_batch_id' => $settlement->id,
                'operator_id' => $settlement->operator_id,
                'amount' => $settlement->operator_payable,
                'currency' => 'INR',
                'direction' => BusinessLedgerEntry::DIRECTION_DEBIT,
                'description' => 'Settlement paid to operator - '.$settlement->reference_number,
                'reference' => $settlement->reference_number,
                'recorded_at' => now(),
                'recorded_by' => auth()->id(),
            ]);

            $this->audit->log(
                'settlement.processed',
                $settlement,
                "Settlement batch {$settlement->reference_number} marked processed (paid to operator). Evidence: ".$validated['evidence'],
                [
                    'settlement_id' => $settlement->id,
                    'operator_id' => $settlement->operator_id,
                    'operator_payable' => $settlement->operator_payable,
                    'evidence' => $validated['evidence'],
                    'admin' => auth()->user()?->name,
                ]
            );
        });

        return back()->with('success', 'Settlement marked as processed.');
    }

    /**
     * Admin: Reverse a settlement (with correction record).
     */
    public function reverse(Request $request, SettlementBatch $settlement): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        if (! in_array($settlement->status, [SettlementBatch::STATUS_PAID, SettlementBatch::STATUS_FAILED], true)) {
            return back()->with('error', 'Only paid or failed settlements can be reversed.');
        }

        $validated = $request->validate([
            'reversal_reason' => ['required', 'string', 'max:2000'],
        ]);

        $settlement->update([
            'status' => SettlementBatch::STATUS_REVERSED,
            'reversal_reason' => $validated['reversal_reason'],
        ]);

        // Ledger entry for reversal
        BusinessLedgerEntry::create([
            'entry_type' => BusinessLedgerEntry::TYPE_REVERSAL,
            'settlement_batch_id' => $settlement->id,
            'operator_id' => $settlement->operator_id,
            'amount' => $settlement->operator_payable,
            'currency' => 'INR',
            'direction' => BusinessLedgerEntry::DIRECTION_CREDIT,
            'description' => 'Settlement reversed: '.$validated['reversal_reason'],
            'reference' => $settlement->reference_number,
            'recorded_at' => now(),
            'recorded_by' => auth()->id(),
        ]);

        $this->audit->log(
            'settlement.reversed',
            $settlement,
            "Settlement batch {$settlement->reference_number} reversed. Reason: ".$validated['reversal_reason'],
            [
                'settlement_id' => $settlement->id,
                'operator_id' => $settlement->operator_id,
                'operator_payable' => $settlement->operator_payable,
                'reason' => $validated['reversal_reason'],
                'admin' => auth()->user()?->name,
            ]
        );

        return back()->with('success', 'Settlement reversed.');
    }
}
