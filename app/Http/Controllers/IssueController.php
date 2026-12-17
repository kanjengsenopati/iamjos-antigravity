<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionLog;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class IssueController extends Controller
{
    /**
     * Get the current journal from context.
     */
    protected function getJournal(): Journal
    {
        $journal = current_journal();

        if (!$journal) {
            abort(404, 'Journal context not found.');
        }

        return $journal;
    }

    /**
     * Display a listing of issues for editors.
     */
    public function index(Request $request): View
    {
        $journal = $this->getJournal();

        // Get all issues with counts for this journal
        $allIssues = Issue::where('journal_id', $journal->id)
            ->withCount('submissions')
            ->latest()
            ->get();

        // Stats
        $totalIssues = $allIssues->count();
        $publishedCount = $allIssues->where('is_published', true)->count();
        $upcomingCount = $allIssues->where('is_published', false)->count();
        $totalArticles = Submission::where('journal_id', $journal->id)
            ->whereNotNull('issue_id')
            ->count();

        // Separate into future (unpublished) and back (published) issues
        $futureIssues = $allIssues->where('is_published', false);

        // Available years for Back Issues filter
        $availableYears = Issue::where('journal_id', $journal->id)
            ->where('is_published', true)
            ->distinct()
            ->pluck('year')
            ->filter()
            ->sortDesc()
            ->values();

        $selectedYear = $request->query('year');

        // Back Issues (Published, paginated)
        $backIssuesQuery = Issue::where('journal_id', $journal->id)
            ->where('is_published', true);

        if (!empty($selectedYear)) {
            $backIssuesQuery->where('year', $selectedYear);
        }

        $backIssues = $backIssuesQuery
            ->orderBy('year', 'desc')
            ->orderBy('volume', 'desc')
            ->orderBy('number', 'desc')
            ->orderBy('created_at', 'desc')
            ->withCount('submissions')
            ->paginate(12)
            ->withQueryString();

        $currentIssue = $journal->currentIssue;

        return view('editor.issues.index', compact(
            'futureIssues',
            'backIssues',
            'journal',
            'totalIssues',
            'publishedCount',
            'upcomingCount',
            'totalArticles',
            'availableYears',
            'selectedYear',
            'currentIssue'
        ));
    }

    /**
     * Show the form for creating a new issue.
     */
    public function create(): View
    {
        $journal = $this->getJournal();

        // Get next suggested volume/number
        $latestIssue = Issue::where('journal_id', $journal->id)
            ->latest()
            ->first();

        $suggestedVolume = $latestIssue ? $latestIssue->volume : 1;
        $suggestedNumber = $latestIssue ? $latestIssue->number + 1 : 1;
        $suggestedYear = now()->year;

        // Reset number if year changed
        if ($latestIssue && $latestIssue->year < $suggestedYear) {
            $suggestedVolume++;
            $suggestedNumber = 1;
        }

        return view('editor.issues.create', compact(
            'journal',
            'suggestedVolume',
            'suggestedNumber',
            'suggestedYear'
        ));
    }

    /**
     * Store a newly created issue.
     */
    public function store(Request $request): RedirectResponse
    {
        $journal = $this->getJournal();

        $validated = $request->validate([
            'volume' => 'required|integer|min:1',
            'number' => 'required|integer|min:1',
            'year' => 'required|integer|min:2000|max:2100',
            'title' => 'nullable|string|max:255',
            'show_volume' => 'nullable|boolean',
            'show_number' => 'nullable|boolean',
            'show_year' => 'nullable|boolean',
            'show_title' => 'nullable|boolean',
            'description' => 'nullable|string',
            'url_path' => ['nullable', 'string', 'alpha_dash', \Illuminate\Validation\Rule::unique('issues', 'url_path')->where('journal_id', $journal->id)],
            'doi_suffix' => 'nullable|string|max:255|regex:/^[a-zA-Z0-9._-]+$/',
            'cover' => 'nullable|image|max:2048', // 2MB max
        ]);

        // Check for duplicate (including soft-deleted) to prevent DOI unique constraint violations
        $exists = Issue::withTrashed()
            ->where('journal_id', $journal->id)
            ->where('volume', $validated['volume'])
            ->where('number', $validated['number'])
            ->where('year', $validated['year'])
            ->exists();

        if ($exists) {
            return back()->withInput()
                ->with('error', "Pembuatan gagal: Terbitan dengan Volume {$validated['volume']}, Nomor {$validated['number']}, dan Tahun {$validated['year']} sudah pernah dibuat di database (aktif maupun terhapus). Silakan gunakan kombinasi Volume dan Nomor yang berbeda.");
        }

        $issueData = [
            'journal_id' => $journal->id,
            'volume' => $validated['volume'],
            'number' => $validated['number'],
            'year' => $validated['year'],
            'title' => $validated['title'] ?? null,
            'show_volume' => $request->boolean('show_volume', true),
            'show_number' => $request->boolean('show_number', true),
            'show_year' => $request->boolean('show_year', true),
            'show_title' => $request->boolean('show_title', false),
            'description' => $validated['description'] ?? null,
            'url_path' => $validated['url_path'] ?? null,
            'doi_suffix' => $validated['doi_suffix'] ?? null,
            'is_published' => false,
        ];

        $issue = Issue::create($issueData);

        // Upload cover
        if ($request->hasFile('cover')) {
            $path = $request->file('cover')->store("issues/{$issue->id}", 'public');
            $issue->update(['cover_path' => $path]);
        }
        // Refresh to get auto-generated seq_id for route model binding
        $issue->refresh();

        return redirect()->route('journal.issues.show', ['journal' => $journal->slug, 'issue' => $issue])
            ->with('success', 'Issue created successfully.');
    }

    /**
     * Display the specified issue with management options.
     */
    public function show(string $journalSlug, Issue $issue): View
    {
        $journal = $this->getJournal();

        // Ensure issue belongs to this journal
        if ($issue->journal_id !== $journal->id) {
            abort(404);
        }

        $issue->load([
            'submissions' => function ($query) {
                $query->with(['authors', 'section', 'currentPublication']);
            },
            'issueGalleys' => function ($query) {
                $query->orderBy('sort_order');
            }
        ]);

        // Sort submissions by section sort_order, submission sort_order, then created_at
        $submissions = $issue->submissions->sort(function ($a, $b) {
            $secA = $a->section?->sort_order ?? 0;
            $secB = $b->section?->sort_order ?? 0;
            if ($secA !== $secB) {
                return $secA <=> $secB;
            }
            $sortA = $a->sort_order ?? 0;
            $sortB = $b->sort_order ?? 0;
            if ($sortA !== $sortB) {
                return $sortA <=> $sortB;
            }
            $timeA = $a->created_at?->timestamp ?? 0;
            $timeB = $b->created_at?->timestamp ?? 0;
            return $timeA <=> $timeB;
        });

        // Group articles by section for table of contents
        $articlesBySection = $submissions->groupBy(
            fn($article) => $article->section?->name ?? 'Uncategorized'
        );

        // Get available submissions (accepted but not assigned to any issue) for this journal
        $availableSubmissions = Submission::where('journal_id', $journal->id)
            ->where('status', Submission::STATUS_ACCEPTED)
            ->whereNull('issue_id')
            ->with(['authors', 'section'])
            ->orderBy('accepted_at', 'desc')
            ->get();

        return view('editor.issues.show', compact('issue', 'articlesBySection', 'availableSubmissions', 'journal'));
    }

    /**
     * Update the specified issue.
     */
    public function update(Request $request, string $journalSlug, Issue $issue): RedirectResponse
    {
        $journal = $this->getJournal();

        // Ensure issue belongs to this journal
        if ($issue->journal_id !== $journal->id) {
            abort(404);
        }

        $validated = $request->validate([
            'volume' => 'required|integer|min:1',
            'number' => 'required|integer|min:1',
            'year' => 'required|integer|min:2000|max:2100',
            'title' => 'nullable|string|max:255',
            'show_volume' => 'nullable|boolean',
            'show_number' => 'nullable|boolean',
            'show_year' => 'nullable|boolean',
            'show_title' => 'nullable|boolean',
            'description' => 'nullable|string',
            'url_path' => ['nullable', 'string', 'alpha_dash', \Illuminate\Validation\Rule::unique('issues', 'url_path')->ignore($issue->id)->where('journal_id', $journal->id)],
            'cover' => 'nullable|image|max:2048',
        ]);

        // Check for duplicate (including soft-deleted) to prevent DOI unique constraint violations
        $exists = Issue::withTrashed()
            ->where('journal_id', $journal->id)
            ->where('volume', $validated['volume'])
            ->where('number', $validated['number'])
            ->where('year', $validated['year'])
            ->where('id', '!=', $issue->id)
            ->exists();

        if ($exists) {
            return back()->withInput()
                ->with('error', "Pembaruan gagal: Terbitan dengan Volume {$validated['volume']}, Nomor {$validated['number']}, dan Tahun {$validated['year']} sudah pernah dibuat di database. Silakan gunakan kombinasi Volume dan Nomor yang berbeda.");
        }

        $issueData = [
            'volume' => $validated['volume'],
            'number' => $validated['number'],
            'year' => $validated['year'],
            'title' => $validated['title'] ?? null,
            'show_volume' => $request->boolean('show_volume', true),
            'show_number' => $request->boolean('show_number', true),
            'show_year' => $request->boolean('show_year', true),
            'show_title' => $request->boolean('show_title', false),
            'description' => $validated['description'] ?? null,
            'url_path' => $validated['url_path'] ?? null,
        ];

        $issue->update($issueData);

        // Upload new cover
        if ($request->hasFile('cover')) {
            // Delete old cover
            if ($issue->cover_path) {
                Storage::disk('public')->delete($issue->cover_path);
            }

            $path = $request->file('cover')->store("issues/{$issue->id}", 'public');
            $issue->update(['cover_path' => $path]);
        }

        $activeTab = $request->input('active_tab', 'data');

        return redirect()->route('journal.issues.show', ['journal' => $journal->slug, 'issue' => $issue])
            ->with('success', 'Issue updated successfully.')
            ->with('activeTab', $activeTab);
    }

    /**
     * Assign a DOI to the issue.
     */
    public function assignDoi(Request $request, string $journalSlug, Issue $issue): RedirectResponse
    {
        $journal = $this->getJournal();
        if ($issue->journal_id !== $journal->id) abort(404);

        if (!$journal->doi_enabled || !$journal->doi_prefix || !in_array('issues', $journal->doi_objects ?? [])) {
            return back()->with('error', 'DOI for issues is not enabled or DOI prefix is not configured for this journal.')->with('activeTab', 'identifiers');
        }

        if (!empty($issue->doi_suffix)) {
            $suffix = trim($issue->doi_suffix);
            $doi = "{$journal->doi_prefix}/{$suffix}";
        } else {
            $doi = \App\Services\DoiService::generateForIssue($issue, $journal);
            if (!$doi) {
                return back()->with('error', 'Unable to generate DOI for this issue.')->with('activeTab', 'identifiers');
            }
            $prefix = $journal->doi_prefix . '/';
            $suffix = str_starts_with($doi, $prefix) ? substr($doi, strlen($prefix)) : null;
        }

        try {
            $issue->update([
                'doi' => $doi,
                'doi_suffix' => $suffix,
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->getCode() === '23505' || str_contains($e->getMessage(), 'issues_doi_unique') || str_contains($e->getMessage(), 'UNIQUE constraint failed')) {
                return back()->with('error', 'This DOI is already assigned to another issue. Please use a unique DOI suffix.')->with('activeTab', 'identifiers');
            }
            throw $e;
        }

        return back()->with('success', 'DOI assigned successfully.')->with('activeTab', 'identifiers');
    }

    /**
     * Clear the assigned DOI for the issue.
     */
    public function clearDoi(Request $request, string $journalSlug, Issue $issue): RedirectResponse
    {
        $journal = $this->getJournal();
        if ($issue->journal_id !== $journal->id) abort(404);

        $issue->update([
            'doi' => null,
            'doi_suffix' => null,
            'doi_status' => null,
            'crossref_batch_id' => null,
        ]);

        return back()->with('success', 'DOI cleared successfully.')->with('activeTab', 'identifiers');
    }

    /**
     * Publish the issue and all its articles.
     * Returns JSON for AJAX requests (modal fetch), or redirect for standard POST.
     */
    public function publish(Request $request, string $journalSlug, Issue $issue): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        try {
            $journal = $this->getJournal();

            // Ensure issue belongs to this journal
            if ($issue->journal_id !== $journal->id) {
                abort(404);
            }

            $updateData = [
                'is_published' => true,
                'published_at' => now(),
            ];

            // Auto-assign DOI if not present but prefix is configured
            if (!$issue->doi && $journal->doi_prefix) {
                // Use DoiService which has collision handling built-in
                $generatedDoi = \App\Services\DoiService::generateForIssue($issue, $journal);
                if ($generatedDoi) {
                    $updateData['doi'] = $generatedDoi;
                    $prefix = $journal->doi_prefix;
                    if ($prefix && str_starts_with($generatedDoi, $prefix . '/')) {
                        $updateData['doi_suffix'] = substr($generatedDoi, strlen($prefix) + 1);
                    }
                }
            }

            try {
                $issue->update($updateData);
            } catch (\Illuminate\Database\QueryException $e) {
                if ($e->getCode() === '23505' && str_contains($e->getMessage(), 'issues_doi_unique')) {
                    $msg = 'Gagal mempublikasikan: Suffix DOI untuk terbitan ini sudah pernah digunakan oleh terbitan lain. Silakan ubah Suffix DOI secara manual di menu Edit Issue agar unik.';
                    if ($request->expectsJson()) {
                        return response()->json(['success' => false, 'message' => $msg], 400);
                    }
                    return back()->with('error', $msg);
                }
                throw $e;
            }

            // OJS-style Crossref Auto-Deposit for Published Issue
            if (
                !empty($issue->doi)
                && !in_array($issue->doi_status, ['submitted', 'active', 'marked'])
                && $journal->getSetting('crossref_automatic_deposit')
                && (!\App\Http\Middleware\StagingEnvironmentShield::isStaging() || env('STAGING_ALLOW_CROSSREF_DEPOSIT', false))
            ) {
                \App\Jobs\DepositCrossrefJob::dispatch([$issue->id], $journal, 'issue');
            }

            // Publish only scheduled publications in this issue (OJS 3.x standard:
            // never auto-publish unscheduled queued draft versions such as v2 drafts).
            $now = now();
            $scheduledPublications = \App\Models\Publication::where('issue_id', $issue->id)
                ->where('status', \App\Models\Publication::STATUS_SCHEDULED)
                ->get();

            $publishedSubmissionIds = [];
            foreach ($scheduledPublications as $pub) {
                $statusChanged = ($pub->status !== \App\Models\Publication::STATUS_PUBLISHED);
                $pubUpdate = [
                    'status' => \App\Models\Publication::STATUS_PUBLISHED,
                    'date_published' => $pub->date_published ?? $now,
                ];

                // Auto-assign Article DOI on publish if journal has article DOIs enabled
                if (empty($pub->doi) && $journal->doi_enabled && in_array('articles', $journal->doi_objects ?? [])) {
                    $generatedPubDoi = \App\Services\DoiService::generateForPublication($pub, $journal);
                    if ($generatedPubDoi) {
                        $pubUpdate['doi'] = $generatedPubDoi;
                        if ($journal->doi_prefix && str_starts_with($generatedPubDoi, $journal->doi_prefix . '/')) {
                            $pubUpdate['doi_suffix'] = substr($generatedPubDoi, strlen($journal->doi_prefix) + 1);
                        }
                    }
                }

                $pub->update($pubUpdate);
                $publishedSubmissionIds[] = $pub->submission_id;

                if (!$statusChanged && !empty(trim($pub->references ?? ''))) {
                    \App\Jobs\ProcessCitationsJob::dispatch($pub->id);
                }
            }
            $publishedSubmissionIds = array_values(array_unique($publishedSubmissionIds));

            // Sync submissions that had a scheduled publication published in this issue,
            // were already scheduled on this issue, or are legacy accepted submissions without publications.
            $publishedSubmissions = Submission::where(function ($query) use ($issue, $publishedSubmissionIds) {
                if (!empty($publishedSubmissionIds)) {
                    $query->whereIn('id', $publishedSubmissionIds)
                        ->orWhere(function ($legacyQuery) use ($issue) {
                            $legacyQuery->where('issue_id', $issue->id)
                                ->where(function ($q) {
                                    $q->where('status', Submission::STATUS_SCHEDULED)
                                        ->orWhere(function ($acceptedQuery) {
                                            $acceptedQuery->where('status', Submission::STATUS_ACCEPTED)
                                                ->doesntHave('publications');
                                        });
                                });
                        });
                } else {
                    $query->where('issue_id', $issue->id)
                        ->where(function ($q) {
                            $q->where('status', Submission::STATUS_SCHEDULED)
                                ->orWhere(function ($acceptedQuery) {
                                    $acceptedQuery->where('status', Submission::STATUS_ACCEPTED)
                                        ->doesntHave('publications');
                                });
                        });
                }
            })->get();

            foreach ($publishedSubmissions as $sub) {
                if ($sub->publications()->exists()) {
                    $sub->syncLifecycleFromPublications($now);
                } else {
                    $sub->update([
                        'status' => Submission::STATUS_PUBLISHED,
                        'published_at' => $sub->published_at ?? $now,
                    ]);
                }

                SubmissionLog::log(
                    submission: $sub,
                    eventType: SubmissionLog::EVENT_PUBLISHED,
                    title: 'Article Published',
                    description: "Published via issue publication ({$issue->identifier}).",
                    stage: $sub->stage
                );
            }

            // Send email to all authors in THIS issue if requested
            if ($request->boolean('send_email')) {
                $authorEmails = collect();

                $publishedSubmissions->loadMissing(['authors', 'currentPublication.authors', 'author']);

                foreach ($publishedSubmissions as $sub) {
                    // 2a. Authors from submission_authors
                    if ($sub->authors) {
                        foreach ($sub->authors as $author) {
                            $email = strtolower(trim((string)$author->email));
                            if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                                $authorName = $author->name ?? trim("{$author->given_name} {$author->family_name}");
                                $authorEmails->push([
                                    'name' => $authorName ?: 'Author',
                                    'email' => $email
                                ]);
                            }
                        }
                    }

                    // 2b. Authors from publication_authors
                    if ($sub->currentPublication && $sub->currentPublication->authors) {
                        foreach ($sub->currentPublication->authors as $pubAuthor) {
                            $email = strtolower(trim((string)$pubAuthor->email));
                            if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                                $authorName = $pubAuthor->name ?? trim("{$pubAuthor->given_name} {$pubAuthor->family_name}");
                                $authorEmails->push([
                                    'name' => $authorName ?: 'Author',
                                    'email' => $email
                                ]);
                            }
                        }
                    }

                    // 2c. Submitter / Primary User Account
                    if ($sub->author && !empty($sub->author->email)) {
                        $email = strtolower(trim((string)$sub->author->email));
                        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                            $authorEmails->push([
                                'name' => $sub->author->name ?: 'Author',
                                'email' => $email
                            ]);
                        }
                    }
                }

                $uniqueAuthors = $authorEmails->unique('email');
                $issueTitle = $issue->title ?: "Volume {$issue->volume} Issue {$issue->number}";

                foreach ($uniqueAuthors as $auth) {
                    \App\Jobs\SendIssuePublishedEmailJob::dispatch(
                        recipientEmail: $auth['email'],
                        recipientName: $auth['name'],
                        issueTitle: $issueTitle,
                        journalName: $journal->name
                    );
                }
            }

            $successMessage = 'Issue published successfully. ' . $publishedSubmissions->count() . ' article(s) are now live.';

            // Return JSON for AJAX requests (from modal fetch)
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $successMessage,
                    'redirect' => route('journal.issues.show', ['journal' => $journal->slug, 'issue' => $issue]),
                ]);
            }

            return back()->with('success', $successMessage);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Issue Publish Error: ' . $e->getMessage(), ['exception' => $e]);

            $errorMessage = 'Terjadi kesalahan saat mempublikasikan terbitan. Mohon coba lagi atau hubungi administrator.';

            // Return JSON for AJAX requests (from modal fetch)
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                ], 500);
            }

            return back()->with('error', $errorMessage . ' (Error: ' . $e->getMessage() . ')');
        }
    }

    /**
     * Unpublish the issue.
     */
    public function unpublish(string $journalSlug, Issue $issue): RedirectResponse
    {
        $journal = $this->getJournal();

        // Ensure issue belongs to this journal
        if ($issue->journal_id !== $journal->id) {
            abort(404);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($issue) {
            $issue->update([
                'is_published' => false,
                'published_at' => null,
            ]);

            $affectedSubmissionIds = \App\Models\Publication::where('issue_id', $issue->id)
                ->where('status', \App\Models\Publication::STATUS_PUBLISHED)
                ->pluck('submission_id')
                ->unique()
                ->values()
                ->all();

            \App\Models\Publication::where('issue_id', $issue->id)
                ->where('status', \App\Models\Publication::STATUS_PUBLISHED)
                ->update([
                    'status' => \App\Models\Publication::STATUS_SCHEDULED,
                ]);

            $submissions = Submission::where(function ($query) use ($issue, $affectedSubmissionIds) {
                if (!empty($affectedSubmissionIds)) {
                    $query->whereIn('id', $affectedSubmissionIds)
                        ->orWhere(function ($legacyQuery) use ($issue) {
                            $legacyQuery->where('issue_id', $issue->id)
                                ->where('status', Submission::STATUS_PUBLISHED);
                        });
                } else {
                    $query->where('issue_id', $issue->id)
                        ->where('status', Submission::STATUS_PUBLISHED);
                }
            })->get();

            foreach ($submissions as $sub) {
                if ($sub->publications()->exists()) {
                    $sub->syncLifecycleFromPublications();
                } else {
                    $sub->update([
                        'status' => Submission::STATUS_SCHEDULED,
                        'published_at' => null,
                    ]);
                }

                SubmissionLog::log(
                    submission: $sub,
                    eventType: SubmissionLog::EVENT_UNPUBLISHED,
                    title: 'Article Unpublished',
                    description: "Unpublished due to issue unpublish ({$issue->identifier}).",
                    stage: $sub->stage
                );
            }
        });

        return back()->with('success', 'Issue unpublished. Articles have been reverted to scheduled status.');
    }

    /**
     * Add articles to the issue.
     * Returns JSON for AJAX requests (modal fetch), or redirect for standard POST.
     */
    public function addArticles(Request $request, string $journalSlug, Issue $issue): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $journal = $this->getJournal();

        // Ensure issue belongs to this journal
        if ($issue->journal_id !== $journal->id) {
            abort(404);
        }

        $validated = $request->validate([
            'submission_ids' => 'required|array|min:1',
            'submission_ids.*' => 'string|uuid',
        ]);

        $addedCount = 0;
        $maxSortOrder = Submission::where('issue_id', $issue->id)->max('sort_order') ?? 0;

        foreach ($validated['submission_ids'] as $submissionId) {
            $submission = Submission::where('id', $submissionId)
                ->where('journal_id', $journal->id)
                ->where('status', Submission::STATUS_ACCEPTED)
                ->whereNull('issue_id')
                ->first();

            if ($submission) {
                $maxSortOrder++;
                $submission->update([
                    'issue_id' => $issue->id,
                    'sort_order' => $maxSortOrder,
                ]);
                $addedCount++;
            }
        }

        $successMessage = "{$addedCount} article(s) added to the issue.";

        // Return JSON for AJAX requests (from modal fetch)
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMessage,
                'redirect' => route('journal.issues.show', ['journal' => $journal->slug, 'issue' => $issue]),
            ]);
        }

        return back()->with('success', $successMessage);
    }

    /**
     * Remove an article from the issue.
     */
    public function removeArticle(string $journalSlug, Issue $issue, Submission $submission): RedirectResponse
    {
        $journal = $this->getJournal();

        // Ensure issue belongs to this journal
        if ($issue->journal_id !== $journal->id) {
            abort(404);
        }

        if ($submission->issue_id !== $issue->id) {
            return back()->with('error', 'This article does not belong to this issue.');
        }

        $submission->update([
            'issue_id' => null,
            'status' => Submission::STATUS_ACCEPTED, // Revert to accepted if it was published
            'published_at' => null,
            'sort_order' => 0,
        ]);

        return back()->with('success', 'Article removed from the issue.');
    }

    /**
     * Reorder articles in the issue.
     */
    public function reorderArticles(Request $request, string $journalSlug, Issue $issue): RedirectResponse
    {
        $journal = $this->getJournal();

        // Ensure issue belongs to this journal
        if ($issue->journal_id !== $journal->id) {
            abort(404);
        }

        $validated = $request->validate([
            'order' => 'required|array',
            'order.*' => 'string|uuid',
        ]);

        foreach ($validated['order'] as $index => $submissionId) {
            Submission::where('id', $submissionId)
                ->where('issue_id', $issue->id)
                ->update(['sort_order' => $index + 1]);
        }

        return back()->with('success', 'Urutan artikel berhasil diperbarui.');
    }

    /**
     * Remove the specified issue.
     */
    public function destroy(string $journalSlug, Issue $issue): RedirectResponse
    {
        $journal = $this->getJournal();

        // Ensure issue belongs to this journal
        if ($issue->journal_id !== $journal->id) {
            abort(404);
        }

        if ($issue->submissions()->exists()) {
            return back()->with('error', 'Cannot delete issue with assigned submissions. Remove all articles first.');
        }

        // Delete cover
        if ($issue->cover_path) {
            Storage::disk('public')->delete($issue->cover_path);
        }

        $issue->delete();

        return redirect()->route('journal.issues.index', ['journal' => $journal->slug])
            ->with('success', 'Issue deleted successfully.');
    }

    /**
     * Upload an Issue Galley.
     */
    public function uploadGalley(Request $request, string $journalSlug, Issue $issue): RedirectResponse
    {
        $journal = $this->getJournal();
        if ($issue->journal_id !== $journal->id) abort(404);

        $request->validate([
            'label' => 'required|string|max:255',
            'file' => 'required|file|max:10240', // max 10MB
            'locale' => 'nullable|string|max:10',
        ]);

        $file = $request->file('file');
        $path = $file->store("journals/{$journal->id}/issues/{$issue->id}/galleys", 'public');

        $issue->issueGalleys()->create([
            'journal_id' => $journal->id,
            'label' => $request->label,
            'locale' => $request->locale,
            'file_path' => $path,
            'file_type' => $file->getClientMimeType(),
            'original_file_name' => $file->getClientOriginalName(),
        ]);

        return back()->with('success', 'Issue galley uploaded successfully.')->with('activeTab', 'galleys');
    }

    /**
     * Update an Issue Galley label.
     */
    public function updateGalley(Request $request, string $journalSlug, Issue $issue, \App\Models\IssueGalley $galley): RedirectResponse
    {
        $journal = $this->getJournal();
        if ($issue->journal_id !== $journal->id || $galley->issue_id !== $issue->id) abort(404);

        $request->validate([
            'label' => 'required|string|max:255',
        ]);

        $galley->update([
            'label' => $request->label,
        ]);

        return back()->with('success', 'Issue galley label updated successfully.')->with('activeTab', 'galleys');
    }

    /**
     * Delete an Issue Galley.
     */
    public function deleteGalley(string $journalSlug, Issue $issue, \App\Models\IssueGalley $galley): RedirectResponse
    {
        $journal = $this->getJournal();
        if ($issue->journal_id !== $journal->id || $galley->issue_id !== $issue->id) abort(404);

        if ($galley->file_path) {
            Storage::disk('public')->delete($galley->file_path);
        }
        $galley->delete();

        return back()->with('success', 'Issue galley deleted successfully.')->with('activeTab', 'galleys');
    }

    /**
     * Set a published issue as the Current Issue for the journal.
     */
    public function setCurrent(Request $request, string $journalSlug, Issue $issue): RedirectResponse
    {
        $journal = $this->getJournal();
        if ($issue->journal_id !== $journal->id) abort(404);
        if (!$issue->is_published) {
            return redirect()->route('journal.issues.index', [
                'journal' => $journal->slug,
                'tab' => 'back',
            ])->with('error', 'Only published issues can be set as current issue.');
        }

        // Calculate a timestamp guaranteed to be strictly greater than any other issue's published_at
        $maxPublishedAt = Issue::where('journal_id', $journal->id)
            ->where('id', '!=', $issue->id)
            ->max('published_at');

        $now = now();
        if ($maxPublishedAt) {
            $parsedMax = \Carbon\Carbon::parse($maxPublishedAt);
            $newPublishedAt = $parsedMax->greaterThanOrEqualTo($now) ? $parsedMax->copy()->addSecond() : $now;
        } else {
            $newPublishedAt = $now;
        }

        $issue->update(['published_at' => $newPublishedAt]);

        $queryParams = [
            'journal' => $journal->slug,
            'tab' => 'back',
        ];
        if ($request->filled('year')) {
            $queryParams['year'] = $request->query('year');
        }

        return redirect()->route('journal.issues.index', $queryParams)
            ->with('success', "Issue {$issue->identifier} is now designated as the Current Issue.");
    }
}
