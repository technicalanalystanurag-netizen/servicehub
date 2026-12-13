<?php

namespace Tests\Feature;

use App\Models\MailSetting;
use App\Models\User;
use App\Services\MailConfigurator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MailSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function setting(array $attributes = []): MailSetting
    {
        return MailSetting::create(array_merge([
            'mailer' => 'smtp',
            'host' => 'sandbox.smtp.mailtrap.io',
            'port' => 2525,
            'username' => 'a1b2c3d4e5f607',
            'password' => 'super-secret-token',
            'encryption' => 'tls',
            'from_address' => 'no-reply@example.test',
            'from_name' => 'Digital Cafe',
            'activeyn' => true,
        ], $attributes));
    }

    #[Test]
    public function guest_is_redirected_from_mail_settings(): void
    {
        $this->get('/admin/mail-settings')->assertRedirect('/login');
        $this->post('/admin/mail-settings/test', ['test_email' => 'inbox@example.test'])
            ->assertRedirect('/login');
    }

    #[Test]
    public function non_admin_cannot_access_mail_settings(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get('/admin/mail-settings')->assertForbidden();
    }

    #[Test]
    public function admin_can_save_smtp_settings_with_non_email_username(): void
    {
        // Regression: Mailtrap SMTP usernames are hex tokens, not email addresses.
        $this->actingAs($this->admin())
            ->post('/admin/mail-settings', [
                'host' => 'sandbox.smtp.mailtrap.io',
                'port' => 2525,
                'username' => 'a1b2c3d4e5f607',
                'password' => 'super-secret-token',
                'encryption' => 'tls',
                'from_address' => 'no-reply@example.test',
                'from_name' => 'Digital Cafe',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $setting = MailSetting::query()->latest('id')->first();

        $this->assertNotNull($setting);
        $this->assertSame('a1b2c3d4e5f607', $setting->username);
        $this->assertSame('sandbox.smtp.mailtrap.io', $setting->host);
        $this->assertTrue($setting->activeyn);

        // The encrypted cast must decrypt back to the original secret for the mailer.
        $this->assertSame('super-secret-token', $setting->password);

        // Password must never be stored as plaintext at rest.
        $raw = DB::table('mail_settings')->where('id', $setting->id)->value('password');
        $this->assertNotSame('super-secret-token', $raw);
    }

    #[Test]
    public function saving_without_password_keeps_the_existing_secret(): void
    {
        $existing = $this->setting();

        $this->actingAs($this->admin())
            ->post('/admin/mail-settings', [
                'host' => 'sandbox.smtp.mailtrap.io',
                'port' => 587,
                'username' => 'updated-username',
                'password' => '',
                'encryption' => 'tls',
                'from_address' => 'no-reply@example.test',
                'from_name' => 'Digital Cafe',
            ])
            ->assertSessionHasNoErrors();

        $existing->refresh();

        $this->assertSame('updated-username', $existing->username);
        $this->assertSame(587, $existing->port);
        $this->assertSame('super-secret-token', $existing->password);
        $this->assertSame(1, MailSetting::query()->count());
    }

    #[Test]
    public function first_time_setup_requires_a_password(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/mail-settings', [
                'host' => 'sandbox.smtp.mailtrap.io',
                'port' => 587,
                'username' => 'a1b2c3d4e5f607',
                'password' => '',
            ])
            ->assertSessionHasErrors('password');

        $this->assertSame(0, MailSetting::query()->count());
    }

    #[Test]
    public function settings_page_never_renders_the_stored_password(): void
    {
        $this->setting(['password' => 'do-not-echo-this-token']);

        $response = $this->actingAs($this->admin())->get('/admin/mail-settings');

        $response->assertOk();
        $response->assertDontSee('do-not-echo-this-token');
        $response->assertSee('sandbox.smtp.mailtrap.io');
    }

    #[Test]
    public function test_delivery_requires_saved_settings(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/mail-settings/test', ['test_email' => 'inbox@example.test'])
            ->assertSessionHasErrors('test_email');
    }

    #[Test]
    public function test_delivery_failure_is_reported_without_crashing(): void
    {
        // A closed local port keeps the SMTP attempt fast and offline.
        $this->setting([
            'host' => '127.0.0.1',
            'port' => 1,
            'encryption' => null,
        ]);

        $this->actingAs($this->admin())
            ->post('/admin/mail-settings/test', ['test_email' => 'inbox@example.test'])
            ->assertSessionHasErrors('test_email');

        $this->assertSame('127.0.0.1', Config::get('mail.mailers.dynamic_smtp.host'));
    }

    #[Test]
    public function configurator_applies_active_settings_to_a_dedicated_mailer(): void
    {
        $this->setting();

        $defaultMailer = Config::get('mail.default');
        $from = MailConfigurator::apply();

        $this->assertIsArray($from);
        $this->assertSame('no-reply@example.test', $from['from_address']);
        $this->assertSame('Digital Cafe', $from['from_name']);
        $this->assertSame('sandbox.smtp.mailtrap.io', Config::get('mail.mailers.dynamic_smtp.host'));
        $this->assertSame(2525, Config::get('mail.mailers.dynamic_smtp.port'));
        $this->assertSame('a1b2c3d4e5f607', Config::get('mail.mailers.dynamic_smtp.username'));
        $this->assertSame('super-secret-token', Config::get('mail.mailers.dynamic_smtp.password'));

        // The application's default mailer must stay untouched.
        $this->assertSame($defaultMailer, Config::get('mail.default'));
        $this->assertSame('dynamic_smtp', MailConfigurator::mailerName());
    }

    #[Test]
    public function configurator_returns_null_when_no_active_setting_exists(): void
    {
        $this->setting(['activeyn' => false]);

        $this->assertNull(MailConfigurator::apply());
        $this->assertNull(Config::get('mail.mailers.dynamic_smtp'));
    }
}
