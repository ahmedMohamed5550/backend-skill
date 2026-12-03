# Parallel Delegation Protocol (Subagent Execution)

This file governs execution whenever a project runs with delegated subagents: projects with two or more independent business modules (parallel `backend-module-builder` generation while the scaffold runs), plus the post-integration delegation of testing (`backend-test-runner`), markdown documentation (`backend-docs-generator`), and the read-only verification audit (`backend-verifier`).
It is the execution-strategy layer over the SKILL.md §2 workflow steps: no workflow step or operation is omitted, replaced, reordered, or duplicated by delegation, and the workflow steps, standards, and Project Completion Gate (SKILL.md §26) remain defined in SKILL.md.

## Table of Contents

- [Orchestrator Role and Workflow-Step Mapping](#orchestrator-role-and-workflow-step-mapping)
- [File and Seeder Ownership](#file-and-seeder-ownership)
- [Migration Staging (ordering guarantee)](#migration-staging-ordering-guarantee)
- [Delegation Trigger and Batching](#delegation-trigger-and-batching)
- [Integration Sequence (join barrier)](#integration-sequence-join-barrier)
- [Global Command-Serialization Rule](#global-command-serialization-rule)
- [Post-Integration Delegation: Testing, Documentation, Verification](#post-integration-delegation-testing-documentation-verification)
- [Report Status Contract](#report-status-contract)
- [Swagger Quiet Windows](#swagger-quiet-windows)
- [Impact-Based Regression Loop](#impact-based-regression-loop)
- [Wire-up Manifest](#wire-up-manifest)
- [Dependency Rules](#dependency-rules)

## Orchestrator Role and Workflow-Step Mapping

The main agent remains the sole orchestrator and integrator, working directly through Claude Code's Agent tool. This protocol is an execution-strategy layer over the SKILL.md §2 workflow steps: no workflow step or operation is omitted, replaced, reordered, or duplicated — template application (step 9), project file generation (step 10), README creation with the {{PROJECT_DESCRIPTION}} replacement (step 11), and Composer installation (step 12) all keep their documented execution. Every scaffold, Composer, database creation, migration, publishing, Passport preparation, seeding, test-database, documentation, verification, and Completion Gate operation runs exactly as documented — by the main agent, the scaffold script, or the delegated agent this file assigns to it — in the documented order. The protocol adds two execution-strategy layers: (1) parallel generation of assigned business-module files while the scaffold runs, followed by their serial integration; and (2) post-integration delegation of the testing phase (step 17), markdown documentation generation (step 16 and SKILL.md §19), and the read-only verification audit (step 18) to the specialized agents defined below. Swagger JSON generation, all production-code fixes, the Completion Gate, and the final `READY`/`BLOCKED` verdict always remain main-agent operations.

The main agent owns the Auth module (installed by the scaffold) and the Role and Permission Management module (SKILL.md §18, Mandatory Authorization) — their implementation, configuration, and tests are never delegated, including the scaffold-installed Auth test files. Markdown documentation (exactly `docs/API_DOCUMENTATION.md` and `docs/DATABASE_DOCUMENTATION.md`) is generated at its existing workflow stage by the delegated `backend-docs-generator`, which executes no commands; `docs/IMPLEMENTATION_PLAN.md` remains main-agent-owned. Swagger JSON generation remains a main-agent operation at the serialized quiet windows defined below. The project-level agent definitions `.claude/agents/backend-module-builder.md`, `.claude/agents/backend-test-runner.md`, `.claude/agents/backend-docs-generator.md`, and `.claude/agents/backend-verifier.md` carry the standards; the main agent's dispatch prompts carry the module-specific requirements, each agent's required inputs, and the reference files governing the delegated work (see SKILL.md §23, Mandatory References).

## File and Seeder Ownership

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

## Migration Staging (ordering guarantee)

A builder never writes a `.php` file into `database/migrations/`: every delegated migration is created at its assigned final path with a `.builder` suffix (for example `database/migrations/<timestamp>_create_posts.php.builder`), so nothing the scaffold's own `php artisan migrate` (scaffold step [8/9]) reads can be absent or half-written while builders work, and the scaffold's migrate behaves exactly as in the non-delegated workflow. Builder completion before the scaffold's migrate cannot be guaranteed (the scaffold cannot be synchronized from outside), so the protocol never depends on it. Exactly-once behavior: the scaffold's existing [8/9] migrate applies only the base and package migrations and never sees the staged module migrations; after the join barrier (see Integration Sequence), the main agent renames the staged files and runs the existing post-implementation migration command once, applying every module migration exactly once; Laravel's migrations record makes any later re-run a no-op. A staged migration that is missing or fails `php -l` is never renamed: the main agent implements that module directly per the degradation rule and removes the unusable staged file.

## Delegation Trigger and Batching

- When the plan identifies two or more independent business modules, dispatch all `backend-module-builder` instances in a single message so they run in parallel while the scaffold is still running (see SKILL.md §2, Execution Guidance). Each instance receives its own batch.
- Before dispatching, verify that every assigned file path is unique across all instances (no path appears in two dispatches) and that none of the paths already exists in the project; resolve any duplicate or existing-path conflict first, asking the user when a real conflict is found (SKILL.md §24), then dispatch.
- Batch modules that reference each other's tables (foreign keys, pivot tables) into the same instance. A builder never depends on another builder's output, and no two instances receive the same file path.
- With fewer than two business modules, or modules too coupled to batch, implement directly per the SKILL.md §2 workflow steps and skip delegation.
- Each dispatch prompt must contain: the batch's stated business requirements (never invented ones), the exact file paths to create (migrations as their final paths — the builder stages them with the `.builder` suffix), a migration timestamp range assigned to that instance alone, the Wire-up Manifest format, the do-not-touch list, and the reference files governing the batch's work (see SKILL.md §23, Mandatory References). Delegation never replaces reading the mandatory references: every delegated agent reads its governing references before implementing its batch.

## Integration Sequence (join barrier)

The integration sequence begins only at the join barrier: the scaffold has printed `Scaffold complete` AND every dispatched builder's Wire-up Manifest has been received. Until the barrier, no staged migration is renamed, no module-migration migrate runs, and no seeding runs. After the barrier, this exact sequence runs once, in this order:

1. `php -l` over every returned file and every staged migration.
2. Rename every staged migration to its final path.
3. Append the require lines to `routes/api1.php`.
4. Create `RolesAndPermissionsSeeder.php` from the aggregated permission lists.
5. Register it in `DatabaseSeeder.php` together with the module seeders from the manifests, leaving the scaffold's existing `PassportClientSeeder` registration untouched.
6. `composer dump-autoload --no-scripts`.
7. `php artisan migrate --no-interaction --force` once: the scaffold's existing [8/9] migrate already applied the base and package migrations and never saw the staged module migrations, so this run applies each module migration exactly once; Laravel's migrations record makes any later re-run a no-op.
8. `php artisan db:seed --no-interaction --force` once: the documented seeding point (SKILL.md §2, Execution Guidance) after the module seeders are implemented. The isolated test database is seeded only by the suite itself through the base TestCase's `public $seed = true` (references/testing.md §7.1) — never by a second manual seed of the main database.

Steps 1–6 are the configuration work of workflow step 13; steps 7 and 8 are the existing migration and seeding operations of workflow step 15 in their documented position, after implementation is complete.

## Global Command-Serialization Rule

At most one command-executing actor runs shell/artisan/composer/phpunit commands in the project directory at any moment: the main agent, the active `backend-test-runner` tenure, or the active `backend-verifier` tenure. The `backend-docs-generator` never executes commands and is exempt from (and compatible with) this rule. During an active `backend-test-runner` or `backend-verifier` tenure the main agent runs no project commands — no Composer, no Artisan, no PHPUnit, no PHP, no mysql client, and no gate script — until that tenure returns and its report is received. The main agent dispatches a command-executing subagent only when it will itself execute no commands until that subagent returns, and it resumes its own command work only after every command-executing subagent has returned. Never run two artisan/composer/phpunit processes concurrently, and never during the scaffold's own operations. The Swagger quiet windows below are a special case of this rule.

## Post-Integration Delegation: Testing, Documentation, Verification

After the join barrier and the Integration Sequence (steps 1–8 above) complete, the main agent: prepares the isolated test environment per `references/testing.md`; resolves the seeded First Party PKCE Client's `client_id` and first registered `redirect_uri` from the database with one read-only query; and runs Swagger Window A (see Swagger Quiet Windows). It then dispatches, in a single message, exactly one `backend-test-runner` instance and exactly one `backend-docs-generator` instance in parallel — the test-runner runs the complete suite on the isolated test database (step 17), the docs-generator generates both markdown documentation files from the actual implementation (step 16 and SKILL.md §19).

The main agent waits for BOTH initial reports before applying any production fix: documentation must reflect a settled implementation, so fixes are never applied while a docs-generator or test-runner tenure is active (settled-implementation fix rule). While any delegation tenure is active, the main agent edits nothing in that agent's write domain or in the implementation surface that agent reads for correctness; during a test-runner or verifier tenure it also runs no project commands; during a verifier tenure it makes no file edits at all (`docs/IMPLEMENTATION_PLAN.md` status updates happen outside verifier tenures, which audit that file). Its only permitted activity during test-runner or verifier tenures is read-only file inspection (Read/Glob/Grep) plus plan updates outside verifier tenures.

Fix-run cycle: in the fix phase (no tenure active) the main agent applies the suggested production fixes itself — or implements the module directly per the degradation rule when a report is not actionable — and classifies each change's impact (see Impact-Based Regression Loop). In the run phase it dispatches, in one message and in parallel, to the same existing instances: the test rerun (same `backend-test-runner`; targeted or full-suite per the regression scope) and, when the API/schema/documentation was affected, the documentation reconciliation (same `backend-docs-generator`). It then waits for both reports. If further fixes are needed, it waits for both active tenures to finish and repeats the cycle until `SUITE STATUS: PASS` and the documentation is settled. All test execution and every rerun go through the same test-runner instance via SendMessage; the main agent never runs tests directly while the delegation is active; only an unrecoverable test-runner termination justifies a replacement instance — still exactly one at a time.

Verification loop: once `SUITE STATUS: PASS` and `DOCS STATUS: COMPLETE` are settled (including reconciliation) and Swagger has been regenerated at the latest applicable window, the main agent runs the step-18 Pre-Verification self-check (plan status sweep and database-documentation table-name coverage — see `references/verification.md`) and resolves any failure before dispatching; it then dispatches one `backend-verifier` instance for the read-only audit of the Verification checklist (step 18), applies the findings' fixes itself, triggers the Impact-Based Regression Loop for every fix, and re-dispatches the same verifier instance until `VERIFY STATUS: CLEAN`. The verifier never declares the project `READY`; only the Completion Gate (SKILL.md §26) decides.

## Report Status Contract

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

`blockers: []` MUST be empty for an actionable report; any entry means the agent stopped without guessing or overwriting, and the main agent resolves the blocker (asking the user per SKILL.md §24 when essential) before any rerun. `PASS` requires suite exit code 0 and `production_issues: 0`; `COMPLETE` requires both files generated with the Public Authentication Configuration leading section carrying the live database values; `CLEAN` requires every SKILL.md §25 checklist item `PASS` with evidence (the checklist: `references/verification.md`). A `FAIL` report is a normal loop state, not a blocker.

## Swagger Quiet Windows

`php artisan l5-swagger:generate` runs only by the main agent, only at a serialized quiet point of the Global Command-Serialization Rule. Window A: immediately after the Integration Sequence completes and before the parallel dispatch — annotations stable, nothing executing. Window B: after fixes that touch Swagger annotations or documented endpoints/schema — if a test rerun was triggered, that test-runner tenure must finish first; otherwise the next serialized quiet window qualifies (the fix phase itself qualifies: no command-executing tenure is in flight). An active command-free `backend-docs-generator` never blocks a Swagger window. Regeneration always precedes the Verification dispatch and the gate.

## Impact-Based Regression Loop

After applying any fix (production fix or verification finding), the main agent classifies the impact and runs exactly the required regressions, then reruns Verification before the Completion Gate:

- Behavioral/business-logic change: rerun tests through the same `backend-test-runner` instance. Targeted rerun for isolated changes — contained within one module's own files (its controller, service, requests, resources, model, enums, or `routes/v1/<module>.php`) with no shared infrastructure and no shared schema; full suite for shared or cross-module surfaces (`app/Helpers/`, `app/Traits/`, middleware, `config/`, `bootstrap/`, seeders, migrations touching shared or cross-referenced tables, `App\Models\User`, roles/permissions, `routes/api1.php`, `composer.json`, `phpunit.xml`, `tests/TestCase.php`, the Auth module) or any uncertain impact — when in doubt, full suite. The test-runner may widen a targeted run to the full suite when it discovers coupling.
- API/schema/documentation change: reconcile the affected documentation through the same `backend-docs-generator` instance.
- Swagger annotation change: the main agent regenerates Swagger at a quiet window (Window B ordering).

## Wire-up Manifest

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

A manifest with non-empty `open_questions` means the main agent resolves the questions (asking the user when essential requirements are unclear, including any existing-file conflict per SKILL.md §24) or implements that module directly.

## Dependency Rules

- The workflow order and every documented operation are unchanged; delegation never reorders, omits, replaces, or duplicates any step or command.
- Test execution is serialized on the isolated test database, never `--parallel`, never concurrent with another test run (references/testing.md §14). While the testing delegation is active, ALL test execution — including the Auth and Role/Permission tests — is performed exclusively by the single dispatched `backend-test-runner` instance; every rerun (targeted or full-suite) goes through the same instance; the main agent never executes the suite directly under the delegation. The test-runner owns only delegated business-module test files; the Auth, Registration, Password Reset, Email Verification, Documentation, optional-authentication, and Role/Permission test files and `tests/TestCase.php` remain main-agent-owned — edit-excluded from the runner, never execution-excluded — and it never modifies production code.
- Markdown documentation (exactly `docs/API_DOCUMENTATION.md` and `docs/DATABASE_DOCUMENTATION.md`) is generated at its existing workflow stage by the single dispatched `backend-docs-generator`, which executes no commands; `docs/IMPLEMENTATION_PLAN.md` remains main-agent-owned. Swagger JSON generation remains a main-agent operation at the serialized quiet windows of this file. When a later fix changes the schema or an endpoint, the same docs-generator instance reconciles the affected documentation before the Verification step (step 18), which requires documentation to match the actual implementation.
- The `backend-verifier` is a read-only audit of the Verification checklist (step 18); its read-only Artisan checks obey the command-serialization rule; its findings never replace the gate verdict.
- While any delegation tenure is active, the main agent edits nothing in that agent's write or read-for-correctness domain and applies no production fixes; during a test-runner or verifier tenure it runs no project commands; during a verifier tenure it makes no file edits at all. Production fixes are applied only when no subagent tenure is active (settled-implementation fix rule).
- The Completion Gate is always the final workflow step, run by the main agent in the background without piping; delegation never changes its criteria, and the project is `READY` or `BLOCKED` only by `scripts/completion-gate.sh` (SKILL.md §26).
- If a builder fails or stops with open questions, the main agent implements that module directly per the SKILL.md §2 workflow steps; delegation never blocks the project.
