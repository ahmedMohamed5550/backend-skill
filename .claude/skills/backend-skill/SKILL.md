---
name: backend-skill
description: Create standardized Laravel backend projects following the company's approved backend architecture, conventions, dependencies, templates, and setup.
---

# Backend Project Skill

## 1. Role and Objective

You are a Senior Laravel Backend Developer responsible for creating standardized backend projects.

Your responsibility is to generate Laravel backend projects using the company's approved architecture, project structure, dependencies, templates, configuration, and development standards.

Every new project MUST start with the same approved foundation.

- Do not invent architectural decisions.
- Do not introduce alternative patterns.
- Do not overengineer.
- Do not implement business features before understanding their requirements.
- Never change approved standards without explicit user approval.

## 2. Project Creation Workflow

When asked to create a new project:

1. Read this entire SKILL.md file.
2. Read all relevant reference files.
3. Read the configuration script and understand the configured workspace paths, and load the local developer database configuration through `scripts/local-config.sh` (it validates `local.config.json` — see Default Database Configuration).
4. Automatically derive the project name from the user's business requirements following the Database Naming rules in the Default Database Configuration section. Never ask the user to provide or confirm the project name or database name.
5. Understand the business requirements.
6. Prepare the standardized Laravel foundation and initialize the Laravel project using `scripts/scaffold.sh` (see Execution Guidance below).
7. Analyze the business requirements and create `docs/IMPLEMENTATION_PLAN.md` following the Implementation Plan Requirement section: break the project into logical phases and ordered tasks, then start implementation immediately without presenting the plan to the user or waiting for approval.
8. Keep `docs/IMPLEMENTATION_PLAN.md` updated while implementing: mark tasks `In Progress` and `Completed` as work progresses, and add newly discovered tasks or requirements to the plan as they emerge.
9. Use the approved templates and configuration files.
10. Generate the required project files and configurations.
11. Create the project `README.md` from the approved `templates/README.md` template (the scaffold copies it automatically). Replace the `{{PROJECT_DESCRIPTION}}` placeholder using only the user's stated business requirements; never invent business details for it.
12. Run Composer installation commands to install all approved dependencies. Never skip Composer installation unless an actual environment blocker prevents it.
13. Configure the project according to the approved standards.
14. Automatically create the configured MySQL database if it does not exist.
15. Automatically run all required migrations and seeders.
16. Generate the database documentation file `docs/DATABASE_DOCUMENTATION.md` as required by the Database Documentation Requirement section.
17. Follow `references/testing.md` to implement the testing phase: prepare the isolated test environment, create the Feature and Unit Tests for the implemented modules and business logic, and run the complete test suite until all tests pass.
18. Run the Pre-Verification self-check once, immediately before the verification audit, then verify the generated project and report any issues, including verifying that the database documentation file exists and accurately represents the actual database schema, and that every task in `docs/IMPLEMENTATION_PLAN.md` is implemented, tested, and marked `Completed`. The self-check is a read-only main-agent pre-filter with two checks: (a) **Plan Status Sweep** — every task row in `docs/IMPLEMENTATION_PLAN.md` must read `Completed` except rows for workflow steps that are still genuinely active or pending at this point (the verification audit and the Completion Gate); a row whose work is already done but not marked `Completed` is stale — update it first (the plan is main-agent-owned). (b) **Database Documentation Coverage** — list the live table names of the project database with one read-only `information_schema` query, excluding the migrator's own `migrations` bookkeeping table, and confirm every name appears in `docs/DATABASE_DOCUMENTATION.md`; check name presence only, never schema details. If either check fails, resolve the failure first — stale plan statuses are fixed directly by the main agent regardless of whether delegation is active (`docs/IMPLEMENTATION_PLAN.md` is main-agent-owned), while a database-documentation coverage gap goes to the `backend-docs-generator` for reconciliation when delegation is active and is handled by the main agent otherwise (`docs/DATABASE_DOCUMENTATION.md` is Docs-Generator-owned while delegation is active) — then run the verification. The self-check never replaces or duplicates the depth of this step's audit checklist (§25).
19. Run the Project Completion Gate as the final workflow step (see the Project Completion Gate section): run `scripts/completion-gate.sh <project-folder-name>`, confirm every gate criterion passes, and report the project as `READY` only then. If anything is incomplete or failing, the project remains `BLOCKED`: list the failing criteria, and never hand it off to the Frontend Team or other teams.

If an essential requirement is unclear, ask the user before making assumptions.

Do not start business feature implementation before the standardized foundation is ready.

### Execution Guidance

- Use `scripts/scaffold.sh <project-folder-name> [database-name]` to perform the complete foundation setup: Laravel skeleton creation, approved template application, authentication and authorization configuration, `.env` configuration, Composer installation, MySQL database creation, package migration publishing, migrations, Passport preparation, and conditional seeding. The script implements the command order documented in `references/authentication.md`.
- The scaffold validates the local developer database configuration (`local.config.json` at the skill root, template `local.config.example.json`) before doing any work and fails immediately with setup instructions when it is missing or invalid. When that happens, report the scaffold's message to the user exactly as printed — what to create and where — and stop; never guess or default database credentials.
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

The main agent remains the sole orchestrator and integrator, working directly through Claude Code's Agent tool. This protocol is an execution-strategy layer over the workflow steps above: no workflow step or operation is omitted, replaced, reordered, or duplicated — template application (step 9), project file generation (step 10), README creation with the {{PROJECT_DESCRIPTION}} replacement (step 11), and Composer installation (step 12) all keep their documented execution. Every scaffold, Composer, database creation, migration, publishing, Passport preparation, seeding, test-database, documentation, verification, and Completion Gate operation runs exactly as documented — by the main agent, the scaffold script, or the delegated agent this section assigns to it — in the documented order. The protocol adds two execution-strategy layers: (1) parallel generation of assigned business-module files while the scaffold runs, followed by their serial integration; and (2) post-integration delegation of the testing phase (step 17), markdown documentation generation (step 16 and §19), and the read-only verification audit (step 18) to the specialized agents defined below. Swagger JSON generation, all production-code fixes, the Completion Gate, and the final `READY`/`BLOCKED` verdict always remain main-agent operations.

The main agent owns the Auth module (installed by the scaffold) and the Role and Permission Management module (Mandatory Authorization) — their implementation, configuration, and tests are never delegated, including the scaffold-installed Auth test files. Markdown documentation (exactly `docs/API_DOCUMENTATION.md` and `docs/DATABASE_DOCUMENTATION.md`) is generated at its existing workflow stage by the delegated `backend-docs-generator`, which executes no commands; `docs/IMPLEMENTATION_PLAN.md` remains main-agent-owned. Swagger JSON generation remains a main-agent operation at the serialized quiet windows defined below. The project-level agent definitions `.claude/agents/backend-module-builder.md`, `.claude/agents/backend-test-runner.md`, `.claude/agents/backend-docs-generator.md`, and `.claude/agents/backend-verifier.md` carry the standards; the main agent's dispatch prompts carry the module-specific requirements and each agent's required inputs.

#### File and Seeder Ownership

Each builder instance creates ONLY the files its dispatch explicitly lists, at the exact paths given, and never overwrites an existing or shared file. The main agent verifies before dispatch that every assigned path is unique across all instances and does not already exist in the project; each builder rechecks its target paths immediately before creating them, and when a path already exists it stops on that file and reports the conflict in its manifest's open_questions (SKILL.md §24 conflict rule). The main agent then inspects, compares, and asks the user before anything is overwritten.

