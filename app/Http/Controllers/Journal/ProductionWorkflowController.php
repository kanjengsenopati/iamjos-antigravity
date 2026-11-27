<?php

namespace App\Http\Controllers\Journal;

use App\Http\Controllers\Controller;
use App\Models\Issue;
use App\Models\PublicationGalley;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Services\FileUploadSecurityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductionWorkflowController extends Controller
{
    public function __construct(
        protected FileUploadSecurityService $uploadSecurity
    ) {}

    /**
     * Store a new galley for the submission
     */
    public function storeGalley(Request $request, $journal, Submission $submission)
    {
        $publication = $submission->currentPublication ?? $submission->getOrCreatePublication();
        if ($publication->isPublished()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'This version has been published and can not be edited.',
                ], 403);
            }
            abort(403, 'This version has been published and can not be edited.');
        }

        $rules = [
            'label' => 'required|string|max:50',
            'locale' => 'nullable|string|max:5',
            'url_path' => [
                'nullable',
                'string',
                'max:100',
                'alpha_dash',
                function ($attribute, $value, $fail) use ($submission) {
                    if ($value && PublicationGalley::where('submission_id', $submission->id)
                        ->where('url_path', $value)
                        ->exists()
                    ) {
                        $fail('This URL path is already used by another galley in this submission.');
                    }
                },
            ],
            'is_remote' => 'boolean',
        ];

        $isRemote = $request->boolean('is_remote');

        if ($isRemote) {
            $rules['url_remote'] = 'required|url|max:2048';
        } else {
            $rules['file'] = 'required|file';
        }

        $request->validate($rules);

        if (!$isRemote && $request->hasFile('file')) {
            $this->uploadSecurity->validate($request->file('file'), 'galley', $request);
        }

        $fileId = null;

        if (!$isRemote && $request->hasFile('file')) {
            $file = $request->file('file');
            $originalName = $file->getClientOriginalName();
            $extension = $file->getClientOriginalExtension();

            $filename = Str::slug(pathinfo($originalName, PATHINFO_FILENAME))
                . '-' . Str::random(8)
                . '.' . $extension;

            $path = $file->storeAs(
                "journals/{$submission->journal_id}/galleys/{$submission->id}",
                $filename,
                'local'
            );

            $submissionFile = SubmissionFile::create([
                'submission_id' => $submission->id,
                'uploaded_by' => auth()->id(),
                'file_name' => $originalName,
                'file_path' => $path,
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
                'file_type' => 'galley',
                'stage' => SubmissionFile::STAGE_PRODUCTION,
            ]);

            $fileId = $submissionFile->id;
        }

        $galley = PublicationGalley::create([
            'submission_id' => $submission->id,
            'file_id' => $fileId,
            'label' => strtoupper($request->label),
            'locale' => $request->locale ?? 'en',
            'url_path' => $request->url_path ?: null,
            'url_remote' => $isRemote ? $request->url_remote : null,
            'is_remote' => $isRemote,
            'seq' => $submission->galleys()->count(),
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            $galley->load('file');
            return response()->json([
                'success' => true,
                'message' => "Galley '{$galley->label}' has been created successfully.",
                'galley' => [
                    'id' => $galley->id,
                    'label' => $galley->label,
                    'label_color' => $galley->label_color,
                    'label_icon' => $galley->label_icon,
                    'locale' => $galley->locale,
                    'locale_name' => $galley->locale_name,
                    'url_path' => $galley->url_path,
                    'url_remote' => $galley->url_remote,
                    'is_remote' => (bool) $galley->is_remote,
                    'download_url' => $galley->download_url,
                    'file_name' => $galley->file?->file_name,
                    'file_size_kb' => $galley->file ? number_format($galley->file->file_size / 1024, 0) : null,
                ],
                'seo_analysis' => (new \App\Services\GoogleScholarValidator())->validate($submission->fresh(), $publication),
            ]);
        }

        return redirect()->route('journal.workflow.show', [
            'journal' => $journal,
            'submission' => $submission,
            'tab' => 'publication',
            'subtab' => 'galleys'
        ])->with('success', "Galley '{$galley->label}' has been created successfully.");
    }

    /**
     * Update galley details
     */
    public function updateGalley(Request $request, $journal, Submission $submission, PublicationGalley $galley)
    {
        $publication = $submission->currentPublication ?? $submission->getOrCreatePublication();
        if ($publication->isPublished()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'This version has been published and can not be edited.',
                ], 403);
            }
            abort(403, 'This version has been published and can not be edited.');
        }

        $rules = [
            'label' => 'required|string|max:50',
            'locale' => 'nullable|string|max:5',
            'url_path' => [
                'nullable',
                'string',
                'max:100',
                'alpha_dash',
                function ($attribute, $value, $fail) use ($submission, $galley) {
                    if ($value && PublicationGalley::where('submission_id', $submission->id)
                        ->where('url_path', $value)
                        ->where('id', '!=', $galley->id)
                        ->exists()
                    ) {
                        $fail('This URL path is already used by another galley in this submission.');
                    }
                },
            ],
            'is_remote' => 'boolean',
        ];

        $isRemote = $request->boolean('is_remote');

        if ($isRemote) {
            $rules['url_remote'] = 'required|url|max:2048';
        } else {
            $rules['file'] = 'nullable|file';
        }

        $request->validate($rules);

        if (!$isRemote && $request->hasFile('file')) {
            $this->uploadSecurity->validate($request->file('file'), 'galley', $request);
        }

        $updateData = [
            'label' => strtoupper($request->label),
            'locale' => $request->locale ?? $galley->locale,
            'url_path' => $request->url_path ?: null,
            'is_remote' => $isRemote,
        ];

        if ($isRemote) {
            $updateData['url_remote'] = $request->url_remote;

            if ($galley->file && !$galley->is_remote) {
                Storage::disk('local')->delete($galley->file->file_path);
                $galley->file->delete();
                $updateData['file_id'] = null;
            }
        } else {
            $updateData['url_remote'] = null;

            if ($request->hasFile('file')) {
                if ($galley->file) {
                    Storage::disk('local')->delete($galley->file->file_path);
                    $galley->file->delete();
                }

                $file = $request->file('file');
                $originalName = $file->getClientOriginalName();
                $extension = $file->getClientOriginalExtension();

                $filename = Str::slug(pathinfo($originalName, PATHINFO_FILENAME))
                    . '-' . Str::random(8)
                    . '.' . $extension;

                $path = $file->storeAs(
                    "journals/{$submission->journal_id}/galleys/{$submission->id}",
                    $filename,
                    'local'
                );

                $submissionFile = SubmissionFile::create([
                    'submission_id' => $submission->id,
                    'uploaded_by' => auth()->id(),
                    'file_name' => $originalName,
                    'file_path' => $path,
                    'file_size' => $file->getSize(),
                    'mime_type' => $file->getMimeType(),
                    'file_type' => 'galley',
                    'stage' => SubmissionFile::STAGE_PRODUCTION,
                ]);

                $updateData['file_id'] = $submissionFile->id;
            }
        }

        $galley->update($updateData);

        if ($request->expectsJson() || $request->ajax()) {
            $galley = $galley->fresh()->load('file');
            return response()->json([
                'success' => true,
                'message' => 'Galley updated successfully.',
                'galley' => [
                    'id' => $galley->id,
                    'label' => $galley->label,
                    'label_color' => $galley->label_color,
                    'label_icon' => $galley->label_icon,
                    'locale' => $galley->locale,
                    'locale_name' => $galley->locale_name,
                    'url_path' => $galley->url_path,
                    'url_remote' => $galley->url_remote,
                    'is_remote' => (bool) $galley->is_remote,
                    'download_url' => $galley->download_url,
                    'file_name' => $galley->file?->file_name,
                    'file_size_kb' => $galley->file ? number_format($galley->file->file_size / 1024, 0) : null,
                ],
                'seo_analysis' => (new \App\Services\GoogleScholarValidator())->validate($submission->fresh(), $publication),
            ]);
        }

        return redirect()->route('journal.workflow.show', [
            'journal' => $journal,
            'submission' => $submission,
            'tab' => 'publication',
            'subtab' => 'galleys'
        ])->with('success', 'Galley updated successfully.');
    }

    /**
     * Delete a galley
     */
    public function destroyGalley(Request $request, $journal, Submission $submission, PublicationGalley $galley)
    {
        $journalModel = current_journal();
        if ($submission->journal_id !== $journalModel->id) abort(404);
        if ($galley->submission_id !== $submission->id) abort(404);

        $publication = $submission->currentPublication ?? $submission->getOrCreatePublication();
        if ($publication->isPublished()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'This version has been published and can not be edited.',
                ], 403);
            }
            abort(403, 'This version has been published and can not be edited.');
        }

        if (!$galley->is_remote && $galley->file) {
            Storage::disk('local')->delete($galley->file->file_path);
            $galley->file->delete();
        }

        $galley->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Galley has been removed.',
                'seo_analysis' => (new \App\Services\GoogleScholarValidator())->validate($submission->fresh(), $publication),
            ]);
        }

        return redirect()->route('journal.workflow.show', [
            'journal'    => $journal,
            'submission' => $submission,
            'tab'        => 'publication',
            'subtab'     => 'galleys'
        ])->with('success', 'Galley has been removed.');
    }

    /**
     * Assign submission to an issue
     */
    public function assignToIssue(Request $request, $journal, Submission $submission)
    {
        return app(PublicationController::class)->assignIssue($request, $journal, $submission);
    }

    /**
     * Unschedule (remove from issue)
     */
    public function unschedule(Request $request, $journal, Submission $submission)
    {
        return app(PublicationController::class)->unschedule($request, $journal, $submission);
    }

    /**
     * Publish the submission
     */
    public function publish(Request $request, $journal, Submission $submission)
    {
        return app(PublicationController::class)->publish($request, $journal, $submission);
    }

    /**
     * Unpublish the submission
     */
    public function unpublish(Request $request, $journal, Submission $submission)
    {
        return app(PublicationController::class)->unpublish($request, $journal, $submission);
    }

    /**
     * Get issues for dropdown (API endpoint)
     */
    public function getIssues($journal)
    {
        $journalModel = current_journal();

        $issues = Issue::where('journal_id', $journalModel->id)
            ->orderBy('year', 'desc')
            ->orderBy('volume', 'desc')
            ->orderBy('number', 'desc')
            ->get()
            ->map(function ($issue) {
                return [
                    'id' => $issue->id,
                    'label' => $issue->identifier,
                    'title' => $issue->title,
                    'is_published' => $issue->is_published,
                    'status_label' => $issue->is_published ? 'Published' : 'Future',
                ];
            });

        return response()->json($issues);
    }
}
