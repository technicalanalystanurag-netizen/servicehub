<?php

namespace App\Observers;

use App\Models\Service;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Cache;

class ServiceObserver
{
    public function __construct(protected AuditLogger $audit) {}

    public function updated(Service $service): void
    {
        if ($service->wasChanged('price')) {
            $this->audit->log(
                'service.price_changed',
                $service,
                "Service {$service->name} legacy price changed.",
                [
                    'service' => $service->name,
                    'from' => $service->getOriginal('price'),
                    'to' => $service->price,
                ]
            );
        }

        if ($service->wasChanged(['cafe_service_charge', 'cafe_charge_approved_at', 'cafe_charge_approved_by'])) {
            $this->audit->log(
                'service.cafe_charge_changed',
                $service,
                "Service {$service->name} cafe charge changed or approval status updated.",
                [
                    'service' => $service->name,
                    'from' => $service->getOriginal('cafe_service_charge'),
                    'to' => $service->cafe_service_charge,
                    'approved' => $service->cafe_charge_approved_at !== null,
                    'approved_at' => $service->cafe_charge_approved_at?->toIso8601String(),
                    'approved_by' => $service->cafe_charge_approved_by,
                ]
            );
        }

        if ($service->wasChanged(['government_fee', 'government_fee_source_url', 'government_fee_verified_at', 'tax_amount', 'tax_source_url', 'tax_verified_at'])) {
            $this->audit->log(
                'service.official_pricing_changed',
                $service,
                "Service {$service->name} official fee or tax information changed.",
                [
                    'service' => $service->name,
                    'government_fee_from' => $service->getOriginal('government_fee'),
                    'government_fee_to' => $service->government_fee,
                    'tax_amount_from' => $service->getOriginal('tax_amount'),
                    'tax_amount_to' => $service->tax_amount,
                    'changed_by' => auth()->id(),
                ]
            );
        }

        if ($service->wasChanged(['public_approved_at', 'public_approved_by'])) {
            $this->audit->log(
                'service.publication_changed',
                $service,
                "Service {$service->name} public approval status changed.",
                [
                    'service' => $service->name,
                    'approved' => $service->public_approved_at !== null,
                    'approved_at' => $service->public_approved_at?->toIso8601String(),
                    'approved_by' => $service->public_approved_by,
                ]
            );
        }

        // Invalidate service caches
        if ($service->wasChanged(['is_active', 'is_featured', 'category_id', 'name', 'slug', 'public_approved_at'])) {
            $this->invalidateServiceCaches();
        }
    }

    public function created(Service $service): void
    {
        if ($service->is_active) {
            $this->invalidateServiceCaches();
        }
    }

    public function deleted(Service $service): void
    {
        if ($service->is_active) {
            $this->invalidateServiceCaches();
        }
    }

    protected function invalidateServiceCaches(): void
    {
        Cache::forget('services:active');
        Cache::forget('services:featured');
        // Database cache store doesn't support tags, so we forget individual keys
        Cache::forget('services:active');
        Cache::forget('services:featured');
        Cache::forget('services:categories');
    }
}
