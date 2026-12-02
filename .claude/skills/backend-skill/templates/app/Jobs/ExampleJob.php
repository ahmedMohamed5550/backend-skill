<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ExampleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted before it is considered
     * failed (references/jobs-and-queues.md, Retry, Backoff & Timeout).
     */
    public int $tries = 3;

    /**
     * Seconds to wait before each retry (retry 1 after 30s, retry 2 after 120s).
     * Scale for slower-recovering dependencies and justify the values per job.
     */
    public array $backoff = [30, 120];

    /**
     * Seconds an attempt may run before it times out. Must exceed the job's
     * realistic worst-case runtime and stay below the queue connection's
     * retry_after (raise retry_after in config/queue.php or .env when the
     * skeleton's 90 seconds is too small — references/jobs-and-queues.md,
     * Retry, Backoff & Timeout).
     */
    public int $timeout = 300;

    /**
     * A dispatch made inside an open database transaction defers until the
     * transaction commits, so the worker never consumes a job whose target
     * rows are not yet visible (references/jobs-and-queues.md,
     * Transaction Safety).
     */
    public bool $afterCommit = true;

    /**
     * Create a new job instance. The queue is ALWAYS assigned here — the
     * job's own contract — and never at a dispatch location
     * (references/jobs-and-queues.md, Queue Assignment).
     */
    public function __construct()
    {
        $this->onQueue('default');
    }

    /**
     * Execute the job. A job is a thin execution wrapper: delegate the
     * business logic and database writes to the owning module Service,
     * re-validate the target state (at-least-once delivery), and exit early
     * without throwing when the target no longer exists. Failures are thrown
     * so the retry and failure machinery can act.
     */
    public function handle(): void
    {
        //
    }
}
