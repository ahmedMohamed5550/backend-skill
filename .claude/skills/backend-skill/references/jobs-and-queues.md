# Jobs and Queues Standards

Queued jobs are an optional, requirements-driven capability built on Laravel's own queue layer. The framework ships the complete infrastructure — the `jobs`, `job_batches`, and `failed_jobs` tables migrate with the Laravel skeleton, and the approved queue connection is the skeleton's `QUEUE_CONNECTION=database` default. No additional package is required, and none may be added without approval (see `references/dependencies.md`).

Jobs are never a default architectural layer. Implement a queued job only when the project's stated business requirements genuinely need asynchronous execution; every other operation runs synchronously inside its Service.

## 1. Job vs Synchronous Execution

- Synchronous execution inside the module Service is the default for every operation. A queued job is the exception, justified per operation.
- Use a queued job only when asynchronous execution provides real value:
  - Slow external I/O that must not delay the response: third-party APIs, SMS/OTP delivery, bulk or outbound emails, webhook fan-out.
  - Heavy generation or processing: reports, PDFs, exports, file or media processing, large imports.
  - Work that must continue after the response is sent or run at a scheduled later time (see Delayed Jobs).
  - Work that benefits from automatic retries against a flaky external dependency (see Retry, Backoff & Timeout).
- Do not use a queued job when:
  - The API response must contain the operation's result — the caller depends on the outcome.
  - The operation is standard CRUD, a fast database write, or otherwise already fast enough. Queueing does not make slow code correct: optimize the operation first, and queue only what is inherently slow.
  - The work is trivial and the queue overhead (worker infrastructure, retries, failure handling) exceeds the value.
- Decide from the stated business requirements only. Never invent asynchronous work, and never introduce jobs as a general pattern "for scalability" without a requirement.

## 2. Job Structure & Dispatching

- Jobs live in `app/Jobs`, namespace `App\Jobs`, one job class per file.
- Class names are PascalCase and end in `Job` (for example `SendOrderReportJob`, `ProcessInvoiceExportJob`).
- Every job follows the approved example template `templates/app/Jobs/ExampleJob.php`: the `Dispatchable`, `InteractsWithQueue`, `Queueable`, and `SerializesModels` traits, the explicit retry/backoff/timeout contract, `$afterCommit = true`, and the constructor queue assignment.
- The constructor receives a minimal, typed, serializable payload: scalars, uuids, and ids are preferred. Models are acceptable when serialized through `SerializesModels`. Never pass `Request` objects, uploaded files, closures, or non-serializable resources.
- A job is a thin execution wrapper, not a second business layer: `handle()` delegates the business logic and database operations to the owning module Service where that logic already lives, and never duplicates business rules. Job-specific glue (checking that the target still exists, retry-aware decisions) stays in the job.
- Every database write inside `handle()` (directly or through the Service) runs inside `DB::transaction()`, exactly as in any Service (SKILL.md › Database Transactions).
- Jobs are never an HTTP layer: they never return API responses, never use `ApiResponseTrait`, and never render envelopes. A job signals failure by throwing; the exception drives the retry and failure machinery (see Failed Jobs). `BusinessException` is reserved for HTTP request flows and is not thrown from jobs.
- Jobs are dispatched from the Service method that owns the operation: `SendOrderReportJob::dispatch($orderUuid);`. Controllers never dispatch jobs directly — they delegate to Services. The dispatch location never specifies the queue (see Queue Assignment).

## 3. Queue Assignment

- Every job MUST define its queue in its constructor using Laravel's `onQueue()`:

```php
public function __construct(string $orderUuid)
{
    $this->orderUuid = $orderUuid;

    $this->onQueue('exports');
}
```

- NEVER specify the queue at a dispatch location. `->onQueue()` on a `dispatch()` call in a Service, Controller, or anywhere else is forbidden — the queue is the job's own contract, defined exactly once in its constructor.
- Approved default queues:
  - `default` — general asynchronous work with no special isolation needs.
  - A dedicated named queue is created only when a real workload-isolation need exists: bulk or long-running work that could otherwise starve interactive jobs (for example `exports` for report/export generation, `notifications` for bulk outbound messaging). Do not multiply queues without a justified need.
