<?php

namespace App\Jobs;

use App\Models\Journal;
use App\Services\CrossrefDepositService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class DepositCrossrefJob implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 3;

    /**
     * Exponential backoff in seconds between retries.
     *
     * @var array<int, int>
     */
    public array $backoff = [60, 300, 900];

    public int $timeout = 120;

    public int $uniqueFor = 300;

    public $submissionIds;
    public $journal;
    public $objectType;

    /**
     * Create a new job instance.
     */
    public function __construct($ids, Journal $journal, $objectType = 'article')
    {
        $this->afterCommit = true;
        $this->submissionIds = array_values((array) $ids);
        $this->journal = $journal;
        $this->objectType = $objectType;
    }

    /**
     * Prevent duplicate concurrent deposit jobs for the same batch & journal.
     */
    public function uniqueId(): string
    {
        $sortedIds = $this->submissionIds;
        sort($sortedIds);

        return 'crossref-deposit:' . $this->journal->id . ':' . $this->objectType . ':' . md5(implode(',', $sortedIds));
    }

    /**
     * Execute the job.
     */
    public function handle(CrossrefDepositService $service): void
    {
        if ($this->objectType === 'issue') {
            $service->depositIssues($this->submissionIds, $this->journal, true);
        } else {
            $service->deposit($this->submissionIds, $this->journal, true);
        }
    }

    /**
     * Handle permanent job failure after retries are exhausted.
     */
    public function failed(Throwable $exception): void
    {
        Log::channel('single')->error('[DepositCrossrefJob] Permanently failed after retries', [
            'journal_id' => $this->journal->id ?? null,
            'object_type' => $this->objectType,
            'ids_count' => count((array) $this->submissionIds),
            'error' => $exception->getMessage(),
        ]);
    }
}
