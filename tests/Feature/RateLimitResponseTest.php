<?php

namespace Tests\Feature;

use App\Http\Middleware\RateLimitPublicEndpoints;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class RateLimitResponseTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A throttled public form must render the friendly 429 page, never a 500.
     */
    public function test_throttled_application_post_renders_the_rate_limit_page(): void
    {
        $user = User::factory()->create();
        $service = Service::factory()->create(['is_active' => true]);
        $endpoint = '/services/'.$service->slug.'/apply';

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->actingAs($user)->post($endpoint, ['customer_name' => ''])->assertRedirect();
        }

        $response = $this->actingAs($user)->post($endpoint, ['customer_name' => '']);

        $response->assertStatus(429);
        $response->assertSee('429 Too Many Requests');
        $response->assertSee('You have made too many requests. Please wait before trying again.');
        $response->assertSee('Please wait before trying again.');
        $response->assertSee('id="countdown"', false);
        $response->assertHeader('Retry-After');
    }

    public function test_rate_limit_page_without_retry_after_header_still_renders(): void
    {
        $response = $this->view('errors.429', ['retryAfter' => 0]);

        $response->assertSee('429 Too Many Requests');
        $response->assertDontSee('id="countdown"', false);
    }

    /**
     * Mistyping a form must not burn the hourly public quota; only accepted
     * submissions count.
     */
    public function test_validation_failures_do_not_consume_the_public_quota(): void
    {
        $this->app['env'] = 'local';

        $middleware = new RateLimitPublicEndpoints;
        $route = new Route('POST', '/services/{service}/apply', []);
        $route->name('services.apply.store');

        $send = function (bool $withErrors) use ($middleware, $route): int {
            $request = Request::create('/services/demo/apply', 'POST');
            $request->setRouteResolver(fn () => $route);
            // A real browser sends a brand-new session each time; reuse would keep
            // the flashed error bag alive and mask the accounting bug.
            $request->setLaravelSession(new Store('rate-limit-test', new ArraySessionHandler(120)));

            $response = $middleware->handle($request, function (Request $request) use ($withErrors) {
                if ($withErrors) {
                    $bag = new ViewErrorBag;
                    $bag->put('default', new MessageBag(['customer_name' => ['The name field is required.']]));
                    $request->session()->flash('errors', $bag);

                    return redirect()->back();
                }

                return redirect()->route('home');
            });

            return $response->getStatusCode();
        };

        foreach (range(1, 8) as $attempt) {
            $this->assertSame(302, $send(withErrors: true), 'Rejected attempt '.$attempt.' must not be throttled.');
        }

        foreach (range(1, 5) as $attempt) {
            $this->assertSame(302, $send(withErrors: false), 'Accepted application '.$attempt.' should pass.');
        }

        $this->assertSame(429, $send(withErrors: false), 'The sixth accepted application must be throttled.');
    }

    /**
     * Brute-force protection must keep counting failed login attempts.
     */
    public function test_failed_logins_still_consume_the_auth_quota(): void
    {
        $this->app['env'] = 'local';

        $middleware = new RateLimitPublicEndpoints;
        $route = new Route('POST', '/login', []);
        $route->name('login');

        $send = function () use ($middleware, $route): int {
            $request = Request::create('/login', 'POST');
            $request->setRouteResolver(fn () => $route);
            $request->setLaravelSession(new Store('rate-limit-auth-test', new ArraySessionHandler(120)));

            $response = $middleware->handle($request, function (Request $request) {
                $bag = new ViewErrorBag;
                $bag->put('default', new MessageBag(['email' => ['These credentials do not match our records.']]));
                $request->session()->flash('errors', $bag);

                return redirect()->back();
            });

            return $response->getStatusCode();
        };

        foreach (range(1, 5) as $attempt) {
            $this->assertSame(302, $send(), 'Failed login '.$attempt.' is counted but allowed.');
        }

        $this->assertSame(429, $send(), 'The sixth failed login must be throttled.');
    }
}
