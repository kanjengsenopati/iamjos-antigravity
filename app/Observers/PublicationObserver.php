<?php

namespace App\Observers;

use App\Models\Publication;

use App\Jobs\DepositCrossrefJob;
use App\Jobs\ProcessCitationsJob;

class PublicationObserver
{
    /**
     * Handle the Publication "created" event.
     */
    public function created(Publication $publication): void
    {
        $this->checkCrossrefDeposit($publication);

        // Process citations if the new publication already has references
        // (e.g., copied from Submission via getOrCreatePublication, or from createNewVersion)
        if (!empty(trim($publication->references ?? ''))) {
            ProcessCitationsJob::dispatch($publication->id);
        }
    }

    /**
     * Handle the Publication "updated" event.
     */
    public function updated(Publication $publication): void
    {
        // Re-deposit to Crossref if status changed OR if key metadata changed in a published article
        $metadataFields = [
            'references', 'title', 'subtitle', 'abstract', 'keywords',
            'doi', 'pages', 'funding_info', 'license_url', 'issue_id', 'date_published',
        ];
        $statusChanged = $publication->wasChanged('status');
        $metadataChanged = $publication->isPublished() && $publication->wasChanged($metadataFields);

        if ($statusChanged || $metadataChanged) {
            // If article was already deposited/active and key metadata changed, mark as needs_sync (OJS 3.4 style)
            if ($metadataChanged && !$statusChanged && !empty($publication->doi) && in_array($publication->doi_status, ['submitted', 'active', 'marked'])) {
                $publication->updateQuietly(['doi_status' => 'needs_sync']);
            }
            $this->checkCrossrefDeposit($publication);
        }

        // Process references into structured citations for better Scholar/CrossRef matching
        if ($publication->wasChanged('references') || 
            ($publication->wasChanged('status') && $publication->isPublished())) {
            ProcessCitationsJob::dispatch($publication->id);
        } elseif ($publication->wasChanged('status') && $publication->getOriginal('status') === Publication::STATUS_PUBLISHED) {
            // Publication was unpublished: recalculate counts on all previously cited target submissions
            $this->recalculateTargetSubmissions($publication);
        }
    }

    /**
     * Recalculate citation counts for all submissions cited by this publication.
     */
    protected function recalculateTargetSubmissions(Publication $publication): void
    {
        $targetIds = \App\Models\Citation::where('publication_id', $publication->id)
            ->whereNotNull('target_submission_id')
            ->pluck('target_submission_id')
            ->unique()
            ->toArray();

        foreach ($targetIds as $tid) {
            \App\Models\Submission::find($tid)?->recalculateCitationCount();
        }

        if ($publication->submission_id) {
            \App\Models\Submission::find($publication->submission_id)?->recalculateCitationCount();
        }
    }

    protected function checkCrossrefDeposit(Publication $publication): void
    {
        if ($publication->status !== Publication::STATUS_PUBLISHED) {
            return;
        }

        // Staging Safety Shield: never overwrite live Crossref DOI URLs from staging
        if (\App\Http\Middleware\StagingEnvironmentShield::isStaging() && !env('STAGING_ALLOW_CROSSREF_DEPOSIT', false)) {
            \Illuminate\Support\Facades\Log::info('[STAGING SHIELD] Crossref automatic deposit skipped in staging.', [
                'publication_id' => $publication->id,
                'doi' => $publication->doi,
            ]);
            return;
        }

        // Idempotency guard: jangan deposit ulang jika sudah submitted/active/marked
        // (Status 'needs_sync', 'not_deposited', 'failed', atau null diizinkan untuk deposit)
        if (in_array($publication->doi_status, ['submitted', 'active', 'marked'])) {
            return;
        }

        // Guard: harus punya DOI yang di-assign
        if (empty($publication->doi)) {
            return;
        }

        $journal = $publication->submission?->journal;
        if ($journal && $journal->getSetting('crossref_automatic_deposit')) {
            DepositCrossrefJob::dispatch([$publication->submission_id], $journal);
        }
    }

    /**
     * Handle the Publication "deleted" event.
     */
    public function deleted(Publication $publication): void
    {
        $this->recalculateTargetSubmissions($publication);
        \App\Models\Citation::where('publication_id', $publication->id)->delete();
    }

    /**
     * Handle the Publication "restored" event.
     */
    public function restored(Publication $publication): void
    {
        //
    }

    /**
     * Handle the Publication "force deleted" event.
     */
    public function forceDeleted(Publication $publication): void
    {
        //
    }
}
