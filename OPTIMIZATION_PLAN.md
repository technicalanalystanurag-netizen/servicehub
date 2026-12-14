# ServiceHub Performance Optimization Plan

## 🚀 Quick Wins (Do First)

### 1. Install Laravel Octane (Swoole/RoadRunner)

```bash
composer require laravel/octane
php artisan octane:install --server=swoole
# or for RoadRunner:
# php artisan octane:install --server=roadrunner
```

**Why Octane?**
- Keeps app in memory between requests (no bootstrapping per request)
- 10-50× throughput improvement for I/O-heavy Laravel apps
- Built-in worker pool, task scheduler, websocket support
- PHP 8.2+ JIT works best with long-running processes

**Configuration** (`config/octane.php`):
```php
'workers' => env('OCTANE_WORKERS', (int) (cpu_count() * 2)),
'max_requests' => 500, // Restart worker after N requests (memory leak protection)
'watch' => [
    base_path('app'),
    base_path('config'),
    base_path('routes'),
    base_path('.env'),
],
```

**Production supervisor config** (`/etc/supervisor/conf.d/octane.conf`):
```ini
[program:octane]
command=php artisan octane:start --server=swoole --host=0.0.0.0 --port=8000 --workers=8 --max-requests=500
directory=/path/to/servicehub
user=www-data
autostart=true
autorestart=true
redirect_stderr=true
stdout_logfile=/var/log/octane.log
```

---

### 2. Critical Missing Database Indexes

**Run this migration to add missing indexes:**

```bash
php artisan make:migration add_performance_indexes_to_core_tables
```

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // === BOOKINGS TABLE ===
        // Most common query patterns from controllers:
        // - where('status', '...')
        // - where('completed_at', '<', $cutoff)
        // - where('tracking_code', '...') [unique exists]
        // - whereHas('service', ...)
        // - whereHas('user', ...)
        // - orderBy('created_at', 'desc')

        Schema::table('bookings', function (Blueprint $table) {
            // Composite for status + date filtering (PurgeExpiredDocuments, admin lists)
            $table->index(['status', 'completed_at'], 'bookings_status_completed_idx');

            // For "my bookings" queries
            $table->index(['user_id', 'status'], 'bookings_user_status_idx');

            // For operator assignment lookups
            $table->index(['provider_id', 'status'], 'bookings_provider_status_idx');

            // For date-range reports
            $table->index(['booking_date', 'status'], 'bookings_date_status_idx');

            // For created_at ordering (most lists)
            $table->index('created_at', 'bookings_created_idx');
        });

        // === SERVICES TABLE ===
        // Queries: where('is_active', true), where('category_id', ...), where('slug', ...)

        Schema::table('services', function (Blueprint $table) {
            $table->index(['is_active', 'category_id'], 'services_active_category_idx');
            $table->index(['is_active', 'is_featured'], 'services_active_featured_idx');
            // slug already unique
        });

        // === OPERATORS TABLE ===
        // Queries: where('is_approved', true), where('is_active', true), where('specialization', ...)

        Schema::table('operators', function (Blueprint $table) {
            $table->index(['is_approved', 'is_active'], 'operators_approved_active_idx');
            $table->index('specialization', 'operators_specialization_idx');
        });

        // === OPERATOR_BOOKINGS TABLE ===
        // Queries: where('operator_id', ...)->where('status', ...)

        Schema::table('operator_bookings', function (Blueprint $table) {
            $table->index(['operator_id', 'status'], 'operator_bookings_operator_status_idx');
            $table->index(['booking_id', 'status'], 'operator_bookings_booking_status_idx');
        });

        // === AUDIT_LOGS TABLE ===
        // Queries: where('booking_id', ...), where('action', ...), where('created_at', ...)

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->index(['booking_id', 'created_at'], 'audit_logs_booking_created_idx');
            $table->index(['actor_type', 'actor_id', 'created_at'], 'audit_logs_actor_created_idx');
        });

        // === REFUNDS TABLE ===
        // Already has: ['booking_id', 'status'], ['status', 'created_at'], 'reason'

        // === BOOKING_DOCUMENTS ===
        // Already has: ['booking_id', 'document_type']

        // === DOCUMENT_REPLACEMENTS ===
        // Already has: ['booking_id', 'status'], ['original_document_id', 'status']
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('bookings_status_completed_idx');
            $table->dropIndex('bookings_user_status_idx');
            $table->dropIndex('bookings_provider_status_idx');
            $table->dropIndex('bookings_date_status_idx');
            $table->dropIndex('bookings_created_idx');
        });

        Schema::table('services', function (Blueprint $table) {
            $table->dropIndex('services_active_category_idx');
            $table->dropIndex('services_active_featured_idx');
        });

        Schema::table('operators', function (Blueprint $table) {
            $table->dropIndex('operators_approved_active_idx');
            $table->dropIndex('operators_specialization_idx');
        });

        Schema::table('operator_bookings', function (Blueprint $table) {
            $table->dropIndex('operator_bookings_operator_status_idx');
            $table->dropIndex('operator_bookings_booking_status_idx');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex('audit_logs_booking_created_idx');
            $table->dropIndex('audit_logs_actor_created_idx');
        });
    }
};
```

---

### 3. Redis Caching Setup

**Install Redis if not present:**
```bash
# Windows (via WSL2/Ubuntu)
sudo apt update && sudo apt install redis-server

