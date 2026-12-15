<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\NotificationLog;
use App\Models\Operator;
use App\Models\OperatorBooking;
use App\Models\Refund;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Support\QaEnvironment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class CleanupQaDemoData extends Command
{
    protected $signature = 'qa:cleanup {--yes : Confirm deletion of QA-tagged rows and their QA files}';

    protected $description = 'Delete only explicitly tagged data from the persistent isolated QA database';

    public function handle(): int
    {
        try {
            QaEnvironment::assertIsolated(allowE2E: false);
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if (! $this->option('yes') && ! $this->confirm('Delete only records tagged is_test=true from storage/qa?')) {
            $this->info('No QA data was deleted.');

            return self::SUCCESS;
        }

        $bookingIds = Booking::query()->where('is_test', true)->pluck('id');
        $userIds = User::query()->where('is_test', true)->pluck('id');
        $operatorIds = Operator::query()->where('is_test', true)->pluck('id');
        $serviceIds = Service::query()->where('is_test', true)->pluck('id');
        $categoryIds = ServiceCategory::query()->where('is_test', true)->pluck('id');

        if ($this->hasUntaggedDependents($bookingIds, $userIds, $operatorIds, $serviceIds, $categoryIds)) {
            $this->error('Untagged records reference QA data. Refusing cleanup to protect those records.');

            return self::FAILURE;
        }

        $documentPaths = BookingDocument::query()
            ->where('is_test', true)
            ->whereIn('booking_id', $bookingIds)
            ->pluck('file_path')
            ->all();

        // Attachments written before encryption-at-rest existed live on the
        // web-served public disk, so they have to be removed as well.
        $legacyPublicPaths = Booking::query()
            ->where('is_test', true)
            ->whereIn('id', $bookingIds)
            ->get(['receipt_path', 'proof_image'])
            ->flatMap(fn (Booking $booking) => [$booking->receipt_path, $booking->proof_image])
            ->filter(fn ($path) => is_string($path) && $path !== '')
            ->unique()
            ->values()
            ->all();

        DB::transaction(function () use ($userIds, $operatorIds, $serviceIds, $categoryIds): void {
            Refund::query()->where('is_test', true)->delete();
            AuditLog::query()->where('is_test', true)->delete();
            NotificationLog::query()->where('is_test', true)->delete();
            BookingDocument::query()->where('is_test', true)->delete();
            OperatorBooking::query()->where('is_test', true)->delete();
            Booking::query()->where('is_test', true)->delete();
            Operator::query()->whereIn('id', $operatorIds)->where('is_test', true)->delete();
            Service::query()->whereIn('id', $serviceIds)->where('is_test', true)->delete();
            ServiceCategory::query()->whereIn('id', $categoryIds)->where('is_test', true)->delete();
            User::query()->whereIn('id', $userIds)->where('is_test', true)->delete();
        });

        $failedPaths = [];
        foreach ($documentPaths as $path) {
            if (! Storage::disk('documents_encrypted')->delete($path)) {
                $failedPaths[] = $path;
            }
        }

        foreach ($legacyPublicPaths as $path) {
            if (str_ends_with($path, '.enc') || str_contains($path, '..')) {
                continue;
            }

            if (! Storage::disk('public')->delete($path)) {
                $failedPaths[] = $path;
            }
        }

        if ($failedPaths !== []) {
            $this->error('QA database rows were removed, but some encrypted files could not be deleted: '.implode(', ', $failedPaths));

            return self::FAILURE;
        }

        $this->info('Only QA-tagged records and their isolated encrypted documents were removed.');

        return self::SUCCESS;
    }

    private function hasUntaggedDependents($bookingIds, $userIds, $operatorIds, $serviceIds, $categoryIds): bool
    {
        return Booking::query()->where('is_test', false)->whereIn('user_id', $userIds)->exists()
            || Booking::query()->where('is_test', false)->whereIn('service_id', $serviceIds)->exists()
            || Service::query()->where('is_test', false)->whereIn('category_id', $categoryIds)->exists()
            || OperatorBooking::query()->where('is_test', false)
                ->where(fn ($query) => $query->whereIn('booking_id', $bookingIds)->orWhereIn('operator_id', $operatorIds))
                ->exists()
            || BookingDocument::query()->where('is_test', false)->whereIn('booking_id', $bookingIds)->exists()
            || NotificationLog::query()->where('is_test', false)->whereIn('booking_id', $bookingIds)->exists()
            || AuditLog::query()->where('is_test', false)->whereIn('booking_id', $bookingIds)->exists()
            || Refund::query()->where('is_test', false)->whereIn('booking_id', $bookingIds)->exists();
    }
}
