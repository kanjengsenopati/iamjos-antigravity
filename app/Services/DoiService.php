<?php

namespace App\Services;

use App\Models\Journal;
use App\Models\Submission;
use App\Models\Publication;
use App\Models\Issue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * DOI Service
 *
 * Handles DOI (Digital Object Identifier) generation and management
 * following OJS 3.3 DOI Plugin patterns.
 */
class DoiService
{
    /**
     * Generate a DOI for a publication based on journal settings.
     *
     * @param Publication $publication The publication to generate DOI for
     * @param Journal|null $journal Optional journal (defaults to submission's journal)
     * @param bool $respectCustomSuffix Whether to prioritize an explicit publication doi_suffix
     * @return string|null The generated DOI or null if DOI is disabled
     */
    public static function generateForPublication(Publication $publication, ?Journal $journal = null, bool $respectCustomSuffix = true): ?string
    {
        $submission = $publication->submission;
        $journal = $journal ?? $submission?->journal;

        if (!$journal || !$journal->doi_enabled) {
            return null;
        }

        // Check if articles should have DOIs
        $doiObjects = $journal->doi_objects ?? [];
        if (!in_array('articles', $doiObjects)) {
            return null;
        }

        $prefix = $journal->doi_prefix;
        if (!$prefix) {
            return null;
        }

        $suffix = self::generateSuffix($publication, $journal, $respectCustomSuffix);

        return "{$prefix}/{$suffix}";
    }

    /**
     * Generate a DOI for a submission (via its current publication).
     */
    public static function generateForSubmission(Submission $submission, ?Journal $journal = null): ?string
    {
        $publication = $submission->getCurrentPublication();
        if (!$publication) {
            return null;
        }
        return self::generateForPublication($publication, $journal);
    }

    /**
     * Generate a DOI for an issue based on journal settings.
     */
    public static function generateForIssue(Issue $issue, ?Journal $journal = null): ?string
    {
        $journal = $journal ?? $issue->journal;

        if (!$journal || !$journal->doi_enabled) {
            return null;
        }

        // Check if issues should have DOIs
        $doiObjects = $journal->doi_objects ?? [];
        if (!in_array('issues', $doiObjects)) {
            return null;
        }

        $prefix = $journal->doi_prefix;
        if (!$prefix) {
            return null;
        }

        // Generate base issue suffix
        $suffix = sprintf(
            '%s.v%di%d',
            $journal->path,
            $issue->volume ?? 0,
            $issue->number ?? 0
        );

        $doi = "{$prefix}/{$suffix}";

        // Handle DOI collisions for issues (including soft-deleted ones)
        $originalDoi = $doi;
        $counter = 1;
        while (Issue::withTrashed()->where('doi', $doi)->where('id', '!=', $issue->id)->exists()) {
            $doi = "{$originalDoi}-{$counter}";
            $counter++;
        }

        return $doi;
    }

    /**
     * Ensure an auto-generated DOI suffix does not collide with another publication's DOI.
     */
    protected static function ensureUniqueSuffix(string $baseSuffix, Publication $publication, Journal $journal): string
    {
        $prefix = $journal->doi_prefix;
        if (!$prefix) {
            return $baseSuffix;
        }

        $exists = static function (string $candidate) use ($prefix, $publication): bool {
            return Publication::withTrashed()
                ->where('doi', "{$prefix}/{$candidate}")
                ->where('id', '!=', $publication->id)
                ->exists();
        };

        if (!$exists($baseSuffix)) {
            return $baseSuffix;
        }

        $version = (int) ($publication->version ?? 1);
        if ($version > 1) {
            $versioned = "{$baseSuffix}.v{$version}";
            if (!$exists($versioned)) {
                return $versioned;
            }
            $baseForCounter = $versioned;
        } else {
            $baseForCounter = $baseSuffix;
        }

        $counter = 2;
        while ($exists("{$baseForCounter}-{$counter}")) {
            $counter++;
        }

        return "{$baseForCounter}-{$counter}";
    }

    /**
     * Generate suffix based on journal settings.
     */
    protected static function generateSuffix(Publication $publication, Journal $journal, bool $respectCustomSuffix = true): string
    {
        if ($respectCustomSuffix && !empty($publication->doi_suffix)) {
            return $publication->doi_suffix;
        }

        $suffixType = $journal->doi_suffix_type ?? 'default';

        switch ($suffixType) {
            case 'manual':
                if (!empty($publication->doi_suffix)) {
                    return $publication->doi_suffix;
                }
                $baseSuffix = self::generateDefaultSuffix($publication, $journal);
                break;

            case 'custom_pattern':
                $pattern = $journal->doi_custom_pattern;
                $baseSuffix = $pattern
                    ? self::parsePattern($pattern, $publication, $journal)
                    : self::generateDefaultSuffix($publication, $journal);
                break;

            case 'default':
            default:
                $baseSuffix = self::generateDefaultSuffix($publication, $journal);
                break;
        }

        return self::ensureUniqueSuffix($baseSuffix, $publication, $journal);
    }