# Or use Docker
docker run -d -p 6379:6379 redis:alpine
```

**Update `.env`:**
```env
CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
REDIS_CLIENT=phpredis  # Faster than predis
```

**Add to `config/cache.php`:**
```php
'stores' => [
    'redis' => [
        'driver' => 'redis',
        'connection' => 'cache',
        'lock_connection' => 'default',
        'prefix' => env('CACHE_PREFIX', 'servicehub:cache:'),
        'serializer' => 'php', // or 'igbinary' if installed
        'compression' => 'zstd', // PHP 8.2+ with zstd extension
    ],
],
```

**Cache frequently accessed data:**
```php
// In Service model or ServiceRepository
public static function getActiveServices(): Collection
{
    return Cache::remember('services:active', 3600, fn () =>
        self::where('is_active', true)
            ->with('category')
            ->orderBy('sort_order')
            ->get()
    );
}

public static function getFeaturedServices(): Collection
{
    return Cache::remember('services:featured', 3600, fn () =>
        self::where('is_active', true)
            ->where('is_featured', true)
            ->with('images')
            ->limit(6)
            ->get()
    );
}

// In AdminWorkspaceController
protected function getCachedStats(): array
{
    return Cache::remember('admin:workspace:stats', 300, fn () => [
        'pending' => Booking::where('status', 'pending')->count(),
        'in_progress' => Booking::where('status', 'in_progress')->count(),
        'completed_today' => Booking::where('status', 'completed')
            ->whereDate('completed_at', today())->count(),
        // ...
    ]);
}
```

**Invalidate on changes (Observers):**
```php
// ServiceObserver
public function saved(Service $service): void
{
    Cache::forget('services:active');
    Cache::forget('services:featured');
    Cache::tags(['services'])->flush();
}
```

---

### 4. Query Optimizations (N+1 Fixes)

**Common patterns found in controllers:**

| Location | Problem | Fix |
|----------|---------|-----|
| `AdminWorkspaceController::requests()` | `->with('service', 'user', 'operatorAssignments.operator')` | ✅ Already eager loaded |
| `AdminWorkspaceController::history()` | Multiple `whereHas` without indexes | Add composite indexes above |
| `BookingController::index()` | `whereHas('service')` + `whereHas('user')` | Use joins or subqueries for large datasets |
| `AdminOperatorController::index()` | `whereHas('service')` in search | Add index on `services.name` |

**Optimize search queries (AdminWorkspaceController:625):**
```php
// Current: LIKE %search% on multiple columns (slow, no index)
private function applySearch($query, string $search): void
{
    if ($search === '') return;

    $like = '%'.$search.'%';
    $query->where(function ($q) use ($like) {
        $q->where('tracking_code', 'like', $like)
          ->orWhere('customer_name', 'like', $like)
          ->orWhereHas('service', fn ($q) => $q->where('name', 'like', $like));
    });
}

// Better: Full-text search or dedicated search index
// Option A: MySQL fulltext index
// ALTER TABLE bookings ADD FULLTEXT(customer_name, tracking_code);
// ALTER TABLE services ADD FULLTEXT(name);
// Then use: WHERE MATCH(customer_name, tracking_code) AGAINST(? IN BOOLEAN MODE)