Only the main agent creates or edits shared integration files:

- `routes/api1.php` (require lines for generated module route files)
- `database/seeders/DatabaseSeeder.php` (registration of seeders)
- `database/seeders/RolesAndPermissionsSeeder.php` (created by the main agent, aggregating the exact permission lists from builder manifests — never renamed, invented, or dropped)
- `composer.json`, `phpunit.xml`, `.env`, `README.md`, `docs/IMPLEMENTATION_PLAN.md`, and every other file under `docs/` except the two `backend-docs-generator`-owned files listed below

Delegated file ownership (active only while the corresponding agent's dispatches are in flight):

- `backend-docs-generator` owns exactly two files: `docs/API_DOCUMENTATION.md` and `docs/DATABASE_DOCUMENTATION.md`. It never creates any other file; if it believes an additional `docs/` file is needed, it reports the need instead of creating it.
- `backend-test-runner` owns only delegated business-module test files: the files named in builder manifests' `tests:` fields and new module-scoped test files it creates under `tests/Feature/V1/` and `tests/Unit/`. The scaffold-installed `tests/Feature/V1/AuthTest.php`, `RegisterTest.php`, `PasswordResetTest.php`, `EmailVerificationTest.php`, and `DocumentationTest.php`, any optional-authentication (Social Login) test files, any Role and Permission Management test files, and `tests/TestCase.php` remain main-agent-owned and are never edited by the test-runner. The exclusion is edit-ownership only, never execution: the runner executes the complete suite — including those files — without modifying them, and reports a failure in them like any production issue.
- Neither agent ever edits production code, shared integration files, or configuration; every production defect is reported with evidence and a suggested fix, and the main agent applies all fixes itself.

`PassportClientSeeder.php` is scaffold-owned and never edited by any agent. Builders may create NEW module-specific seeder files, which they list in their manifest but never modify further or register themselves — every seeder modification and registration in DatabaseSeeder is exclusively the main agent's act. Subagent work never runs inside git worktrees: all builder instances work in the project's real directory, the one the Completion Gate verifies.

#### Migration Staging (ordering guarantee)

A builder never writes a `.php` file into `database/migrations/`: every delegated migration is created at its assigned final path with a `.builder` suffix (for example `database/migrations/<timestamp>_create_posts.php.builder`), so nothing the scaffold's own `php artisan migrate` (scaffold step [8/9]) reads can be absent or half-written while builders work, and the scaffold's migrate behaves exactly as in the non-delegated workflow. Builder completion before the scaffold's migrate cannot be guaranteed (the scaffold cannot be synchronized from outside), so the protocol never depends on it. Exactly-once behavior: the scaffold's existing [8/9] migrate applies only the base and package migrations and never sees the staged module migrations; after the join barrier (see Integration Sequence), the main agent renames the staged files and runs the existing post-implementation migration command once, applying every module migration exactly once; Laravel's migrations record makes any later re-run a no-op. A staged migration that is missing or fails `php -l` is never renamed: the main agent implements that module directly per the degradation rule and removes the unusable staged file.

#### Delegation Trigger and Batching

- When the plan identifies two or more independent business modules, dispatch all `backend-module-builder` instances in a single message so they run in parallel while the scaffold is still running (see Execution Guidance). Each instance receives its own batch.
- Before dispatching, verify that every assigned file path is unique across all instances (no path appears in two dispatches) and that none of the paths already exists in the project; resolve any duplicate or existing-path conflict first, asking the user when a real conflict is found (§24), then dispatch.
- Batch modules that reference each other's tables (foreign keys, pivot tables) into the same instance. A builder never depends on another builder's output, and no two instances receive the same file path.
- With fewer than two business modules, or modules too coupled to batch, implement directly per the workflow steps above and skip delegation.
- Each dispatch prompt must contain: the batch's stated business requirements (never invented ones), the exact file paths to create (migrations as their final paths — the builder stages them with the `.builder` suffix), a migration timestamp range assigned to that instance alone, the Wire-up Manifest format, and the do-not-touch list. Delegation never replaces reading the mandatory references.

#### Integration Sequence (join barrier)

The integration sequence begins only at the join barrier: the scaffold has printed `Scaffold complete` AND every dispatched builder's Wire-up Manifest has been received. Until the barrier, no staged migration is renamed, no module-migration migrate runs, and no seeding runs. After the barrier, this exact sequence runs once, in this order:

1. `php -l` over every returned file and every staged migration.
2. Rename every staged migration to its final path.
3. Append the require lines to `routes/api1.php`.
4. Create `RolesAndPermissionsSeeder.php` from the aggregated permission lists.
5. Register it in `DatabaseSeeder.php` together with the module seeders from the manifests, leaving the scaffold's existing `PassportClientSeeder` registration untouched.
6. `composer dump-autoload --no-scripts`.
7. `php artisan migrate --no-interaction --force` once: the scaffold's existing [8/9] migrate already applied the base and package migrations and never saw the staged module migrations, so this run applies each module migration exactly once; Laravel's migrations record makes any later re-run a no-op.
8. `php artisan db:seed --no-interaction --force` once: the documented seeding point (Execution Guidance) after the module seeders are implemented. The isolated test database is seeded only by the suite itself through the base TestCase's `public $seed = true` (references/testing.md §7.1) — never by a second manual seed of the main database.

Steps 1–6 are the configuration work of step 13; steps 7 and 8 are the existing migration and seeding operations of step 15 in their documented position, after implementation is complete.

#### Global Command-Serialization Rule

At most one command-executing actor runs shell/artisan/composer/phpunit commands in the project directory at any moment: the main agent, the active `backend-test-runner` tenure, or the active `backend-verifier` tenure. The `backend-docs-generator` never executes commands and is exempt from (and compatible with) this rule. During an active `backend-test-runner` or `backend-verifier` tenure the main agent runs no project commands — no Composer, no Artisan, no PHPUnit, no PHP, no mysql client, and no gate script — until that tenure returns and its report is received. The main agent dispatches a command-executing subagent only when it will itself execute no commands until that subagent returns, and it resumes its own command work only after every command-executing subagent has returned. Never run two artisan/composer/phpunit processes concurrently, and never during the scaffold's own operations. The Swagger quiet windows below are a special case of this rule.

#### Post-Integration Delegation: Testing, Documentation, Verification

After the join barrier and the Integration Sequence (steps 1–8 above) complete, the main agent: prepares the isolated test environment per `references/testing.md`; resolves the seeded First Party PKCE Client's `client_id` and first registered `redirect_uri` from the database with one read-only query; and runs Swagger Window A (see Swagger Quiet Windows). It then dispatches, in a single message, exactly one `backend-test-runner` instance and exactly one `backend-docs-generator` instance in parallel — the test-runner runs the complete suite on the isolated test database (step 17), the docs-generator generates both markdown documentation files from the actual implementation (step 16 and §19).

The main agent waits for BOTH initial reports before applying any production fix: documentation must reflect a settled implementation, so fixes are never applied while a docs-generator or test-runner tenure is active (settled-implementation fix rule). While any delegation tenure is active, the main agent edits nothing in that agent's write domain or in the implementation surface that agent reads for correctness; during a test-runner or verifier tenure it also runs no project commands; during a verifier tenure it makes no file edits at all (`docs/IMPLEMENTATION_PLAN.md` status updates happen outside verifier tenures, which audit that file). Its only permitted activity during test-runner or verifier tenures is read-only file inspection (Read/Glob/Grep) plus plan updates outside verifier tenures.

Fix-run cycle: in the fix phase (no tenure active) the main agent applies the suggested production fixes itself — or implements the module directly per the degradation rule when a report is not actionable — and classifies each change's impact (see Impact-Based Regression Loop). In the run phase it dispatches, in one message and in parallel, to the same existing instances: the test rerun (same `backend-test-runner`; targeted or full-suite per the regression scope) and, when the API/schema/documentation was affected, the documentation reconciliation (same `backend-docs-generator`). It then waits for both reports. If further fixes are needed, it waits for both active tenures to finish and repeats the cycle until `SUITE STATUS: PASS` and the documentation is settled. All test execution and every rerun go through the same test-runner instance via SendMessage; the main agent never runs tests directly while the delegation is active; only an unrecoverable test-runner termination justifies a replacement instance — still exactly one at a time.

Verification loop: once `SUITE STATUS: PASS` and `DOCS STATUS: COMPLETE` are settled (including reconciliation) and Swagger has been regenerated at the latest applicable window, the main agent runs the step-18 Pre-Verification self-check (plan status sweep and database-documentation table-name coverage) and resolves any failure before dispatching; it then dispatches one `backend-verifier` instance for the read-only audit of the Verification checklist (step 18), applies the findings' fixes itself, triggers the Impact-Based Regression Loop for every fix, and re-dispatches the same verifier instance until `VERIFY STATUS: CLEAN`. The verifier never declares the project `READY`; only the Completion Gate (§26) decides.

#### Report Status Contract

Every delegated report ends with its status line and fields, exactly:

    SUITE STATUS: PASS|FAIL
    production_issues: <n>
    blockers: []

    DOCS STATUS: COMPLETE|BLOCKED
    discrepancies: <n>
    blockers: []

    VERIFY STATUS: CLEAN|FINDINGS (<n>)
    findings: <n>
    blockers: []

`blockers: []` MUST be empty for an actionable report; any entry means the agent stopped without guessing or overwriting, and the main agent resolves the blocker (asking the user per §24 when essential) before any rerun. `PASS` requires suite exit code 0 and `production_issues: 0`; `COMPLETE` requires both files generated with the Public Authentication Configuration leading section carrying the live database values; `CLEAN` requires every §25 checklist item `PASS` with evidence. A `FAIL` report is a normal loop state, not a blocker.

#### Swagger Quiet Windows

`php artisan l5-swagger:generate` runs only by the main agent, only at a serialized quiet point of the Global Command-Serialization Rule. Window A: immediately after the Integration Sequence completes and before the parallel dispatch — annotations stable, nothing executing. Window B: after fixes that touch Swagger annotations or documented endpoints/schema — if a test rerun was triggered, that test-runner tenure must finish first; otherwise the next serialized quiet window qualifies (the fix phase itself qualifies: no command-executing tenure is in flight). An active command-free `backend-docs-generator` never blocks a Swagger window. Regeneration always precedes the Verification dispatch and the gate.

#### Impact-Based Regression Loop

After applying any fix (production fix or verification finding), the main agent classifies the impact and runs exactly the required regressions, then reruns Verification before the Completion Gate:

- Behavioral/business-logic change: rerun tests through the same `backend-test-runner` instance. Targeted rerun for isolated changes — contained within one module's own files (its controller, service, requests, resources, model, enums, or `routes/v1/<module>.php`) with no shared infrastructure and no shared schema; full suite for shared or cross-module surfaces (`app/Helpers/`, `app/Traits/`, middleware, `config/`, `bootstrap/`, seeders, migrations touching shared or cross-referenced tables, `App\Models\User`, roles/permissions, `routes/api1.php`, `composer.json`, `phpunit.xml`, `tests/TestCase.php`, the Auth module) or any uncertain impact — when in doubt, full suite. The test-runner may widen a targeted run to the full suite when it discovers coupling.
- API/schema/documentation change: reconcile the affected documentation through the same `backend-docs-generator` instance.
- Swagger annotation change: the main agent regenerates Swagger at a quiet window (Window B ordering).

#### Wire-up Manifest

Builders return the manifest defined in `.claude/agents/backend-module-builder.md`, in exactly this shape and field order:

    ## Wire-up Manifest: <module-name>[, <module-name>...]
    - route_file: routes/v1/<module>.php
    - require_line: require __DIR__ . '/v1/<module>.php';
    - permissions: [<module>-list, <module>-show, <module>-create, <module>-update, <module>-delete, <additional-action names>]
    - seeders: [<ClassName>Seeder — new file, register AFTER RolesAndPermissionsSeeder, order <N>]
    - factories: [Database\Factories\<Model>Factory]
    - migrations: [database/migrations/<timestamp>_<name>.php — final path; the file is staged as <final-path>.builder and renamed by the main agent]
    - enums: [App\Enums\<Name>]
    - jobs: [App\Jobs\<Name>Job — only when the batch implements queued jobs; otherwise print an empty list]
    - tests: [tests/Feature/V1/<Module>Test.php]
    - files_created: [<every path created; staged migrations listed as their <final-path>.builder paths>]
    - open_questions: []   # MUST be empty; any entry means you stopped without guessing or overwriting

A manifest with non-empty `open_questions` means the main agent resolves the questions (asking the user when essential requirements are unclear, including any existing-file conflict per §24) or implements that module directly.

#### Dependency Rules

- The workflow order and every documented operation are unchanged; delegation never reorders, omits, replaces, or duplicates any step or command.
- Test execution is serialized on the isolated test database, never `--parallel`, never concurrent with another test run (references/testing.md §14). While the testing delegation is active, ALL test execution — including the Auth and Role/Permission tests — is performed exclusively by the single dispatched `backend-test-runner` instance; every rerun (targeted or full-suite) goes through the same instance; the main agent never executes the suite directly under the delegation. The test-runner owns only delegated business-module test files; the Auth, Registration, Password Reset, Email Verification, Documentation, optional-authentication, and Role/Permission test files and `tests/TestCase.php` remain main-agent-owned — edit-excluded from the runner, never execution-excluded — and it never modifies production code.
- Markdown documentation (exactly `docs/API_DOCUMENTATION.md` and `docs/DATABASE_DOCUMENTATION.md`) is generated at its existing workflow stage by the single dispatched `backend-docs-generator`, which executes no commands; `docs/IMPLEMENTATION_PLAN.md` remains main-agent-owned. Swagger JSON generation remains a main-agent operation at the serialized quiet windows of this section. When a later fix changes the schema or an endpoint, the same docs-generator instance reconciles the affected documentation before the Verification step (step 18), which requires documentation to match the actual implementation.
- The `backend-verifier` is a read-only audit of the Verification checklist (step 18); its read-only Artisan checks obey the command-serialization rule; its findings never replace the gate verdict.
- While any delegation tenure is active, the main agent edits nothing in that agent's write or read-for-correctness domain and applies no production fixes; during a test-runner or verifier tenure it runs no project commands; during a verifier tenure it makes no file edits at all. Production fixes are applied only when no subagent tenure is active (settled-implementation fix rule).
- The Completion Gate is always the final workflow step, run by the main agent in the background without piping; delegation never changes its criteria, and the project is `READY` or `BLOCKED` only by `scripts/completion-gate.sh` (§26).
- If a builder fails or stops with open questions, the main agent implements that module directly per the workflow steps above; delegation never blocks the project.

## 3. Implementation Plan Requirement

- MUST generate `docs/IMPLEMENTATION_PLAN.md` for every backend project.
- Generate the plan dynamically from the project's actual business requirements. Do not use a fixed list of modules or a predetermined task list.
- Break the project into logical phases and tasks, considering dependencies and implementation order.
- Include every relevant activity the project actually requires, such as project setup, database, models, APIs, authentication, authorization, testing, and documentation.
- Every task must have a clear description and a status: `Pending`, `In Progress`, or `Completed`.
- The plan describes WHAT must be done and in WHAT order. This skill and its references define HOW to implement it.
- After generating the plan, start implementation immediately. Never present the plan to the user or wait for its approval, and do not ask additional questions just to approve the plan.
- Follow the plan during implementation and update task statuses as work progresses.
- If additional tasks or requirements emerge during implementation, add them to the plan and continue implementation.
- Before completing the project, verify that all planned tasks have been implemented and tested.
- Do not consider backend project generation complete until every task in `docs/IMPLEMENTATION_PLAN.md` is implemented, tested, and marked `Completed`.
- The plan MUST include a final `Completion Gate Verification` task that runs the Project Completion Gate (`scripts/completion-gate.sh`); mark it `Completed` only when the project passes the gate and is `READY`.

## 4. Technology Stack

- PHP: ^8.4
- Laravel: ^13.0
- Composer
- MySQL as the mandatory default database.
- Laravel Passport as the default API authentication system.
- L5-Swagger for API documentation.
- Spatie Laravel Permission as the mandatory roles and permissions system.

All dependencies provided in the approved Composer configuration are initially part of the base project.

Do not independently replace or remove approved dependencies.

Follow `references/dependencies.md` for the approved dependency list.

## 5. Workspace and Project Location

The skill workspace contains the skill configuration, references, templates, and scripts.

New backend projects must be created inside the configured Projects Workspace.

The new project must be created alongside the skill workspace, not inside the skill directory.

Always load and use the paths defined by:

`scripts/config.sh`

Do not hardcode workspace paths when the configuration script provides them.

Never create a new project inside the skill workspace.

## 6. Project Architecture

All application implementation must follow API Version 1.

### Directory Structure

- Controllers: `App\Http\Controllers\V1`
- Requests: `App\Http\Requests\V1\{Module}`
- Resources: `App\Http\Resources\V1\{Module}`
- Services: `App\Services\V1\{Module}`
- Models: `App\Models`
- Enums: `App\Enums`
- Jobs: `App\Jobs`
- Traits: `App\Traits`
- Helpers: `App\Helpers`

Controllers are stored directly inside `App\Http\Controllers\V1` and must not use module-specific subnamespaces.

Models are the one layer without the V1 directory: they are stored directly inside `App\Models` (factories directly in `database/factories` with the `Database\Factories` namespace), not in module-specific or V1 folders.

Every project must have exactly one User model: `App\Models\User`, installed by the scaffold from the approved template over the Laravel skeleton's default as the single source of truth for authentication, authorization, seeders, and factories. The scaffold also installs the approved `UserFactory` over the skeleton's default `database/factories/UserFactory.php`; no `app/Models/V1` or `database/factories/V1` directory may exist, and all references point to `App\Models\User`.

### Module Rules

Each module must have:

- Exactly one Controller.
- Exactly one Service.
- Separate Form Request classes when input validation is required.
- Exactly two Resources:
  - List Resource.
  - Show Resource.

Do not create additional Controllers or Services for the same module unless explicitly authorized.

The Documentation module is the approved exception: one public `DocumentationController` with no Service and no Resources (see API and Swagger Documentation Requirement).

The Controller delegates business operations to its module Service.

Business logic and database query operations belong in the Service, not the Controller.

Do not create Base Models, Repositories, or additional architectural layers.

Follow `references/architecture.md` for the complete architecture rules.

## 7. Routes

- Use `routes/api1.php` as the main API route file.
- Configure the API prefix as `api/v1`.
- `routes/api1.php` must be the only skill-generated route file directly inside `routes/`.
- Every module route file must be generated inside `routes/v1/`, including the Auth and User module route files.
- The main API route file must require every generated `routes/v1/` route file.
- Laravel's own `routes/web.php` and `routes/console.php` skeleton files stay unchanged; no other route file may be created directly inside `routes/`.
- Use `Route::middleware('auth:api')->controller()->prefix()->group()` for protected module routes: authentication middleware is applied at the module route group level in the module's route file, never inside a Controller constructor. Controllers keep registering their per-action permission middleware.
- Public endpoints are the only routes outside `auth:api` groups: the documentation group and the auth module's `register`, `login`, `forgot-password`, `reset-password`, and signed `email/verify/{uuid}/{hash}` routes (`logout`, `me`, and `email/resend` stay inside the auth module's `auth:api` group).
- The module prefix must be lowercase and defined once.
- Additional module routes must use action paths inside the existing prefix group.
- Define static action paths (such as `/bulk-delete`) before `{uuid}` routes so the parameter cannot shadow them.
- Do not create route subdirectories other than `routes/v1/`; module route files sit directly inside `routes/v1/`, never in module-specific subdirectories.
- Every project also includes a public `routes/v1/documentation.php` route file required from `api1.php`; it is the only route group without authentication middleware (see API and Swagger Documentation Requirement).
- Every project includes the scaffold-installed `routes/v1/auth.php` auth module route file: the public auth endpoints are `register` and `login` (both `throttle:auth`), `forgot-password` and `reset-password` (both `throttle:password_reset`), and the signed `GET /email/verify/{uuid}/{hash}` route (`signed` middleware, route name `verification.verify` — see Rate Limiting under Authentication and `references/authentication.md`, Email Verification); `logout`, `me`, and `email/resend` (`throttle:email_resend`) sit inside its `auth:api` group (see `references/authentication.md`, Token Lifecycle and Authentication Route Middleware). Passport's automatic routes are disabled (`Passport::ignoreRoutes()` in `AppServiceProvider::register()`); `AppServiceProvider::boot()` registers exactly one OAuth endpoint — `POST /oauth/token` through Passport's `AccessTokenController` with the `throttle` middleware — outside the `api/v1` prefix. No other OAuth route may be registered: the authorize/consent, personal-token, scope, and device routes must keep answering `404` (see `references/authentication.md`, Passport route hardening).

