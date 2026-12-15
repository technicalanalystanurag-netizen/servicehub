<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Laravel\Scout\Searchable;

class Booking extends Model
{
    use HasFactory, Searchable;

    // Booking status constants
    public const STATUS_PENDING = 'pending';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_QUOTATION_SENT = 'quotation_sent';

    public const STATUS_QUOTATION_ACCEPTED = 'quotation_accepted';

    public const STATUS_QUOTATION_DECLINED = 'quotation_declined';

    public const STATUS_QUOTATION_EXPIRED = 'quotation_expired';

    public const STATUS_PAYMENT_PENDING = 'payment_pending';

    public const STATUS_PAID = 'paid';

    // Payment status constants
    public const PAYMENT_STATUS_NOT_REQUIRED = 'not_required';

    public const PAYMENT_STATUS_CREATED = 'created';

    public const PAYMENT_STATUS_PENDING = 'pending';

    public const PAYMENT_STATUS_PENDING_REVIEW = 'pending_review';

    public const PAYMENT_STATUS_APPROVED = 'approved';

    public const PAYMENT_STATUS_PROCESSING = 'processing';

    public const PAYMENT_STATUS_PAID = 'paid';

    public const PAYMENT_STATUS_FAILED = 'failed';

    public const PAYMENT_STATUS_EXPIRED = 'expired';

    public const PAYMENT_STATUS_CANCELLED = 'cancelled';

    public const PAYMENT_STATUS_PARTIALLY_REFUNDED = 'partially_refunded';

    public const PAYMENT_STATUS_REFUNDED = 'refunded';

    public const PAYMENT_STATUS_RECONCILIATION_REQUIRED = 'reconciliation_required';

    public const ALL_PAYMENT_STATUSES = [
        self::PAYMENT_STATUS_NOT_REQUIRED,
        self::PAYMENT_STATUS_CREATED,
        self::PAYMENT_STATUS_PENDING,
        self::PAYMENT_STATUS_PENDING_REVIEW,
        self::PAYMENT_STATUS_APPROVED,
        self::PAYMENT_STATUS_PROCESSING,
        self::PAYMENT_STATUS_PAID,
        self::PAYMENT_STATUS_FAILED,
        self::PAYMENT_STATUS_EXPIRED,
        self::PAYMENT_STATUS_CANCELLED,
        self::PAYMENT_STATUS_PARTIALLY_REFUNDED,
        self::PAYMENT_STATUS_REFUNDED,
        self::PAYMENT_STATUS_RECONCILIATION_REQUIRED,
    ];

    protected $fillable = [
        'user_id',
        'customer_name',
        'whatsapp_number',
        'customer_email',
        'service_id',
        'provider_id',
        'quotation_id',
        'quotation_version',
        'quotation_snapshot',
        'payment_confirmed_at',
        'refund_status',
        'refund_requested_at',
        'claimed_by',
        'claimed_at',
        'tracking_code',
        'receipt_number',
        'total_amount',
        'payment_method',
        'booking_date',
        'booking_time',
        'notes',
        'customer_notes',
        'work_description',
        'other_work',
        'notification_opt_in',
        'customer_submitted_at',
        'operator_notes',
        'admin_notes',
        'status',
        'receipt_path',
        'payment_screenshot_path',
        'payment_screenshot_submitted_at',
        'payment_status',
        'payment_reviewed_at',
        'payment_review_note',
        'cashfree_order_id',
        'payment_session_id',
        'payment_id',
        'paid_at',
        'provider_note',
        'proof_image',
        'proof_status',
        'proof_review_note',
        'proof_submitted_at',
        'proof_reviewed_at',
        'provider_responded_at',
        'completed_at',
        'estimated_completion_at',
        'work_started_at',
        'whatsapp_notified',
        'is_test',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'total_amount' => 'decimal:2',
            'notification_opt_in' => 'boolean',
            'customer_submitted_at' => 'datetime',
            'payment_reviewed_at' => 'datetime',
            'payment_screenshot_submitted_at' => 'datetime',
            'paid_at' => 'datetime',
            'payment_confirmed_at' => 'datetime',
            'refund_requested_at' => 'datetime',
            'provider_responded_at' => 'datetime',
            'claimed_at' => 'datetime',
            'proof_submitted_at' => 'datetime',
            'proof_reviewed_at' => 'datetime',
            'completed_at' => 'datetime',
            'estimated_completion_at' => 'datetime',
            'work_started_at' => 'datetime',
            'whatsapp_notified' => 'boolean',
            'is_test' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function claimedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimed_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(BookingDocument::class)->orderBy('document_type');
    }

