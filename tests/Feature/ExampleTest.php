<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Provider;
use App\Models\Service;
use App\Models\ServiceImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_landing_page_loads_for_guests(): void
    {
        $response = $this->get('/');

        $response->assertOk();
    }

    public function test_admin_cannot_access_customer_booking_create(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get('/bookings/create');

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('error');
    }

    public function test_customer_cannot_access_admin_routes(): void
    {
        $customer = User::factory()->create(['role' => 'user']);

        $this->actingAs($customer)->get('/admin/bookings')->assertForbidden();
    }

    public function test_customer_can_only_view_own_booking(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $otherCustomer = User::factory()->create(['role' => 'user']);
        $service = Service::create([
            'name' => 'Test Service',
            'description' => 'A test service description.',
            'price' => 100,
            'duration' => 60,
        ]);
        $booking = Booking::create([
            'user_id' => $otherCustomer->id,
            'service_id' => $service->id,
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '10:00',
            'status' => 'pending',
        ]);

        $this->actingAs($customer)->get("/bookings/{$booking->id}")->assertForbidden();
    }

    public function test_customer_booking_requires_receipt_and_sets_payment_review(): void
    {
        Storage::fake('public');

        $customer = User::factory()->create(['role' => 'user']);
        $service = Service::factory()->create([
            'name' => 'Receipt Test Service',
            'description' => 'A test service description.',
            'price' => 100,
            'cafe_service_charge' => 100,
            'cafe_charge_approved_at' => now(),
            'duration' => 60,
        ]);

        $response = $this->actingAs($customer)->post('/bookings', [
            'service_id' => $service->id,
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '10:00',
            'receipt' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect('/bookings');
        $this->assertDatabaseHas('bookings', [
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'pending',
            'payment_status' => 'pending_review',
        ]);
    }

    public function test_receipt_upload_rejects_files_over_one_mb(): void
    {
        Storage::fake('public');

        $customer = User::factory()->create(['role' => 'user']);
        $service = Service::create([
            'name' => 'Large Receipt Test Service',
            'description' => 'A test service description.',
            'price' => 100,
            'duration' => 60,
        ]);

        $this->actingAs($customer)->post('/bookings', [
            'service_id' => $service->id,
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '10:00',
            'receipt' => UploadedFile::fake()->create('large-receipt.pdf', 1025, 'application/pdf'),
        ])->assertSessionHasErrors('receipt');
    }

    public function test_admin_payment_rejection_requires_note(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);
        $service = Service::create([
            'name' => 'Reject Test Service',
            'description' => 'A test service description.',
            'price' => 100,
            'duration' => 60,
        ]);
        $booking = Booking::create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '10:00',
            'status' => 'pending',
            'payment_status' => 'pending_review',
        ]);

        $this->actingAs($admin)
            ->patch("/admin/bookings/{$booking->id}/payment", ['decision' => 'rejected'])
            ->assertSessionHasErrors('payment_review_note');
    }

    public function test_customer_can_reupload_receipt_after_rejection(): void
    {
        Storage::fake('public');

        $customer = User::factory()->create(['role' => 'user']);
        $service = Service::create([
            'name' => 'Reupload Test Service',
            'description' => 'A test service description.',
            'price' => 100,
            'duration' => 60,
        ]);
        $booking = Booking::create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '10:00',
            'status' => 'rejected',
            'payment_status' => 'rejected',
            'payment_review_note' => 'Unreadable receipt.',
        ]);

        $this->actingAs($customer)
            ->patch("/bookings/{$booking->id}/receipt", [
                'receipt' => UploadedFile::fake()->create('new-receipt.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'pending',
            'payment_status' => 'pending_review',
            'payment_review_note' => null,
        ]);
    }

    public function test_admin_can_view_users_management(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('Users Management');
    }

    public function test_admin_can_create_user_from_admin_panel(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post('/admin/users', [
                'name' => 'New Manager',
                'email' => 'manager@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
                'role' => 'admin',
            ])
            ->assertRedirect('/admin/users')
            ->assertSessionHas('success', 'User created successfully.');

        $user = User::where('email', 'manager@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('admin', $user->role);
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_admin_can_update_user_details_and_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)
            ->put("/admin/users/{$user->id}", [
                'name' => 'Updated User',
                'email' => 'updated-user@example.com',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
                'role' => 'admin',
            ])
            ->assertRedirect('/admin/users')
            ->assertSessionHas('success', 'User updated successfully.');

        $user->refresh();

        $this->assertSame('Updated User', $user->name);
        $this->assertSame('updated-user@example.com', $user->email);
        $this->assertSame('admin', $user->role);
        $this->assertTrue(Hash::check('new-password', $user->password));
    }

    public function test_regular_user_cannot_access_user_management_routes(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $target = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get('/admin/users')->assertForbidden();
        $this->actingAs($user)->get('/admin/users/create')->assertForbidden();
        $this->actingAs($user)->post('/admin/users', [])->assertForbidden();
        $this->actingAs($user)->get("/admin/users/{$target->id}/edit")->assertForbidden();
        $this->actingAs($user)->put("/admin/users/{$target->id}", [])->assertForbidden();
        $this->actingAs($user)->delete("/admin/users/{$target->id}")->assertForbidden();
    }

    public function test_admin_can_create_update_and_delete_provider(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post('/admin/providers', [
                'name' => 'Provider One',
                'email' => 'provider-one@example.com',
                'phone' => '0123456789',
                'specialization' => 'Plumbing Repair',
                'description' => 'Reliable plumbing provider.',
                'status' => 'available',
                'password' => 'password',
                'password_confirmation' => 'password',
                'profile_image' => new UploadedFile(public_path('images/services/plumbing.jpg'), 'provider.jpg', 'image/jpeg', null, true),
            ])
            ->assertRedirect('/admin/providers')
            ->assertSessionHas('success', 'Provider created successfully.');

        $provider = Provider::where('email', 'provider-one@example.com')->first();

        $this->assertNotNull($provider);
        $this->assertNotNull($provider->profile_image);
        Storage::disk('public')->assertExists($provider->profile_image);

        $oldImage = $provider->profile_image;

        $this->actingAs($admin)
            ->put("/admin/providers/{$provider->id}", [
                'name' => 'Provider One Updated',
                'email' => 'provider-one-updated@example.com',
                'phone' => '0123456790',
                'specialization' => 'Electrical Inspection',
                'description' => 'Updated provider.',
                'status' => 'busy',
                'profile_image' => new UploadedFile(public_path('images/services/electrical.jpg'), 'provider-new.jpg', 'image/jpeg', null, true),
            ])
            ->assertRedirect('/admin/providers')
            ->assertSessionHas('success', 'Provider updated successfully.');

        $provider->refresh();

        $this->assertSame('busy', $provider->status);
        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertExists($provider->profile_image);

        $this->actingAs($admin)
            ->delete("/admin/providers/{$provider->id}")
            ->assertRedirect('/admin/providers')
            ->assertSessionHas('success', 'Provider deleted successfully.');

        $this->assertDatabaseMissing('providers', ['id' => $provider->id]);
        Storage::disk('public')->assertMissing($provider->profile_image);
    }

    public function test_provider_with_assigned_service_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $provider = Provider::create([
            'name' => 'Protected Provider',
            'email' => 'protected-provider@example.com',
            'phone' => '0123456789',
            'specialization' => 'House Cleaning',
            'status' => 'available',
            'password' => Hash::make('password'),
        ]);

        Service::create([
            'provider_id' => $provider->id,
            'name' => 'Protected Service',
            'description' => 'A test service description.',
            'price' => 100,
            'duration' => 60,
        ]);

        $this->actingAs($admin)
            ->delete("/admin/providers/{$provider->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('providers', ['id' => $provider->id]);
    }

    public function test_booking_stores_provider_from_selected_service(): void
    {
        Storage::fake('public');

        $customer = User::factory()->create(['role' => 'user']);
        $provider = Provider::create([
            'name' => 'Booking Provider',
            'email' => 'booking-provider@example.com',
            'phone' => '0123456789',
            'specialization' => 'Air Conditioner Service',
            'status' => 'available',
            'password' => Hash::make('password'),
        ]);
        $service = Service::factory()->create([
            'provider_id' => $provider->id,
            'name' => 'Provider Booking Service',
            'description' => 'A test service description.',
            'price' => 100,
            'cafe_service_charge' => 100,
            'cafe_charge_approved_at' => now(),
            'duration' => 60,
        ]);

        $this->actingAs($customer)->post('/bookings', [
            'service_id' => $service->id,
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '10:00',
            'receipt' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
        ])->assertRedirect('/bookings');

        $this->assertDatabaseHas('bookings', [
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'provider_id' => $provider->id,
        ]);
    }

    public function test_provider_can_login_to_portal(): void
    {
        $provider = Provider::create([
            'name' => 'Portal Provider',
            'email' => 'portal-provider@example.com',
            'phone' => '0123456789',
            'specialization' => 'Appliance Repair',
            'status' => 'available',
            'password' => Hash::make('password'),
        ]);

        $this->post('/provider/login', [
            'email' => $provider->email,
            'password' => 'password',
        ])->assertRedirect('/provider/dashboard');

        $this->assertAuthenticatedAs($provider, 'provider');
    }

    public function test_provider_submits_proof_and_admin_approves_completion(): void
    {
        Storage::fake('public');
        Storage::fake('documents_encrypted');

        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);
        $provider = Provider::create([
            'name' => 'Workflow Provider',
            'email' => 'workflow-provider@example.com',
            'phone' => '0123456789',
            'specialization' => 'Electrical Inspection',
            'status' => 'available',
            'password' => Hash::make('password'),
        ]);
        $service = Service::create([
            'provider_id' => $provider->id,
            'name' => 'Workflow Service',
            'description' => 'A test service description.',
            'price' => 150,
            'duration' => 90,
        ]);
        $booking = Booking::create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'provider_id' => $provider->id,
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '10:00',
            'status' => 'approved',
            'receipt_path' => 'receipts/workflow.pdf',
            'payment_status' => 'approved',
        ]);

        $this->actingAs($provider, 'provider')
            ->patch("/provider/bookings/{$booking->id}/accept", [
                'provider_note' => 'I can take this job.',
            ])
            ->assertSessionHas('success', 'Booking accepted successfully.');

        $booking->refresh();
        $this->assertSame('approved', $booking->status);
        $this->assertNotNull($booking->provider_responded_at);

        $this->actingAs($provider, 'provider')
            ->patch("/provider/bookings/{$booking->id}/status", [
                'status' => 'in_progress',
                'provider_note' => 'Work started.',
            ])
            ->assertSessionHas('success', 'Booking status updated successfully.');

        $this->actingAs($provider, 'provider')
            ->patch("/provider/bookings/{$booking->id}/status", [
                'status' => 'completed',
                'provider_note' => 'Work completed.',
                'proof_image' => UploadedFile::fake()->create('proof.jpg', 100, 'image/jpeg'),
            ])
            ->assertSessionHas('success', 'Proof submitted for admin review.');

        $booking->refresh();
        $this->assertSame('completion_review', $booking->status);
        $this->assertSame('pending', $booking->proof_status);
        $this->assertSame('Work completed.', $booking->provider_note);
        $this->assertNull($booking->completed_at);
        $this->assertNotNull($booking->proof_submitted_at);
        $this->assertNotNull($booking->proof_image);
        Storage::disk('documents_encrypted')->assertExists($booking->proof_image);
        Storage::disk('public')->assertMissing($booking->proof_image);

        $this->actingAs($admin)
            ->patch("/admin/bookings/{$booking->id}/proof", ['decision' => 'approved'])
            ->assertSessionHas('success', 'Proof approved and booking marked completed.');

        $booking->refresh();
        $this->assertSame('completed', $booking->status);
        $this->assertSame('approved', $booking->proof_status);
        $this->assertNotNull($booking->proof_reviewed_at);
        $this->assertNotNull($booking->completed_at);
    }

    public function test_admin_can_send_proof_back_and_provider_can_resubmit(): void
    {
        Storage::fake('public');
        Storage::fake('documents_encrypted');

        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);
        $provider = Provider::create([
            'name' => 'Resubmit Provider',
            'email' => 'resubmit-provider@example.com',
            'phone' => '0123456789',
            'specialization' => 'Appliance Repair',
            'status' => 'available',
            'password' => Hash::make('password'),
        ]);
        $service = Service::create([
            'provider_id' => $provider->id,
            'name' => 'Resubmit Service',
            'description' => 'A test service description.',
            'price' => 120,
            'duration' => 60,
        ]);
        $booking = Booking::create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'provider_id' => $provider->id,
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '10:00',
            'status' => 'completion_review',
            'receipt_path' => 'receipts/resubmit.pdf',
            'payment_status' => 'approved',
            'provider_responded_at' => now(),
            'proof_image' => 'proof-of-work/old-proof.jpg',
            'proof_status' => 'pending',
            'proof_submitted_at' => now(),
        ]);
        Storage::disk('public')->put($booking->proof_image, 'old proof');

        $this->actingAs($admin)
            ->patch("/admin/bookings/{$booking->id}/proof", [
                'decision' => 'rejected',
                'proof_review_note' => 'Please upload a clearer before and after photo.',
            ])
            ->assertSessionHas('success', 'Proof sent back to provider for resubmission.');

        $booking->refresh();
        $this->assertSame('in_progress', $booking->status);
        $this->assertSame('rejected', $booking->proof_status);
        $this->assertSame('Please upload a clearer before and after photo.', $booking->proof_review_note);

        $this->actingAs($provider, 'provider')
            ->patch("/provider/bookings/{$booking->id}/status", [
                'status' => 'completed',
                'provider_note' => 'New proof uploaded.',
                'proof_image' => UploadedFile::fake()->create('new-proof.jpg', 100, 'image/jpeg'),
            ])
            ->assertSessionHas('success', 'Proof submitted for admin review.');

        $booking->refresh();
        $this->assertSame('completion_review', $booking->status);
        $this->assertSame('pending', $booking->proof_status);
        $this->assertNull($booking->proof_review_note);
        $this->assertNotSame('proof-of-work/old-proof.jpg', $booking->proof_image);
        Storage::disk('public')->assertMissing('proof-of-work/old-proof.jpg');
        Storage::disk('documents_encrypted')->assertExists($booking->proof_image);
        Storage::disk('public')->assertMissing($booking->proof_image);
    }

    public function test_provider_actions_are_locked_until_admin_approves_payment(): void
    {
        Storage::fake('public');

        $customer = User::factory()->create(['role' => 'user']);
        $provider = Provider::create([
            'name' => 'Locked Provider',
            'email' => 'locked-provider@example.com',
            'phone' => '0123456789',
            'specialization' => 'Plumbing Repair',
            'status' => 'available',
            'password' => Hash::make('password'),
        ]);
        $service = Service::create([
            'provider_id' => $provider->id,
            'name' => 'Locked Service',
            'description' => 'A test service description.',
            'price' => 100,
            'duration' => 60,
        ]);
        $booking = Booking::create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'provider_id' => $provider->id,
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '10:00',
            'status' => 'pending',
            'receipt_path' => 'receipts/locked.pdf',
            'payment_status' => 'pending_review',
        ]);

        $this->actingAs($provider, 'provider')
            ->get("/provider/bookings/{$booking->id}")
            ->assertOk()
            ->assertSee('Waiting for Admin Payment Approval');

        $this->actingAs($provider, 'provider')
            ->patch("/provider/bookings/{$booking->id}/accept", [
                'provider_note' => 'Trying early.',
            ])
            ->assertSessionHas('error', 'Payment must be approved by admin before you can accept this booking.');

        $this->actingAs($provider, 'provider')
            ->patch("/provider/bookings/{$booking->id}/status", [
                'status' => 'in_progress',
            ])
            ->assertSessionHas('error', 'Payment must be approved by admin before you can update this job.');

        $booking->refresh();
        $this->assertSame('pending', $booking->status);
        $this->assertNull($booking->provider_responded_at);
    }

    public function test_provider_cannot_view_another_providers_booking(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $ownerProvider = Provider::create([
            'name' => 'Owner Provider',
            'email' => 'owner-provider@example.com',
            'phone' => '0123456789',
            'specialization' => 'House Cleaning',
            'status' => 'available',
            'password' => Hash::make('password'),
        ]);
        $otherProvider = Provider::create([
            'name' => 'Other Provider',
            'email' => 'other-provider@example.com',
            'phone' => '0123456790',
            'specialization' => 'Plumbing Repair',
            'status' => 'available',
            'password' => Hash::make('password'),
        ]);
        $service = Service::create([
            'provider_id' => $ownerProvider->id,
            'name' => 'Private Provider Service',
            'description' => 'A test service description.',
            'price' => 100,
            'duration' => 60,
        ]);
        $booking = Booking::create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'provider_id' => $ownerProvider->id,
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '10:00',
            'status' => 'pending',
            'receipt_path' => 'receipts/private.pdf',
            'payment_status' => 'approved',
        ]);

        $this->actingAs($otherProvider, 'provider')
            ->get("/provider/bookings/{$booking->id}")
            ->assertForbidden();
    }

    public function test_inactive_provider_is_redirected_out_of_portal(): void
    {
        $provider = Provider::create([
            'name' => 'Inactive Provider',
            'email' => 'inactive-provider@example.com',
            'phone' => '0123456789',
            'specialization' => 'Furniture Assembly',
            'status' => 'inactive',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($provider, 'provider')
            ->get('/provider/dashboard')
            ->assertRedirect('/provider/login')
            ->assertSessionHas('error', 'Provider account is inactive.');

        $this->assertGuest('provider');
    }

    public function test_admin_cannot_delete_self(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->delete("/admin/users/{$admin->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_cannot_remove_last_admin_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->put("/admin/users/{$admin->id}", [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'user',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'admin',
        ]);
    }

    public function test_admin_service_delete_form_uses_delete_method_spoofing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $service = Service::create([
            'name' => 'Delete Form Service',
            'description' => 'A test service description.',
            'slug' => 'delete-form-service',
            'price' => 100,
            'duration' => 60,
        ]);

        $this->actingAs($admin)
            ->get('/admin/services')
            ->assertOk()
            ->assertSee(route('admin.services.destroy', $service), false)
            ->assertSee('name="_method"', false)
            ->assertSee('value="DELETE"', false);
    }

    public function test_admin_can_delete_service_with_method_spoofed_post(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $service = Service::create([
            'name' => 'Delete Service',
            'description' => 'A test service description.',
            'slug' => 'delete-service',
            'price' => 100,
            'duration' => 60,
        ]);
        $image = ServiceImage::create([
            'service_id' => $service->id,
            'image_path' => 'services/delete-service.jpg',
            'sort_order' => 0,
        ]);
        Storage::disk('public')->put($image->image_path, 'fake image');

        $this->actingAs($admin)
            ->post("/admin/services/{$service->slug}", ['_method' => 'DELETE'])
            ->assertRedirect('/admin/services')
            ->assertSessionHas('success', 'Service deleted successfully.');

        $this->assertDatabaseMissing('services', ['id' => $service->id]);
        $this->assertDatabaseMissing('service_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing($image->image_path);
    }

    public function test_admin_can_delete_service_image_with_method_spoofed_post(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $service = Service::create([
            'name' => 'Image Delete Service',
            'description' => 'A test service description.',
            'slug' => 'image-delete-service',
            'price' => 100,
            'duration' => 60,
        ]);
        $image = ServiceImage::create([
            'service_id' => $service->id,
            'image_path' => 'services/delete-image.jpg',
            'sort_order' => 0,
        ]);
        Storage::disk('public')->put($image->image_path, 'fake image');

        $this->actingAs($admin)
            ->post("/admin/services/{$service->slug}/images/{$image->id}", ['_method' => 'DELETE'])
            ->assertRedirect()
            ->assertSessionHas('success', 'Service image deleted.');

        $this->assertDatabaseMissing('service_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing($image->image_path);
    }

    public function test_admin_can_delete_booking_with_method_spoofed_post(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);
        $service = Service::create([
            'name' => 'Booking Delete Service',
            'description' => 'A test service description.',
            'price' => 100,
            'duration' => 60,
        ]);
        $booking = Booking::create([
            'user_id' => $customer->id,
            'service_id' => $service->id,
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '10:00',
            'status' => 'pending',
            'receipt_path' => 'receipts/delete-booking.pdf',
            'payment_status' => 'pending_review',
        ]);
        Storage::disk('public')->put($booking->receipt_path, 'fake receipt');

        $this->actingAs($admin)
            ->post("/admin/bookings/{$booking->id}", ['_method' => 'DELETE'])
            ->assertRedirect('/admin/bookings')
            ->assertSessionHas('success', 'Booking deleted successfully.');

        $this->assertDatabaseMissing('bookings', ['id' => $booking->id]);
        Storage::disk('public')->assertMissing($booking->receipt_path);
    }

    public function test_admin_can_delete_customer_with_method_spoofed_post(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)
            ->post("/admin/users/{$customer->id}", ['_method' => 'DELETE'])
            ->assertRedirect('/admin/users')
            ->assertSessionHas('success', 'User deleted successfully.');

        $this->assertDatabaseMissing('users', ['id' => $customer->id]);
    }

    public function test_authenticated_user_can_upload_profile_photo(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->patch('/profile/photo', [
                'profile_photo' => UploadedFile::fake()->create('avatar.jpg', 100, 'image/jpeg'),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $user->refresh();

        $this->assertNotNull($user->profile_photo_path);
        Storage::disk('public')->assertExists($user->profile_photo_path);
    }

    public function test_profile_photo_rejects_invalid_or_large_files(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->patch('/profile/photo', [
                'profile_photo' => UploadedFile::fake()->create('avatar.gif', 100, 'image/gif'),
            ])
            ->assertSessionHasErrors('profile_photo');

        $this->actingAs($user)
            ->patch('/profile/photo', [
                'profile_photo' => UploadedFile::fake()->create('large-avatar.jpg', 2049, 'image/jpeg'),
            ])
            ->assertSessionHasErrors('profile_photo');
    }

    public function test_authenticated_user_can_remove_profile_photo(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => 'user']);
        $path = UploadedFile::fake()
            ->create('avatar.jpg', 100, 'image/jpeg')
            ->store('profile-photos', 'public');

        $user->forceFill(['profile_photo_path' => $path])->save();

        $this->actingAs($user)
            ->delete('/profile/photo')
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $user->refresh();

        $this->assertNull($user->profile_photo_path);
        Storage::disk('public')->assertMissing($path);
    }
}
