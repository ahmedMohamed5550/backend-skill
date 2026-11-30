<?php

namespace Tests\Feature\V1;

use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

/**
 * Centralized exception handling spec (references/api-standards.md,
 * Centralized Exception Handling).
 *
 * Every exception raised on an API request is classified and rendered by
 * the approved App\Exceptions\ApiExceptionHandler — wired through the
 * single render callback in bootstrap/app.php — as the one approved
 * envelope: {message, status_code, data}.
 *
 * This spec pins the envelopes the auth specs do not cover end to end:
 * the 401 (AuthenticationException, no Bearer token), the 404 (unknown
 * route), the 422 validation shape with the field-keyed errors inside
 * data, and the 500 that never leaks internals. The 429 envelope and its
 * Retry-After headers are pinned by the rate limiting tests in AuthTest,
 * PasswordResetTest, and EmailVerificationTest; the BusinessException
 * envelope is pinned end to end by the already-verified resend spec in
 * EmailVerificationTest.
 *
 * The forced 500 test deliberately throws the RuntimeException the
 * framework reports; the Log spy keeps that expected report out of the
 * suite's log output.
 */
class ExceptionHandlingTest extends TestCase
{
    /**
     * Assert the approved envelope on a JSON test response: the complete
     * {message, status_code, data} structure, the envelope's status_code
     * equal to the HTTP status, and — when a message is given — the exact
     * literal the handler must render.
     */
    protected function assertEnvelope($response, int $status, ?string $message = null): void
    {
        $response
            ->assertStatus($status)
            ->assertJsonStructure(['message', 'status_code', 'data']);

        $this->assertSame($status, $response->json('status_code'));

        if ($message !== null) {
            $this->assertSame($message, $response->json('message'));
        }
    }

    // ------------------------------------------------------------------
    // 401 — AuthenticationException (no Bearer token)
    // ------------------------------------------------------------------

    public function test_an_unauthenticated_request_returns_the_401_envelope(): void
    {
        $response = $this->getJson('/api/v1/auth/me');

        $this->assertEnvelope($response, 401, 'You are not authorized to perform this action.');
        $response->assertJsonPath('data', []);
    }

    // ------------------------------------------------------------------
    // 404 — unknown route (prepared NotFoundHttpException)
    // ------------------------------------------------------------------

    public function test_an_unknown_route_returns_the_404_envelope(): void
    {
        $response = $this->getJson('/api/v1/does-not-exist');

        $this->assertEnvelope($response, 404, 'The requested resource was not found.');
    }

    // ------------------------------------------------------------------
    // 422 — validation failures (field-keyed errors inside data)
    // ------------------------------------------------------------------

    public function test_validation_failures_return_the_422_envelope_with_field_errors(): void
    {
        $response = $this->postJson('/api/v1/auth/login', []);

        $this->assertEnvelope($response, 422, 'The provided data is invalid.');
        $response->assertJsonStructure(['data' => ['email', 'password', 'client_id', 'redirect_uri', 'code_challenge', 'code_challenge_method']]);
    }

    // ------------------------------------------------------------------
    // 500 — unexpected throwables
    // ------------------------------------------------------------------

    public function test_an_unexpected_exception_returns_the_500_envelope_without_leaking_details(): void
    {
        Log::spy();

        $this->app['router']->get('/api/v1/_exception-handling/fail', function (): void {
            throw new RuntimeException('SUPER-SECRET-INTERNAL-DETAIL-7f3a');
        });

        $response = $this->getJson('/api/v1/_exception-handling/fail');

        $this->assertEnvelope($response, 500, 'An unexpected error occurred.');

        // The internal detail must never reach the client.
        $this->assertStringNotContainsString('SUPER-SECRET-INTERNAL-DETAIL-7f3a', $response->getContent());
        $this->assertStringNotContainsString('RuntimeException', $response->getContent());
    }
}