// Option B: Laravel Scout + Meilisearch/Algolia (recommended for production)
// composer require laravel/scout meilisearch/meilisearch-php
// php artisan vendor:publish --provider="Laravel\Scout\ScoutServiceProvider"
// php artisan scout:import "App\Models\Booking"
```

---

### 5. PHP 8.2+ JIT & OPcache Tuning

**php.ini (production):**
```ini
; OPcache
opcache.enable=1
opcache.enable_cli=1
opcache.memory_consumption=256
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=20000
opcache.validate_timestamps=0  ; Set to 1 in dev
opcache.revalidate_freq=60
opcache.save_comments=1
opcache.jit=tracing
opcache.jit_buffer_size=128M

; Realpath cache
realpath_cache_size=4M
realpath_cache_ttl=7200

; Memory
memory_limit=512M
```

**Check OPcache status:**
```bash
php -r "print_r(opcache_get_status());"
```

---

### 6. Database Connection Pooling (Production)

**For MySQL/MariaDB, add to `config/database.php`:**
```php
'mysql' => [
    // ...
    'options' => [
        PDO::ATTR_PERSISTENT => true,  // Reuse connections
        PDO::MYSQL_ATTR_MAX_BUFFER_SIZE => 16 * 1024 * 1024,
    ],
],
```

---

## 📊 Expected Performance Gains

| Optimization | Expected Improvement |
|--------------|---------------------|
| **Laravel Octane (Swoole)** | 10-50× throughput, 5-10× lower latency |
| **Missing DB Indexes** | 50-90% faster queries on filtered lists |
| **Redis Caching** | 90%+ reduction in repeated queries |
| **N+1 Fixes** | Eliminate 10-100 extra queries per page |
| **PHP JIT + OPcache** | 10-20% CPU reduction |
| **Scout + Meilisearch** | Sub-millisecond search vs 100-500ms LIKE queries |

---

## 🔧 Implementation Order

### Phase 1 (Today - 30 min)
1. ✅ Add missing indexes migration → `php artisan migrate`
2. ✅ Enable Redis caching → update `.env`, test locally
3. ✅ Add OPcache/JIT config to php.ini

### Phase 2 (This Week - 2 hours)
1. Install Octane → `composer require laravel/octane`
2. Configure Octane workers, test locally with `php artisan octane:start`
3. Set up supervisor for production

### Phase 3 (Next Week - 4 hours)
1. Add Laravel Scout + Meilisearch for search
2. Implement cache invalidation in Observers
3. Load test with `wrk` or `k6`
4. Monitor with Laravel Pulse or Telescope

---

## 🛠️ Monitoring & Profiling

**Add Laravel Pulse (production monitoring):**
```bash
composer require laravel/pulse
php artisan pulse:install
php artisan migrate
```

**Add Laravel Telescope (local debugging):**
```bash
composer require laravel/telescope --dev
php artisan telescope:install
php artisan migrate
```

**Quick benchmark script:**
```bash
# Install wrk
# Windows: scoop install wrk
# Or use k6: https://k6.io/docs/getting-started/installation/

# Test endpoint
wrk -t4 -c100 -d30s http://localhost:8000/admin/workspace/requests
```

---

## 📝 Files to Create/Modify

| File | Action |
|------|--------|
| `database/migrations/xxxx_add_performance_indexes.php` | Create & run |
| `.env` | Update Redis settings |
| `config/octane.php` | Publish & configure |
| `config/cache.php` | Add compression/serializer |
| `php.ini` | Add OPcache/JIT settings |
| `supervisor/octane.conf` | Production process manager |
| `app/Observers/ServiceObserver.php` | Add cache invalidation |
| `app/Observers/BookingObserver.php` | Add cache invalidation |
| `composer.json` | Add octane, scout, pulse |

---

## ⚠️ Gotchas with Octane

| Issue | Solution |
|-------|----------|
| **Memory leaks** | Set `max_requests: 500`, monitor memory |
| **Static variables** | Avoid static state; use `Octane::flushState()` |
| **Database connections** | Use persistent connections, monitor pool |
| **File uploads** | Use `Octane::reset()` after large uploads |
| **Session/locks** | Use Redis session driver |
| **Third-party packages** | Check Octane compatibility list |

---

## 🧪 Testing Checklist

- [ ] All existing tests pass with Octane
- [ ] Queue workers work with Redis
- [ ] WebSocket (if any) works
- [ ] File uploads work
- [ ] Sessions persist across requests
- [ ] Cache invalidation works
- [ ] Search returns correct results
- [ ] No memory leaks after 1000 requests