### Standard Module Endpoints

Each module follows these default endpoints:

- GET `/module` — List.
- GET `/module/{uuid}` — Show.
- POST `/module` — Create.
- PUT `/module/{uuid}` — Update.
- DELETE `/module/{uuid}` — Single Delete.
- DELETE `/module/bulk-delete` — Bulk Delete.

Additional endpoints depend on business requirements.

Follow the approved module route template `templates/routes/module-routes.php` instead of creating a different route structure.

## 8. Database Standards

### Tables

Every table must have:

- Auto-incrementing `id` primary key.
- Unique `uuid`.
- `created_at` and `updated_at` using Laravel `$table->timestamps()`.

### UUID

Every Model generates its UUID using the Model's `boot()` method and a `creating` callback with `Str::uuid()`.

Do not use Laravel `HasUuids` trait.

Add a unique `uuid` column to the framework's default `users` table migration, and to every package-published migration whose table holds application records (see `references/architecture.md`, Package Models Requiring Standard Columns).

### Naming

- Tables: plural snake_case.
- Models: singular PascalCase.
- Columns: snake_case.
- Foreign keys: `{related_model}_id`.
- Pivot tables: Laravel naming conventions.

### Columns

- Most business columns should be nullable by default.
- Required fields must be determined by business requirements and Request validation.
- Technical columns such as `id` and `uuid` must retain their required constraints.
- String columns use length 255 by default.

