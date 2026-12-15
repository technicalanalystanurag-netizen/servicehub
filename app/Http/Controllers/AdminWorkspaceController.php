<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\BusinessLedgerEntry;
use App\Models\ContactSubmission;
use App\Models\Operator;
use App\Models\OperatorBooking;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SettlementBatch;
use App\Services\AuditLogger;
use App\Services\BookingNotificationService;
use App\Services\ReceiptService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Scout\EngineManager;

class AdminWorkspaceController extends Controller
{
    private const ACTIVE_STATUSES = ['pending', 'approved', 'in_progress', 'completion_review'];

    private const ARCHIVE_STATUSES = ['completed', 'rejected', 'cancelled'];

    private const ASSIGNMENT_ACTIVE_STATUSES = ['pending', 'accepted', 'in_progress', 'needs_info'];

    private const COLLECTED_PAYMENT_STATUSES = ['paid', 'approved'];

    public function __construct(
        protected AuditLogger $audit,
        protected BookingNotificationService $notifications,
        protected ReceiptService $receipts,
    ) {}

    public function dashboard(): View
    {
        $bookingStats = Booking::query()
            ->selectRaw('COUNT(*) AS bookings_total')
            ->selectRaw(
                'SUM(CASE WHEN status IN (?, ?, ?, ?) THEN 1 ELSE 0 END) AS active_requests',
                self::ACTIVE_STATUSES
            )
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS pending_requests', ['pending'])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS completed_total', ['completed'])
            ->first();

        $operatorStats = Operator::query()
            ->selectRaw('COUNT(*) AS operators_total')
            ->selectRaw(
                'SUM(CASE WHEN is_approved = ? AND is_active = ? THEN 1 ELSE 0 END) AS operators_active',
                [true, true]
            )
            ->selectRaw(
                'SUM(CASE WHEN is_approved = ? AND approved_at IS NULL THEN 1 ELSE 0 END) AS operators_pending',
                [false]
            )
            ->first();

        $serviceStats = Service::query()
            ->selectRaw('SUM(CASE WHEN is_active = ? AND public_approved_at IS NOT NULL AND EXISTS (SELECT 1 FROM service_categories WHERE service_categories.id = services.category_id AND service_categories.is_active = ?) THEN 1 ELSE 0 END) AS services_active', [true, true])
            ->selectRaw('SUM(CASE WHEN is_active = ? AND public_approved_at IS NOT NULL AND EXISTS (SELECT 1 FROM service_categories WHERE service_categories.id = services.category_id AND service_categories.is_active = ?) THEN 0 ELSE 1 END) AS services_inactive', [true, true])
            ->first();

