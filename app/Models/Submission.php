<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use App\Models\ArticleMetric;
use Illuminate\Http\Exceptions\HttpResponseException;

class Submission extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * Submission status constants
     */
    const STATUS_DRAFT = 'draft';
    const STATUS_SUBMITTED = 'submitted';
    const STATUS_UNDER_REVIEW = 'under_review';
    const STATUS_IN_REVIEW = 'in_review';
    const STATUS_REVISION_REQUIRED = 'revision_required';
    const STATUS_ACCEPTED = 'accepted';
    const STATUS_QUEUED_FOR_COPYEDITING = 'queued_for_copyediting';
    const STATUS_IN_PRODUCTION = 'in_production';
    const STATUS_SCHEDULED = 'scheduled';
    const STATUS_REJECTED = 'rejected';
    const STATUS_PUBLISHED = 'published';

    /**
     * Submission stage constants
     */
    const STAGE_SUBMISSION = 'submission';
    const STAGE_REVIEW = 'review';
    const STAGE_REVISION = 'revision';
    const STAGE_COPYEDITING = 'copyediting';
    const STAGE_PRODUCTION = 'production';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'journal_id',
        'user_id',
        'section_id',
        'issue_id',
        'title',
        'slug',
        'submission_code',
        'subtitle',
        'abstract',
        'locale',
        'submission_file_path',
        'status',
        'stage',
        'stage_id',
        'submitted_at',
        'accepted_at',
        'published_at',
        'metadata',
        'references',
        'citation_count',
        'external_citation_count',
        'seq_id',
        'sort_order',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'submitted_at' => 'datetime',
        'accepted_at' => 'datetime',
        'published_at' => 'datetime',
        'citation_count' => 'integer',
        'external_citation_count' => 'integer',
        'metadata' => 'array', // JSONB to array
    ];

    // =====================================================
    // ROUTE MODEL BINDING
    // =====================================================

    /**
     * Get the route key name for Laravel's route model binding.
     * This makes URLs use /submissions/{seq_id} instead of /submissions/{slug}
     */
    public function getRouteKeyName(): string
    {
        return 'seq_id';
    }

    /**
     * Retrieve the model for a bound value.
     * Handles backward compatibility for seq_id, primary key id, slugs, and UUIDs.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        $currentJournal = function_exists('current_journal') ? current_journal() : null;

        $findSubmission = function ($journalId = null) use ($value) {
            $query = $this->newQuery();
            if ($journalId) {
                $query->where('journal_id', $journalId);
            }

            $isUuid = \Illuminate\Support\Str::isUuid($value);

            if (is_numeric($value)) {
                return $query->where(function ($q) use ($value, $isUuid) {
                    $q->where('seq_id', $value)
                      ->orWhere('slug', (string) $value);
                    if ($isUuid) {
                        $q->orWhere('id', $value);
                    }
                })->first();
            } else {
                return $query->where(function ($q) use ($value, $isUuid) {
                    $q->where('slug', $value);
                    if ($isUuid) {
                        $q->orWhere('id', $value);
                    }
                })->first();
            }
        };

        // 1. Try finding in current journal context first
        $submission = $currentJournal ? $findSubmission($currentJournal->id) : null;

        // 2. Fallback to global search if not found in current journal
        if (!$submission) {
            $submission = $findSubmission(null);
        }

        if (!$submission) {
            throw (new \Illuminate\Database\Eloquent\ModelNotFoundException)->setModel(get_class($this), [$value]);
        }

        // Handle 301 redirect if value is slug/UUID but seq_id exists and value != seq_id
        if (!is_numeric($value) && $submission->seq_id && (request()->isMethod('GET') || request()->isMethod('HEAD'))) {
            $currentUrl = request()->url();
            
            // Replace the slug/uuid with the new seq_id
            $newUrl = preg_replace('/\/'.preg_quote($value, '/').'(?=\/|$)/', '/' . $submission->seq_id, $currentUrl, 1);
            
            if ($newUrl === $currentUrl) {
                 $newUrl = str_replace($value, $submission->seq_id, $currentUrl);
            }
            
            if (request()->getQueryString()) {
                $newUrl .= '?' . request()->getQueryString();
            }

            throw new HttpResponseException(redirect($newUrl, 301));
        }

        return $submission;
    }

    // =====================================================
    // MODEL EVENTS (Auto-generate slug & code)
    // =====================================================

    /**
     * Bootstrap the model.
     */
    protected static function booted(): void
    {
        static::creating(function (Submission $submission) {
            // Auto-generate slug from title
            if (empty($submission->slug) && !empty($submission->title)) {
                $submission->slug = static::generateUniqueSlug($submission->title);
            }

            // Auto-generate submission code
            if (empty($submission->submission_code) && !empty($submission->journal_id)) {
                $submission->submission_code = static::generateSubmissionCode($submission->journal_id);
            }
        });

        static::created(function (Submission $submission) {
            if ($submission->seq_id && !empty($submission->title)) {
                $baseSlug = Str::slug($submission->title) ?: 'submission';
                $targetSlug = $baseSlug . '-' . $submission->seq_id;
                if ($submission->slug !== $targetSlug && !static::withTrashed()->where('slug', $targetSlug)->where('id', '!=', $submission->id)->exists()) {
                    static::where('id', $submission->id)->update(['slug' => $targetSlug]);
                    $submission->slug = $targetSlug;
                    $submission->syncOriginalAttribute('slug');
                }
            }
        });

        // Update slug if title changes
        static::updating(function (Submission $submission) {
            if ($submission->isDirty('title') && !empty($submission->title)) {
                $oldSlug = Str::slug($submission->getOriginal('title'));
                if ($submission->slug === $oldSlug || Str::startsWith($submission->slug, $oldSlug . '-')) {
                    $baseSlug = Str::slug($submission->title) ?: 'submission';
                    $targetSlug = $submission->seq_id ? ($baseSlug . '-' . $submission->seq_id) : static::generateUniqueSlug($submission->title, $submission->id);
                    $submission->slug = $targetSlug;
                }
            }
        });
    }

    /**
     * Get the sequential article ID for URL generation (e.g. /submissions/42).
     * Hides title slug completely in favor of numeric sequential article ID.
     */
    public function getUrlSlugAttribute(): string
    {
        return (string)($this->seq_id ?? $this->id);
    }

    /**
     * Generate a unique slug from a title.
     */
    public static function generateUniqueSlug(string $title, ?string $excludeId = null): string
    {
        $baseSlug = Str::slug($title);

        // Ensure base slug is not empty
        if (empty($baseSlug)) {
            $baseSlug = 'submission';
        }

        // Limit slug length to prevent database issues
        $baseSlug = Str::limit($baseSlug, 200, '');

        $slug = $baseSlug;
        $counter = 1;

        // Keep incrementing until we find a unique slug
        while (static::slugExists($slug, $excludeId)) {
            $counter++;
            $slug = $baseSlug . '-' . $counter;
        }

        return $slug;
    }

    /**
     * Check if a slug already exists.
     */
    private static function slugExists(string $slug, ?string $excludeId = null): bool
    {
        $query = static::withTrashed()->where('slug', $slug);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Generate a unique submission code.
     * Format: [JOURNAL_ABBR]-[YEAR]-[SEQUENCE]
     * Example: JCO-2026-001
     */
    public static function generateSubmissionCode(string $journalId): string
    {
        $journal = Journal::find($journalId);

        // Get journal abbreviation (uppercase, max 5 chars)
        $abbreviation = strtoupper(Str::limit(
            $journal->abbreviation ?? $journal->slug ?? 'SUB',
            5,
            ''
        ));

        // Current year
        $year = now()->year;

        // Count existing submissions for this journal this year
        $count = static::withTrashed()
            ->where('journal_id', $journalId)
            ->whereYear('created_at', $year)
            ->count();

        // Next sequence number (padded to 3 digits)
        $sequence = str_pad($count + 1, 3, '0', STR_PAD_LEFT);

        $code = "{$abbreviation}-{$year}-{$sequence}";

        // Ensure uniqueness (in rare race conditions)
        while (static::withTrashed()->where('submission_code', $code)->exists()) {
            $count++;
            $sequence = str_pad($count + 1, 3, '0', STR_PAD_LEFT);
            $code = "{$abbreviation}-{$year}-{$sequence}";
        }

        return $code;
    }

    // =====================================================
    // RELATIONSHIPS
    // =====================================================

    /**
     * Get the journal this submission belongs to
     */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'journal_id');
    }

    /**
     * Get the author (user) who submitted this
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the section this submission belongs to
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    /**
     * Get the issue this submission is assigned to
     */
    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class, 'issue_id');
    }

    /**
     * Get all files for this submission
     */
    public function files(): HasMany
    {
        return $this->hasMany(SubmissionFile::class, 'submission_id');
    }

    /**
     * Get all notes for this submission
     */
    public function notes(): HasMany
    {
        return $this->hasMany(SubmissionNote::class, 'submission_id')->latest();
    }

    /**
     * Get all authors for this submission
     */
    public function authors(): HasMany
    {
        return $this->hasMany(SubmissionAuthor::class, 'submission_id')->orderBy('sort_order');
    }

    /**
     * Get all keywords for this submission (many-to-many)
     */
    public function keywords(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Keyword::class, 'submission_keyword')
            ->withTimestamps();
    }

    /**
     * Get all publications (versions) for this submission
     */
    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class, 'submission_id')->orderBy('version', 'desc');
    }

    /**
     * Get the publication (latest version).
     */
    public function publication(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
         return $this->hasOne(Publication::class, 'submission_id')->orderByDesc('version');
    }

    /**
     * Get the current (latest) publication version as a relationship.
     * Uses orderBy instead of latestOfMany for PostgreSQL UUID compatibility.
     */
    public function currentPublication(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Publication::class, 'submission_id')->orderByDesc('version');
    }

    /**
     * Get Crossref deposit logs for this submission.
     */
    public function crossrefLogs(): HasMany
    {
        return $this->hasMany(CrossrefLog::class, 'submission_id')->latest();
    }

    /**
     * Get the current publication instance (non-relationship accessor).
     * Use this method when you need the model instance directly.
     */
    public function getCurrentPublication(): ?Publication
    {
        return $this->currentPublication;
    }

    /**
     * Get or create the current publication
     */
    public function getOrCreatePublication(): Publication
    {
        $publication = $this->currentPublication;

        if (!$publication) {
            $publication = Publication::create([
                'submission_id' => $this->id,
                'section_id' => $this->section_id,
                'version' => 1,
                'status' => Publication::STATUS_QUEUED,
                'title' => $this->title,
                'subtitle' => $this->subtitle,
                'abstract' => $this->abstract,
                'keywords' => $this->keywords_string,
                'references' => $this->references,
            ]);

            // Migrate legacy submission authors (publication_id = null) in-place to v1
            $this->authors()
                ->whereNull('publication_id')
                ->update(['publication_id' => $publication->id]);

            $this->unsetRelation('authors');
            $this->unsetRelation('currentPublication');
            $this->unsetRelation('publications');
            $this->unsetRelation('publication');
        }

        return $publication;
    }

    /**
     * Synchronize submission lifecycle fields (status, issue_id, published_at)
     * from its publication versions using OJS 3.x precedence:
     * latest PUBLISHED > latest SCHEDULED > latest version (QUEUED/UNPUBLISHED).
     */
    public function syncLifecycleFromPublications(?CarbonInterface $publishedAtOverride = null): void
    {
        if (!$this->publications()->exists()) {
            return;
        }

        $latestPublished = $this->publications()
            ->where('status', Publication::STATUS_PUBLISHED)
            ->orderByDesc('version')
            ->first();

        if ($latestPublished) {
            $this->update([
                'status' => self::STATUS_PUBLISHED,
                'issue_id' => $latestPublished->issue_id,
                'published_at' => $publishedAtOverride
                    ?? $this->published_at
                    ?? $latestPublished->date_published
                    ?? now(),
            ]);
            return;
        }

        $latestScheduled = $this->publications()
            ->where('status', Publication::STATUS_SCHEDULED)
            ->orderByDesc('version')
            ->first();

        if ($latestScheduled) {
            $this->update([
                'status' => self::STATUS_SCHEDULED,
                'issue_id' => $latestScheduled->issue_id,
                'published_at' => null,
            ]);
            return;
        }

        $latest = $this->publications()
            ->orderByDesc('version')
            ->first();

        $updates = [
            'issue_id' => $latest?->issue_id,
            'published_at' => null,
        ];

        if (in_array($this->status, [self::STATUS_PUBLISHED, self::STATUS_SCHEDULED], true)) {
            $updates['status'] = self::STATUS_IN_PRODUCTION;
        }

        $this->update($updates);
    }

    /**
     * Get review assignments for this submission
     */
    public function reviewAssignments(): HasMany
    {
        return $this->hasMany(ReviewAssignment::class, 'submission_id');
    }

    /**
     * Get review rounds for this submission
     */
    public function reviewRounds(): HasMany
    {
        return $this->hasMany(ReviewRound::class, 'submission_id')->orderBy('round');
    }

    /**
     * Get current (latest) review round
     */
    public function currentReviewRound()
    {
        return $this->reviewRounds()->latest('round')->first();
    }

    /**
     * Get editorial assignments for this submission
     */
    public function editorialAssignments(): HasMany
    {
        return $this->hasMany(EditorialAssignment::class, 'submission_id');
    }

    /**
     * Get active editorial assignments
     */
    public function activeEditors(): HasMany
    {
        return $this->editorialAssignments()->where('is_active', true);
    }

    /**
     * Get discussions for this submission
     */
    public function discussions(): HasMany
    {
        return $this->hasMany(Discussion::class, 'submission_id');
    }

    /**
     * Get activity logs for this submission (timeline)
     */
    public function logs(): HasMany
    {
        return $this->hasMany(SubmissionLog::class, 'submission_id')->orderBy('created_at', 'desc');
    }

    /**
     * Alias for logs() - activity logs
     */
    public function activityLogs(): HasMany
    {
        return $this->logs();
    }

    /**
     * Get timeline logs ensuring published log exists if submission is published.
     */
    public function getTimelineLogs()
    {
        SubmissionLog::ensurePublishedLog($this);
        return $this->logs()->with('user')->orderBy('created_at', 'desc')->get();
    }

    /**
     * Get publication galleys for this submission
     */
    public function galleys(): HasMany
    {
        return $this->hasMany(PublicationGalley::class, 'submission_id')->ordered();
    }

    /**
     * Get article metrics for this submission
     */
    public function articleMetrics(): HasMany
    {
        return $this->hasMany(ArticleMetric::class, 'submission_id');
    }

    /**
     * Check if submission has at least one galley
     */
    public function hasGalleys(): bool
    {
        return $this->galleys()->exists();
    }

    /**
     * Check if submission is ready for publication
     * (Has galleys AND assigned to an issue)
     */
    public function isReadyForPublication(): bool
    {
        return $this->hasGalleys() && $this->issue_id !== null;
    }

    /**
     * Check if submission has an assigned editor
     */
    public function hasEditor(): bool
    {
        return $this->editorialAssignments()->where('is_active', true)->exists();
    }

    /**
     * Get the index stat for this submission.
     */
    public function indexStat(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(SubmissionIndexStat::class, 'submission_id');
    }

    // =====================================================
    // STAGE CONSTANTS (OJS 3.3 Style)
    // =====================================================

    const STAGE_ID_SUBMISSION = 1;
    const STAGE_ID_REVIEW = 2;
    const STAGE_ID_COPYEDITING = 3;
    const STAGE_ID_PRODUCTION = 4;
    // =====================================================
    // SCOPES
    // =====================================================

    /**
     * Scope to filter by status
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to filter by stage
     */
    public function scopeStage($query, string $stage)
    {
        return $query->where('stage', $stage);
    }

    /**
     * Scope for submissions awaiting editorial decision (all active)
     */
    public function scopeInQueue($query)
    {
        return $query->whereIn('status', [
            self::STATUS_SUBMITTED,
            self::STATUS_IN_REVIEW,
            self::STATUS_UNDER_REVIEW,
            self::STATUS_REVISION_REQUIRED,
        ]);
    }

    /**
     * Scope for UNASSIGNED submissions (OJS 3.3 style)
     * Submissions that are submitted but not yet picked up by an editor
     */
    public function scopeUnassigned($query)
    {
        return $query->where('status', self::STATUS_SUBMITTED)
            ->where('stage_id', 1); // Stage 1 = Submission
    }

    /**
     * Scope for ASSIGNED/ACTIVE submissions (editor has picked it up)
     */
    public function scopeAssigned($query)
    {
        return $query->whereIn('status', [
            self::STATUS_IN_REVIEW,
            self::STATUS_UNDER_REVIEW,
            self::STATUS_REVISION_REQUIRED,
        ])->orWhere(function ($q) {
            // Also include submitted but moved past stage 1
            $q->where('status', self::STATUS_SUBMITTED)
                ->where('stage_id', '>', 1);
        });
    }

    /**
     * Scope for archived submissions
     */
    public function scopeArchived($query)
    {
        return $query->whereIn('status', [
            self::STATUS_ACCEPTED,
            self::STATUS_REJECTED,
            self::STATUS_PUBLISHED,
        ]);
    }

    /**
     * Scope for published submissions
     */
    public function scopePublished($query)
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    // =====================================================
    // ACCESSORS & HELPERS
    // =====================================================

    /**
     * Get status label with proper formatting matching the OJS workflow stages
     */
    public function getStatusLabelAttribute(): string
    {
        // 1. If rejected or published, show final status
        if ($this->status === self::STATUS_REJECTED) {
            return 'Declined';
        }
        if ($this->status === self::STATUS_PUBLISHED) {
            return 'Published';
        }
        if ($this->status === self::STATUS_DRAFT) {
            return 'Draft';
        }

        // 2. Otherwise, return stage-based label matching the OJS workflow stages
        return match ((int)$this->stage_id) {
            self::STAGE_ID_SUBMISSION => 'Submission',
            self::STAGE_ID_REVIEW => 'Review',
            self::STAGE_ID_COPYEDITING => 'Copyediting',
            self::STAGE_ID_PRODUCTION => 'Production',
            default => match ($this->status) {
                self::STATUS_SUBMITTED => 'Submission',
                self::STATUS_UNDER_REVIEW, self::STATUS_IN_REVIEW, self::STATUS_REVISION_REQUIRED => 'Review',
                self::STATUS_ACCEPTED, self::STATUS_QUEUED_FOR_COPYEDITING => 'Copyediting',
                self::STATUS_IN_PRODUCTION, self::STATUS_SCHEDULED => 'Production',
                default => ucwords(str_replace('_', ' ', $this->status)),
            }
        };
    }

    /**
     * Get Tailwind CSS classes for the stage/status badge
     */
    public function getStageBadgeClassAttribute(): string
    {
        if ($this->status === self::STATUS_REJECTED) {
            return 'bg-rose-50 text-rose-700 border border-rose-200';
        }
        if ($this->status === self::STATUS_PUBLISHED) {
            return 'bg-emerald-50 text-emerald-700 border border-emerald-200';
        }
        if ($this->status === self::STATUS_DRAFT) {
            return 'bg-slate-50 text-slate-600 border border-slate-200';
        }

        return match ((int)$this->stage_id) {
            self::STAGE_ID_SUBMISSION => 'bg-blue-50 text-blue-700 border border-blue-200',
            self::STAGE_ID_REVIEW => 'bg-amber-50 text-amber-700 border border-amber-200',
            self::STAGE_ID_COPYEDITING => 'bg-indigo-50 text-indigo-700 border border-indigo-200',
            self::STAGE_ID_PRODUCTION => 'bg-purple-50 text-purple-700 border border-purple-200',
            default => match ($this->status) {
                self::STATUS_SUBMITTED => 'bg-blue-50 text-blue-700 border border-blue-200',
                self::STATUS_UNDER_REVIEW, self::STATUS_IN_REVIEW, self::STATUS_REVISION_REQUIRED => 'bg-amber-50 text-amber-700 border border-amber-200',
                self::STATUS_ACCEPTED, self::STATUS_QUEUED_FOR_COPYEDITING => 'bg-indigo-50 text-indigo-700 border border-indigo-200',
                self::STATUS_IN_PRODUCTION, self::STATUS_SCHEDULED => 'bg-purple-50 text-purple-700 border border-purple-200',
                default => 'bg-slate-50 text-slate-600 border border-slate-200',
            }
        };
    }

    /**
     * Get status color for badges
     */
    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'gray',
            self::STATUS_SUBMITTED => 'blue',
            self::STATUS_UNDER_REVIEW => 'amber',
            self::STATUS_IN_REVIEW => 'amber',
            self::STATUS_REVISION_REQUIRED => 'orange',
            self::STATUS_ACCEPTED => 'green',
            self::STATUS_QUEUED_FOR_COPYEDITING => 'cyan',
            self::STATUS_IN_PRODUCTION => 'purple',
            self::STATUS_SCHEDULED => 'indigo',
            self::STATUS_REJECTED => 'red',
            self::STATUS_PUBLISHED => 'emerald',
            default => 'gray',
        };
    }

    /**
     * Get keywords as array (for backward compatibility)
     */
    public function getKeywordsArrayAttribute(): array
    {
        return $this->keywords()->pluck('content')->toArray();
    }

    /**
     * Get keywords as comma-separated string (for display)
     */
    public function getKeywordsStringAttribute(): string
    {
        return $this->keywords()->pluck('content')->implode(', ');
    }

    /**
     * Get total views count from article metrics
     */
    public function getViewsCountAttribute(): int
    {
        return $this->articleMetrics()->where('type', ArticleMetric::TYPE_VIEW)->count();
    }

    /**
     * Get total downloads count from article metrics
     */
    public function getDownloadsCountAttribute(): int
    {
        return $this->articleMetrics()->where('type', ArticleMetric::TYPE_DOWNLOAD)->count();
    }

    /**
     * Check if submission can be edited
     */
    public function isEditable(): bool
    {
        return in_array($this->status, [
            self::STATUS_DRAFT,
            self::STATUS_REVISION_REQUIRED,
        ]);
    }

    /**
     * Get corresponding author
     */
    public function getCorrespondingAuthor()
    {
        return $this->authors()->where('is_corresponding', true)->first();
    }

    /**
     * Get a short version of the UUID for UI display fallback.
     */
    public function getIdShortAttribute(): string
    {
        return substr($this->id, 0, 8);
    }
    /**
     * DOI-02 FIX: Get DOI from the current publication.
     * 
     * This provides a single source of truth for DOI resolution.
     * Templates and services can reliably use $submission->doi instead
     * of guessing whether to access publication or submission metadata.
     */
    public function getDoiAttribute(): ?string
    {
        return $this->currentPublication?->doi ?? null;
    }

    /**
     * Get full DOI URL (https://doi.org/...) for display and linking.
     */
    public function getDoiUrlAttribute(): ?string
    {
        $doi = $this->doi;
        return $doi ? "https://doi.org/{$doi}" : null;
    }

    /**
     * Citations in other publications that target/cite this submission.
     */
    public function incomingCitations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Citation::class, 'target_submission_id');
    }

    /**
     * Alias for incomingCitations.
     */
    public function citations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->incomingCitations();
    }

    /**
     * Recalculate and update the internal citation_count for this submission.
     */
    public function recalculateCitationCount(): int
    {
        $count = Citation::where('target_submission_id', $this->id)
            ->whereHas('publication', function ($q) {
                $q->where('status', Publication::STATUS_PUBLISHED)
                  ->whereHas('submission', function ($sq) {
                      $sq->where('status', self::STATUS_PUBLISHED)
                         ->where('id', '!=', $this->id);
                  });
            })
            ->join('publications', 'citations.publication_id', '=', 'publications.id')
            ->distinct('publications.submission_id')
            ->count('publications.submission_id');

        $this->update(['citation_count' => $count]);

        return $count;
    }

    /**
     * Get other published submissions in IAMJOS that cite this submission.
     *
     * Queries structured Citation records linking to this submission (target_submission_id)
     * combined with case-insensitive raw reference fallback, ensuring complete coverage.
     */
    public function getCitingSubmissions()
    {
        $citingSubmissions = collect();

        // 1. Structured citations linked via target_submission_id
        $structuredCitations = Citation::where('target_submission_id', $this->id)
            ->whereHas('publication', function ($q) {
                $q->where('status', Publication::STATUS_PUBLISHED)
                  ->whereHas('submission', fn($sq) => $sq->where('status', self::STATUS_PUBLISHED));
            })
            ->with([
                'publication.submission.currentPublication.authors',
                'publication.submission.journal',
                'publication.submission.issue'
            ])
            ->get();

        foreach ($structuredCitations as $cit) {
            $citingSub = $cit->publication?->submission;
            if ($citingSub && $citingSub->id !== $this->id && $citingSub->status === self::STATUS_PUBLISHED) {
                $citingSubmissions->put($citingSub->id, $citingSub);
            }
        }

        // 2. Case-insensitive fallback using raw references text matching
        $title = $this->currentPublication->title ?? $this->title ?? null;
        $doi   = $this->currentPublication->doi   ?? $this->doi   ?? null;

        $hasTitle = !empty($title) && mb_strlen(trim($title)) > 8;
        $hasDoi   = !empty($doi);

        if ($hasTitle || $hasDoi) {
            $likeOp = (strtolower(\Illuminate\Support\Facades\DB::connection()->getDriverName()) === 'pgsql')
                ? 'ilike'
                : 'like';

            $fallbackQuery = static::where('id', '!=', $this->id)
                ->where('status', self::STATUS_PUBLISHED);

            if ($citingSubmissions->isNotEmpty()) {
                $fallbackQuery->whereNotIn('id', $citingSubmissions->keys());
            }

            $fallbackQuery->whereHas('currentPublication', function ($q) use ($title, $doi, $likeOp, $hasTitle, $hasDoi) {
                $q->where(function ($subQ) use ($title, $doi, $likeOp, $hasTitle, $hasDoi) {
                    if ($hasTitle) {
                        $subQ->where('references', $likeOp, '%' . $title . '%');
                    }

                    if ($hasDoi) {
                        $cleanDoi = preg_replace('/^https?:\/\/(?:dx\.)?doi\.org\//i', '', trim($doi));
                        $method = $hasTitle ? 'orWhere' : 'where';
                        $subQ->{$method}('references', $likeOp, '%' . $cleanDoi . '%');
                    }
                });
            });

            $fallbackSubmissions = $fallbackQuery->with([
                'currentPublication.authors',
                'journal',
                'issue'
            ])->get();

            foreach ($fallbackSubmissions as $sub) {
                $citingSubmissions->put($sub->id, $sub);
            }
        }

        return $citingSubmissions->values();
    }
}

