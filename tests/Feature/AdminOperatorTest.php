<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Operator;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminOperatorTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function admin_can_view_operator_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Operator::factory()->count(3)->create();

        $this->actingAs($admin);
        $response = $this->get('/admin/operators');
        $response->assertOk();
        $response->assertSee('Operator Management');
    }

    #[Test]
    public function admin_can_view_pending_operators(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Operator::factory()->count(2)->create(['is_approved' => false]);
        Operator::factory()->create(['is_approved' => true]);

        $this->actingAs($admin);
        $response = $this->get('/admin/operators/pending');
        $response->assertOk();
        $response->assertSee('Pending Operator Approvals');
    }

    #[Test]
    public function admin_can_approve_operator(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = Operator::factory()->create([
            'email' => 'operator@example.com',
            'is_approved' => false,
        ]);

        $this->actingAs($admin);
        $response = $this->patch('/admin/operators/'.$operator->id.'/approve', [
            'approval_notes' => 'Approved for testing',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertTrue($operator->fresh()->is_approved);
        $this->assertNotNull($operator->fresh()->approved_at);
        $this->assertEquals($admin->id, $operator->fresh()->approved_by);
    }

    #[Test]
    public function admin_can_reject_operator(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = Operator::factory()->create([
            'email' => 'operator@example.com',
            'is_approved' => false,
        ]);

        $this->actingAs($admin);
        $response = $this->patch('/admin/operators/'.$operator->id.'/reject', [
            'approval_notes' => 'Not qualified',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertFalse($operator->fresh()->is_approved);
        $this->assertFalse($operator->fresh()->is_active);
    }

    #[Test]
    public function admin_can_assign_booking_to_operator(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = Operator::factory()->create([
            'email' => 'operator@example.com',
            'is_approved' => true,
            'is_active' => true,
        ]);
        $service = Service::factory()->create(['is_active' => true]);
        $booking = Booking::factory()->create([
            'service_id' => $service->id,
            'status' => 'pending',
        ]);

        $this->actingAs($admin);
        $response = $this->patch('/admin/operators/bookings/'.$booking->id.'/assign', [
            'operator_id' => $operator->id,
            'notes' => 'Please handle this urgently',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $booking->refresh();
        $this->assertEquals('approved', $booking->status);
        $this->assertNotNull($booking->currentOperator);
        $this->assertEquals($operator->id, $booking->currentOperator->id);
    }

    #[Test]
    public function admin_cannot_assign_unapproved_operator(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = Operator::factory()->create([
            'email' => 'operator@example.com',
            'is_approved' => false,
        ]);
        $service = Service::factory()->create(['is_active' => true]);
        $booking = Booking::factory()->create([
            'service_id' => $service->id,
            'status' => 'pending',
        ]);

        $this->actingAs($admin);
        $response = $this->patch('/admin/operators/bookings/'.$booking->id.'/assign', [
            'operator_id' => $operator->id,
        ]);

        $response->assertSessionHasErrors('operator_id');
    }

    #[Test]
    public function admin_can_verify_document(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $service = Service::factory()->create(['is_active' => true]);
        $booking = Booking::factory()->create([
            'service_id' => $service->id,
            'status' => 'pending',
        ]);
        $document = $booking->documents()->create([
            'document_type' => 'aadhaar',
            'document_label' => 'Aadhaar Card / ID Proof',
            'file_path' => 'booking_documents/test.jpg',
            'original_name' => 'aadhaar.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 1024,
            'is_verified' => false,
        ]);

        $this->actingAs($admin);
        $response = $this->patch('/admin/operators/documents/'.$document->id.'/verify', [
            'is_verified' => true,
            'verification_note' => 'Document looks authentic',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertTrue($document->fresh()->is_verified);
        $this->assertEquals('Document looks authentic', $document->fresh()->verification_note);
    }

    #[Test]
    public function customer_cannot_access_admin_operator_routes(): void
    {
        $customer = User::factory()->create(['role' => 'user']);

        $this->actingAs($customer);
        $response = $this->get('/admin/operators');
        $response->assertForbidden();
    }

    #[Test]
    public function guest_cannot_access_admin_operator_routes(): void
    {
        $response = $this->get('/admin/operators');
        $response->assertRedirect('/login');
    }
}
