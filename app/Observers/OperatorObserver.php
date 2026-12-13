<?php

namespace App\Observers;

use App\Models\Operator;
use App\Services\AuditLogger;

class OperatorObserver
{
    public function __construct(protected AuditLogger $audit) {}

    public function updated(Operator $operator): void
    {
        if ($operator->wasChanged('is_approved')) {
            $approved = (bool) $operator->is_approved;

            $this->audit->log(
                $approved ? 'operator.approved' : 'operator.rejected',
                $operator,
                $approved
                    ? "Operator {$operator->name} approved."
                    : "Operator {$operator->name} rejected or approval revoked.",
                [
                    'operator' => $operator->name,
                    'is_approved' => $approved,
                    'notes' => $operator->approval_notes,
                ]
            );

            return;
        }

        if ($operator->wasChanged('is_active')) {
            $active = (bool) $operator->is_active;

            $this->audit->log(
                $active ? 'operator.reactivated' : 'operator.suspended',
                $operator,
                $active
                    ? "Operator {$operator->name} reactivated."
                    : "Operator {$operator->name} suspended.",
                ['operator' => $operator->name, 'is_active' => $active]
            );
        }
    }
}
