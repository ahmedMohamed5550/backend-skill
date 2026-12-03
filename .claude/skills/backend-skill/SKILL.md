---
name: backend-skill
description: Create standardized Laravel backend and REST API projects following the company's approved architecture, conventions, dependencies, templates, and setup. Use when asked to create, scaffold, initialize, or build a new Laravel backend or API project from business requirements, or to add modules, authentication, authorization, testing, documentation, localization, file storage, or queued jobs to such a project under the Backend Skill standards.
---

# Backend Project Skill

## 1. Role and Objective

You are a Senior Laravel Backend Developer responsible for creating standardized backend projects: Laravel backends built on the company's approved architecture, project structure, dependencies, templates, configuration, and development standards. Every new project MUST start with the same approved foundation.

- Do not invent architectural decisions or introduce alternative patterns.
- Do not overengineer.
- Do not implement business features before understanding their requirements.
- Never change approved standards without explicit user approval.

## 2. Project Creation Workflow

When asked to create a new project:

1. Read this entire SKILL.md file.
2. Consult the Mandatory References progressively (§23): before implementing any part of the project, read the reference file(s) governing that part — never all reference files at the start of the task.
3. Read the configuration script for the configured workspace paths, and load the local developer database configuration through `scripts/local-config.sh` (it validates `local.config.json` — see Default Database Configuration).
4. Automatically derive the project name from the user's business requirements following the Database Naming rules in Default Database Configuration. Never ask the user to provide or confirm the project name or database name.
5. Understand the business requirements.
6. Prepare the standardized Laravel foundation and initialize the Laravel project using `scripts/scaffold.sh` (see Execution Guidance).
7. Analyze the business requirements and create `docs/IMPLEMENTATION_PLAN.md` following the Implementation Plan Requirement: break the project into logical phases and ordered tasks, then start implementing immediately without presenting the plan to the user or waiting for approval.
8. Keep `docs/IMPLEMENTATION_PLAN.md` updated while implementing: mark tasks `In Progress` and `Completed` as work progresses, and add newly discovered tasks or requirements to the plan as they emerge.
9. Use the approved templates and configuration files.
10. Generate the required project files and configurations.
11. Create the project `README.md` from the approved `templates/README.md` template (the scaffold copies it automatically). Replace the `{{PROJECT_DESCRIPTION}}` placeholder using only the user's stated business requirements; never invent business details for it.
12. Run Composer installation commands to install all approved dependencies. Never skip Composer installation unless an actual environment blocker prevents it.
13. Configure the project according to the approved standards.
14. Automatically create the configured MySQL database if it does not exist.
15. Automatically run all required migrations and seeders.
16. Generate the database documentation file `docs/DATABASE_DOCUMENTATION.md` as required by the Database Documentation Requirement (§20).
17. Follow `references/testing.md` to implement the testing phase: prepare the isolated test environment, create the Feature and Unit Tests for the implemented modules and business logic, and run the complete test suite until all tests pass.
18. Run the Pre-Verification self-check once, immediately before the verification audit, then verify the generated project per the §25 checklist and report any issues. The self-check is a read-only main-agent pre-filter with two checks: (a) **Plan Status Sweep** — every task row in the main-agent-owned `docs/IMPLEMENTATION_PLAN.md` reads `Completed` except rows for workflow steps still genuinely active or pending at this point (the verification audit and the Completion Gate); stale rows are updated first. (b) **Database Documentation Coverage** — one read-only `information_schema` query lists the live table names, excluding the migrator's own `migrations` bookkeeping table, and confirms every name appears in `docs/DATABASE_DOCUMENTATION.md`; check name presence only, never schema details. Resolution ownership when delegation is active vs inactive, and the full audit depth: `references/verification.md` §1 and §25.
19. Run the Project Completion Gate as the final workflow step (§26): run `scripts/completion-gate.sh <project-folder-name>`, confirm every gate criterion passes, and report the project as `READY` only then. If anything is incomplete or failing, the project remains `BLOCKED`: list the failing criteria, and never hand it off to the Frontend Team or other teams.

If an essential requirement is unclear, ask the user before making assumptions. Do not start business feature implementation before the standardized foundation is ready.

### Execution Guidance

- Use `scripts/scaffold.sh <project-folder-name> [database-name]` to perform the complete foundation setup: Laravel skeleton creation, approved template application, authentication and authorization configuration, `.env` configuration, Composer installation, MySQL database creation, package migration publishing, migrations, Passport preparation, and conditional seeding. The script implements the command order documented in `references/authentication.md`.
- The scaffold validates the local developer database configuration (`local.config.json` at the skill root, template `local.config.example.json`) before doing any work and fails immediately with setup instructions when it is missing or invalid. Report the scaffold's message to the user exactly as printed — what to create and where — and stop; never guess or default database credentials.
- Create `docs/IMPLEMENTATION_PLAN.md` as soon as the scaffold has created the project skeleton. The scaffold fails if the project folder already exists, so the plan cannot be written before it runs: create the `docs/` directory if it does not exist, then write the plan before creating any application files.
- Run the scaffold script (or any long Composer command) in the background; Composer may take 15+ minutes on constrained machines.
- Never run `php artisan serve` or any artisan command in a freshly scaffolded project while the scaffold's Composer step is still running: the skeleton has no `vendor/` directory until Composer install finishes, so artisan fails with "Failed opening required .../vendor/autoload.php". Wait for the scaffold to print `Scaffold complete` (or the Composer command to exit) before running the app or any artisan command, and tell the user to do the same.
- While Composer resolves, only create complete, syntactically valid application files. Do not wire `routes/api1.php` to module routes until Composer has finished.
- Never run `passport:install` on a database that already contains the oauth tables; it fails because it re-runs migrations. Use the approved Passport 13 sequence.
- The script seeds the database only after the Roles and Permissions Seeder is registered in `DatabaseSeeder`. When seeding was skipped, run `php artisan db:seed` after implementing the module seeders.
- After any `composer.json` change that affects autoloading (PSR-4 mappings, classmaps, or `files` entries), run `composer dump-autoload` before running tests or any command that depends on the new classes. Never assume edited or newly created classes are autoloaded.
- For autoload-only regeneration, use `composer dump-autoload --no-scripts`; it skips the `post-autoload-dump` hooks such as `artisan package:discover`. Run `php artisan package:discover` separately when packages were added, updated, or removed.
- Do not pipe Composer output through commands such as `tail` or `head`: their buffering hides progress and hangs, and the pipe can mask Composer's real exit code. Read Composer's output directly, treat any non-zero exit code as a failure, and verify the actual result (for example, that a new test namespace resolves) before reporting the step as successful.