- Queue names are lowercase snake_case.
- Per-job customization is allowed when justified by the workload: a heavy export may run on a dedicated queue with a longer timeout, while a quick notification stays on `default`. Justify every deviation from the defaults in the job's own documentation or the implementation plan.
- The queue connection is a project-level decision, not a per-job one: the approved default is `QUEUE_CONNECTION=database` (MySQL is the mandatory database; the queue tables ship with the skeleton). `redis` (predis is an approved dependency) may be adopted when requirements justify higher throughput — as an environment/configuration change, never via per-job `onConnection()` calls.
- Every queue the project uses must be consumed by the configured worker command (see Queue Workers); a queue no worker consumes silently accumulates unfinished jobs.

## 4. Retry, Backoff & Timeout defaults

Every job declares its execution contract explicitly on the class — never rely on worker defaults for job-critical values:

```php
public int $tries = 3;          // initial attempt + 2 retries
public array $backoff = [30, 120]; // seconds before retry 1, retry 2
public int $timeout = 300;      // seconds before the attempt is killed
```

- `$tries`: approved default `3`. Use `retryUntil()` instead only when a time-boxed retry window is the actual requirement.
- `$backoff`: approved default `[30, 120]`. Scale the sequence for slower-recovering dependencies and justify the values per job (for example an external API that recovers in minutes warrants longer waits).
- `$timeout`: approved default `300` seconds. Lower it for fast jobs; raise it only for genuinely heavy work with a stated justification. The timeout must exceed the job's realistic worst-case runtime.
- `$timeout` must stay below the queue connection's `retry_after`: the database driver re-releases a job whose reservation has exceeded `retry_after`, so a timeout at or above it lets a second worker start the same job while the first attempt is still running. The Laravel skeleton sets the `database` connection's `retry_after` to 90 seconds (`DB_QUEUE_RETRY_AFTER` in `config/queue.php`), which is below the approved default — so a project adopting jobs MUST raise `retry_after` above its largest declared timeout, with a comfortable margin (at least double the timeout), as part of the jobs integration: edit `config/queue.php` or set `DB_QUEUE_RETRY_AFTER` in `.env`. Never shrink a job's `$timeout` below its real worst-case runtime just to fit an unreconciled `retry_after`.
- Retries re-run `handle()` from the beginning: the handle logic must tolerate partial earlier execution (see Unique Jobs & Idempotency).

## 5. Failed Jobs

- The framework's `failed_jobs` table ships with the skeleton migration; there is no custom failure table.
- A job that exhausts its retries (or fails unrecoverably) lands in `failed_jobs` with its exception. Failed jobs are operational data: inspect them through the table or Telescope (an approved base dependency).
- A missing or deleted target is not a failure: when `handle()` finds the record it was created for no longer exists, it exits early without throwing — no retry, no `failed_jobs` row.
- Implement the `failed(Throwable $e)` method only when the requirements demand an explicit reaction to permanent failure (compensation, cleanup, alerting). Never invent notification or alerting requirements.
- Never swallow exceptions inside `handle()` to keep a job "passing"; an unhandled failure must surface so the retry and failure machinery can act.

## 6. Queue Workers

- Workers consume the project's queues from the configured connection:

```bash
php artisan queue:work --queue=default,exports
```

- The worker command MUST list every queue the project uses, in priority order — leftmost queues are drained first, so `default` (interactive work) precedes bulk queues. List the queues as the command's single `--queue=` comma list, exactly as in the example above; a queue not listed is never consumed.
- Use `queue:work` (the daemon) for actual processing; `queue:listen` re-boots the framework per job and is a development convenience only. `--stop-when-empty` drains the pending jobs once and exits.
- Workers keep the application code in memory: restart the worker after any code change, in local development and on every deployment.
- When a project implements jobs, the exact worker command (every queue, in order) MUST be documented in the project `README.md` so deployment can configure its supervisor correctly. Production supervisor/systemd setup itself is deployment configuration, not part of the generated project.
- Workers are not started by the scaffold. Locally, start the worker when the project's jobs must actually run; the test suite never requires one (see Testing).

## 7. Delayed Jobs

- Scheduling a later execution is a dispatch-time decision and is the one permitted dispatch-site modifier:

```php
SendPaymentReminderJob::dispatch($invoiceUuid)->delay(now()->addHours(24));
```

- This is scheduling, not queue assignment — the queue still comes from the job's constructor, and the rule against dispatch-site `->onQueue()` stands.
- Delay only when the requirements demand timed behavior: follow-ups, reminders, retry-style business flows, delayed availability checks.
- A delayed job must re-validate state in `handle()`: the world may change between dispatch and execution. Never assume the dispatch-time state still holds — resolve the target fresh, and exit early when the action no longer applies (see Failed Jobs).
- Test delayed behavior with frozen time (`Carbon::setTestNow()`), never with `sleep()` (see `references/testing.md` §10; the OAuth TTL test remains the only sanctioned `sleep()`).

