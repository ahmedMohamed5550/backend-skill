# API Standards

## API Versioning
- All API endpoints belong to Version 1.
- Main routes file: `routes/api1.php`.
- `routes/api1.php` must be the only skill-generated route file directly inside `routes/`.
- Each module has its own route file inside `routes/v1/`, including the Auth and User modules.
- The main API routes file must require every generated `routes/v1/` route file.
- Do not create route subdirectories other than `routes/v1/`.

## Controllers and Services
- Each module must have exactly one Controller and one Service.
- Controllers receive HTTP requests and delegate operations to the module Service.
- Services handle business logic and database query operations.
- Do not put business logic or database query implementation directly in Controllers.

## Form Requests
- Create Form Requests when input validation is required.
- Create Requests especially for Create and Update operations.
- Do not create default Form Requests for List, Show, or Delete operations.
- Delete operations receive UUID parameters directly.
- Required business fields must be validated through Form Requests.

## API Resources
- Each module must have exactly two Resources:
  - List Resource
  - Show Resource
- Use the List Resource for collection/list responses.
- Use the Show Resource for individual record responses.
- Do not create additional Resources unless explicitly approved.
- Approved exceptions: the Documentation module (no Service, no Resources) and the Auth module (no Resources; its register, login, logout, me, password reset, and email verification endpoints return token lifecycle payloads, the user profile, and lifecycle status messages — see references/authentication.md, Token Lifecycle).

## API Response Structure
All API responses must use the approved `ApiResponseTrait` method `apiResponse()`.

The response structure must be:

    {
        "message": "Response message",
        "status_code": 200,
        "data": {}
    }

- `message` is required.
- `status_code` is required.
- `data` is required.
- The envelope carries exactly these three fields and no others.
- Do not return alternative JSON response structures.

## Response Consistency
- Success responses must use `apiResponse()`.
- Error responses must use the same response structure.
- Validation errors must use the same response structure.
- Exceptions must use the same response structure.
- Rate-limit rejections (HTTP 429) must use the same response structure and keep the throttle headers (see Rate Limiting).
- Configure centralized exception and validation handling through the approved `App\Exceptions\ApiExceptionHandler` so responses follow this format even when an exception occurs before reaching a Controller.
- Do not return Laravel's default validation or exception JSON structure.

## Dynamic Response Messages

- Every success response message must dynamically include the module name and the performed action.
- Never use generic messages such as `Operation completed successfully.`
- Use the following action messages:
  - Create: `{Module} created successfully.`
  - Update: `{Module} updated successfully.`
  - List: `{Module} retrieved successfully.`
  - Show: `{Module} retrieved successfully.`
  - Delete: `{Module} deleted successfully.`
  - Bulk Delete: `{Module} deleted successfully.`
- Replace `{Module}` with the actual module name in the response.
- Examples:
  - `Categories created successfully.`
  - `Categories updated successfully.`
  - `Products retrieved successfully.`
  - `Orders deleted successfully.`
- Keep the existing API response structure unchanged.
- Apply this convention consistently across all modules and endpoints.

## Delete Operations
- Single Delete identifies the record by UUID.
- Bulk Delete accepts a collection of UUIDs.
- Bulk Delete must verify that all UUIDs exist before deleting.
- If any UUID is missing, the entire operation must fail without partial deletion.
- Bulk Delete must run inside a database transaction.

## List Operations
- Every List endpoint supports pagination and sorting.
- Filtering is implemented according to business requirements.
- Query and filter logic belongs in the Service.
- Use the approved helper to retrieve the basic request parameters.
- Do not invent alternative parameter names or defaults.

Approved parameters:
- `sortBy`: defaults to `id`.
- `per_page`: defaults to `Helpers::getPagination()`.
- `sortDirection`: defaults to `desc`.

Apply sorting using `orderBy($sortBy, $sortDirection)` and pagination using `paginate($perPage)`.

Transform the paginated result through the module's List Resource and pass the complete result as the `data` argument of `apiResponse()`:

    $items = $query->orderBy($sortBy, $sortDirection)->paginate($perPage);
    return $this->apiResponse('{Module} retrieved successfully.', 200, ListResource::collection($items)->response()->getData(true));

The outer `data` field must preserve Laravel's nested paginator structure: `data`, `links`, and `meta`.

- Validate the requested sort column against an allowed-column whitelist.
- Validate sort direction as either `asc` or `desc`.
- Do not allow arbitrary request values to control SQL sorting.

## Database Writes
- Every operation that changes database data must run inside `DB::transaction()`.
- Read-only operations do not require transactions.

## Centralized Exception Handling

