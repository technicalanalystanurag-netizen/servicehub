<?php

namespace App\Repositories;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * ServiceRepository - data access layer for public service catalog.
 *
 * Keeps all Eloquent queries for services in one place so controllers
 * stay thin and views stay declarative. No business rules beyond query
 * construction live here.
 */
class ServiceRepository
{
    public function __construct(
        protected Service $service,
        protected ServiceCategory $category
    ) {}

    /**
     * Get active categories with active service counts.
     */
    public function categoriesWithCounts(): Collection
    {
        return $this->category->active()
            ->withCount(['services' => fn ($q) => $q->active()])
            ->get();
    }

    /**
     * Count every publicly available service, independent of active filters.
     */
    public function publicServiceCount(): int
    {
        return $this->service->active()->count();
    }

    /**
     * Get a single active category by slug.
     *
     * @throws ModelNotFoundException
     */
    public function findCategoryBySlug(string $slug): ServiceCategory
    {
        return $this->category->active()->where('slug', $slug)->firstOrFail();
    }

    /**
     * Get paginated publicly available services with optional filters.
     */
    public function catalog(
        ?string $category = null,
        ?string $search = null,
        ?float $minPrice = null,
        ?float $maxPrice = null,
        int $perPage = 12
    ): LengthAwarePaginator {
        $query = $this->service
            ->active()
            ->with(['category', 'provider', 'images'])
            ->orderByDesc('is_featured')
            ->orderBy('name');

        if ($category !== null) {
            $categoryModel = $this->findCategoryBySlug($category);
            $query->where('category_id', $categoryModel->id);
        }

        if ($search !== null && $search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('hindi_name', 'like', "%{$search}%");
            });
        }

        if ($minPrice !== null) {
            $query->whereNotNull('cafe_charge_approved_at')
                ->whereNotNull('cafe_service_charge')
                ->where('cafe_service_charge', '>=', $minPrice);
        }

        if ($maxPrice !== null) {
            $query->whereNotNull('cafe_charge_approved_at')
                ->whereNotNull('cafe_service_charge')
                ->where('cafe_service_charge', '<=', $maxPrice);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Get a single publicly available service by slug.
     *
     * @throws ModelNotFoundException
     */
    public function findPublicBySlug(string $slug): Service
    {
        return $this->service
            ->active()
            ->with(['category', 'provider', 'images'])
            ->where('slug', $slug)
            ->firstOrFail();
    }

    /**
     * Get featured services for homepage.
     */
    public function featured(int $limit = 6): Collection
    {
        return $this->service
            ->active()
            ->where('is_featured', true)
            ->with(['category', 'images'])
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    /**
     * Get paginated services for a specific category with sorting.
     */
    public function servicesByCategory(
        ServiceCategory $category,
        string $sort = 'featured',
        int $perPage = 12
    ): LengthAwarePaginator {
        $query = $this->service
            ->active()
            ->where('category_id', $category->id)
            ->with(['category', 'images'])
            ->when($sort === 'price_asc', fn ($q) => $q
                ->whereNotNull('cafe_charge_approved_at')
                ->whereNotNull('cafe_service_charge')
                ->orderBy('cafe_service_charge', 'asc'))
            ->when($sort === 'price_desc', fn ($q) => $q
                ->whereNotNull('cafe_charge_approved_at')
                ->whereNotNull('cafe_service_charge')
                ->orderBy('cafe_service_charge', 'desc'))
            ->when($sort === 'name_asc', fn ($q) => $q->orderBy('name', 'asc'))
            ->when($sort === 'name_desc', fn ($q) => $q->orderBy('name', 'desc'))
            ->when($sort === 'featured', fn ($q) => $q->orderByDesc('is_featured'))
            ->orderBy('name');

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Get related categories (excluding the given one) with service counts.
     */
    public function relatedCategories(ServiceCategory $category): Collection
    {
        return $this->category
            ->active()
            ->where('id', '!=', $category->id)
            ->withCount(['services' => fn ($q) => $q->active()])
            ->orderBy('sort_order')
            ->get();
    }
}
