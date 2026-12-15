<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Operator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

class AuditLogger
{
    /**
     * Keys whose values must never be written to the audit trail.
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'remember_token',
        'token',
        'access_token',
        'refresh_token',
        'api_key',
        'secret',
        'otp',
        'authorization',
        'cookie',
        'file_content',
        'document_content',
        'receipt_content',
    ];

    public function log(
        string $action,
        ?Model $subject = null,
        string $description = '',
        array $meta = [],
        ?Model $actor = null,
    ): ?AuditLog {
        try {
            return $this->logStrict($action, $subject, $description, $meta, $actor);
        } catch (\Throwable $exception) {
            // Auditing must never break the business operation it records.
            Log::warning('Audit log write failed.', [
                'action' => $action,
                'error' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Write an audit entry and let a failure surface to the caller.
     *
     * Deletion evidence must never be best-effort. When the audit row
     * cannot be written, the deletion must not be reported as complete, so
     * the failure is re-thrown instead of being swallowed.
     */
    public function logStrict(
        string $action,
        ?Model $subject = null,
        string $description = '',
        array $meta = [],
        ?Model $actor = null,
    ): AuditLog {
        [$actorType, $actorId, $actorName] = $this->resolveActor($actor);

        return AuditLog::create([
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'actor_name' => $actorName,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'booking_id' => $this->resolveBookingId($subject),
            'description' => mb_substr($description, 0, 1000),
            'meta' => $this->sanitize($meta),
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
            'created_at' => now(),
        ]);
    }

    /**
     * @return array{0: string, 1: int|null, 2: string|null}
     */
    private function resolveActor(?Model $actor): array
    {
        if ($actor) {
            return [$this->actorType($actor), $actor->getKey(), $actor->getAttribute('name')];
        }

        if (auth()->check() && auth()->user()) {
            $user = auth()->user();

            return ['admin', $user->getKey(), $user->name];
        }

        if (session()->has('operator_id')) {
            $operator = Operator::find(session('operator_id'));

            if ($operator) {
                return ['operator', $operator->id, $operator->name];
            }
        }

        return ['system', null, 'System'];
    }

    private function actorType(Model $actor): string
    {
        return match (true) {
            $actor instanceof Operator => 'operator',
            $actor instanceof Booking => 'customer',
            default => strtolower(class_basename($actor)),
        };
    }

    private function resolveBookingId(?Model $subject): ?int
    {
        if (! $subject) {
            return null;
        }

        if ($subject instanceof Booking) {
            return (int) $subject->getKey();
        }

        $bookingId = $subject->getAttribute('booking_id');

        return $bookingId ? (int) $bookingId : null;
    }

    private function sanitize(array $meta, int $depth = 0): array
    {
        if ($depth > 4) {
            return [];
        }

        $clean = [];

        foreach ($meta as $key => $value) {
            $normalizedKey = strtolower((string) $key);

            if ($this->isSensitive($normalizedKey)) {
                $clean[$key] = '[redacted]';

                continue;
            }

            $clean[$key] = match (true) {
                is_array($value) => $this->sanitize($value, $depth + 1),
                $value instanceof UploadedFile => [
                    'name' => $value->getClientOriginalName(),
                    'size' => $value->getSize(),
                ],
                $value instanceof Model => [
                    'type' => $value::class,
                    'id' => $value->getKey(),
                ],
                is_string($value) => mb_substr($value, 0, 500),
                is_scalar($value), $value === null => $value,
                default => (string) $value,
            };
        }

        return $clean;
    }

    private function isSensitive(string $key): bool
    {
        foreach (self::SENSITIVE_KEYS as $sensitive) {
            if ($key === $sensitive || str_contains($key, $sensitive)) {
                return true;
            }
        }

        return false;
    }
}