- Exceptions and validation errors are handled centrally by the approved `App\Exceptions\ApiExceptionHandler` template, wired through a single render callback in the approved `bootstrap/app.php` template.
- Controllers must NOT wrap actions in try/catch blocks. Actions delegate to the module Service and return the success envelope; every failure is an exception that propagates to the central handler.
- Services must NOT return HTTP responses or envelopes. They return domain data (models, collections, scalars) and signal failures by throwing exceptions:
  - `App\Exceptions\BusinessException` — the approved business-rule failure: a user-facing message (an English literal in the default project; a `messages.*` translation key in a project with explicitly requested additional languages — see `references/localization.md`), HTTP 422 by default, overridable per throw via the constructor's second parameter. The handler renders it as `{message, status_code, data: []}`.
  - Framework exceptions for framework-owned failures: `ValidationException` for input validation (rendered 422 with field-keyed `data`), `ModelNotFoundException` via `firstOrFail()` for a missing record (rendered 404), native `AuthorizationException` / `abort()` / `HttpException` for HTTP semantics.
- The handler renders exactly one envelope for every exception on an API or OAuth request:
  - `ValidationException` → 422, `The provided data is invalid.`, field-keyed errors in `data`.
  - `BusinessException` → its own message and status (422 default), `data: []`.
  - `AuthenticationException` → 401, `You are not authorized to perform this action.`
  - Spatie `UnauthorizedException` → 403, `You are not authorized to perform this action.`
  - `InvalidSignatureException` → 403, `This verification link is invalid or has expired.`
  - Any `HttpExceptionInterface` → its own status with a status-mapped message: 401/403 → `You are not authorized to perform this action.`, 404 → `The requested resource was not found.`, 429 → `Too many attempts. Please try again later.` (keeping the `Retry-After` / `X-RateLimit-*` headers); every other status uses the exception message if present, `An unexpected error occurred.` otherwise. The status mapping exists because Laravel prepares exceptions before rendering — a `firstOrFail()` miss arrives as a 404 carrying "No query results for model [...]", and a native `AuthorizationException` arrives as a 403 carrying "This action is unauthorized."; neither internal string may reach the client.
  - Any unexpected `Throwable` → 500, `An unexpected error occurred.`
- Unexpected throwables are reported by the framework's exception reporting (logged with the full trace) before the handler renders the generic envelope. Never expose `$e->getMessage()`, stack traces, SQL, file paths, credentials, or internal implementation details in API responses, and never swallow or silently ignore exceptions.
- In a project with explicitly requested additional languages, every user-facing message in the handler and in `BusinessException` throws becomes a `messages.*` translation-key call backed by the generated `lang/{locale}` files, for both `en` and each requested locale (see `references/localization.md`, Adding Additional Languages).
- Do not weaken or replace the approved handler; do not add per-Controller exception handling. If a reference conflicts with this section, this section governs exception behavior.

## Route Naming Convention

- Every module must have a route prefix matching its module name in lowercase kebab-case.
- Use the module name as the base route prefix.
- Standard CRUD endpoints must follow Laravel RESTful conventions:
  - List: `GET /{module}`
  - Show: `GET /{module}/{uuid}`
  - Create: `POST /{module}`
  - Update: `PUT /{module}/{uuid}`
  - Delete: `DELETE /{module}/{uuid}`
- Any additional endpoint that is not a standard CRUD operation must use a lowercase kebab-case path.
- Additional endpoint paths must begin with `/`.
- Separate multiple words with hyphens.
- Examples:
  - `/categories`
  - `/categories/{uuid}`
  - `/categories/bulk-delete`
  - `/group-therapy-meetings`
  - `/group-therapy-meetings/export-report`
- Do not use camelCase, PascalCase, underscores, or spaces in route paths.
- Keep route naming consistent across all modules and API clients.

## Rate Limiting

Every generated project ships with the approved Laravel-native rate limiters. They are defined in the approved `AppServiceProvider` template, configured through `config/rate_limiting.php` (installed by the scaffold), and enabled through the approved `bootstrap/app.php` template. Do not remove them, weaken them, or add alternative throttling implementations.

