<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Operator;
use App\Models\OperatorBooking;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function customer(): User
    {
        return User::factory()->create(['role' => 'customer']);
    }

    private function operator(array $attributes = []): Operator
    {
        return Operator::factory()->create(array_merge([
            'is_approved' => true,
            'is_active' => true,
        ], $attributes));
    }

    private function booking(array $attributes = []): Booking
    {
        return Booking::factory()->create($attributes);
    }

    #[Test]
    public function guest_is_redirected_from_admin_workspace(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/requests')->assertRedirect('/login');
    }

    #[Test]
    public function customer_cannot_access_admin_workspace(): void
    {
        $this->actingAs($this->customer());

        $this->get('/admin')->assertForbidden();
        $this->get('/admin/history')->assertForbidden();
        $this->get('/admin/audit-trail')->assertForbidden();
        $this->patch('/admin/requests/'.Booking::factory()->create()->id.'/claim')->assertForbidden();
    }

    #[Test]
    public function dashboard_renders_live_metrics(): void
    {
        $this->operator();
        $this->operator(['is_approved' => false, 'is_active' => false, 'approved_at' => null]);

        Service::factory()->count(2)->create(['is_active' => true]);
        Service::factory()->create(['is_active' => false]);

        $this->booking(['status' => 'pending', 'payment_status' => 'pending_review', 'total_amount' => 500]);
        $this->booking(['status' => 'in_progress', 'payment_status' => 'paid', 'total_amount' => 250]);
        $this->booking(['status' => 'completed', 'payment_status' => 'paid', 'total_amount' => 100]);

        $response = $this->actingAs($this->admin())->get('/admin');

        $response->assertOk();
        $response->assertSee('Admin Workspace Dashboard');

        $stats = $response->viewData('stats');
        $this->assertSame(3, $stats['bookings_total']);
        $this->assertSame(1, $stats['pending_requests']);
        $this->assertSame(1, $stats['completed_total']);
        $this->assertSame(2, $stats['operators_total']);
        $this->assertSame(1, $stats['operators_pending']);
        // Three bookings each brought a service from the factory, plus the two active ones created above.
        $this->assertSame(5, $stats['services_active']);
        $this->assertSame(1, $stats['services_inactive']);
    }

    #[Test]
    public function dashboard_earnings_exclude_unpaid_and_failed_payments(): void
    {
        $paid = $this->booking(['status' => 'completed', 'payment_status' => 'paid', 'total_amount' => 100]);
        $unpaid = $this->booking(['status' => 'completed', 'payment_status' => 'unpaid', 'total_amount' => 900]);
        $failed = $this->booking(['status' => 'completed', 'payment_status' => 'failed', 'total_amount' => 800]);
        $pending = $this->booking(['status' => 'completed', 'payment_status' => 'pending_review', 'total_amount' => 700]);

        $stats = $this->actingAs($this->admin())->get('/admin')->viewData('stats');

        // A fixed-price booking is repriced from the service pricing snapshot
        // when it is created, so the collected total is read back from the
        // booking itself rather than from the requested amount.
        $collected = (float) $paid->fresh()->total_amount;
        $this->assertGreaterThan(0, $collected);
        $this->assertSame($collected, $stats['collected_total']);
        $this->assertSame(0.0, $stats['govt_fees_recorded']);

        // The unpaid, failed and pending bookings never reach the dashboard.
        $excluded = (float) $unpaid->fresh()->total_amount
            + (float) $failed->fresh()->total_amount
            + (float) $pending->fresh()->total_amount;
        $this->assertGreaterThan(0, $excluded);
        $this->assertLessThan($collected + $excluded, $stats['collected_total']);
    }

    #[Test]
    public function admin_can_claim_a_request_into_their_workspace(): void
    {
        $admin = $this->admin();
        $booking = $this->booking(['status' => 'pending']);

        $this->actingAs($admin)
            ->patch(route('admin.requests.claim', $booking))
            ->assertRedirect()
            ->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame($admin->id, $booking->claimed_by);
        $this->assertNotNull($booking->claimed_at);

        $this->actingAs($admin)->get('/admin/workspace')
            ->assertOk()
            ->assertSee($booking->tracking_code);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'booking.claimed',
            'booking_id' => $booking->id,
            'actor_id' => $admin->id,
        ]);
    }

    #[Test]
    public function claim_is_blocked_when_another_admin_already_owns_the_request(): void
    {
        $owner = $this->admin();
        $other = $this->admin();
        $booking = $this->booking(['status' => 'pending', 'claimed_by' => $owner->id, 'claimed_at' => now()]);

        $this->actingAs($other)
            ->patch(route('admin.requests.claim', $booking))
            ->assertSessionHasErrors('claim');

        $this->assertSame($owner->id, $booking->fresh()->claimed_by);
    }

    #[Test]
    public function admin_can_release_a_claimed_request(): void
    {
        $admin = $this->admin();
        $booking = $this->booking(['claimed_by' => $admin->id, 'claimed_at' => now()]);

        $this->actingAs($admin)
            ->patch(route('admin.requests.release', $booking))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNull($booking->fresh()->claimed_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'booking.released', 'booking_id' => $booking->id]);
    }

    #[Test]
    public function history_only_lists_archived_records_and_calculates_summary(): void
    {
        $operator = $this->operator();
        $completed = $this->booking([
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => 300,
            'completed_at' => now()->subDay(),
            'customer_name' => 'Archived Customer',
        ]);
        OperatorBooking::create([
            'booking_id' => $completed->id,
            'operator_id' => $operator->id,
            'status' => 'completed',
            'accepted_at' => now()->subDays(2),
            'completed_at' => now()->subDay(),
        ]);

        $this->booking(['status' => 'pending', 'customer_name' => 'Active Customer']);
        $this->booking(['status' => 'cancelled', 'payment_status' => 'failed', 'total_amount' => 50]);

        $response = $this->actingAs($this->admin())->get('/admin/history');

        $response->assertOk();
        $response->assertSee('Work History &amp; Archive', false);
        $response->assertSee('Archived Customer');
        $response->assertDontSee('Active Customer');

        foreach (['Reference', 'Customer', 'Service', 'Operator', 'Handled By', 'Submitted', 'Completed', 'Status', 'Govt Fee', 'Result Slip', 'Actions'] as $column) {
            $response->assertSee($column);
        }

        $response->assertSee('Government fees are paid directly on the official government portal');
        $response->assertSee('Not issued');

        $summary = $response->viewData('summary');
        $this->assertSame(2, $summary['records']);
        $this->assertSame(1, $summary['completed']);
        // The archived booking is repriced from the service pricing snapshot
        // when it is created, so the collected total is read back from it.
        $this->assertSame((float) $completed->fresh()->total_amount, $summary['collected']);
        $this->assertSame(1, $summary['operators']);
    }

    #[Test]
    public function history_search_and_filters_narrow_the_ledger(): void
    {
        $category = ServiceCategory::factory()->create();
        $service = Service::factory()->create(['category_id' => $category->id]);

        $match = $this->booking([
            'status' => 'completed',
            'service_id' => $service->id,
            'customer_name' => 'Ramesh Kumar',
            'whatsapp_number' => '9876543210',
            'tracking_code' => 'TDP-UNIQUE-1',
            'completed_at' => now()->subDays(3),
        ]);
        $other = $this->booking([
            'status' => 'completed',
            'customer_name' => 'Sita Devi',
            'tracking_code' => 'TDP-UNIQUE-2',
            'completed_at' => now()->subDays(30),
        ]);

        $this->actingAs($this->admin());

        $response = $this->get('/admin/history?q=Ramesh');
        $response->assertSee('TDP-UNIQUE-1')->assertDontSee('TDP-UNIQUE-2');

        $response = $this->get('/admin/history?service_id='.$service->id);
        $response->assertSee('TDP-UNIQUE-1')->assertDontSee($other->tracking_code);

        $response = $this->get('/admin/history?date_from='.now()->subDays(7)->toDateString());
        $response->assertSee($match->tracking_code)->assertDontSee($other->tracking_code);

        $response = $this->get('/admin/history?category_id='.$category->id);
        $response->assertSee($match->tracking_code)->assertDontSee($other->tracking_code);
    }

    #[Test]
    public function history_renders_a_clean_empty_state(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/history')
            ->assertOk()
            ->assertSee('No Completed Work Records Found');
    }

    #[Test]
    public function requests_queue_lists_active_work_and_reports_stats(): void
    {
        $operator = $this->operator();
        $unassigned = $this->booking(['status' => 'pending', 'customer_name' => 'Queue Customer']);
        $assigned = $this->booking(['status' => 'in_progress', 'customer_name' => 'Assigned Customer']);
        OperatorBooking::create([
            'booking_id' => $assigned->id,
            'operator_id' => $operator->id,
            'status' => 'in_progress',
            'accepted_at' => now(),
        ]);
        $this->booking(['status' => 'completed', 'customer_name' => 'Hidden Customer']);

        $response = $this->actingAs($this->admin())->get('/admin/requests');

        $response->assertOk();
        $response->assertSee('Incoming Requests');
        $response->assertSee('Queue Customer');
        $response->assertSee('Assigned Customer');
        $response->assertDontSee('Hidden Customer');

        $stats = $response->viewData('stats');
        $this->assertSame(1, $stats['pending']);
        $this->assertSame(1, $stats['in_progress']);
        $this->assertSame(1, $stats['unassigned']);

        $this->get('/admin/requests?assignment=unassigned')
            ->assertSee('Queue Customer')
            ->assertDontSee('Assigned Customer');

        $this->assertNotNull($unassigned);
    }

    #[Test]
    public function assigning_closes_previous_assignments_without_deleting_history(): void
    {
        $admin = $this->admin();
        $first = $this->operator(['name' => 'First Operator']);
        $second = $this->operator(['name' => 'Second Operator']);
        $booking = $this->booking(['status' => 'pending']);

        OperatorBooking::create([
            'booking_id' => $booking->id,
            'operator_id' => $first->id,
            'status' => 'accepted',
            'accepted_at' => now(),
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.requests.assign', $booking), ['operator_id' => $second->id])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('approved', $booking->fresh()->status);
        $this->assertSame('rejected', OperatorBooking::where('operator_id', $first->id)->first()->status);
        $this->assertSame('accepted', OperatorBooking::where('operator_id', $second->id)->first()->status);
        $this->assertSame(2, OperatorBooking::where('booking_id', $booking->id)->count());

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'booking.assigned',
            'booking_id' => $booking->id,
        ]);
    }

    #[Test]
    public function duplicate_active_assignment_is_rejected(): void
    {
        $operator = $this->operator();
        $booking = $this->booking(['status' => 'approved']);
        OperatorBooking::create([
            'booking_id' => $booking->id,
            'operator_id' => $operator->id,
            'status' => 'accepted',
            'accepted_at' => now(),
        ]);

        $this->actingAs($this->admin())
            ->patch(route('admin.requests.assign', $booking), ['operator_id' => $operator->id])
            ->assertSessionHasErrors('operator_id');

        $this->assertSame(1, OperatorBooking::where('booking_id', $booking->id)->count());
    }

    #[Test]
    public function archived_booking_cannot_be_reassigned(): void
    {
        $operator = $this->operator();
        $booking = $this->booking(['status' => 'completed', 'completed_at' => now()]);

        $this->actingAs($this->admin())
            ->patch(route('admin.requests.assign', $booking), ['operator_id' => $operator->id])
            ->assertSessionHasErrors('action');

        $this->assertSame(0, OperatorBooking::where('booking_id', $booking->id)->count());
    }

    #[Test]
    public function only_pending_requests_can_be_accepted(): void
    {
        $admin = $this->admin();
        $pending = $this->booking(['status' => 'pending']);
        $approved = $this->booking(['status' => 'approved']);

        $this->actingAs($admin)->patch(route('admin.requests.accept', $pending))->assertSessionHas('success');
        $this->assertSame('approved', $pending->fresh()->status);

        $this->actingAs($admin)->patch(route('admin.requests.accept', $approved))->assertSessionHasErrors('action');
    }

    #[Test]
    public function reject_requires_a_reason_and_archives_the_request(): void
    {
        $admin = $this->admin();
        $booking = $this->booking(['status' => 'pending']);

        $this->actingAs($admin)
            ->patch(route('admin.requests.reject', $booking), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->actingAs($admin)
            ->patch(route('admin.requests.reject', $booking), ['reason' => 'Duplicate application'])
            ->assertSessionHas('success');

        $this->assertSame('rejected', $booking->fresh()->status);
        $this->assertStringContainsString('Duplicate application', (string) $booking->fresh()->admin_notes);
        $this->assertDatabaseHas('audit_logs', ['action' => 'booking.rejected', 'booking_id' => $booking->id]);
    }

    #[Test]
    public function progress_requires_an_approved_request_and_syncs_assignments(): void
    {
        $admin = $this->admin();
        $operator = $this->operator();
        // Starting the work e-mails the customer, so the request must carry
        // the address the notification is sent to.
        $booking = $this->booking([
            'status' => 'approved',
            'customer_email' => 'desk.customer@example.test',
        ]);
        $assignment = OperatorBooking::create([
            'booking_id' => $booking->id,
            'operator_id' => $operator->id,
            'status' => 'accepted',
            'accepted_at' => now(),
        ]);

        $this->actingAs($admin)->patch(route('admin.requests.progress', $booking))->assertSessionHas('success');

        $this->assertSame('in_progress', $booking->fresh()->status);
        $this->assertSame('in_progress', $assignment->fresh()->status);
        $this->assertNotNull($booking->fresh()->work_started_at);
        $this->assertNotNull($booking->fresh()->estimated_completion_at);
        $this->assertDatabaseHas('notification_logs', [
            'booking_id' => $booking->id,
            'event_type' => 'booking_work_started',
            'recipient' => 'desk.customer@example.test',
            'delivery_status' => 'sent',
        ]);

        $pending = $this->booking(['status' => 'pending']);
        $this->actingAs($admin)->patch(route('admin.requests.progress', $pending))->assertSessionHasErrors('action');
    }

    #[Test]
    public function requesting_documents_marks_assignment_needs_info(): void
    {
        $admin = $this->admin();
        $operator = $this->operator();
        $booking = $this->booking(['status' => 'in_progress']);
        $assignment = OperatorBooking::create([
            'booking_id' => $booking->id,
            'operator_id' => $operator->id,
            'status' => 'in_progress',
            'accepted_at' => now(),
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.requests.documents', $booking), ['note' => 'Upload the signed affidavit'])
            ->assertSessionHas('success');

        $assignment->refresh();
        $this->assertSame('needs_info', $assignment->status);
        $this->assertSame('Upload the signed affidavit', $assignment->operator_remarks);
    }

    #[Test]
    public function completing_work_is_guarded_and_archives_assignments(): void
    {
        $admin = $this->admin();
        $operator = $this->operator();
        $booking = $this->booking(['status' => 'in_progress']);
        $assignment = OperatorBooking::create([
            'booking_id' => $booking->id,
            'operator_id' => $operator->id,
            'status' => 'in_progress',
            'accepted_at' => now(),
        ]);

        $this->actingAs($admin)->patch(route('admin.requests.complete', $booking))->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame('completed', $booking->status);
        $this->assertNotNull($booking->completed_at);
        $this->assertSame('completed', $assignment->fresh()->status);

        $this->actingAs($admin)->patch(route('admin.requests.complete', $booking))->assertSessionHasErrors('action');

        $pending = $this->booking(['status' => 'pending']);
        $this->actingAs($admin)->patch(route('admin.requests.complete', $pending))->assertSessionHasErrors('action');
    }

    #[Test]
    public function operator_verification_transitions_are_audited(): void
    {
        $admin = $this->admin();
        $pending = $this->operator(['is_approved' => false, 'is_active' => false, 'approved_at' => null]);

        $this->actingAs($admin)
            ->patch(route('admin.operators.approve', $pending), ['approval_notes' => 'Docs verified'])
            ->assertSessionHas('success');

        $pending->refresh();
        $this->assertTrue($pending->is_approved);
        $this->assertTrue($pending->is_active);
        $this->assertNotNull($pending->approved_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'operator.approved']);

        $this->actingAs($admin)->patch(route('admin.operators.toggle', $pending))->assertSessionHas('success');
        $this->assertFalse($pending->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'operator.suspended']);

        $this->actingAs($admin)->patch(route('admin.operators.toggle', $pending))->assertSessionHas('success');
        $this->assertTrue($pending->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'operator.reactivated']);
    }

    #[Test]
    public function rejecting_a_pending_operator_requires_a_reason(): void
    {
        $admin = $this->admin();
        $pending = $this->operator(['is_approved' => false, 'is_active' => false, 'approved_at' => null]);

        $this->actingAs($admin)
            ->patch(route('admin.operators.reject', $pending), ['approval_notes' => ''])
            ->assertSessionHasErrors('approval_notes');

        $this->actingAs($admin)
            ->patch(route('admin.operators.reject', $pending), ['approval_notes' => 'Incomplete documents'])
            ->assertSessionHas('success');

        $pending->refresh();
        $this->assertFalse($pending->is_approved);
        $this->assertFalse($pending->is_active);
        $this->assertNotNull($pending->approved_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'operator.rejected']);
    }

    #[Test]
    public function operator_activity_page_reports_real_workload(): void
    {
        $busy = $this->operator(['name' => 'Busy Operator']);
        $idle = $this->operator(['name' => 'Idle Operator']);

        $active = $this->booking(['status' => 'in_progress']);
        OperatorBooking::create([
            'booking_id' => $active->id,
            'operator_id' => $busy->id,
            'status' => 'in_progress',
            'accepted_at' => now(),
        ]);

        $done = $this->booking(['status' => 'completed', 'completed_at' => now()]);
        OperatorBooking::create([
            'booking_id' => $done->id,
            'operator_id' => $busy->id,
            'status' => 'completed',
            'accepted_at' => now()->subDay(),
            'completed_at' => now(),
        ]);

        $response = $this->actingAs($this->admin())->get('/admin/operator-desk');

        $response->assertOk();
        $response->assertSee('Busy Operator');
        $response->assertSee('Idle Operator');

        $operators = $response->viewData('operators');
        $row = $operators->firstWhere('id', $busy->id);
        $this->assertSame(1, $row->active_workload);
        $this->assertSame(1, $row->completed_work);
        $this->assertSame(2, $row->total_work);

        $idleRow = $operators->firstWhere('id', $idle->id);
        $this->assertSame(0, $idleRow->active_workload);
    }

    #[Test]
    public function audit_page_lists_and_filters_entries(): void
    {
        $admin = $this->admin();
        AuditLog::create([
            'actor_type' => 'admin',
            'actor_id' => $admin->id,
            'actor_name' => $admin->name,
            'action' => 'booking.accepted',
            'description' => 'Booking accepted by administrator.',
            'created_at' => now(),
        ]);
        AuditLog::create([
            'actor_type' => 'system',
            'actor_name' => 'System',
            'action' => 'booking.created',
            'description' => 'Booking created.',
            'created_at' => now()->subDays(10),
        ]);

        $response = $this->actingAs($admin)->get('/admin/audit-trail');

        $response->assertOk();
        $response->assertSee('Audit Trail');
        // The action filter always lists every known action code, so assert on row descriptions.
        $response->assertSee('Booking accepted by administrator.');
        $response->assertSee('Booking created.');

        $this->get('/admin/audit-trail?actor_type=admin')
            ->assertSee('Booking accepted by administrator.')
            ->assertDontSee('Booking created.');

        $this->get('/admin/audit-trail?date_from='.now()->subDays(2)->toDateString())
            ->assertSee('Booking accepted by administrator.')
            ->assertDontSee('Booking created.');
    }

    #[Test]
    public function audit_logs_cannot_be_updated_or_deleted(): void
    {
        $log = AuditLog::create([
            'actor_type' => 'system',
            'actor_name' => 'System',
            'action' => 'test.action',
            'description' => 'Original description.',
            'meta' => ['state' => 'original'],
            'created_at' => now(),
        ]);

        $log->update(['description' => 'Tampered.']);
        $this->assertSame('Original description.', $log->fresh()->description);

        $log->delete();
        $this->assertDatabaseHas('audit_logs', ['id' => $log->id, 'description' => 'Original description.']);
    }

    #[Test]
    public function audit_logger_redacts_secrets_and_file_contents(): void
    {
        $logger = app(AuditLogger::class);

        $log = $logger->log('test.secret', null, 'Redaction check', [
            'password' => 'plain-text',
            'access_token' => 'abc123',
            'otp' => '123456',
            'document_content' => 'raw bytes',
            'nested' => ['api_key' => 'key-123', 'safe' => 'visible'],
            'safe' => 'keep-me',
        ]);

        $this->assertNotNull($log);

        $meta = $log->fresh()->meta;
        $this->assertSame('[redacted]', $meta['password']);
        $this->assertSame('[redacted]', $meta['access_token']);
        $this->assertSame('[redacted]', $meta['otp']);
        $this->assertSame('[redacted]', $meta['document_content']);
        $this->assertSame('[redacted]', $meta['nested']['api_key']);
        $this->assertSame('visible', $meta['nested']['safe']);
        $this->assertSame('keep-me', $meta['safe']);
    }

    #[Test]
    public function booking_status_and_service_price_changes_are_audited(): void
    {
        $booking = $this->booking(['status' => 'pending']);
        $booking->update(['status' => 'approved']);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'booking.status_changed',
            'booking_id' => $booking->id,
        ]);

        $service = Service::factory()->create(['price' => 100]);
        $service->update(['price' => 150]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'service.price_changed',
            'subject_id' => $service->id,
        ]);
    }
}
