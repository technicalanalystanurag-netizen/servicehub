<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BusinessLedgerEntry;
use App\Models\Operator;
use App\Models\SettlementBatch;
use App\Models\SettlementItem;
use App\Services\AuditLogger;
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
            ->where('payment_status', 'paid')
            ->where('status', 'completed')
            ->whereDoesntHave('settlementItems') // not yet settled
            ->with('quotation') // eager-load quotation to avoid N+1 queries
            ->get();

        if ($eligibleBookings->isEmpty()) {
            return back()->with('error', 'No eligible completed and paid bookings for this operator.');
        }

        $grossRevenue = 0.0;
        $operatorPayable = 0.0;
        $companyShare = 0.0;
        $taxLiability = 0.0;
        $items = [];

        foreach ($eligibleBookings as $booking) {
            $quotation = $booking->quotation;
            $cafeCharge = $quotation ? (float) $quotation->cafe_service_charge : (float) $booking->total_amount;
            $tax = $quotation ? (float) $quotation->tax_amount : 0;

            // Commission configuration: admin-controlled percentage.
            // Configurable via services.commission.operator_percent (env: COMMISSION_OPERATOR_PERCENT).
            $commissionPercentage = (float) config('services.commission.operator_percent', 80.0);
            if ($commissionPercentage < 0 || $commissionPercentage > 100) {
                throw ValidationException::withMessages([
                    'commission' => 'Commission percentage must be between 0 and 100.',
                ]);
            }
            $operatorEarning = round($cafeCharge * ($commissionPercentage / 100), 2);
            $companyShareAmount = round($cafeCharge - $operatorEarning, 2);

            $grossRevenue += $cafeCharge;
            $operatorPayable += $operatorEarning;
            $companyShare += $companyShareAmount;
            $taxLiability += $tax;

            $items[] = [
                'booking' => $booking,
                'cafe_service_charge' => $cafeCharge,
                'operator_earning' => $operatorEarning,
                'company_share' => $companyShareAmount,
                'commission_basis' => 'percentage',
                'commission_value' => $commissionPercentage,
            ];
        }

        $netCollection = round($grossRevenue - $taxLiability, 2);

        $settlement = DB::transaction(function () use ($operator, $validated, $grossRevenue, $operatorPayable, $companyShare, $taxLiability, $netCollection, $items): SettlementBatch {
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
                'notes' => $validated['notes'] ?? null,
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
                    'admin' => auth()->user()?->name,
                ]
            );

            return $settlement;
        });

        return redirect()->route('admin.settlements.show', $settlement)
            ->with('success', 'Settlement batch '.$settlement->reference_number.' created and pending approval.');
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