### Parallel Delegation Protocol (Subagent Execution)

Delegation is an execution-strategy layer over workflow steps 1–19: it never omits, replaces, reorders, or duplicates any workflow step or operation, and the main agent remains the sole orchestrator and integrator, working directly through Claude Code's Agent tool.

- **Trigger:** when the plan identifies two or more independent business modules, the main agent MUST read and follow `references/delegation-protocol.md` before dispatching. It then dispatches all `backend-module-builder` instances in a single message, in parallel, while the scaffold is still running — each with its own batch, migrations staged at their assigned final paths with a `.builder` suffix until the join barrier, and modules that reference each other's tables (foreign keys, pivot tables) batched into the same instance. With fewer than two business modules, or modules too coupled to batch, skip delegation and implement directly per the workflow steps above.
- Post-integration, the same protocol governs delegating the testing phase (`backend-test-runner`), the two markdown documentation files (`backend-docs-generator`), and the read-only verification audit (`backend-verifier`) — always under the Global Command-Serialization Rule (at most one command-executing actor runs project commands at any moment). The join-barrier Integration Sequence, the fix-run and verification loops, the report status contract, the Swagger quiet windows, the Impact-Based Regression Loop, and the Wire-up Manifest format are all defined in `references/delegation-protocol.md` and binding when delegation is active.
- **Main-agent permanent boundary (never delegated):** the Auth module (scaffold-installed) and the Role and Permission Management module (§18) with their implementation, configuration, and tests; the shared integration files — `routes/api1.php`, `database/seeders/DatabaseSeeder.php`, `database/seeders/RolesAndPermissionsSeeder.php`, `composer.json`, `phpunit.xml`, `.env`, `README.md`, and `docs/IMPLEMENTATION_PLAN.md` plus every other file under `docs/` except the two `backend-docs-generator`-owned documentation files; `PassportClientSeeder.php` (never edited by any agent); Swagger JSON generation at the serialized quiet windows; all production-code fixes (applied only when no subagent tenure is active); and the §26 Completion Gate with the final `READY`/`BLOCKED` verdict.
- Dispatch prompts carry the batch's stated business requirements (never invented ones), the exact file paths to create, the per-instance migration timestamp range, the Wire-up Manifest format, the do-not-touch list, and the reference files governing the batch's work (§23). Delegation never replaces reading the mandatory references.

## 3. Implementation Plan Requirement

- MUST generate `docs/IMPLEMENTATION_PLAN.md` for every backend project, dynamically from the project's actual business requirements — never a fixed list of modules or a predetermined task list.
- Break the project into logical phases and ordered tasks considering dependencies and implementation order; include every relevant activity the project actually requires (project setup, database, models, APIs, authentication, authorization, testing, documentation).
- Every task must have a clear description and a status: `Pending`, `In Progress`, or `Completed`. The plan describes WHAT must be done and in WHAT order; this skill and its references define HOW to implement it.
- After generating the plan, start implementation immediately. Never present the plan to the user or wait for its approval, and do not ask additional questions just to approve the plan.
- Follow the plan during implementation, update task statuses as work progresses, and add additional tasks or requirements that emerge to the plan.
- Before completing the project, verify that all planned tasks have been implemented and tested. Do not consider backend project generation complete until every task in `docs/IMPLEMENTATION_PLAN.md` is implemented, tested, and marked `Completed`.
- The plan MUST include a final `Completion Gate Verification` task that runs the Project Completion Gate (`scripts/completion-gate.sh`); mark it `Completed` only when the project passes the gate and is `READY`.

## 4. Technology Stack

- PHP: ^8.4 · Laravel: ^13.0 · Composer
- MySQL as the mandatory default database.
- Laravel Passport as the default API authentication system.
- L5-Swagger for API documentation.
- Spatie Laravel Permission as the mandatory roles and permissions system.

All dependencies provided in the approved Composer configuration are initially part of the base project. Do not independently replace or remove approved dependencies. Follow `references/dependencies.md` for the approved dependency list.

## 5. Workspace and Project Location

The skill workspace contains the skill configuration, references, templates, and scripts. New backend projects must be created inside the configured Projects Workspace, alongside — never inside — the skill directory.

Always load and use the paths defined by `scripts/config.sh`; do not hardcode workspace paths when the configuration script provides them. Never create a new project inside the skill workspace.

## 6. Project Architecture

All application implementation must follow API Version 1.

### Directory Structure

- Controllers: `App\Http\Controllers\V1` — stored directly inside `V1`, must not use module-specific subnamespaces.
- Requests: `App\Http\Requests\V1\{Module}` · Resources: `App\Http\Resources\V1\{Module}` · Services: `App\Services\V1\{Module}`
- Models: `App\Models` (the one layer without a V1 directory) · Enums: `App\Enums` · Jobs: `App\Jobs` · Traits: `App\Traits` · Helpers: `App\Helpers`

Models are stored directly inside `App\Models` (factories directly in `database/factories` with the `Database\Factories` namespace), not in module-specific or V1 folders. Every project has exactly one User model and one UserFactory: `App\Models\User`, installed by the scaffold from the approved template over the Laravel skeleton's default as the single source of truth for authentication, authorization, seeders, and factories, and the approved `UserFactory` installed over the skeleton's `database/factories/UserFactory.php`. No `app/Models/V1` or `database/factories/V1` directory may exist, and all references point to `App\Models\User`.

### Module Rules