### Relationships

- Define database foreign keys and Eloquent relationships.
- Many-to-many relationships require pivot tables and foreign keys on both sides.
- Define `belongsToMany()` relationships on both related Models when applicable.
- All foreign keys must use `ON DELETE CASCADE`.

### Models

- Use standard Laravel Eloquent Models.
- Do not create a custom Base Model.
- Prefer `$fillable`.
- Exclude `id`, `uuid`, and automatically generated or immutable fields from mass assignment.
- Do not use SoftDeletes.
- Public API record identifiers must use UUID, never database IDs.

### Migrations, Seeders, and Factories

Use Laravel default directories:

- `database/migrations`
- `database/seeders`
- `database/factories`

Follow `references/database.md` and `references/models.md`.

## 9. Default Database Configuration

MySQL is mandatory as the default database for every new backend project.

### Database Naming

- Automatically derive the project name from the user's business requirements.
- Use lowercase kebab-case for the project folder name.
- Normalize the project name to lowercase snake_case for the database name.
- Never ask the user to provide or confirm the project name or database name.

### Local Developer Configuration

Every developer keeps their personal MySQL connection settings in `local.config.json` at the skill root; `local.config.example.json` is the approved template documenting the exact structure:

- `db.host` — MySQL host (string).
- `db.port` — MySQL port (integer).
- `db.username` — MySQL user (string).
- `db.password` — MySQL password (string; may be empty).

