<?php

use App\Exceptions\ApiExceptionHandler;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api1.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        $middleware->api(append: [
            SetLocale::class,
        ]);

        // Baseline rate limiting (references/api-standards.md, Rate
        // Limiting): every /api/v1 route is throttled by the named `api`
        // limiter defined in AppServiceProvider::boot() — per authenticated
        // user id, or per IP for guests.
        $middleware->throttleApi();

        // Laravel's default middleware priority places the AuthenticatesRequests
        // contract (implemented by the auth middleware) before ThrottleRequests,
        // so the auth middleware rejects unauthenticated requests with 401
        // before the `api` baseline limiter ever counts them — leaving
        // protected /api/v1 routes unthrottled for guests. Moving an entry
        // that the default list already contains (ThrottleRequests) cannot be
        // done with relative prepend/append calls — they are skipped when the
        // middleware is already listed — so the full default order is replaced
        // with the two throttle middlewares moved above the auth contract.
        // The default guard is the Passport `api` guard (config/auth.php), so
        // the limiter still keys per authenticated user id. Approved limits
        // stay unchanged.
        $middleware->priority([
            // Localization must resolve before any middleware that can
            // terminate the request with an envelope message (auth 401,
            // throttled 429): the priority list sorts every listed
            // middleware ahead of the unlisted ones, so SetLocale — which
            // only rides along in the api group — has to be first, or the
            // auth and throttle middlewares would answer before the
            // request's locale is applied.
            SetLocale::class,
            \Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests::class,
            \Illuminate\Cookie\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \Illuminate\Routing\Middleware\ThrottleRequests::class,
            \Illuminate\Routing\Middleware\ThrottleRequestsWithRedis::class,
            \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            \Illuminate\Contracts\Session\Middleware\AuthenticatesSessions::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \Illuminate\Auth\Middleware\Authorize::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // The throttled /oauth/token endpoint lives outside the api/v1
        // prefix; its exceptions (most importantly the 429 rate-limit
        // response) must render as JSON for API clients exactly like the
        // api/v1 responses do, instead of Laravel's HTML error page.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) =>
                $request->is('api/*') || $request->is('oauth/*') || $request->expectsJson()
        );

        // Centralized exception rendering (references/api-standards.md,
        // Centralized Exception Handling): every exception raised on an
        // API or OAuth request is classified and rendered as the one
        // approved envelope by the approved ApiExceptionHandler
        // (app/Exceptions/ApiExceptionHandler.php) — validation,
        // authentication, authorization (Spatie and the framework's
        // prepared AuthorizationException), invalid signed links,
        // BusinessException business failures, HTTP exceptions (keeping
        // the throttle headers), and unexpected throwables. Controllers
        // never wrap actions in try/catch and Services never return HTTP
        // responses — exceptions simply propagate here. The closure
        // resolves the handler from the container so the handler class
        // stays container-managed; returning null keeps Laravel's default
        // rendering for a non-API request.
        $exceptions->render(function (Throwable $exception, Request $request) {
            return app(ApiExceptionHandler::class)->render($exception, $request);
        });
    })
    ->create();