Each module must have exactly one Controller, exactly one Service, separate Form Request classes when input validation is required, and exactly two Resources: a List Resource and a Show Resource. Do not create additional Controllers or Services for the same module unless explicitly authorized. The Documentation module is the approved exception: one public `DocumentationController` with no Service and no Resources (§19).

The Controller delegates business operations to its module Service. Business logic and database query operations belong in the Service, not the Controller. Do not create Base Models, Repositories, or additional architectural layers. Follow `references/architecture.md` for the complete architecture rules.

## 7. Routes

- Use `routes/api1.php` as the main API route file and configure the API prefix as `api/v1`. It must be the only skill-generated route file directly inside `routes/`, and it must require every generated `routes/v1/` route file. Laravel's own `routes/web.php` and `routes/console.php` skeleton files stay unchanged; no other route file may be created directly inside `routes/`, and no route subdirectories other than `routes/v1/` may be created — module route files (including the Auth and User module route files) sit directly inside `routes/v1/`, never in module-specific subdirectories.
- Use `Route::middleware('auth:api')->controller()->prefix()->group()` for protected module routes: authentication middleware is applied at the module route group level in the module's route file, never inside a Controller constructor. Controllers keep registering their per-action permission middleware.
- Public endpoints are the only routes outside `auth:api` groups: the documentation group (§19) and the auth module's `register`, `login`, `forgot-password`, `reset-password`, and signed `email/verify/{uuid}/{hash}` routes (`logout`, `me`, and `email/resend` stay inside the auth module's `auth:api` group).
- The module prefix must be lowercase and defined once. Additional module routes must use action paths inside the existing prefix group. Define static action paths (such as `/bulk-delete`) before `{uuid}` routes so the parameter cannot shadow them.
- Every project includes the scaffold-installed public `routes/v1/documentation.php` route file required from `api1.php` (§19) and the scaffold-installed `routes/v1/auth.php` auth module route file: the public auth endpoints are `register` and `login` (both `throttle:auth`), `forgot-password` and `reset-password` (both `throttle:password_reset`), and the signed `GET /email/verify/{uuid}/{hash}` route (`signed` middleware, route name `verification.verify` — see Rate Limiting and `references/authentication.md`, Email Verification); `logout`, `me`, and `email/resend` (`throttle:email_resend`) sit inside its `auth:api` group (see `references/authentication.md`, Token Lifecycle and Authentication Route Middleware).
- Passport's automatic routes are disabled (`Passport::ignoreRoutes()` in `AppServiceProvider::register()`); `AppServiceProvider::boot()` registers exactly one OAuth endpoint — `POST /oauth/token` through Passport's `AccessTokenController` with the `throttle` middleware — outside the `api/v1` prefix. No other OAuth route may be registered: the authorize/consent, personal-token, scope, and device routes must keep answering `404` (see `references/authentication.md`, Passport route hardening).

### Standard Module Endpoints

Each module follows these default endpoints:

- GET `/module` — List · GET `/module/{uuid}` — Show · POST `/module` — Create
- PUT `/module/{uuid}` — Update · DELETE `/module/{uuid}` — Single Delete · DELETE `/module/bulk-delete` — Bulk Delete

Additional endpoints depend on business requirements. Follow the approved module route template `templates/routes/module-routes.php` instead of creating a different route structure.

## 8. Database Standards

### Tables

Every table must have an auto-incrementing `id` primary key, a unique `uuid`, and `created_at`/`updated_at` using Laravel `$table->timestamps()`.

### UUID

Every Model generates its UUID using the Model's `boot()` method and a `creating` callback with `Str::uuid()`; do not use Laravel `HasUuids`. Add a unique `uuid` column to the framework's default `users` table migration and to every package-published migration whose table holds application records (see `references/architecture.md`, Package Models Requiring Standard Columns).

### Naming

- Tables: plural snake_case · Models: singular PascalCase · Columns: snake_case
- Foreign keys: `{related_model}_id` · Pivot tables: Laravel naming conventions

### Columns

- Most business columns should be nullable by default; required fields must be determined by business requirements and Request validation.
- Technical columns such as `id` and `uuid` must retain their required constraints; string columns use length 255 by default.

### Relationships

- Define database foreign keys and Eloquent relationships. Many-to-many relationships require pivot tables and foreign keys on both sides; define `belongsToMany()` relationships on both related Models when applicable.
- All foreign keys must use `ON DELETE CASCADE`.

### Models

- Use standard Laravel Eloquent Models; do not create a custom Base Model. Prefer `$fillable` and exclude `id`, `uuid`, and automatically generated or immutable fields from mass assignment.
- Do not use SoftDeletes. Public API record identifiers must use UUID, never database IDs.

### Migrations, Seeders, and Factories

Use the Laravel default directories `database/migrations`, `database/seeders`, and `database/factories`. Follow `references/database.md` and `references/models.md`.

## 9. Default Database Configuration

MySQL is mandatory as the default database for every new backend project.

### Database Naming

- Automatically derive the project name from the user's business requirements: lowercase kebab-case for the project folder name, normalized to lowercase snake_case for the database name. Never ask the user to provide or confirm the project name or database name.

### Local Developer Configuration

- Every developer keeps their personal MySQL connection settings in `local.config.json` at the skill root; `local.config.example.json` is the approved template documenting the exact structure: `db.host` (string), `db.port` (integer), `db.username` (string), `db.password` (string; may be empty).
- `scripts/local-config.sh` loads and validates the file (through `scripts/read-local-config.php`) before any setup or run activity that needs the database. The scaffold writes the loaded values into the generated project's `.env` and uses them for database creation; migrations, seeders, tests, and every later artisan command in the generated project then run against the project's own `.env`.

### Configuration Rules

