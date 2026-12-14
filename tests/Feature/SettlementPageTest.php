<?php

namespace Tests\Feature;

use App\Models\SettlementBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Regression test for the settlement desk.
 *
 * The Blade views use route names such as admin.settlements.index. The route
 * group was previously named settlements.* which raised a RouteNotFoundException
 * (HTTP 500) on these pages.
 */
class SettlementPageTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function admin_can_open_the_settlement_desk(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.settlements.index'))
            ->assertOk()
            ->assertSee('Settlement Desk');
    }

    #[Test]
    public function admin_can_open_a_settlement_batch(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $batch = SettlementBatch::factory()->create([
            'status' => SettlementBatch::STATUS_PENDING_REVIEW,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.settlements.show', $batch))
            ->assertOk();
    }

    #[Test]
    public function customer_cannot_open_the_settlement_desk(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('admin.settlements.index'))
            ->assertForbidden();
    }
}
