<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\OperatorBooking;
use App\Models\Refund;
use App\Services\RefundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RefundController extends Controller
{
    public function __construct(
        protected RefundService $refundService
    ) {}

    /**
     * Customer requests a refund
     */
    public function request(Request $request, Booking $booking): JsonResponse
    {
        // Verify access
        if (! $this->authorizeRefundAccess($booking)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $request->validate([
            'reason' => ['required', 'in:'.implode(',', array_keys(RefundService::REFUND_REASONS))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $refund = $this->refundService->requestRefund(
                $booking,
                $request->input('reason'),
                auth()->id() ?? session('operator_id') ?? 'customer',
                $request->input('notes')
            );

            return response()->json([
                'success' => true,
                'message' => 'Refund request submitted for review',
                'refund' => $this->refundService->getRefundDetails($refund->id),
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 409);
        }
    }

    /**
     * Customer views their refund requests
     */
    public function index(Request $request): JsonResponse
    {
        $user = auth()->user();

        $query = Refund::with('booking.service')
            ->whereHas('booking', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        $refunds = $query->latest()->paginate(15);

        return response()->json([
            'refunds' => $refunds->map(function ($refund) {
                return [
                    'id' => $refund->id,
                    'booking_id' => $refund->booking_id,
                    'tracking_code' => $refund->booking->tracking_code,
                    'service_name' => $refund->booking->service->name ?? 'Custom Task',
                    'amount' => $refund->refund_amount,
                    'reason' => $refund->reason,
                    'status' => $refund->status,
                    'status_label' => RefundService::REFUND_STATUS[$refund->status] ?? $refund->status,
                    'requested_at' => $refund->requested_at?->toISOString(),
                ];
            }),
            'pagination' => [
                'current_page' => $refunds->currentPage(),
                'last_page' => $refunds->lastPage(),
                'total' => $refunds->total(),
            ],
        ]);
    }

    /**
     * Admin/Operator views all pending refunds
     */
    public function adminIndex(Request $request): JsonResponse
    {
        $filters = $request->only(['status', 'reason', 'date_from', 'date_to']);
        $refunds = $this->refundService->getAllRefunds($filters);

        return response()->json([
            'refunds' => $refunds->map(function ($refund) {
                return $this->refundService->getRefundDetails($refund->id);
            }),
            'stats' => $this->refundService->getRefundStats(),
        ]);
    }

    /**
     * Admin approves a refund
     */
    public function approve(Request $request, Refund $refund): JsonResponse
    {
        $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $refund = $this->refundService->approveRefund(
                $refund->id,
                auth()->id(),
                $request->input('notes')
            );

            return response()->json([
                'success' => true,
                'message' => 'Refund approved successfully',
                'refund' => $this->refundService->getRefundDetails($refund->id),
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 409);
        }
    }

    /**
     * Admin processes an approved refund (gateway or manual payout).
     */
    public function process(Request $request, Refund $refund): JsonResponse
    {
        if (! auth()->user()?->isAdmin()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        try {
            $refund = $this->refundService->processRefund($refund->id, auth()->id());
            $details = $this->refundService->getRefundDetails($refund->id);

            if (in_array($refund->status, ['refunded', 'partially_refunded'], true)) {
                return response()->json([
                    'success' => true,
                    'message' => 'Refund processed successfully',
                    'refund' => $details,
                ]);
            }

            if ($refund->status === 'processing') {
                return response()->json([
                    'success' => false,
                    'message' => 'Refund processing is pending gateway confirmation',
                    'refund' => $details,
                ], 202);
            }

            if ($refund->status === 'failed') {
                return response()->json([
                    'success' => false,
                    'error' => 'Refund processing failed',
                    'refund' => $details,
                ], 409);
            }

            return response()->json([
                'success' => false,
                'error' => 'Refund could not be completed',
                'refund' => $details,
            ], 409);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 409);
        }
    }

    /**
     * Admin reconciles a processing refund with authoritative gateway status.
     */
    public function reconcile(Request $request, Refund $refund): JsonResponse
    {
        if (! auth()->user()?->isAdmin()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        try {
            $refund = $this->refundService->reconcileProcessingRefund($refund->id, auth()->id());
            $details = $this->refundService->getRefundDetails($refund->id);

            if (in_array($refund->status, ['refunded', 'partially_refunded'], true)) {
                return response()->json([
                    'success' => true,
                    'message' => 'Refund reconciled with gateway status',
                    'refund' => $details,
                ]);
            }

            if ($refund->status === 'processing') {
                return response()->json([
                    'success' => false,
                    'message' => 'Refund is still pending gateway confirmation',
                    'refund' => $details,
                ], 202);
            }

            if ($refund->status === 'failed') {
                return response()->json([
                    'success' => false,
                    'error' => 'Refund processing failed',
                    'refund' => $details,
                ], 409);
            }

            return response()->json([
                'success' => false,
                'error' => 'Refund could not be reconciled',
                'refund' => $details,
            ], 409);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 409);
        }
    }

    /**
     * Admin rejects a refund
     */
    public function reject(Request $request, Refund $refund): JsonResponse
    {
        $request->validate([
            'notes' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $refund = $this->refundService->rejectRefund(
                $refund->id,
                auth()->id(),
                $request->input('notes')
            );

            return response()->json([
                'success' => true,
                'message' => 'Refund rejected',
                'refund' => $this->refundService->getRefundDetails($refund->id),
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 409);
        }
    }

    /**
     * Get refund details
     */
    public function show(Refund $refund): JsonResponse
    {
        if (! $this->authorizeRefundAccess($refund->booking)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json([
            'refund' => $this->refundService->getRefundDetails($refund->id),
        ]);
    }

    /**
     * Admin dashboard stats
     */
    public function stats(): JsonResponse
    {
        return response()->json([
            'stats' => $this->refundService->getRefundStats(),
        ]);
    }

    /**
     * Check if user has access to refund
     */
    protected function authorizeRefundAccess(Booking $booking): bool
    {
        // Admin has full access
        if (auth()->check() && auth()->user()->isAdmin()) {
            return true;
        }

        // Customer who owns the booking
        if (auth()->check() && $booking->user_id === auth()->id()) {
            return true;
        }

        // Operator assigned to this booking
        if (session('operator_id')) {
            $assignment = OperatorBooking::where('booking_id', $booking->id)
                ->where('operator_id', session('operator_id'))
                ->first();
            if ($assignment) {
                return true;
            }
        }

        return false;
    }
}
