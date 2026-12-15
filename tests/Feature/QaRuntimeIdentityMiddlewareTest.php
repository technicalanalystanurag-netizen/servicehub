<?php

namespace Tests\Feature;

use App\Http\Middleware\QaRuntimeIdentity;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class QaRuntimeIdentityMiddlewareTest extends TestCase
{
    #[Test]
    public function qa_runtime_identity_is_only_exposed_in_the_qa_environment(): void
    {
        $originalEnvironment = getenv('APP_ENV');
        $originalToken = getenv('E2E_RUN_TOKEN');

        try {
            putenv('APP_ENV=qa');
            putenv('E2E_RUN_TOKEN=run-token-for-test');

            $middleware = new QaRuntimeIdentity;
            $qaResponse = $middleware->handle(
                Request::create('/'),
                fn () => new Response('ok'),
            );

            $this->assertSame(
                'run-token-for-test',
                $qaResponse->headers->get(QaRuntimeIdentity::HEADER),
            );

            putenv('APP_ENV=production');
            $productionResponse = $middleware->handle(
                Request::create('/'),
                fn () => new Response('ok'),
            );

            $this->assertNull($productionResponse->headers->get(QaRuntimeIdentity::HEADER));
        } finally {
            $this->restoreEnvironmentValue('APP_ENV', $originalEnvironment);
            $this->restoreEnvironmentValue('E2E_RUN_TOKEN', $originalToken);
        }
    }

    private function restoreEnvironmentValue(string $key, string|false $value): void
    {
        if ($value === false) {
            putenv($key);

            return;
        }

        putenv("{$key}={$value}");
    }
}