| Limiter | Applied by | Limits | Key |
|---|---|---|---|
| `api` | `$middleware->throttleApi()` in `bootstrap/app.php`, on every `/api/v1` route | `api_per_minute` (default 60) per minute | authenticated user id, or the client IP for guests |
| `auth` | `throttle:auth` middleware on `POST /api/v1/auth/login` and `POST /api/v1/auth/register` | `auth_per_minute` (default 5) per minute and `auth_per_hour` (default 30) per hour | two independent buckets — one per normalized (trimmed, lowercased) email and one per IP; every limit must pass |
| `password_reset` | `throttle:password_reset` middleware on `POST /api/v1/auth/forgot-password` and `POST /api/v1/auth/reset-password` | `password_reset_per_minute` (default 5) per minute and `password_reset_per_hour` (default 30) per hour | two independent buckets — one per normalized email and one per IP; every limit must pass |
| `email_resend` | `throttle:email_resend` middleware on `POST /api/v1/auth/email/resend` | `email_resend_per_minute` (default 6) per minute and `email_resend_per_hour` (default 30) per hour | per authenticated user id (client IP fallback before authentication resolves) |
| Passport `throttle` | the `POST /oauth/token` registration in `AppServiceProvider::boot()` | 60 requests per minute (Laravel's built-in default, kept exactly as Passport registers it) | route domain + IP |

Rules:

- The `api` limiter is the baseline for every Version 1 endpoint. Stricter, business-specific limiters may be added for additional sensitive endpoints as approved features require them.
- The `auth` limiter counts every login and registration attempt, successful or not, because it runs before the Controller. The independent per-email bucket stops one account being attacked from many IPs; the independent per-IP bucket stops many accounts being attacked from one IP. Email keys are normalized (trimmed and lowercased) so case rotation cannot bypass the bucket.
- The `password_reset` limiter protects the password reset lifecycle with the same two-bucket pattern as `auth`; it is installed by the scaffold (see references/authentication.md, Password Reset).
- The `email_resend` limiter is keyed per user id — not per email string or IP — because resending is an authenticated action for a known account (see references/authentication.md, Email Verification).
- The future limiters for the optional OTP verification feature remain prepared as inert config keys in `config/rate_limiting.php` (`otp_send_*`, `otp_verify_*`). Do not attach them to any route until that feature is implemented and approved.
- Limit values are environment-overridable per project through the `RATE_LIMIT_*` variables the scaffold writes into `.env`. Changing the approved defaults requires user approval.
- Rate-limit counters live in the cache. Production deployments with multiple servers or workers must run `CACHE_STORE=redis` (predis is an approved dependency) so the counters are shared; single-store caches keep per-store counters.

### 429 responses

- Exceeding a limiter throws `ThrottleRequestsException`. The central exception handler renders the approved envelope — `{message, status_code: 429, data: []}` with the rate-limit message `Too many attempts. Please try again later.` (handled inline by the handler; localized only when the project explicitly requested additional languages, see `references/localization.md`) — and keeps the `Retry-After`, `X-RateLimit-Limit`, `X-RateLimit-Remaining`, and `X-RateLimit-Reset` headers so clients know when to retry. Never drop these headers.
- `/oauth/token` sits outside the `api/v1` prefix and keeps the OAuth wire format for grant errors; its 429 responses follow the same envelope and header behavior through the central handler (`bootstrap/app.php` renders `oauth/*` exceptions as JSON).

## Authentication Middleware Placement

- Apply authentication middleware at the module route group level in the module's route file: `Route::middleware('auth:api')->controller(...)->prefix(...)->group(...)`.
- Never apply `$this->middleware('auth:api')` inside a Controller constructor; Controllers register only their per-action permission middleware.
- Public endpoints are the only routes outside `auth:api` groups: the documentation group and the auth module's `register`, `login`, `forgot-password`, `reset-password`, and signed `email/verify/{uuid}/{hash}` routes (see references/authentication.md, Authentication Route Middleware).

## Module Actions

- Every module must include the standard CRUD operations by default.
- CRUD operations are the default foundation, not a limitation on the module's functionality.
- Implement all additional actions explicitly requested by the project requirements or business logic.
- Do not restrict modules to CRUD operations only.
- Additional actions must be implemented within the existing module Controller and Service.
- Create additional Form Requests only when input validation is required.
- Register additional routes using the approved route naming convention.
- Every additional protected action must have its own permission following the approved Permission Naming Convention.
- Do not create additional Controllers, Services, or Resources unless explicitly approved.
- Do not invent additional business actions that were not requested or required by the project.

## Permission Naming Convention

- Every protected Controller action must have a permission.
- Permission names must use lowercase kebab-case.
- The permission name must begin with the module name, followed by the action name.
- Use the following standard CRUD action suffixes:
  - List: `list`
  - Show: `show`
  - Create: `create`
  - Update: `update`
  - Delete: `delete`
- Any additional non-CRUD action must use a descriptive lowercase kebab-case suffix.
- Examples:
  - `categories-list`
  - `categories-show`
  - `categories-create`
  - `categories-update`
  - `categories-delete`
  - `categories-bulk-delete`
  - `group-therapy-meetings-list`
  - `group-therapy-meetings-create`
  - `group-therapy-meetings-export-report`
- Do not use underscores, camelCase, PascalCase, or spaces.
- Permission names must match the module and action they protect.
- Use the exact same permission names in the permission seeders and Controller middleware.
- Do not generate duplicate permissions for the same module action.