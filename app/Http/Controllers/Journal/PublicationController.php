<?php

namespace App\Http\Controllers\Journal;

use App\Http\Controllers\Controller;
use App\Models\Issue;
use App\Models\Publication;
use App\Models\Section;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionLog;
use App\Models\User;
use App\Services\DoiService;
use App\Services\GoogleScholarValidator;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PublicationController extends Controller
{
    /**
     * Resolve the target working publication (specific version if requested, or latest/create).
     */
    protected function resolvePublication(Request $request, Submission $submission): Publication
    {
        $pubId = $request->input('publication_id') ?? $request->query('version');
        if ($pubId) {
            $pub = $submission->publications()->where('id', $pubId)->first();
            if ($pub) {
                $this->ensurePublicationAuthorsMigrated($submission, $pub);
                return $pub;
            }
        }

        $publication = $submission->getOrCreatePublication();
        $this->ensurePublicationAuthorsMigrated($submission, $publication);

        return $publication;
    }

    /**
     * Ensure legacy submission authors (with publication_id = null) are attached to the publication.
     */
    protected function ensurePublicationAuthorsMigrated(Submission $submission, Publication $publication): void
    {
        if ($publication->authors()->count() === 0 && $submission->authors()->whereNull('publication_id')->exists()) {
            $submission->authors()
                ->whereNull('publication_id')
                ->update(['publication_id' => $publication->id]);

            $publication->unsetRelation('authors');
            $submission->unsetRelation('authors');
        }
    }

    /**
     * Guard against editing a published publication version (OJS 3.x standard).
     */
    protected function ensureEditable(Request $request, Publication $publication)
    {
        if ($publication->isPublished()) {
            if ($request->expectsJson() || $request->ajax()) {
                abort(response()->json([
                    'success' => false,
                    'message' => 'This version has been published and can not be edited.',
                ], 403));
            }
            abort(403, 'This version has been published and can not be edited.');
        }
    }

    /**
     * Format a publication payload for reactive frontend state updates.
     */
    protected function formatPublicationPayload(Submission $submission, Publication $publication): array
    {
        $submission->refresh();
        $publication->refresh()->load(['authors', 'section', 'issue']);
        $allVersions = $submission->publications()->with('issue')->orderBy('version', 'desc')->get()->map(function (Publication $p) {
            return [
                'id' => $p->id,
                'version' => $p->version,
                'status' => $p->status,
                'status_label' => $p->status_label,
                'date_published' => $p->date_published?->format('Y-m-d'),
                'issue_identifier' => $p->issue?->identifier,
            ];
        })->values();

        $authors = $publication->authors->map(fn ($a) => [
            'id' => $a->id,
            'name' => $a->full_name,
            'email' => $a->email ?? '',
            'orcid' => $a->orcid ?? '',
            'orcid_url' => $a->orcid_url ?? '',
            'affiliation' => $a->affiliation ?? '',
            'country' => $a->country ?? '',
            'is_corresponding' => (bool) ($a->is_corresponding ?? false),
            'include_in_browse' => (bool) ($a->include_in_browse ?? true),
            'given_name' => $a->effective_given_name,
            'family_name' => $a->effective_family_name,
            'user_group_id' => $a->user_group_id ?? 'author',
        ])->values();

        $validator = new GoogleScholarValidator();
        $seoAnalysis = $validator->validate($submission, $publication);

        $issue = $publication->issue;
        $isIssuePublished = $issue ? (bool) ($issue->is_published || $issue->published_at) : false;

        return [
            'publication' => [
                'id' => $publication->id,
                'version' => $publication->version,
                'status' => $publication->status,
                'status_label' => $publication->status_label,
                'title' => $publication->title,
                'subtitle' => $publication->subtitle,
                'abstract' => $publication->abstract,
                'keywords' => $submission->keywords()->pluck('content')->values(),
                'references' => $publication->references ?? $submission->references,
                'issue_id' => $publication->issue_id,
                'issue_identifier' => $issue?->identifier,
                'issue_is_published' => $isIssuePublished,
                'section_id' => $publication->section_id,
                'pages' => $publication->pages,
                'date_published' => $publication->date_published?->format('Y-m-d'),
                'url_path' => $publication->url_path,
                'cover_image_url' => $publication->cover_image_path ? Storage::url($publication->cover_image_path) : '',
                'has_cover_image' => (bool) $publication->cover_image_path,
                'copyright_holder' => $publication->copyright_holder,
                'copyright_year' => $publication->copyright_year,
                'license_url' => $publication->license_url,
                'funding_info' => $publication->funding_info ?? [],
                'doi' => $publication->doi,
                'doi_suffix' => $publication->doi_suffix,
            ],
            'submission_status' => $submission->status,
            'submission_stage_id' => $submission->stage_id,
            'authors' => $authors,
            'versions' => $allVersions,
            'seo_analysis' => $seoAnalysis,
        ];
    }

    /**
     * Unified response helper preserving active tab/subtab state across both AJAX and traditional redirects.
     */
    protected function respondWithState(
        Request $request,
        Submission $submission,
        Publication $publication,
        string $subtab,
        string $message,
        array $extra = []
    ) {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(array_merge(
                [
                    'success' => true,
                    'message' => $message,
                ],
                $this->formatPublicationPayload($submission, $publication),
                $extra
            ));
        }

        $tab = $request->input('active_tab', 'publication');
        $targetSubtab = $request->input('active_subtab', $subtab);

        return redirect()->to(
            route('journal.workflow.show', [
                'journal' => current_journal()?->slug ?? $submission->journal->slug,
                'submission' => $submission,
                'tab' => $tab,
                'subtab' => $targetSubtab,
                'version' => $publication->id,
            ])
        )->with('success', $message);
    }

    /**
     * Get publication data for the publication tab
     */
    public function show(Request $request, $journal, Submission $submission)
    {
        $publication = $this->resolvePublication($request, $submission);
        return response()->json(array_merge(
            ['success' => true],
            $this->formatPublicationPayload($submission, $publication)
        ));
    }

    /**
     * Show a specific publication version (for Version Selector).
     */
    public function showVersion(Request $request, $journal, Submission $submission, Publication $publication)
    {
        if ($publication->submission_id !== $submission->id) {
            abort(404);
        }
        $this->ensurePublicationAuthorsMigrated($submission, $publication);

        return response()->json(array_merge(
            ['success' => true],
            $this->formatPublicationPayload($submission, $publication)
        ));
    }

    /**
     * Create a new publication version (OJS 3.x Create New Version).
     */
    public function createVersion(Request $request, $journal, Submission $submission)
    {
        $latestPublication = $submission->publications()->orderBy('version', 'desc')->first()
            ?? $submission->getOrCreatePublication();

        $newVersion = DB::transaction(function () use ($submission, $latestPublication) {
            $this->ensurePublicationAuthorsMigrated($submission, $latestPublication);
            return $latestPublication->createNewVersion();
        });

        $activeSubtab = $request->input('active_subtab', 'title');

        return $this->respondWithState(
            $request,
            $submission,
            $newVersion,
            $activeSubtab,
            "New version (v{$newVersion->version}) has been created and is ready for editing."
        );
    }

    /**
     * Update title and abstract
     */
    public function updateTitleAbstract(Request $request, $journal, Submission $submission)
    {
        $publication = $this->resolvePublication($request, $submission);
        $this->ensureEditable($request, $publication);

        $validated = $request->validate([
            'title' => 'required|string|max:500',
            'subtitle' => 'nullable|string|max:255',
            'abstract' => 'nullable|string|max:10000',
        ]);

        $publication->update($validated);

        // Sync to submission if editing the latest version
        $latestId = $submission->publications()->orderBy('version', 'desc')->value('id');
        if (!$latestId || $latestId === $publication->id) {
            $submission->update([
                'title' => $validated['title'],
                'subtitle' => $validated['subtitle'] ?? null,
                'abstract' => $validated['abstract'] ?? null,
            ]);
        }

        return $this->respondWithState(
            $request,
            $submission,
            $publication,
            'title',
            'Title and abstract updated successfully.'
        );
    }

    /**
     * Update metadata (keywords, etc.)
     */
    public function updateMetadata(Request $request, $journal, Submission $submission)
    {
        $publication = $this->resolvePublication($request, $submission);
        $this->ensureEditable($request, $publication);

        $validated = $request->validate([
            'keywords' => 'nullable|array',
            'keywords.*' => 'nullable|string|max:100',
        ]);

        $rawKeywords = $validated['keywords'] ?? [];
        $cleanKeywords = [];
        $keywordIds = [];

        foreach ($rawKeywords as $content) {
            $splitContents = preg_split('/[,;\n]+/', (string) $content, -1, PREG_SPLIT_NO_EMPTY);
            foreach ($splitContents as $rawTag) {
                $cleanTag = trim($rawTag);
                if ($cleanTag === '') {
                    continue;
                }
                if (!in_array($cleanTag, $cleanKeywords, true)) {
                    $cleanKeywords[] = $cleanTag;
                }
                $keyword = \App\Models\Keyword::firstOrCreate(['content' => $cleanTag]);
                $keywordIds[] = $keyword->id;
            }
        }

        // Always sync keywords (even when empty array to allow clearing all keywords)
        $submission->keywords()->sync(array_values(array_unique($keywordIds)));
        $publication->update([
            'keywords' => !empty($cleanKeywords) ? implode(', ', $cleanKeywords) : null,
        ]);

        return $this->respondWithState(
            $request,
            $submission,
            $publication,
            'metadata',
            'Metadata updated successfully.'
        );
    }

    /**
     * Update references
     */
    public function updateReferences(Request $request, $journal, Submission $submission)
    {
        $publication = $this->resolvePublication($request, $submission);
        $this->ensureEditable($request, $publication);

        $validated = $request->validate([
            'references' => 'nullable|string',
        ]);

        $publication->update($validated);

        // Sync references back to submission when editing the current (latest) publication
        $latestPub = $submission->currentPublication;
        if (!$latestPub || $latestPub->id === $publication->id) {
            $submission->update(['references' => $validated['references'] ?? null]);
        }

        return $this->respondWithState(
            $request,
            $submission,
            $publication,
            'references',
            'References updated successfully.'
        );
    }

    /**
     * Update license and funding disclosure
     */
    public function updateLicense(Request $request, $journal, Submission $submission)
    {
        $publication = $this->resolvePublication($request, $submission);
        $this->ensureEditable($request, $publication);

        $validated = $request->validate([
            'copyright_holder' => 'nullable|string|max:255',
            'copyright_year'   => 'nullable|integer|min:1900|max:2100',
            'license_url'      => 'nullable|url|max:500',
            'funding_info'     => 'nullable|string',
        ]);

        $fundingInfo = null;
        if (!empty($validated['funding_info'])) {
            $decoded = json_decode($validated['funding_info'], true);
            if (is_array($decoded)) {
                $fundingInfo = array_values(array_filter($decoded, function ($f) {
                    return !empty(trim($f['funder_name'] ?? ''));
                }));
                $fundingInfo = array_map(function ($f) {
                    return [
                        'funder_name'  => trim($f['funder_name'] ?? ''),
                        'funder_doi'   => trim($f['funder_doi'] ?? ''),
                        'award_number' => trim($f['award_number'] ?? ''),
                    ];
                }, $fundingInfo);
            }
        }

        $publication->update([
            'copyright_holder' => $validated['copyright_holder'] ?? null,
            'copyright_year'   => $validated['copyright_year'] ?? null,
            'license_url'      => $validated['license_url'] ?? null,
            'funding_info'     => $fundingInfo,
        ]);

        return $this->respondWithState(
            $request,
            $submission,
            $publication,
            'license',
            'Permissions and disclosure updated successfully.'
        );
    }

    /**
     * Store a new contributor
     */
    public function storeContributor(Request $request, $journal, Submission $submission)
    {
        $publication = $this->resolvePublication($request, $submission);
        $this->ensureEditable($request, $publication);

        $validated = $request->validate([
            'given_name' => 'required|string|max:100',
            'family_name' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'affiliation' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:100',
            'orcid' => 'nullable|string|max:100',
            'is_corresponding' => 'nullable|boolean',
            'include_in_browse' => 'nullable|boolean',
            'user_group_id' => 'nullable|string|max:50',
        ]);

        $authorEmail = strtolower(trim($validated['email']));
        $duplicate = SubmissionAuthor::where('publication_id', $publication->id)
            ->whereRaw('LOWER(TRIM(email)) = ?', [$authorEmail])
            ->exists();

        if ($duplicate) {
            $msg = 'A contributor with this email is already registered on this publication version.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                    'errors' => ['email' => [$msg]],
                ], 422);
            }
            return back()->withInput()->withErrors(['email' => $msg]);
        }

        $isCorresponding = $request->boolean('is_corresponding', false);
        if ($isCorresponding) {
            SubmissionAuthor::where('publication_id', $publication->id)->update([
                'is_corresponding' => false,
                'is_primary_contact' => false,
            ]);
        }

        $existingUser = User::where('email', $authorEmail)->first();
        $maxOrder = $publication->authors()->max('sort_order') ?? 0;

        SubmissionAuthor::create([
            'submission_id' => $submission->id,
            'publication_id' => $publication->id,
            'user_id' => $existingUser?->id,
            'name' => trim("{$validated['given_name']} {$validated['family_name']}"),
            'given_name' => $validated['given_name'],
            'first_name' => $validated['given_name'],
            'family_name' => $validated['family_name'],
            'last_name' => $validated['family_name'],
            'email' => $authorEmail,
            'affiliation' => $validated['affiliation'] ?? null,
            'country' => $validated['country'] ?? null,
            'orcid' => $validated['orcid'] ?? null,
            'is_corresponding' => $isCorresponding,
            'is_primary_contact' => $isCorresponding,
            'include_in_browse' => $request->has('include_in_browse')
                ? $request->boolean('include_in_browse')
                : false,
            'user_group_id' => $validated['user_group_id'] ?? 'author',
            'sort_order' => $maxOrder + 1,
        ]);

        return $this->respondWithState(
            $request,
            $submission,
            $publication,
            'contributors',
            'Contributor added successfully.'
        );
    }

    /**
     * Update a contributor
     */
    public function updateContributor(Request $request, $journal, Submission $submission, SubmissionAuthor $author)
    {
        $publication = $this->resolvePublication($request, $submission);
        $this->ensureEditable($request, $publication);
        $author->refresh();

        if (
            $author->publication_id !== $publication->id
            || ($author->submission_id !== null && $author->submission_id !== $submission->id)
        ) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Contributor does not belong to this publication version.',
                ], 404);
            }
            abort(404);
        }

        $validated = $request->validate([
            'given_name' => 'required|string|max:100',
            'family_name' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'affiliation' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:100',
            'orcid' => 'nullable|string|max:100',
            'is_corresponding' => 'nullable|boolean',
            'include_in_browse' => 'nullable|boolean',
            'user_group_id' => 'nullable|string|max:50',
        ]);

        $authorEmail = strtolower(trim($validated['email']));
        $duplicate = SubmissionAuthor::where('publication_id', $publication->id)
            ->where('id', '!=', $author->id)
            ->whereRaw('LOWER(TRIM(email)) = ?', [$authorEmail])
            ->exists();

        if ($duplicate) {
            $msg = 'Another contributor with this email is already registered on this publication version.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                    'errors' => ['email' => [$msg]],
                ], 422);
            }
            return back()->withInput()->withErrors(['email' => $msg]);
        }

        $isCorresponding = $request->boolean('is_corresponding', false);
        if ($isCorresponding) {
            SubmissionAuthor::where('publication_id', $publication->id)
                ->where('id', '!=', $author->id)
                ->update([
                    'is_corresponding' => false,
                    'is_primary_contact' => false,
                ]);
        }

        $author->update([
            'publication_id' => $author->publication_id ?? $publication->id,
            'name' => trim("{$validated['given_name']} {$validated['family_name']}"),
            'given_name' => $validated['given_name'],
            'first_name' => $validated['given_name'],
            'family_name' => $validated['family_name'],
            'last_name' => $validated['family_name'],
            'email' => $authorEmail,
            'affiliation' => $validated['affiliation'] ?? null,
            'country' => $validated['country'] ?? null,
            'orcid' => $validated['orcid'] ?? null,
            'is_corresponding' => $isCorresponding,
            'is_primary_contact' => $isCorresponding,
            'include_in_browse' => $request->has('include_in_browse')
                ? $request->boolean('include_in_browse')
                : false,
            'user_group_id' => $validated['user_group_id'] ?? $author->user_group_id,
        ]);

        return $this->respondWithState(
            $request,
            $submission,
            $publication,
            'contributors',
            'Contributor updated successfully.'
        );
    }

    /**
     * Delete a contributor
     */
    public function destroyContributor(Request $request, $journal, Submission $submission, SubmissionAuthor $author)
    {
        $publication = $this->resolvePublication($request, $submission);
        $this->ensureEditable($request, $publication);
        $author->refresh();

        if (
            $author->publication_id !== $publication->id
            || ($author->submission_id !== null && $author->submission_id !== $submission->id)
        ) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Contributor does not belong to this publication version.',
                ], 404);
            }
            abort(404);
        }

        $author->delete();

        return $this->respondWithState(
            $request,
            $submission,
            $publication,
            'contributors',
            'Contributor removed.'
        );
    }

    /**
     * Reorder contributors
     */
    public function reorderContributors(Request $request, $journal, Submission $submission)
    {
        $publication = $this->resolvePublication($request, $submission);
        $this->ensureEditable($request, $publication);

        $request->validate([
            'order' => 'required|array',
            'order.*' => 'uuid',
        ]);

        $orderIds = array_values(array_unique($request->order));
        $validCount = SubmissionAuthor::where('publication_id', $publication->id)
            ->where(function ($query) use ($submission) {
                $query->where('submission_id', $submission->id)
                    ->orWhereNull('submission_id');
            })
            ->whereIn('id', $orderIds)
            ->count();

        if ($validCount !== count($orderIds)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'One or more contributors do not belong to this publication version.',
                ], 422);
            }
            abort(422, 'One or more contributors do not belong to this publication version.');
        }

        foreach ($request->order as $index => $authorId) {
            SubmissionAuthor::where('id', $authorId)
                ->where('publication_id', $publication->id)
                ->where(function ($query) use ($submission) {
                    $query->where('submission_id', $submission->id)
                        ->orWhereNull('submission_id');
                })
                ->update([
                    'sort_order' => $index,
                ]);
        }

        return $this->respondWithState(
            $request,
            $submission,
            $publication,
            'contributors',
            'Contributors order updated.'
        );
    }

    /**
     * Assign to issue / Save Issue tab metadata.
     * Supports OJS 3.x Step 1 (AssignToIssue modal -> saves issue_id without prematurely publishing,
     * chaining into Step 2 Publish Confirmation modal) as well as Issue tab metadata saves.
     */
    public function assignIssue(Request $request, $journal, Submission $submission)
    {
        $publication = $this->resolvePublication($request, $submission);
        $this->ensureEditable($request, $publication);

        $isStepOneModal = $request->boolean('only_assign_issue', false);

        $validated = $request->validate([
            'issue_id' => ($isStepOneModal ? 'required' : 'nullable') . '|uuid|exists:issues,id',
            'section_id' => 'nullable|uuid|exists:sections,id',
            'pages' => 'nullable|string|max:50',
            'date_published' => 'nullable|date',
            'url_path' => 'nullable|string|max:255',
            'cover_image' => 'nullable|image|max:10240',
        ]);

        $currentJournal = current_journal() ?? $submission->journal;
        $issue = null;

        if (!empty($validated['issue_id'])) {
            $issue = Issue::find($validated['issue_id']);
            if (!$issue || $issue->journal_id !== $currentJournal->id) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Invalid issue selected.'], 422);
                }
                return back()->with('error', 'Invalid issue selected.');
            }
        }

        if (!empty($validated['section_id'])) {
            $section = Section::find($validated['section_id']);
            if (!$section || $section->journal_id !== $currentJournal->id) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Invalid section selected.'], 422);
                }
                return back()->with('error', 'Invalid section selected.');
            }
        }

        $coverImagePath = $publication->cover_image_path;
        if ($request->hasFile('cover_image')) {
            if ($publication->cover_image_path) {
                Storage::disk('public')->delete($publication->cover_image_path);
            }
            $coverImagePath = $request->file('cover_image')->store(
                'journals/' . $currentJournal->slug . '/articles/' . $submission->id,
                'public'
            );
        }

        if ($isStepOneModal) {
            DB::transaction(function () use ($publication, $submission, $issue) {
                $publication->update([
                    'issue_id' => $issue->id,
                ]);
                $submission->syncLifecycleFromPublications();
            });

            return $this->respondWithState(
                $request,
                $submission,
                $publication,
                $request->input('active_subtab', 'issue'),
                "Assigned to {$issue->identifier}.",
                ['open_publish_modal' => true]
            );
        }

        // Standard Issue sub-tab Save
        $newIssueId = array_key_exists('issue_id', $validated) ? ($validated['issue_id'] ?: null) : $publication->issue_id;
        $newStatus = $publication->status;
        if (!$newIssueId && $newStatus === Publication::STATUS_SCHEDULED) {
            $newStatus = Publication::STATUS_QUEUED;
        }

        DB::transaction(function () use ($publication, $submission, $validated, $newIssueId, $newStatus, $coverImagePath) {
            $publication->update([
                'issue_id' => $newIssueId,
                'section_id' => $validated['section_id'] ?? $publication->section_id,
                'pages' => array_key_exists('pages', $validated) ? $validated['pages'] : $publication->pages,
                'date_published' => array_key_exists('date_published', $validated) ? $validated['date_published'] : $publication->date_published,
                'url_path' => array_key_exists('url_path', $validated) ? $validated['url_path'] : $publication->url_path,
                'cover_image_path' => $coverImagePath,
                'status' => $newStatus,
            ]);

            if (!empty($validated['section_id'])) {
                $submission->update([
                    'section_id' => $validated['section_id'],
                ]);
            }

            $submission->syncLifecycleFromPublications();
        });

        return $this->respondWithState(
            $request,
            $submission,
            $publication,
            'issue',
            'Issue details saved successfully.'
        );
    }

    /**
     * Unschedule from issue (OJS 3.x Unschedule action).
     */
    public function unschedule(Request $request, $journal, Submission $submission)
    {
        $publication = $this->resolvePublication($request, $submission);
        $clearIssue = $request->boolean('clear_issue', false);

        DB::transaction(function () use ($submission, $publication, $clearIssue) {
            $pubUpdate = [
                'status' => Publication::STATUS_QUEUED,
            ];
            if ($clearIssue) {
                $pubUpdate['issue_id'] = null;
            }
            $publication->update($pubUpdate);

            $submission->syncLifecycleFromPublications();
        });

        return $this->respondWithState(
            $request,
            $submission,
            $publication,
            $request->input('active_subtab', 'issue'),
            'Publication has been unscheduled.'
        );
    }

    /**
     * Publish or Schedule the publication (OJS 3.x Step 2 Confirmation Modal execution).
     */
    public function publish(Request $request, $journal, Submission $submission)
    {
        $publication = $this->resolvePublication($request, $submission);

        $errors = [];
        if ($submission->status === Submission::STATUS_REJECTED) {
            $errors[] = 'declinedsubmissions cannot be published.';
        }
        if (($submission->stage_id ?? 4) <= 2) {
            $errors[] = 'The submission must be in the Copyediting or Production stage before it can be published.';
        }
        if (!$publication->issue_id) {
            $errors[] = 'This must be assigned to an issue before it can be published.';
        }

        $issue = $publication->issue_id ? Issue::find($publication->issue_id) : null;
        $currentJournal = current_journal() ?? $submission->journal;
        if (!$issue || ($currentJournal && $issue->journal_id !== $currentJournal->id)) {
            $errors[] = 'A valid issue from this journal must be selected.';
        }

        if (!empty($errors)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => implode(' ', $errors),
                    'requirement_errors' => $errors,
                ], 422);
            }
            return back()->with('error', implode(' ', $errors));
        }

        $isIssuePublished = (bool) ($issue->is_published || $issue->published_at);
        $dateInPastOrToday = $publication->date_published && $publication->date_published->lte(now()->endOfDay());
        $forceImmediate = $request->boolean('immediate', false);

        $shouldPublishImmediately = $isIssuePublished || $dateInPastOrToday || $forceImmediate;

        DB::transaction(function () use ($submission, $publication, $shouldPublishImmediately, $currentJournal) {
            if ($shouldPublishImmediately) {
                $pubDate = $publication->date_published ?? now();
                $copyrightHolder = $publication->copyright_holder
                    ?: ($publication->authors()->first()?->name ?? $submission->author?->name);
                $copyrightYear = $publication->copyright_year ?: (int) now()->format('Y');

                $pubUpdate = [
                    'status' => Publication::STATUS_PUBLISHED,
                    'date_published' => $pubDate,
                    'copyright_holder' => $copyrightHolder,
                    'copyright_year' => $copyrightYear,
                ];

                // Auto-assign Article DOI upon publishing if enabled in journal DOI settings (OJS 3.x behavior)
                if (
                    empty($publication->doi)
                    && $currentJournal
                    && $currentJournal->doi_enabled
                    && in_array('articles', $currentJournal->doi_objects ?? [])
                ) {
                    $generatedDoi = \App\Services\DoiService::generateForPublication($publication, $currentJournal);
                    if ($generatedDoi) {
                        $pubUpdate['doi'] = $generatedDoi;
                        if ($currentJournal->doi_prefix && str_starts_with($generatedDoi, $currentJournal->doi_prefix . '/')) {
                            $pubUpdate['doi_suffix'] = substr($generatedDoi, strlen($currentJournal->doi_prefix) + 1);
                        }
                    }
                }

                $publication->update($pubUpdate);

                $latestPublishedId = $submission->publications()
                    ->where('status', Publication::STATUS_PUBLISHED)
                    ->orderByDesc('version')
                    ->value('id');

                $submission->syncLifecycleFromPublications(
                    $latestPublishedId === $publication->id ? $pubDate : null
                );

                SubmissionLog::log(
                    submission: $submission,
                    eventType: SubmissionLog::EVENT_PUBLISHED,
                    title: 'Publication Published',
                    description: "Version {$publication->version} was published.",
                    stage: SubmissionLog::STAGE_MAP[$submission->stage_id ?? 4] ?? 'production'
                );
            } else {
                $publication->update([
                    'status' => Publication::STATUS_SCHEDULED,
                ]);

                $submission->syncLifecycleFromPublications();
            }
        });

        $message = $shouldPublishImmediately
            ? 'Publication is now live!'
            : "Scheduled for publication in {$issue->identifier}.";

        return $this->respondWithState(
            $request,
            $submission,
            $publication,
            $request->input('active_subtab', 'title'),
            $message
        );
    }

    /**
     * Unpublish the publication (OJS 3.x Unpublish action).
     */
    public function unpublish(Request $request, $journal, Submission $submission)
    {
        $publication = $this->resolvePublication($request, $submission);

        DB::transaction(function () use ($submission, $publication) {
            $publication->update([
                'status' => Publication::STATUS_QUEUED,
            ]);

            $submission->syncLifecycleFromPublications();

            SubmissionLog::log(
                submission: $submission,
                eventType: SubmissionLog::EVENT_UNPUBLISHED,
                title: 'Publication Unpublished',
                description: "Version {$publication->version} was unpublished.",
                stage: SubmissionLog::STAGE_MAP[$submission->stage_id ?? 4] ?? 'production'
            );
        });

        return $this->respondWithState(
            $request,
            $submission,
            $publication,
            $request->input('active_subtab', 'title'),
            'Publication has been unpublished.'
        );
    }

    /**
     * Get sections for dropdown
     */
    public function getSections($journal, Submission $submission)
    {
        $journalModel = current_journal() ?? $submission->journal;
        $sections = Section::where('journal_id', $journalModel->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'abbreviation']);
        return response()->json($sections);
    }

    /**
     * Assign DOI to publication
     */
    public function assignDoi(Request $request, $journal, Submission $submission)
    {
        $publication = $this->resolvePublication($request, $submission);
        $this->ensureEditable($request, $publication);

        $journalModel = current_journal() ?? $submission->journal;

        if (!$journalModel->doi_enabled) {
            return response()->json([
                'success' => false,
                'message' => 'DOI assignment is not enabled for this journal.'
            ], 400);
        }

        if (empty($journalModel->doi_prefix)) {
            return response()->json([
                'success' => false,
                'message' => 'DOI prefix is not configured. Please configure DOI settings first.'
            ], 400);
        }

        if (!empty($publication->doi)) {
            return response()->json([
                'success' => false,
                'message' => 'DOI is already assigned to this publication.'
            ], 400);
        }

        try {
            $doi = DoiService::generateForPublication($publication, $journalModel);

            if (!$doi) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to generate DOI. Please check DOI settings.'
                ], 400);
            }

            $duplicate = Publication::withTrashed()
                ->where('doi', $doi)
                ->where('id', '!=', $publication->id)
                ->exists();

            if ($duplicate) {
                $message = "The DOI '{$doi}' is already assigned to another publication. Please use a unique DOI suffix.";
                return response()->json([
                    'success' => false,
                    'message' => $message,
                    'errors' => [
                        'doi_suffix' => [$message],
                    ],
                ], 422);
            }

            $publication->update([
                'doi' => $doi,
                'doi_suffix' => !empty($publication->doi_suffix)
                    ? $publication->doi_suffix
                    : Str::afterLast($doi, '/'),
            ]);
            return response()->json([
                'success' => true,
                'doi' => $doi,
                'doi_suffix' => $publication->doi_suffix,
                'message' => 'DOI assigned successfully.'
            ]);
        } catch (QueryException $e) {
            return response()->json([
                'success' => false,
                'message' => 'The DOI is already assigned to another publication. Please use a unique DOI suffix.',
                'errors' => [
                    'doi_suffix' => ['The DOI is already assigned to another publication.'],
                ],
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error generating DOI: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Clear DOI from publication
     */
    public function clearDoi(Request $request, $journal, Submission $submission)
    {
        $publication = $this->resolvePublication($request, $submission);
        $this->ensureEditable($request, $publication);

        if (empty($publication->doi)) {
            return response()->json([
                'success' => false,
                'message' => 'No DOI is assigned to this publication.'
            ], 400);
        }
        $publication->update([
            'doi' => null,
            'doi_suffix' => null,
            'doi_status' => 'not_deposited',
            'crossref_batch_id' => null,
        ]);
        return response()->json([
            'success' => true,
            'message' => 'DOI cleared successfully.'
        ]);
    }

    /**
     * Update DOI suffix (for manual suffix mode)
     */
    public function updateDoiSuffix(Request $request, $journal, Submission $submission)
    {
        $publication = $this->resolvePublication($request, $submission);
        $this->ensureEditable($request, $publication);

        $validated = $request->validate([
            'doi_suffix' => 'nullable|string|max:255|regex:/^[a-zA-Z0-9._-]+$/',
        ]);

        if (!empty($publication->doi)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot change suffix after DOI has been assigned.',
                ], 422);
            }
            return back()->with('error', 'Cannot change suffix after DOI has been assigned.');
        }

        $suffix = !empty($validated['doi_suffix']) ? $validated['doi_suffix'] : null;
        $journalModel = current_journal() ?? $submission->journal;

        if ($suffix !== null && $journalModel?->doi_prefix) {
            $candidateDoi = "{$journalModel->doi_prefix}/{$suffix}";
            $duplicate = Publication::withTrashed()
                ->where('doi', $candidateDoi)
                ->where('id', '!=', $publication->id)
                ->exists();

            if ($duplicate) {
                $message = "The DOI '{$candidateDoi}' is already assigned to another publication.";
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                        'errors' => [
                            'doi_suffix' => [$message],
                        ],
                    ], 422);
                }
                return back()->withErrors(['doi_suffix' => $message])->withInput();
            }
        }

        $publication->update([
            'doi_suffix' => $suffix,
        ]);

        return $this->respondWithState(
            $request,
            $submission,
            $publication,
            'identifiers',
            'DOI suffix saved successfully.'
        );
    }

    /**
     * Delete publication cover image.
     */
    public function deleteCoverImage(Request $request, $journal, Submission $submission)
    {
        $publication = $this->resolvePublication($request, $submission);
        $this->ensureEditable($request, $publication);

        if ($publication->cover_image_path) {
            Storage::disk('public')->delete($publication->cover_image_path);
            $publication->cover_image_path = null;
            $publication->save();
        }

        return response()->json(['success' => true, 'message' => 'Cover image removed.']);
    }
}