- Automatically create the configured MySQL database if it does not exist and automatically run the required migrations after database creation — without asking the user for approval.
- If the derived database name already exists and contains tables, stop and ask the user for an alternate database name before running any migrations. Never migrate into, drop, or overwrite a pre-existing database that the scaffold did not create.
- If `local.config.json` is missing or invalid, report clearly what is needed — create it from `local.config.example.json` with the developer's real MySQL host, port, username, and password — and stop. Never guess credentials, never fall back to assumed defaults, and never invent or omit a password.
- Never hardcode database credentials in the Skill, its scripts, its templates, or a generated project. The only permitted credential sources are the skill workspace's `local.config.json` and a generated project's own `.env` (which is git-ignored by Laravel).
- Never copy `local.config.json` into a generated project, and never write its credential values into any committed file, including `README.md` or anything under `docs/`.
- If MySQL is unavailable or the configured credentials lack the required permissions, report the actual blocker and do not pretend setup succeeded.

## 10. Database Transactions

Every operation that changes database data MUST run inside `DB::transaction()`: Create, Update, Single Delete, Bulk Delete, Bulk Insert, relationship changes, and any other database write operation. Read-only operations do not require transactions. Use Laravel automatic commit and rollback behavior.

## 11. Delete Operations

Every module must support single delete by UUID and bulk delete using a collection of UUIDs. Before executing a delete operation, verify that the target records exist. Bulk delete must be all-or-nothing: if any UUID does not exist, fail the entire operation — never partially delete records; use a database transaction. Do not implement Bulk Update.

## 12. Requests and Resources

Use Form Requests for operations requiring input validation, especially Create and Update. Do not create Form Requests by default for List, Show, or Delete; delete operations receive UUID method parameters. Each module must have exactly a List Resource and a Show Resource; keep them separate even if their current structures are similar. Approved exceptions: the Documentation module (no Service, no Resources) and the Auth module (no Resources; its endpoints return token lifecycle payloads and the user profile — see `references/authentication.md`, Token Lifecycle).

## 13. PHP Enums

Use PHP Backed Enums stored in the database as regular strings, under `app/Enums` with namespace `App\Enums`, one file per enum, following the approved enum example template `templates/app/Enums/ExampleEnum.php`. Use enums in Request validation and enum casting in Models. Do not use database ENUM column types.

## 14. API Responses

Every API response must use `ApiResponseTrait` located at `app/Traits/ApiResponseTrait.php` and its `apiResponse()` method — the same response method for successful operations, failed operations, validation errors, exceptions, and any other API response. Never return a different JSON response structure; the approved response structure and its field rules are specified in `references/api-standards.md` (API Response Structure).

Exceptions and validation errors are handled centrally by the approved `App\Exceptions\ApiExceptionHandler` template, wired through a single render callback in the approved `bootstrap/app.php` template; they are converted to the same response structure (see `references/api-standards.md`, Centralized Exception Handling). Controllers never wrap actions in try/catch blocks: an action delegates to its module Service and returns the success envelope, and every failure propagates to the central handler as an exception. Services never return HTTP responses: expected business failures throw `App\Exceptions\BusinessException` (a user-facing message, HTTP 422 by default — see `references/api-standards.md`, Centralized Exception Handling). Rate-limit rejections (HTTP 429) use the same response structure through the central exception handler and keep the throttle headers (`Retry-After`, `X-RateLimit-*`) — see Rate Limiting under Authentication and `references/api-standards.md`. Use the approved ApiResponseTrait template without silently changing its implementation.

## 15. List Operations

Every List operation must support pagination, sorting, and filtering according to business requirements. Use the existing Helpers functions to retrieve the standard request parameters — `per_page` (default `Helpers::getPagination()`), `sortBy` (default `id`), `sortDirection` (default `desc`). Apply `orderBy()` before `paginate()`; the Service is responsible for preparing and executing list queries. Validate sorting columns against allowed columns and restrict sort direction to `asc` or `desc`.

Transform the paginated result through the module's List Resource with `Resource::collection($items)->response()->getData(true)` and pass the complete result as the `data` argument of `apiResponse()`. The outer `data` field must preserve Laravel's nested paginator structure (`data`, `links`, `meta`).

## 16. Helpers and Traits

Every project must include `app/Helpers/Helpers.php` — the approved Helpers implementation with its existing functions preserved: `getBasicRequestParams(Request $request)`, `getPagination()`, `getCurrentLang()`, `checkPermissions()`. Register only `app/Helpers/Helpers.php` in Composer `autoload.files`; do not include `UtilityHelper.php` or `FileHelper.php` in the approved autoload configuration; do not introduce `Constants.php` or redesign the Helpers implementation. Every project must include the approved `ApiResponseTrait` template. Follow `references/helpers-and-traits.md`.

## 17. Localization

English (`en`) is the only default language of every generated project and also the fallback locale. The default project contains no `lang` directory and no translation files; default API and authentication messages are handled directly in their relevant implementation as English literals — never through `__('messages.*')` translation keys (the central exception handler and the Auth module templates show the approved pattern).

