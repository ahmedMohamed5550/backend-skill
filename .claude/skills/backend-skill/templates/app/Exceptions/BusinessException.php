<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A business rule failure raised by a Service.
 *
 * Services signal that an operation was understood but rejected by a
 * business rule by throwing this exception with a user-facing message.
 * The central ApiExceptionHandler renders it as the approved envelope —
 * {message, status_code, data: []} — with the configured HTTP status
 * (references/api-standards.md, Centralized Exception Handling).
 *
 * The message follows the project's message convention
 * (references/localization.md): an English literal in the default
 * project; in a project with explicitly requested additional languages,
 * a translation-key call (a messages.* key through the `__()` helper)
 * backed by the generated lang files. Never carry internal details
 * (SQL, class names, file paths, stack traces) in the message — it is
 * returned to API clients exactly as given.
 */
class BusinessException extends RuntimeException
{
    /**
     * @param  string  $message  The user-facing failure message.
     * @param  int  $statusCode  The HTTP status the central handler renders
     *                           (422 by default: the request was
     *                           well-formed but the business rule rejected
     *                           it).
     */
    public function __construct(
        string $message,
        protected readonly int $statusCode = 422,
    ) {
        parent::__construct($message);
    }

    /**
     * The HTTP status the central exception handler renders.
     */
    public function statusCode(): int
    {
        return $this->statusCode;
    }
}
