<?php

namespace App\Console\Commands;

use App\Http\Middleware\StagingEnvironmentShield;
use App\Jobs\DepositCrossrefJob;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Scheduled Auto-Deposit Sweep (equivalent to OJS CrossrefInfoSender).
 *
 * Periodically finds published articles and issues with assigned DOIs
 * whose status is not_deposited, needs_sync, or null, and dispatches
 * batched DepositCrossrefJob workers for journals with crossref_automatic_deposit enabled.
 */
class DepositPendingCrossrefCommand extends Command
{
    protected $signature = 'crossref:deposit-pending';

    protected $description = 'Automatically queue pending (not_deposited / needs_sync) published DOIs for Crossref deposit';

    public function handle(): int
    {
        if (StagingEnvironmentShield::isStaging() && !env('STAGING_ALLOW_CROSSREF_DEPOSIT', false)) {
            $this->info('[STAGING SHIELD] Crossref scheduled auto-deposit skipped in staging environment.');
            Log::info('[STAGING SHIELD] Crossref scheduled auto-deposit skipped in staging environment.');
            return Command::SUCCESS;
        }

        $this->info('Starting Crossref scheduled auto-deposit sweep...');
        $journals = Journal::all();
        $totalArticlesQueued = 0;
        $totalIssuesQueued = 0;

        foreach ($journals as $journal) {
            if (!$journal->getSetting('crossref_automatic_deposit')) {
                continue;
            }

            $hasCredentials = $journal->getSetting('crossref_depositor_name')
                && $journal->getSetting('crossref_depositor_email')
                && $journal->getSetting('crossref_username')
                && $journal->getSetting('crossref_password');

            if (!$hasCredentials) {
                continue;
            }

            // 1. Published Articles with DOI & status not_deposited / needs_sync / null
            $pendingSubmissionIds = Submission::where('journal_id', $journal->id)
                ->where('status', Submission::STATUS_PUBLISHED)
                ->whereHas('currentPublication', function ($q) {
                    $q->where('status', Publication::STATUS_PUBLISHED)
                        ->whereNotNull('doi')
                        ->where('doi', '!=', '')
                        ->where(function ($statusQ) {
                            $statusQ->whereIn('doi_status', ['not_deposited', 'needs_sync'])
                                ->orWhereNull('doi_status');
                        });
                })
                ->pluck('id')
                ->all();

            foreach (array_chunk($pendingSubmissionIds, 50) as $batch) {
                DepositCrossrefJob::dispatch($batch, $journal, 'article');
                $totalArticlesQueued += count($batch);
            }

            // 2. Published Issues with DOI & status not_deposited / needs_sync / null
            $pendingIssueIds = Issue::where('journal_id', $journal->id)
                ->where('is_published', true)
                ->whereNotNull('doi')
                ->where('doi', '!=', '')
                ->where(function ($statusQ) {
                    $statusQ->whereIn('doi_status', ['not_deposited', 'needs_sync'])
                        ->orWhereNull('doi_status');
                })
                ->pluck('id')
                ->all();

            foreach (array_chunk($pendingIssueIds, 20) as $batch) {
                DepositCrossrefJob::dispatch($batch, $journal, 'issue');
                $totalIssuesQueued += count($batch);
            }
        }

        $this->info("Finished sweep: queued {$totalArticlesQueued} article(s) and {$totalIssuesQueued} issue(s).");

        return Command::SUCCESS;
    }
}
