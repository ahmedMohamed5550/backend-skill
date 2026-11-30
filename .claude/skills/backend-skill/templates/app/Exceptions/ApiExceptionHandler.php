<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * The central API exception handler (references/api-standards.md,
 * Centralized Exception Handling).
 *
 * bootstrap/app.php wires a single render callback to this handler. Every
 * exception raised on an API or OAuth request is classified here and
 * rendered as the one approved envelope — {message, status_code, data} —
 * with exactly these three fields and no others. Controllers therefore
 * never wrap actions in try/catch and Services never return HTTP
 * responses: exceptions simply propagate to this handler.
 *
 * Laravel prepares some exceptions BEFORE render callbacks run (see
 * Handler::render() → prepareException()): ModelNotFoundException arrives
 * as a 404 NotFoundHttpException and the native AuthorizationException as
 * a 403 AccessDeniedHttpException — both are covered by the
 * HttpExceptionInterface branch below. AuthenticationException and
 * Spatie's UnauthorizedException arrive unconverted and have their own
 * branches.
 *
 * Envelope messages follow the project's message convention
 * (references/localization.md): English literals in the default project;
 * in a project with explicitly requested additional languages, they
 * become translation-key calls (the messages.* keys through the `__()`
 * helper) backed by the generated lang files.
 *
 * Returning null keeps Laravel's default rendering for requests outside
 * the API and OAuth surfaces (there are none in an API-only project, but
 * the guard keeps the handler safe if a web route is ever added).
 */
class ApiExceptionHandler
{
    /**
     * Render an exception as the approved envelope, or null to let
     * Laravel's default rendering handle a non-API request.
     */
    public function render(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! ($request->is('api/*') || $request->is('oauth/*') || $request->expectsJson())) {
            return null;
        }

        // Ordered most-specific first: InvalidSignatureException extends
        // HttpException, so it must be matched before the generic
        // HttpExceptionInterface branch.
        return match (true) {
            $exception instanceof ValidationException => $this->validationResponse($exception),
            $exception instanceof BusinessException => $this->errorResponse(
                $exception->getMessage(),
                $exception->statusCode(),
            ),
            $exception instanceof AuthenticationException => $this->errorResponse(
                'You are not authorized to perform this action.',
                401,
            ),
            $exception instanceof UnauthorizedException => $this->errorResponse(
                'You are not authorized to perform this action.',
                403,
            ),
            $exception instanceof InvalidSignatureException => $this->errorResponse(
                'This verification link is invalid or has expired.',
                403,
            ),
            $exception instanceof HttpExceptionInterface => $this->httpResponse($exception),
            default => $this->errorResponse('An unexpected error occurred.', 500),
        };
    }

    /**
     * A validation failure (Form Request rules or a Service's explicit
     * ValidationException): the validation message and the field-keyed
     * errors inside `data`.
     */
    protected function validationResponse(ValidationException $exception): JsonResponse
    {
        return response()->json([
            'message' => 'The provided data is invalid.',
            'status_code' => $exception->status,
            'data' => $exception->errors(),
        ], $exception->status);
    }

    /**
     * An HTTP exception (abort(), the throttle middleware's 429, the
     * native broker throttle, a prepared ModelNotFoundException 404, the
     * prepared AuthorizationException 403, ...): its status code with a
     * status-mapped message, keeping the exception's headers (the
     * Retry-After / X-RateLimit-* throttle headers must reach the client —
     * references/api-standards.md, Rate Limiting).
     *
     * The message is chosen by status, never from the exception, for the
     * statuses the framework attaches its own internals to — a prepared
     * ModelNotFoundException 404 carries "No query results for model
     * [...]" and a prepared AuthorizationException 403 carries the native
     * English "This action is unauthorized."; neither internal string may
     * reach the client.
     */
    protected function httpResponse(HttpExceptionInterface $exception): JsonResponse
    {
        $statusCode = $exception->getStatusCode();

        $message = match ($statusCode) {
            401, 403 => 'You are not authorized to perform this action.',
            404 => 'The requested resource was not found.',
            429 => 'Too many attempts. Please try again later.',
            default => $exception->getMessage() ?: 'An unexpected error occurred.',
        };

        return response()->json([
            'message' => $message,
            'status_code' => $statusCode,
            'data' => [],
        ], $statusCode)->withHeaders($exception->getHeaders());
    }

    /**
     * The approved envelope for a handled exception with its own message.
     */
    protected function errorResponse(string $message, int $statusCode): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'status_code' => $statusCode,
            'data' => [],
        ], $statusCode);
    }
}