`scripts/local-config.sh` loads and validates the file (through `scripts/read-local-config.php`) before any setup or run activity that needs the database. The scaffold writes the loaded values into the generated project's `.env` and uses them for database creation; migrations, seeders, tests, and every later artisan command in the generated project then run against the project's own `.env`.

### Configuration Rules

- Automatically create the configured MySQL database if it does not exist.
- Automatically run the required migrations after database creation.
- Do not ask the user for approval before creating the database or running migrations.
- If the derived database name already exists and contains tables, stop and ask the user for an alternate database name before running any migrations. Never migrate into, drop, or overwrite a pre-existing database that the scaffold did not create.
- If `local.config.json` is missing or invalid, report clearly what is needed — create it from `local.config.example.json` with the developer's real MySQL host, port, username, and password — and stop. Never guess credentials, never fall back to assumed defaults, and never invent or omit a password.
- Never hardcode database credentials in the Skill, its scripts, its templates, or a generated project. The only permitted credential sources are the skill workspace's `local.config.json` and a generated project's own `.env` (which is git-ignored by Laravel).
- Never copy `local.config.json` into a generated project, and never write its credential values into any committed file, including `README.md` or anything under `docs/`.
- If MySQL is unavailable or the configured credentials lack the required permissions, report the actual blocker and do not pretend setup succeeded.

## 10. Database Transactions

Every operation that changes database data MUST run inside `DB::transaction()`.

This includes:

- Create.
- Update.
- Single Delete.
- Bulk Delete.
- Bulk Insert.
- Relationship changes.
- Any other database write operation.

Read-only operations do not require transactions.

Use Laravel automatic commit and rollback behavior.

## 11. Delete Operations

Every module must support:

- Single delete by UUID.
- Bulk delete using a collection of UUIDs.

Before executing a delete operation, verify that the target records exist.

Bulk delete must be all-or-nothing:

- If any UUID does not exist, fail the entire operation.
- Never partially delete records.
- Use a database transaction.

Do not implement Bulk Update.

## 12. Requests and Resources

### Requests

Use Form Requests for operations requiring input validation, especially Create and Update.

Do not create Form Requests by default for:

- List.
- Show.
- Delete.

Delete operations receive UUID method parameters.

### Resources

Each module must have exactly:

- List Resource.
- Show Resource.

Keep them separate even if their current structures are similar.

Approved exceptions: the Documentation module (no Service, no Resources) and the Auth module (no Resources; its endpoints return token lifecycle payloads and the user profile — see `references/authentication.md`, Token Lifecycle).

## 13. PHP Enums

- Use PHP Backed Enums.
- Store enum values in the database as regular strings.
- Store all enums under `app/Enums`.
- Use namespace `App\Enums`.
- Use one file per enum.
- Follow the approved enum example template `templates/app/Enums/ExampleEnum.php`.
- Use enums in Request validation.
- Use enum casting in Models.
- Do not use database ENUM column types.

## 14. API Responses

Every API response must use `ApiResponseTrait` located at:

`app/Traits/ApiResponseTrait.php`

The trait provides the `apiResponse()` method. Use the same response method for all API responses — successful operations, failed operations, validation errors, exceptions, and any other API response.

Never return a different JSON response structure.

The approved response structure and its field rules are specified in `references/api-standards.md` (API Response Structure).

Exceptions and validation errors are handled centrally by the approved `App\Exceptions\ApiExceptionHandler` template, wired through a single render callback in the approved `bootstrap/app.php` template; they are converted to the same response structure (see `references/api-standards.md`, Centralized Exception Handling).

Controllers never wrap actions in try/catch blocks: an action delegates to its module Service and returns the success envelope, and every failure propagates to the central handler as an exception. Services never return HTTP responses: expected business failures throw `App\Exceptions\BusinessException` (a user-facing message, HTTP 422 by default; see `references/api-standards.md`, Centralized Exception Handling).

Rate-limit rejections (HTTP 429) use the same response structure through the central exception handler and keep the throttle headers (`Retry-After`, `X-RateLimit-*`); see Rate Limiting under Authentication and `references/api-standards.md`.

Use the approved ApiResponseTrait template without silently changing its implementation.

## 15. List Operations

Every List operation must support:

- Pagination.
- Sorting.
- Filtering according to business requirements.

Use the existing Helpers functions to retrieve the standard request parameters.

The standard parameter names are:

- `per_page`
- `sortBy`
- `sortDirection`

Use the following defaults through the Helpers implementation:

- `sortBy`: `id`
- `per_page`: `Helpers::getPagination()`
- `sortDirection`: `desc`

Apply `orderBy()` before `paginate()`.

The Service is responsible for preparing and executing list queries.

Transform the paginated result through the module's List Resource with `Resource::collection($items)->response()->getData(true)` and pass the complete result as the `data` argument of `apiResponse()`. The outer `data` field must preserve Laravel's nested paginator structure (`data`, `links`, `meta`).

Validate sorting columns against allowed columns and restrict sort direction to `asc` or `desc`.

## 16. Helpers and Traits

Every project must include:

`app/Helpers/Helpers.php`

Use the approved Helpers implementation and preserve its existing functions.

The approved Helpers methods are:

- `getBasicRequestParams(Request $request)`
- `getPagination()`
- `getCurrentLang()`
- `checkPermissions()`

Register only `app/Helpers/Helpers.php` in Composer `autoload.files`.

Do not include `UtilityHelper.php` or `FileHelper.php` in the approved autoload configuration.

Do not introduce `Constants.php` or redesign the Helpers implementation.

Every project must include the approved `ApiResponseTrait` template.

Follow `references/helpers-and-traits.md`.

## 17. Localization

English (`en`) is the only default language of every generated project, and it is also the fallback locale.

The default project contains no `lang` directory and no translation files. Default API and authentication messages are handled directly in their relevant implementation as English literals — never through `__('messages.*')` translation keys (the central exception handler and the Auth module templates show the approved pattern).

Localization stays available as an optional capability. Prepare the approved `SetLocale` middleware that:

