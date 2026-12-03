# Project Verification and Template Manifest

This file governs Workflow Step 18: the main agent's read-only Pre-Verification Self-Check, the scaffold-copied Template Manifest (SKILL.md §24), and the full SKILL.md §25 Verification Audit checklist consumed by the main agent and the read-only `backend-verifier`.
The Project Completion Gate itself (SKILL.md §26, `scripts/completion-gate.sh`) remains defined in SKILL.md; this file ends where the gate begins.

## Table of Contents

- [1. Pre-Verification Self-Check (Workflow Step 18)](#1-pre-verification-self-check-workflow-step-18)
  - [(a) Plan Status Sweep](#a-plan-status-sweep)
  - [(b) Database Documentation Coverage](#b-database-documentation-coverage)
  - [Failure Resolution Ownership](#failure-resolution-ownership)
- [2. Scaffold-Installed Template Manifest (SKILL.md §24)](#2-scaffold-installed-template-manifest-skillmd-24)
  - [2.1 Scaffold-copied templates (37)](#21-scaffold-copied-templates-37)
  - [2.2 Module adaptation templates (3)](#22-module-adaptation-templates-3)
  - [2.3 Optional Social Login templates (6)](#23-optional-social-login-templates-6)
  - [2.4 Existing-file conflict protocol](#24-existing-file-conflict-protocol)
- [3. Verification Audit Checklist (SKILL.md §25)](#3-verification-audit-checklist-skillmd-25)

## 1. Pre-Verification Self-Check (Workflow Step 18)

Run the self-check once, immediately before the verification audit. It is a read-only main-agent pre-filter with exactly two checks; if either check fails, resolve the failure first (see Failure Resolution Ownership), then run the verification audit (Section 3). The self-check never replaces or duplicates the depth of the audit checklist (SKILL.md §25).

The step also requires the verification audit itself to confirm that the database documentation file exists and accurately represents the actual database schema, and that every task in `docs/IMPLEMENTATION_PLAN.md` is implemented, tested, and marked `Completed` — covered by checklist items 25.7 and 25.8.

### (a) Plan Status Sweep

Every task row in `docs/IMPLEMENTATION_PLAN.md` must read `Completed` except rows for workflow steps that are still genuinely active or pending at this point (the verification audit and the Completion Gate). A row whose work is already done but not marked `Completed` is stale — update it first (`docs/IMPLEMENTATION_PLAN.md` is main-agent-owned).

### (b) Database Documentation Coverage

List the live table names of the project database with one read-only `information_schema` query, excluding the migrator's own `migrations` bookkeeping table, and confirm every name appears in `docs/DATABASE_DOCUMENTATION.md`. Check name presence only, never schema details.

### Failure Resolution Ownership

- Stale plan statuses are fixed directly by the main agent regardless of whether delegation is active (`docs/IMPLEMENTATION_PLAN.md` is main-agent-owned).
- A database-documentation coverage gap goes to the `backend-docs-generator` for reconciliation when delegation is active, and is handled by the main agent otherwise (`docs/DATABASE_DOCUMENTATION.md` is Docs-Generator-owned while delegation is active).

## 2. Scaffold-Installed Template Manifest (SKILL.md §24)

Every provided template is mandatory and must be used when applicable. Never ignore, skip, or replace an existing template with a custom implementation. Read the relevant template before implementing the part it governs; references follow the progressive consultation rule in SKILL.md §23.

### 2.1 Scaffold-copied templates (37)

Templates the scaffold copies automatically (do not copy them manually):

- `templates/composer.json`
- `templates/bootstrap/app.php`
- `templates/bootstrap/providers.php`
- `templates/config/app.php`
- `templates/config/auth.php`
- `templates/config/oauth.php`
- `templates/config/rate_limiting.php`
- `templates/app/Providers/AppServiceProvider.php`
- `templates/app/Exceptions/ApiExceptionHandler.php`
- `templates/app/Exceptions/BusinessException.php`
- `templates/app/Helpers/Helpers.php`
- `templates/app/Traits/ApiResponseTrait.php`
- `templates/app/Http/Middleware/SetLocale.php`
- `templates/app/Http/Controllers/Controller.php`
- `templates/routes/api1.php`
- `templates/routes/documentation.php`
- `templates/routes/v1/auth.php`
- `templates/app/Http/Controllers/V1/DocumentationController.php`
- `templates/app/Http/Controllers/V1/AuthController.php`
- `templates/app/Services/V1/AuthService.php`
- `templates/app/Http/Requests/V1/Auth/LoginRequest.php`
- `templates/app/Http/Requests/V1/Auth/RegisterRequest.php`
- `templates/app/Http/Requests/V1/Auth/ForgotPasswordRequest.php`
- `templates/app/Http/Requests/V1/Auth/ResetPasswordRequest.php`
- `templates/app/Models/User.php`
- `templates/app/Models/Role.php`
- `templates/app/Models/Permission.php`
- `templates/database/factories/UserFactory.php`
- `templates/database/seeders/PassportClientSeeder.php`
- `templates/tests/TestCase.php`
- `templates/tests/Feature/V1/AuthTest.php`
- `templates/tests/Feature/V1/RegisterTest.php`
- `templates/tests/Feature/V1/PasswordResetTest.php`
- `templates/tests/Feature/V1/EmailVerificationTest.php`
- `templates/tests/Feature/V1/ExceptionHandlingTest.php`
- `templates/tests/Feature/V1/DocumentationTest.php`
- `templates/README.md`

### 2.2 Module adaptation templates (3)

Templates to adapt when implementing modules (not copied by the scaffold):

- `templates/routes/module-routes.php` — approved structure for each module route file (see SKILL.md §7, Routes).
- `templates/app/Enums/ExampleEnum.php` — approved example for PHP Backed Enums (see SKILL.md §13, PHP Enums).
- `templates/app/Jobs/ExampleJob.php` — approved example for queued Jobs: constructor queue assignment, retry/backoff/timeout defaults, and after-commit dispatch (see SKILL.md §28, Jobs and Queues).

### 2.3 Optional Social Login templates (6)

Optional feature templates (adapt only when the project requirements explicitly request the feature; never copied by the scaffold, and never added to `templates/composer.json`):

- `templates/config/social.php` — Social Login provider allowlist and defaults (see `references/authentication.md`, Social Login (Socialite)).
- `templates/database/migrations/2024_01_01_000001_create_social_accounts_table.php` — `social_accounts` table; rename with the current timestamp when copying.
- `templates/app/Models/SocialAccount.php` — the social identity model.
- `templates/app/Http/Requests/V1/Auth/SocialLoginRequest.php` — social login validation (access token or ID token + PKCE fields).
- `templates/app/Http/Requests/V1/Auth/LinkProviderRequest.php` — provider link validation.
- `templates/tests/Feature/V1/SocialLoginTest.php` — Social Login feature spec (Socialite facade mocked).

### 2.4 Existing-file conflict protocol

If a target file already exists:

1. Inspect its content.
2. Compare it with the approved template.
3. Do not silently overwrite it.
4. Explain any conflict and ask the user before proceeding.

Never modify approved templates or standards without the user's explicit approval. Do not consider a template optional unless the user explicitly approves that exception.

## 3. Verification Audit Checklist (SKILL.md §25)

After creating the standardized foundation, verify every item below. The `backend-verifier` audits this checklist item by item, with a `PASS`/`FAIL`/`UNVERIFIABLE` verdict and evidence for each (see the Report Status Contract in `references/delegation-protocol.md`).

- **25.1** Verify the Laravel project was created in the configured Projects Workspace.
- **25.2** Verify the PHP and Laravel requirements.
- **25.3** Verify Composer configuration and dependency installation.
- **25.4** Verify all mandatory templates were applied.
- **25.5** Verify the project has exactly one User model and exactly one UserFactory: `app/Models/User.php` and `database/factories/UserFactory.php` exist; no `app/Models/V1` or `database/factories/V1` directory exists; the factory namespace is `Database\Factories` and it is linked to `App\Models\User` so `User::factory()` resolves through it; and no reference to `App\Models\V1\...` or `Database\Factories\V1\...` remains.
- **25.6** Verify `README.md` exists in the project root, was created from the approved template, and contains no unresolved placeholders.
- **25.7** Verify `docs/DATABASE_DOCUMENTATION.md` exists, matches the actual implemented database schema, and documents no tables, columns, or relationships that do not exist.
- **25.8** Verify `docs/IMPLEMENTATION_PLAN.md` exists, matches the actual implementation, and every task is implemented, tested, and marked `Completed`.
- **25.9** Verify the route configuration and API prefix.
- **25.10** Verify the authentication middleware placement: every protected module route group applies `auth:api` at the route level in its `routes/v1/` file, and no Controller constructor applies `$this->middleware('auth:api')`; per-action permission middleware remains in the Controllers.
- **25.11** Verify that `routes/api1.php` is the only skill-generated route file directly inside `routes/`, that every module route file is generated inside `routes/v1/`, and that `api1.php` requires every generated `routes/v1/` route file.
- **25.12** Verify the MySQL environment configuration.
- **25.13** Verify the authentication configuration: `config/auth.php` sets the default guard to `api` and defines the `api` guard with the `passport` driver and the `users` provider.
- **25.14** Verify the token lifecycle: the scaffold-installed Auth module, `config/oauth.php`, the `AppServiceProvider` TTL registration and Passport route hardening (only `POST /oauth/token` registered), and the seeded OAuth clients are in place, and the lifecycle feature tests (`tests/Feature/V1/AuthTest.php`: login code issuance, token exchange, refresh rotation, expiry, invalid refresh tokens, logout revoking both tokens, unused Passport routes returning 404) pass (see `references/authentication.md`, Token Lifecycle).
- **25.15** Verify the native password reset lifecycle: `ForgotPasswordRequest` and `ResetPasswordRequest` exist, the AuthService calls `Password::sendResetLink` / `Password::reset`, `ResetPassword::createUrlUsing()` is registered with `config('app.frontend_url')`, and the scaffold-installed `tests/Feature/V1/PasswordResetTest.php` passes (see `references/authentication.md`, Password Reset).
- **25.16** Verify the default Register endpoint: the public `register` route with `throttle:auth` exists, `RegisterRequest` validates the input with the `unique:users` email rule, `AuthService::register()` creates the user inside `DB::transaction()` and calls the native `sendEmailVerificationNotification()` after the commit, and the scaffold-installed `tests/Feature/V1/RegisterTest.php` passes (see `references/authentication.md`, Registration).
- **25.17** Verify the native email verification lifecycle: `app/Models/User.php` implements `MustVerifyEmail`, the signed `verification.verify` route with the `signed` middleware uses the `{uuid}` parameter (Route, Controller, and Service all resolve the user by uuid), `VerifyEmail::createUrlUsing()` is registered in the `AppServiceProvider` so the emailed links carry the uuid, `InvalidSignatureException` is rendered by the central handler, `laravel/fortify` is absent from `composer.json` and no `config/fortify.php` exists (Fortify is not part of the approved architecture; a second `verification.verify` route would hijack every emailed verification link), and the scaffold-installed `tests/Feature/V1/EmailVerificationTest.php` passes (see `references/authentication.md`, Email Verification).
- **25.18** Verify the public authentication configuration: `docs/API_DOCUMENTATION.md` starts with the Public Authentication Configuration section (first line `## Public Authentication Configuration`) whose `client_id` and `redirect_uri` match the seeded First Party PKCE Client in the database, plus `code_challenge_method: S256` and no secret; the `DocumentationController` rebuilds that leading section from the database at request time so the response carries the runtime values; and the scaffold-installed `tests/Feature/V1/DocumentationTest.php` passes.
- **25.19** Verify the centralized exception handling: `bootstrap/app.php` renders every API and OAuth exception through the approved `App\Exceptions\ApiExceptionHandler` via a single render callback, `app/Exceptions/ApiExceptionHandler.php` and `app/Exceptions/BusinessException.php` exist from the approved templates, generated Controllers contain no try/catch blocks, Services throw `BusinessException` for business failures instead of returning HTTP responses, and the scaffold-installed `tests/Feature/V1/ExceptionHandlingTest.php` passes (see `references/api-standards.md`, Centralized Exception Handling).
- **25.20** Verify the rate limiting: `bootstrap/app.php` enables `throttleApi()`, the `AppServiceProvider` defines the `api`, `auth`, `password_reset`, and `email_resend` limiters, `config/rate_limiting.php` is installed with the approved keys, the login and register routes carry `throttle:auth`, the reset routes carry `throttle:password_reset`, the resend route carries `throttle:email_resend`, and the rate-limiting tests in `tests/Feature/V1/AuthTest.php`, `RegisterTest.php`, `PasswordResetTest.php`, and `EmailVerificationTest.php` pass (see `references/api-standards.md`, Rate Limiting).
- **25.21** Verify the authorization configuration: `config/permission.php` imports and references `App\Models\Role` and `App\Models\Permission`, and both model files exist in `app/Models`.
- **25.22** Verify the approved middleware and locale configuration.
- **25.23** Verify the Helpers autoload configuration.
- **25.24** Verify that the approved references and architecture have been followed.
- **25.25** Verify that the project can run without configuration or syntax errors.
- **25.26** Verify the testing phase was completed following `references/testing.md`: the isolated test environment is configured, Feature Tests exist for the implemented modules, and the complete test suite passes.
- **25.27** When the project implements file uploads or stored files, verify file operations follow `references/file-storage.md`: database references match stored paths, and no files are deleted or overwritten before their related transaction commits.
- **25.28** When the project implements queued jobs, verify every `app/Jobs/*.php` job assigns its queue in its constructor through `$this->onQueue()` — exactly once — and declares its `tries` (or a `retryUntil()` window), `backoff`, `timeout`, and `$afterCommit = true` contract with every `timeout` below the queue connection's `retry_after`, that no dispatch location specifies a queue, that jobs carry idempotent `handle()` logic and dispatch only from the owning Services, that job-related tests use `Queue::fake()` / `Bus::fake()` instead of a real worker, that `phpunit.xml` keeps `QUEUE_CONNECTION=sync`, and that the project README documents the worker command consuming every queue the project uses (see `references/jobs-and-queues.md`).
- **25.29** Report any missing dependencies, environment limitations, or failed commands honestly.
- **25.30** Run the Project Completion Gate (`scripts/completion-gate.sh <project-folder-name>`) as the final verification step. The project is `READY` only when every gate criterion in the Project Completion Gate section (SKILL.md §26) passes; otherwise it remains `BLOCKED`.
- **25.31** Never hand off a `BLOCKED` project to the Frontend Team or any other team.

Do not claim that the project or an endpoint works unless it has actually been tested.
