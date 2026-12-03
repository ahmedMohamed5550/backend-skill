# Backend Skill

Company-approved Laravel backend standards packaged as a Claude Code skill (`.claude/skills/backend-skill/`) plus four project-level subagents (`.claude/agents/`). Given a set of business requirements, the skill generates a standardized Laravel 13 API project — scaffolded, implemented, tested, documented, audited, and finally gated to a machine-verified `READY` or `BLOCKED` verdict.

- **Entry point chain:** user request → `CLAUDE.md` → `.claude/skills/backend-skill/SKILL.md` → the references, templates, scripts, and agents it links.
- **Source of truth:** `SKILL.md`. Nothing in this repository overrides it; conflicts must be resolved by asking the user, never silently.

---

## Table of Contents

1. [What the Skill Does](#1-what-the-skill-does)
2. [Technology Stack](#2-technology-stack)
3. [Complete File Tree](#3-complete-file-tree)
4. [File-by-File Responsibility](#4-file-by-file-responsibility)
   - [Root files](#41-root-files)
   - [SKILL.md section map](#42-skillmd-section-map)
   - [`references/` — mandatory standards](#43-references--mandatory-standards)
   - [`scripts/` — executable tooling](#44-scripts--executable-tooling)
   - [`templates/` — approved project files](#45-templates--approved-project-files)
   - [Local database configuration](#46-local-database-configuration)
   - [`.claude/agents/` — subagent definitions](#47-claudeagents--subagent-definitions)
5. [The Agents](#5-the-agents)
6. [The Complete Workflow](#6-the-complete-workflow)
   - [Phase overview](#61-phase-overview)
   - [The scaffold (`scaffold.sh`)](#62-the-scaffold-scaffoldsh)
   - [Parallel Delegation Protocol](#63-parallel-delegation-protocol)
   - [Integration Sequence (join barrier)](#64-integration-sequence-join-barrier)
   - [Post-integration: testing, documentation, verification](#65-post-integration-testing-documentation-verification)
   - [Wire-up Manifest](#66-wire-up-manifest)
   - [Report Status Contract](#67-report-status-contract)
7. [Verification and the Completion Gate](#7-verification-and-the-completion-gate)
8. [Key Rules and Constraints](#8-key-rules-and-constraints)
9. [What a Generated Project Looks Like](#9-what-a-generated-project-looks-like)
10. [Maintaining and Extending the Skill](#10-maintaining-and-extending-the-skill)

---

## 1. What the Skill Does

The skill turns Claude Code into a **Senior Laravel Backend Developer** that produces identical, company-approved backend foundations. It is built around four principles:

- **One approved foundation.** Every project starts from the same architecture, dependencies, templates, configuration, and setup sequence. No invented architecture, no alternative patterns, no overengineering.
- **Requirements-driven implementation.** Business modules are derived only from the user's stated requirements; the skill never invents business rules, names, or credentials.
- **Delegated, serialized execution.** A single main agent orchestrates; independent module generation, testing, markdown documentation, and auditing are delegated to specialized subagents with strict file ownership and one-command-at-a-time serialization.
- **No unverified "done".** A project is never complete because its files exist. It is `READY` only when `scripts/completion-gate.sh` passes every machine check; otherwise it stays `BLOCKED` and is never handed to the Frontend Team or any other team.

**How it works, in one paragraph:** the main agent follows `SKILL.md`, consulting its mandatory references progressively — each one read before implementing the part it governs (SKILL.md §23) — validates the developer's `local.config.json`, derives project/database names from the requirements, and runs `scripts/scaffold.sh` in the background to create the Laravel skeleton and apply every approved template (Auth module, Passport PKCE token lifecycle, Spatie authorization, rate limiting, centralized exception handling, tests). While the scaffold runs, independent business modules are generated in parallel by `backend-module-builder` instances. After a join barrier, the main agent integrates everything (lint, migration renames, route wiring, seeders, migrate, seed), then dispatches `backend-test-runner` (full suite on an isolated MySQL test database) and `backend-docs-generator` (the two markdown documentation files) in parallel. Fix–run cycles repeat until the suite passes and documentation is settled, a read-only `backend-verifier` audits the SKILL.md §25 checklist until `CLEAN`, and finally `scripts/completion-gate.sh` delivers the `READY`/`BLOCKED` verdict.

## 2. Technology Stack

| Component | Approved version |
|---|---|
| PHP | `^8.4` |
| Laravel Framework | `^13.0` |
| Authentication | Laravel Passport `^13` (OAuth 2.0 authorization code + PKCE, public first-party client) |
| Authorization | Spatie Laravel Permission `^6.0` (mandatory in every project) |
| API documentation | darkaonline/l5-swagger `^8.6` (`@OA` PHPDoc annotations, not attributes) |
| Testing | PHPUnit `^12.0` (Pest is forbidden) |
| Queues | Laravel's own queue layer — `database` connection default; no additional packages (jobs are requirement-driven) |
| Database | MySQL — mandatory default; SQLite is forbidden (including for tests) |

The full approved dependency list (44 production, 10 dev packages) lives in `templates/composer.json` and `references/dependencies.md`. Optional dependencies (`laravel/socialite`, `socialiteproviders/manager`) are never part of the base scaffold.

## 3. Complete File Tree

```text
backend-skill-project/               ← the skill workspace (this repository)
├── CLAUDE.md                        ← project instructions; directs Claude to the skill
├── README.md                        ← this document
└── .claude/
    ├── agents/                      ← project-level subagent definitions (Claude Code Agent tool)
    │   ├── backend-module-builder.md
    │   ├── backend-docs-generator.md
    │   ├── backend-test-runner.md
    │   └── backend-verifier.md
    └── skills/
        └── backend-skill/           ← THE SKILL
            ├── SKILL.md             ← main skill: workflow + all standards (28 sections)
            ├── local.config.json    ← developer's real MySQL credentials (git-ignored)
            ├── local.config.example.json  ← approved structure template
            ├── references/          ← 15 mandatory per-domain standards
            │   ├── architecture.md
            │   ├── api-standards.md
            │   ├── api-documentation.md
            │   ├── authentication.md
            │   ├── database.md
            │   ├── delegation-protocol.md ← full parallel delegation protocol (subagent execution)
            │   ├── dependencies.md
            │   ├── file-storage.md
            │   ├── helpers-and-traits.md
            │   ├── jobs-and-queues.md
            │   ├── localization.md
            │   ├── models.md
            │   ├── swagger.md
            │   ├── testing.md
            │   └── verification.md  ← step-18 self-check, template manifest, §25 audit checklist
            ├── scripts/             ← executable tooling (7 files)
            │   ├── config.sh              ← workspace path resolution
            │   ├── scaffold.sh            ← complete foundation setup (9 steps)
            │   ├── completion-gate.sh     ← READY/BLOCKED verdict (9 checks)
            │   ├── local-config.sh        ← bash loader for local.config.json
            │   ├── read-local-config.php  ← strict validator for local.config.json
            │   ├── rewrite-package-model-imports.php ← idempotent package-model-import rewriter
            │   └── write-env-db.php       ← safe .env database-block writer
            └── templates/           ← 46 approved project files (37 scaffold-copied + 3 adapt + 6 optional)
                ├── README.md              ← project README template
                ├── composer.json
                ├── bootstrap/
                │   ├── app.php
                │   └── providers.php
                ├── config/
                │   ├── app.php
                │   ├── auth.php
                │   ├── oauth.php
                │   ├── rate_limiting.php
                │   └── social.php            (optional: Social Login)
                ├── routes/
                │   ├── api1.php
                │   ├── documentation.php
                │   ├── module-routes.php     (adapt per module)
                │   └── v1/
                │       └── auth.php
                ├── app/
                │   ├── Enums/
                │   │   └── ExampleEnum.php   (adapt per enum)
                │   ├── Jobs/
                │   │   └── ExampleJob.php    (adapt per job)
                │   ├── Exceptions/
                │   │   ├── ApiExceptionHandler.php
                │   │   └── BusinessException.php
                │   ├── Helpers/
                │   │   └── Helpers.php
                │   ├── Providers/
                │   │   └── AppServiceProvider.php
                │   ├── Traits/
                │   │   └── ApiResponseTrait.php
                │   ├── Http/
                │   │   ├── Middleware/
                │   │   │   └── SetLocale.php
                │   │   ├── Controllers/
                │   │   │   ├── Controller.php
                │   │   │   └── V1/
                │   │   │       ├── AuthController.php
                │   │   │       └── DocumentationController.php
                │   │   └── Requests/V1/Auth/
                │   │       ├── LoginRequest.php
                │   │       ├── RegisterRequest.php
                │   │       ├── ForgotPasswordRequest.php
                │   │       ├── ResetPasswordRequest.php
                │   │       ├── SocialLoginRequest.php   (optional)
                │   │       └── LinkProviderRequest.php  (optional)
                │   ├── Models/
                │   │   ├── User.php
                │   │   ├── Role.php
                │   │   ├── Permission.php
                │   │   └── SocialAccount.php             (optional)
                │   └── Services/V1/
                │       └── AuthService.php
                ├── database/
                │   ├── factories/
                │   │   └── UserFactory.php
                │   ├── migrations/
                │   │   └── 2024_01_01_000001_create_social_accounts_table.php  (optional)
                │   └── seeders/
                │       └── PassportClientSeeder.php
                └── tests/
                    ├── TestCase.php
                    └── Feature/V1/
                        ├── AuthTest.php
                        ├── RegisterTest.php
                        ├── PasswordResetTest.php
                        ├── EmailVerificationTest.php
                        ├── ExceptionHandlingTest.php
                        ├── DocumentationTest.php
                        └── SocialLoginTest.php           (optional)
```

**Generated projects are never created inside this repository.** `scripts/config.sh` resolves `PROJECTS_DIR` to the parent of this workspace, so every project is created at `<parent-of-this-repo>/<project-folder-name>`.

## 4. File-by-File Responsibility

### 4.1 Root files

| File | Responsibility |
|---|---|
| `CLAUDE.md` | Project instructions. Establishes the Senior Laravel Backend Developer role, mandates reading `.claude/skills/backend-skill/SKILL.md` and all linked references, forbids inventing standards or architectures, requires asking the user when essential requirements are unclear, defines the project-creation duties, and mandates keeping this README synchronized with the actual skill implementation in the same task (README Synchronization). Declares the Backend Skill the source of truth. |
| `README.md` | This document — orientation and maintenance guide for the skill itself. Not part of the workflow. |

### 4.2 SKILL.md section map

`SKILL.md` (401 lines) is the entry point and source of truth for the standards; the complete delegation protocol, the verification checklist, and the template manifest are maintained in the Tier-3 references (`references/delegation-protocol.md`, `references/verification.md`). Its 28 sections:

| § | Section | Governs |
|---|---|---|
| 1 | Role and Objective | Senior backend developer role; never invent architecture/standards. |
| 2 | Project Creation Workflow | The 19 workflow steps; Execution Guidance (background scaffold, no artisan before Composer finishes, no piping Composer output, `dump-autoload` after autoload changes, never `passport:install` on existing oauth tables); the **Parallel Delegation Protocol** binding summary (trigger, main-agent permanent boundary) — the complete protocol lives in `references/delegation-protocol.md`. |
| 3 | Implementation Plan Requirement | `docs/IMPLEMENTATION_PLAN.md` — dynamic plan, `Pending`/`In Progress`/`Completed` statuses, never presented for approval, must end with a `Completion Gate Verification` task. |
| 4 | Technology Stack | PHP ^8.4, Laravel ^13, MySQL, Passport, L5-Swagger, Spatie. |
| 5 | Workspace and Project Location | Projects created alongside (never inside) the skill workspace; paths from `scripts/config.sh`. |
| 6 | Project Architecture | V1 namespaces/directories except Models (`App\Models`) and factories (`Database\Factories`); Jobs in `App\Jobs`; module rules (1 Controller + 1 Service + 2 Resources); single `App\Models\User`; no Base Models/Repositories. |
| 7 | Routes | `routes/api1.php` + `routes/v1/*`; `api/v1` prefix; route-group-level `auth:api`; public-endpoint list; standard six module endpoints; static paths before `{uuid}`. |
| 8 | Database Standards | `id`/`uuid`/timestamps on every table; UUID via `boot()` + `creating` hook (no `HasUuids`); naming; nullable business columns; FK `ON DELETE CASCADE`; no SoftDeletes; UUID public identifiers. |
| 9 | Default Database Configuration | Name derivation (kebab-case folder → snake_case database); `local.config.json` rules; never ask/guess credentials; never touch pre-existing databases. |
| 10 | Database Transactions | `DB::transaction()` for every write operation. |
| 11 | Delete Operations | Single delete by UUID; all-or-nothing bulk delete; no bulk update. |
| 12 | Requests and Resources | Form Requests only when validation is required; exactly List + Show Resources; Auth/Documentation exceptions. |
| 13 | PHP Enums | Backed enums in `app/Enums`; string storage; never DB ENUM columns. |
| 14 | API Responses | `ApiResponseTrait::apiResponse()` envelope only; central exception handling; no try/catch in Controllers; `BusinessException` from Services. |
| 15 | List Operations | Pagination/sorting/filtering; `per_page`/`sortBy`/`sortDirection` defaults; paginator structure nested in `data`; sort whitelist. |
| 16 | Helpers and Traits | The four approved Helpers methods; only `Helpers.php` in `autoload.files`; no `UtilityHelper`/`FileHelper`/`Constants`. |
| 17 | Localization | `en` default and fallback; no `lang/` directory by default; English literals; `SetLocale` middleware; generating additional languages only when explicitly requested. |
| 18 | Authentication | Passport token lifecycle (auth code + PKCE, refresh rotation, logout revoking both tokens); scaffold-installed Auth module; Register/Password Reset/Email Verification lifecycles; Public Authentication Configuration exposure; `config/oauth.php` TTLs; optional Socialite and Phone OTP (Twilio). |
| 18a | Rate Limiting (sub-section) | The `api`, `auth`, `password_reset`, `email_resend` limiters + Passport's `throttle` on `/oauth/token`; `config/rate_limiting.php`; 429 envelope with throttle headers; inert `otp_*` keys. |
| 18b | Mandatory Authorization (sub-section) | Spatie everywhere; extended `App\Models` Role/Permission models; permission middleware per action. |
| 19 | API and Swagger Documentation Requirement | `docs/API_DOCUMENTATION.md` must start with the **Public Authentication Configuration** section; public `GET /api/v1/documentation` endpoint; Documentation module exception; Swagger consistency. |
| 20 | Database Documentation Requirement | `docs/DATABASE_DOCUMENTATION.md` — every actual table: purpose, columns, relationships, business rules. |
| 21 | Laravel Configuration | Approved `bootstrap/app.php`, providers, `config/{app,auth,oauth,rate_limiting}.php`, exceptions, Spatie config; no custom providers/aliases. |
| 22 | Composer Configuration | `templates/composer.json` is the source of truth; autoload rules; DB creation is the workflow's job, not Composer scripts. |
| 23 | Mandatory References | The 15-reference table with progressive per-task consultation and when each is used; conflicts go to the user. |
| 24 | Mandatory Templates and Configuration | Binding rules + pointers to the manifest of 37 scaffold-copied templates (`references/verification.md` §2.1), the adapt-templates (module routes, ExampleEnum, ExampleJob), the optional Social Login templates (§2.3), and the existing-file conflict procedure (§2.4: inspect → compare → never silently overwrite → ask). |
| 25 | Verification | The verification audit — the full `25.1`–`25.31` checklist maintained in `references/verification.md` §3, executed by the main agent / `backend-verifier` (single User model, auth config, token lifecycle, register/reset/verification lifecycles, exception handling, rate limiting, authorization wiring, middleware placement, docs, testing, file storage, queued jobs when implemented). |
| 26 | Project Completion Gate | The 7 gate criteria, the `READY`/`BLOCKED` states, and how to run `scripts/completion-gate.sh`. |
| 27 | Important Restrictions | The absolute "never" list (see [Key Rules](#8-key-rules-and-constraints)). |
| 28 | Jobs and Queues | Queued jobs as an optional, requirements-driven capability: jobs only when async execution provides real value; queue defined in the job constructor via `$this->onQueue()`, never at dispatch; the `App\Jobs` template contract with `$afterCommit = true` and timeouts below the connection's `retry_after`; framework queue infrastructure (skeleton `jobs`/`job_batches`/`failed_jobs` tables, `QUEUE_CONNECTION=database` default, `sync` in tests). |

### 4.3 `references/` — mandatory standards

| File | Responsibility |
|---|---|
| `architecture.md` | V1 directory/namespace layout per layer; module structure and the approved exceptions (Documentation, Auth); layer responsibilities; route file rules; database file locations; architectural restrictions (no Base Model, no SoftDeletes, no Repositories); the Service-injection pattern (constructor injection, explicit property named after the Service, no property promotion); Spatie roles/permissions architecture (permission naming, `permission:` middleware alias, route-level `auth:api`); the mandatory Role and Permission Management module; **Package Models Requiring Standard Columns** (extend Spatie models into `App\Models`, uuid in published migrations, never import vendor models). |
| `database.md` | Table structure (`$table->id()`, `uuid` unique, `timestamps()`); naming conventions; UUID generation pointer; column/constraint rules; `id` internal vs `uuid` public; index policy; relationships and FK cascades; transactions in the Service layer; `$fillable` rules; default database configuration pointer; **Default Admin User Seeder** and **Roles and Permissions Seeders** (Admin role gets all permissions; seeder re-runs re-sync; clear Spatie cache). |
| `models.md` | `App\Models` location (no V1 layer); the single User model and extended Spatie models; the canonical UUID `boot()`/`creating` hook example; mass assignment; relationships; forbidden behavior (`HasUuids`, SoftDeletes, Base Model); **factories in `database/factories` with the `Database\Factories` namespace** (never set `uuid` in a factory); UUID public identification. |
| `api-standards.md` | Versioning; Controller/Service split; Form Request policy; List/Show Resource policy; the exact `{message, status_code, data}` envelope; **dynamic response messages** (`{Module} created successfully.` etc.); delete operations; list operations (approved params, `orderBy` before `paginate`, `Resource::collection($items)->response()->getData(true)`, sort whitelist); DB writes; **Centralized Exception Handling** — the per-exception envelope mapping (ValidationException 422 with field errors, BusinessException own message/422 default, AuthenticationException 401, Spatie UnauthorizedException 403, InvalidSignatureException 403, HttpExceptionInterface status-mapped messages keeping throttle headers, unexpected Throwable 500 `An unexpected error occurred.`); route naming; **Rate Limiting** — limiter table, two-bucket email+IP pattern, 429 responses, Redis for multi-server counters; auth middleware placement; module actions beyond CRUD; permission naming convention. |
| `api-documentation.md` | The mandatory standard for `docs/API_DOCUMENTATION.md`: audience, output, source of truth (actual implementation only; unverifiable details marked `Not verified`), the required section order — **4.1 Public Authentication Configuration** (exact first line `## Public Authentication Configuration`; `client_id` + first `redirect_uri` resolved from the `oauth_clients` row named `First Party PKCE Client`, `revoked = false`; `code_challenge_method: S256`; ends with `---`) — then Project API Overview, Authentication, Permissions Overview, Modules Index, per-module documentation (A–J: action info, headers, path/query params, request body, validation, success/error responses, business workflow, related actions), CRUD coverage, additional actions, Resources, relationships, pagination, Swagger consistency, the generation workflow (resolve the seeded client from the DB before writing), maintenance triggers, and the final verification checklist. |
| `authentication.md` | The largest reference. Passport as default; guard configuration (`api` default, Spatie roles on the `api` guard); **Token Lifecycle** — the approved login flow (`POST /api/v1/auth/login` issues an authorization code via Passport's authorization server, `POST /oauth/token` exchanges code + `code_verifier` for the token pair, refresh rotates and revokes, logout revokes access + refresh, `me` profile); PKCE S256-only; public-client configuration discovery through the documentation; hard requirements (no manual tokens, no password/implicit grants, no secrets to frontends, no `User::createToken()` logins); **Passport route hardening** (`Passport::ignoreRoutes()` in `register()`, self-registered throttled `POST /oauth/token`, everything else 404); auth-endpoint rate limiting; response conventions (`/oauth/token` keeps OAuth wire format — the approved envelope exception); token lifetimes; **Password Reset** (native broker, neutral answer, `ResetPassword::createUrlUsing` frontend link, 429 broker throttle); **Registration** (201, unique email, native verification email after commit); **Email Verification** (native `MustVerifyEmail`, uuid-signed `verification.verify` route, `VerifyEmail::createUrlUsing`, no Fortify); **Social Login (Socialite)** — optional, two-level opt-in, providers/allowlist, access token vs ID token verification, account linking rules, `social_accounts` table, 10 integration steps with code; **Phone OTP** (optional, Twilio, unconfirmed decisions listed); **Passport 13 Setup Sequence** (the 5-command order, seeder-created clients, column contract); **Authentication Route Middleware** (route-level `auth:api`, the auth route table, 401-before-405 rule). |
| `localization.md` | `en` as the only default language and fallback; the default project ships **no `lang/` directory** and must not use `__('messages.*')`; where the English literals live (exception handler, Auth module, dynamic response messages); detecting requested languages strictly from stated requirements; the always-present `SetLocale` middleware; the 8-step procedure for adding explicitly requested languages (`lang:publish`, `messages.php` per locale, literal → key conversion, middleware list update, test coverage). |
| `helpers-and-traits.md` | `app/Helpers/Helpers.php` as the only autoloaded helper file; the four approved methods (`getBasicRequestParams`, `getPagination`, `getCurrentLang`, `checkPermissions`); `ApiResponseTrait` location and usage; excluded files (`UtilityHelper.php`, `FileHelper.php`, `Constants`). |
| `dependencies.md` | Stack versions and compatibility checking; the full **production dependency list** (Passport, Spatie, L5-Swagger, Telescope, Pulse, Reverb, Sanctum, Cashier, Stripe, Twilio, Sendgrid, Firebase, Google API, DomPDF/FPDF/FPDI, Excel/Openspout, `nyholm/psr7` declared directly for Passport's PSR-7 needs, etc.); dev dependencies (PHPUnit 12, Pint, Collision, …); **optional dependencies** (Socialite + manager — never in `templates/composer.json`); PSR-4 mappings; the single `autoload.files` entry; Composer script preservation; dependency add/remove/replace rules. |
| `swagger.md` | L5-Swagger with traditional `@OA` PHPDoc annotations (never attributes); every endpoint annotated (method, path, summary, params, request body, responses, Bearer auth); exact route paths and **exact permission names** in annotations — via `x={"required-permission": "..."}` plus the visible `description` format (`🔒 <b>Required permission:</b> <code>…</code>` or `🌐 <b>Public endpoint</b>`); approved examples (protected `store`, public `login`); the **merged single `@OA\Post` for `/oauth/token`** covering both grants (duplicate path+method annotations break `l5-swagger:generate`); auth-only endpoint shape; specifics for register/forgot/reset/verify/resend annotations. |
| `testing.md` | 16 sections: PHPUnit mandatory (no Pest); testing after the whole project; `tests/Feature/V1` + `tests/Unit/V1` layout; **test environment** (`phpunit.xml` is authoritative — replace sqlite with the `*_test` MySQL database, array session/cache/mail/queue drivers, `BCRYPT_ROUNDS=4`; create the test DB; mandatory pre-flight checks and a single smoke run); Feature test standards (JSON methods only, envelope + `status_code` assertions, CRUD coverage incl. mass-assignment and all-or-nothing bulk delete, business rules, auth/authz incl. rate-limit tests, status-code table); selective Unit tests; factories/seeders (`RefreshDatabase` + `public $seed = true` on the base TestCase); database isolation (never the main DB; verify the connection before destructive commands); **Passport authentication in tests** (real login + PKCE flow, never `User::createToken()`, `forgetGuards()` after revocation, contract of each scaffold-installed spec, OAuth client contract, verifier/challenge generation); time-dependent logic (`Carbon::setTestNow`, and the sanctioned OAuth-TTL exception: 1-second TTL override + `sleep(2)` + restore in `tearDown`); external services always mocked; file-storage testing; localization testing; failure handling and repair loop (never `--parallel`); final verification commands; completion requirements. |
| `file-storage.md` | Never delete/overwrite a file before its DB transaction commits; upload rules (validate first, **never build paths from user-supplied filenames**, unique random stored names, extension from validated content type, original name as DB metadata only); the ordered replacement sequence (store new → update DB in transaction → delete old only after commit); deletion after commit; explicit error handling/logging; storage-consistency rules applying to local disks and S3. |
| `jobs-and-queues.md` | Jobs as an optional, requirements-driven capability on Laravel's own queue layer (skeleton `jobs`/`job_batches`/`failed_jobs` tables, `QUEUE_CONNECTION=database` default — no additional packages); **Job vs synchronous execution** (queue only when async provides real value; the response-dependency and trivial-operation exclusions); **structure & dispatching** (`App\Jobs`, `Job` suffix, the ExampleJob template contract, thin `handle()` delegating to the Service, dispatch from the owning Service, never Controllers); **queue assignment** (`$this->onQueue()` in the constructor — never at a dispatch location; `default` plus justified named queues, lowercase snake_case; connection is project-level config, never per-job); **retry/backoff/timeout defaults** (`$tries = 3`, `$backoff = [30, 120]`, `$timeout = 300`, justified per-job customization; every `$timeout` below the connection's `retry_after` — the skeleton's 90-second database default must be raised at jobs integration); **failed jobs** (framework `failed_jobs` table, missing target exits early, `failed()` only when required); **queue workers** (the worker command lists every queue in priority order, restart on deploy, documented in the project README when jobs exist); **delayed jobs** (the one permitted dispatch-site modifier, state re-validation, `Carbon::setTestNow` testing); **chaining & batching** (`Bus::chain` / `Bus::batch`, `job_batches` table, orchestrated from Services); **unique jobs & idempotency** (at-least-once delivery, state re-checks, `ShouldBeUnique`/`WithoutOverlapping` only per requirements); **transaction safety** (`$afterCommit = true` default, no timing workarounds, jobs run their own `DB::transaction()`); **testing** (`Queue::fake()`/`Bus::fake()`, `assertPushedOn` verifying the constructor-assigned queue, `handle()` tested directly, no worker/sleep dependence). |

| `delegation-protocol.md` | The complete Parallel Delegation Protocol (subagent execution): orchestrator role and workflow-step mapping (steps 9–18); file and seeder ownership (main-agent-only shared files, the docs-generator's two-file boundary, the test-runner's edit-vs-execution boundary, `PassportClientSeeder` protection, no git worktrees); `.builder` migration staging with the `[8/9]` migrate isolation and the `php -l` degradation rule; delegation trigger, batching, and required dispatch contents (including the governing references); the join-barrier Integration Sequence steps 1–8 (workflow steps 13/15); the Global Command-Serialization Rule; post-integration delegation with the settled-implementation fix rule, the fix-run cycle, SendMessage reuse of the single instances, and the verification loop; the exact `SUITE STATUS`/`DOCS STATUS`/`VERIFY STATUS` report contract and `blockers: []` semantics; Swagger Quiet Windows A/B; the Impact-Based Regression Loop; the Wire-up Manifest; the seven dependency rules. |
| `verification.md` | Workflow Step 18 and the audit surface: the read-only Pre-Verification Self-Check ((a) Plan Status Sweep, (b) Database Documentation Coverage via one `information_schema` query excluding the `migrations` table) with delegation-active/inactive resolution ownership; the template manifest — all 37 scaffold-copied `templates/...` paths (§2.1), the 3 module-adaptation templates (§2.2), the 6 optional Social Login templates (§2.3), and the 4-step existing-file conflict protocol (§2.4); and the full SKILL.md §25 Verification Audit Checklist as items `25.1`–`25.31`. |

### 4.4 `scripts/` — executable tooling

| File | Responsibility |
|---|---|
| `config.sh` | Resolves and exports the workspace paths: `SKILL_DIR` (the skill folder), `SKILL_WORKSPACE_DIR` (this repository root), and `PROJECTS_DIR` (its parent — where generated projects are created). The single source of workspace paths; never hardcode them. |
| `scaffold.sh` | The complete foundation setup, `bash scaffold.sh <project-folder-name> [database-name]`. Preflight: verifies `composer`/`php`/`mysql` on PATH, loads and validates `local.config.json` (fails with setup instructions if missing/invalid), pings MySQL, refuses an existing non-empty database, refuses an existing project folder. Then executes steps [1/9]–[9/9] (see [The scaffold](#62-the-scaffold-scaffoldsh)). Contains 25 fail-loudly verification blocks — 21 after template application in step [2/9], 1 during `.env` configuration in step [3/9] (`QUEUE_CONNECTION=database`, the approved queue-connection default), and 3 after package publishing in step [7/9] — that confirm the installed configuration matches the approved templates (auth guard + provider, Passport TTL registration and `config/oauth.php` keys, Passport route hardening, the rate limiters, native password reset, native email verification, the register endpoint, centralized exception handling, Fortify absence, no `lang/` dir, no `__('messages.*')`, the PKCE client seeder, the DocumentationController exposure, `DatabaseSeeder`'s `App\Models\User` import, and the published `config/permission.php` pointing at the extended `App\Models` models; the absence of `app/Models/V1` / `database/factories/V1` is gate CHECK 07's check). Prints `Scaffold complete` and reminds that the project is `BLOCKED` until the gate passes. |
| `completion-gate.sh` | The final verdict machine, `bash completion-gate.sh <project-folder-name>`. Runs CHECK 01–09 (see [Completion Gate](#7-verification-and-the-completion-gate)); exit code `0` = `READY`, `1` = `BLOCKED` (failure list printed), `2` = environment error (missing project/php). Runs the full test suite and a live boot + HTTP smoke test of `GET /api/v1/documentation` (port override via `GATE_PORT`, Windows-safe process-tree cleanup via `taskkill`). |
| `local-config.sh` | Bash loader sourced by `scaffold.sh`. Calls `read-local-config.php`, parses its five output lines with `mapfile` (never `eval` — a password is data, never shell code), and exports `LOCAL_DB_HOST`, `LOCAL_DB_PORT`, `LOCAL_DB_USERNAME`, `LOCAL_DB_PASSWORD`. A missing `local.config.json` prints complete setup instructions and exits. |
| `read-local-config.php` | Strict validator for `local.config.json`: exactly one top-level `db` object with exactly `host`, `port` (JSON integer 1–65535), `username`, `password` (string, may be empty but the key must exist). Rejects control characters, single quotes (cannot live in a single-quoted dotenv value), and whitespace in host/username. On success prints the four values plus the `LOCAL_CONFIG_END` sentinel line (the sentinel keeps an empty password from being stripped by command substitution). On failure prints every problem plus the required JSON structure to STDERR and exits 1 — never guesses or defaults credentials. |
| `rewrite-package-model-imports.php` | Idempotent rewriter called twice by the scaffold (after template application and after the Spatie publish). (1) `DatabaseSeeder.php`: removes `WithoutModelEvents` (it suppresses the User model's `creating` hook, so seeded users lose their required uuid) and registers `PassportClientSeeder` — the authoritative creator of both OAuth clients (the skeleton's `use App\Models\User;` import already matches the approved model location). (2) `config/permission.php` (after publish): replaces Spatie's vendor model imports/mappings with `App\Models\Role` / `App\Models\Permission`. Written in PHP because the backslash-rich `sed` equivalents are shell-escape fragile. Exits 1 when any verification marker fails. |
| `write-env-db.php` | Writes the database block of the generated project's `.env` from environment variables (never argv — a password must not appear on a command line). Replaces the first active occurrence of each `DB_*` key in place (Laravel reads the FIRST occurrence), including commented-out skeleton defaults; quotes values only when needed and fails hard on single quotes/control characters; verifies every written line afterwards and warns about duplicate active keys. Replaced a former `sed` pipeline that could not safely carry passwords with metacharacters. |

### 4.5 `templates/` — approved project files

**A. Scaffold-copied automatically** (the §24 manifest — never copy manually):

| Template | Installed as | Responsibility |
|---|---|---|
| `composer.json` | `composer.json` | Approved dependency set (exact versions), PSR-4 mappings, `autoload.files` = only `app/Helpers/Helpers.php`, standard Laravel Composer scripts. |
| `bootstrap/app.php` | `bootstrap/app.php` | Laravel 13 bootstrap: routes `api1.php` under the `api/v1` prefix; Spatie middleware aliases; `SetLocale` appended to the api group; `$middleware->throttleApi()` baseline; middleware priority list with `SetLocale` **first** (locale must resolve before auth 401 / throttle 429); JSON rendering forced for `api/*` and `oauth/*`; a single render callback delegating every exception to `ApiExceptionHandler`. |
| `bootstrap/providers.php` | `bootstrap/providers.php` | Registers only `AppServiceProvider`. |
| `config/app.php` | `config/app.php` | Standard app config plus `frontend_url` (`FRONTEND_URL`, defaulting to `APP_URL`) — the target of the native password-reset email link. |
| `config/auth.php` | `config/auth.php` | Default guard `api`; `api` guard with the `passport` driver on the `users` provider; provider model `App\Models\User`; password broker 60-minute expiry / 60-second throttle. |
| `config/oauth.php` | `config/oauth.php` | OAuth token lifetimes: `access_token_expires_in` (minutes, default 15), `refresh_token_expires_in` (days, default 30), env-overridable. |
| `config/rate_limiting.php` | `config/rate_limiting.php` | Approved limits: `api_per_minute` (60), `auth_per_minute`/`auth_per_hour` (5/30), `password_reset_per_minute`/`_per_hour` (5/30), `email_resend_per_minute`/`_per_hour` (6/30), plus **inert reserved `otp_send_*` / `otp_verify_*` keys** for the optional OTP feature. |
| `app/Providers/AppServiceProvider.php` | same path | `register()`: `Passport::ignoreRoutes()` (route hardening — must run before any `boot()`). `boot()`: `Passport::tokensExpireIn()` / `refreshTokensExpireIn()` from `config/oauth.php`; self-registers the single `POST /oauth/token` route through Passport's `AccessTokenController` with `throttle`; `ResetPassword::createUrlUsing()` (frontend reset link with `token` + `email`); `VerifyEmail::createUrlUsing()` (signed `verification.verify` URL addressing the user by **uuid**); defines the four rate limiters — `api` (per user id / IP), `auth` and `password_reset` (independent per-normalized-email and per-IP buckets with per-minute and per-hour windows, tolerant of non-string email input), `email_resend` (per user id). |
| `app/Exceptions/ApiExceptionHandler.php` | same path | The central exception handler: one `match` classifying ValidationException / BusinessException / AuthenticationException / Spatie UnauthorizedException / InvalidSignatureException / HttpExceptionInterface / unexpected Throwable into the single approved envelope; status-mapped messages so framework internals ("No query results for model…") never reach clients; preserves throttle headers (`Retry-After`, `X-RateLimit-*`); returns `null` for non-API requests. |
| `app/Exceptions/BusinessException.php` | same path | The business-rule failure exception: user-facing message + HTTP status (422 default); rendered by the central handler as `{message, status_code, data: []}`. |
| `app/Helpers/Helpers.php` | same path | The four approved static helpers: `getBasicRequestParams` (`sortBy` default `id`, `per_page`, `sortDirection` default `desc`), `getPagination` (`paginate` param or 15), `getCurrentLang`, `checkPermissions`. |
| `app/Traits/ApiResponseTrait.php` | same path | The `apiResponse(string $message, int $status = 200, $data = [])` method producing the one approved JSON envelope. |
| `app/Http/Middleware/SetLocale.php` | same path | Reads `Accept-Language`, resolves against the supported list `['en']`, falls back to `en`, sets the application locale. First in the middleware priority list. |
| `app/Http/Controllers/Controller.php` | same path | Abstract base controller using `ApiResponseTrait`; every V1 controller extends it. |
| `routes/api1.php` | same path | The only skill-generated route file directly in `routes/`; requires `v1/documentation.php` and `v1/auth.php`; module require lines are appended during integration. |
| `routes/documentation.php` | `routes/v1/documentation.php` | Public route group `documentation` → `DocumentationController@show`; deliberately no auth/permission middleware. |
| `routes/v1/auth.php` | same path | The Auth module route table: public `register` and `login` (`throttle:auth`), `forgot-password` and `reset-password` (`throttle:password_reset`), the signed `GET email/verify/{uuid}/{hash}` (`signed` middleware, name `verification.verify`); `auth:api` group with `logout`, `me`, and `email/resend` (`throttle:email_resend`). |
| `app/Http/Controllers/V1/DocumentationController.php` | same path | The public documentation endpoint: serves `docs/API_DOCUMENTATION.md` as `text/markdown`; **rebuilds the leading Public Authentication Configuration section from the database on every request** (lookup by client name `First Party PKCE Client`, `revoked = false`) and strips the file's generation-time copy of the section; serves without the section (log warning) when the client is unseeded; returns the approved 404 envelope when the file does not exist; carries its own `@OA\Get` annotation. Approved exception: no Service, no Resources. |
| `app/Http/Controllers/V1/AuthController.php` | same path | The Auth module controller. Class docblock carries the **global Swagger annotations** (`@OA\Info` with `{{PROJECT_NAME}}`, `@OA\Server`, `@OA\SecurityScheme` bearerAuth) and the single merged `@OA\Post` for `/oauth/token` (both grants). Actions: `register` (201 + public profile), `login` (returns `data.code`), `logout`, `me` (includes `email_verified_at`), `forgotPassword` (neutral 200), `resetPassword`, `verifyEmail` (`{uuid}/{hash}` params documented incl. `expires`/`signature` query params), `resendVerificationEmail`. No try/catch anywhere. |
| `app/Services/V1/AuthService.php` | same path | All token lifecycle mechanics, none hand-rolled: `register()` (user created in `DB::transaction()`, native `sendEmailVerificationNotification()` after commit); `login()` (credential check as `ValidationException`, then `issueAuthorizationCode()` driving league's `AuthorizationServer` over a Nyholm PSR-7 request; `OAuthServerException` → 422 envelope); `logout()` (revokes access token + associated refresh tokens in a transaction); `sendPasswordResetLink()` (native broker; neutral answer for known and unknown addresses; broker throttle → `TooManyRequestsHttpException` with the native retry seconds); `resetPassword()` (native `Password::reset` closure in a transaction: hashed cast, `remember_token` rotation, `PasswordReset` event; invalid token → `BusinessException`); `resendVerificationEmail()` (`BusinessException` when already verified); `verifyEmail()` (resolve by uuid, `hash_equals(sha1(email), $hash)`, `markEmailAsVerified()` in a transaction). |
| `app/Http/Requests/V1/Auth/LoginRequest.php` | same path | Validates `email`, `password`, `client_id` (uuid), `redirect_uri` (url), `code_challenge` (43–128 unreserved chars), `code_challenge_method` (`in:S256` — closes league's `plain` downgrade path). |
| `app/Http/Requests/V1/Auth/RegisterRequest.php` | same path | `name` (max 255), `email` (unique:users), `password` (min 8, confirmed) + `password_confirmation`. |
| `app/Http/Requests/V1/Auth/ForgotPasswordRequest.php` | same path | `email` only; deliberately does **not** validate existence (the neutral-answer rule). |
| `app/Http/Requests/V1/Auth/ResetPasswordRequest.php` | same path | `token`, `email`, `password` (min 8, confirmed) + confirmation. |
| `app/Models/User.php` | same path | The **single** User model: `MustVerifyEmail`, `HasApiTokens` (Passport), `HasFactory`, `Notifiable`, `HasRoles` (Spatie); `$fillable` = name/email/password (never id/uuid); `hashed` password cast; the `creating` UUID hook. The scaffold installs this template over the skeleton's default file at the same path. |
| `app/Models/Role.php` | same path | Extends Spatie's `Role`, adds the standard UUID `creating` hook; referenced by `config/permission.php`. |
| `app/Models/Permission.php` | same path | Extends Spatie's `Permission`, adds the standard UUID `creating` hook; referenced by `config/permission.php`. |
| `database/factories/UserFactory.php` | same path | `Database\Factories` namespace; declares `App\Models\User`; default state incl. `Hash::make('password')` and verified email; `unverified()` state; never sets `uuid`. |
| `database/seeders/PassportClientSeeder.php` | same path | `firstOrCreate` of both OAuth clients (idempotent across re-seeds, main and test DBs): **Personal Access Client** (`personal_access` grant) and **First Party PKCE Client** (`authorization_code` + `refresh_token`, `secret = null` — public, `redirect_uris: [app.url]`, `revoked = false`). Scaffold-owned; never edited by any agent. |
| `tests/TestCase.php` | `tests/TestCase.php` | Base test case: `RefreshDatabase` + `public $seed = true` — the suite migrates and seeds the isolated test database itself; the main database is never touched. |
| `tests/Feature/V1/AuthTest.php` | same path | The token-lifecycle spec (26 tests): login issuing an authorization code; PKCE challenge required; wrong credentials 422; the full `throttle:auth` contract (5/min, 30/hour, independent per-email and per-IP buckets, normalized email keys, non-string email → 422 not 500); `api` baseline throttling (guest per IP, per authenticated user); `/oauth/token` 60/min throttle; token exchange (pair issuance, missing-field `400 invalid_request` hints, byte-identical `redirect_uri` requirement, foreign redirect URI rejected); refresh grant (client id required, rotation revoking the old pair, reuse rejected, invalid/unknown-client refresh tokens); access- and refresh-token expiry (the sanctioned 1-second TTL + `sleep(2)` pattern, restored in `tearDown`); logout revoking both tokens; `me` 401; **route hardening** (`oauth/token` the only registered OAuth route — other methods 405, `throttle` kept — and all other Passport routes 404). |
| `tests/Feature/V1/RegisterTest.php` | same path | Registration spec (8 tests): 201 with the user row actually created (uuid from the model hook, `Hash::check`, `email_verified_at` null); response payload has uuid and never the DB id; native `VerifyEmail` notification sent automatically (`Notification::fake`); the emailed link addresses the user by uuid; login works via the unchanged PKCE flow before verification; duplicate/invalid email, short/unconfirmed password, missing name → 422 with nothing sent. |
| `tests/Feature/V1/PasswordResetTest.php` | same path | Password reset spec (11 tests): neutral 200 for registered and unknown addresses; email validation; native broker throttle 429 with `Retry-After`; route-level per-IP `throttle:password_reset`; password actually changed with `remember_token` rotation; single-use token (row deleted, replay 422); invalid token; unknown email; password rule failures with the token still usable; login with the new password. |
| `tests/Feature/V1/EmailVerificationTest.php` | same path | Email verification spec (9 tests): the signed link verifying the email; idempotent re-follow; expired and tampered links → 403 before the controller; wrong hash → 422; unknown uuid → 404; authenticated resend sending the native notification; already-verified resend → 422 `BusinessException` envelope; unauthenticated resend → 401. Signed URLs built exactly as the framework builds them (`URL::temporarySignedRoute('verification.verify', …, ['uuid' => …])`). |
| `tests/Feature/V1/ExceptionHandlingTest.php` | same path | Centralized exception spec (4 tests): unauthenticated 401 envelope; unknown-route 404 envelope; validation 422 with field-keyed `data`; forced unexpected exception → 500 `An unexpected error occurred.` with no internal detail leaking (log spied). |
| `tests/Feature/V1/DocumentationTest.php` | same path | Public documentation endpoint spec (7 tests): public accessibility as `text/markdown`; response beginning with the Public Authentication Configuration resolving the seeded client's `client_id`/`redirect_uri` at request time with `S256` (a re-seeded client reflected without regeneration); no client secret or personal-access client id anywhere; the generated file body served; 404 envelope when the file is missing; documentation still served when the client row is missing. |
| `templates/README.md` | project `README.md` | The generated project's README: `{{PROJECT_NAME}}` / `{{PROJECT_DESCRIPTION}}` / `{{DB_NAME}}` placeholders (the scaffold fills the first two; the main agent fills the description from stated requirements only), the `BLOCKED`-until-gate status section, setup steps (composer → .env → migrate → passport:keys → db:seed → serve), documentation links, and full client-facing auth flow documentation (PKCE login, refresh, register, password reset, email verification). |

**B. Adapt when implementing modules** (never copied by the scaffold):

| Template | Responsibility |
|---|---|
| `routes/module-routes.php` | The approved structure for every module route file: `Route::middleware('auth:api')->controller(...)->prefix(...)->group(...)`; the six standard endpoints; static action paths (`/bulk-delete`) defined **before** `/{uuid}` so the parameter cannot shadow them. |
| `app/Enums/ExampleEnum.php` | The approved shape for PHP backed enums (`enum ExampleEnum: string`), stored as plain strings. |
| `app/Jobs/ExampleJob.php` | The approved shape for queued jobs (`App\Jobs`, `ShouldQueue`): the constructor queue assignment via `$this->onQueue()` (never at dispatch locations), the explicit execution contract (`$tries = 3`, `$backoff = [30, 120]`, `$timeout = 300`), `$afterCommit = true`, and a thin `handle()` that delegates business logic to the owning Service (see `references/jobs-and-queues.md`). |

**C. Optional feature templates — Social Login** (adapted only when the requirements explicitly request the feature; never copied by the scaffold; Socialite never enters `templates/composer.json`):

| Template | Responsibility |
|---|---|
| `config/social.php` | Provider allowlist (`SOCIAL_ENABLED_PROVIDERS`), the default role for socially created users, and whether provider tokens are stored (encrypted, never plain text). Empty allowlist ⇒ every social endpoint answers 404. |
| `database/migrations/2024_01_01_000001_create_social_accounts_table.php` | `social_accounts`: `id`, unique `uuid`, `user_id` FK with cascade, `provider`, `provider_user_id`, unique composite index. Rename with the current timestamp when copying. |
| `app/Models/SocialAccount.php` | The social identity model with the UUID hook, `$fillable`, and `user()` belongs-to; identity lookup only on `(provider, provider_user_id)`. |
| `app/Http/Requests/V1/Auth/SocialLoginRequest.php` | Exactly one provider credential (`access_token` **or** `id_token`, mutually exclusive) + the identical PKCE fields as `LoginRequest`. |
| `app/Http/Requests/V1/Auth/LinkProviderRequest.php` | Provider credential only — linking issues no tokens, so no PKCE fields. |
| `tests/Feature/V1/SocialLoginTest.php` | The Social Login spec (Socialite facade mocked): social login issuing a code + full token pair; refresh rotation from a social login; verified-email auto-link; unverified-email rejection for an existing user; unrequested provider 404; link attaching the identity; identity owned by another user rejected; unlink blocked when it would leave no login method. |

### 4.6 Local database configuration

| File | Responsibility |
|---|---|
| `local.config.json` | The developer's **real** MySQL connection settings (`db.host`, `db.port`, `db.username`, `db.password` — password may be empty). The single credential source for every script; git-ignored; never committed, never copied into a generated project, never written into any committed file. |
| `local.config.example.json` | The approved template documenting the exact structure. A missing/invalid `local.config.json` is a hard, clearly-reported error — credentials are never guessed or defaulted. |

### 4.7 `.claude/agents/` — subagent definitions

Project-level agent definitions loaded by Claude Code's Agent tool. Each file carries frontmatter (`name`, `description` — the dispatch-matching trigger, `tools` — the permission boundary) and a body defining mandatory reading, strict file ownership, command rules, and an output contract. Detailed in [§5](#5-the-agents).

| File | Frontmatter tools |
|---|---|
| `backend-module-builder.md` | `Read, Write, Glob, Grep` — no Bash, no Edit (creation-only by design) |
| `backend-docs-generator.md` | `Read, Write, Edit, Glob, Grep` — no Bash |
| `backend-test-runner.md` | `Bash, Read, Write, Edit, Glob, Grep` |
| `backend-verifier.md` | `Bash, Read, Glob, Grep` — no Write, no Edit |

## 5. The Agents

The **main agent** remains the sole orchestrator and integrator: it owns the Auth module and the Role & Permission Management module (implementation, configuration, and tests — never delegated), all shared integration files, Swagger JSON generation, all production fixes, the Completion Gate, and the final verdict. Everything else is delegated:

| | `backend-module-builder` | `backend-test-runner` | `backend-docs-generator` | `backend-verifier` |
|---|---|---|---|---|
| **When** | During the scaffold (parallel) | Post-integration (step 17) | Post-integration (step 16) | After PASS + COMPLETE (step 18) |
| **Instances** | N in parallel (one batch each); ≥ 2 independent modules required, else skip delegation | Exactly one; every rerun via SendMessage to the same instance | Exactly one; reconciliation reruns via SendMessage | Exactly one; re-verification via SendMessage |
| **Executes commands** | Never (no Bash tool) | Yes — **exclusive tenure**: the only command executor while dispatched | Never (exempt from serialization) | Yes — read-only checks only, serialized |
| **Writes** | Only the exact paths its dispatch lists (rechecked before each create); migrations staged as `<final-path>.builder` | Only delegated business-module test files + new module-scoped test files it creates | Only `docs/API_DOCUMENTATION.md` + `docs/DATABASE_DOCUMENTATION.md` | Nothing |
| **Reads but never edits** | — | The whole suite incl. Auth/Role tests, `TestCase.php`, all production code | The whole implementation | The whole project |
| **Forbidden** | Existing/shared files, seeders registration, Auth & Role modules, inventing requirements | `composer`, main-DB migrate/seed, `passport:*`, `l5-swagger:generate`, npm, the gate script; editing production code or excluded test files | Any command; Swagger JSON; any third file; fixing defects (reports them) | Any mutating command (migrate, seed, composer, cache clears, the gate); declaring READY |
| **Returns** | Wire-up Manifest (`open_questions` must be empty) | `SUITE STATUS: PASS\|FAIL\|BLOCKED` | `DOCS STATUS: COMPLETE\|BLOCKED` | `VERIFY STATUS: CLEAN\|FINDINGS (<n>)` |

**Per-agent specifics:**

- **`backend-module-builder`** — Mandatory reading: 11 SKILL.md sections (Project Architecture through Helpers and Traits, plus §27) + 8 references + 3 templates before writing anything (the jobs reference and template apply when the batch implements queued jobs — then every job follows the ExampleJob contract: constructor queue assignment, explicit retries/backoff/timeout (every timeout below the connection's `retry_after`), `$afterCommit`, `Queue::fake()` in its test). Batch rules: modules sharing tables go in one batch; a builder never depends on another builder's output; migration timestamps come from a per-instance assigned range. If a target path already exists, it stops on that file and reports the conflict in `open_questions` (never overwrites). Its test file follows `references/testing.md` §5–§9 with the real PKCE login flow, never `User::createToken()`.
- **`backend-test-runner`** — Holds exclusive tenure over the isolated test database; runs serialized, never `--parallel`; may loop only on test-side defects (production defects end the tenure with a FAIL report). Runs the suite in **two phases** so the documentation-file tests never run before the docs-generator finishes: Run 1 = `php artisan test --exclude-group=documentation-file` immediately; then a bounded wait (20 min) for a **sentinel file** the main agent writes exactly upon receiving `DOCS STATUS: COMPLETE`; then Run 2 = `php artisan test --group=documentation-file`. Sentinel timeout ⇒ `SUITE STATUS: BLOCKED`, grouped tests withheld, wait for instructions. The union of Run 1 + Run 2 is the run of record; `PASS` requires exit 0 and `production_issues: 0` over that union — never with tests withheld. May widen a targeted rerun to the full suite when it discovers coupling.
- **`backend-docs-generator`** — Generates both markdown files from the **actual implementation** and the live seeded PKCE client values supplied in the dispatch (`client_id`, first `redirect_uri` — never invented or placeholder). Records documentation-vs-implementation discrepancies instead of fixing code. Never copies credential values from `local.config.json`/`.env` into documented files.
- **`backend-verifier`** — Audits the SKILL.md §25 checklist item by item; every verdict (`PASS`/`FAIL`/`UNVERIFIABLE`) requires evidence (file:line or command output). Allowed commands: `php -l`, `php artisan route:list`, `config:show`, read-only DB queries. Cross-checks documentation against implementation and reports which §26 gate criteria are at risk. **Never declares the project `READY`** — only the gate decides.

**Main-agent conduct while a tenure is active:** it edits nothing in that agent's write or read-for-correctness domain and applies no production fixes (settled-implementation rule); during a test-runner or verifier tenure it runs no project commands; during a verifier tenure it makes no file edits at all (plan status updates happen outside verifier tenures). Its only permitted activity is read-only inspection plus plan updates outside verifier tenures.

## 6. The Complete Workflow

### 6.1 Phase overview

```mermaid
flowchart TD
    A["User request: create a backend project"] --> B["Read SKILL.md + consult mandatory references progressively per §23"]
    B --> C["Load + validate local.config.json via scripts/local-config.sh"]
    C --> D["Derive project + database names from requirements (never ask)"]
    D --> E["Run scripts/scaffold.sh in the background"]
    E --> F["Write docs/IMPLEMENTATION_PLAN.md as soon as the skeleton exists"]
    F --> G{"≥ 2 independent business modules?"}
    G -- "Yes" --> H["Dispatch backend-module-builder instances in parallel while the scaffold runs"]
    G -- "No" --> I["Implement modules directly (workflow steps 9–12)"]
    H --> J["Join barrier: scaffold printed 'Scaffold complete' AND all Wire-up Manifests received"]
    I --> K["Integrate"]
    J --> L["Integration Sequence steps 1–8: php -l → rename .builder migrations → api1.php requires → RolesAndPermissionsSeeder → DatabaseSeeder registration → dump-autoload → migrate → db:seed"]
    K --> L
    L --> M["Swagger Window A + resolve seeded First Party PKCE client_id / redirect_uri from the DB"]
    M --> N["Dispatch backend-test-runner + backend-docs-generator in parallel"]
    N --> O{"SUITE PASS and DOCS COMPLETE?"}
    O -- "No" --> P["Fix phase (no tenure active): apply production fixes; Swagger Window B if annotations changed; reconcile docs when API/schema changed"]
    P --> N
    O -- "Yes" --> Q["Step 18 self-check: plan status sweep + DB-documentation table coverage"]
    Q --> R["Dispatch backend-verifier: read-only §25 audit"]
    R --> S{"VERIFY CLEAN?"}
    S -- "findings" --> T["Fix findings + Impact-Based Regression Loop (rerun tests/docs through the same instances)"]
    T --> R
    S -- "CLEAN" --> U["Completion Gate: bash scripts/completion-gate.sh <project>"]
    U -->|"exit 0"| V["READY"]
    U -->|"exit 1 / 2"| W["BLOCKED — list failures, fix root causes, re-run the gate (never hand off)"]
    W --> U
```

Condensed step map (SKILL.md §2): **1–5** read skill, consult references progressively per §23, load local config, derive names, understand requirements → **6** scaffold → **7–8** create and maintain `docs/IMPLEMENTATION_PLAN.md` → **9–11** apply templates, generate files, create the project README → **12** Composer install → **13** configuration (integration steps 1–6 under delegation) → **14–15** create database, migrate + seed → **16** database + API documentation → **17** testing phase → **18** pre-verification self-check + verification audit → **19** Completion Gate → `READY`/`BLOCKED`.

### 6.2 The scaffold (`scaffold.sh`)

| Step | What it does |
|---|---|
| Preflight | Verifies composer/php/mysql; loads + validates `local.config.json`; MySQL ping; refuses an existing non-empty target database and an existing project folder. |
| [1/9] | `composer create-project laravel/laravel --no-install --no-scripts` (skeleton only, no vendor yet). |
| [2/9] | Creates the directories Laravel 13's skeleton lacks (`app/Exceptions`, `app/Helpers`, `app/Traits`, `app/Http/Middleware`, the V1 layers, `routes/v1`, `tests/Feature/V1`); copies all 37 manifest templates (plus the skeleton's `.env.example` → `.env`); installs the approved Models and `UserFactory` over the skeleton's defaults at the same paths; runs `rewrite-package-model-imports.php`; runs 21 fail-loudly verification greps (guard config + provider, TTL registration + `config/oauth.php` keys, route hardening, limiters, reset/verify/register features, exception handling, no Fortify, no `lang/`, no `__('messages.*')`, PKCE seeder, doc controller, `DatabaseSeeder`'s `App\Models\User` import — the `app/Models/V1` / `database/factories/V1` absence is gate CHECK 07's check, not a scaffold grep). |
| [3/9] | Configures `.env`: `APP_NAME`; database block via `write-env-db.php` from the validated local config; gitignore defensive net for `local.config.json`; appends `L5_SWAGGER_CONST_HOST` + `L5_SWAGGER_GENERATE_ALWAYS`, `OAUTH_*` TTLs, the seven `RATE_LIMIT_*` defaults, and `FRONTEND_URL`; fills `{{PROJECT_NAME}}`/`{{DB_NAME}}` in the project README and the Swagger title in `AuthController`. |
| [4/9] | `composer install` — the long step (15+ min possible; run in the background; no artisan until `Scaffold complete`). |
| [5/9] | `CREATE DATABASE IF NOT EXISTS` (utf8mb4 / utf8mb4_unicode_ci). |
| [6/9] | Adds the unique `uuid` column to the skeleton's `users` migration. |
| [7/9] | `key:generate`; publishes Passport + Telescope migrations (deduplicates re-copied oauth migrations, keeping the earliest per table); publishes Spatie config; copies `l5-swagger.php` from vendor (no usable publish tag); adds the uuid column to Spatie's published migration; runs `rewrite-package-model-imports.php` again + verifies `config/permission.php` points at the extended `App\Models` models. |
| [8/9] | `php artisan migrate` (base + package migrations only — staged module migrations are never visible here) + `php artisan passport:keys`. No `passport:client` / `passport:install` — the seeder is the authoritative client creator. |
| [9/9] | `php artisan db:seed` **only when** `RolesAndPermissionsSeeder` is registered in `DatabaseSeeder`; otherwise prints the exact follow-up command. |

### 6.3 Parallel Delegation Protocol

An execution-strategy layer over the workflow: no step is omitted, replaced, reordered, or duplicated.

- **Trigger:** ≥ 2 independent business modules ⇒ dispatch all builder instances in one message, in parallel, while the scaffold's Composer runs. Fewer/coupled modules ⇒ implement directly, skip delegation.
- **Pre-dispatch checks:** every assigned path unique across instances and non-existent in the project; batch modules that share tables together; each dispatch carries the stated requirements, exact file paths (migrations as final paths), an exclusive migration timestamp range, the manifest format, and the do-not-touch list.
- **Migration staging:** builders never write `.php` into `database/migrations/` — every delegated migration is created as `<final-path>.builder`, so the scaffold's own migrate step can never see a half-written file. The main agent renames them only after the join barrier; a staged file that is missing or fails `php -l` is never renamed — the module is implemented directly and the staged file removed.
- **File and seeder ownership:** builders create only dispatch-listed paths. Only the main agent touches `routes/api1.php`, `DatabaseSeeder.php`, `RolesAndPermissionsSeeder.php` (built from the manifests' exact permission lists), `composer.json`, `phpunit.xml`, `.env`, `README.md`, `docs/IMPLEMENTATION_PLAN.md` and every other `docs/` file except the docs-generator's two. `PassportClientSeeder.php` is scaffold-owned, never edited. Builders may create new module seeder files but never register them. No git worktrees — everyone works in the real project directory.
- **Global Command-Serialization Rule:** at most one command-executing actor at any moment — the main agent, the test-runner tenure, or the verifier tenure. The docs-generator never executes commands and is exempt. During any command-executing tenure the main agent runs nothing (no Composer/Artisan/PHPUnit/PHP/mysql/gate).
- **Settled-implementation fix rule:** production fixes are applied only when no tenure is active; documentation must reflect a settled implementation.
- **Swagger Quiet Windows:** `php artisan l5-swagger:generate` runs only by the main agent at serialized quiet points — Window A: right after the Integration Sequence, before the parallel dispatch; Window B: after fixes touching annotations/endpoints/schema (a test rerun in flight must finish first). Regeneration always precedes verification dispatch and the gate.
- **Impact-Based Regression Loop:** after any fix — behavioral change ⇒ rerun tests via the same test-runner (targeted only when contained in one module's own files; full suite for shared surfaces or uncertainty); API/schema/docs change ⇒ reconcile via the same docs-generator; annotation change ⇒ main agent regenerates Swagger at Window B. Verification is always rerun before the gate.
- **Degradation rule:** a failed or open-question builder never blocks the project — the main agent implements that module directly.

### 6.4 Integration Sequence (join barrier)

Begins only when **both** conditions hold: the scaffold printed `Scaffold complete` **and** every builder's Wire-up Manifest has been received. Then, once, in order:

1. `php -l` over every returned file and staged migration.
2. Rename every staged `.builder` migration to its final path.
3. Append the modules' `require` lines to `routes/api1.php`.
4. Create `RolesAndPermissionsSeeder.php` from the aggregated permission lists.
5. Register it in `DatabaseSeeder.php` with the module seeders (PassportClientSeeder registration untouched).
6. `composer dump-autoload --no-scripts`.
7. `php artisan migrate --no-interaction --force` — applies each module migration exactly once (Laravel's migrations record makes re-runs no-ops).
8. `php artisan db:seed --no-interaction --force` — the documented seeding point; the test database is seeded only by the suite itself.

Steps 1–6 are workflow step 13; steps 7–8 are step 15 in their documented position.

### 6.5 Post-integration: testing, documentation, verification

```mermaid
sequenceDiagram
    participant MA as Main Agent
    participant TR as backend-test-runner
    participant DG as backend-docs-generator
    participant VR as backend-verifier
    participant GT as completion-gate.sh

    MA->>MA: Swagger Window A + resolve seeded client_id / redirect_uri
    par testing (step 17)
        MA->>TR: dispatch (sentinel path named in dispatch)
        TR->>TR: Run 1: php artisan test --exclude-group=documentation-file
    and documentation (step 16)
        MA->>DG: dispatch (zero commands)
        DG-->>MA: DOCS STATUS: COMPLETE
        MA->>MA: write sentinel file
    end
    TR->>TR: sentinel wait → Run 2: php artisan test --group=documentation-file
    TR-->>MA: SUITE STATUS (union of Run 1 + Run 2)
    loop until SUITE PASS + DOCS COMPLETE
        MA->>MA: fix phase — apply production fixes (no tenure active), Swagger Window B if annotations changed
        MA->>TR: targeted/full rerun (same instance, SendMessage)
        MA->>DG: documentation reconciliation (same instance, when API/schema affected)
    end
    MA->>MA: step-18 self-check (plan sweep + DB-doc coverage)
    MA->>VR: dispatch read-only §25 audit
    VR-->>MA: VERIFY STATUS: CLEAN / FINDINGS (n)
    loop until CLEAN
        MA->>MA: fix findings + Impact-Based Regression Loop
        MA->>VR: re-verify (same instance, SendMessage)
    end
    MA->>GT: bash scripts/completion-gate.sh <project>
    GT-->>MA: exit 0 = READY / exit 1 = BLOCKED
```

### 6.6 Wire-up Manifest

Every builder returns exactly this shape (and nothing after it); a non-empty `open_questions` means the main agent resolves the questions or implements the module directly:

```text
## Wire-up Manifest: <module-name>[, <module-name>...]
- route_file: routes/v1/<module>.php
- require_line: require __DIR__ . '/v1/<module>.php';
- permissions: [<module>-list, <module>-show, <module>-create, <module>-update, <module>-delete, <additional-action names>]
- seeders: [<ClassName>Seeder — new file, register AFTER RolesAndPermissionsSeeder, order <N>]
- factories: [Database\Factories\<Model>Factory]
- migrations: [database/migrations/<timestamp>_<name>.php — final path; staged as <final-path>.builder]
- enums: [App\Enums\<Name>]
- jobs: [App\Jobs\<Name>Job — only when the batch implements queued jobs; otherwise print an empty list]
- tests: [tests/Feature/V1/<Module>Test.php]
- files_created: [<every path created; staged migrations as <final-path>.builder>]
- open_questions: []   # MUST be empty; any entry means the builder stopped without guessing or overwriting
```

### 6.7 Report Status Contract

Every delegated report ends with its status block, exactly:

```text
SUITE STATUS: PASS|FAIL|BLOCKED      ← test-runner (BLOCKED = sentinel timeout only)
production_issues: <n>
blockers: []

DOCS STATUS: COMPLETE|BLOCKED        ← docs-generator
discrepancies: <n>
blockers: []

VERIFY STATUS: CLEAN|FINDINGS (<n>)  ← verifier
findings: <n>
blockers: []
```

`PASS` = exit 0 + `production_issues: 0` over the completed run union; `COMPLETE` = both files with the Public Authentication Configuration carrying live DB values; `CLEAN` = every §25 item `PASS` with evidence. `blockers: []` must be empty for an actionable report; `FAIL`/`FINDINGS` are normal loop states, not blockers.

## 7. Verification and the Completion Gate

Three independent layers:

1. **Step-18 Pre-Verification self-check** (main agent, read-only): (a) *plan status sweep* — every `IMPLEMENTATION_PLAN.md` row reads `Completed` except the still-active verification/gate rows; (b) *database-documentation coverage* — every live table name (minus `migrations`) appears in `DATABASE_DOCUMENTATION.md`.
2. **`backend-verifier` audit** — the full SKILL.md §25 checklist with evidence, looped to `CLEAN`.
3. **The Completion Gate** (`scripts/completion-gate.sh`) — the final workflow step, always run by the main agent in the background without piping. Delegation never changes its criteria.

| Gate check | Verifies | Gate criterion |
|---|---|---|
| CHECK 01 | `composer validate`, `vendor/autoload.php` present | 2 — dependencies installed |
| CHECK 02 | `.env`: `DB_CONNECTION=mysql`, non-empty `DB_DATABASE`, `APP_KEY` | 3 — configuration |
| CHECK 03 | `migrate:status` — nothing pending | 3 — migrations executed |
| CHECK 04 | `route:list` compiles; `api/v1` prefix registered | 4 — routes work |
| CHECK 05 | `l5-swagger:generate` succeeds | 5 — Swagger generates |
| CHECK 06 | `API_DOCUMENTATION.md`, `DATABASE_DOCUMENTATION.md`, `IMPLEMENTATION_PLAN.md`, `README.md` exist and are non-empty; **the API doc starts with the Public Authentication Configuration section whose `client_id`/`redirect_uri` match the seeded First Party PKCE Client resolved live from the database**, plus `S256` | 5 — documentation |
| CHECK 07 | The big standards sweep: single User model + factory in `app/Models`/`database/factories` (no V1 subdirectories), approved `config/auth.php`, `config/oauth.php` + TTL registration, Passport route hardening (incl. the live route-table contract: exactly one `oauth/token` POST, nothing else under `oauth/`), the four rate limiters + config keys + `throttleApi`, localization rules, native password reset + registration + email verification (uuid signed link, no Fortify), centralized exception handling, PKCE client seeder + `DatabaseSeeder` registration (no `WithoutModelEvents`), Auth module + doc-controller files, Spatie config on the extended `App\Models` models, route-level `auth:api` (no constructor middleware), the queued-jobs contract when `app/Jobs` exists (per job: constructor queue assignment defined exactly once, the explicit `tries`/`backoff`/`timeout` contract with `$afterCommit = true`, timeouts below the connection's `retry_after`; project level: no dispatch-site queue/connection assignment, the README worker command consuming every queue, `QUEUE_CONNECTION=sync` in `phpunit.xml`), README without unresolved `{{…}}` | 1 — requirements implemented |
| CHECK 08 | The complete test suite passes (sequential, on the `*_test` database via `phpunit.xml`) | 6 — tests pass |
| CHECK 09 | The app boots (`php artisan serve`, port `GATE_PORT` default 8123) and `GET /api/v1/documentation` answers 200 beginning with the Public Authentication Configuration | 7 — boots and runs |

Exit codes: `0` = **READY** (the script still reminds the agent to confirm the judgment criteria — requirement coverage, documentation accuracy, integration correctness — via SKILL.md §25 before reporting); `1` = **BLOCKED** with the failure list; `2` = environment error (also not READY). Checks must never be weakened or skipped to make the gate pass; a project with no completed gate report is `BLOCKED` by default, and a `BLOCKED` project is never handed off.

## 8. Key Rules and Constraints

**Architecture**

- V1 everywhere except Models: `App\Http\Controllers\V1`, `App\Http\Requests\V1\{Module}`, `App\Http\Resources\V1\{Module}`, `App\Services\V1\{Module}`, `App\Enums`, `App\Traits`, `App\Helpers`; Models in `App\Models` (no V1 layer); factories in `Database\Factories`.
- Exactly one Controller + one Service + exactly two Resources per module (exceptions: Documentation module — controller only; Auth module — no Resources).
- Exactly one `App\Models\User` and one `Database\Factories\UserFactory`; no second User model or factory, and no `app/Models/V1` / `database/factories/V1` directories.
- No Base Models, Repositories, extra layers, SoftDeletes, `HasUuids`, or DB ENUM columns.

**HTTP and data**

- One response envelope (`apiResponse()`): `{message, status_code, data}` — never any other JSON shape; dynamic messages (`{Module} created successfully.`).
- Controllers never use try/catch; Services never return HTTP responses — failures are exceptions (`BusinessException` for business rules; everything else propagates to the central handler).
- Every DB write inside `DB::transaction()`; bulk delete is all-or-nothing; FKs `ON DELETE CASCADE`.
- Public identifiers are UUIDs, never database ids; sorting columns whitelisted; `orderBy()` before `paginate()`.
- File operations: never delete/overwrite before the related transaction commits; never build paths from user input.

**Jobs and queues**

- Jobs are requirement-driven, never a default layer: queue only what async execution genuinely benefits (slow external I/O, heavy generation, delayed/retryable work); the API-dependent outcome runs synchronously in the Service.
- Every job (in `app/Jobs`, from the ExampleJob template) defines its queue in its constructor via `$this->onQueue()` — never at a dispatch location — and carries the explicit contract: `$tries = 3`, `$backoff = [30, 120]`, `$timeout = 300`, `$afterCommit = true`; every `$timeout` stays below the queue connection's `retry_after`, raised at jobs integration when the skeleton default (90s) is too small.
- Queues deliver at-least-once: every `handle()` is idempotent and re-validates state; the worker command lists every queue the project uses and is documented in the project README; tests fake the queue/bus (`QUEUE_CONNECTION=sync` in `phpunit.xml`) and never depend on a real worker.

**Auth and security**

- `auth:api` at the module route-group level, never in a Controller constructor; per-action `permission:{name}` middleware in Controllers; permission names `{module}-{action}` kebab-case.
- Token issuance only through Passport's authorization code + PKCE flow; no `User::createToken()` logins, no password/implicit grants, no client secrets to frontends, only `POST /oauth/token` registered (everything else 404).
- Rate limiters (`api`, `auth`, `password_reset`, `email_resend`, Passport `throttle`) must never be removed, weakened, or bypassed; 429 keeps the envelope and throttle headers.
- Credentials only from `local.config.json` / the project `.env`; never hardcoded, never guessed, never committed.

**Process**

- Never invent business requirements, architecture, or extra classes without approval; never skip mandatory templates or references; never silently overwrite an existing file (inspect → compare → ask).
- Never run tests against the main database (isolated `*_test` DB, sequential, never `--parallel`); never claim anything works unless tested; never change approved standards without explicit user approval.
- Never report `READY` (or hand off) while any gate criterion is incomplete or failing.

## 9. What a Generated Project Looks Like

Created at `<PROJECTS_DIR>/<kebab-case-name>` with a snake_case database (`<name>_test` for the isolated test DB):

- **Foundation (scaffold-installed):** the full Auth module (register / login+PKCE / logout / me / forgot-password / reset-password / signed email verification / resend), the public `GET /api/v1/documentation` endpoint, Passport token lifecycle + hardened routes, Spatie authorization with the extended `App\Models` models, the four rate limiters, centralized exception handling, `SetLocale`, Helpers + `ApiResponseTrait`, the six scaffold feature specs, and `README.md`.
- **Main-agent-owned additions:** the Role and Permission Management module (roles/permissions CRUD, assign/remove permissions to roles, assign/remove roles to users — Admin retains full access), `RolesAndPermissionsSeeder.php` + the default admin user, Swagger JSON, all shared integration files, and all production fixes.
- **Per business module:** one controller, one service, List + Show resources, form requests as needed, staged-then-applied migrations, factories, enums, `routes/v1/<module>.php`, Swagger annotations, a feature test, and module seeders; queued jobs (from the ExampleJob template, constructor-assigned queues) only when the module's requirements genuinely demand asynchronous work.
- **Required docs:** `docs/IMPLEMENTATION_PLAN.md` (every task `Completed`), `docs/API_DOCUMENTATION.md` (starts with the Public Authentication Configuration), `docs/DATABASE_DOCUMENTATION.md`.

## 10. Maintaining and Extending the Skill

- **README synchronization (mandatory):** whenever any skill file, component, workflow, architecture, agent, script, reference, template, or behavior is added, modified, removed, or reorganized, update this README in the same task — automatically, without waiting for the user to request it. Keep it synchronized with the actual implementation only; never document temporary experiment artifacts or planned features.
- **Changing standards requires the user's explicit approval** (CLAUDE.md and SKILL.md §27). `SKILL.md` is the entry point; references define the details; if a reference conflicts with the skill or another standard, surface the conflict and ask — never pick silently.
- **Adding or editing a scaffold-copied template:** update the template manifest in `references/verification.md` (§2.1, referenced from `SKILL.md` §24), the copy list in `scripts/scaffold.sh` step [2/9], and — when the requirement is machine-checkable — the corresponding `grep` guard in `scaffold.sh` and/or gate CHECK 07. The scaffold's verification greps are the guard against template/skeleton drift; keep them in sync with the templates they verify.
- **Adding a reference file:** add it under `references/`, link it from the §23 Mandatory References table (with its "primary use when"), and mention it in the relevant agent mandatory-reading lists if agents must follow it.
- **Changing agent behavior:** edit the agent file's frontmatter (`tools` are the permission boundary) and body together with the governing SKILL.md Parallel Delegation Protocol sections — the two must stay consistent (output contracts, ownership lists, serialization rules).
- **Adding a module feature template:** follow the optional-template pattern (never in `templates/composer.json`, never scaffold-copied, adapt-only-when-requested).
- **Database credentials:** `local.config.json` stays in the skill workspace, is git-ignored, and is never copied into projects or committed files.
- **Version bumps:** verify PHP/Laravel/package compatibility per `references/dependencies.md` before changing any constraint; never silently change versions.
- **Known maintenance checkpoint:** the `backend-test-runner` two-phase protocol requires `tests/Feature/V1/DocumentationTest.php` to carry the class-level attribute `#[\PHPUnit\Framework\Attributes\Group('documentation-file')]` (PHPUnit 12 ignores docblock `@group`). The current template does **not** yet carry that attribute — after scaffolding, verify the installed file has it before dispatching the test-runner, or Run 1 will execute the documentation-file tests before the docs exist and Run 2 will match nothing. Fixing the template (or adding the attribute at install time) requires user approval per the rules above.
- **Windows environment notes:** run scaffolds and gate runs in the background without piping (pipe buffering hides progress and can mask exit codes); `completion-gate.sh` cleans up its `php artisan serve` child with `taskkill` and supports `GATE_PORT` override.