## 8. Job Chaining & Batching

- Chain — a strictly ordered sequence of async steps, each running only after the previous succeeds:

```php
Bus::chain([
    new GenerateMonthlyReportJob($period),
    new EmailReportJob($recipientIds),
])->dispatch();
```

- Each job in a chain keeps its own constructor-assigned queue. Use a chain only for genuinely ordered asynchronous pipelines; a chain that merely hides sequential logic better placed in one Service method is overengineering.
- Batch — a large set of independent jobs with aggregate progress and completion/failure callbacks:

```php
Bus::batch($jobList)
    ->then(fn (Batch $batch) => /* finalize */)
    ->dispatch();
```

- Batches require the `job_batches` table, which ships with the skeleton migration. Keep batch members independent of each other; use batches only for genuinely parallelizable workloads.
- Both chains and batches are orchestrated from the owning Service, following the same dispatching rules as single jobs.

## 9. Unique Jobs & Idempotency

- Queues deliver at-least-once: a worker crash after a side effect, a timeout, or a retry can run `handle()` more than once. Every job MUST be idempotent — running twice must not duplicate effects:
  - Re-check the current state first and exit early when the target state is already reached.
  - Make writes safe to repeat, and run database writes inside `DB::transaction()`.
- Collapse duplicate concurrent dispatches only when the requirements demand it: implement `Illuminate\Contracts\Queue\ShouldBeUnique`, define `uniqueId()` (the key that identifies the unique instance), and set `uniqueFor()` when the uniqueness window must expire.
- Prevent overlapping runs of the same job (long-running work dispatched faster than it finishes) with the framework's `Illuminate\Queue\Middleware\WithoutOverlapping` middleware, keyed appropriately via `withoutOverlapping($key)`.
- Uniqueness and overlap locks live in the cache; tests use the array cache store, which isolates them per test (see `references/testing.md` §4.1).

## 10. Transaction Safety

- A dispatched job becomes visible to a worker immediately. A job dispatched inside an uncommitted `DB::transaction()` may run before its target rows exist and fail against missing data.
- Approved default: every job sets `public bool $afterCommit = true` (the approved template carries it), so a dispatch inside an open transaction defers until the transaction commits. Dispatches made outside any transaction are unaffected and run immediately.
- Never rely on timing, `sleep()`, or re-dispatch workarounds to bridge an uncommitted transaction, and never set `after_commit` on the queue connection config as a substitute for the explicit per-job contract.
- This mirrors the file rule: like stored files, job side effects begin only after the related transaction commits (see `references/file-storage.md`).
- Jobs that write data run their own `DB::transaction()` in `handle()` — normally through the Service method they call — because a retried or batched job is itself a write context.

## 11. Testing

Job tests never depend on a real worker, real queue timing, or the main database. `phpunit.xml` keeps `QUEUE_CONNECTION=sync` (see `references/testing.md` §4.1): an un-faked job executes inline during the request, keeping un-faked behavior deterministic.

- Tests that assert dispatch behavior fake the queue first:

```php
Queue::fake();

// ... the request under test ...

Queue::assertPushed(SendOrderReportJob::class);
Queue::assertPushedOn('exports', SendOrderReportJob::class); // the constructor-assigned queue
Queue::assertPushed(SendOrderReportJob::class, function (SendOrderReportJob $job) {
    return $job->orderUuid === $order->uuid;
});
Queue::assertNothingPushed();
```

- `assertPushedOn` asserts the job's own constructor assignment — it is how the test suite verifies the "queue defined in the constructor" contract without any dispatch-site queue specification.
- Chains and batches use `Bus::fake()` with `Bus::assertChained([...])` and `Bus::assertBatched(...)`.
- Test `handle()` logic itself by instantiating the job and calling `->handle()` directly, faking every external dependency (`Http::fake()`, `Notification::fake()`, `Mail::fake()` — see `references/testing.md` §11), and asserting the resulting database state (`assertDatabaseHas`, `assertDatabaseMissing`) per `references/testing.md` §5.2.
- Delayed jobs are tested with `Carbon::setTestNow()` (see `references/testing.md` §10) — never by sleeping.
- Failure behavior is tested by throwing (or triggering) the failure in a directly invoked `handle()` and asserting the expected outcome; never by forcing a real worker failure.
- Never write a test that requires a running worker, real delay timing, or wall-clock waiting; such tests are flaky and forbidden (see `references/testing.md` §10).