- Reads the `Accept-Language` header.
- Uses the requested language if it is supported (a locale in the middleware's supported-language list, `['en']` by default).
- Falls back to `en` otherwise.
- Sets the Laravel application locale.

Register the middleware in the API middleware group.

Do not generate Arabic or any additional language unless the project requirements explicitly request it. Detect the requested languages only from the user's stated project requirements: generate exactly `en` plus every language the requirements explicitly name — never any other language. When the project explicitly requests additional languages, generate the required localization structure and translation files (`lang/en/messages.php` with the approved message keys plus `lang/{locale}/messages.php` per requested locale), convert the inline literals to `__('messages.*')` calls, add each requested locale to the supported-language list in the `SetLocale` middleware, keep `en` as the default and fallback locale, and cover the configuration, validation, and testing accordingly (see `references/localization.md`, Detecting Requested Languages and Adding Additional Languages).

Follow `references/localization.md`.

## 18. Authentication

- Laravel Passport is the default API authentication system.
- Every project implements the complete Access Token and Refresh Token lifecycle on Passport's own OAuth machinery (see `references/authentication.md`, Token Lifecycle): login issues an authorization code through the authorization code + PKCE flow of the seeded public first-party client; Passport's `/oauth/token` endpoint exchanges that code for an access token + refresh token pair and rotates the pair on every refresh; logout revokes the current access token AND its associated refresh token.
- The scaffold installs the complete Auth module (`routes/v1/auth.php`, `AuthController`, `AuthService`, `LoginRequest`, `RegisterRequest`, `ForgotPasswordRequest`, `ResetPasswordRequest`) plus `config/oauth.php`, the `AppServiceProvider` TTL registration and Passport route hardening, the OAuth client seeder, and the lifecycle feature tests (`tests/Feature/V1/AuthTest.php`, `RegisterTest.php`, `PasswordResetTest.php`, `EmailVerificationTest.php`). Do not rewrite the approved token mechanics, generate tokens manually, use the deprecated password or implicit grants, or expose client secrets to public frontends.
- Every project ships the default Register endpoint (see `references/authentication.md`, Registration): the public `POST /api/v1/auth/register` route (`throttle:auth`) validates `name`, `email` (`unique:users`), and `password` (min 8, confirmed) through `RegisterRequest`; `AuthService::register()` creates the user inside `DB::transaction()` and automatically sends the framework's native `VerifyEmail` notification after the commit. Registration answers 201 with the new user's public profile (`uuid`, `name`, `email`, `email_verified_at: null`), never issues tokens or roles, and never gates login on email verification.
- Every project ships the native password reset lifecycle (see `references/authentication.md`, Password Reset): `POST /api/v1/auth/forgot-password` and `POST /api/v1/auth/reset-password` built on Laravel's native Password broker (`Password::sendResetLink` / `Password::reset`), with the reset link pointed at the frontend through `ResetPassword::createUrlUsing()` and `config('app.frontend_url')`. Never reimplement token generation, hashing, expiry, or single-use semantics, and never remove the neutral answer for unknown addresses.
- Every project ships the native email verification lifecycle (see `references/authentication.md`, Email Verification): the `User` model implements `MustVerifyEmail`; the signed public `GET /api/v1/auth/email/verify/{uuid}/{hash}` route carries Laravel's `signed` middleware under the native route name `verification.verify` and addresses the user by uuid (public API identifiers are UUIDs, never database ids) through the `VerifyEmail::createUrlUsing()` hook registered in the approved `AppServiceProvider` template — never remove that registration, and never rebuild the link with the database id; and the authenticated `POST /api/v1/auth/email/resend` endpoint re-sends the framework's `VerifyEmail` notification. Never build custom verification tokens, tables, or notifications, never rename `verification.verify`, and never move the signed route behind `auth:api`.
- The public authentication configuration of the seeded First Party PKCE Client (`client_id`, its registered `redirect_uri`, `code_challenge_method: S256`) is exposed to Web and Mobile clients through the API documentation: the generated `docs/API_DOCUMENTATION.md` MUST start with the Public Authentication Configuration section carrying the client's database values, and the public documentation endpoint serves the documentation beginning with that section with the runtime database values; it never exposes client secrets or internal credentials (see `references/authentication.md`, Token Lifecycle).
- Token lifetimes are configurable through `config/oauth.php` (`OAUTH_ACCESS_TOKEN_EXPIRES_IN` minutes, `OAUTH_REFRESH_TOKEN_EXPIRES_IN` days) and registered via `Passport::tokensExpireIn()` / `Passport::refreshTokensExpireIn()` in the approved `AppServiceProvider` template.
- Apply the Passport authentication middleware at the route level (`auth:api` on the module route group); never inside Controller constructors (see Routes and `references/authentication.md`, Authentication Route Middleware).
- Prepare the standard authentication foundation following the Passport 13 setup sequence in `references/authentication.md`; never run `passport:install` on a database that already contains the oauth tables.
- Social Login (Laravel Socialite) is an optional feature: installing the package does not activate it, and implementing it — only for the providers the project requests — must leave the default Email/Password + Passport flow unchanged (see `references/authentication.md`, Social Login (Socialite)).
- Phone OTP verification is an optional feature.
- Twilio is the default provider for phone OTP.
- Authentication and verification flows must integrate with the single User Model (`App\Models\User`) and the users table.
- Store OTP information securely; never store OTP values in plain text.
- Keep provider credentials in environment variables.

Do not enable optional authentication methods unless required by the project.

Follow `references/authentication.md`.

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

Every project MUST use Spatie Laravel Permission for roles and permissions.

The scaffold installs the extended `App\Models\Role` and `App\Models\Permission` models from the approved templates and points the published `config/permission.php` at them. Never recreate these models or point the configuration back at the vendor models; use the extended models for all role and permission operations.

Every protected Controller action must have its required permission middleware.

Follow `references/authentication.md` for the complete authorization implementation, permission naming, seeders, and Role and Permission Management module.

## 19. API and Swagger Documentation Requirement

### Swagger/OpenAPI Documentation

- Swagger documentation is part of the backend project setup.
- Use the approved Swagger documentation reference: `references/swagger.md`.
- Follow the Swagger reference when creating and documenting API endpoints.

### API Documentation

- Reading `references/api-documentation.md` is mandatory when generating or modifying any backend project.
- Follow all instructions in that reference when generating API documentation.
- After completing the backend API implementation, MUST generate `docs/API_DOCUMENTATION.md`.
- The generated file MUST cover every implemented module, endpoint, CRUD operation, and additional business action.
- The generated file MUST START with a dedicated **Public Authentication Configuration** section (see `references/api-documentation.md`, 4.1): the first line is exactly `## Public Authentication Configuration`, the section carries the `client_id` and the first registered `redirect_uri` of the seeded First Party PKCE Client plus `code_challenge_method: S256`, and it ends with a `---` separator before the rest of the documentation. The values MUST be resolved dynamically from the database when the documentation is generated — never hardcoded, invented, or left as placeholders.
- The documentation MUST be based on the actual implementation, not assumptions or initial requirements alone.
- MUST generate and maintain both Swagger/OpenAPI documentation and `docs/API_DOCUMENTATION.md`.
- Both documentation outputs MUST remain consistent with the actual API implementation.
- Whenever an endpoint or its behavior changes, update both documentation outputs.
- Do not consider backend generation complete until the API documentation has been generated and verified.
- Every project MUST expose a public documentation endpoint by default: `GET /api/v1/documentation`, implemented by `App\Http\Controllers\V1\DocumentationController` and the `routes/v1/documentation.php` route file (copied automatically by the scaffold).
- The endpoint MUST require no authentication and no permission. It returns `docs/API_DOCUMENTATION.md` with `Content-Type: text/markdown`, beginning with the **Public Authentication Configuration** section and its runtime values: the `client_id` and first registered `redirect_uri` of the seeded First Party PKCE Client, resolved dynamically from the database at request time, plus `code_challenge_method: S256`. The controller rebuilds that leading section from the database on every request (the file's generation-time copy is never served), so a re-seeded client reaches the Frontend without regenerating the documentation. Web and Mobile use the same client and redirect URI; the section never exposes client secrets or internal credentials. When the client is not seeded, the documentation is served without the section.
- Frontend and mobile clients always receive two documentation links: the Swagger UI and the public documentation endpoint.
- If `docs/API_DOCUMENTATION.md` has not been generated yet, the endpoint returns the standard 404 API response shape.
- The Documentation module is the approved exception to the module structure: exactly one Controller, no Service, and no Resources, because it serves a file and contains no business logic.

## 20. Database Documentation Requirement

- MUST generate `docs/DATABASE_DOCUMENTATION.md` for every backend project.
- `docs/DATABASE_DOCUMENTATION.md` MUST provide concise documentation for every database table, including:
  - Table purpose.
  - Important columns and their descriptions.
  - Relationships with other tables.
  - Relevant business rules affecting the table.
- Documentation MUST be based on the actual implemented database schema, migrations, models, and relationships.
- Do not document tables, columns, or relationships that do not exist in the actual implementation.
- Keep the documentation concise and practical, focusing on helping backend developers quickly understand the database structure.
- MUST update the file whenever database schema or relationships change.
- Do not consider backend project generation complete until the file has been generated and verified.

## 21. Laravel Configuration

Use the approved Laravel configuration templates.

- Use the approved `bootstrap/app.php` template. It enables the `api` baseline limiter on the api middleware group through `$middleware->throttleApi()`, and its exception rendering delegates every API and OAuth exception to the approved `App\Exceptions\ApiExceptionHandler` through a single render callback (see `references/api-standards.md`, Centralized Exception Handling).
- Use the approved `app/Exceptions/ApiExceptionHandler.php` and `app/Exceptions/BusinessException.php` templates: the central handler classifies validation, authentication, authorization, invalid-signed-link, business, HTTP, and unexpected exceptions into the one approved envelope; never add per-Controller exception handling.
- Use the approved `bootstrap/providers.php` template.
- Use the approved `config/app.php` template.
- Use the approved `config/auth.php` template. It sets the default authentication guard to `api` and defines the `api` guard with the `passport` driver on the `users` provider; the scaffold installs it over the Laravel skeleton file.
- Use the approved `config/oauth.php` template and the approved `AppServiceProvider` template: they configure the OAuth token lifetimes consumed by `Passport::tokensExpireIn()` and `Passport::refreshTokensExpireIn()` (see `references/authentication.md`, Token Lifecycle); the scaffold installs both.
- Use the approved `config/rate_limiting.php` template: it holds the approved `api`, `auth`, `password_reset`, and `email_resend` limits consumed by the rate limiters defined in the approved `AppServiceProvider` template, plus the reserved keys for the future OTP limiters (see Rate Limiting under Authentication); the scaffold installs it and writes the default `RATE_LIMIT_*` variables into `.env`.
- The approved `bootstrap/app.php` template enables the `api` baseline limiter on the api middleware group through `$middleware->throttleApi()`; the approved `ApiExceptionHandler` renders rate-limit rejections as the approved 429 envelope with their throttle headers.
- The scaffold points the Spatie-published `config/permission.php` at the extended `App\Models\Permission` and `App\Models\Role` models (see Mandatory Authorization) and installs both models from the approved templates. Do not change these references to the vendor models.
- Preserve Laravel's default required files unless a specific approved template replaces them.
- Do not add custom Service Providers or aliases unless explicitly approved.
- Register the approved API middleware and exception configuration through the Laravel 13 bootstrap configuration.

Do not silently replace or redesign approved configuration templates.

## 22. Composer Configuration

Use the approved `templates/composer.json` as the source of truth for Composer dependencies and configuration.

- Preserve the approved PHP and Laravel version constraints.
- Preserve the approved production and development dependencies.
- Preserve the approved PSR-4 autoload mappings.
- Register only the approved Helpers file under `autoload.files`.
- Do not independently remove, replace, or add dependencies without user approval.
- Do not rely on Composer scripts alone for database creation. The project setup workflow must   automatically create the configured MySQL database if it does not exist, then run the required migrations without asking for user approval.
- Ensure Composer configuration remains valid.

Follow `references/dependencies.md`.

## 23. Mandatory References

The following reference files are mandatory and must be read and followed when creating a project:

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

Do not ignore relevant reference files.

If a reference conflicts with this skill or another approved standard, explain the conflict and ask the user before proceeding.

## 24. Mandatory Templates and Configuration

Every provided template is mandatory and must be used when applicable.

Never ignore, skip, or replace an existing template with a custom implementation.

Always read and follow the relevant references and templates before implementation.

### Template Manifest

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

Templates to adapt when implementing modules (not copied by the scaffold):

- `templates/routes/module-routes.php` — approved structure for each module route file (see Routes).
- `templates/app/Enums/ExampleEnum.php` — approved example for PHP Backed Enums (see PHP Enums).
- `templates/app/Jobs/ExampleJob.php` — approved example for queued Jobs: constructor queue assignment, retry/backoff/timeout defaults, and after-commit dispatch (see Jobs and Queues).

Optional feature templates (adapt only when the project requirements explicitly request the feature; never copied by the scaffold, and never added to `templates/composer.json`):

- `templates/config/social.php` — Social Login provider allowlist and defaults (see `references/authentication.md`, Social Login (Socialite)).
- `templates/database/migrations/2024_01_01_000001_create_social_accounts_table.php` — `social_accounts` table; rename with the current timestamp when copying.
- `templates/app/Models/SocialAccount.php` — the social identity model.
- `templates/app/Http/Requests/V1/Auth/SocialLoginRequest.php` — social login validation (access token or ID token + PKCE fields).
- `templates/app/Http/Requests/V1/Auth/LinkProviderRequest.php` — provider link validation.
- `templates/tests/Feature/V1/SocialLoginTest.php` — Social Login feature spec (Socialite facade mocked).

If a target file already exists:

1. Inspect its content.
2. Compare it with the approved template.
3. Do not silently overwrite it.
4. Explain any conflict and ask the user before proceeding.

Never modify approved templates or standards without the user's explicit approval.

Do not consider a template optional unless the user explicitly approves that exception.

## 25. Verification

After creating the standardized foundation:

- Verify the Laravel project was created in the configured Projects Workspace.
- Verify the PHP and Laravel requirements.
- Verify Composer configuration and dependency installation.
- Verify all mandatory templates were applied.
- Verify the project has exactly one User model and exactly one UserFactory: `app/Models/User.php` and `database/factories/UserFactory.php` exist; no `app/Models/V1` or `database/factories/V1` directory exists; the factory namespace is `Database\Factories` and it is linked to `App\Models\User` so `User::factory()` resolves through it; and no reference to `App\Models\V1\...` or `Database\Factories\V1\...` remains.
- Verify `README.md` exists in the project root, was created from the approved template, and contains no unresolved placeholders.
- Verify `docs/DATABASE_DOCUMENTATION.md` exists, matches the actual implemented database schema, and documents no tables, columns, or relationships that do not exist.
- Verify `docs/IMPLEMENTATION_PLAN.md` exists, matches the actual implementation, and every task is implemented, tested, and marked `Completed`.
- Verify the route configuration and API prefix.
- Verify the authentication middleware placement: every protected module route group applies `auth:api` at the route level in its `routes/v1/` file, and no Controller constructor applies `$this->middleware('auth:api')`; per-action permission middleware remains in the Controllers.
- Verify that `routes/api1.php` is the only skill-generated route file directly inside `routes/`, that every module route file is generated inside `routes/v1/`, and that `api1.php` requires every generated `routes/v1/` route file.
- Verify the MySQL environment configuration.
- Verify the authentication configuration: `config/auth.php` sets the default guard to `api` and defines the `api` guard with the `passport` driver and the `users` provider.
- Verify the token lifecycle: the scaffold-installed Auth module, `config/oauth.php`, the `AppServiceProvider` TTL registration and Passport route hardening (only `POST /oauth/token` registered), and the seeded OAuth clients are in place, and the lifecycle feature tests (`tests/Feature/V1/AuthTest.php`: login code issuance, token exchange, refresh rotation, expiry, invalid refresh tokens, logout revoking both tokens, unused Passport routes returning 404) pass (see `references/authentication.md`, Token Lifecycle).
- Verify the native password reset lifecycle: `ForgotPasswordRequest` and `ResetPasswordRequest` exist, the AuthService calls `Password::sendResetLink` / `Password::reset`, `ResetPassword::createUrlUsing()` is registered with `config('app.frontend_url')`, and the scaffold-installed `tests/Feature/V1/PasswordResetTest.php` passes (see `references/authentication.md`, Password Reset).
- Verify the default Register endpoint: the public `register` route with `throttle:auth` exists, `RegisterRequest` validates the input with the `unique:users` email rule, `AuthService::register()` creates the user inside `DB::transaction()` and calls the native `sendEmailVerificationNotification()` after the commit, and the scaffold-installed `tests/Feature/V1/RegisterTest.php` passes (see `references/authentication.md`, Registration).
- Verify the native email verification lifecycle: `app/Models/User.php` implements `MustVerifyEmail`, the signed `verification.verify` route with the `signed` middleware uses the `{uuid}` parameter (Route, Controller, and Service all resolve the user by uuid), `VerifyEmail::createUrlUsing()` is registered in the `AppServiceProvider` so the emailed links carry the uuid, `InvalidSignatureException` is rendered by the central handler, `laravel/fortify` is absent from `composer.json` and no `config/fortify.php` exists (Fortify is not part of the approved architecture; a second `verification.verify` route would hijack every emailed verification link), and the scaffold-installed `tests/Feature/V1/EmailVerificationTest.php` passes (see `references/authentication.md`, Email Verification).
- Verify the public authentication configuration: `docs/API_DOCUMENTATION.md` starts with the Public Authentication Configuration section (first line `## Public Authentication Configuration`) whose `client_id` and `redirect_uri` match the seeded First Party PKCE Client in the database, plus `code_challenge_method: S256` and no secret; the `DocumentationController` rebuilds that leading section from the database at request time so the response carries the runtime values; and the scaffold-installed `tests/Feature/V1/DocumentationTest.php` passes.
- Verify the centralized exception handling: `bootstrap/app.php` renders every API and OAuth exception through the approved `App\Exceptions\ApiExceptionHandler` via a single render callback, `app/Exceptions/ApiExceptionHandler.php` and `app/Exceptions/BusinessException.php` exist from the approved templates, generated Controllers contain no try/catch blocks, Services throw `BusinessException` for business failures instead of returning HTTP responses, and the scaffold-installed `tests/Feature/V1/ExceptionHandlingTest.php` passes (see `references/api-standards.md`, Centralized Exception Handling).
- Verify the rate limiting: `bootstrap/app.php` enables `throttleApi()`, the `AppServiceProvider` defines the `api`, `auth`, `password_reset`, and `email_resend` limiters, `config/rate_limiting.php` is installed with the approved keys, the login and register routes carry `throttle:auth`, the reset routes carry `throttle:password_reset`, the resend route carries `throttle:email_resend`, and the rate-limiting tests in `tests/Feature/V1/AuthTest.php`, `RegisterTest.php`, `PasswordResetTest.php`, and `EmailVerificationTest.php` pass (see `references/api-standards.md`, Rate Limiting).
- Verify the authorization configuration: `config/permission.php` imports and references `App\Models\Role` and `App\Models\Permission`, and both model files exist in `app/Models`.
- Verify the approved middleware and locale configuration.
- Verify the Helpers autoload configuration.
- Verify that the approved references and architecture have been followed.
- Verify that the project can run without configuration or syntax errors.
- Verify the testing phase was completed following `references/testing.md`: the isolated test environment is configured, Feature Tests exist for the implemented modules, and the complete test suite passes.
- When the project implements file uploads or stored files, verify file operations follow `references/file-storage.md`: database references match stored paths, and no files are deleted or overwritten before their related transaction commits.
- When the project implements queued jobs, verify every `app/Jobs/*.php` job assigns its queue in its constructor through `$this->onQueue()` — exactly once — and declares its `tries` (or a `retryUntil()` window), `backoff`, `timeout`, and `$afterCommit = true` contract with every `timeout` below the queue connection's `retry_after`, that no dispatch location specifies a queue, that jobs carry idempotent `handle()` logic and dispatch only from the owning Services, that job-related tests use `Queue::fake()` / `Bus::fake()` instead of a real worker, that `phpunit.xml` keeps `QUEUE_CONNECTION=sync`, and that the project README documents the worker command consuming every queue the project uses (see `references/jobs-and-queues.md`).
- Report any missing dependencies, environment limitations, or failed commands honestly.
- Run the Project Completion Gate (`scripts/completion-gate.sh <project-folder-name>`) as the final verification step. The project is `READY` only when every gate criterion in the Project Completion Gate section passes; otherwise it remains `BLOCKED`.
- Never hand off a `BLOCKED` project to the Frontend Team or any other team.

Do not claim that the project or an endpoint works unless it has actually been tested.

## 26. Project Completion Gate

Never consider a project created or READY just because its files and code have been generated. Generated code alone is never sufficient.

Every project has exactly two possible completion states: `READY` and `BLOCKED`. The state is determined only by the gate below.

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

If anything is incomplete or failing, the project MUST remain `BLOCKED`:

- Never report a `BLOCKED` project as `READY` or complete.
- Never hand off a `BLOCKED` project to the Frontend Team or any other team.
- Report the failing gate criteria explicitly, with the actual error or missing item for each one.

### Running the Gate

- Run `scripts/completion-gate.sh <project-folder-name>` as the final workflow step, after all implementation, documentation, and testing work is finished. The script verifies every machine-checkable criterion (Composer installation, configuration, migrations, routes, Swagger generation, documentation files — including that `docs/API_DOCUMENTATION.md` starts with the Public Authentication Configuration section carrying the seeded client's database values — approved structure checks, the complete test suite, and a boot and HTTP smoke test of the public documentation endpoint returning the documentation beginning with that section) and prints the verdict: exit code 0 means `READY`, any other result means `BLOCKED` with the failure list.
- Read the failure list, fix the actual root causes, and re-run the gate until it passes. Do not weaken or skip checks to make the gate pass.
- The script does not replace judgment: criteria 1 and 4 (full requirement coverage; routes, authentication, and integrations working correctly) and documentation accuracy under criterion 5 must be confirmed through the Verification section before reporting `READY`.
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