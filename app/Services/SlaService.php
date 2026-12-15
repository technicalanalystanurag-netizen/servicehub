<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\SlaEvent;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

/**
 * SLA (Service Level Agreement) tracking service.
 *
 * Tracks SLA milestones for bookings and detects breaches.
 *
 * SLA stages tracked:
 *   - request_received: Booking created to admin review start
 *   - admin_reviewed: Booking under review to admin decision
 *   - quotation_sent: Admin review to quotation sent
 *   - quotation_accepted: Quotation sent to customer acceptance
 *   - payment_confirmed: Quotation accepted to payment confirmed
 *   - operator_assigned: Payment confirmed to operator assigned
 *   - operator_accepted: Operator assigned to operator acceptance
 *   - processing_started: Operator accepted to processing started
 *   - proof_submitted: Processing started to proof submitted
 *   - admin_reviewed: Proof submitted to admin review completed
 *   - completed: Admin review to completion
 *   - delivered: Completion to delivery
 *
 * Each SLA event records:
 *   - Event type and stage
 *   - When it occurred
 *   - SLA deadline (based on service configuration)
 *   - Whether it was breached
 *   - Actual duration vs SLA limit
 */
class SlaService
{
    /**
     * Default SLA durations in minutes (can be overridden by service config).
     */
    public const DEFAULT_SLA_MINUTES = [
        'request_received' => 60,      // 1 hour
        'admin_reviewed' => 240,       // 4 hours
        'quotation_sent' => 1440,      // 24 hours
        'quotation_accepted' => 2880,  // 48 hours
        'payment_confirmed' => 1440,   // 24 hours
        'operator_assigned' => 240,    // 4 hours
        'operator_accepted' => 240,    // 4 hours
        'processing_started' => 480,   // 8 hours
        'proof_submitted' => 1440,     // 24 hours
        'admin_reviewed' => 240,       // 4 hours
        'completed' => 480,            // 8 hours
        'delivered' => 240,            // 4 hours
    ];

    /**
     * Record an SLA event for a booking milestone.
     *
     * @param  string  $eventType  e.g., 'request_received', 'admin_reviewed', etc.
     * @param  string  $stage  e.g., 'request', 'review', 'quotation', etc.
     * @param  Carbon|null  $occurredAt  When the event occurred (defaults to now)
     */
    public function recordEvent(Booking $booking, string $eventType, string $stage, ?Carbon $occurredAt = null): SlaEvent
    {
        $service = $booking->service;
        $slaMinutes = $this->getSlaMinutes($booking, $eventType);

        $occurredAt = $occurredAt ?? now();

        $dueAt = null;
        $isBreached = false;

        if ($slaMinutes > 0) {
            $bookingCreatedAt = $booking->created_at;
            $dueAt = $bookingCreatedAt->copy()->addMinutes($slaMinutes);
            $isBreached = $occurredAt->gt($dueAt);
        }

        $slaEvent = SlaEvent::create([
            'booking_id' => $booking->id,
            'event_type' => $eventType,
            'stage' => $stage,
            'occurred_at' => $occurredAt,
            'due_at' => $dueAt,
            'is_breached' => $isBreached,
            'breached_at' => $isBreached ? $occurredAt : null,
            'duration_minutes' => $this->elapsedMinutesSinceBookingCreation($booking, $occurredAt),
            'sla_minutes' => $slaMinutes,
            'notes' => null,
        ]);

        if ($isBreached) {
            Log::warning('SLA breach detected', [
                'booking_id' => $booking->id,
                'tracking_code' => $booking->tracking_code,
                'event_type' => $eventType,
                'stage' => $stage,
                'sla_minutes' => $slaMinutes,
                'actual_minutes' => $slaEvent->duration_minutes,
            ]);
        }

        return $slaEvent;
    }

    /**
     * Elapsed minutes between the booking creation and the SLA event.
     *
     * The value is stored in an unsigned integer column, so it must never be
     * negative. An event that predates the booking (for example imported
     * history) is reported as zero elapsed minutes.
     */
    private function elapsedMinutesSinceBookingCreation(Booking $booking, Carbon $occurredAt): int
    {
        $createdAt = $booking->created_at;

        if ($createdAt === null) {
            return 0;
        }

        return (int) max(0, $createdAt->diffInMinutes($occurredAt));
    }

    /**
     * Get SLA duration in minutes for a specific event type.
     */
    public function getSlaMinutes(Booking $booking, string $eventType): int
    {
        $service = $booking->service;

        // Service-specific SLA hours take precedence
        if ($service && $service->sla_hours && $service->sla_hours > 0) {
            return (int) $service->sla_hours * 60;
        }

        return self::DEFAULT_SLA_MINUTES[$eventType] ?? 0;
    }

    /**
     * Get all SLA breaches for a booking.
     */
    public function getBookingBreaches(Booking $booking): Collection
    {
        return SlaEvent::where('booking_id', $booking->id)
            ->where('is_breached', true)
            ->orderBy('occurred_at')
            ->get();
    }

    /**
     * Get all breached SLA events across all bookings (for admin dashboard).
     */
    public function getAllBreaches(): Collection
    {
        return SlaEvent::where('is_breached', true)
            ->with(['booking', 'booking.service'])
            ->orderBy('occurred_at')
            ->get();
    }

    /**
     * Get SLA compliance rate for a booking.
     * Returns percentage of events that were not breached.
     */
    public function getComplianceRate(Booking $booking): float
    {
        $totalEvents = SlaEvent::where('booking_id', $booking->id)->count();
        $breachedEvents = SlaEvent::where('booking_id', $booking->id)
            ->where('is_breached', true)
            ->count();

        if ($totalEvents === 0) {
            return 100.0;
        }

        return round((($totalEvents - $breachedEvents) / $totalEvents) * 100, 2);
    }

    /**
     * Get SLA compliance rate across all bookings.
     */
    public function getOverallComplianceRate(): float
    {
        $totalEvents = SlaEvent::count();
        $breachedEvents = SlaEvent::where('is_breached', true)->count();

        if ($totalEvents === 0) {
            return 100.0;
        }

        return round((($totalEvents - $breachedEvents) / $totalEvents) * 100, 2);
    }

    /**
     * Mark all overdue pending SLA events as breached.
     * Should be run periodically via scheduled command.
     */
    public function markOverdueAsBreached(): int
    {
        $overdue = SlaEvent::where('is_breached', false)
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->get();

        $count = 0;
        foreach ($overdue as $event) {
            $event->update([
                'is_breached' => true,
                'breached_at' => now(),
            ]);
            $count++;
        }

        return $count;
    }
}