        $collectedStats = Booking::query()
            ->whereIn('payment_status', self::COLLECTED_PAYMENT_STATUSES)
            ->where('status', '!=', 'cancelled')
            ->selectRaw('COALESCE(SUM(total_amount), 0) AS collected_total')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN created_at >= ? THEN total_amount ELSE 0 END), 0) AS collected_month',
                [now()->startOfMonth()]
            )
            ->first();

        // New lifecycle metrics
        $quotationStats = Quotation::query()
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS awaiting_customer', [Quotation::STATUS_SENT])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS accepted_awaiting_payment', [Quotation::STATUS_ACCEPTED])
            ->first();

        $paymentPendingCount = Booking::where('status', 'payment_pending')->count();
        $assignedCount = Booking::where('status', 'assigned')->count();
        $inProgressCount = Booking::where('status', 'in_progress')->count();
        $completionReviewCount = Booking::where('status', 'completion_review')->count();
        $completedCount = Booking::where('status', 'completed')->count();

        $settlementPendingCount = SettlementBatch::pendingReview()->count();

        $govtFeesCollected = (float) BusinessLedgerEntry::where('entry_type', BusinessLedgerEntry::TYPE_GOV_FEE_COLLECTED)->sum('amount');
        $cafeRevenue = (float) BusinessLedgerEntry::where('entry_type', BusinessLedgerEntry::TYPE_CAFE_REVENUE)->sum('amount');

        $stats = [
            'bookings_total' => (int) $bookingStats->bookings_total,
            'active_requests' => (int) $bookingStats->active_requests,
            'pending_requests' => (int) $bookingStats->pending_requests,
            'completed_total' => (int) $bookingStats->completed_total,
            'operators_total' => (int) $operatorStats->operators_total,
            'operators_active' => (int) $operatorStats->operators_active,
            'operators_pending' => (int) $operatorStats->operators_pending,
            'services_active' => (int) $serviceStats->services_active,
            'services_inactive' => (int) $serviceStats->services_inactive,
            'collected_total' => (float) $collectedStats->collected_total,
            'collected_month' => (float) $collectedStats->collected_month,
            'govt_fees_recorded' => $govtFeesCollected,
            // New lifecycle metrics
            'quotations_awaiting_customer' => (int) $quotationStats->awaiting_customer,
            'quotations_accepted_awaiting_payment' => (int) $quotationStats->accepted_awaiting_payment,
            'payments_pending' => $paymentPendingCount,
            'bookings_assigned' => $assignedCount,
            'bookings_in_progress' => $inProgressCount,
            'bookings_completion_review' => $completionReviewCount,
            'bookings_completed' => $completedCount,
            'settlements_pending_approval' => $settlementPendingCount,
            'cafe_service_revenue' => $cafeRevenue,
        ];

        $recentRequests = Booking::with(['service', 'claimedBy', 'currentOperator'])
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->latest()
            ->limit(6)
            ->get();

        $operatorRoster = Operator::query()
            ->withCount([
                'bookings as active_workload' => fn ($query) => $query->whereIn('status', self::ASSIGNMENT_ACTIVE_STATUSES),
                'bookings as completed_work' => fn ($query) => $query->where('status', 'completed'),
            ])
            ->orderByDesc('active_workload')
            ->orderBy('name')
            ->limit(6)
            ->get();

        $serviceRates = Service::with('category')->orderByDesc('is_active')->orderBy('name')->limit(6)->get();

        $recentActivity = AuditLog::with('booking')->latest('id')->limit(8)->get();

        return view('admin.workspace.dashboard', compact(
            'stats',
            'recentRequests',
            'operatorRoster',
            'serviceRates',
            'recentActivity'
        ));
    }

    public function workspace(): View
    {
        $admin = auth()->user();

        $claimedRequests = Booking::with(['service', 'currentOperator'])
            ->where('claimed_by', $admin->id)
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->orderByDesc('claimed_at')
            ->paginate(10);

        $myActivity = AuditLog::where('actor_type', 'admin')
            ->where('actor_id', $admin->id)
            ->latest('id')
            ->limit(10)
            ->get();

        $pendingOperators = Operator::where('is_approved', false)
            ->whereNull('approved_at')
            ->latest()
            ->limit(5)
            ->get();

        $stats = [
            'claimed_active' => Booking::where('claimed_by', $admin->id)->whereIn('status', self::ACTIVE_STATUSES)->count(),
            'claimed_completed' => Booking::where('claimed_by', $admin->id)->where('status', 'completed')->count(),
            'my_actions' => AuditLog::where('actor_type', 'admin')->where('actor_id', $admin->id)->count(),
            'pending_operators' => Operator::where('is_approved', false)->whereNull('approved_at')->count(),
        ];

        return view('admin.workspace.mine', compact('claimedRequests', 'myActivity', 'pendingOperators', 'stats'));
    }

    public function history(Request $request): View
    {
        $filters = $this->historyFilters($request);

        $query = Booking::with(['service.category', 'claimedBy', 'currentOperator', 'operatorAssignments.operator'])
            ->whereIn('status', self::ARCHIVE_STATUSES);

        $this->scopeOutQaRows($query);

        $this->applySearch($query, $filters['q']);

        $query
            ->when($filters['operator_id'], fn ($builder, $id) => $builder->whereHas(
                'operatorAssignments',
                fn ($assignment) => $assignment->where('operator_id', $id)
            ))
            ->when($filters['handled_by'] === 'operator', fn ($builder) => $builder->whereHas('operatorAssignments'))
            ->when($filters['handled_by'] === 'admin', fn ($builder) => $builder->whereDoesntHave('operatorAssignments'))
            ->when($filters['category_id'], fn ($builder, $id) => $builder->whereHas(
                'service',
                fn ($service) => $service->where('category_id', $id)
            ))
            ->when($filters['service_id'], fn ($builder, $id) => $builder->where('service_id', $id))
            ->when($filters['date_from'], fn ($builder, $date) => $builder->whereRaw(
                'DATE(COALESCE(completed_at, updated_at)) >= ?',
                [$date]
            ))
            ->when($filters['date_to'], fn ($builder, $date) => $builder->whereRaw(
                'DATE(COALESCE(completed_at, updated_at)) <= ?',
                [$date]
            ));

        match ($filters['sort']) {
            'oldest' => $query->orderByRaw('COALESCE(completed_at, updated_at) asc')->orderBy('id'),
            'amount_desc' => $query->orderByDesc('total_amount'),
            'amount_asc' => $query->orderBy('total_amount'),
            default => $query->orderByRaw('COALESCE(completed_at, updated_at) desc')->orderByDesc('id'),
        };

        $summary = [
            'records' => (clone $query)->count(),
            'completed' => (clone $query)->where('status', 'completed')->count(),
            'collected' => (float) (clone $query)->whereIn('payment_status', self::COLLECTED_PAYMENT_STATUSES)->sum('total_amount'),
            'operators' => OperatorBooking::whereIn('booking_id', (clone $query)->select('id'))
                ->distinct()
                ->count('operator_id'),
        ];

        $records = $query->paginate(15)->withQueryString();

        $operators = Operator::orderBy('name')->get(['id', 'name']);
        $categories = ServiceCategory::orderBy('name')->get(['id', 'name']);
        $services = Service::orderBy('name')->get(['id', 'name']);

        return view('admin.workspace.history', compact('records', 'summary', 'filters', 'operators', 'categories', 'services'));
    }

    public function requests(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q')),
            'status' => (string) $request->query('status'),
            'category_id' => (string) $request->query('category_id'),
            'service_id' => (string) $request->query('service_id'),
            'assignment' => (string) $request->query('assignment'),
            'sort' => (string) $request->query('sort', 'newest'),
        ];

        $requests = null;

        // Use Scout/Meilisearch for full-text search if available.
        // The assignment filter is a relationship, which the search index
        // cannot express, so those searches always run against the database.
        $scoutCanServeThisQuery = $filters['q'] !== ''
            && config('scout.driver') === 'meilisearch'
            && ! in_array($filters['assignment'], ['unassigned', 'assigned', 'mine', 'unclaimed'], true);

        if ($scoutCanServeThisQuery) {
            $scoutFilters = [];
            if ($filters['status']) {
                $scoutFilters['status'] = $filters['status'];
            }
            if ($filters['category_id']) {
                $scoutFilters['category_id'] = $filters['category_id'];
            }
            if ($filters['service_id']) {
                $scoutFilters['service_id'] = $filters['service_id'];
            }

            try {
                $requests = $this->performScoutSearch($filters['q'], $scoutFilters);
            } catch (\Throwable $exception) {
                // The search index is an optional accelerator, never a
                // dependency of the desk. When it is unreachable the queue
                // must still load, so the failure is reported and the
                // database search below takes over.
                report($exception);

                $requests = null;
            }
        }

        if ($requests === null) {
            $query = Booking::with(['service.category', 'claimedBy', 'currentOperator', 'operatorAssignments.operator', 'documents'])
                ->whereIn('status', self::ACTIVE_STATUSES);

            $this->scopeOutQaRows($query);

            $this->applySearch($query, $filters['q']);

            $query
                ->when($filters['status'], fn ($builder, $status) => $builder->where('status', $status))
                ->when($filters['category_id'], fn ($builder, $id) => $builder->whereHas(
                    'service',
                    fn ($service) => $service->where('category_id', $id)
                ))
                ->when($filters['service_id'], fn ($builder, $id) => $builder->where('service_id', $id))
                ->when($filters['assignment'] === 'unassigned', fn ($builder) => $builder->whereDoesntHave('operatorAssignments'))
                ->when($filters['assignment'] === 'assigned', fn ($builder) => $builder->whereHas('operatorAssignments'))
                ->when($filters['assignment'] === 'mine', fn ($builder) => $builder->where('claimed_by', auth()->id()))
                ->when($filters['assignment'] === 'unclaimed', fn ($builder) => $builder->whereNull('claimed_by'));

            match ($filters['sort']) {
                'oldest' => $query->oldest(),
                'amount_desc' => $query->orderByDesc('total_amount'),
                'amount_asc' => $query->orderBy('total_amount'),
                default => $query->latest(),
            };

            $requests = $query->paginate(12)->withQueryString();
        }

        // The counters describe the same rows the queue lists, so they carry
        // the same QA scope.
        $stats = [
            'pending' => $this->scopeOutQaRows(Booking::where('status', 'pending'))->count(),
            'in_progress' => $this->scopeOutQaRows(Booking::where('status', 'in_progress'))->count(),
            'completion_review' => $this->scopeOutQaRows(Booking::where('status', 'completion_review'))->count(),
            'unassigned' => $this->scopeOutQaRows(
                Booking::whereIn('status', self::ACTIVE_STATUSES)->whereDoesntHave('operatorAssignments')
            )->count(),
        ];

        $operators = Operator::approved()->orderBy('name')->get();
        $categories = ServiceCategory::orderBy('name')->get(['id', 'name']);
        $services = Service::orderBy('name')->get(['id', 'name']);

        return view('admin.workspace.requests', compact('requests', 'stats', 'filters', 'operators', 'categories', 'services'));
    }

    public function operators(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $operators = Operator::query()
            ->withCount([
                'bookings as active_workload' => fn ($query) => $query->whereIn('status', self::ASSIGNMENT_ACTIVE_STATUSES),
                'bookings as completed_work' => fn ($query) => $query->where('status', 'completed'),
                'bookings as total_work',
            ])
            ->withMax('bookings as last_activity_at', 'updated_at')
            ->when($search !== '', fn ($query) => $query->where(function ($builder) use ($search) {
                $like = $this->like($search);
                $builder->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like);
            }))
            ->orderByDesc('active_workload')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $verificationQueue = Operator::where('is_approved', false)
            ->whereNull('approved_at')
            ->oldest()
            ->get();

        $rejectedApplications = Operator::where('is_approved', false)
            ->whereNotNull('approved_at')
            ->latest('approved_at')
            ->limit(10)
            ->get();

        $stats = [
            'total' => Operator::count(),
            'approved' => Operator::where('is_approved', true)->where('is_active', true)->count(),
            'pending' => Operator::where('is_approved', false)->whereNull('approved_at')->count(),
            'suspended' => Operator::where('is_approved', true)->where('is_active', false)->count(),
        ];

        return view('admin.workspace.operators', compact('operators', 'verificationQueue', 'rejectedApplications', 'stats', 'search'));
    }

    public function audit(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q')),
            'action' => (string) $request->query('action'),
            'actor_type' => (string) $request->query('actor_type'),
            'date_from' => (string) $request->query('date_from'),
            'date_to' => (string) $request->query('date_to'),
        ];

        $query = AuditLog::with('booking')
            ->when($filters['q'] !== '', function ($builder) use ($filters) {
                $like = $this->like($filters['q']);
                $builder->where(function ($inner) use ($like) {
                    $inner->where('description', 'like', $like)
                        ->orWhere('actor_name', 'like', $like)
                        ->orWhere('action', 'like', $like)
                        ->orWhereHas('booking', fn ($booking) => $booking->where('tracking_code', 'like', $like));
                });
            })
            ->when($filters['action'], fn ($builder, $action) => $builder->where('action', $action))
            ->when($filters['actor_type'], fn ($builder, $type) => $builder->where('actor_type', $type))
            ->when($filters['date_from'], fn ($builder, $date) => $builder->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'], fn ($builder, $date) => $builder->whereDate('created_at', '<=', $date));

        $stats = [
            'total' => AuditLog::count(),
            'today' => AuditLog::whereDate('created_at', today())->count(),
            'admin' => AuditLog::where('actor_type', 'admin')->count(),
            'operator' => AuditLog::where('actor_type', 'operator')->count(),
        ];

        $logs = $query->latest('id')->paginate(25)->withQueryString();
        $actions = AuditLog::query()->distinct()->orderBy('action')->pluck('action');

        return view('admin.workspace.audit', compact('logs', 'stats', 'filters', 'actions'));
    }

    public function claim(Booking $booking): RedirectResponse
    {
        DB::transaction(function () use ($booking): void {
            $fresh = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();
            $this->assertActionable($fresh);

            if ($fresh->claimed_by !== null && (int) $fresh->claimed_by !== (int) auth()->id()) {
                throw ValidationException::withMessages([
                    'claim' => 'This request is already self-assigned to another administrator.',
                ]);
            }

            if ((int) $fresh->claimed_by === (int) auth()->id()) {
                throw ValidationException::withMessages([
                    'claim' => 'You have already self-assigned this request.',
                ]);
            }

            $fresh->update([
                'claimed_by' => auth()->id(),
                'claimed_at' => now(),
            ]);

            $this->audit->log(
                'booking.claimed',
                $fresh,
                "Booking {$fresh->tracking_code} self-assigned to administrator.",
                ['admin' => auth()->user()?->name]
            );
        });

        return back()->with('success', 'Request added to your workspace.');
    }

    public function release(Booking $booking): RedirectResponse
    {
        DB::transaction(function () use ($booking): void {
            $fresh = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if ($fresh->claimed_by === null) {
                throw ValidationException::withMessages(['release' => 'This request is not self-assigned.']);
            }

            $fresh->update(['claimed_by' => null, 'claimed_at' => null]);

            $this->audit->log(
                'booking.released',
                $fresh,
                "Booking {$fresh->tracking_code} released from administrator workspace.",
                ['admin' => auth()->user()?->name]
            );
        });

        return back()->with('success', 'Request released from your workspace.');
    }

    public function assign(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'operator_id' => ['required', 'integer', Rule::exists('operators', 'id')],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($booking, $validated): void {
            $fresh = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();
            $this->assertActionable($fresh);

            $operator = Operator::approved()->find($validated['operator_id']);

            if (! $operator) {
                throw ValidationException::withMessages([
                    'operator_id' => 'Select an approved and active operator.',
                ]);
            }

            $existing = OperatorBooking::where('booking_id', $fresh->id)
                ->where('operator_id', $operator->id)
                ->first();

            if ($existing && in_array($existing->status, self::ASSIGNMENT_ACTIVE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'operator_id' => 'This operator already has an active assignment for this booking.',
                ]);
            }

            // Close any other active assignment without deleting history.
            OperatorBooking::where('booking_id', $fresh->id)
                ->where('operator_id', '!=', $operator->id)
                ->whereIn('status', self::ASSIGNMENT_ACTIVE_STATUSES)
                ->update(['status' => 'rejected', 'completed_at' => now()]);

            $remarks = $validated['notes'] ?? null;

            if ($existing) {
                $existing->update([
                    'status' => 'accepted',
                    'operator_remarks' => $remarks ?: $existing->operator_remarks,
                    'accepted_at' => $existing->accepted_at ?? now(),
                    'completed_at' => null,
                ]);
            } else {
                OperatorBooking::create([
                    'booking_id' => $fresh->id,
                    'operator_id' => $operator->id,
                    'status' => 'accepted',
                    'operator_remarks' => $remarks,
                    'accepted_at' => now(),
                ]);
            }

            $fresh->update([
                'status' => 'approved',
                'admin_notes' => $remarks ?: $fresh->admin_notes,
            ]);

            $this->audit->log(
                'booking.assigned',
                $fresh,
                "Booking {$fresh->tracking_code} assigned to operator {$operator->name}.",
                [
                    'operator_id' => $operator->id,
                    'operator' => $operator->name,
                    'notes' => $remarks,
                ]
            );
        });

        return back()->with('success', 'Task assigned successfully.');
    }

    public function accept(Booking $booking): RedirectResponse
    {
        DB::transaction(function () use ($booking): void {
            $fresh = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if ($fresh->status !== 'pending') {
                throw ValidationException::withMessages([
                    'action' => 'Only pending requests can be accepted.',
                ]);
            }

            $fresh->update(['status' => 'approved']);

            $this->audit->log(
                'booking.accepted',
                $fresh,
                "Booking {$fresh->tracking_code} accepted by administrator.",
                ['admin' => auth()->user()?->name]
            );
        });

        return back()->with('success', 'Request accepted.');
    }

    public function reject(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        DB::transaction(function () use ($booking, $validated): void {
            $fresh = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if (in_array($fresh->status, self::ARCHIVE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'action' => 'This request is already archived.',
                ]);
            }

            $note = trim((string) $fresh->admin_notes);
            $fresh->update([
                'status' => 'rejected',
                'admin_notes' => $note === ''
                    ? $validated['reason']
                    : $note."\n".$validated['reason'],
            ]);

            $this->audit->log(
                'booking.rejected',
                $fresh,
                "Booking {$fresh->tracking_code} rejected by administrator.",
                ['reason' => $validated['reason']]
            );
        });

        return back()->with('success', 'Request rejected with reason recorded.');
    }

    public function progress(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'estimated_completion_at' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $result = DB::transaction(function () use ($booking, $validated): array {
            $fresh = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($fresh->status, ['approved', 'in_progress'], true)) {
                throw ValidationException::withMessages([
                    'action' => 'Only approved requests can be started.',
                ]);
            }

            $oldStatus = $fresh->status;
            $estimated = ! empty($validated['estimated_completion_at'])
                ? Carbon::parse($validated['estimated_completion_at'])
                : ($fresh->estimated_completion_at ?: now()->addHours(24));

            $note = trim((string) ($validated['note'] ?? ''));
            $fresh->update([
                'status' => 'in_progress',
                'work_started_at' => $fresh->work_started_at ?: now(),
                'estimated_completion_at' => $estimated,
                'admin_notes' => $note === '' ? $fresh->admin_notes : trim((string) $fresh->admin_notes."\n".$note),
            ]);

            OperatorBooking::where('booking_id', $fresh->id)
                ->whereIn('status', ['pending', 'accepted'])
                ->update(['status' => 'in_progress']);

            $this->audit->log(
                'booking.progressed',
                $fresh,
                "Booking {$fresh->tracking_code} moved to in progress.",
                [
                    'admin' => auth()->user()?->name,
                    'estimated_completion_at' => $estimated?->toIso8601String(),
                    'previous_status' => $oldStatus,
                ]
            );

            return [
                'booking' => $fresh->fresh(['service', 'user']),
                'old_status' => $oldStatus,
            ];
        });

        /** @var Booking $booking */
        $booking = $result['booking'];
        $notificationResult = $this->notifications->sendWorkStarted($booking, $result['old_status']);
        $notificationStatus = (string) ($notificationResult['status'] ?? 'failed');

        if ($notificationStatus === 'sent') {
            return back()->with('success', 'Work started. Customer has been notified by email with estimated completion time.');
        }

        if ($notificationStatus === 'skipped') {
            return back()->with(
                'warning',
                'Work started, but the customer email notification was skipped: '
                .(string) ($notificationResult['message'] ?? 'No notification was sent.')
            );
        }

        return back()->with(
            'warning',
            'Work started, but the customer email notification failed: '
            .(string) ($notificationResult['error'] ?? 'The notification was not delivered.')
        );
    }

    public function requestDocuments(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        DB::transaction(function () use ($booking, $validated): void {
            $fresh = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($fresh->status, self::ACTIVE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'action' => 'Documents can only be requested on active bookings.',
                ]);
            }

            OperatorBooking::where('booking_id', $fresh->id)
                ->whereIn('status', ['pending', 'accepted', 'in_progress'])
                ->update([
                    'status' => 'needs_info',
                    'operator_remarks' => $validated['note'],
                ]);

            $this->audit->log(
                'booking.documents_requested',
                $fresh,
                "Additional documents requested for booking {$fresh->tracking_code}.",
                ['note' => $validated['note']]
            );
        });

        return back()->with('success', 'Document request recorded.');
    }

    public function complete(Booking $booking): RedirectResponse
    {
        $actor = auth()->user();

        $fromStatus = DB::transaction(function () use ($booking, $actor): string {
            $fresh = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if ($fresh->status === 'completed') {
                throw ValidationException::withMessages([
                    'action' => 'This booking is already completed.',
                ]);
            }

            if (! in_array($fresh->status, ['in_progress', 'completion_review'], true)) {
                throw ValidationException::withMessages([
                    'action' => 'Only in-progress or completion-review bookings can be completed.',
                ]);
            }

            $previousStatus = $fresh->status;

            $fresh->update(['status' => 'completed', 'completed_at' => now()]);

            OperatorBooking::where('booking_id', $fresh->id)
                ->whereIn('status', ['pending', 'accepted', 'in_progress', 'needs_info'])
                ->update(['status' => 'completed', 'completed_at' => now()]);

            BookingStatusHistory::create([
                'booking_id' => $fresh->id,
                'from_status' => $previousStatus,
                'to_status' => 'completed',
                'actor_type' => 'admin',
                'actor_id' => $actor?->getAuthIdentifier(),
                'actor_name' => $actor?->name ?? 'Administrator',
                'note' => null,
            ]);

            $this->audit->log(
                'booking.completed',
                $fresh,
                "Booking {$fresh->tracking_code} marked as completed by administrator.",
                [
                    'from_status' => $previousStatus,
                    'to_status' => 'completed',
                ],
                $actor
            );

            return $previousStatus;
        });

        /** @var Booking $booking */
        $booking = $booking->fresh();

        // The receipt is generated after the workflow transition is committed
        // and is idempotent, so an existing receipt document is reused.
        $receipt = $this->receipts->generateAndStoreReceipt($booking);

        if (! $receipt) {
            return back()
                ->with('success', 'Request marked completed and archived.')
                ->with('error', 'The request was completed, but the receipt could not be generated.');
        }

        $notification = $this->notifications->sendBookingCompleted($booking);
        $notificationStatus = (string) ($notification['customer_email']['status'] ?? 'skipped');

        if ($notificationStatus === 'sent') {
            return back()->with('success', 'Request marked completed, archived and the customer notified.');
        }

        if ($notificationStatus === 'failed') {
            return back()
                ->with('success', 'Request marked completed and archived.')
                ->with('error', 'The request was completed, but the customer notification could not be sent.');
        }

        return back()->with('success', 'Request marked completed and archived.');
    }

    /**
     * @return array{q: string, operator_id: string, handled_by: string, date_from: string, date_to: string, category_id: string, service_id: string, sort: string}
     */
    private function historyFilters(Request $request): array
    {
        return [
            'q' => trim((string) $request->query('q')),
            'operator_id' => (string) $request->query('operator_id'),
            'handled_by' => (string) $request->query('handled_by'),
            'date_from' => (string) $request->query('date_from'),
            'date_to' => (string) $request->query('date_to'),
            'category_id' => (string) $request->query('category_id'),
            'service_id' => (string) $request->query('service_id'),
            'sort' => (string) $request->query('sort', 'newest'),
        ];
    }

    private function applySearch($query, string $search): void
    {
        if ($search === '') {
            return;
        }

        // Use Scout/Meilisearch if driver is meilisearch, fallback to LIKE
        if (config('scout.driver') === 'meilisearch' && class_exists(EngineManager::class)) {
            // We'll handle search in the calling method using Booking::search()
            return;
        }

        $like = $this->like($search);

        $query->where(function ($builder) use ($like) {
            $builder->where('tracking_code', 'like', $like)
                ->orWhere('receipt_number', 'like', $like)
                ->orWhere('customer_name', 'like', $like)
                ->orWhere('whatsapp_number', 'like', $like);
        });
    }

    private function like(string $value): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value).'%';
    }

    /**
     * Perform search using Scout/Meilisearch
     */
    private function performScoutSearch(string $search, array $filters = []): LengthAwarePaginator
    {
        $query = Booking::search($search);

        // The Scout branch carries the same QA scope as the database branch,
        // so the queue never changes shape depending on the search backend.
        if (! app()->environment('qa')) {
            $query->where('is_test', false);
        }

        // Apply additional filters
        foreach ($filters as $key => $value) {
            if ($value !== '' && $value !== null) {
                $query->where($key, $value);
            }
        }

        return $query->paginate(25);
    }

    /**
     * Keep QA/demo rows away from the desk outside the QA runtime.
     *
     * Every record created while APP_ENV=qa is tagged is_test=true (see the
     * QaTestDataObserver), including the bookings a QA session creates through
     * the public form. Filtering those rows would empty the desk in the QA
     * runtime and make the end-to-end journey impossible to exercise, so the
     * scope is only applied where QA data can reach a real desk.
     */
    private function scopeOutQaRows(Builder $query): Builder
    {
        if (app()->environment('qa')) {
            return $query;
        }

        return $query->where('is_test', false);
    }

    private function assertActionable(Booking $booking): void
    {
        if (in_array($booking->status, self::ARCHIVE_STATUSES, true)) {
            throw ValidationException::withMessages([
                'action' => 'Archived bookings cannot be modified.',
            ]);
        }
    }

    /**
     * List all contact form submissions for admin.
     */
    public function contactSubmissions(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q')),
            'status' => (string) $request->query('status'),
            'topic' => (string) $request->query('topic'),
            'sort' => (string) $request->query('sort', 'newest'),
        ];

        $query = ContactSubmission::query()
            ->when($filters['q'] !== '', function ($builder) use ($filters) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filters['q']).'%';
                $builder->where(function ($inner) use ($like) {
                    $inner->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('mobile', 'like', $like)
                        ->orWhere('message', 'like', $like);
                });
            })
            ->when($filters['status'] !== '', fn ($builder, $status) => $builder->where('status', $status))
            ->when($filters['topic'] !== '', fn ($builder, $topic) => $builder->where('topic', $topic));

        match ($filters['sort']) {
            'oldest' => $query->oldest(),
            'name_asc' => $query->orderBy('name'),
            'name_desc' => $query->orderByDesc('name'),
            default => $query->latest(),
        };

        $submissions = $query->paginate(15)->withQueryString();

        $stats = [
            'total' => ContactSubmission::count(),
            'new' => ContactSubmission::new()->count(),
            'read' => ContactSubmission::read()->count(),
            'replied' => ContactSubmission::replied()->count(),
            'closed' => ContactSubmission::closed()->count(),
        ];

        $topics = [
            'competitive_exam' => 'Competitive Exam Form',
            'college_admission' => 'College/University Admission',
            'scholarship' => 'Scholarship Application',
            'certificate_passport' => 'Government Certificate / Passport',
            'status_query' => 'Application Status Query',
            'general' => 'General Inquiry',
        ];

        return view('admin.contact-submissions.index', compact('submissions', 'stats', 'filters', 'topics'));
    }

    /**
     * Show a single contact submission.
     */
    public function contactSubmissionShow(ContactSubmission $submission): View
    {
        $submission->load('replier');

        $topics = [
            'competitive_exam' => 'Competitive Exam Form',
            'college_admission' => 'College/University Admission',
            'scholarship' => 'Scholarship Application',
            'certificate_passport' => 'Government Certificate / Passport',
            'status_query' => 'Application Status Query',
            'general' => 'General Inquiry',
        ];

        return view('admin.contact-submissions.show', compact('submission', 'topics'));
    }

    /**
     * Update contact submission status.
     */
    public function contactSubmissionStatus(Request $request, ContactSubmission $submission): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['new', 'read', 'replied', 'closed'])],
            'admin_response' => ['nullable', 'string', 'max:5000'],
        ]);

        $submission->update([
            'status' => $validated['status'],
            'admin_response' => $validated['admin_response'] ?? null,
            'replied_at' => in_array($validated['status'], ['replied', 'closed'], true) ? now() : null,
            'replied_by' => auth()->id(),
        ]);

        return back()->with('success', 'Contact submission status updated successfully.');
    }
}