    /**
     * Generate default suffix pattern: {journal_path}.v{volume}i{issue}.{article_id}
     */
    protected static function generateDefaultSuffix(Publication $publication, Journal $journal): string
    {
        $volume = 0;
        $issueNumber = 0;

        $issue = $publication->issue;
        if ($issue) {
            $volume = $issue->volume ?? 0;
            $issueNumber = $issue->number ?? 0;
        }

        $submission = $publication->submission;
        $articleId = $submission?->seq_id ?? ($publication->submission_id ? substr($publication->submission_id, -8) : random_int(1000, 9999));

        return sprintf(
            '%s.v%di%d.%s',
            $journal->path,
            $volume,
            $issueNumber,
            $articleId
        );
    }

    /**
     * Parse a custom pattern and replace placeholders (%j, %v, %i, %Y, %a).
     */
    protected static function parsePattern(string $pattern, Publication $publication, Journal $journal): string
    {
        $volume = 0;
        $issueNumber = 0;
        $year = date('Y');

        $issue = $publication->issue;
        if ($issue) {
            $volume = $issue->volume ?? 0;
            $issueNumber = $issue->number ?? 0;
            $year = $issue->year ?? date('Y');
        }

        $submission = $publication->submission;
        $articleId = $submission?->seq_id ?? ($publication->submission_id ? substr($publication->submission_id, -8) : '00000000');

        $replacements = [
            '%j' => $journal->path,
            '%v' => $volume,
            '%i' => $issueNumber,
            '%Y' => $year,
            '%a' => $articleId,
        ];

        return str_replace(
            array_keys($replacements),
            array_values($replacements),
            $pattern
        );
    }

    /**
     * Regenerate all DOIs for a journal.
     *
     * @return array{success: int, failed: int, skipped: int}
     */
    public static function regenerateAll(Journal $journal): array
    {
        $stats = ['success' => 0, 'failed' => 0, 'skipped' => 0];

        if (!$journal->doi_enabled) {
            Log::warning("DOI regeneration skipped: DOI is not enabled for journal {$journal->path}");
            return $stats;
        }

        $doiObjects = $journal->doi_objects ?? [];
        if (!in_array('articles', $doiObjects)) {
            Log::warning("DOI regeneration skipped: Articles are not enabled for DOI in journal {$journal->path}");
            return $stats;
        }

        $submissions = Submission::where('journal_id', $journal->id)
            ->where('status', 'published')
            ->with(['publications' => function ($query) {
                $query->where('status', Publication::STATUS_PUBLISHED)
                      ->orderBy('version', 'desc');
            }])
            ->get();

        foreach ($submissions as $submission) {
            try {
                $publication = $submission->publications->first();

                if (!$publication) {
                    $stats['skipped']++;
                    continue;
                }

                $suffixType = $journal->doi_suffix_type ?? 'default';
                if ($suffixType === 'manual' && !empty($publication->doi)) {
                    $stats['skipped']++;
                    continue;
                }
                if (!empty($publication->doi_suffix) && $suffixType === 'manual') {
                    $stats['skipped']++;
                    continue;
                }

                $newDoi = self::generateForPublication($publication, $journal, $suffixType === 'manual');

                if ($newDoi) {
                    $publication->doi = $newDoi;
                    $publication->doi_suffix = Str::afterLast($newDoi, '/');
                    $publication->save();
                    $stats['success']++;
                } else {
                    $stats['skipped']++;
                }
            } catch (\Exception $e) {
                Log::error("Failed to regenerate DOI for submission {$submission->id}: " . $e->getMessage());
                $stats['failed']++;
            }
        }

        Log::info("DOI regeneration completed for journal {$journal->path}: " . json_encode($stats));

        return $stats;
    }

    /**
     * Validate a DOI prefix format (must start with "10.").
     */
    public static function validatePrefix(string $prefix): bool
    {
        return (bool) preg_match('/^10\.\d{4,9}$/', trim($prefix));
    }

    /**
     * Clear all DOIs for a journal.
     */
    public static function clearAll(Journal $journal): int
    {
        $submissionIds = Submission::where('journal_id', $journal->id)->pluck('id');

        return Publication::whereIn('submission_id', $submissionIds)
            ->whereNotNull('doi')
            ->update([
                'doi' => null,
                'doi_suffix' => null,
                'doi_status' => 'not_deposited',
                'crossref_batch_id' => null,
            ]);
    }
}
