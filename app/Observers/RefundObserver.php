<?php

namespace App\Observers;

use App\Models\Refund;
use App\Services\AuditLogger;
use App\Services\RefundTransitionService;

class RefundObserver
{
    public function __construct(protected AuditLogger $audit) {}

    public function created(Refund $refund): void
    {
        $this->audit->log(
            'refund.requested',
            $refund,
            "Refund requested for booking #{$refund->booking_id} (₹{$refund->refund_amount}).",
            [
                'refund_amount' => $refund->refund_amount,
                'reason' => $refund->reason,
                'status' => $refund->status,
            ]
        );
    }

    public function updated(Refund $refund): void
    {
        if (! $refund->wasChanged('status')) {
            return;
        }

        $from = $refund->getOriginal('status');
        $to = $refund->status;

        $isCompleted = $to === RefundTransitionService::STATUS_REFUNDED;

        $this->audit->log(
            $isCompleted ? 'refund.completed' : 'refund.status_changed',
            $refund,
            "Refund for booking #{$refund->booking_id} changed from {$from} to {$to}.",
            ['from' => $from, 'to' => $to, 'refund_amount' => $refund->refund_amount]
        );
    }
}
