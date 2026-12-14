<?php

namespace Tests\Feature;

use App\Exceptions\Handler;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ExceptionHandlerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->group(function (): void {
            Route::post('/_test/validate', function (Request $request) {
                $request->validate(['name' => 'required']);
            })->name('test.validate');

            Route::get('/_test/fail', function () {
                throw new RuntimeException('secret-marker');
            });

            Route::get('/_test/throttled', function () {
                abort(429, 'Slow down.', ['Retry-After' => '90']);
            });

            Route::get('/_test/missing', function () {
                abort(404, 'Secret resource missing.');
            });
        });
    }

    /**
     * Web form validation must keep the framework's redirect-with-errors flow.
     */
    public function test_web_validation_still_redirects_with_an_error_bag(): void
    {
        $response = $this->post('/_test/validate', []);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['name']);
    }

    /**
     * API clients must still receive the framework's 422 envelope with errors.
     */
    public function test_json_validation_returns_a_422_with_the_errors_key(): void
    {
        $response = $this->postJson('/_test/validate', []);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message', 'errors' => ['name']]);
    }

    /**
     * Production API errors expose a stable envelope and never the exception
     * message or stack trace.
     */
    public function test_json_server_error_hides_internals_when_debug_is_off(): void
    {
        config(['app.debug' => false]);

        $response = $this->getJson('/_test/fail');

        $response->assertStatus(500);
        $response->assertExactJson(['error' => 'Internal server error.']);
        $response->assertDontSee('secret-marker');
    }

    /**
     * Local debugging keeps the message and a short trace visible for APIs.
     */
    public function test_json_server_error_includes_message_and_trace_when_debug_is_on(): void
    {
        config(['app.debug' => true]);

        $response = $this->getJson('/_test/fail');

        $response->assertStatus(500);
        $response->assertJsonPath('error', 'Internal server error.');
        $response->assertJsonPath('message', 'secret-marker');
        $this->assertIsArray($response->json('trace'));
    }

    /**
     * The HTML 500 page is the branded error view, not a debug screen.
     */
    public function test_html_server_error_renders_the_error_page_without_details(): void
    {
        config(['app.debug' => false]);

        $response = $this->get('/_test/fail');

        $response->assertStatus(500);
        $response->assertSee('Internal Server Error');
        $response->assertSee('Something went wrong on our end.');
        $response->assertDontSee('secret-marker');
        $response->assertDontSee('RuntimeException');
    }

    /**
     * Reporting keeps request context in the log without leaking it to users.
     */
    public function test_server_errors_are_reported_with_private_request_context(): void
    {
        config(['app.debug' => false]);
        Log::spy();

        $this->getJson('/_test/fail')->assertStatus(500);

        Log::shouldHaveReceived('error')
            ->withArgs(function (string $message, array $context): bool {
                return $message === 'secret-marker'
                    && ($context['url'] ?? null) === url('/_test/fail')
                    && ($context['method'] ?? null) === 'GET'
                    && isset($context['ip']);
            });
    }

    /**
     * JSON throttling returns the documented envelope plus the retry window.
     */
    public function test_json_throttled_response_returns_retry_after(): void
    {
        $response = $this->getJson('/_test/throttled');

        $response->assertStatus(429);
        $response->assertExactJson([
            'error' => 'Too many requests. Please try again later.',
            'retry_after' => 90,
        ]);
        $response->assertHeader('Retry-After', '90');
    }

    /**
     * Browsers get the friendly 429 page with the countdown, not a stub page.
     */
    public function test_html_throttled_response_renders_the_rate_limit_page(): void
    {
        $response = $this->get('/_test/throttled');

        $response->assertStatus(429);
        $response->assertSee('429 Too Many Requests');
        $response->assertSee('id="countdown"', false);
        $response->assertHeader('Retry-After', '90');
    }

    /**
     * Non-429 HTTP errors get the safe envelope per status, without leaking the
     * exception's own message.
     */
    public function test_json_not_found_uses_a_generic_safe_message(): void
    {
        $response = $this->getJson('/_test/missing');

        $response->assertStatus(404);
        $response->assertExactJson(['error' => 'Not found.']);
        $response->assertDontSee('Secret resource missing.');
    }

    /**
     * The application handler must be the bound contract, otherwise none of the
     * above behaviour is active.
     */
    public function test_application_handler_is_bound(): void
    {
        $handler = $this->app->make(ExceptionHandler::class);

        $this->assertInstanceOf(Handler::class, $handler);
    }
}
