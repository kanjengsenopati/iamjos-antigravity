<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Section;
use Illuminate\View\View;
use App\Models\Discussion;
use App\Models\Submission;

use Illuminate\Http\Request;
use App\Models\EmailTemplate;
use App\Models\SubmissionLog;
use App\Models\SubmissionFile;
use App\Models\SubmissionAuthor;
use App\Models\DiscussionMessage;
use Illuminate\Support\Facades\DB;
use App\Models\SubmissionChecklist;
use Illuminate\Support\Facades\Log;
use App\Models\DiscussionParticipant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use App\Jobs\SendSubmissionNotifications;
use App\Models\Role;
use App\Models\JournalUserRole;

class SubmissionController extends Controller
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
     * Display a listing of submissions for current journal.
     * Role-based filtering: Authors see only their own, Editors see all with OJS 3.3 filters.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $journal = $this->getJournal();
        $filter = $request->get('filter', 'queue');

        // Determine if user has editor+ privileges (Journal Manager or Editor)
        $isEditor = $user->hasJournalPermission([1, 2], $journal->id);

        // Base query - restrict by journal, eager load relationships
        // Include discussions & reviewAssignments for OJS-style list (discussion count, reviewer X/Y)
        $query = Submission::where('journal_id', $journal->id)
            ->with([
                'journal',
                'section',
                'issue',
                'editorialAssignments.user',
                'authors',
                'discussions',        // For discussion count badge
                'reviewAssignments',  // For reviewer progress (X/Y)
            ])
            ->withCount('galleys');

        if (!$isEditor) {
            // === AUTHOR VIEW ===
            // Authors can ONLY see their own submissions
            $query->where('user_id', $user->id);

            if ($filter === 'archives') {
                $query->whereIn('status', [Submission::STATUS_PUBLISHED, Submission::STATUS_REJECTED]);
            } else {
                // Default: Active submissions (My Queue for authors)
                $query->whereNotIn('status', [Submission::STATUS_PUBLISHED, Submission::STATUS_REJECTED]);
            }
        } else {
            // === EDITOR+ VIEW ===
            switch ($filter) {
                case 'queue':
                    // My Queue: Submissions assigned to this editor
                    $query->whereHas('editorialAssignments', function ($q) use ($user) {
                        $q->where('user_id', $user->id)->where('is_active', true);
                    })->whereNotIn('status', [Submission::STATUS_PUBLISHED, Submission::STATUS_REJECTED]);
                    break;

                case 'unassigned':
                    // Unassigned: Active submissions with no active editor assigned
                    $query->whereNotIn('status', [Submission::STATUS_PUBLISHED, Submission::STATUS_REJECTED])
                        ->whereDoesntHave('editorialAssignments', function ($q) {
                            $q->where('is_active', true);
                        });
                    break;

                case 'active':
                    // All Active: All non-archived submissions
                    $query->whereNotIn('status', [Submission::STATUS_PUBLISHED, Submission::STATUS_REJECTED]);
                    break;

                case 'archives':
                    // Archives: Published or Declined
                    $query->whereIn('status', [Submission::STATUS_PUBLISHED, Submission::STATUS_REJECTED]);
                    break;

                default:
                    // Fallback to queue
                    $query->whereHas('editorialAssignments', function ($q) use ($user) {
                        $q->where('user_id', $user->id)->where('is_active', true);
                    })->whereNotIn('status', [Submission::STATUS_PUBLISHED, Submission::STATUS_REJECTED]);
            }

            // === ADVANCED FILTERS (OJS 3.3 Style) ===
            
            // 1. Filter by Section
            if ($request->has('sections')) {
                $query->whereIn('section_id', $request->get('sections'));
            }

            // 2. Filter by Stage
            if ($request->has('stages')) {
                $query->whereIn('stage', $request->get('stages'));
            }

            // 3. Filter by Issue (Archives tab)
            if ($filter === 'archives' && $request->has('issue_ids')) {
                $query->whereIn('issue_id', $request->get('issue_ids'));
            }

            // 4. Search
            if ($request->filled('search')) {
                $search = $request->get('search');
                $query->where(function($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhere('submission_code', 'like', "%{$search}%")
                      ->orWhereHas('authors', function($aq) use ($search) {
                          $aq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                      });
                });
            }
        }

        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [25, 50, 75, 100])) {
            $perPage = 25;
        }

        $submissions = $query->latest('submitted_at')->paginate($perPage)->withQueryString();

        // Status counts for sidebar badges
        $statusCounts = $this->getStatusCounts($journal, $user, $isEditor);

        // Data for Filters
        $sections = Section::where('journal_id', $journal->id)->get();
        $issues = $filter === 'archives' 
            ? Issue::where('journal_id', $journal->id)->orderByDesc('year')->orderByDesc('volume')->get() 
            : collect();

        return view('submissions.index', compact(
            'submissions', 
            'statusCounts', 
            'filter', 
            'journal', 
            'isEditor',
            'sections',
            'issues'
        ));
    }

    /**
     * Get status counts for sidebar badges.
     */
    private function getStatusCounts(Journal $journal, $user, bool $isEditor): array
    {
        $base = Submission::where('journal_id', $journal->id);

        if (!$isEditor) {
            // Author counts - only their own submissions
            return [
                'active' => (clone $base)->where('user_id', $user->id)
                    ->whereNotIn('status', [Submission::STATUS_PUBLISHED, Submission::STATUS_REJECTED])->count(),
                'archives' => (clone $base)->where('user_id', $user->id)
                    ->whereIn('status', [Submission::STATUS_PUBLISHED, Submission::STATUS_REJECTED])->count(),
            ];
        }

        // Editor counts - full OJS 3.3 style
        return [
            'queue' => (clone $base)->whereHas(
                'editorialAssignments',
                fn($q) =>
                $q->where('user_id', $user->id)->where('is_active', true)
            )->whereNotIn('status', [Submission::STATUS_PUBLISHED, Submission::STATUS_REJECTED])->count(),

            'unassigned' => (clone $base)->whereNotIn('status', [Submission::STATUS_PUBLISHED, Submission::STATUS_REJECTED])
                ->whereDoesntHave('editorialAssignments', fn($q) => $q->where('is_active', true))->count(),

            'active' => (clone $base)
                ->whereNotIn('status', [Submission::STATUS_PUBLISHED, Submission::STATUS_REJECTED])->count(),

            'archives' => (clone $base)
                ->whereIn('status', [Submission::STATUS_PUBLISHED, Submission::STATUS_REJECTED])->count(),
        ];
    }

    /**
     * Show the form for creating a new submission.
     */
    public function create(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        $journal = $this->getJournal();
        $user = auth()->user();

        // Auto direct to last draft if no draft_id is specified
        $draftId = $request->query('draft_id');
        if (!$draftId) {
            $existingDraft = Submission::where('journal_id', $journal->id)
                ->where('user_id', $user->id)
                ->where('status', Submission::STATUS_DRAFT)
                ->latest()
                ->first();

            if ($existingDraft) {
                $currentStep = $existingDraft->metadata['current_step'] ?? 1;
                return redirect()->route('journal.submissions.create', [
                    'journal' => $journal->slug,
                    'draft_id' => $existingDraft->id,
                    'step' => $currentStep
                ]);
            }
        } else {
            // Jika ada draft_id tetapi tidak ada parameter step di query, redirect dengan menyertakan step
            if (!$request->has('step')) {
                $existingDraft = Submission::where('id', $draftId)
                    ->where('user_id', $user->id)
                    ->where('status', Submission::STATUS_DRAFT)
                    ->first();
                if ($existingDraft) {
                    $currentStep = $existingDraft->metadata['current_step'] ?? 1;
                    return redirect()->route('journal.submissions.create', [
                        'journal' => $journal->slug,
                        'draft_id' => $existingDraft->id,
                        'step' => $currentStep
                    ]);
                }
            }
        }

        // Get active sections
        $sections = Section::where('journal_id', $journal->id)
            ->active()
            ->ordered()
            ->get();

        // Get submission requirements
        $submissionChecklists = SubmissionChecklist::where('journal_id', $journal->id)
            ->ordered()
            ->get();

        $draft = null;
        if ($draftId) {
            $draft = Submission::where('id', $draftId)
                ->where('user_id', $user->id)
                ->where('status', Submission::STATUS_DRAFT)
                ->with(['authors', 'files', 'keywords'])
                ->first();
        }

        return view('submissions.create', compact('journal', 'sections', 'submissionChecklists', 'draft'));
    }

    /**
     * Handle TinyMCE image uploads.
     */
    public function uploadImage(Request $request)
    {
        $request->validate([
            'file' => 'required|image|mimes:jpeg,png,gif,webp|max:5120', // 5MB max
        ]);

        $journal = $this->getJournal();

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = $file->store("journals/{$journal->id}/images", 'public');

            return response()->json([
                'location' => Storage::disk('public')->url($path),
            ]);
        }

        return response()->json(['error' => 'No file uploaded'], 400);
    }

    /**
     * Store a newly created submission.
     */
    public function store(Request $request): RedirectResponse
    {
        $journal = $this->getJournal();
        $user = auth()->user();

        // Race Condition Handling: Lock the submission process for this user
        $lock = Cache::lock('submission_store_' . $user->id, 15);

        if (!$lock->get()) {
            return redirect()->route('journal.submissions.index', ['journal' => $journal->slug])
                ->with('error', 'Your submission is being processed. Please do not submit again.');
        }

        try {
            // Get IDs of required checklists
            $requiredChecklistIds = SubmissionChecklist::where('journal_id', $journal->id)
                ->where('is_required', true)
                ->pluck('id')
                ->toArray();
            $requiredChecklistCount = count($requiredChecklistIds);

            $manuscriptRule = 'required|file|mimes:doc,docx,pdf|max:10240';
            $draftId = $request->input('draft_id');
            if ($draftId) {
                $hasManuscript = SubmissionFile::where('submission_id', $draftId)
                    ->where('file_type', SubmissionFile::TYPE_MANUSCRIPT)
                    ->exists();
                if ($hasManuscript) {
                    $manuscriptRule = 'nullable|file|mimes:doc,docx,pdf|max:10240';
                }
            }

            $validated = $request->validate([
                'section_id' => 'required|uuid|exists:sections,id',
                'requirements' => [
                    $requiredChecklistCount > 0 ? 'required' : 'nullable',
                    'array',
                    function ($attribute, $value, $fail) use ($requiredChecklistIds) {
                        if (is_array($value)) {
                            foreach ($requiredChecklistIds as $id) {
                                if (!in_array((string)$id, array_map('strval', $value))) {
                                    $fail('Please check all required submission checklist items.');
                                    break;
                                }
                            }
                        }
                    }
                ],
                'requirements.*' => 'required',
                'manuscript' => $manuscriptRule,
                'title' => 'required|string|max:500',
                'subtitle' => 'nullable|string|max:500',
                'abstract' => 'required|string',
                'keywords' => 'nullable|array',
                'keywords.*' => 'string|max:100',
                'references' => 'nullable|string',

                'authors' => 'required|array|min:1',
                'authors.*.first_name' => 'required|string|max:255',
                'authors.*.last_name' => 'required|string|max:255',
                'authors.*.email' => 'required|email|max:255|distinct',
                'authors.*.affiliation' => 'nullable|string|max:255',
                'authors.*.country' => 'nullable|string|max:100',

                'primary_contact' => 'required|integer|min:0',

                'comments_for_editor' => 'nullable|string|max:5000',
            ]);

            DB::beginTransaction();

            try {
                // 1. Create or Update Submission
                if ($draftId) {
                    $submission = Submission::where('id', $draftId)
                        ->where('user_id', $user->id)
                        ->first();

                    if (!$submission) {
                        throw new \Exception('Draft submission not found.');
                    }

                    $submission->update([
                        'section_id' => $validated['section_id'],
                        'title' => $validated['title'],
                        'subtitle' => $validated['subtitle'] ?? null,
                        'abstract' => $validated['abstract'],
                        'references' => $validated['references'] ?? null,
                        'status' => Submission::STATUS_SUBMITTED,
                        'stage' => Submission::STAGE_SUBMISSION,
                        'stage_id' => 1,
                        'submitted_at' => now(),
                    ]);
                } else {
                    $submission = Submission::create([
                        'journal_id' => $journal->id,
                        'user_id' => $user->id,
                        'section_id' => $validated['section_id'],
                        'title' => $validated['title'],
                        'subtitle' => $validated['subtitle'] ?? null,
                        'abstract' => $validated['abstract'],
                        'references' => $validated['references'] ?? null,
                        'status' => Submission::STATUS_SUBMITTED,
                        'stage' => Submission::STAGE_SUBMISSION,
                        'stage_id' => 1,
                        'submitted_at' => now(),
                    ]);
                }

                // 1.5 Sync Keywords (Many-to-Many)
                if (!empty($validated['keywords'])) {
                    $keywordIds = [];
                    foreach ($validated['keywords'] as $content) {
                        $splitContents = preg_split('/[,;\n]+/', (string) $content, -1, PREG_SPLIT_NO_EMPTY);
                        foreach ($splitContents as $rawTag) {
                            $cleanTag = trim($rawTag);
                            if ($cleanTag !== '') {
                                $keyword = \App\Models\Keyword::firstOrCreate(['content' => $cleanTag]);
                                $keywordIds[] = $keyword->id;
                            }
                        }
                    }
                    $submission->keywords()->sync(array_unique($keywordIds));
                } else {
                    $submission->keywords()->sync([]);
                }

                // 2. Upload File
                if ($request->hasFile('manuscript')) {
                    $file = $request->file('manuscript');
                    $path = $file->store("journals/{$journal->id}/submissions/{$submission->id}", 'local');

                    if ($draftId) {
                        // Hapus manuskrip lama dari storage dan database
                        $oldFiles = SubmissionFile::where('submission_id', $submission->id)
                            ->where('file_type', SubmissionFile::TYPE_MANUSCRIPT)
                            ->get();
                        foreach ($oldFiles as $oldFile) {
                            Storage::disk('local')->delete($oldFile->file_path);
                            $oldFile->delete();
                        }
                    }

                    $submission->update(['submission_file_path' => $path]);

                    SubmissionFile::create([
                        'submission_id' => $submission->id,
                        'uploaded_by' => $user->id,
                        'file_path' => $path,
                        'file_name' => $file->getClientOriginalName(),
                        'file_type' => SubmissionFile::TYPE_MANUSCRIPT,
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                        'version' => 1,
                        'stage' => Submission::STAGE_SUBMISSION,
                    ]);
                }

                // 3. Save Authors
                $primaryContactIndex = (int)($validated['primary_contact'] ?? 0);

                if ($draftId) {
                    SubmissionAuthor::where('submission_id', $submission->id)->delete();
                }

                foreach ($validated['authors'] as $index => $authorData) {
                    $authorEmail = strtolower(trim($authorData['email']));
                    $isPrimary = ($index === $primaryContactIndex);

                    $existingAuthorUser = $authorEmail ? User::where('email', $authorEmail)->first() : null;

                    SubmissionAuthor::create([
                        'submission_id' => $submission->id,
                        'email' => $authorEmail,
                        'user_id' => $existingAuthorUser?->id ?? (($authorEmail === strtolower(trim($user->email))) ? $user->id : null),
                        'first_name' => $authorData['first_name'],
                        'given_name' => $authorData['first_name'],
                        'last_name' => $authorData['last_name'],
                        'family_name' => $authorData['last_name'],
                        'name' => $authorData['first_name'] . ' ' . $authorData['last_name'],
                        'affiliation' => $authorData['affiliation'] ?? null,
                        'country' => $authorData['country'] ?? null,
                        'is_primary_contact' => $isPrimary,
                        'is_corresponding' => $isPrimary,
                        'sort_order' => $index,
                    ]);
                }
                SubmissionAuthor::ensureSinglePrimaryAuthor($submission->id);

                // 4. Create Discussion for "Comments for the Editor" (if provided)
                if (!empty($validated['comments_for_editor'])) {
                    $discussion = Discussion::create([
                        'submission_id' => $submission->id,
                        'user_id' => $user->id,
                        'subject' => 'Comments for the Editor',
                        'stage_id' => 1, // Submission stage
                        'is_open' => true,
                    ]);

                    // create discussion participant
                    DiscussionParticipant::create([
                        'discussion_id' => $discussion->id,
                        'user_id' => $user->id,
                    ]);

                    DiscussionMessage::create([
                        'discussion_id' => $discussion->id,
                        'user_id' => $user->id,
                        'body' => $validated['comments_for_editor'],
                    ]);
                }

                DB::commit();

                // Log the submission event
                SubmissionLog::log(
                    $submission,
                    SubmissionLog::EVENT_SUBMITTED,
                    'Submission Created',
                    "{$user->name} submitted the article for review.",
                    ['section' => $submission->section->title ?? null]
                );

                // ====== NOTIFICATIONS (Background Job) ======
                SendSubmissionNotifications::dispatch($submission, $user);

                return redirect()->route('journal.submissions.index', ['journal' => $journal->slug])
                    ->with('success', 'Submission created successfully!');
            } catch (\Exception $e) {
                DB::rollBack();

                // Log error for debugging
                Log::error('Submission creation failed', [
                    'user_id' => $user->id,
                    'journal_id' => $journal->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);

                return back()->withInput()
                    ->with('error', 'Failed to create submission. Please try again.');
            }
        } finally {
            $lock->release();
        }
    }

    /**
     * Save the submission draft.
     */
    public function saveDraft(Request $request): RedirectResponse
    {
        $journal = $this->getJournal();
        $user = auth()->user();

        // Validasi minimal (hanya section_id yang wajib)
        $validated = $request->validate([
            'section_id' => 'required|uuid|exists:sections,id',
            'title' => 'nullable|string|max:500',
            'subtitle' => 'nullable|string|max:500',
            'abstract' => 'nullable|string',
            'references' => 'nullable|string',
            'comments_for_editor' => 'nullable|string|max:5000',
            'current_step' => 'nullable|integer|min:1|max:4',
            'requirements' => 'nullable|array',
            
            'authors' => 'nullable|array',
            'authors.*.first_name' => 'nullable|string|max:255',
            'authors.*.last_name' => 'nullable|string|max:255',
            'authors.*.email' => 'nullable|string|max:255|distinct',
            'authors.*.affiliation' => 'nullable|string|max:255',
            'authors.*.country' => 'nullable|string|max:100',
            'primary_contact' => 'nullable|integer|min:0',
            'keywords' => 'nullable|array',
            'keywords.*' => 'string|max:100',
        ]);

        DB::beginTransaction();

        try {
            $draftId = $request->input('draft_id');
            $submission = null;

            if ($draftId) {
                $submission = Submission::where('id', $draftId)
                    ->where('user_id', $user->id)
                    ->first();
            }

            // Jika judul kosong/belum diisi, beri judul sementara agar tidak melanggar constraint database
            $title = !empty($validated['title']) ? $validated['title'] : ('Untitled Draft - ' . now()->format('Y-m-d H:i'));

            if ($submission) {
                $submission->update([
                    'section_id' => $validated['section_id'],
                    'title' => $title,
                    'subtitle' => $validated['subtitle'] ?? null,
                    'abstract' => $validated['abstract'] ?? null,
                    'references' => $validated['references'] ?? null,
                ]);
            } else {
                $submission = Submission::create([
                    'journal_id' => $journal->id,
                    'user_id' => $user->id,
                    'section_id' => $validated['section_id'],
                    'title' => $title,
                    'subtitle' => $validated['subtitle'] ?? null,
                    'abstract' => $validated['abstract'] ?? null,
                    'references' => $validated['references'] ?? null,
                    'status' => Submission::STATUS_DRAFT,
                    'stage' => Submission::STAGE_SUBMISSION,
                    'stage_id' => 1,
                ]);
            }

            // Simpan metadata draf (step aktif, checklist yang dicentang, komentar editor)
            $metadata = $submission->metadata ?? [];
            $metadata['current_step'] = (int) ($validated['current_step'] ?? 1);
            $metadata['requirements'] = $validated['requirements'] ?? [];
            $metadata['comments_for_editor'] = $validated['comments_for_editor'] ?? '';
            $submission->update(['metadata' => $metadata]);

            // Simpan manuskrip (jika diunggah di Step 2)
            if ($request->hasFile('manuscript')) {
                $file = $request->file('manuscript');
                $path = $file->store("journals/{$journal->id}/submissions/{$submission->id}", 'local');

                // Hapus manuskrip lama
                $oldFiles = SubmissionFile::where('submission_id', $submission->id)
                    ->where('file_type', SubmissionFile::TYPE_MANUSCRIPT)
                    ->get();
                foreach ($oldFiles as $oldFile) {
                    Storage::disk('local')->delete($oldFile->file_path);
                    $oldFile->delete();
                }

                $submission->update(['submission_file_path' => $path]);

                SubmissionFile::create([
                    'submission_id' => $submission->id,
                    'uploaded_by' => $user->id,
                    'file_path' => $path,
                    'file_name' => $file->getClientOriginalName(),
                    'file_type' => SubmissionFile::TYPE_MANUSCRIPT,
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                    'version' => 1,
                    'stage' => Submission::STAGE_SUBMISSION,
                ]);
            }

            // Simpan / update Authors jika dikirim
            if (!empty($validated['authors'])) {
                SubmissionAuthor::where('submission_id', $submission->id)->delete();
                $primaryContactIndex = (int) ($validated['primary_contact'] ?? 0);

                foreach ($validated['authors'] as $index => $authorData) {
                    // Hanya simpan kontributor jika minimal nama depannya diisi
                    if (empty($authorData['first_name'])) {
                        continue;
                    }
                    $authorEmail = strtolower(trim($authorData['email'] ?? ''));
                    $isPrimary = ($index === $primaryContactIndex);

                    $existingAuthorUser = $authorEmail ? User::where('email', $authorEmail)->first() : null;

                    SubmissionAuthor::create([
                        'submission_id' => $submission->id,
                        'email' => $authorEmail ?: null,
                        'user_id' => $existingAuthorUser?->id ?? (($authorEmail && $authorEmail === strtolower(trim($user->email))) ? $user->id : null),
                        'first_name' => $authorData['first_name'],
                        'given_name' => $authorData['first_name'],
                        'last_name' => $authorData['last_name'] ?? '',
                        'family_name' => $authorData['last_name'] ?? '',
                        'name' => $authorData['first_name'] . ' ' . ($authorData['last_name'] ?? ''),
                        'affiliation' => $authorData['affiliation'] ?? null,
                        'country' => $authorData['country'] ?? null,
                        'is_primary_contact' => $isPrimary,
                        'is_corresponding' => $isPrimary,
                        'sort_order' => $index,
                    ]);
                }
                SubmissionAuthor::ensureSinglePrimaryAuthor($submission->id);
            }

            // Sync Keywords
            if (!empty($validated['keywords'])) {
                $keywordIds = [];
                foreach ($validated['keywords'] as $content) {
                    $splitContents = preg_split('/[,;\n]+/', (string) $content, -1, PREG_SPLIT_NO_EMPTY);
                    foreach ($splitContents as $rawTag) {
                        $cleanTag = trim($rawTag);
                        if ($cleanTag !== '') {
                            $keyword = \App\Models\Keyword::firstOrCreate(['content' => $cleanTag]);
                            $keywordIds[] = $keyword->id;
                        }
                    }
                }
                $submission->keywords()->sync(array_unique($keywordIds));
            } else {
                $submission->keywords()->sync([]);
            }

            DB::commit();

            return redirect()->route('journal.submissions.create', [
                'journal' => $journal->slug,
                'draft_id' => $submission->id,
                'step' => $metadata['current_step']
            ])->with('success', 'Draft saved successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Draft save failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()->withInput()->with('error', 'Failed to save draft. Please try again.');
        }
    }

    /**
     * Display the specified submission.
     */
    public function show(string $journalSlug, Submission $submission): View
    {
        $journal = $this->getJournal();


        // Ensure submission belongs to this journal
        if ($submission->journal_id !== $journal->id) {
            abort(404);
        }

        // Ensure user can view this submission
        // $this->authorize('view', $submission);

        $user = auth()->user();

        // Determine if user is the author (owns the submission) and NOT an editor
        $isAuthorView = $submission->user_id === $user->id &&
            !$user->hasJournalPermission([1, 2], $journal->id);

        // Base eager loading (common for all roles)
        $submission->load([
            'journal',
            'section',
            'issue',
            'authors',
            'publications.authors',
            'publications.issue',
            'publications.section',
            'files',
            'discussions.user',
            'discussions.messages.user',
            'discussions.messages.files',
            'discussions.participants',
            'discussions.participantRecords',
            'editorialAssignments.user',
        ]);

        // Role-specific loading
        if (!$isAuthorView) {
            // Editor/Admin view: Load reviewers and all review data
            $submission->load([
                'reviewAssignments.reviewer',
                'reviewAssignments.reviewAttachments',
            ]);
        }

        $issues = Issue::where('journal_id', $journal->id)
            ->orderBy('year', 'desc')
            ->orderBy('volume', 'desc')
            ->orderBy('number', 'desc')
            ->get();

        $issueOptions = $issues->map(function ($issue) {
            $isPublished = (bool) ($issue->is_published || $issue->published_at);
            return [
                'id' => $issue->id,
                'identifier' => $issue->identifier,
                'title' => $issue->title,
                'is_published' => $isPublished,
                'published_at' => $issue->published_at?->format('Y-m-d'),
                'group' => $isPublished ? 'back' : 'future',
                'label' => $issue->identifier . ($isPublished ? ' (Published)' : ' (Future Issue)'),
            ];
        })->values();

        // Prepare participants for discussion modal (Author + Editors)
        $participants = collect();

        // Add the submission author
        if ($submission->author) {
            $participants->push($submission->author);
        }

        // Add assigned editors
        foreach ($submission->editorialAssignments->where('is_active', true) as $assignment) {
            if ($assignment->user && !$participants->contains('id', $assignment->user->id)) {
                $participants->push($assignment->user);
            }
        }

        // Add current user if not already in list
        if (!$participants->contains('id', $user->id)) {
            $participants->push($user);
        }

        // ========== AUTHOR-SPECIFIC DATA ==========
        $authorReviewData = [];
        if ($isAuthorView) {
            $allRoundsForAuthor = $submission->reviewRounds()->orderBy('round')->get()->unique('round');
            
            $getFileRound = function ($file) use ($allRoundsForAuthor) {
                $metadata = $file->metadata ?? [];
                if (isset($metadata['revision_for_round'])) {
                    return (int) $metadata['revision_for_round'];
                }
                if (isset($metadata['assoc_type']) && $metadata['assoc_type'] === 'round' && isset($metadata['assoc_id'])) {
                    return (int) $metadata['assoc_id'];
                }
                if (isset($metadata['round'])) {
                    return (int) $metadata['round'];
                }

                $uploadedAt = $file->created_at;
                foreach ($allRoundsForAuthor as $roundObj) {
                    $rNum = (int) $roundObj->round;
                    $nextR = $allRoundsForAuthor->firstWhere('round', $rNum + 1);
                    if ($uploadedAt >= $roundObj->created_at) {
                        if (!$nextR || $uploadedAt < $nextR->created_at) {
                            return $rNum;
                        }
                    }
                }
                return 1;
            };

            // 1. Promoted/Shared Files (Files the Editor shared with Author)
            $authorReviewData['promotedFiles'] = SubmissionFile::where('submission_id', $submission->id)
                ->where('stage', 'revision')
                ->where('uploaded_by', '!=', $user->id) // Exclude author's own uploads
                ->whereJsonContains('metadata->decision_type', 'revision_request') // Only editor-promoted files
                ->orderBy('created_at', 'desc')
                ->get()
                ->each(function ($file) use ($getFileRound) {
                    $file->file_round = $getFileRound($file);
                });

            // 2. Author's Revision Files (uploaded by the author)
            $authorReviewData['revisionFiles'] = SubmissionFile::where('submission_id', $submission->id)
                ->where('stage', 'revision')
                ->where('uploaded_by', $user->id)
                ->orderBy('created_at', 'desc')
                ->get()
                ->each(function ($file) use ($getFileRound) {
                    $file->file_round = $getFileRound($file);
                });

            // 3. Decision History (from submission metadata)
            $authorReviewData['decisionHistory'] = collect($submission->metadata['decisions'] ?? [])
                ->sortByDesc('made_at')
                ->map(function ($decision) {
                    return [
                        'type' => $decision['type'] ?? 'decision',
                        'type_label' => match ($decision['type'] ?? 'decision') {
                            'revision_request' => 'Revisions Requested',
                            'accept' => 'Submission Accepted',
                            'decline' => 'Submission Declined',
                            default => 'Editorial Decision',
                        },
                        'made_at' => $decision['made_at'] ?? null,
                        'email_body' => $decision['email_body'] ?? null,
                        'new_review_round' => $decision['new_review_round'] ?? false,
                        'round' => $decision['round'] ?? 1,
                    ];
                })
                ->values();

            // 4. Current Review Round Info
            $authorReviewData['currentRound'] = $submission->currentReviewRound();

            // 5. All Review Rounds
            $authorReviewData['reviewRounds'] = $submission->reviewRounds()
                ->orderBy('round')
                ->get();

            // 6. Sanitized Review Assignments for Peer Review (blind review protocol)
            $authorReviewData['reviewAssignments'] = $submission->reviewAssignments()
                ->with(['reviewAttachments', 'reviewer'])
                ->where(function ($query) {
                    $query->where('status', 'completed')
                          ->orWhereNotNull('recommendation');
                })
                ->get()
                ->groupBy('round')
                ->flatMap(function ($roundAssignments, $roundNumber) {
                    // Sort by completed_at to maintain consistent ordering (Reviewer A, Reviewer B, etc.)
                    $sorted = $roundAssignments->sortBy('completed_at')->values();
                    return $sorted->map(function ($assignment, $index) {
                        $reviewMethod = strtolower((string)($assignment->review_method ?? 'blind'));
                        $isOpenReview = ($reviewMethod === 'open');
                        $displayName = ($isOpenReview && $assignment->reviewer) 
                            ? $assignment->reviewer->name 
                            : ('Reviewer ' . chr(65 + $index));

                        return [
                            'id' => $assignment->id,
                            'round' => $assignment->round,
                            'pseudonym' => $displayName,
                            'review_method' => $reviewMethod,
                            'recommendation' => $assignment->recommendation,
                            'recommendation_label' => $assignment->recommendation_label,
                            'recommendation_color' => $assignment->recommendation_color,
                            'comments_for_author' => $assignment->comments_for_author,
                            'completed_at' => $assignment->completed_at,
                            'form_responses' => $assignment->getFormattedFormResponses(),
                            'files' => $assignment->attachments()->map(function ($file) {
                                return [
                                    'id' => $file->id,
                                    'file_name' => $file->file_name,
                                    'download_url' => route('files.download', $file),
                                    'created_at' => $file->created_at->toIso8601String(),
                                ];
                            })->toArray(),
                        ];
                    });
                })
                ->values();
        }

        // 6. Google Scholar SEO Analysis
        $validator = new \App\Services\GoogleScholarValidator();
        $seoAnalysis = $validator->validate($submission);

        // 7. Potential Editors (for Assign Editor modal) and not assigned yet
        // Get IDs of users already assigned as editors (active only)
        $activeEditorIds = $submission->editorialAssignments
            ->where('is_active', true)
            ->pluck('user_id')
            ->filter()
            ->toArray();

        $potentialEditors = User::whereHas('journalRoles', function ($query) use ($journal) {
            $query->where('journal_id', $journal->id)
                  ->whereHas('role', function ($q) {
                      $q->where('permit_submission', 1);
                  });
        })
        ->whereDoesntHave('submissionAuthors', function ($q) use ($submission) {
            $q->where('submission_id', $submission->id);
        })
        ->whereNotIn('id', $activeEditorIds)
        ->with(['journalRoles' => function($q) use ($journal) {
            $q->where('journal_id', $journal->id)->with('role');
        }])
        ->get()
        ->map(function ($user) use ($journal) {
            // Get all role names for this journal
            $roles = $user->journalRoles->where('journal_id', $journal->id)->map(fn($jr) => $jr->role->name)->toArray();
            
            // Konversi model ke array dan tambahkan properti dinamis agar ikut ter-serialize ke JSON
            $arr = $user->toArray();
            $arr['role_names'] = $roles;
            $arr['role_display'] = implode(', ', $roles);
            return $arr;
        })
        ->values();

        // 8. Potential Participants (for Assign Participant modal per stage)
        // Load potential reviewers, copyeditors, and production staff
        $potentialParticipants = [];

        // Review stage: Load reviewers not already assigned to current review round
        $currentReviewRound = $submission->currentReviewRound();
        $assignedReviewerIds = $currentReviewRound 
            ? $currentReviewRound->reviewAssignments()->pluck('reviewer_id')->filter()->toArray()
            : [];

        $potentialParticipants['review'] = User::whereHas('journalRoles', function ($query) use ($journal) {
            $query->where('journal_id', $journal->id)
                  ->whereHas('role', function ($q) {
                      $q->where('name', 'Reviewer');
                  });
        })
        ->whereNotIn('id', $assignedReviewerIds)
        ->with(['journalRoles' => function($q) use ($journal) {
            $q->where('journal_id', $journal->id)->with('role');
        }])
        ->get()
        ->map(function ($user) use ($journal) {
            $roles = $user->journalRoles->where('journal_id', $journal->id)->map(fn($jr) => $jr->role->name)->toArray();
            $arr = $user->toArray();
            $arr['role_names'] = $roles;
            $arr['role_display'] = implode(', ', $roles);
            return $arr;
        })
        ->values();

        // Copyediting stage: Load copyeditors and layout editors
        $potentialParticipants['copyediting'] = User::whereHas('journalRoles', function ($query) use ($journal) {
            $query->where('journal_id', $journal->id)
                  ->whereHas('role', function ($q) {
                      $q->whereIn('name', ['Copyeditor', 'Layout Editor']);
                  });
        })
        ->with(['journalRoles' => function($q) use ($journal) {
            $q->where('journal_id', $journal->id)->with('role');
        }])
        ->get()
        ->map(function ($user) use ($journal) {
            $roles = $user->journalRoles->where('journal_id', $journal->id)->map(fn($jr) => $jr->role->name)->toArray();
            $arr = $user->toArray();
            $arr['role_names'] = $roles;
            $arr['role_display'] = implode(', ', $roles);
            return $arr;
        })
        ->values();

        // Production stage: Load layout editors and proofreaders
        $potentialParticipants['production'] = User::whereHas('journalRoles', function ($query) use ($journal) {
            $query->where('journal_id', $journal->id)
                  ->whereHas('role', function ($q) {
                      $q->whereIn('name', ['Layout Editor', 'Proofreader']);
                  });
        })
        ->with(['journalRoles' => function($q) use ($journal) {
            $q->where('journal_id', $journal->id)->with('role');
        }])
        ->get()
        ->map(function ($user) use ($journal) {
            $roles = $user->journalRoles->where('journal_id', $journal->id)->map(fn($jr) => $jr->role->name)->toArray();
            $arr = $user->toArray();
            $arr['role_names'] = $roles;
            $arr['role_display'] = implode(', ', $roles);
            return $arr;
        })
        ->values();

        $renderedEmailTemplates = \App\Services\JournalEmailService::getSubmissionEmailTemplates($journal, $submission);

        return view('submissions.show', array_merge(
            compact('submission', 'journal', 'issues', 'issueOptions', 'participants', 'isAuthorView', 'seoAnalysis', 'potentialEditors', 'potentialParticipants', 'renderedEmailTemplates'),
            $isAuthorView ? ['authorReviewData' => $authorReviewData] : []
        ));
    }

    /**
     * Show the form for editing the submission.
     */
    public function edit(string $journalSlug, Submission $submission): View
    {
        $journal = $this->getJournal();

        // Ensure submission belongs to this journal
        if ($submission->journal_id !== $journal->id) {
            abort(404);
        }

        $this->authorize('update', $submission);

        if (!$submission->isEditable()) {
            abort(403, 'This submission cannot be edited.');
        }

        $sections = Section::where('journal_id', $journal->id)
            ->active()
            ->ordered()
            ->get();

        $submission->load(['authors', 'files']);

        return view('submissions.edit', compact('submission', 'sections', 'journal'));
    }

    /**
     * Update the specified submission.
     */
    public function update(Request $request, string $journalSlug, Submission $submission): RedirectResponse
    {
        $journal = $this->getJournal();

        // Ensure submission belongs to this journal
        if ($submission->journal_id !== $journal->id) {
            abort(404);
        }

        $this->authorize('update', $submission);

        if (!$submission->isEditable()) {
            return back()->with('error', 'This submission cannot be edited.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:500',
            'abstract' => 'required|string',
            'keywords' => 'nullable|array',
            'keywords.*' => 'string|max:100',
            'references' => 'nullable|string',
            'section_id' => 'required|uuid',
        ]);

        // Capture before state for audit diff
        $before = [
            'title'      => $submission->title,
            'abstract'   => $submission->abstract,
            'section_id' => $submission->section_id,
        ];

        // Update basic fields (excluding keywords)
        $submission->update([
            'title'      => $validated['title'],
            'abstract'   => $validated['abstract'],
            'references' => $validated['references'] ?? null,
            'section_id' => $validated['section_id'],
        ]);

        // Sync keywords (many-to-many)
        if (!empty($validated['keywords'])) {
            $keywordIds = [];
            foreach ($validated['keywords'] as $content) {
                $splitContents = preg_split('/[,;\n]+/', (string) $content, -1, PREG_SPLIT_NO_EMPTY);
                foreach ($splitContents as $rawTag) {
                    $cleanTag = trim($rawTag);
                    if ($cleanTag !== '') {
                        $keyword = \App\Models\Keyword::firstOrCreate(['content' => $cleanTag]);
                        $keywordIds[] = $keyword->id;
                    }
                }
            }
            $submission->keywords()->sync(array_unique($keywordIds));
        } else {
            $submission->keywords()->sync([]);
        }

        // Log metadata diff if any tracked field changed
        $after = [
            'title'      => $submission->title,
            'abstract'   => $submission->abstract,
            'section_id' => $submission->section_id,
        ];
        if ($before !== $after) {
            try {
                SubmissionLog::logMetadataDiff($submission, $before, $after);
            } catch (\Throwable $e) {
                Log::warning('SubmissionLog: failed to log metadata diff', ['error' => $e->getMessage()]);
            }
        }

        return redirect()->route('journal.submissions.show', ['journal' => $journal->slug, 'submission' => $submission])
            ->with('success', 'Submission updated successfully.');
    }

    /**
     * Remove the specified submission (soft delete).
     */
    public function destroy(string $journalSlug, Submission $submission): RedirectResponse
    {
        $journal = $this->getJournal();

        // Ensure submission belongs to this journal
        if ($submission->journal_id !== $journal->id) {
            abort(404);
        }

        $this->authorize('delete', $submission);

        if (!in_array($submission->status, [Submission::STATUS_DRAFT, Submission::STATUS_REJECTED])) {
            return back()->with('error', 'Only draft or declined submissions can be deleted.');
        }

        $submission->delete();

        return redirect()->route('journal.submissions.index', ['journal' => $journal->slug])
            ->with('success', 'Submission deleted successfully.');
    }
}