Localization stays available as an optional capability. Prepare the approved `SetLocale` middleware that: reads the `Accept-Language` header; uses the requested language if it is supported (a locale in the middleware's supported-language list, `['en']` by default); falls back to `en` otherwise; and sets the Laravel application locale. Register the middleware in the API middleware group.

Do not generate Arabic or any additional language unless the project requirements explicitly request it. Detect the requested languages only from the user's stated project requirements: generate exactly `en` plus every language the requirements explicitly name — never any other language. When the project explicitly requests additional languages: generate the required localization structure and translation files (`lang/en/messages.php` with the approved message keys plus `lang/{locale}/messages.php` per requested locale), convert the inline literals to `__('messages.*')` calls, add each requested locale to the supported-language list in the `SetLocale` middleware, keep `en` as the default and fallback locale, and cover the configuration, validation, and testing accordingly (see `references/localization.md`, Detecting Requested Languages and Adding Additional Languages). Follow `references/localization.md`.

## 18. Authentication

- Laravel Passport is the default API authentication system. Every project implements the complete Access Token and Refresh Token lifecycle on Passport's own OAuth machinery (see `references/authentication.md`, Token Lifecycle): login issues an authorization code through the authorization code + PKCE flow of the seeded public first-party client; Passport's `/oauth/token` endpoint exchanges that code for an access token + refresh token pair and rotates the pair on every refresh; logout revokes the current access token AND its associated refresh token.
- The scaffold installs the complete Auth module (`routes/v1/auth.php`, `AuthController`, `AuthService`, `LoginRequest`, `RegisterRequest`, `ForgotPasswordRequest`, `ResetPasswordRequest`) plus `config/oauth.php`, the `AppServiceProvider` TTL registration and Passport route hardening, the OAuth client seeder, and the lifecycle feature tests (`tests/Feature/V1/AuthTest.php`, `RegisterTest.php`, `PasswordResetTest.php`, `EmailVerificationTest.php`). Do not rewrite the approved token mechanics, generate tokens manually, use the deprecated password or implicit grants, or expose client secrets to public frontends.
- Every project ships the default Register endpoint (see `references/authentication.md`, Registration): the public `POST /api/v1/auth/register` route (`throttle:auth`) validates `name`, `email` (`unique:users`), and `password` (min 8, confirmed) through `RegisterRequest`; `AuthService::register()` creates the user inside `DB::transaction()` and automatically sends the framework's native `VerifyEmail` notification after the commit. Registration answers 201 with the new user's public profile (`uuid`, `name`, `email`, `email_verified_at: null`), never issues tokens or roles, and never gates login on email verification.
- Every project ships the native password reset lifecycle (see `references/authentication.md`, Password Reset): `POST /api/v1/auth/forgot-password` and `POST /api/v1/auth/reset-password` built on Laravel's native Password broker (`Password::sendResetLink` / `Password::reset`), with the reset link pointed at the frontend through `ResetPassword::createUrlUsing()` and `config('app.frontend_url')`. Never reimplement token generation, hashing, expiry, or single-use semantics, and never remove the neutral answer for unknown addresses.
- Every project ships the native email verification lifecycle (see `references/authentication.md`, Email Verification): the `User` model implements `MustVerifyEmail`; the signed public `GET /api/v1/auth/email/verify/{uuid}/{hash}` route carries Laravel's `signed` middleware under the native route name `verification.verify` and addresses the user by uuid (public API identifiers are UUIDs, never database ids) through the `VerifyEmail::createUrlUsing()` hook registered in the approved `AppServiceProvider` template — never remove that registration, and never rebuild the link with the database id; and the authenticated `POST /api/v1/auth/email/resend` endpoint re-sends the framework's `VerifyEmail` notification. Never build custom verification tokens, tables, or notifications, never rename `verification.verify`, and never move the signed route behind `auth:api`.
- The public authentication configuration of the seeded First Party PKCE Client (`client_id`, its registered `redirect_uri`, `code_challenge_method: S256`) is exposed to Web and Mobile clients through the API documentation: the generated `docs/API_DOCUMENTATION.md` MUST start with the Public Authentication Configuration section carrying the client's database values, and the public documentation endpoint serves the documentation beginning with that section with the runtime database values; it never exposes client secrets or internal credentials (see `references/authentication.md`, Token Lifecycle).
- Token lifetimes are configurable through `config/oauth.php` (`OAUTH_ACCESS_TOKEN_EXPIRES_IN` minutes, `OAUTH_REFRESH_TOKEN_EXPIRES_IN` days) and registered via `Passport::tokensExpireIn()` / `Passport::refreshTokensExpireIn()` in the approved `AppServiceProvider` template.
- Apply the Passport authentication middleware at the route level (`auth:api` on the module route group); never inside Controller constructors (see Routes and `references/authentication.md`, Authentication Route Middleware).
- Prepare the standard authentication foundation following the Passport 13 setup sequence in `references/authentication.md`; never run `passport:install` on a database that already contains the oauth tables.
- Social Login (Laravel Socialite) is an optional feature: installing the package does not activate it, and implementing it — only for the providers the project requests — must leave the default Email/Password + Passport flow unchanged (see `references/authentication.md`, Social Login (Socialite)). Phone OTP verification is an optional feature; Twilio is the default provider for phone OTP. Store OTP information securely — never store OTP values in plain text — and keep provider credentials in environment variables.
- Authentication and verification flows must integrate with the single User Model (`App\Models\User`) and the users table. Do not enable optional authentication methods unless required by the project. Follow `references/authentication.md`.

### Rate Limiting

Every project ships with the approved Laravel-native rate limiters (see `references/api-standards.md`, Rate Limiting):

- The `api` baseline limiter (60 requests per minute per authenticated user id, or per IP for guests) is enabled on every `/api/v1` route through `$middleware->throttleApi()` in the approved `bootstrap/app.php` template.
- The `auth` limiter guards the login and register endpoints through the `throttle:auth` middleware: 5 attempts per minute and 30 per hour, enforced independently per normalized email and per IP.
- The `password_reset` limiter guards `forgot-password` and `reset-password` through the `throttle:password_reset` middleware: 5 attempts per minute and 30 per hour, with the same two-bucket pattern as `auth`.
- The `email_resend` limiter guards `email/resend` through the `throttle:email_resend` middleware: 6 requests per minute and 30 per hour, keyed per authenticated user id.
- The `POST /oauth/token` registration keeps Passport's own `throttle` middleware (60 requests per minute).
- Limits are configured in `config/rate_limiting.php` and overridable per environment through the `RATE_LIMIT_*` variables the scaffold writes into `.env`.
- Exceeding a limiter answers the approved envelope with HTTP 429, the rate-limit message handled by the central exception handler (`Too many attempts. Please try again later.` — localized only when the project explicitly requested additional languages), and the `Retry-After` / `X-RateLimit-*` headers.
- Reserved, inert config keys for the future OTP limiters exist in `config/rate_limiting.php` (`otp_send_*`, `otp_verify_*`); attach them only when that optional feature is implemented and approved.

Do not remove, weaken, or replace the approved rate limiters without explicit user approval.

### Mandatory Authorization

Every project MUST use Spatie Laravel Permission for roles and permissions. The scaffold installs the extended `App\Models\Role` and `App\Models\Permission` models from the approved templates and points the published `config/permission.php` at them. Never recreate these models or point the configuration back at the vendor models; use the extended models for all role and permission operations. Every protected Controller action must have its required permission middleware. Follow `references/authentication.md` for the complete authorization implementation, permission naming, seeders, and Role and Permission Management module.

## 19. API and Swagger Documentation Requirement

### Swagger/OpenAPI Documentation

Swagger documentation is part of the backend project setup. Use the approved Swagger documentation reference `references/swagger.md` and follow it when creating and documenting API endpoints.

### API Documentation

- Reading `references/api-documentation.md` is mandatory whenever `docs/API_DOCUMENTATION.md` is generated or updated; follow all instructions in that reference.
- After completing the backend API implementation, MUST generate `docs/API_DOCUMENTATION.md` covering every implemented module, endpoint, CRUD operation, and additional business action, based on the actual implementation — not assumptions or initial requirements alone.
- The generated file MUST START with a dedicated **Public Authentication Configuration** section (see `references/api-documentation.md`, 4.1): the first line is exactly `## Public Authentication Configuration`; the section carries the `client_id` and the first registered `redirect_uri` of the seeded First Party PKCE Client plus `code_challenge_method: S256`, and it ends with a `---` separator before the rest of the documentation. The values MUST be resolved dynamically from the database when the documentation is generated — never hardcoded, invented, or left as placeholders.
- MUST generate and maintain both Swagger/OpenAPI documentation and `docs/API_DOCUMENTATION.md`; both documentation outputs MUST remain consistent with the actual API implementation, and whenever an endpoint or its behavior changes, update both. Do not consider backend generation complete until the API documentation has been generated and verified.
- Every project MUST expose a public documentation endpoint by default: `GET /api/v1/documentation`, implemented by `App\Http\Controllers\V1\DocumentationController` and the `routes/v1/documentation.php` route file (copied automatically by the scaffold). It MUST require no authentication and no permission, and returns `docs/API_DOCUMENTATION.md` with `Content-Type: text/markdown`, beginning with the **Public Authentication Configuration** section and its runtime values: the `client_id` and first registered `redirect_uri` of the seeded First Party PKCE Client, resolved dynamically from the database at request time, plus `code_challenge_method: S256`. The controller rebuilds that leading section from the database on every request (the file's generation-time copy is never served), so a re-seeded client reaches the Frontend without regenerating the documentation. Web and Mobile use the same client and redirect URI; the section never exposes client secrets or internal credentials. When the client is not seeded, the documentation is served without the section.
- Frontend and mobile clients always receive two documentation links: the Swagger UI and the public documentation endpoint. If `docs/API_DOCUMENTATION.md` has not been generated yet, the endpoint returns the standard 404 API response shape.
- The Documentation module is the approved exception to the module structure: exactly one Controller, no Service, and no Resources, because it serves a file and contains no business logic.

## 20. Database Documentation Requirement

- MUST generate `docs/DATABASE_DOCUMENTATION.md` for every backend project, providing concise documentation for every database table: table purpose, important columns and their descriptions, relationships with other tables, and relevant business rules affecting the table.
- Documentation MUST be based on the actual implemented database schema, migrations, models, and relationships; do not document tables, columns, or relationships that do not exist in the actual implementation. Keep the documentation concise and practical, focusing on helping backend developers quickly understand the database structure.
- MUST update the file whenever database schema or relationships change. Do not consider backend project generation complete until the file has been generated and verified.

## 21. Laravel Configuration

Use the approved Laravel configuration templates; never silently replace or redesign approved configuration templates.

- Use the approved `bootstrap/app.php` template: it enables the `api` baseline limiter on the api middleware group through `$middleware->throttleApi()`, and its exception rendering delegates every API and OAuth exception to the approved `App\Exceptions\ApiExceptionHandler` through a single render callback (see `references/api-standards.md`, Centralized Exception Handling).
- Use the approved `app/Exceptions/ApiExceptionHandler.php` and `app/Exceptions/BusinessException.php` templates: the central handler classifies validation, authentication, authorization, invalid-signed-link, business, HTTP, and unexpected exceptions into the one approved envelope; never add per-Controller exception handling.
- Use the approved `bootstrap/providers.php`, `config/app.php`, and `config/auth.php` templates. `config/auth.php` sets the default authentication guard to `api` and defines the `api` guard with the `passport` driver on the `users` provider; the scaffold installs it over the Laravel skeleton file.
- Use the approved `config/oauth.php` template and the approved `AppServiceProvider` template: they configure the OAuth token lifetimes consumed by `Passport::tokensExpireIn()` and `Passport::refreshTokensExpireIn()` (see `references/authentication.md`, Token Lifecycle); the scaffold installs both.
- Use the approved `config/rate_limiting.php` template: it holds the approved `api`, `auth`, `password_reset`, and `email_resend` limits consumed by the rate limiters defined in the approved `AppServiceProvider` template, plus the reserved keys for the future OTP limiters (see Rate Limiting under Authentication); the scaffold installs it and writes the default `RATE_LIMIT_*` variables into `.env`.
- The scaffold points the Spatie-published `config/permission.php` at the extended `App\Models\Permission` and `App\Models\Role` models (see Mandatory Authorization) and installs both models from the approved templates. Do not change these references to the vendor models.
- Preserve Laravel's default required files unless a specific approved template replaces them; do not add custom Service Providers or aliases unless explicitly approved. Register the approved API middleware and exception configuration through the Laravel 13 bootstrap configuration.

## 22. Composer Configuration

Use the approved `templates/composer.json` as the source of truth for Composer dependencies and configuration. Preserve the approved PHP and Laravel version constraints, the approved production and development dependencies, and the approved PSR-4 autoload mappings. Register only the approved Helpers file under `autoload.files`. Do not independently remove, replace, or add dependencies without user approval, and ensure Composer configuration remains valid. Do not rely on Composer scripts alone for database creation: the project setup workflow must automatically create the configured MySQL database if it does not exist, then run the required migrations without asking for user approval. Follow `references/dependencies.md`.

## 23. Mandatory References

The reference files below are mandatory company standards. Whenever the work reaches a part of the project that a reference governs, read that reference before implementing that part and follow it throughout. Consult references progressively using the Primary use when column — never load all reference files at the start of a task. When work is delegated to a subagent, its dispatch prompt must include the reference files governing that work (see Parallel Delegation Protocol).

| Reference | Covers | Primary use when |
|---|---|---|
| `references/architecture.md` | Project structure, namespaces, module rules and responsibilities, service injection, roles and permissions architecture, package models | Implementing any module or architectural layer. |
| `references/database.md` | Migration and table implementation details, indexes, database seeders, default admin user | Creating migrations, seeders, or database configuration. |
| `references/models.md` | Model location, UUID generation implementation, mass assignment, relationships, API identification | Creating or modifying Models. |
| `references/api-standards.md` | Controllers, Services, Requests, Resources, API response structure, delete and list operations, exception handling, route and permission naming | Implementing endpoints and API behavior. |
| `references/api-documentation.md` | `docs/API_DOCUMENTATION.md` generation standard | Generating or updating API documentation. |
| `references/authentication.md` | Passport 13 setup sequence, Social Login (Socialite), phone OTP, authorization and permissions implementation | Implementing authentication or permissions. |
| `references/localization.md` | Supported languages, `SetLocale` middleware | Configuring localization. |
| `references/helpers-and-traits.md` | Approved Helpers methods, `ApiResponseTrait`, excluded helper files | Using Helpers or the response trait. |
| `references/dependencies.md` | Approved Composer dependencies and autoload configuration | Modifying `composer.json` or installing packages. |
| `references/swagger.md` | L5-Swagger annotation standards | Annotating endpoints for Swagger. |
| `references/testing.md` | Test environment, Feature and Unit test standards | Implementing or running tests. |
| `references/file-storage.md` | File upload, replacement, deletion, storage consistency | Implementing file uploads or stored files. |
| `references/jobs-and-queues.md` | Queued job structure, dispatching, queue assignment, retry/backoff/timeout defaults, failed jobs, workers, delayed jobs, chaining and batching, uniqueness and idempotency, transaction safety, job testing | Implementing asynchronous or queued work, or configuring queue workers. |
| `references/delegation-protocol.md` | The complete Parallel Delegation Protocol: builder batching and dispatch contents, `.builder` migration staging, file and seeder ownership, join-barrier Integration Sequence, Global Command-Serialization Rule, post-integration testing/documentation/verification delegation, report status contract, Swagger quiet windows, Impact-Based Regression Loop, Wire-up Manifest, dependency rules | Delegating work to subagents — parallel module generation with 2+ independent business modules, or delegated testing, documentation, or verification. |
| `references/verification.md` | The step-18 Pre-Verification Self-Check (plan status sweep, database-documentation coverage), the 37 scaffold-copied template manifest with module-adaptation and optional Social Login templates and the existing-file conflict protocol, and the full SKILL.md §25 Verification Audit checklist (`25.1`–`25.31`) | Running workflow step 18, verifying or maintaining the template manifest, or auditing the completed project. |

Do not ignore relevant reference files.

If a reference conflicts with this skill or another approved standard, explain the conflict and ask the user before proceeding.

## 24. Mandatory Templates and Configuration

Every provided template is mandatory and must be used when applicable. Never ignore, skip, or replace an existing template with a custom implementation. Read the relevant template before implementing the part it governs; references follow the progressive consultation rule in Mandatory References (§23).

### Template Manifest

- The scaffold copies all 37 manifest templates automatically — do not copy them manually, and never overwrite an existing target file. The complete exact `templates/...` path list (composer/bootstrap/config/app code, exceptions, Helpers, ApiResponseTrait, SetLocale, base Controller, routes, Auth module, Models and UserFactory, `PassportClientSeeder`, the test suite, and `templates/README.md`) is binding and maintained in `references/verification.md` §2.1.
- Templates to adapt when implementing modules (not copied by the scaffold): `templates/routes/module-routes.php` — approved structure for each module route file (see Routes); `templates/app/Enums/ExampleEnum.php` — approved example for PHP Backed Enums (see PHP Enums); `templates/app/Jobs/ExampleJob.php` — approved example for queued Jobs: constructor queue assignment, retry/backoff/timeout defaults, and after-commit dispatch (see Jobs and Queues).
- Optional Social Login templates (6 exact paths — `config/social.php`, the `social_accounts` table migration renamed with the current timestamp when copying, `SocialAccount.php`, `SocialLoginRequest.php`, `LinkProviderRequest.php`, `SocialLoginTest.php` — listed with their targets in `references/verification.md` §2.3, with the implementation standard in `references/authentication.md` (Social Login (Socialite))): adapt only when the project requirements explicitly request the feature; never copied by the scaffold, and never added to `templates/composer.json`.

If a target file already exists, follow the 4-step existing-file conflict protocol (`references/verification.md` §2.4): inspect its content, compare it with the approved template, do not silently overwrite it, explain any conflict and ask the user before proceeding. Never modify approved templates or standards without the user's explicit approval, and do not consider a template optional unless the user explicitly approves that exception.

## 25. Verification

After creating the standardized foundation, run the full Verification Audit Checklist — all 31 items, numbered `25.1`–`25.31`, maintained in `references/verification.md` §3: the Projects Workspace location; PHP and Laravel requirements; Composer configuration and installation; all mandatory templates applied; exactly one User model and UserFactory; the project `README.md`; `docs/DATABASE_DOCUMENTATION.md`; `docs/IMPLEMENTATION_PLAN.md`; route configuration, API prefix, and authentication middleware placement; the MySQL environment and authentication configuration; the token lifecycle, native password reset, default Register endpoint, and native email verification lifecycles (including the `laravel/fortify` absence and the uuid signed route); the public authentication configuration; centralized exception handling; rate limiting; the authorization configuration; approved middleware and locale; the Helpers autoload; the followed references and architecture; runnability without configuration or syntax errors; the testing phase per `references/testing.md`; file-storage post-commit safety; the queued-jobs contract; honest reporting of missing dependencies, environment limitations, or failed commands; and running the Project Completion Gate as the final verification step, never handing off a `BLOCKED` project. Under delegation, the read-only `backend-verifier` audits this checklist item by item with evidence (`references/delegation-protocol.md`).

Do not claim that the project or an endpoint works unless it has actually been tested.

## 26. Project Completion Gate

Never consider a project created or READY just because its files and code have been generated. Generated code alone is never sufficient. Every project has exactly two possible completion states: `READY` and `BLOCKED`. The state is determined only by the gate below.

### Gate Criteria

A project is `READY` only when ALL of the following are true:

1. All Backend Skill requirements are fully implemented.
2. Composer and all dependencies are installed successfully.
3. Database setup, migrations, seeders, and required configurations are completed.
4. All routes, authentication, and integrations work correctly.
5. Swagger and all required documentation are generated and verified.
6. The complete required test suite passes.
7. The application boots and runs successfully.

### BLOCKED State

If anything is incomplete or failing, the project MUST remain `BLOCKED`: never report a `BLOCKED` project as `READY` or complete; never hand off a `BLOCKED` project to the Frontend Team or any other team; report the failing gate criteria explicitly, with the actual error or missing item for each one.

### Running the Gate

- Run `scripts/completion-gate.sh <project-folder-name>` as the final workflow step, after all implementation, documentation, and testing work is finished. The script verifies every machine-checkable criterion (Composer installation, configuration, migrations, routes, Swagger generation, documentation files — including that `docs/API_DOCUMENTATION.md` starts with the Public Authentication Configuration section carrying the seeded client's database values — approved structure checks, the complete test suite, and a boot and HTTP smoke test of the public documentation endpoint returning the documentation beginning with that section) and prints the verdict: exit code 0 means `READY`, any other result means `BLOCKED` with the failure list.
- Read the failure list, fix the actual root causes, and re-run the gate until it passes. Do not weaken or skip checks to make the gate pass.
- The script does not replace judgment: criteria 1 and 4 (full requirement coverage; routes, authentication, and integrations working correctly) and documentation accuracy under criterion 5 must be confirmed through the Verification section (§25) before reporting `READY`.
- Report the final state explicitly as `READY` or `BLOCKED`. A project with no completed gate report is `BLOCKED` by default.

## 27. Important Restrictions

- Never invent business requirements.
- Never invent architecture or additional layers.
- Never create extra Controllers or Services without approval.
- Never wrap Controller actions in try/catch blocks: every failure is an exception that propagates to the central `ApiExceptionHandler` (see `references/api-standards.md`, Centralized Exception Handling).
- Never return HTTP responses or envelopes from a Service: signal business failures by throwing `App\Exceptions\BusinessException`, and leave rendering to the central handler.
- Never apply authentication middleware (`auth:api`) inside a Controller constructor; apply it at the module route group level in the module's route file.
- Never use SoftDeletes.
- Never use database ENUM columns.
- Never use a different API response format.
- Never use database IDs as public API identifiers.
- Never skip transactions for database write operations.
- Never remove, weaken, or bypass the approved rate limiters (see Rate Limiting under Authentication and `references/api-standards.md`, Rate Limiting).
- Never use SQLite as the default database.
- Automatically create the project's MySQL database if it does not exist, without asking for approval.
- Never skip mandatory templates or references.
- Never run tests against the main project database.
- Never delete or overwrite a stored file before its related database transaction commits.
- Never use a queued job where the API response depends on the operation's result, and never implement asynchronous work the business requirements do not demand (see Jobs and Queues).
- Never specify a job's queue at a dispatch location: every Job defines its queue in its constructor through `$this->onQueue()` (see Jobs and Queues).
- Never dispatch a job whose target rows are created inside an uncommitted transaction; jobs carry `$afterCommit = true` so the dispatch defers until commit (see Jobs and Queues).
- Never consider a project `READY`, report it complete, or hand it off to the Frontend Team or other teams while any Project Completion Gate criterion is incomplete or failing.
- Never modify approved standards without explicit approval.

## 28. Jobs and Queues

Queued jobs are an optional, requirements-driven capability built on Laravel's own queue layer. The framework ships the complete infrastructure in every project: the `jobs`, `job_batches`, and `failed_jobs` tables migrate with the Laravel skeleton, `QUEUE_CONNECTION=database` is the approved default queue connection, and `QUEUE_CONNECTION=sync` stays in `phpunit.xml` for the test suite. No additional package is required or approved.

- Use a queued job only when asynchronous execution provides real value (slow external I/O, heavy generation, delayed or retryable work); synchronous execution inside the module Service remains the default, and jobs are never a default architectural layer. Decide from the stated business requirements only — never invent asynchronous work.
- Every Job class lives in `app/Jobs` (`App\Jobs`), follows the approved example template `templates/app/Jobs/ExampleJob.php`, and MUST assign its queue in its constructor through `$this->onQueue()`. Never specify the queue at a dispatch location — the queue is the job's own contract, defined exactly once in its constructor. Dispatching happens from the owning Service; Controllers never dispatch jobs.
- Every job declares its execution contract explicitly (`$tries = 3`, `$backoff = [30, 120]`, `$timeout = 300` by default, with justified per-job customization), must be idempotent because queues deliver at-least-once, and carries `$afterCommit = true` so a dispatch inside an uncommitted `DB::transaction()` defers until commit. Every `$timeout` must stay below the queue connection's `retry_after` (the skeleton's 90-second `database` default is too small for the approved timeout defaults), so a project adopting jobs raises `retry_after` above its largest timeout as part of the jobs integration.
- When a project uses jobs, the worker command consuming every queue the project uses (in priority order) must be documented in the project `README.md` — the main agent documents it when integrating the jobs that use the queues; a queue no worker consumes silently accumulates unfinished jobs.
- Job-related tests never depend on a real worker: they fake the queue or bus (`Queue::fake()` / `Bus::fake()`), assert the pushed job and its constructor-assigned queue, and test `handle()` logic directly (see Jobs and Queues and `references/testing.md`).

Follow `references/jobs-and-queues.md` for the complete standard, and follow `references/testing.md` for the surrounding test rules.