    public function paymentScreenshotDocument(): HasOne
    {
        return $this->hasOne(BookingDocument::class)
            ->where('document_type', 'payment_screenshot')
            ->latestOfMany();
    }

    /**
     * The customer payment receipt bound to this booking.
     *
     * The booking keeps a pointer in `receipt_path`; the document row owns
     * the metadata and the authoritative encrypted path.
     */
    public function receiptDocument(): ?BookingDocument
    {
        if (! $this->receipt_path) {
            return null;
        }

        return $this->documents()
            ->where('file_path', $this->receipt_path)
            ->first();
    }

    /**
     * The proof-of-work document bound to this booking.
     */
    public function proofDocument(): ?BookingDocument
    {
        if (! $this->proof_image) {
            return null;
        }

        return $this->documents()
            ->where('file_path', $this->proof_image)
            ->first();
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function replacements(): HasMany
    {
        return $this->hasMany(DocumentReplacement::class);
    }

    public function operatorAssignments(): HasMany
    {
        return $this->hasMany(OperatorBooking::class);
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class)->orderByDesc('version');
    }

    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class)->orderByDesc('id');
    }

    public function settlementItems(): HasMany
    {
        return $this->hasMany(SettlementItem::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->orderByDesc('created_at');
    }

    public function currentOperator(): HasOneThrough
    {
        return $this->hasOneThrough(
            Operator::class,
            OperatorBooking::class,
            'booking_id',
            'id',
            'id',
            'operator_id'
        )->latest('operator_bookings.id');
    }

    /**
     * The signed, authorized URL for the proof-of-work file.
     *
     * Proof files are served through the signed document route so a stored
     * proof can never fall back to a publicly reachable asset URL.
     */
    public function proofImageUrl(): ?string
    {
        return $this->proofDocument()?->streamUrl();
    }

    public function paymentScreenshotUrl(): ?string
    {
        return $this->paymentScreenshotDocument?->url();
    }

    // Payment status helper methods
    public function paymentIsNotRequired(): bool
    {
        return $this->payment_status === self::PAYMENT_STATUS_NOT_REQUIRED;
    }

    public function paymentIsPaid(): bool
    {
        return $this->payment_status === self::PAYMENT_STATUS_PAID;
    }

    public function paymentIsPending(): bool
    {
        return in_array($this->payment_status, [self::PAYMENT_STATUS_PENDING, self::PAYMENT_STATUS_PENDING_REVIEW, self::PAYMENT_STATUS_PROCESSING, self::PAYMENT_STATUS_CREATED], true);
    }

    public function paymentIsFailed(): bool
    {
        return $this->payment_status === self::PAYMENT_STATUS_FAILED;
    }

    public function paymentIsCancelled(): bool
    {
        return $this->payment_status === self::PAYMENT_STATUS_CANCELLED;
    }

    public function paymentIsRefunded(): bool
    {
        return in_array($this->payment_status, [self::PAYMENT_STATUS_REFUNDED, self::PAYMENT_STATUS_PARTIALLY_REFUNDED], true);
    }

    public function paymentNeedsReconciliation(): bool
    {
        return $this->payment_status === self::PAYMENT_STATUS_RECONCILIATION_REQUIRED;
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'tracking_code' => $this->tracking_code,
            'customer_name' => $this->customer_name,
            'whatsapp_number' => $this->whatsapp_number,
            'customer_email' => $this->customer_email,
            'status' => $this->status,
            'payment_status' => $this->payment_status,
            'total_amount' => $this->total_amount,
            'service_name' => $this->service?->name,
            'service_id' => $this->service_id,
            'provider_id' => $this->provider_id,
            'booking_date' => $this->booking_date?->format('Y-m-d'),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /**
     * Get the name of the index associated with the model.
     */
    public function searchableAs(): string
    {
        return 'bookings';
    }

    /**
     * Determine if the model should be searchable.
     */
    public function shouldBeSearchable(): bool
    {
        return ! $this->is_test;
    }
}
