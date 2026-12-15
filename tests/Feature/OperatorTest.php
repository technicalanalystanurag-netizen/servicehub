<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Operator;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OperatorTest extends TestCase
{
    use RefreshDatabase;

    private function createApprovedOperator(array $overrides = []): Operator
    {
        return Operator::factory()->create(array_merge([
            'is_active' => true,
            'is_approved' => true,
            'password' => Hash::make('password'),
        ], $overrides));
    }

    #[Test]
    public function guest_can_access_operator_login(): void
    {
        $response = $this->get('/operator/login');
        $response->assertOk();
        $response->assertSee('Operator Login');
    }

    #[Test]
    public function guest_can_access_operator_registration(): void
    {
        $response = $this->get('/operator/register');
        $response->assertOk();
        $response->assertSee('Operator Registration');
    }

    #[Test]
    public function operator_can_register(): void
    {
        $response = $this->post('/operator/register', [
            'name' => 'John Operator',
            'email' => 'operator@example.com',
            'phone' => '+91 92969 75194',
            'whatsapp_number' => '+91 92969 75194',
            'specialization' => 'general',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/operator/login');
        $this->assertDatabaseHas('operators', [
            'email' => 'operator@example.com',
            'name' => 'John Operator',
            'is_approved' => false,
        ]);
    }

    #[Test]
    public function operator_cannot_register_with_duplicate_email(): void
    {
        Operator::factory()->create(['email' => 'operator@example.com']);

        $response = $this->post('/operator/register', [
            'name' => 'John Operator',
            'email' => 'operator@example.com',
            'phone' => '+91 92969 75194',
            'whatsapp_number' => '+91 92969 75194',
            'specialization' => 'general',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
    }

    #[Test]
    public function operator_can_login_after_approval(): void
    {
        $operator = Operator::factory()->create([
            'email' => 'operator@example.com',
            'password' => password_hash('password123', PASSWORD_BCRYPT),
            'is_approved' => true,
            'is_active' => true,
        ]);

        $response = $this->post('/operator/login', [
            'email' => 'operator@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/operator/dashboard');
    }

    #[Test]
    public function operator_cannot_login_without_approval(): void
    {
        Operator::factory()->create([
            'email' => 'operator@example.com',
            'password' => password_hash('password123', PASSWORD_BCRYPT),
            'is_approved' => false,
        ]);

        $response = $this->post('/operator/login', [
            'email' => 'operator@example.com',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    #[Test]
    public function operator_can_access_dashboard_when_approved(): void
    {
        $operator = Operator::factory()->create([
            'email' => 'operator@example.com',
            'password' => password_hash('password123', PASSWORD_BCRYPT),
            'is_approved' => true,
            'is_active' => true,
        ]);

        $this->withSession(['operator_id' => $operator->id]);
        $response = $this->get('/operator/dashboard');
        $response->assertOk();
        $response->assertSee('Dashboard');
    }

    #[Test]
    public function operator_cannot_access_dashboard_without_approval(): void
    {
        $operator = Operator::factory()->create([
            'email' => 'operator@example.com',
            'password' => password_hash('password123', PASSWORD_BCRYPT),
            'is_approved' => false,
        ]);

        $this->withSession(['operator_id' => $operator->id]);
        $response = $this->get('/operator/dashboard');
        $response->assertRedirect('/operator/login');
    }

    #[Test]
    public function operator_can_accept_available_task(): void
    {
        $operator = Operator::factory()->create([
            'email' => 'operator@example.com',
            'password' => password_hash('password123', PASSWORD_BCRYPT),
            'is_approved' => true,
            'is_active' => true,
        ]);
        $service = Service::factory()->create(['is_active' => true]);
        $booking = Booking::factory()->create([
            'service_id' => $service->id,
            'status' => 'pending',
        ]);

        $this->withSession(['operator_id' => $operator->id]);
        $response = $this->post('/operator/tasks/'.$booking->id.'/assign');
        $response->assertRedirect('/operator/dashboard');
        $response->assertSessionHas('success');

        $booking->refresh();
        $this->assertEquals('approved', $booking->status);
        $this->assertNotNull($booking->currentOperator);
        $this->assertEquals($operator->id, $booking->currentOperator->id);
    }

    #[Test]
    public function operator_cannot_assign_already_assigned_task(): void
    {
        $operator1 = Operator::factory()->create([
            'email' => 'operator1@example.com',
            'password' => password_hash('password123', PASSWORD_BCRYPT),
            'is_approved' => true,
            'is_active' => true,
        ]);
        $operator2 = Operator::factory()->create([
            'email' => 'operator2@example.com',
            'password' => password_hash('password123', PASSWORD_BCRYPT),
            'is_approved' => true,
            'is_active' => true,
        ]);
        $service = Service::factory()->create(['is_active' => true]);
        $booking = Booking::factory()->create([
            'service_id' => $service->id,
            'status' => 'approved',
        ]);
        // Already assigned to operator1
        $booking->operatorAssignments()->create([
            'operator_id' => $operator1->id,
            'status' => 'accepted',
        ]);

        $this->withSession(['operator_id' => $operator2->id]);
        $response = $this->post('/operator/tasks/'.$booking->id.'/assign');
        $response->assertSessionHasErrors('booking_id');
    }

    #[Test]
    public function operator_can_update_task_status(): void
    {
        $operator = Operator::factory()->create([
            'email' => 'operator@example.com',
            'password' => password_hash('password123', PASSWORD_BCRYPT),
            'is_approved' => true,
            'is_active' => true,
        ]);
        $service = Service::factory()->create(['is_active' => true]);
        $booking = Booking::factory()->create([
            'service_id' => $service->id,
            'status' => 'pending',
        ]);
        $booking->operatorAssignments()->create([
            'operator_id' => $operator->id,
            'status' => 'accepted',
        ]);

        $this->withSession(['operator_id' => $operator->id]);
        $response = $this->patch('/operator/tasks/'.$booking->id.'/status', [
            'status' => 'in_progress',
            'operator_remarks' => 'Working on this task',
        ]);

        $response->assertRedirect();
        $booking->refresh();
        $this->assertEquals('in_progress', $booking->status);
        $this->assertEquals('in_progress', $booking->operatorAssignments()->first()->status);
    }

    #[Test]
    public function operator_task_form_controls_have_programmatic_labels(): void
    {
        $operator = $this->createApprovedOperator();
        $booking = Booking::factory()->create(['status' => 'in_progress']);
        $booking->operatorAssignments()->create([
            'operator_id' => $operator->id,
            'status' => 'in_progress',
        ]);

        $response = $this->withSession([
            'operator_id' => $operator->id,
            'operator_name' => $operator->name,
        ])->get(route('operator.task', $booking));

        $response->assertOk();
        $response->assertSee('for="operator_task_status"', false);
        $response->assertSee('id="operator_task_status"', false);
        $response->assertSee('for="operator_task_remarks"', false);
        $response->assertSee('id="operator_task_remarks"', false);
        $response->assertSee('for="operator_task_proof"', false);
        $response->assertSee('id="operator_task_proof"', false);
    }

    #[Test]
    public function operator_cannot_access_another_operators_task(): void
    {
        $operator1 = Operator::factory()->create([
            'email' => 'operator1@example.com',
            'password' => password_hash('password123', PASSWORD_BCRYPT),
            'is_approved' => true,
            'is_active' => true,
        ]);
        $operator2 = Operator::factory()->create([
            'email' => 'operator2@example.com',
            'password' => password_hash('password123', PASSWORD_BCRYPT),
            'is_approved' => true,
            'is_active' => true,
        ]);
        $service = Service::factory()->create(['is_active' => true]);
        $booking = Booking::factory()->create([
            'service_id' => $service->id,
            'status' => 'pending',
        ]);
        $booking->operatorAssignments()->create([
            'operator_id' => $operator1->id,
            'status' => 'accepted',
        ]);

        $this->withSession(['operator_id' => $operator2->id]);
        $response = $this->get('/operator/tasks/'.$booking->id);
        $response->assertForbidden();
    }

    #[Test]
    public function test_operator_cannot_upload_proof_for_unassigned_booking(): void
    {
        $operator = $this->createApprovedOperator();
        $other = $this->createApprovedOperator(['email' => 'other@example.com']);
        $booking = Booking::factory()->create();
        $booking->operatorAssignments()->create(['operator_id' => $other->id, 'status' => 'accepted']);

        $this->withSession(['operator_id' => $operator->id, 'operator_name' => $operator->name])
            ->patch(route('operator.tasks.proof', $booking), [
                'proof_image' => UploadedFile::fake()->image('proof.jpg'),
            ])
            ->assertForbidden();
    }

    #[Test]
    public function test_unapproved_operator_session_is_blocked(): void
    {
        $operator = $this->createApprovedOperator(['is_approved' => false]);

        $this->withSession(['operator_id' => $operator->id, 'operator_name' => $operator->name])
            ->get(route('operator.dashboard'))
            ->assertRedirect(route('operator.login'));
    }
}
