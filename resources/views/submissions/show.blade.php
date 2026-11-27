{{--
    Submission Detail Workflow View
    Alpine.js component: submissionWorkflow
    Robustness updates:
    - Merged duplicate init() methods
    - Removed duplicate legacy search/select/reset editor methods
    - Added null-safety check on filteredEditors getter
--}}
@php
    $isId = app()->getLocale() === 'id';
    $roleLabels = [
        'Journal Manager' => $isId ? 'Manajer Jurnal' : 'Journal Manager',
        'Editor' => $isId ? 'Editor' : 'Editor',
        'Section Editor' => $isId ? 'Editor Bagian' : 'Section Editor',
        'Author' => $isId ? 'Penulis' : 'Author',
        'Reviewer' => $isId ? 'Reviewer' : 'Reviewer',
    ];
    $journal = current_journal();
    $allDiscussions = $submission->discussions;

    // Map stage_id to stage key for Alpine state
    $stageMap = [
        1 => 'submission',
        2 => 'review',
        3 => 'copyediting',
        4 => 'production',
    ];
    $reqStage = request('stage') ?? request('subtab');
    $defaultStage = ($reqStage && in_array($reqStage, ['submission', 'review', 'copyediting', 'production']))
        ? $reqStage
        : ($stageMap[$submission->stage_id] ?? 'submission');

    // Otorisasi Workflow Editor
    $isAssignedEditor = false;
    if (auth()->check()) {
        $isAssignedEditor = $submission->editorialAssignments()
            ->where('is_active', true)
            ->where('user_id', auth()->id())
            ->exists();
    }

    $isManagerOrAdmin = false;
    if (auth()->check() && $journal) {
        $isManagerOrAdmin = auth()->user()->hasRole(\App\Models\Role::ROLE_SUPERADMIN) || 
            \DB::table('journal_user_roles')
                ->join('roles', 'journal_user_roles.role_id', '=', 'roles.id')
                ->where('journal_user_roles.user_id', auth()->id())
                ->where('journal_user_roles.journal_id', $journal->id)
                ->whereIn('roles.name', ['Super Admin', 'Admin', 'Journal Manager'])
                ->exists();
    }

    $hasEditor = $submission->editorialAssignments()->where('is_active', true)->exists();
    $canPerformAction = $isManagerOrAdmin || $isAssignedEditor;

    $primaryAuthorObj = $submission->authors->where('is_primary_contact', true)->first() ?? $submission->authors->first();
    $resolvedAuthorName = $primaryAuthorObj?->name 
        ?: (trim(($primaryAuthorObj?->given_name ?? '') . ' ' . ($primaryAuthorObj?->family_name ?? '')) 
        ?: ($submission->author?->full_name ?? 'Author'));

    $isAuthorViewFlag = (bool) ($isAuthorView ?? false);
    $publication = null;
    $pubStatus = 1;
    $pubAuthors = collect();
    $pubVersions = collect();
    $pubGalleys = collect();
    $initialPubState = null;
    $publicationUrls = [];

    if (!$isAuthorViewFlag) {
        $requestedVersionId = request()->query('version');
        $publication = ($requestedVersionId ? $submission->publications->firstWhere('id', $requestedVersionId) : null)
            ?? ($submission->currentPublication ?? $submission->getOrCreatePublication());
        $publication->loadMissing(['authors', 'issue', 'section']);
        $pubStatus = (int) ($publication->status ?? 1);

        $authorCollection = ($publication->authors && $publication->authors->isNotEmpty())
            ? $publication->authors
            : $submission->authors->whereNull('publication_id')->values();

        $pubAuthors = $authorCollection->map(fn($a) => [
            'id' => $a->id,
            'name' => $a->full_name ?: $a->name,
            'email' => $a->email ?? '',
            'orcid' => $a->orcid ?? '',
            'orcid_url' => $a->orcid_url ?? '',
            'affiliation' => $a->affiliation ?? '',
            'country' => $a->country ?? '',
            'is_corresponding' => (bool) ($a->is_corresponding ?? false),
            'include_in_browse' => (bool) ($a->include_in_browse ?? true),
            'given_name' => $a->effective_given_name ?: ($a->given_name ?? $a->first_name ?? ''),
            'family_name' => $a->effective_family_name ?: ($a->family_name ?? $a->last_name ?? ''),
            'user_group_id' => $a->user_group_id ?? 'author',
        ])->values();

        $pubVersions = $submission->publications
            ->sortByDesc('version')
            ->map(fn($p) => [
                'id' => $p->id,
                'version' => (int) $p->version,
                'status' => (int) $p->status,
                'status_label' => $p->status_label,
                'date_published' => $p->date_published?->format('Y-m-d'),
                'issue_identifier' => $p->issue?->identifier,
            ])->values();

        $pubGalleys = $submission->galleys->map(fn($g) => [
            'id' => $g->id,
            'label' => $g->label,
            'label_color' => $g->label_color,
            'label_icon' => $g->label_icon,
            'locale' => $g->locale,
            'locale_name' => $g->locale_name,
            'url_path' => $g->url_path,
            'url_remote' => $g->url_remote,
            'is_remote' => (bool) $g->is_remote,
            'download_url' => $g->download_url,
            'file_name' => $g->file?->file_name,
            'file_size_kb' => $g->file ? number_format($g->file->file_size / 1024, 0) : null,
        ])->values();

        $pubIssue = $publication->issue;
        $initialPubState = [
            'id' => $publication->id,
            'version' => (int) ($publication->version ?? 1),
            'status' => $pubStatus,
            'status_label' => $publication->status_label,
            'title' => $publication->title ?? $submission->title ?? '',
            'subtitle' => $publication->subtitle ?? $submission->subtitle ?? '',
            'abstract' => $publication->abstract ?? $submission->abstract ?? '',
            'keywords' => $submission->keywords->pluck('content')->values()->toArray(),
            'references' => $publication->references ?? $submission->references ?? '',
            'issue_id' => $publication->issue_id,
            'issue_identifier' => $pubIssue?->identifier,
            'issue_is_published' => $pubIssue ? (bool) ($pubIssue->is_published || $pubIssue->published_at) : false,
            'section_id' => $publication->section_id ?? $submission->section_id ?? '',
            'pages' => $publication->pages ?? '',
            'date_published' => $publication->date_published?->format('Y-m-d') ?? '',
            'url_path' => $publication->url_path ?? '',
            'cover_image_url' => $publication->cover_image_path ? Storage::url($publication->cover_image_path) : '',
            'has_cover_image' => (bool) $publication->cover_image_path,
            'copyright_holder' => $publication->copyright_holder ?? '',
            'copyright_year' => $publication->copyright_year ?? (int) date('Y'),
            'license_url' => $publication->license_url ?? '',
            'funding_info' => is_array($publication->funding_info) ? $publication->funding_info : [],
            'doi' => $publication->doi ?? '',
            'doi_suffix' => $publication->doi_suffix ?? '',
        ];

        $publicationUrls = [
            'show' => route('journal.workflow.publication.show', ['journal' => $journal->slug, 'submission' => $submission]),
            'sections' => route('journal.workflow.publication.sections.list', ['journal' => $journal->slug, 'submission' => $submission]),
            'versionStore' => route('journal.workflow.publication.version.store', ['journal' => $journal->slug, 'submission' => $submission]),
            'versionShowTemplate' => route('journal.workflow.publication.version.show', ['journal' => $journal->slug, 'submission' => $submission, 'publication' => '__PUB_ID__']),
            'titleUpdate' => route('journal.workflow.publication.title.update', ['journal' => $journal->slug, 'submission' => $submission]),
            'metadataUpdate' => route('journal.workflow.publication.metadata.update', ['journal' => $journal->slug, 'submission' => $submission]),
            'referencesUpdate' => route('journal.workflow.publication.references.update', ['journal' => $journal->slug, 'submission' => $submission]),
            'licenseUpdate' => route('journal.workflow.publication.license.update', ['journal' => $journal->slug, 'submission' => $submission]),
            'issueAssign' => route('journal.workflow.publication.issue.assign', ['journal' => $journal->slug, 'submission' => $submission]),
            'coverDelete' => route('journal.workflow.publication.cover-image.delete', ['journal' => $journal->slug, 'submission' => $submission]),
            'unschedule' => route('journal.workflow.publication.unschedule', ['journal' => $journal->slug, 'submission' => $submission]),
            'publish' => route('journal.workflow.publication.publish', ['journal' => $journal->slug, 'submission' => $submission]),
            'unpublish' => route('journal.workflow.publication.unpublish', ['journal' => $journal->slug, 'submission' => $submission]),
            'contributorStore' => route('journal.workflow.publication.contributor.store', ['journal' => $journal->slug, 'submission' => $submission]),
            'contributorUpdateTemplate' => route('journal.workflow.publication.contributor.update', ['journal' => $journal->slug, 'submission' => $submission, 'author' => '__AUTHOR_ID__']),
            'contributorDestroyTemplate' => route('journal.workflow.publication.contributor.destroy', ['journal' => $journal->slug, 'submission' => $submission, 'author' => '__AUTHOR_ID__']),
            'contributorsReorder' => route('journal.workflow.publication.contributors.reorder', ['journal' => $journal->slug, 'submission' => $submission]),
            'doiAssign' => route('journal.workflow.publication.doi.assign', ['journal' => $journal->slug, 'submission' => $submission]),
            'doiClear' => route('journal.workflow.publication.doi.clear', ['journal' => $journal->slug, 'submission' => $submission]),
            'doiSuffix' => route('journal.workflow.publication.doi.suffix', ['journal' => $journal->slug, 'submission' => $submission]),
            'galleyStore' => route('journal.workflow.galley.store', ['journal' => $journal->slug, 'submission' => $submission]),
            'galleyUpdateTemplate' => route('journal.workflow.galley.update', ['journal' => $journal->slug, 'submission' => $submission, 'galley' => '__GALLEY_ID__']),
            'galleyDestroyTemplate' => route('journal.workflow.galley.destroy', ['journal' => $journal->slug, 'submission' => $submission, 'galley' => '__GALLEY_ID__']),
        ];
    }
@endphp

<x-app-layout>
    <x-slot name="title">{{ $submission->title }}</x-slot>
    <script src="https://cdn.ckeditor.com/ckeditor5/41.1.0/classic/ckeditor.js"></script>
    <style>
        .ck-content a,
        .ck-editor__editable a,
        .tox-edit-area a,
        .prose a {
            color: #2563eb !important;
            text-decoration: underline !important;
            font-weight: 500;
        }
        .ck-content a:hover,
        .ck-editor__editable a:hover,
        .tox-edit-area a:hover,
        .prose a:hover {
            color: #1d4ed8 !important;
        }
    </style>

    <script>
        window.submissionWorkflowConfig = {
            defaultStage: {!! json_encode($defaultStage) !!},
            stageId: {!! json_encode($submission->stage_id ?? 1) !!},
            currentReviewRound: {!! json_encode($submission->currentReviewRound()?->round ?? 1) !!},
            maxReviewRound: {!! json_encode($submission->reviewRounds()->max('round') ?? 1) !!},
            authorName: {!! json_encode($resolvedAuthorName) !!},
            journalName: {!! json_encode($journal->name) !!},
            journalSlug: {!! json_encode($journal->slug) !!},
            submissionTitle: {!! json_encode($submission->title) !!},
            promotableFilesUrl: {!! json_encode(route('journal.workflow.promotable-files', ['journal' => $journal->slug, 'submission' => $submission])) !!},
            revisionFilesUrl: {!! json_encode(route('journal.workflow.revision-files', ['journal' => $journal->slug, 'submission' => $submission])) !!},
            searchReviewersUrl: {!! json_encode(route('journal.workflow.reviewers.search', $journal->slug)) !!},
            uploadImageUrl: {!! json_encode(route('journal.discussion.upload-image', ['journal' => $journal->slug])) !!},
            uploadFileUrl: {!! json_encode(route('journal.discussion.upload-file', $journal->slug)) !!},
            availableFilesUrl: {!! json_encode(route('journal.workflow.available-files', ['journal' => $journal->slug, 'submission' => $submission])) !!},
            reviewerAttachmentsUrl: {!! json_encode(route('journal.workflow.reviewer-attachments', ['journal' => $journal->slug, 'submission' => $submission])) !!},
            uploadDecisionFileUrl: {!! json_encode(route('journal.workflow.upload-decision-file', ['journal' => $journal->slug, 'submission' => $submission])) !!},
            csrfToken: {!! json_encode(csrf_token()) !!},
            firstAuthorName: {!! json_encode($resolvedAuthorName) !!},
            submissionCode: {!! json_encode($submission->submission_code ?? '') !!},
            potentialEditors: {!! json_encode($potentialEditors ?? []) !!},
            potentialParticipants: {!! json_encode($potentialParticipants ?? []) !!},
            emailTemplates: {!! json_encode($renderedEmailTemplates ?? []) !!},
            initialSubmissionStatus: {!! json_encode($submission->status) !!},
            isAuthorView: {!! json_encode($isAuthorViewFlag) !!},
            initialPublication: {!! json_encode($initialPubState) !!},
            initialAuthors: {!! json_encode($pubAuthors) !!},
            initialVersions: {!! json_encode($pubVersions) !!},
            initialGalleys: {!! json_encode($pubGalleys) !!},
            initialSeoAnalysis: {!! json_encode($seoAnalysis ?? ['score' => 0, 'status' => 'bad', 'checks' => []]) !!},
            issues: {!! json_encode($issueOptions ?? []) !!},
            doiEnabled: {!! json_encode((bool) $journal->doi_enabled) !!},
            publicationUrls: {!! json_encode($publicationUrls) !!}
        };
    </script>

    <script>
        function registerSubmissionWorkflow() {
            const VALID_STAGES = ['submission', 'review', 'copyediting', 'production'];
            const STAGE_NAME_TO_ID = { submission: 1, review: 2, copyediting: 3, production: 4 };
            const VALID_PUB_TABS = ['title', 'contributors', 'metadata', 'references', 'galleys', 'license', 'issue', 'identifiers', 'seo'];

            function parseUrlNavigation(config) {
                const params = new URLSearchParams(window.location.search);
                const rawHash = (window.location.hash || '').replace(/^#/, '');
                let tab = params.get('tab');
                let subtab = params.get('subtab');
                let stage = params.get('stage');

                if (rawHash.startsWith('publication')) {
                    if (!tab) tab = 'publication';
                    const parts = rawHash.split('/');
                    if (parts[1] && VALID_PUB_TABS.includes(parts[1])) {
                        subtab = parts[1];
                    }
                }

                if (config?.isAuthorView || tab !== 'publication') {
                    tab = 'workflow';
                }

                if (!VALID_STAGES.includes(stage)) {
                    stage = config?.defaultStage || 'submission';
                }

                if (!VALID_PUB_TABS.includes(subtab)) {
                    subtab = 'title';
                }

                return {
                    tab,
                    stage,
                    stageId: STAGE_NAME_TO_ID[stage] || config?.stageId || 1,
                    subtab,
                };
            }

            Alpine.data('submissionWorkflow', (config = {}) => {
                const initialNav = parseUrlNavigation(config);
                const initialPub = config?.initialPublication || {
                    id: null,
                    version: 1,
                    status: 1,
                    status_label: 'Unscheduled',
                    title: config?.submissionTitle || '',
                    subtitle: '',
                    abstract: '',
                    keywords: [],
                    references: '',
                    issue_id: null,
                    issue_identifier: null,
                    issue_is_published: false,
                    section_id: '',
                    pages: '',
                    date_published: '',
                    url_path: '',
                    cover_image_url: '',
                    has_cover_image: false,
                    copyright_holder: '',
                    copyright_year: new Date().getFullYear(),
                    license_url: '',
                    funding_info: [],
                    doi: '',
                    doi_suffix: '',
                };

                return {
                activeTab: initialNav.tab,
                activeStage: initialNav.stage,
                pubTab: initialNav.subtab,
                _isApplyingUrlState: false,

                submissionStatus: config?.initialSubmissionStatus || 'submitted',
                submissionTitle: config?.submissionTitle || '',
                stageId: Number(config?.stageId || 1),
                isAuthorView: Boolean(config?.isAuthorView),

                // Unified Reactive Publication State
                pubState: {
                    ...initialPub,
                    funding_info: Array.isArray(initialPub.funding_info) ? initialPub.funding_info : [],
                    keywords: Array.isArray(initialPub.keywords) ? initialPub.keywords : [],
                },
                allAuthors: Array.isArray(config?.initialAuthors) ? config.initialAuthors : [],
                versions: Array.isArray(config?.initialVersions) ? config.initialVersions : [],
                galleys: Array.isArray(config?.initialGalleys) ? config.initialGalleys : [],
                seoAnalysis: config?.initialSeoAnalysis || { score: 0, status: 'bad', checks: [] },
                issues: Array.isArray(config?.issues) ? config.issues : [],
                sections: [],
                isLoadingIssues: false,
                isLoadingSections: false,
                versionMenuOpen: false,

                // Identifiers / DOI state
                doiEnabled: Boolean(config?.doiEnabled),
                doiSuffixInput: initialPub.doi_suffix || '',
                issueFormId: initialPub.issue_id || '',
                isAssigningDoi: false,
                isClearingDoi: false,
                isSavingDoiSuffix: false,
                coverPreview: '',

                // Feedback & Validation State
                toasts: [],
                formErrors: {},
                formErrorMessage: '',
                savingStates: {
                    title: 'idle',
                    metadata: 'idle',
                    references: 'idle',
                    license: 'idle',
                    issue: 'idle',
                },

                // Publication Lifecycle Modals
                scheduleModalOpen: false,
                selectedIssueId: '',
                assignIssueModalOpen: false,
                assignIssueModalSelection: '',
                isAssigningIssueStep1: false,
                publishModalOpen: false,
                publishForceImmediate: false,
                isPublishingLifecycle: false,
                unscheduleModalOpen: false,
                unpublishModalOpen: false,
                createVersionModalOpen: false,

                // Contributor & Reorder Modals
                contributorModalOpen: false,
                editingContributor: null,
                isSavingContributor: false,
                contributorForm: {
                    given_name: '',
                    family_name: '',
                    email: '',
                    affiliation: '',
                    country: '',
                    orcid: '',
                    user_group_id: 'author',
                    is_corresponding: false,
                    include_in_browse: true,
                },
                reorderModalOpen: false,
                reorderList: [],
                isSavingOrder: false,

                init() {
                    this.syncUrlState(false);

                    this.$watch('activeTab', () => {
                        if (!this._isApplyingUrlState) this.syncUrlState(true);
                    });

                    this.$watch('activeStage', () => {
                        if (!this._isApplyingUrlState) this.syncUrlState(true);
                    });

                    this.$watch('pubTab', () => {
                        if (!this._isApplyingUrlState && this.activeTab === 'publication') {
                            this.syncUrlState(true);
                        }
                    });

                    this.$watch('discussionModalOpen', value => {
                        if (value) setTimeout(() => this.initEditor(), 100);
                    });

                    window.addEventListener('popstate', () => this.applyUrlState());
                    window.addEventListener('hashchange', () => this.applyUrlState());
                    window.addEventListener('publication-abstract-changed', (e) => {
                        if (this.pubState && e.detail) {
                            this.pubState.abstract = e.detail.abstract;
                        }
                    });
                    window.addEventListener('publication-keywords-changed', (e) => {
                        if (this.pubState && e.detail) {
                            this.pubState.keywords = e.detail.keywords;
                        }
                    });

                    if (!this.isAuthorView) {
                        this.loadSections();
                    }
                },

                setMainTab(tab, subtab = null) {
                    if (tab === 'publication' && this.isAuthorView) return;
                    const validSubtab = (subtab && VALID_PUB_TABS.includes(subtab)) ? subtab : null;
                    if (tab === this.activeTab && (!validSubtab || validSubtab === this.pubTab)) {
                        return;
                    }
                    this._isApplyingUrlState = true;
                    this.activeTab = tab;
                    if (validSubtab) {
                        this.pubTab = validSubtab;
                    }
                    this.syncUrlState(true);
                    this.$nextTick(() => {
                        this._isApplyingUrlState = false;
                    });
                },

                setStage(stageName, stageId) {
                    if (!VALID_STAGES.includes(stageName)) return;
                    this.activeStage = stageName;
                    this.uploadStage = stageName;
                    this.discussionStageId = stageId;
                },

                setPubTab(subtab) {
                    if (!VALID_PUB_TABS.includes(subtab)) return;
                    this.pubTab = subtab;
                },

                syncUrlState(push = true) {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', this.activeTab);

                    if (this.activeTab === 'publication') {
                        url.searchParams.delete('stage');
                        url.searchParams.set('subtab', this.pubTab);
                        url.hash = '#publication/' + this.pubTab;
                    } else {
                        url.searchParams.set('stage', this.activeStage);
                        url.searchParams.delete('subtab');
                        if (url.hash.startsWith('#publication')) {
                            url.hash = '';
                        }
                    }

                    const state = {
                        tab: this.activeTab,
                        stage: this.activeStage,
                        subtab: this.pubTab,
                    };

                    if (push) {
                        if (window.location.href === url.toString()) {
                            return;
                        }
                        window.history.pushState(state, '', url.toString());
                    } else {
                        window.history.replaceState(state, '', url.toString());
                    }
                },

                applyUrlState() {
                    this._isApplyingUrlState = true;
                    const nav = parseUrlNavigation(config);
                    this.activeTab = nav.tab;
                    this.activeStage = nav.stage;
                    this.uploadStage = nav.stage;
                    this.discussionStageId = nav.stageId;
                    this.pubTab = nav.subtab;
                    this.$nextTick(() => {
                        this._isApplyingUrlState = false;
                    });
                },

                get futureIssues() {
                    return (this.issues || []).filter(i => i.group === 'future' || !i.is_published);
                },

                get backIssues() {
                    return (this.issues || []).filter(i => i.group === 'back' || Boolean(i.is_published));
                },

                get hasPublishedVersion() {
                    return (this.versions || []).some(v => Number(v.status) === 3);
                },

                get selectedIssueObj() {
                    if (!this.pubState?.issue_id) return null;
                    return (this.issues || []).find(i => String(i.id) === String(this.pubState.issue_id)) || null;
                },

                get publishRequirementErrors() {
                    const errs = [];
                    if (this.submissionStatus === 'rejected') {
                        errs.push('Declined submissions cannot be published.');
                    }
                    if (Number(this.stageId) <= 2) {
                        errs.push('The submission must be in the Copyediting or Production stage before it can be published.');
                    }
                    if (!this.pubState?.issue_id) {
                        errs.push('This must be assigned to an issue before it can be published.');
                    }
                    return errs;
                },

                get isImmediatePublishTarget() {
                    if (this.publishForceImmediate) return true;
                    const issue = this.selectedIssueObj;
                    if (issue?.is_published || this.pubState?.issue_is_published) return true;
                    if (this.pubState?.date_published) {
                        const chosen = new Date(this.pubState.date_published + 'T00:00:00');
                        const endOfToday = new Date();
                        endOfToday.setHours(23, 59, 59, 999);
                        if (!isNaN(chosen.getTime()) && chosen <= endOfToday) {
                            return true;
                        }
                    }
                    return false;
                },

                showToast(message, type = 'success') {
                    if (!message) return;
                    const id = Date.now() + Math.random();
                    this.toasts.push({ id, message, type });
                    setTimeout(() => this.dismissToast(id), 4500);
                },

                dismissToast(id) {
                    this.toasts = this.toasts.filter(t => t.id !== id);
                },

                clearErrors() {
                    this.formErrors = {};
                    this.formErrorMessage = '';
                },

                markSaved(sectionKey) {
                    this.savingStates[sectionKey] = 'saved';
                    setTimeout(() => {
                        if (this.savingStates[sectionKey] === 'saved') {
                            this.savingStates[sectionKey] = 'idle';
                        }
                    }, 2500);
                },

                handleApiError(data, fallback = 'An error occurred.') {
                    this.formErrors = data?.errors || {};
                    this.formErrorMessage = data?.message || fallback;
                    this.showToast(this.formErrorMessage, 'error');
                },

                applyPublicationResponse(data, syncEditors = false) {
                    if (!data) return;
                    if (data.publication) {
                        this.pubState = {
                            ...data.publication,
                            status: Number(data.publication.status ?? 1),
                            version: Number(data.publication.version ?? 1),
                            funding_info: Array.isArray(data.publication.funding_info) ? data.publication.funding_info : [],
                            keywords: Array.isArray(data.publication.keywords) ? data.publication.keywords : [],
                            date_published: data.publication.date_published || '',
                            section_id: data.publication.section_id || '',
                            url_path: data.publication.url_path || '',
                            pages: data.publication.pages || '',
                            subtitle: data.publication.subtitle || '',
                            abstract: data.publication.abstract || '',
                            references: data.publication.references || '',
                            copyright_holder: data.publication.copyright_holder || '',
                            copyright_year: data.publication.copyright_year || new Date().getFullYear(),
                            license_url: data.publication.license_url || '',
                            doi: data.publication.doi || '',
                            doi_suffix: data.publication.doi_suffix || '',
                        };
                        this.doiSuffixInput = this.pubState.doi_suffix || '';
                        this.issueFormId = this.pubState.issue_id || '';
                        if (this.pubState.title) {
                            this.submissionTitle = this.pubState.title;
                        }
                    }
                    if (data.submission_status) {
                        this.submissionStatus = data.submission_status;
                    }
                    if (data.submission_stage_id) {
                        this.stageId = Number(data.submission_stage_id);
                    }
                    if (Array.isArray(data.authors)) {
                        this.allAuthors = data.authors;
                    }
                    if (Array.isArray(data.versions)) {
                        this.versions = data.versions;
                    }
                    if (data.seo_analysis) {
                        this.seoAnalysis = data.seo_analysis;
                    }
                    window.dispatchEvent(new CustomEvent('publication-state-updated', {
                        detail: {
                            publication: this.pubState,
                            syncEditors: Boolean(syncEditors),
                        }
                    }));
                },

                async loadSections() {
                    const url = config?.publicationUrls?.sections;
                    if (!url) return;
                    this.isLoadingSections = true;
                    try {
                        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                        if (res.ok) {
                            this.sections = await res.json();
                        }
                    } catch (e) { console.error(e); }
                    this.isLoadingSections = false;
                },

                async switchVersion(versionId) {
                    this.versionMenuOpen = false;
                    const tpl = config?.publicationUrls?.versionShowTemplate;
                    if (!tpl || !versionId) return;
                    try {
                        const res = await fetch(tpl.replace('__PUB_ID__', versionId), {
                            headers: { 'Accept': 'application/json' }
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.clearErrors();
                            this.coverPreview = '';
                            this.applyPublicationResponse(data, true);
                        } else {
                            this.handleApiError(data, 'Failed to load publication version.');
                        }
                    } catch (e) {
                        console.error(e);
                        this.showToast('Failed to load publication version.', 'error');
                    }
                },

                openCreateVersionModal() {
                    this.createVersionModalOpen = true;
                },

                async confirmCreateVersion() {
                    const url = config?.publicationUrls?.versionStore;
                    if (!url || this.isPublishingLifecycle) return;
                    this.isPublishingLifecycle = true;
                    this.clearErrors();
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({ active_subtab: this.pubTab })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.createVersionModalOpen = false;
                            this.coverPreview = '';
                            this.applyPublicationResponse(data, true);
                            this.showToast(data.message || 'New version created.');
                        } else {
                            this.handleApiError(data, 'Failed to create new version.');
                        }
                    } catch (e) {
                        console.error(e);
                        this.showToast('An error occurred while creating a new version.', 'error');
                    }
                    this.isPublishingLifecycle = false;
                },

                triggerScheduleOrPublish() {
                    this.clearErrors();
                    if (!this.pubState?.issue_id) {
                        this.openAssignIssueModal();
                    } else {
                        this.openPublishModal(false);
                    }
                },

                openAssignIssueModal() {
                    this.assignIssueModalSelection = this.pubState?.issue_id || '';
                    this.assignIssueModalOpen = true;
                },

                async saveAssignIssueStep1() {
                    const url = config?.publicationUrls?.issueAssign;
                    if (!url || !this.assignIssueModalSelection || this.isAssigningIssueStep1) return;
                    this.isAssigningIssueStep1 = true;
                    this.clearErrors();
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({
                                only_assign_issue: true,
                                issue_id: this.assignIssueModalSelection,
                                publication_id: this.pubState.id,
                                active_subtab: this.pubTab,
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.applyPublicationResponse(data, false);
                            this.assignIssueModalOpen = false;
                            this.showToast(data.message || 'Issue assigned.');
                            if (data.open_publish_modal) {
                                this.openPublishModal(false);
                            }
                        } else {
                            this.handleApiError(data, 'Failed to assign issue.');
                        }
                    } catch (e) {
                        console.error(e);
                        this.showToast('An error occurred while assigning issue.', 'error');
                    }
                    this.isAssigningIssueStep1 = false;
                },

                openPublishModal(forceImmediate = false) {
                    this.publishForceImmediate = Boolean(forceImmediate);
                    this.publishModalOpen = true;
                },

                async confirmPublish() {
                    const url = config?.publicationUrls?.publish;
                    if (!url || this.isPublishingLifecycle) return;
                    this.isPublishingLifecycle = true;
                    this.clearErrors();
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({
                                publication_id: this.pubState.id,
                                immediate: this.isImmediatePublishTarget,
                                active_subtab: this.pubTab,
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.publishModalOpen = false;
                            this.applyPublicationResponse(data, false);
                            this.showToast(data.message || 'Publication updated.');
                        } else {
                            this.handleApiError(data, 'Failed to publish submission.');
                        }
                    } catch (e) {
                        console.error(e);
                        this.showToast('An error occurred while publishing.', 'error');
                    }
                    this.isPublishingLifecycle = false;
                },

                openUnscheduleModal() {
                    this.unscheduleModalOpen = true;
                },

                async confirmUnschedule() {
                    const url = config?.publicationUrls?.unschedule;
                    if (!url || this.isPublishingLifecycle) return;
                    this.isPublishingLifecycle = true;
                    this.clearErrors();
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({
                                publication_id: this.pubState.id,
                                active_subtab: this.pubTab,
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.unscheduleModalOpen = false;
                            this.applyPublicationResponse(data, false);
                            this.showToast(data.message || 'Publication unscheduled.');
                        } else {
                            this.handleApiError(data, 'Failed to unschedule.');
                        }
                    } catch (e) {
                        console.error(e);
                        this.showToast('An error occurred while unscheduling.', 'error');
                    }
                    this.isPublishingLifecycle = false;
                },

                openUnpublishModal() {
                    this.unpublishModalOpen = true;
                },

                async confirmUnpublish() {
                    const url = config?.publicationUrls?.unpublish;
                    if (!url || this.isPublishingLifecycle) return;
                    this.isPublishingLifecycle = true;
                    this.clearErrors();
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({
                                publication_id: this.pubState.id,
                                active_subtab: this.pubTab,
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.unpublishModalOpen = false;
                            this.applyPublicationResponse(data, false);
                            this.showToast(data.message || 'Publication unpublished.');
                        } else {
                            this.handleApiError(data, 'Failed to unpublish.');
                        }
                    } catch (e) {
                        console.error(e);
                        this.showToast('An error occurred while unpublishing.', 'error');
                    }
                    this.isPublishingLifecycle = false;
                },

                async saveTitleAbstract() {
                    const url = config?.publicationUrls?.titleUpdate;
                    if (!url || this.savingStates.title === 'saving') return;
                    this.savingStates.title = 'saving';
                    this.clearErrors();

                    const abstractHtml = window.publicationAbstractEditor
                        ? window.publicationAbstractEditor.getData()
                        : (document.getElementById('publicationAbstract')?.value ?? this.pubState.abstract ?? '');

                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({
                                publication_id: this.pubState.id,
                                title: this.pubState.title,
                                subtitle: this.pubState.subtitle,
                                abstract: abstractHtml,
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.applyPublicationResponse(data, false);
                            this.markSaved('title');
                            this.showToast(data.message || 'Title and abstract saved.');
                        } else {
                            this.savingStates.title = 'idle';
                            this.handleApiError(data, 'Failed to save title and abstract.');
                        }
                    } catch (e) {
                        console.error(e);
                        this.savingStates.title = 'idle';
                        this.showToast('An error occurred while saving.', 'error');
                    }
                },

                openContributorModal(contributor = null) {
                    this.editingContributor = contributor;
                    if (contributor) {
                        this.contributorForm = {
                            given_name: contributor.given_name || contributor.first_name || '',
                            family_name: contributor.family_name || contributor.last_name || '',
                            email: contributor.email || '',
                            affiliation: contributor.affiliation || '',
                            country: contributor.country || '',
                            orcid: contributor.orcid || '',
                            user_group_id: contributor.user_group_id || 'author',
                            is_corresponding: Boolean(contributor.is_corresponding),
                            include_in_browse: contributor.include_in_browse !== undefined ? Boolean(contributor.include_in_browse) : true,
                        };
                    } else {
                        this.contributorForm = {
                            given_name: '',
                            family_name: '',
                            email: '',
                            affiliation: '',
                            country: '',
                            orcid: '',
                            user_group_id: 'author',
                            is_corresponding: false,
                            include_in_browse: true,
                        };
                    }
                    this.contributorModalOpen = true;
                },

                closeContributorModal() {
                    this.contributorModalOpen = false;
                    this.editingContributor = null;
                    this.isSavingContributor = false;
                },

                async saveContributor() {
                    if (this.isSavingContributor) return;
                    const isEdit = Boolean(this.editingContributor?.id);
                    const url = isEdit
                        ? config?.publicationUrls?.contributorUpdateTemplate?.replace('__AUTHOR_ID__', this.editingContributor.id)
                        : config?.publicationUrls?.contributorStore;
                    if (!url) return;

                    this.isSavingContributor = true;
                    this.clearErrors();
                    try {
                        const res = await fetch(url, {
                            method: isEdit ? 'PUT' : 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({
                                publication_id: this.pubState.id,
                                given_name: this.contributorForm.given_name,
                                family_name: this.contributorForm.family_name,
                                email: this.contributorForm.email,
                                affiliation: this.contributorForm.affiliation,
                                country: this.contributorForm.country,
                                orcid: this.contributorForm.orcid,
                                user_group_id: this.contributorForm.user_group_id || 'author',
                                is_corresponding: Boolean(this.contributorForm.is_corresponding),
                                include_in_browse: Boolean(this.contributorForm.include_in_browse),
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.applyPublicationResponse(data, false);
                            this.closeContributorModal();
                            this.showToast(data.message || 'Contributor saved.');
                        } else {
                            this.handleApiError(data, 'Failed to save contributor.');
                        }
                    } catch (e) {
                        console.error(e);
                        this.showToast('An error occurred while saving contributor.', 'error');
                    }
                    this.isSavingContributor = false;
                },

                async deleteContributor(authorId) {
                    if (!confirm('Remove this contributor?')) return;
                    const url = config?.publicationUrls?.contributorDestroyTemplate?.replace('__AUTHOR_ID__', authorId);
                    if (!url) return;
                    this.clearErrors();
                    try {
                        const res = await fetch(url, {
                            method: 'DELETE',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({ publication_id: this.pubState.id })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.applyPublicationResponse(data, false);
                            this.showToast(data.message || 'Contributor removed.');
                        } else {
                            this.handleApiError(data, 'Failed to remove contributor.');
                        }
                    } catch (e) {
                        console.error(e);
                        this.showToast('An error occurred while removing contributor.', 'error');
                    }
                },

                openReorderModal() {
                    this.reorderList = JSON.parse(JSON.stringify(this.allAuthors || []));
                    this.reorderModalOpen = true;
                },

                moveUp(index) {
                    if (index > 0) {
                        const temp = this.reorderList[index];
                        this.reorderList[index] = this.reorderList[index - 1];
                        this.reorderList[index - 1] = temp;
                    }
                },

                moveDown(index) {
                    if (index < this.reorderList.length - 1) {
                        const temp = this.reorderList[index];
                        this.reorderList[index] = this.reorderList[index + 1];
                        this.reorderList[index + 1] = temp;
                    }
                },

                async saveOrder() {
                    const url = config?.publicationUrls?.contributorsReorder;
                    if (!url || this.isSavingOrder) return;
                    this.isSavingOrder = true;
                    this.clearErrors();
                    const order = this.reorderList.map(a => a.id);
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({
                                publication_id: this.pubState.id,
                                order,
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.applyPublicationResponse(data, false);
                            this.reorderModalOpen = false;
                            this.showToast(data.message || 'Contributors order updated.');
                        } else {
                            this.handleApiError(data, 'Failed to save order.');
                        }
                    } catch (e) {
                        console.error(e);
                        this.showToast('An error occurred while reordering contributors.', 'error');
                    }
                    this.isSavingOrder = false;
                },

                async saveMetadata() {
                    const url = config?.publicationUrls?.metadataUpdate;
                    if (!url || this.savingStates.metadata === 'saving') return;
                    this.savingStates.metadata = 'saving';
                    this.clearErrors();

                    const keywords = Array.isArray(window.__publicationKeywords)
                        ? window.__publicationKeywords
                        : (Array.isArray(this.pubState.keywords) ? this.pubState.keywords : []);

                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({
                                publication_id: this.pubState.id,
                                keywords,
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.applyPublicationResponse(data, false);
                            this.markSaved('metadata');
                            this.showToast(data.message || 'Metadata updated.');
                        } else {
                            this.savingStates.metadata = 'idle';
                            this.handleApiError(data, 'Failed to update metadata.');
                        }
                    } catch (e) {
                        console.error(e);
                        this.savingStates.metadata = 'idle';
                        this.showToast('An error occurred while saving metadata.', 'error');
                    }
                },

                async saveReferences() {
                    const url = config?.publicationUrls?.referencesUpdate;
                    if (!url || this.savingStates.references === 'saving') return;
                    this.savingStates.references = 'saving';
                    this.clearErrors();
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({
                                publication_id: this.pubState.id,
                                references: this.pubState.references || '',
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.applyPublicationResponse(data, false);
                            this.markSaved('references');
                            this.showToast(data.message || 'References updated.');
                        } else {
                            this.savingStates.references = 'idle';
                            this.handleApiError(data, 'Failed to update references.');
                        }
                    } catch (e) {
                        console.error(e);
                        this.savingStates.references = 'idle';
                        this.showToast('An error occurred while saving references.', 'error');
                    }
                },

                addFunder() {
                    if (this.pubState.status === 3) return;
                    if (!Array.isArray(this.pubState.funding_info)) {
                        this.pubState.funding_info = [];
                    }
                    this.pubState.funding_info.push({ funder_name: '', funder_doi: '', award_number: '' });
                },

                removeFunder(index) {
                    if (this.pubState.status === 3) return;
                    if (Array.isArray(this.pubState.funding_info)) {
                        this.pubState.funding_info.splice(index, 1);
                    }
                },

                async saveLicense() {
                    const url = config?.publicationUrls?.licenseUpdate;
                    if (!url || this.savingStates.license === 'saving') return;
                    this.savingStates.license = 'saving';
                    this.clearErrors();
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({
                                publication_id: this.pubState.id,
                                copyright_holder: this.pubState.copyright_holder || null,
                                copyright_year: this.pubState.copyright_year || null,
                                license_url: this.pubState.license_url || null,
                                funding_info: JSON.stringify(this.pubState.funding_info || []),
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.applyPublicationResponse(data, false);
                            this.markSaved('license');
                            this.showToast(data.message || 'Permissions and disclosure updated.');
                        } else {
                            this.savingStates.license = 'idle';
                            this.handleApiError(data, 'Failed to save permissions and disclosure.');
                        }
                    } catch (e) {
                        console.error(e);
                        this.savingStates.license = 'idle';
                        this.showToast('An error occurred while saving permissions.', 'error');
                    }
                },

                async saveIssue(event) {
                    const url = config?.publicationUrls?.issueAssign;
                    if (!url || this.savingStates.issue === 'saving') return;
                    this.savingStates.issue = 'saving';
                    this.clearErrors();

                    const formData = new FormData(event.target);
                    formData.append('publication_id', this.pubState.id || '');
                    formData.append('active_subtab', 'issue');

                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: formData
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.coverPreview = '';
                            const coverInput = document.getElementById('cover_image');
                            if (coverInput) coverInput.value = '';
                            this.applyPublicationResponse(data, false);
                            this.markSaved('issue');
                            this.showToast(data.message || 'Issue details saved.');
                        } else {
                            this.savingStates.issue = 'idle';
                            this.handleApiError(data, 'Failed to save issue details.');
                        }
                    } catch (e) {
                        console.error(e);
                        this.savingStates.issue = 'idle';
                        this.showToast('An error occurred while saving issue details.', 'error');
                    }
                },

                async deleteCoverImage() {
                    if (this.pubState.status === 3) return;
                    if (!this.pubState.has_cover_image) {
                        this.coverPreview = '';
                        const ci = document.getElementById('cover_image');
                        if (ci) ci.value = '';
                        return;
                    }
                    if (!confirm('Delete cover image?')) return;
                    const url = config?.publicationUrls?.coverDelete;
                    if (!url) return;
                    try {
                        const res = await fetch(url, {
                            method: 'DELETE',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({ publication_id: this.pubState.id })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.coverPreview = '';
                            this.pubState.cover_image_url = '';
                            this.pubState.has_cover_image = false;
                            const ci = document.getElementById('cover_image');
                            if (ci) ci.value = '';
                            this.showToast(data.message || 'Cover image removed.');
                        } else {
                            this.handleApiError(data, 'Failed to remove cover image.');
                        }
                    } catch (e) {
                        console.error(e);
                        this.showToast('An error occurred while removing cover image.', 'error');
                    }
                },

                async assignDoi() {
                    if (this.pubState.status === 3 || !this.doiEnabled || this.isAssigningDoi) return;
                    if (!confirm('Are you sure you want to assign a DOI to this publication?')) return;
                    const url = config?.publicationUrls?.doiAssign;
                    if (!url) return;
                    this.isAssigningDoi = true;
                    this.clearErrors();
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({ publication_id: this.pubState.id })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.pubState.doi = data.doi || '';
                            this.pubState.doi_suffix = data.doi_suffix || '';
                            this.doiSuffixInput = this.pubState.doi_suffix;
                            this.showToast(data.message || 'DOI assigned successfully.');
                        } else {
                            this.handleApiError(data, 'Failed to assign DOI.');
                        }
                    } catch (e) {
                        console.error(e);
                        this.showToast('An error occurred while assigning DOI.', 'error');
                    }
                    this.isAssigningDoi = false;
                },

                async clearDoi() {
                    if (this.pubState.status === 3 || this.isClearingDoi) return;
                    if (!confirm('Are you sure you want to clear the DOI? This action cannot be undone if the DOI has been registered.')) return;
                    const url = config?.publicationUrls?.doiClear;
                    if (!url) return;
                    this.isClearingDoi = true;
                    this.clearErrors();
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({ publication_id: this.pubState.id })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.pubState.doi = '';
                            this.pubState.doi_suffix = '';
                            this.doiSuffixInput = '';
                            this.showToast(data.message || 'DOI cleared successfully.');
                        } else {
                            this.handleApiError(data, 'Failed to clear DOI.');
                        }
                    } catch (e) {
                        console.error(e);
                        this.showToast('An error occurred while clearing DOI.', 'error');
                    }
                    this.isClearingDoi = false;
                },

                async saveDoiSuffix() {
                    if (this.pubState.status === 3 || this.pubState.doi || this.isSavingDoiSuffix) return;
                    const url = config?.publicationUrls?.doiSuffix;
                    if (!url) return;
                    this.isSavingDoiSuffix = true;
                    this.clearErrors();
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({
                                publication_id: this.pubState.id,
                                doi_suffix: this.doiSuffixInput || null,
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.applyPublicationResponse(data, false);
                            this.showToast(data.message || 'DOI suffix saved.');
                        } else {
                            this.handleApiError(data, 'Failed to save DOI suffix.');
                        }
                    } catch (e) {
                        console.error(e);
                        this.showToast('An error occurred while saving DOI suffix.', 'error');
                    }
                    this.isSavingDoiSuffix = false;
                },

                openFileModal(stage = null) {
                    console.log('[SW-DEBUG] openFileModal called with stage:', stage);
                    if (stage) {
                        this.uploadStage = stage;
                    }
                    this.fileModalOpen = true;
                    console.log('[SW-DEBUG] fileModalOpen set to:', this.fileModalOpen);
                },

                openAssignEditorModal() {
                    console.log('[SW-DEBUG] openAssignEditorModal called');
                    this.resetEditorModal();
                    this.assignEditorModalOpen = true;
                    console.log('[SW-DEBUG] assignEditorModalOpen set to:', this.assignEditorModalOpen);
                },

                openParticipantModal(stage) {
                    console.log('[SW-DEBUG] openParticipantModal called with stage:', stage);
                    this.participantModalStage = stage;
                    this.resetParticipantModal();
                    this.participantModalOpen = true;
                    console.log('[SW-DEBUG] participantModalOpen set to:', this.participantModalOpen);
                },

                resetParticipantModal() {
                    this.selectedParticipant = null;
                    this.participantSearch = '';
                    this.participantRoleFilter = this.getDefaultRoleFilter(this.participantModalStage);
                },

                getDefaultRoleFilter(stage) {
                    const defaults = {
                        'review': 'Reviewer',
                        'copyediting': 'Copyeditor',
                        'production': 'Layout Editor'
                    };
                    return defaults[stage] || '';
                },

                selectParticipant(participant) {
                    this.selectedParticipant = participant;
                },

                getParticipantsForStage(stage) {
                    if (!stage) {
                        return [];
                    }
                    // Return appropriate participants based on stage
                    // This data should be passed from backend controller
                    return this.allParticipants[stage] || [];
                },

                openDraftFilesModal() {
                    this.draftFilesModalOpen = true;
                },

                fileModalOpen: false,
                discussionModalOpen: false,
                fileWizardOpen: false,
                wizardUploadProgress: 0,
                wizardIsUploading: false,
                uploadStage: config?.defaultStage || 'submission',
                discussionStageId: config?.stageId || 1,

                // Author Review View State
                selectedAuthorRound: parseInt(new URLSearchParams(window.location.search).get('round')) || config?.currentReviewRound || config?.maxReviewRound || 1,
                setAuthorRound(roundNum) {
                    this.selectedAuthorRound = parseInt(roundNum);
                    const url = new URL(window.location.href);
                    url.searchParams.set('round', roundNum);
                    window.history.replaceState({}, '', url);
                },
                showDecisionModal: false,
                selectedDecision: null,
                revisionUploadModalOpen: false,

                // Editor Review View State (Multi-Round)
                selectedRoundNumber: new URLSearchParams(window.location.search).get('round') || config?.maxReviewRound || 1,
                selectedEditorRound: new URLSearchParams(window.location.search).get('round') || config?.maxReviewRound || 1,
                newRoundModalOpen: false,
                newRoundFiles: [],
                newRoundSelectedFiles: [],
                newRoundHasUploadedFile: false,
                newRoundIsLoading: false,
                newRoundIsSubmitting: false,

                // Accept Submission Modal State
                acceptModalOpen: false,
                acceptSendEmail: true,
                acceptEmailBody: '',
                acceptFiles: [],
                acceptSelectedFiles: [],
                acceptIsLoading: false,
                acceptIsSubmitting: false,
                acceptEditorInstance: null,

                // Assign Editor Modal State
                assignEditorModalOpen: false,
                editorSearch: '',
                editorRoleFilter: 'Editor',
                allEditors: config?.potentialEditors || [],
                selectedEditor: null,
                editorRole: 'editor',
                isSearchingEditors: false, // kept for compatibility if needed

                // Participant Assignment Modal State
                participantModalOpen: false,
                participantModalStage: null,
                participantSearch: '',
                participantRoleFilter: '',
                allParticipants: config?.potentialParticipants || {},
                selectedParticipant: null,

                // Assign Reviewer Modal State (Wide Modal)
                assignReviewerModalOpen: false,
                assignReviewerSearch: '',
                assignReviewerIsSearching: false,
                assignReviewerResults: [],
                selectedReviewerForAssign: null,
                assignReviewMethod: '{{ $journal->review_mode ?? "double_blind" }}',
                assignReviewFormId: '',
                assignResponseDueDate: '{{ \Carbon\Carbon::now()->addWeeks((int) ($journal->review_response_weeks ?? 2))->format("Y-m-d") }}',
                assignReviewDueDate: '{{ \Carbon\Carbon::now()->addWeeks((int) ($journal->review_completion_weeks ?? 4))->format("Y-m-d") }}',
                assignReviewerSubmitting: false,

                get filteredEditors() {
                    let editors = this.allEditors;

                    // Konversi object ke array jika key non-sequential ter-encode sebagai object
                    if (editors && typeof editors === 'object' && !Array.isArray(editors)) {
                        editors = Object.values(editors);
                    }

                    if (!Array.isArray(editors)) {
                        return [];
                    }

                    // Text Search
                    if (this.editorSearch) {
                        const search = this.editorSearch.toLowerCase();
                        editors = editors.filter(e => {
                            const name = (e.name || '').toLowerCase();
                            const email = (e.email || '').toLowerCase();
                            return name.includes(search) || email.includes(search);
                        });
                    }

                    // Role Filter
                    if (this.editorRoleFilter) {
                        const filterVal = this.editorRoleFilter.toLowerCase();
                        editors = editors.filter(e =>
                            e.role_names && Array.isArray(e.role_names) && e.role_names.some(role => role && role.toLowerCase().includes(filterVal))
                        );
                    }

                    return editors;
                },

                get filteredParticipants() {
                    let participants = this.getParticipantsForStage(this.participantModalStage);
                    
                    // Convert object to array if needed
                    if (participants && typeof participants === 'object' && !Array.isArray(participants)) {
                        participants = Object.values(participants);
                    }
                    
                    if (!Array.isArray(participants)) {
                        return [];
                    }
                    
                    // Text search filter
                    if (this.participantSearch) {
                        const search = this.participantSearch.toLowerCase();
                        participants = participants.filter(p => {
                            const name = (p.name || '').toLowerCase();
                            const email = (p.email || '').toLowerCase();
                            return name.includes(search) || email.includes(search);
                        });
                    }
                    
                    // Role filter
                    if (this.participantRoleFilter) {
                        const filterVal = this.participantRoleFilter.toLowerCase();
                        participants = participants.filter(p =>
                            p.role_names && Array.isArray(p.role_names) && 
                            p.role_names.some(role => role && role.toLowerCase().includes(filterVal))
                        );
                    }
                    
                    return participants;
                },


                // Deprecated AJAX search (but kept just in case we need it later, or aliases to local filter)
                async searchEditors() {
                    // No-op: filtering is now computed local
                },

                selectEditor(editor) {
                    this.selectedEditor = editor;
                    // Dont clear search so list remains stable
                },

                resetEditorModal() {
                    this.selectedEditor = null;
                    this.editorSearch = '';
                    this.editorRoleFilter = 'Editor';
                },

                openAssignReviewerModal() {
                    console.log('[SW-DEBUG] openAssignReviewerModal called');
                    this.resetAssignReviewerModal();
                    this.assignReviewerModalOpen = true;
                    this.searchReviewersForAssign();
                },

                resetAssignReviewerModal() {
                    this.selectedReviewerForAssign = null;
                    this.assignReviewerSearch = '';
                    this.assignReviewerResults = [];
                    this.assignReviewerIsSearching = false;
                    this.assignReviewerSubmitting = false;
                    this.assignReviewMethod = '{{ $journal->review_mode ?? "double_blind" }}';
                    this.assignResponseDueDate = '{{ \Carbon\Carbon::now()->addWeeks((int) ($journal->review_response_weeks ?? 2))->format("Y-m-d") }}';
                    this.assignReviewDueDate = '{{ \Carbon\Carbon::now()->addWeeks((int) ($journal->review_completion_weeks ?? 4))->format("Y-m-d") }}';
                },

                async searchReviewersForAssign() {
                    this.assignReviewerIsSearching = true;
                    try {
                        const roundNum = new URLSearchParams(window.location.search).get('round') || this.selectedRoundNumber || this.selectedEditorRound || config?.maxReviewRound || 1;
                        let url = `${config.searchReviewersUrl}?submission_id={{ $submission->id }}&round=${roundNum}`;
                        if (this.assignReviewerSearch && this.assignReviewerSearch.length > 0) {
                            url += `&q=${encodeURIComponent(this.assignReviewerSearch)}`;
                        }
                        const response = await fetch(url, {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        });
                        if (!response.ok) {
                            console.error('Reviewer search failed:', response.status, response.statusText);
                            this.assignReviewerResults = [];
                            return;
                        }
                        this.assignReviewerResults = await response.json();
                    } catch (error) {
                        console.error('Search failed:', error);
                    } finally {
                        this.assignReviewerIsSearching = false;
                    }
                },

                selectReviewerForAssign(reviewer) {
                    this.selectedReviewerForAssign = reviewer;
                },
                selectedReviewer: null,
                reviewerSearch: '',
                reviewerResults: [],
                reviewMethod: 'double_blind',
                responseDueDate: '',
                reviewDueDate: '',
                isSearching: false,

                // Discussion Wizard State
                discussionFiles: [],
                wizardStep: 1,
                tempUploadedFile: null,

                // CKEditor
                editorInstance: null,
                messageBody: '',

                // Editorial Decision Modals
                sendToReviewModalOpen: false,
                availableFiles: [],
                selectedFilesForPromotion: [],
                isLoadingFiles: false,

                // Copyediting Stage Modals
                draftFilesModalOpen: false,
                sendToProductionModalOpen: false,
                productionSendEmail: true,
                productionEmailBody: '',
                productionSelectedFiles: [],
                productionIsLoading: false,
                productionIsSubmitting: false,
                productionEditorInstance: null,

                // Accept Skip Review Modal
                skipReviewModalOpen: false,
                skipReviewNotes: '',

                // Decline Modal
                declineModalOpen: false,
                declineReason: '',
                showActivityLog: false,
                notifyAuthor: true,

                // Request Revisions Modal (OJS 3.3 Style)
                revisionModalOpen: false,
                revisionNewRound: false,
                revisionSendEmail: true,
                revisionEmailBody: '',
                revisionAttachments: [],
                revisionSelectedFiles: [],
                revisionIsLoadingFiles: false,
                revisionIsSubmitting: false,
                revisionEditorInstance: null,
                revisionUploadedFiles: [],
                
                // Galley Modal State
                galleyModalOpen: false,
                isSubmitting: false,

                // Edit File Name Modal (OJS 3 Style)
                editFileModalOpen: false,
                editFileId: null,
                editFileName: '',
                editFileSubmitting: false,

                // Information Center Modal (History & Notes - OJS 3 Style)
                fileInfoModalOpen: false,
                fileInfoFileId: null,
                fileInfoFileName: '',
                fileInfoTab: 'history',
                fileInfoLoading: false,
                fileInfoHistory: [],
                fileInfoNotes: [],
                newNoteText: '',
                newNoteSubmitting: false,
                editingGalley: null,
                galleyLabel: '',
                galleyLocale: 'en',
                galleyUrlPath: '',
                isRemote: false,
                remoteUrl: '',
                selectedFile: null,
                selectedFileName: '',
                errors: {},
                
                // Edit Review Assignment State
                editReviewModalOpen: false,
                editReviewAssignment: null,
                editReviewMethod: 'double_blind',
                editReviewFormId: '',
                editResponseDueDate: '',
                editReviewDueDate: '',
                editIsSubmitting: false,

                openEditReviewModal(assignment) {
                    this.editReviewAssignment = assignment;
                    this.editReviewMethod = assignment.review_method;
                    this.editReviewFormId = assignment.review_form_id || '';
                    this.editResponseDueDate = assignment.response_due_date ? new Date(assignment.response_due_date).toISOString().split('T')[0] : '';
                    this.editReviewDueDate = assignment.due_date ? new Date(assignment.due_date).toISOString().split('T')[0] : '';
                    this.editReviewModalOpen = true;
                },

                async submitEditReview() {
                    this.editIsSubmitting = true;
                    try {
                        const response = await fetch(`{{ route('journal.workflow.review-assignment.update', ['journal' => $journal->slug, 'reviewAssignment' => '__ID__']) }}`.replace('__ID__', this.editReviewAssignment.id), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken
                            },
                            body: JSON.stringify({
                                due_date: this.editReviewDueDate,
                                response_due_date: this.editResponseDueDate,
                                review_method: this.editReviewMethod,
                                review_form_id: this.editReviewFormId
                            })
                        });
                        const data = await response.json();
                        if (response.ok) {
                            window.location.reload();
                        } else {
                            alert(data.message || '{{ $isId ? 'Gagal memperbarui penugasan ulasan.' : 'Failed to update review assignment.' }}');
                        }
                    } catch (e) {
                        console.error(e);
                        alert('{{ $isId ? 'Terjadi kesalahan saat memperbarui penugasan ulasan.' : 'An error occurred while updating the review assignment.' }}');
                    }
                    this.editIsSubmitting = false;
                },



                toggleAcceptFile(fileId) {
                    const idx = this.acceptSelectedFiles.indexOf(fileId);
                    if (idx > -1) {
                        this.acceptSelectedFiles.splice(idx, 1);
                    } else {
                        this.acceptSelectedFiles.push(fileId);
                    }
                },

                openAcceptModal() {
                    this.acceptModalOpen = true;
                    this.acceptSendEmail = true;
                    this.acceptEmailBody = this.getAcceptEmailTemplate();
                    this.loadAcceptFiles();
                    this.$nextTick(() => this.initAcceptEditor());
                },

                getAcceptEmailTemplate() {
                    if (config?.emailTemplates?.EDITOR_DECISION_ACCEPT?.body_html) {
                        return config.emailTemplates.EDITOR_DECISION_ACCEPT.body_html;
                    }
                    const jUrl = config.journalUrl || '#';
                    const subUrl = config.submissionUrl || '#';
                    @if($isId)
                    return `<p>Yth. ${config.authorName},</p>
                            <p>Dengan senang hati kami informasikan bahwa naskah Anda <strong>"${config.submissionTitle}"</strong> telah diterima untuk diterbitkan di <strong><a href="${jUrl}" target="_blank" style="color: #2563eb; text-decoration: underline; font-weight: 600;">${config.journalName}</a></strong>.</p>
                            <p>Kami akan melanjutkan ke tahap Penyuntingan/Produksi.</p>
                            <p>Terima kasih telah mengirimkan karya Anda kepada kami.</p>
                            <p><a href="${jUrl}" target="_blank" style="color: #2563eb; text-decoration: underline; font-weight: 600;">${config.journalName}</a></p>
                            <p><a href="${subUrl}" target="_blank" style="color: #2563eb; text-decoration: underline;">${subUrl}</a></p>`;
                    @else
                    return `<p>Dear ${config.authorName},</p>
                            <p>We are pleased to inform you that your submission <strong>"${config.submissionTitle}"</strong> has been accepted for publication in <strong><a href="${jUrl}" target="_blank" style="color: #2563eb; text-decoration: underline; font-weight: 600;">${config.journalName}</a></strong>.</p>
                            <p>We will now proceed to the Copyediting/Production stage.</p>
                            <p>Thank you for submitting your work to us.</p>
                            <p><a href="${jUrl}" target="_blank" style="color: #2563eb; text-decoration: underline; font-weight: 600;">${config.journalName}</a></p>
                            <p><a href="${subUrl}" target="_blank" style="color: #2563eb; text-decoration: underline;">${subUrl}</a></p>`;
                    @endif
                },

                async loadAcceptFiles() {
                    this.acceptIsLoading = true;
                    try {
                        const res = await fetch(config.promotableFilesUrl);
                        const data = await res.json();
                        this.acceptFiles = data.files || [];
                        this.acceptSelectedFiles = this.acceptFiles.map(f => f.id);
                    } catch (e) {
                        console.error(e);
                    }
                    this.acceptIsLoading = false;
                },

                initAcceptEditor() {
                    if (this.acceptEditorInstance) {
                        this.acceptEditorInstance.setData(this.acceptEmailBody);
                        return;
                    }
                    const editorEl = document.querySelector('#accept-email-editor');
                    if (!editorEl) return;

                    ClassicEditor
                        .create(editorEl, {
                            simpleUpload: {
                                uploadUrl: config.uploadImageUrl,
                                headers: {
                                    'X-CSRF-TOKEN': config.csrfToken
                                }
                            }
                        })
                        .then(editor => {
                            this.acceptEditorInstance = editor;
                            editor.setData(this.acceptEmailBody);
                            editor.model.document.on('change:data', () => {
                                this.acceptEmailBody = editor.getData();
                            });
                        })
                        .catch(err => console.error(err));
                },

                async loadRevisionFilesForNewRound() {
                    this.newRoundIsLoading = true;
                    try {
                        const res = await fetch(config.revisionFilesUrl);
                        this.newRoundFiles = await res.json();
                        this.newRoundSelectedFiles = this.newRoundFiles.map(f => f.id);
                    } catch (e) {
                        console.error('Failed to load revision files:', e);
                    }
                    this.newRoundIsLoading = false;
                },

                toggleNewRoundFile(fileId) {
                    const idx = this.newRoundSelectedFiles.indexOf(fileId);
                    if (idx > -1) {
                        this.newRoundSelectedFiles.splice(idx, 1);
                    } else {
                        this.newRoundSelectedFiles.push(fileId);
                    }
                },

                isNewRoundFileSelected(fileId) {
                    return this.newRoundSelectedFiles.includes(fileId);
                },

                openNewRoundModal() {
                    this.newRoundModalOpen = true;
                    this.loadRevisionFilesForNewRound();
                },

                resetNewRoundModal() {
                    this.newRoundModalOpen = false;
                    this.newRoundFiles = [];
                    this.newRoundSelectedFiles = [];
                    this.newRoundHasUploadedFile = false;
                    this.newRoundIsSubmitting = false;
                },

                // ==================== SEND TO PRODUCTION MODAL ====================
                openSendToProductionModal() {
                    this.sendToProductionModalOpen = true;
                    this.productionSendEmail = true;
                    this.productionEmailBody = this.getProductionEmailTemplate();
                    this.$nextTick(() => this.initProductionEditor());
                },

                getProductionEmailTemplate() {
                    if (config?.emailTemplates?.LAYOUT_REQUEST?.body_html) {
                        return config.emailTemplates.LAYOUT_REQUEST.body_html;
                    }
                    const submissionUrl = window.location.href;
                    @if($isId)
                    return `<p>Yth. ${config.authorName},</p>
                            <p>Penyuntingan naskah Anda, <strong>"${config.submissionTitle},"</strong> telah selesai. Kami sekarang akan mengirimkannya ke tahap produksi.</p>
                            <p><strong>URL Naskah:</strong> <a href="${submissionUrl}">${submissionUrl}</a></p>
                            <p>Jika Anda memiliki pertanyaan, silakan hubungi kami.</p>
                            <p>Salam hormat,<br>Tim Editorial ${config.journalName}</p>`;
                    @else
                    return `<p>Dear ${config.authorName},</p>
                            <p>The editing of your submission, <strong>"${config.submissionTitle},"</strong> is complete. We are now sending it to production.</p>
                            <p><strong>Submission URL:</strong> <a href="${submissionUrl}">${submissionUrl}</a></p>
                            <p>If you have any questions, please contact us.</p>
                            <p>Best regards,<br>The ${config.journalName} Editorial Team</p>`;
                    @endif
                },

                initProductionEditor() {
                    if (this.productionEditorInstance) {
                        this.productionEditorInstance.setData(this.productionEmailBody);
                        return;
                    }
                    const editorEl = document.querySelector('#production-email-editor');
                    if (!editorEl) return;

                    ClassicEditor
                        .create(editorEl, {
                            simpleUpload: {
                                uploadUrl: config.uploadImageUrl,
                                headers: {
                                    'X-CSRF-TOKEN': config.csrfToken
                                }
                            }
                        })
                        .then(editor => {
                            this.productionEditorInstance = editor;
                            editor.setData(this.productionEmailBody);
                            editor.model.document.on('change:data', () => {
                                this.productionEmailBody = editor.getData();
                            });
                        })
                        .catch(err => console.error(err));
                },

                toggleProductionFile(fileId) {
                    const idx = this.productionSelectedFiles.indexOf(fileId);
                    if (idx > -1) {
                        this.productionSelectedFiles.splice(idx, 1);
                    } else {
                        this.productionSelectedFiles.push(fileId);
                    }
                },

                isProductionFileSelected(fileId) {
                    return this.productionSelectedFiles.includes(fileId);
                },

                resetProductionModal() {
                    this.sendToProductionModalOpen = false;
                    this.productionSendEmail = true;
                    this.productionEmailBody = '';
                    this.productionSelectedFiles = [];
                    this.productionIsSubmitting = false;
                    if (this.productionEditorInstance) {
                        this.productionEditorInstance.destroy();
                        this.productionEditorInstance = null;
                    }
                },

                // Review Details Modal State
                reviewDetailsModalOpen: false,
                selectedReview: null,

                openReviewDetailsModal(review) {
                    this.selectedReview = review;
                    this.reviewDetailsModalOpen = true;
                },

                closeReviewDetailsModal() {
                    this.reviewDetailsModalOpen = false;
                    this.selectedReview = null;
                },

                // OJS 3 Sub-File Action Helper Methods
                openEditFileModal(fileId, fileName) {
                    this.editFileId = fileId;
                    this.editFileName = fileName;
                    this.editFileModalOpen = true;
                },

                async submitEditFileName() {
                    if (!this.editFileName.trim()) return;
                    this.editFileSubmitting = true;
                    try {
                        const response = await fetch(`/${config.journalSlug || '{{ $journal->slug }}'}/files/${this.editFileId}/name`, {
                            method: 'PUT',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({ file_name: this.editFileName })
                        });
                        const res = await response.json();
                        if (res.success) {
                            window.location.reload();
                        } else {
                            alert(res.message || 'Failed to update file name.');
                        }
                    } catch (e) {
                        console.error(e);
                        alert('An error occurred while updating file name.');
                    } finally {
                        this.editFileSubmitting = false;
                    }
                },

                async openFileInformationModal(fileId, fileName) {
                    this.fileInfoFileId = fileId;
                    this.fileInfoFileName = fileName;
                    this.fileInfoTab = 'history';
                    this.fileInfoModalOpen = true;
                    this.fileInfoLoading = true;
                    this.fileInfoHistory = [];
                    this.fileInfoNotes = [];
                    this.newNoteText = '';
                    
                    try {
                        const response = await fetch(`/${config.journalSlug || '{{ $journal->slug }}'}/files/${fileId}/info`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        const data = await response.json();
                        if (data.success) {
                            this.fileInfoHistory = data.history || [];
                            this.fileInfoNotes = data.notes || [];
                        }
                    } catch (e) {
                        console.error(e);
                    } finally {
                        this.fileInfoLoading = false;
                    }
                },

                async submitFileNote() {
                    if (!this.newNoteText.trim()) return;
                    this.newNoteSubmitting = true;
                    try {
                        const response = await fetch(`/${config.journalSlug || '{{ $journal->slug }}'}/files/${this.fileInfoFileId}/notes`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({ note: this.newNoteText })
                        });
                        const res = await response.json();
                        if (res.success && res.note) {
                            this.fileInfoNotes.unshift(res.note);
                            this.newNoteText = '';
                        } else {
                            alert(res.message || 'Failed to add note.');
                        }
                    } catch (e) {
                        console.error(e);
                        alert('An error occurred while adding note.');
                    } finally {
                        this.newNoteSubmitting = false;
                    }
                },




                async searchReviewers() {
                    if (this.reviewerSearch.length < 2) {
                        this.reviewerResults = [];
                        return;
                    }
                    this.isSearching = true;
                    try {
                        const url = new URL(config.searchReviewersUrl);
                        url.searchParams.append('q', this.reviewerSearch);
                        const res = await fetch(url.toString());
                        this.reviewerResults = await res.json();
                    } catch (e) {
                        console.error(e);
                    }
                    this.isSearching = false;
                },

                selectReviewer(reviewer) {
                    this.selectedReviewer = reviewer;
                    this.reviewerSearch = reviewer.name;
                    this.reviewerResults = [];
                },

                resetReviewerModal() {
                    this.selectedReviewer = null;
                    this.reviewerSearch = '';
                    this.reviewerResults = [];
                    this.reviewMethod = 'double_blind';
                    this.responseDueDate = '';
                    this.reviewDueDate = '';
                },

                initEditor() {
                    if (this.editorInstance) return;
                    ClassicEditor.create(document.querySelector('#discussion-editor'), {
                            simpleUpload: {
                                uploadUrl: config.uploadImageUrl,
                                headers: {
                                    'X-CSRF-TOKEN': config.csrfToken
                                }
                            }
                        }).then(editor => {
                            this.editorInstance = editor;
                            editor.model.document.on('change:data', () => {
                                this.messageBody = editor.getData();
                            });
                        })
                        .catch(error => {
                            console.error(error);
                        });
                },

                resetDiscussionForm() {
                    this.discussionFiles = [];
                    this.messageBody = '';
                    if (this.editorInstance) {
                        this.editorInstance.setData('');
                    }
                },

                submitDiscussion() {
                    if (!this.messageBody || this.messageBody.trim() === '') {
                        alert('{{ $isId ? 'Pesan wajib diisi' : 'Message is required' }}');
                        return;
                    }
                    document.querySelector('#discussion-form').submit();
                },

                handleFileUpload(event) {
                    const file = event.target.files[0];
                    if (!file) return;

                    let formData = new FormData();
                    formData.append('file', file);

                    this.wizardIsUploading = true;
                    this.wizardUploadProgress = 0;

                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', config.uploadFileUrl);
                    xhr.setRequestHeader('X-CSRF-TOKEN', config.csrfToken);

                    xhr.upload.onprogress = (e) => {
                        if (e.lengthComputable) {
                            this.wizardUploadProgress = Math.round((e.loaded / e.total) * 100);
                        }
                    };

                    xhr.onload = () => {
                        this.wizardIsUploading = false;
                        if (xhr.status >= 200 && xhr.status < 300) {
                            try {
                                const data = JSON.parse(xhr.responseText);
                                this.tempUploadedFile = data;
                                this.wizardStep = 2;
                            } catch (e) {
                                alert('{{ $isId ? 'Unggahan gagal: Respons tidak valid' : 'Upload failed: Invalid response' }}');
                            }
                        } else {
                            alert('{{ $isId ? 'Unggahan gagal: ' : 'Upload failed: ' }}' + xhr.statusText);
                        }
                    };

                    xhr.onerror = () => {
                        this.wizardIsUploading = false;
                        alert('{{ $isId ? 'Unggahan gagal' : 'Upload failed' }}');
                    };

                    xhr.send(formData);
                },

                completeWizard() {
                    if (this.tempUploadedFile) {
                        this.discussionFiles.push(this.tempUploadedFile);
                    }
                    this.wizardStep = 1;
                    this.tempUploadedFile = null;
                    this.fileWizardOpen = false;
                },

                addAnotherFile() {
                    if (this.tempUploadedFile) {
                        this.discussionFiles.push(this.tempUploadedFile);
                    }
                    this.wizardStep = 1;
                    this.tempUploadedFile = null;
                },

                async loadAvailableFiles() {
                    this.isLoadingFiles = true;
                    try {
                        const res = await fetch(config.availableFilesUrl);
                        const data = await res.json();
                        this.availableFiles = data.files;
                        // Pre-select all files by default
                        this.selectedFilesForPromotion = data.files.map(f => ({
                            id: f.id,
                            type: f.type
                        }));
                    } catch (e) {
                        console.error('Failed to load files:', e);
                    }
                    this.isLoadingFiles = false;
                },

                toggleFileSelection(file) {
                    const index = this.selectedFilesForPromotion.findIndex(f => f.id === file.id);
                    if (index > -1) {
                        this.selectedFilesForPromotion.splice(index, 1);
                    } else {
                        this.selectedFilesForPromotion.push({
                            id: file.id,
                            type: file.type
                        });
                    }
                },

                isFileSelected(file) {
                    return this.selectedFilesForPromotion.some(f => f.id === file.id);
                },

                openSendToReviewModal() {
                    this.sendToReviewModalOpen = true;
                    this.loadAvailableFiles();
                },

                openSkipReviewModal() {
                    this.skipReviewModalOpen = true;
                    this.loadAvailableFiles();
                },

                resetDeclineModal() {
                    this.declineReason = '';
                    this.notifyAuthor = true;
                },

                openRevisionModal() {
                    this.revisionModalOpen = true;
                    this.revisionNewRound = false;
                    this.revisionSendEmail = true;
                    this.revisionSelectedFiles = [];
                    this.revisionUploadedFiles = [];
                    this.loadRevisionAttachments();
                    this.$nextTick(() => this.initRevisionEditor());
                },

                async loadRevisionAttachments() {
                    this.revisionIsLoadingFiles = true;
                    try {
                        const res = await fetch(config.reviewerAttachmentsUrl);
                        const data = await res.json();
                        this.revisionAttachments = data.files || [];
                    } catch (e) {
                        console.error('Failed to load reviewer attachments:', e);
                    }
                    this.revisionIsLoadingFiles = false;
                },

                initRevisionEditor() {
                    if (this.revisionEditorInstance) return;
                    const editorEl = document.querySelector('#revision-email-editor');
                    if (!editorEl) return;

                    ClassicEditor
                        .create(editorEl, {
                            simpleUpload: {
                                uploadUrl: config.uploadImageUrl,
                                headers: {
                                    'X-CSRF-TOKEN': config.csrfToken
                                }
                            }
                        })
                        .then(editor => {
                            this.revisionEditorInstance = editor;
                            // Pre-fill with default template
                            const defaultBody = this.getDefaultRevisionEmailTemplate();
                            editor.setData(defaultBody);
                            this.revisionEmailBody = defaultBody;
                            editor.model.document.on('change:data', () => {
                                this.revisionEmailBody = editor.getData();
                            });
                        })
                        .catch(err => console.error(err));
                },

                getDefaultRevisionEmailTemplate() {
                    if (config?.emailTemplates?.EDITOR_DECISION_REVISIONS?.body_html) {
                        return config.emailTemplates.EDITOR_DECISION_REVISIONS.body_html;
                    }
                    @if($isId)
                    return `<p>Yth. ${config.firstAuthorName},</p>
                    <p>Kami telah mencapai keputusan terkait naskah Anda di <strong>${config.journalName}</strong>:</p>
                    <p><strong>Naskah:</strong> ${config.submissionTitle}</p>
                    <p><strong>ID Naskah:</strong> ${config.submissionCode}</p>
                    <hr>
                    <p><strong>Keputusan Kami: Diperlukan Revisi</strong></p>
                    <p>Berdasarkan umpan balik reviewer, kami meminta Anda untuk merevisi naskah Anda. Harap tanggapi setiap komentar reviewer dengan cermat dan kirimkan naskah revisi Anda melalui portal jurnal.</p>
                    <p>Komentar reviewer terlampir atau disertakan di bawah ini untuk referensi Anda.</p>
                    <hr>
                    <p>Jika Anda memiliki pertanyaan, jangan ragu untuk menghubungi kami.</p>
                    <p>Salam hormat,<br>Tim Editorial</p>`;
                    @else
                    return `<p>Dear ${config.firstAuthorName},</p>
                    <p>We have reached a decision regarding your submission to <strong>${config.journalName}</strong>:</p>
                    <p><strong>Submission:</strong> ${config.submissionTitle}</p>
                    <p><strong>Manuscript ID:</strong> ${config.submissionCode}</p>
                    <hr>
                    <p><strong>Our Decision: Revisions Required</strong></p>
                    <p>Based on the reviewers' feedback, we request that you revise your manuscript. Please address each
                        reviewer comment carefully and submit your revised manuscript through the journal portal.</p>
                    <p>The reviewer comments are attached or included below for your reference.</p>
                    <hr>
                    <p>If you have any questions, please do not hesitate to contact us.</p>
                    <p>Best regards,<br>The Editorial Team</p>`;
                    @endif
                },

                toggleRevisionFile(fileId) {
                    const index = this.revisionSelectedFiles.indexOf(fileId);
                    if (index > -1) {
                        this.revisionSelectedFiles.splice(index, 1);
                    } else {
                        this.revisionSelectedFiles.push(fileId);
                    }
                },

                isRevisionFileSelected(fileId) {
                    return this.revisionSelectedFiles.includes(fileId);
                },

                async uploadRevisionFile(event) {
                    const file = event.target.files[0];
                    if (!file) return;

                    let formData = new FormData();
                    formData.append('file', file);

                    try {
                        const res = await fetch(config.uploadDecisionFileUrl, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': config.csrfToken
                            },
                            body: formData
                        });
                        const data = await res.json();
                        this.revisionUploadedFiles.push(data);
                        this.revisionSelectedFiles.push(data.id);
                    } catch (err) {
                        alert('{{ $isId ? 'Unggahan gagal' : 'Upload failed' }}');
                    }
                    event.target.value = '';
                },

                resetRevisionModal() {
                    this.revisionModalOpen = false;
                    this.revisionNewRound = false;
                    this.revisionSendEmail = true;
                    this.revisionEmailBody = '';
                    this.revisionSelectedFiles = [];
                    this.revisionUploadedFiles = [];
                    if (this.revisionEditorInstance) {
                        this.revisionEditorInstance.destroy();
                        this.revisionEditorInstance = null;
                    }
                },

                // Galley Methods
                openAddGalley() {
                    this.resetGalleyForm();
                    this.galleyModalOpen = true;
                },

                openEditGalley(galley) {
                    this.resetGalleyForm();
                    this.editingGalley = galley;
                    this.galleyLabel = galley.label;
                    this.galleyLocale = galley.locale || 'en';
                    this.galleyUrlPath = galley.url_path || '';
                    this.isRemote = galley.is_remote || false;
                    this.remoteUrl = galley.url_remote || '';
                    this.galleyModalOpen = true;
                },

                resetGalleyForm() {
                    this.editingGalley = null;
                    this.galleyLabel = '';
                    this.galleyLocale = 'en';
                    this.galleyUrlPath = '';
                    this.isRemote = false;
                    this.remoteUrl = '';
                    this.selectedFile = null;
                    this.selectedFileName = '';
                    this.errors = {};
                    this.isSubmitting = false;
                    const fi = document.getElementById('galley-file-input');
                    if (fi) fi.value = '';
                },

                handleGalleyFileSelect(event) {
                    const file = event.target.files[0];
                    if (file) {
                        this.selectedFile = file;
                        this.selectedFileName = file.name;
                    }
                },

                async submitGalley() {
                    if (this.isSubmitting) return;
                    this.isSubmitting = true;
                    this.errors = {};

                    const formData = new FormData();
                    formData.append('label', this.galleyLabel);
                    formData.append('locale', this.galleyLocale);
                    formData.append('url_path', this.galleyUrlPath);
                    formData.append('is_remote', this.isRemote ? '1' : '0');

                    if (this.isRemote) {
                        formData.append('url_remote', this.remoteUrl);
                    } else if (this.selectedFile) {
                        formData.append('file', this.selectedFile);
                    }

                    try {
                        const isEdit = Boolean(this.editingGalley?.id);
                        const url = isEdit
                            ? config?.publicationUrls?.galleyUpdateTemplate?.replace('__GALLEY_ID__', this.editingGalley.id)
                            : config?.publicationUrls?.galleyStore;

                        if (isEdit) {
                            formData.append('_method', 'PUT');
                        }

                        const response = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': config.csrfToken,
                                'Accept': 'application/json',
                            },
                            body: formData
                        });

                        const data = await response.json();
                        if (response.ok && data.success) {
                            if (data.galley) {
                                if (isEdit) {
                                    this.galleys = this.galleys.map(g => g.id === data.galley.id ? data.galley : g);
                                } else {
                                    this.galleys.push(data.galley);
                                }
                            }
                            if (data.seo_analysis) {
                                this.seoAnalysis = data.seo_analysis;
                            }
                            this.galleyModalOpen = false;
                            this.resetGalleyForm();
                            this.showToast(data.message || 'Galley saved successfully.');
                        } else if (data.errors) {
                            this.errors = data.errors;
                        } else {
                            this.showToast(data.message || 'An error occurred while saving galley.', 'error');
                        }
                    } catch (e) {
                        console.error(e);
                        this.showToast('An error occurred while saving galley.', 'error');
                    }

                    this.isSubmitting = false;
                },

                async deleteGalley(galleyId) {
                    if (this.pubState?.status === 3) return;
                    if (!confirm('Are you sure you want to delete this galley?')) return;
                    const url = config?.publicationUrls?.galleyDestroyTemplate?.replace('__GALLEY_ID__', galleyId);
                    if (!url) return;
                    try {
                        const res = await fetch(url, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': config.csrfToken,
                                'Accept': 'application/json',
                            }
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.galleys = this.galleys.filter(g => g.id !== galleyId);
                            if (data.seo_analysis) {
                                this.seoAnalysis = data.seo_analysis;
                            }
                            this.showToast(data.message || 'Galley has been removed.');
                        } else {
                            this.handleApiError(data, 'Failed to delete galley.');
                        }
                    } catch (e) {
                        console.error(e);
                        this.showToast('An error occurred while deleting galley.', 'error');
                    }
                }
                };
            });
        }
        // Fallback: if Alpine already booted before alpine:init listener, register now
        if (window.Alpine && !window._submissionWorkflowRegistered) {
            registerSubmissionWorkflow();
            window._submissionWorkflowRegistered = true;
        }
    </script>

    {{-- Reviewer Selector Script --}}
    <script>
        function registerReviewerSelector() {
            Alpine.data('reviewerSelector', (journalId, submissionId, assignUrl) => ({
                showModal: false,
                view: 'list', // list, config
                search: '',
                reviewers: [],
                isLoading: false,
                // Config
                selectedReviewer: null,
                reviewMethod: 'double_blind',
                responseDueDate: '',
                reviewDueDate: '',

                openModal() {
                    this.showModal = true;
                    this.view = 'list';
                    this.fetchReviewers();
                },

                fetchReviewers() {
                    this.isLoading = true;
                    fetch(`/api/journal/${journalId}/reviewers?q=${this.search}`)
                        .then(res => res.json())
                        .then(data => {
                            this.reviewers = data;
                            this.isLoading = false;
                        });
                },

                selectReviewer(reviewer) {
                    this.selectedReviewer = reviewer;
                    // Default Dates
                    const today = new Date();
                    const response = new Date(today);
                    response.setDate(today.getDate() + 7);
                    const review = new Date(today);
                    review.setDate(today.getDate() + 28);

                    this.responseDueDate = response.toISOString().split('T')[0];
                    this.reviewDueDate = review.toISOString().split('T')[0];
                    this.reviewMethod = 'double_blind';

                    this.view = 'config';
                },

                confirmAssignment() {
                    if (!this.selectedReviewer) return;

                    fetch(assignUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                    .getAttribute('content')
                            },
                            body: JSON.stringify({
                                reviewer_id: this.selectedReviewer.id,
                                review_method: this.reviewMethod,
                                response_due_date: this.responseDueDate,
                                review_due_date: this.reviewDueDate
                            })
                        })
                        .then(res => {
                            if (res.ok) {
                                window.location.reload();
                            } else {
                                res.json().then(data => {
                                    alert(data.message || '{{ $isId ? 'Gagal menugaskan reviewer.' : 'Failed to assign reviewer.' }}');
                                }).catch(() => {
                                    alert('{{ $isId ? 'Gagal menugaskan reviewer.' : 'Failed to assign reviewer.' }}');
                                });
                            }
                        });
                }
            }));
        }
        // Guard: if not yet registered, try registering now (fallback)
        if (window.Alpine && !window._reviewerSelectorRegistered) {
            registerReviewerSelector();
            window._reviewerSelectorRegistered = true;
        }
    </script>
    <script>
        function initSubmissionWorkflowComponents() {
            if (typeof registerSubmissionWorkflow === "function" && !window._submissionWorkflowRegistered) {
                registerSubmissionWorkflow();
                window._submissionWorkflowRegistered = true;
            }
            if (typeof registerReviewerSelector === "function" && !window._reviewerSelectorRegistered) {
                registerReviewerSelector();
                window._reviewerSelectorRegistered = true;
            }
        }

        if (window.Alpine) {
            initSubmissionWorkflowComponents();
        } else {
            document.addEventListener("alpine:init", initSubmissionWorkflowComponents);
            document.addEventListener("livewire:init", initSubmissionWorkflowComponents);
        }
    </script>
    <div x-data="submissionWorkflow(window.submissionWorkflowConfig)">

        {{-- Global Toast Notifications --}}
        <div class="fixed top-4 right-4 z-[80] space-y-2 max-w-sm w-full pointer-events-none" aria-live="polite">
            <template x-for="toast in toasts" :key="toast.id">
                <div x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="pointer-events-auto flex items-start gap-3 p-4 rounded-xl shadow-lg border bg-white"
                    :class="toast.type === 'error' ? 'border-red-200 text-red-800' : (toast.type === 'warning' ? 'border-amber-200 text-amber-800' : 'border-emerald-200 text-emerald-800')">
                    <i class="fa-solid mt-0.5 text-base"
                        :class="toast.type === 'error' ? 'fa-circle-exclamation text-red-500' : (toast.type === 'warning' ? 'fa-triangle-exclamation text-amber-500' : 'fa-circle-check text-emerald-500')"></i>
                    <p class="text-sm font-medium flex-1" x-text="toast.message"></p>
                    <button type="button" @click="dismissToast(toast.id)" class="text-slate-600 hover:text-slate-800">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>
            </template>
        </div>


        {{-- Header Section --}}
        <div class="mb-8">
            <nav class="flex items-center text-sm text-gray-500 mb-4 transition-colors">
                <a href="{{ route('journal.submissions.index', $journal->slug) }}"
                    class="group flex items-center hover:text-indigo-600">
                    <div
                        class="mr-2 p-1 rounded-md bg-gray-100 group-hover:bg-indigo-50 text-gray-500 group-hover:text-indigo-600 transition-colors">
                        <i class="fa-solid fa-arrow-left text-xs"></i>
                    </div>
                    {{ $isId ? 'Kembali ke Naskah' : 'Back to Submissions' }}
                </a>
            </nav>

            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                <div class="flex-1 min-w-0 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-start gap-3">
                        <h1 class="text-2xl font-bold text-gray-900 leading-snug break-words" x-text="submissionTitle || @js($submission->title)">
                            {{ $submission->title }}
                        </h1>
                        @php
                            $stageColors = [
                                1 => 'bg-blue-100 text-blue-800 border-blue-200', // Submission
                                2 => 'bg-amber-100 text-amber-800 border-amber-200', // Review
                                3 => 'bg-teal-100 text-teal-800 border-teal-200', // Copyediting
                                4 => 'bg-emerald-100 text-emerald-800 border-emerald-200', // Production
                            ];
                            $stageNames = [
                                1 => $isId ? 'Naskah' : 'Submission',
                                2 => $isId ? 'Ulasan' : 'Review',
                                3 => $isId ? 'Penyuntingan' : 'Copyediting',
                                4 => $isId ? 'Produksi' : 'Production',
                            ];

                            $currentStageColor = $stageColors[$submission->stage_id] ?? 'bg-gray-100 text-gray-800 border-gray-200';
                            $currentStageName = $stageNames[$submission->stage_id] ?? ($isId ? 'Tidak Diketahui' : 'Unknown');

                            if ($submission->status === \App\Models\Submission::STATUS_REJECTED || $submission->status == 3) {
                                $currentStageColor = 'bg-red-100 text-red-800 border-red-200';
                                $currentStageName = $isId ? 'Ditolak' : 'Declined';
                            } elseif ($submission->status === \App\Models\Submission::STATUS_PUBLISHED || $submission->status == 2) {
                                $currentStageColor = 'bg-emerald-100 text-emerald-800 border-emerald-200';
                                $currentStageName = $isId ? 'Diterbitkan' : 'Published';
                            } elseif ($submission->status === \App\Models\Submission::STATUS_SCHEDULED) {
                                $currentStageColor = 'bg-blue-100 text-blue-800 border-blue-200';
                                $currentStageName = $isId ? 'Dijadwalkan' : 'Scheduled';
                            }

                            $isRejected = $submission->status === \App\Models\Submission::STATUS_REJECTED || $submission->status == 3;
                        @endphp

                        <div class="flex-shrink-0 pt-1">
                            <span
                                :class="submissionStatus === 'published' ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : (submissionStatus === 'scheduled' ? 'bg-blue-100 text-blue-800 border-blue-200' : (submissionStatus === 'rejected' ? 'bg-red-100 text-red-800 border-red-200' : '{{ $currentStageColor }}'))"
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $currentStageColor }}"
                                x-text="submissionStatus === 'published' ? '{{ $isId ? 'Diterbitkan' : 'Published' }}' : (submissionStatus === 'scheduled' ? '{{ $isId ? 'Dijadwalkan' : 'Scheduled' }}' : (submissionStatus === 'rejected' ? '{{ $isId ? 'Ditolak' : 'Declined' }}' : '{{ $currentStageName }}'))">
                                {{ $currentStageName }}
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-y-2 text-sm text-gray-500">
                        <div class="flex items-center mr-6">
                            <span class="font-mono bg-gray-100 text-gray-600 px-2 py-0.5 rounded text-xs mr-2 border border-gray-200">
                                {{ $submission->submission_code }}
                            </span>
                        </div>
                        
                        <div class="flex items-center mr-6">
                            <div class="w-6 h-6 rounded-full bg-indigo-50 flex items-center justify-center text-indigo-600 mr-2">
                                <i class="fa-regular fa-user text-xs"></i>
                            </div>
                            <span class="text-gray-900 font-medium">
                                {{ $submission->authors?->first()?->name ?? ($isId ? 'Penulis Tidak Diketahui' : 'Unknown Author') }}
                            </span>
                        </div>

                        <div class="flex items-center">
                            <i class="fa-regular fa-calendar text-gray-400 mr-2"></i>
                            <span>
                                {{ $submission->submitted_at?->format('M d, Y') ?? $submission->created_at->format('M d, Y') }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Header Actions --}}
                <div class="flex items-center gap-3 pt-1">
                    <a :href="submissionStatus === 'published'
                        ? @js(route('journal.public.article', ['journal' => $journal->slug, 'article' => $submission->seq_id ?? $submission->slug]))
                        : @js(route('journal.public.article', ['journal' => $journal->slug, 'article' => $submission->seq_id ?? $submission->slug, 'preview' => 1]))"
                        href="{{ route('journal.public.article', ['journal' => $journal->slug, 'article' => $submission->seq_id ?? $submission->slug]) }}"
                        target="_blank"
                        :class="submissionStatus === 'published' ? 'border-blue-600 text-blue-600 font-bold hover:bg-blue-50' : 'border-gray-300 text-gray-700 font-medium hover:bg-gray-50 hover:border-gray-400'"
                        class="flex items-center justify-center px-4 py-2 border rounded-lg text-sm bg-white transition-all shadow-sm">
                        <i class="fa-solid fa-eye mr-2" :class="submissionStatus === 'published' ? 'text-blue-600' : 'text-gray-500'"></i>
                        <span x-text="submissionStatus === 'published' ? '{{ $isId ? 'Lihat' : 'View' }}' : '{{ $isId ? 'Pratinjau' : 'Preview' }}'">
                            {{ ($submission->status == 2 || $submission->status === 'published') ? ($isId ? 'Lihat' : 'View') : ($isId ? 'Pratinjau' : 'Preview') }}
                        </span>
                    </a>

                    <button @click="showActivityLog = true"
                        class="flex items-center justify-center px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 hover:border-gray-400 transition-all focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 shadow-sm">
                        <i class="fa-solid fa-clock-rotate-left mr-2 text-gray-500"></i>
                        {{ $isId ? 'Log Aktivitas' : 'Activity Log' }}
                    </button>
                </div>
            </div>
        </div>

        {{-- WARNING BANNERS --}}
        @php
            $isUnassigned = $submission->editorialAssignments->where('is_active', true)->isEmpty();
            $isRejected = $submission->status === \App\Models\Submission::STATUS_REJECTED;
        @endphp

        {{-- REJECTED WARNING BANNER --}}
        @if ($isRejected)
            <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded-r-lg">
                <div class="flex items-center">
                    <i class="fa-solid fa-ban text-red-500 text-xl mr-3"></i>
                    <div>
                        <p class="text-red-800 font-semibold">{{ $isId ? 'Naskah ini telah ditolak.' : 'This submission has been declined.' }}</p>
                        <p class="text-red-600 text-sm">{{ $isId ? 'Tindakan alur kerja dinonaktifkan. Naskah ini akan muncul di Arsip.' : 'Workflow actions are disabled. This submission will appear in the Archives.' }}</p>
                    </div>
                </div>
            </div>
        @endif

        {{-- UNASSIGNED WARNING BANNER --}}
        @if ($isUnassigned && !$isRejected)
            @journalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id)
                <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded-r-lg">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <i class="fa-solid fa-exclamation-triangle text-red-500 text-xl mr-3"></i>
                            <div>
                                <p class="text-red-800 font-semibold">{{ $isId ? 'Belum ada editor yang ditugaskan ke naskah ini.' : 'No editor has been assigned to this submission.' }}
                                </p>
                                <p class="text-red-600 text-sm">{{ $isId ? 'Tugaskan editor untuk mengaktifkan keputusan editorial.' : 'Assign an editor to enable editorial decisions.' }}</p>
                            </div>
                        </div>
                        <button @click="openAssignEditorModal()"
                            class="px-4 py-2 bg-red-600 text-white rounded-lg text-sm font-medium hover:bg-red-700 transition">
                            {{ $isId ? 'Tugaskan Editor' : 'Assign Editor' }}
                        </button>
                    </div>
                </div>
            @endjournalPermission
        @endif

        {{-- Main Navigation (Tabs) --}}
        <div class="border-b border-gray-200 mb-6">
            <nav class="-mb-px flex space-x-8">
                <button type="button" @click="setMainTab('workflow')"
                    :class="activeTab === 'workflow' ? 'border-indigo-600 text-indigo-600' :
                        'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                    class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-lg focus:outline-none">
                    {{ $isId ? 'Alur Kerja' : 'Workflow' }}
                </button>
                @if (!($isAuthorView ?? false))
                    <button type="button" @click="setMainTab('publication')"
                        :class="activeTab === 'publication' ? 'border-indigo-600 text-indigo-600' :
                            'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                        class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-lg focus:outline-none">
                        {{ $isId ? 'Publikasi' : 'Publication' }}
                    </button>
                @endif
            </nav>
        </div>

        {{-- Workflow Content --}}
        <div x-show="activeTab === 'workflow'">

            {{-- Stage Navigation (Blue Bar) --}}
            <div class="bg-gray-100 p-1 rounded-t-lg border-b border-gray-200 flex space-x-1">
                @php
                    $stageLabels = [
                        'submission' => $isId ? 'Naskah' : 'Submission',
                        'review' => $isId ? 'Ulasan' : 'Review',
                        'copyediting' => $isId ? 'Penyuntingan' : 'Copyediting',
                        'production' => $isId ? 'Produksi' : 'Production',
                    ];
                @endphp
                @foreach (['submission' => 1, 'review' => 2, 'copyediting' => 3, 'production' => 4] as $stageName => $stageId)
                    @can('accessStage', [$submission, $stageName])
                        <button type="button"
                            @click="setStage('{{ $stageName }}', {{ $stageId }})"
                            :class="activeStage === '{{ $stageName }}' ?
                                'bg-white text-indigo-600 border-t-4 border-indigo-600 shadow-sm' :
                                'text-gray-600 hover:bg-white/50'"
                            class="px-6 py-3 text-sm font-medium rounded-t-sm transition-all focus:outline-none flex-1 lg:flex-none">
                            {{ $stageLabels[$stageName] ?? ucfirst($stageName) }}
                        </button>
                    @endcan
                @endforeach
            </div>

            {{-- Submission Stage Content --}}
            <div x-show="activeStage === 'submission'" class="bg-gray-50/50 min-h-screen pt-6">
                <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">

                    {{-- Main Panel Area --}}
                    <div
                        class="{{ auth()->user()->hasJournalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id)? 'lg:col-span-3': 'lg:col-span-4' }} space-y-8">

                        {{-- Files Panel --}}
                        <div class="bg-white border border-gray-200 shadow-sm rounded-xl overflow-hidden">
                            <div
                                class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-gray-50">
                                <h3 class="text-base font-bold text-gray-900">{{ $isId ? 'File Naskah' : 'Submission Files' }}</h3>
                                @if (auth()->user()->hasJournalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id) ||
                                        !$submission->submitted_at)
                                    <button @click="openFileModal('submission')"
                                        class="text-sm text-indigo-600 font-medium hover:text-indigo-800">
                                        + {{ $isId ? 'Unggah File' : 'Upload File' }}
                                    </button>
                                @endif
                            </div>
                            {{-- Responsive wrapper for file table --}}
                            <div class="overflow-x-auto">
                                <table class="min-w-full table-fixed divide-y divide-gray-200">
                                    <colgroup>
                                        <col class="w-1/2 md:w-auto">
                                        <col class="w-32">
                                        <col class="w-32 flex-shrink-0">
                                    </colgroup>
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th scope="col"
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                {{ $isId ? 'File' : 'File' }}</th>
                                            <th scope="col"
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                {{ $isId ? 'Tanggal' : 'Date' }}</th>
                                            <th scope="col"
                                                class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                {{ $isId ? 'Aksi' : 'Actions' }}</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        @forelse($submission->files->where('stage', 'submission') as $file)
                                            <tr class="hover:bg-gray-50 transition-colors">
                                                <td class="px-6 py-4">
                                                    <div class="flex items-center">
                                                        <div
                                                            class="flex-shrink-0 h-10 w-10 rounded-lg bg-indigo-50 flex items-center justify-center">
                                                            @php
                                                                $extension = strtolower(
                                                                    pathinfo($file->file_name, PATHINFO_EXTENSION),
                                                                );
                                                                $iconClass = match ($extension) {
                                                                    'pdf' => 'fa-file-pdf text-red-500',
                                                                    'doc', 'docx' => 'fa-file-word text-blue-500',
                                                                    'xls', 'xlsx' => 'fa-file-excel text-green-500',
                                                                    'ppt',
                                                                    'pptx'
                                                                        => 'fa-file-powerpoint text-orange-500',
                                                                    default => 'fa-file-lines text-gray-500',
                                                                };
                                                            @endphp
                                                            <i class="fa-solid {{ $iconClass }} text-lg"></i>
                                                        </div>
                                                        <div class="ml-4 min-w-0 flex-1">
                                                            <div class="text-sm font-medium text-gray-900 break-all whitespace-normal"
                                                                title="{{ $file->file_name }}">
                                                                {{ $file->file_name }}
                                                            </div>
                                                            <div class="text-xs text-gray-500">
                                                                {{ ucfirst($file->file_type) }} &bull;
                                                                {{ number_format($file->file_size / 1024, 0) }} KB
                                                                &bull;
                                                                v{{ $file->version ?? 1 }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                    {{ $file->created_at->format('M d, Y') }}
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                    <div class="flex items-center justify-end gap-2">
                                                        {{-- Preview Button --}}
                                                        @php
                                                            $viewableExtensions = [
                                                                'pdf',
                                                                'doc',
                                                                'docx',
                                                                'xls',
                                                                'xlsx',
                                                                'ppt',
                                                                'pptx',
                                                                'odt',
                                                                'ods',
                                                                'odp',
                                                            ];
                                                            $isViewable = in_array($extension, $viewableExtensions);
                                                        @endphp
                                                        @if ($isViewable)
                                                            <a href="{{ route('files.preview', $file) }}"
                                                                title="Preview"
                                                                class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 transition-colors">
                                                                <i class="fa-solid fa-eye"></i>
                                                            </a>
                                                        @endif
                                                        {{-- Download Button --}}
                                                        <a href="{{ route('files.download', $file) }}" title="Download"
                                                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-500 hover:text-emerald-600 hover:bg-emerald-50 transition-colors">
                                                            <i class="fa-solid fa-download"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3"
                                                    class="px-6 py-8 text-center text-sm text-gray-500 italic">
                                                    {{ $isId ? 'Tidak ada file yang diunggah pada tahap ini.' : 'No files uploaded to this stage.' }}
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- Discussions Panel - Stage 1: Submission --}}
                        <x-discussion-panel :submission="$submission" :stageId="1" stageName="submission" :discussions="$allDiscussions"
                            :participants="$participants" :journal="$journal" />




                    </div>







                    {{-- Active Stage Placeholder for other tabs --}}
                    @journalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id)
                        <div class="lg:col-span-1 space-y-6">
                            {{-- Workflow Actions --}}
                            <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                                <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-4">{{ $isId ? 'Aksi Alur Kerja' : 'Workflow Actions' }}
                                </h4>
                                @journalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id)
                                    @php
                                        $decisionMade = $submission->stage_id > 1 || $submission->status == 3;
                                    @endphp

                                    <div x-data="{ changingDecision: false }">
                                        @if ($decisionMade)
                                            <div x-show="!changingDecision" class="space-y-3">
                                                @if ($submission->status == 3)
                                                    <div class="bg-red-50 border border-red-200 rounded-lg p-3">
                                                        <div class="flex items-center">
                                                            <i class="fa-solid fa-ban text-red-500 mr-2"></i>
                                                            <span class="text-sm font-semibold text-red-800">{{ $isId ? 'Naskah Ditolak' : 'Submission Declined' }}</span>
                                                        </div>
                                                    </div>
                                                @else
                                                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                                                        <div class="flex items-center">
                                                            <i class="fa-solid fa-check text-blue-500 mr-2"></i>
                                                            <span class="text-sm font-semibold text-blue-800">{{ $isId ? 'Naskah diterima untuk ulasan' : 'Submission accepted for review' }}</span>
                                                        </div>
                                                    </div>
                                                @endif

                                                <button @click="changingDecision = true"
                                                    class="text-sm text-indigo-600 font-medium hover:underline focus:outline-none">
                                                    {{ $isId ? 'Ubah Keputusan' : 'Change Decision' }}
                                                </button>
                                            </div>
                                        @endif

                                        <div x-show="!{{ $decisionMade ? 'true' : 'false' }} || changingDecision"
                                            class="{{ $decisionMade ? 'mt-4 pt-4 border-t border-gray-100' : '' }}"
                                            style="{{ $decisionMade ? 'display: none' : '' }}">

                                            @if ($isUnassigned && !$isRejected)
                                                {{-- BLUE INFO BOX: Disabled state for unassigned --}}
                                                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
                                                    <div class="flex items-start">
                                                        <i class="fa-solid fa-info-circle text-blue-500 mt-0.5 mr-2"></i>
                                                        <p class="text-sm text-blue-700">
                                                            {{ $isId ? 'Tugaskan editor untuk mengaktifkan keputusan editorial pada tahap ini.' : 'Assign an editor to enable the editorial decisions for this stage.' }}
                                                        </p>
                                                    </div>
                                                </div>
                                                {{-- DISABLED STATE: Show grayed out buttons for unassigned --}}
                                                <button disabled
                                                    class="w-full mb-2 px-4 py-2.5 bg-gray-100 text-gray-400 rounded-lg cursor-not-allowed text-sm font-medium">
                                                    <i class="fa-solid fa-arrow-right mr-2"></i>{{ $isId ? 'Kirim ke Ulasan' : 'Send to Review' }}
                                                </button>
                                                <button disabled
                                                    class="w-full px-4 py-2.5 bg-gray-100 text-gray-400 rounded-lg cursor-not-allowed text-sm font-medium">
                                                    <i class="fa-solid fa-ban mr-2"></i>{{ $isId ? 'Tolak Naskah' : 'Decline Submission' }}
                                                </button>
                                            @else
                                                {{-- ACTIVE STATE: Enabled workflow actions --}}
                                                <button @click="openSendToReviewModal()"
                                                    {{ !$canPerformAction ? 'disabled' : '' }}
                                                    class="w-full mb-2 px-4 py-2.5 {{ $canPerformAction ? 'bg-indigo-600 text-white hover:bg-indigo-700' : 'bg-gray-100 text-gray-400 cursor-not-allowed' }} rounded-lg text-sm font-medium transition-colors">
                                                    <i class="fa-solid fa-arrow-right mr-2"></i>{{ $isId ? 'Kirim ke Ulasan' : 'Send to Review' }}
                                                </button>
                                                <button @click="openSkipReviewModal()"
                                                    {{ !$canPerformAction ? 'disabled' : '' }}
                                                    class="w-full mb-2 px-4 py-2.5 {{ $canPerformAction ? 'bg-green-600 text-white hover:bg-green-700' : 'bg-gray-100 text-gray-400 cursor-not-allowed' }} rounded-lg text-sm font-medium transition-colors">
                                                    <i class="fa-solid fa-forward mr-2"></i>{{ $isId ? 'Terima & Lewati Ulasan' : 'Accept & Skip Review' }}
                                                </button>
                                                <button @click="declineModalOpen = true; resetDeclineModal()"
                                                    {{ !$canPerformAction ? 'disabled' : '' }}
                                                    class="w-full px-4 py-2.5 {{ $canPerformAction ? 'bg-red-600 text-white hover:bg-red-700' : 'bg-gray-100 text-gray-400 cursor-not-allowed' }} rounded-lg text-sm font-medium transition-colors">
                                                    <i class="fa-solid fa-ban mr-2"></i>{{ $isId ? 'Tolak Naskah' : 'Decline Submission' }}
                                                </button>
                                            @endif

                                            @if ($decisionMade)
                                                <div class="mt-3 text-center">
                                                    <button @click="changingDecision = false"
                                                        class="text-xs text-gray-400 hover:text-gray-600 underline focus:outline-none">
                                                        {{ $isId ? 'Batal' : 'Cancel' }}
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <p class="text-sm text-gray-500 italic">{{ $isId ? 'Aksi hanya tersedia untuk Editor.' : 'Actions available to Editors.' }}</p>
                                @endjournalPermission
                            </div>

                            {{-- Participants (Modernized - OJS 3.3 Style) --}}
                            <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                                <div class="flex justify-between items-center mb-4">
                                    <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider">{{ $isId ? 'Partisipan' : 'Participants' }}
                                    </h4>
                                    @journalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id)
                                        <button @click="openAssignEditorModal()"
                                            class="text-xs font-medium px-3 py-1.5 bg-indigo-50 text-indigo-600 rounded-lg hover:bg-indigo-100 transition-colors">
                                            <i class="fa-solid fa-plus text-xs mr-1"></i> {{ $isId ? 'Tugaskan' : 'Assign' }}
                                        </button>
                                    @endjournalPermission
                                </div>

                                @php
                                    // Group participants by role
                                    $groupedParticipants = [
                                        'Journal Manager' => [],
                                        'Editor' => [],
                                        'Section Editor' => [],
                                        'Author' => [],
                                        'Reviewer' => [],
                                    ];

                                    // Add editorial assignments
                                    foreach (
                                        $submission->editorialAssignments->where('is_active', true)
                                        as $assignment
                                    ) {
                                        $roleName = ucfirst(str_replace('_', ' ', $assignment->role));
                                        if (!isset($groupedParticipants[$roleName])) {
                                            $groupedParticipants[$roleName] = [];
                                        }
                                        $groupedParticipants[$roleName][] = [
                                            'user' => $assignment->user,
                                            'role' => $roleName,
                                            'assignment_id' => $assignment->id,
                                            'type' => 'editorial',
                                        ];
                                    }

                                    // Add all authors as participants
                                    foreach ($submission->authors as $author) {
                                        $groupedParticipants['Author'][] = [
                                            'user' => $author->user ?? \App\Models\User::where('email', $author->email)->first() ?? $author,
                                            'role' => 'Author',
                                            'type' => 'author',
                                        ];
                                    }

                                    // Role colors and initials
                                    $roleColors = [
                                        'Journal Manager' => 'bg-purple-500',
                                        'Editor' => 'bg-blue-500',
                                        'Section Editor' => 'bg-indigo-500',
                                        'Author' => 'bg-amber-500',
                                        'Reviewer' => 'bg-emerald-500',
                                    ];

                                    $userIsEditor = auth()
                                        ->user()
                                        ->hasJournalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id);
                                    $userIsSuperAdmin = auth()
                                        ->user()
                                        ->hasJournalPermission([\App\Models\Role::LEVEL_MANAGER], $journal->id);
                                @endphp

                                <div class="space-y-4">
                                    @foreach ($groupedParticipants as $role => $members)
                                        @if (count($members) > 0)
                                            {{-- Role Group Header --}}
                                            <div>
                                                <h5
                                                    class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-2">
                                                    {{ $roleLabels[$role] ?? $role }}
                                                </h5>
                                                <div class="space-y-2">
                                                    @foreach ($members as $member)
                                                        @php
                                                            $user = $member['user'];
                                                            $isCurrentUser = $user->id === auth()->id();
                                                            $initials = strtoupper(substr($user->name, 0, 1));
                                                            if (str_contains($user->name, ' ')) {
                                                                $parts = explode(' ', $user->name);
                                                                $initials = strtoupper(
                                                                    substr($parts[0], 0, 1) .
                                                                        substr($parts[1] ?? '', 0, 1),
                                                                );
                                                            }
                                                            $avatarColor = $roleColors[$role] ?? 'bg-gray-500';
                                                        @endphp
                                                        {{-- User Item --}}
                                                        <div
                                                            class="flex items-center gap-3 py-2 px-3 rounded-lg hover:bg-gray-50 transition-colors group">
                                                            {{-- Avatar --}}
                                                            <div
                                                                class="w-9 h-9 rounded-full {{ $avatarColor }} flex items-center justify-center text-white font-bold text-xs flex-shrink-0">
                                                                {{ $initials }}
                                                            </div>
                                                            {{-- Name --}}
                                                            <div class="flex-1 min-w-0">
                                                                <p class="text-sm font-semibold text-gray-900 truncate">
                                                                    {{ $user->name }}
                                                                    @if ($isCurrentUser)
                                                                        <span
                                                                            class="text-xs text-indigo-600 font-normal">(You)</span>
                                                                    @endif
                                                                </p>
                                                                <p class="text-xs text-gray-500 truncate">
                                                                    {{ $user->email }}
                                                                </p>
                                                            </div>

                                                            {{-- Editor View: Full Action Dropdown --}}
                                                            @if ($userIsEditor && !$isCurrentUser)
                                                                <div class="relative" x-data="{ openDropdown: false }">
                                                                    <button @click="openDropdown = !openDropdown"
                                                                        class="p-1.5 text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded transition-colors">
                                                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                                                    </button>

                                                                    {{-- Dropdown Menu --}}
                                                                    <div x-show="openDropdown"
                                                                        @click.away="openDropdown = false"
                                                                        x-transition:enter="transition ease-out duration-100"
                                                                        x-transition:enter-start="transform opacity-0 scale-95"
                                                                        x-transition:enter-end="transform opacity-100 scale-100"
                                                                        x-transition:leave="transition ease-in duration-75"
                                                                        x-transition:leave-start="transform opacity-100 scale-100"
                                                                        x-transition:leave-end="transform opacity-0 scale-95"
                                                                        class="absolute right-0 mt-2 w-48 rounded-lg shadow-lg bg-white ring-1 ring-black ring-opacity-5 z-10"
                                                                        style="display: none;">
                                                                        <div class="py-1">
                                                                            {{-- Notify Action --}}
                                                                            @if ($user->exists)
                                                                                <button type="button"
                                                                                    class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center gap-2">
                                                                                    <i
                                                                                        class="fa-solid fa-envelope text-indigo-500 w-4"></i>
                                                                                    <span>{{ $isId ? 'Kirim Email' : 'Send Email' }}</span>
                                                                                </button>
                                                                            @endif

                                                                            {{-- Login As (Super Admin Only) --}}
                                                                            @if ($userIsSuperAdmin && $user->exists && $user instanceof \App\Models\User)
                                                                                <form
                                                                                    action="{{ route('journal.users.login-as', ['journal' => $journal->slug, 'user' => $user]) }}"
                                                                                    method="POST" class="inline">
                                                                                    @csrf
                                                                                    <button type="submit"
                                                                                        class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center gap-2">
                                                                                        <i
                                                                                            class="fa-solid fa-user-shield text-purple-500 w-4"></i>
                                                                                        <span>{{ $isId ? 'Masuk Sebagai Pengguna' : 'Login As User' }}</span>
                                                                                    </button>
                                                                                </form>
                                                                            @endif

                                                                            <div class="border-t border-gray-100"></div>

                                                                            {{-- Remove Action (Not for Authors) --}}
                                                                            @if ($member['type'] === 'editorial')
                                                                                <form method="POST"
                                                                                    action="{{ route('journal.workflow.remove-editor', ['journal' => $journal->slug, 'submission' => $submission->slug, 'assignment' => $member['assignment_id']]) }}"
                                                                                    onsubmit="return confirm('{{ $isId ? 'Apakah Anda yakin ingin menghapus partisipan ini? Tindakan ini tidak dapat dibatalkan.' : 'Are you sure you want to remove this participant? This action cannot be undone.' }}');">
                                                                                    @csrf
                                                                                    @method('DELETE')
                                                                                    <button type="submit"
                                                                                        class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 flex items-center gap-2">
                                                                                        <i
                                                                                            class="fa-solid fa-trash w-4"></i>
                                                                                        <span>{{ $isId ? 'Hapus' : 'Remove' }}</span>
                                                                                    </button>
                                                                                </form>
                                                                            @endif
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach

                                    @if (array_sum(array_map('count', $groupedParticipants)) === 0)
                                        <p class="text-sm text-gray-400 italic text-center py-4">No participants
                                            assigned
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endjournalPermission

                </div>
            </div>

            {{-- ==================== REVIEW STAGE ==================== --}}
            <div x-show="activeStage === 'review'" class="bg-gray-50/50 min-h-screen pt-6">
            @if($submission->stage_id == 1)
                <div class="flex flex-col items-center justify-center min-h-[400px]">
                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                        <i class="fa-solid fa-lock text-gray-400 text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900">{{ $isId ? 'Proses ulasan belum dimulai.' : 'The review process has not yet been initiated.' }}</h3>
                </div>
            @else
                <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">

                    {{-- ==================== AUTHOR VIEW (Blind Review Protocol) ==================== --}}
                    @if (isset($isAuthorView) && $isAuthorView)
                        @include('submissions.partials.review-author-view')

                        {{-- ==================== EDITOR/ADMIN VIEW (Full Access) ==================== --}}
                    @else
                        {{-- Main Panel Area --}}
                        <div class="lg:col-span-3 space-y-6">

                            {{-- ==================== ROUND TABS NAVIGATION ==================== --}}
                            @php
                                // Get all valid rounds (not duplicates)
                                $allRounds = $submission->reviewRounds()->orderBy('round')->get()->unique('round'); // Prevent duplicate round numbers

                                $currentRound = $submission->currentReviewRound();
                                $latestRoundNumber = $allRounds->max('round') ?? ($currentRound?->round ?? 1);

                                // Check if there's already a pending new round
$hasPendingNewRound = $allRounds->contains(function ($r) use ($currentRound) {
    return $r->status === 'pending' && $r->round > ($currentRound?->round ?? 0);
});

// Get selected round from URL or default to latest
$selectedRoundNumber = request()->query('round', $latestRoundNumber);
$selectedRound = $allRounds->firstWhere('round', $selectedRoundNumber) ?? $currentRound;

// Filter revision files for the SELECTED round
// Revisions are files uploaded by author in response to that round's revision request
                                $authorRevisionFiles = $submission->files
                                    ->where('stage', 'revision')
                                    ->where('file_type', 'revision')
                                    ->filter(function ($file) use ($selectedRoundNumber, $allRounds) {
                                        $metadata = $file->metadata ?? [];

                                        // Exclude files promoted by editor
                                        if (isset($metadata['decision_type']) || isset($metadata['promoted_from'])) {
                                            return false;
                                        }

                                        // If file has revision_round metadata, use it
                                        if (isset($metadata['revision_for_round'])) {
                                            return $metadata['revision_for_round'] == $selectedRoundNumber;
                                        }

                                        // Fallback: Check upload time relative to round dates
                                        // Get the selected round and next round to determine time window
                                        $thisRound = $allRounds->firstWhere('round', $selectedRoundNumber);
                                        $nextRound = $allRounds->firstWhere('round', $selectedRoundNumber + 1);

                                        if ($thisRound) {
                                            $uploadedAt = $file->created_at;
                                            $roundCreatedAt = $thisRound->created_at;

                                            // File should be uploaded after this round was created
                                            if ($uploadedAt < $roundCreatedAt) {
                                                return false;
                                            }

                                            // If there's a next round, file should be uploaded before that
                                            if ($nextRound && $uploadedAt >= $nextRound->created_at) {
                                                return false;
                                            }

                                            return true;
                                        }

                                        // Default: show in Round 1 if no round data
                                        return $selectedRoundNumber == 1;
                                    })
                                    ->unique(function ($file) {
                                        return $file->file_name . '_' . $file->file_size;
                                    });
                                $hasAuthorRevisions = $authorRevisionFiles->isNotEmpty();
                            @endphp
                            <div class="bg-white border border-gray-200 shadow-sm rounded-xl overflow-hidden">
                                <div class="border-b border-gray-200 bg-gray-50">
                                    <nav class="flex items-center justify-between px-4" aria-label="Tabs">
                                        <div class="flex items-center space-x-1 -mb-px overflow-x-auto py-1">
                                            @foreach ($allRounds as $round)
                                                @php
                                                    $isSelected = $round->round == $selectedRoundNumber;
                                                    $isCompleted = $round->status === 'completed';
                                                @endphp
                                                <a href="{{ request()->fullUrlWithQuery(['round' => $round->round]) }}"
                                                    class="whitespace-nowrap py-2.5 px-4 border-b-2 font-semibold text-sm transition-colors rounded-t-lg
                                                    {{ $isSelected
                                                        ? 'border-indigo-600 text-indigo-600 bg-white shadow-2xs font-bold'
                                                        : 'border-transparent text-gray-600 hover:text-indigo-600 hover:border-gray-300 hover:bg-gray-100/50' }}">
                                                    <i
                                                        class="fa-solid fa-rotate mr-1.5 {{ $isSelected ? 'text-indigo-600' : 'text-gray-400' }}"></i>
                                                    {{ $isId ? 'Putaran' : 'Round' }} {{ $round->round }}
                                                    @if ($isCompleted)
                                                        <i class="fa-solid fa-check text-emerald-500 ml-1 text-xs"></i>
                                                    @elseif ($round->round == $latestRoundNumber)
                                                        <span
                                                            class="ml-1 text-xs font-medium {{ $isSelected ? 'text-indigo-600 bg-indigo-50 px-1.5 py-0.5 rounded' : 'text-gray-400' }}">({{ $isId ? 'Terbaru' : 'Latest' }})</span>
                                                    @endif
                                                </a>
                                            @endforeach
                                            @if ($allRounds->isEmpty())
                                                <span class="py-3 px-5 text-sm text-gray-500 italic">{{ $isId ? 'Belum ada putaran ulasan' : 'No review rounds yet' }}</span>
                                            @endif
                                        </div>

                                        {{-- Right Action Area: New Review Round Button (Visible by default unless a pending new round exists) --}}
                                        @if (!$hasPendingNewRound)
                                            <div class="flex items-center py-2">
                                                <button type="button" @click="openNewRoundModal()"
                                                    class="inline-flex items-center px-3.5 py-1.5 text-xs sm:text-sm font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 rounded-lg transition-all shadow-2xs">
                                                    <i class="fa-solid fa-plus mr-1.5 text-indigo-600"></i> {{ $isId ? 'Putaran Ulasan Baru' : 'New Review Round' }}
                                                </button>
                                            </div>
                                        @endif
                                    </nav>
                                </div>

                                {{-- Status Banner - Shows status for the SELECTED round --}}
                                <div class="p-4">
                                    @php
                                        $displayRoundStatus = $selectedRound?->status ?? 'pending';
                                        $displayRoundNumber = $selectedRoundNumber;

                                        // Get reviewers for selected round
                                        $roundReviewers = $submission->reviewAssignments
                                            ->where('round', $selectedRoundNumber);
                                        $reviewersCount = $roundReviewers->count();
                                        $completedReviews = $roundReviewers
                                            ->where('status', 'completed')
                                            ->count();

                                        // Determine the status message based on selected round state (Priority Chain)
                                        if ($displayRoundStatus === 'completed') {
                                             $statusConfig = [
                                                 'class' => 'border-green-400 bg-green-50',
                                                 'icon' => 'fa-check-circle text-green-500',
                                                 'title' => $isId ? 'Putaran Selesai' : 'Round Complete',
                                                 'message' => $isId ? 'Putaran ulasan ini telah diselesaikan.' : 'This review round has been completed.',
                                             ];
                                         } elseif ($reviewersCount === 0) {
                                             // Priority 1: Awaiting Reviewers
                                             $statusConfig = [
                                                 'class' => 'border-amber-400 bg-amber-50',
                                                 'icon' => 'fa-user-plus text-amber-500',
                                                 'title' => $isId ? 'Menunggu Reviewer' : 'Awaiting Reviewers',
                                                 'message' => $isId ? 'Belum ada reviewer yang ditugaskan. Tambahkan reviewer untuk memulai proses peninjauan.' : 'No reviewers have been assigned yet. Add reviewers to begin the review process.',
                                             ];
                                         } elseif (
                                             $hasAuthorRevisions &&
                                             $submission->status === 'revision_required' &&
                                             $displayRoundNumber == $latestRoundNumber
                                         ) {
                                             // Priority 2: Revisions Submitted
                                             $statusConfig = [
                                                 'class' => 'border-teal-400 bg-teal-50',
                                                 'icon' => 'fa-file-circle-check text-teal-500',
                                                 'title' => $isId ? 'Revisian Dikirim' : 'Revisions Submitted',
                                                 'message' => $isId ? 'Penulis telah mengunggah file revisi. Anda dapat membuat putaran ulasan baru untuk mengirimkan revisi ini ke reviewer.' : 'The author has submitted revised files. You can create a new review round to send these revisions to reviewers.',
                                             ];
                                         } elseif ($completedReviews < $reviewersCount) {
                                             // Priority 3: Under Review
                                             $statusConfig = [
                                                 'class' => 'border-blue-400 bg-blue-50',
                                                 'icon' => 'fa-clock text-blue-500',
                                                 'title' => $isId ? 'Sedang Ditinjau' : 'Under Review',
                                                 'message' => $isId ? "{$completedReviews} dari {$reviewersCount} reviewer telah menyelesaikan ulasan mereka." : "{$completedReviews} of {$reviewersCount} reviewers have completed their review.",
                                             ];
                                         } elseif (
                                             $displayRoundStatus === 'revisions_requested' ||
                                             $submission->status === 'revision_required'
                                         ) {
                                             // Priority 5: Decision State (Revisions Requested)
                                             $statusConfig = [
                                                 'class' => 'border-orange-400 bg-orange-50',
                                                 'icon' => 'fa-pen text-orange-500',
                                                 'title' => $isId ? 'Revisi Diminta' : 'Revisions Requested',
                                                 'message' => $isId ? 'Menunggu penulis mengirimkan naskah revisi.' : 'Waiting for author to submit revised manuscript.',
                                             ];
                                         } else {
                                             // Priority 4: Reviews Complete (reviewersCount > 0 AND completedReviews === reviewersCount)
                                             $statusConfig = [
                                                 'class' => 'border-green-400 bg-green-50',
                                                 'icon' => 'fa-check-circle text-green-500',
                                                 'title' => $isId ? 'Ulasan Selesai' : 'Reviews Complete',
                                                 'message' => $isId ? 'Semua reviewer telah menyelesaikan ulasan mereka. Keputusan editorial kini dapat dibuat.' : 'All reviewers have completed their review. A decision can now be made.',
                                             ];
                                         }
                                    @endphp
                                    <div class="border-l-4 {{ $statusConfig['class'] }} p-4 rounded-r-lg">
                                        <div class="flex items-start">
                                            <div class="flex-shrink-0">
                                                <i class="fa-solid {{ $statusConfig['icon'] }} text-lg"></i>
                                            </div>
                                            <div class="ml-3">
                                                <h3 class="text-sm font-semibold text-gray-900">
                                                    {{ $isId ? "Status Putaran $displayRoundNumber:" : "Round $displayRoundNumber Status:" }}
                                                    {{ $statusConfig['title'] }}
                                                </h3>
                                                <p class="mt-1 text-sm text-gray-600">
                                                    {{ $statusConfig['message'] }}
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Reviewers Panel --}}
                            <div class="bg-white border border-gray-200 shadow-sm rounded-xl overflow-hidden">
                                <div
                                    class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-gray-50">
                                    <h3 class="text-base font-bold text-gray-900">
                                        <i class="fa-solid fa-user-check text-indigo-500 mr-2"></i>{{ $isId ? 'Mitra Bestari (Reviewer)' : 'Reviewers' }}
                                    </h3>
                                    @if (auth()->user()->hasJournalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id))
                                        @if ($canPerformAction)
                                            <button type="button" @click="openAssignReviewerModal()"
                                                class="text-sm text-indigo-600 font-semibold hover:text-indigo-800 flex items-center bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-xl transition-colors">
                                                <i class="fa-solid fa-plus mr-1.5 text-xs"></i> {{ $isId ? 'Tambah Reviewer' : 'Add Reviewer' }}
                                            </button>
                                        @else
                                            <span class="text-sm text-gray-400 font-medium cursor-not-allowed flex items-center" title="Anda tidak ditugaskan ke naskah ini">
                                                <i class="fa-solid fa-plus mr-1"></i> {{ $isId ? 'Tambah Reviewer' : 'Add Reviewer' }}
                                            </span>
                                        @endif
                                    @endif
                                </div>
                                <div class="divide-y divide-gray-200">
                                    @forelse($submission->reviewAssignments->where('round', $selectedRoundNumber) as $assignment)
                                        <div x-data="{ expanded: false }" class="group transition-all duration-200">
                                            {{-- Summary Row --}}
                                            <div @click="expanded = !expanded" 
                                                 class="px-6 py-4 flex items-center justify-between cursor-pointer hover:bg-gray-50 transition-colors">
                                                <div class="flex items-center flex-1 min-w-0">
                                                    <div class="flex items-center">
                                                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-indigo-50 to-indigo-100 text-indigo-700 flex items-center justify-center font-bold text-sm border border-indigo-200 shadow-sm">
                                                            {{ strtoupper(mb_substr($assignment->reviewer->name ?? 'R', 0, 1)) }}
                                                        </div>
                                                        <div class="ml-4 truncate">
                                                            <div class="text-sm font-bold text-gray-900 group-hover:text-indigo-600 transition-colors">
                                                                {{ $assignment->reviewer->name ?? ($isId ? 'Tidak Diketahui' : 'Unknown') }}
                                                            </div>
                                                            <div class="flex items-center gap-2 mt-0.5">
                                                                @php
                                                                    $statusColors = [
                                                                        'pending' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                                                                        'accepted' => 'bg-blue-100 text-blue-800 border-blue-200',
                                                                        'completed' => 'bg-green-100 text-green-800 border-green-200',
                                                                        'declined' => 'bg-red-100 text-red-800 border-red-200',
                                                                        'cancelled' => 'bg-gray-100 text-gray-600 border-gray-200',
                                                                    ];
                                                                @endphp
                                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $statusColors[$assignment->status] ?? 'bg-gray-100 text-gray-800 border-gray-200' }}">
                                                                    {{ $assignment->status_label }}
                                                                </span>
                                                                @if($assignment->due_date)
                                                                    <span class="text-[11px] {{ $assignment->isOverdue() ? 'text-red-600 font-semibold' : 'text-gray-500' }}">
                                                                        {{ $assignment->isOverdue() ? ($isId ? 'Terlambat: ' : 'Overdue: ') : ($isId ? 'Batas: ' : 'Due: ') }}{{ $assignment->due_date->format($isId ? 'd M' : 'M d') }}
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="flex items-center gap-4">
                                                    @if ($assignment->recommendation)
                                                        <div class="hidden sm:block text-right">
                                                            <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-tighter">{{ $isId ? 'Rekomendasi' : 'Recommendation' }}</span>
                                                            <span class="text-xs font-bold text-{{ $assignment->recommendation_color }}-600">
                                                                {{ $assignment->recommendation_label }}
                                                            </span>
                                                        </div>
                                                    @else
                                                        <div class="hidden sm:block text-right">
                                                            <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-tighter">{{ $isId ? 'Metode' : 'Method' }}</span>
                                                            <span class="text-xs font-medium text-gray-600">
                                                                {{ ucfirst($assignment->review_method) }}
                                                            </span>
                                                        </div>
                                                    @endif

                                                    {{-- Expandable Chevron Icon (V shape) on the right --}}
                                                    <div class="w-8 h-8 rounded-lg border border-gray-200 flex items-center justify-center bg-white text-gray-400 group-hover:text-indigo-600 group-hover:border-indigo-100 transition-colors shadow-sm">
                                                        <i class="fa-solid fa-chevron-down text-xs transition-transform duration-200"
                                                           :class="expanded ? 'rotate-180 text-indigo-500' : ''"></i>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Expanded Actions Area --}}
                                            <div x-show="expanded" x-collapse x-cloak>
                                                <div class="px-6 py-5 bg-gray-50/80 border-t border-gray-100">
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                                        {{-- Primary Action: Login As --}}
                                                        <form action="{{ route('journal.users.login-as', ['journal' => $journal->slug, 'user' => $assignment->reviewer]) }}" method="POST">
                                                            @csrf
                                                            <input type="hidden" name="journal_id" value="{{ $journal->id }}">
                                                            <button type="submit" class="w-full flex items-center justify-center px-4 py-2.5 bg-indigo-600 text-white text-xs font-bold rounded-lg hover:bg-indigo-700 transition-colors shadow-sm">
                                                                <i class="fa-solid fa-user-secret mr-2"></i> {{ $isId ? 'Masuk Sebagai Reviewer' : 'Login As Reviewer' }}
                                                            </button>
                                                        </form>

                                                        {{-- Review Details --}}
                                                        @if ($assignment->status === 'completed' || $assignment->recommendation)
                                                            <button type="button" @click='openReviewDetailsModal({{ json_encode([
                                                                "id" => $assignment->id,
                                                                "recommendation" => $assignment->recommendation,
                                                                "recommendation_label" => $assignment->recommendation_label,
                                                                "recommendation_color" => $assignment->recommendation_color,
                                                                "comments_for_author" => $assignment->comments_for_author,
                                                                "comments_for_editor" => $assignment->comments_for_editor,
                                                                "quality_rating" => $assignment->quality_rating,
                                                                "completed_at" => $assignment->completed_at ? $assignment->completed_at->toIso8601String() : null,
                                                                "form_responses" => $assignment->getFormattedFormResponses(),
                                                                "files" => $assignment->attachments()->map(function ($file) {
                                                                    return [
                                                                        "id" => $file->id,
                                                                        "file_name" => $file->file_name,
                                                                        "download_url" => route("files.download", $file),
                                                                        "created_at" => $file->created_at->toIso8601String(),
                                                                    ];
                                                                })->toArray()
                                                            ], JSON_HEX_APOS | JSON_HEX_QUOT) }})'
                                                                class="flex items-center justify-center px-4 py-2.5 {{ $canPerformAction ? 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50' : 'bg-gray-50 border border-gray-200 text-gray-400 cursor-not-allowed' }} text-xs font-bold rounded-lg transition-colors shadow-sm">
                                                                <i class="fa-solid fa-eye text-indigo-500 mr-2"></i> {{ $isId ? 'Detail Ulasan' : 'Review Details' }}
                                                            </button>
                                                        @endif

                                                        {{-- Edit Assignment --}}
                                                        <button type="button" @click='openEditReviewModal({{ json_encode($assignment, JSON_HEX_APOS | JSON_HEX_QUOT) }})' {{ !$canPerformAction ? 'disabled' : '' }}
                                                            class="flex items-center justify-center px-4 py-2.5 {{ $canPerformAction ? 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50' : 'bg-gray-50 border border-gray-200 text-gray-400 cursor-not-allowed' }} text-xs font-bold rounded-lg transition-colors shadow-sm">
                                                            <i class="fa-solid fa-calendar-check {{ $canPerformAction ? 'text-indigo-500' : 'text-gray-400' }} mr-2"></i> {{ $isId ? 'Edit Penugasan' : 'Edit Assignment' }}
                                                        </button>

                                                        {{-- Thank Reviewer (Only when Completed) --}}
                                                        @if ($assignment->status === 'completed')
                                                            @if (isset($assignment->metadata['thanked_at']))
                                                                <button type="button" disabled
                                                                    class="flex items-center justify-center px-4 py-2.5 bg-green-50 border border-green-200 text-green-700 text-xs font-bold rounded-lg cursor-not-allowed shadow-sm w-full">
                                                                    <i class="fa-solid fa-envelope-circle-check text-green-600 mr-2"></i> {{ $isId ? 'Terima Kasih Terkirim' : 'Reviewer Thanked' }}
                                                                </button>
                                                            @else
                                                                <form action="{{ route('journal.workflow.review-assignment.thank', ['journal' => $journal->slug, 'reviewAssignment' => $assignment->id]) }}" method="POST" class="w-full">
                                                                    @csrf
                                                                    <button type="submit" {{ !$canPerformAction ? 'disabled' : '' }}
                                                                        class="w-full flex items-center justify-center px-4 py-2.5 {{ $canPerformAction ? 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50' : 'bg-gray-50 border border-gray-200 text-gray-400 cursor-not-allowed' }} text-xs font-bold rounded-lg transition-colors shadow-sm">
                                                                        <i class="fa-solid fa-envelope-open-text text-indigo-500 mr-2"></i> {{ $isId ? 'Kirim Terima Kasih' : 'Thank Reviewer' }}
                                                                    </button>
                                                                </form>
                                                            @endif

                                                            {{-- ReAssign (Only when Completed) --}}
                                                            <form action="{{ route('journal.workflow.reassign-reviewer', ['journal' => $journal->slug, 'submission' => $submission->slug, 'assignment' => $assignment->id]) }}"
                                                                method="POST" class="w-full" @if($canPerformAction) onsubmit="return confirm('{{ $isId ? 'Tugaskan ulang reviewer ini untuk melanjutkan ulasan?' : 'Reassign this reviewer to continue their review?' }}')" @endif>
                                                                @csrf
                                                                <button type="submit" {{ !$canPerformAction ? 'disabled' : '' }}
                                                                    class="w-full flex items-center justify-center px-4 py-2.5 {{ $canPerformAction ? 'bg-white border border-indigo-200 text-indigo-700 hover:bg-indigo-50' : 'bg-gray-50 border border-gray-200 text-gray-400 cursor-not-allowed' }} text-xs font-bold rounded-lg transition-colors shadow-sm">
                                                                    <i class="fa-solid fa-rotate-left text-indigo-600 mr-2"></i> {{ $isId ? 'Tugaskan Ulang' : 'ReAssign' }}
                                                                </button>
                                                            </form>
                                                        @endif

                                                        {{-- Unassign --}}
                                                        @if (!in_array($assignment->status, ['completed', 'declined', 'cancelled']))
                                                            <form action="{{ route('journal.workflow.unassign-reviewer', ['journal' => $journal->slug, 'submission' => $submission->slug, 'assignment' => $assignment->id]) }}"
                                                                method="POST" @if($canPerformAction) onsubmit="return confirm('{{ $isId ? 'Hapus reviewer ini?' : 'Remove this reviewer?' }}')" @endif>
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" {{ !$canPerformAction ? 'disabled' : '' }}
                                                                    class="w-full flex items-center justify-center px-4 py-2.5 {{ $canPerformAction ? 'bg-white border border-red-100 text-red-600 hover:bg-red-50' : 'bg-gray-50 border border-gray-200 text-gray-400 cursor-not-allowed' }} text-xs font-bold rounded-lg transition-colors shadow-sm">
                                                                    <i class="fa-solid fa-user-minus mr-2"></i> {{ $isId ? 'Batalkan Penugasan' : 'Unassign' }}
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="px-6 py-12 text-center">
                                            <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-gray-50 mb-3">
                                                <i class="fa-solid fa-user-slash text-gray-300"></i>
                                            </div>
                                            <p class="text-sm text-gray-500 italic">{{ $isId ? 'Belum ada reviewer yang ditugaskan ke putaran ini.' : 'No reviewers assigned to this round yet.' }}</p>
                                        </div>
                                    @endforelse
                                </div>
                            </div>

                            {{-- Review Files Panel --}}
                            @php
                                // Filter review files by selected round
                                $reviewFiles = $submission->files
                                    ->where('stage', 'review')
                                    ->filter(function ($file) use ($selectedRoundNumber) {
                                        $metadata = $file->metadata ?? [];
                                        // File with review_round metadata - show only for matching round
                                        if (isset($metadata['review_round'])) {
                                            return $metadata['review_round'] == $selectedRoundNumber;
                                        }
                                        // Original files (no round metadata) - show for Round 1 only
                                        return $selectedRoundNumber == 1;
                                    })
                                    ->unique(function ($file) {
                                        return $file->file_name . '_' . $file->file_size;
                                    });
                            @endphp
                            <div class="bg-white border border-gray-200 shadow-sm rounded-xl overflow-hidden">
                                <div
                                    class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-gray-50">
                                    <h3 class="text-base font-bold text-gray-900">
                                        <i class="fa-solid fa-file-lines text-indigo-500 mr-2"></i>{{ $isId ? 'File Ulasan' : 'Review Files' }}
                                        <span class="text-xs text-gray-500 font-normal ml-2">({{ $isId ? 'Putaran' : 'Round' }}
                                            {{ $selectedRoundNumber }})</span>
                                    </h3>
                                </div>
                                <div class="p-6 overflow-x-auto">
                                    @forelse($reviewFiles as $file)
                                        <div
                                            class="flex items-center justify-between py-3 border-b border-gray-100 last:border-0 hover:bg-gray-50 rounded-lg px-2 -mx-2 transition-colors min-w-max">
                                            <div class="flex items-center">
                                                @php
                                                    $extension = strtolower(
                                                        pathinfo($file->file_name, PATHINFO_EXTENSION),
                                                    );
                                                    $iconClass = match ($extension) {
                                                        'pdf' => 'fa-file-pdf text-red-500',
                                                        'doc', 'docx' => 'fa-file-word text-blue-500',
                                                        'xls', 'xlsx' => 'fa-file-excel text-green-500',
                                                        'ppt', 'pptx' => 'fa-file-powerpoint text-orange-500',
                                                        default => 'fa-file-lines text-gray-500',
                                                    };
                                                    $viewableExtensions = [
                                                        'pdf',
                                                        'doc',
                                                        'docx',
                                                        'xls',
                                                        'xlsx',
                                                        'ppt',
                                                        'pptx',
                                                        'odt',
                                                    ];
                                                    $isViewable = in_array($extension, $viewableExtensions);
                                                @endphp
                                                <div
                                                    class="w-8 h-8 rounded-lg bg-indigo-50 flex items-center justify-center mr-3">
                                                    <i class="fa-solid {{ $iconClass }}"></i>
                                                </div>
                                                <div>
                                                    <span
                                                        class="text-sm font-medium text-gray-700">{{ $file->file_name }}</span>
                                                    <p class="text-xs text-gray-500">
                                                        @if (isset($file->metadata['promoted_from']))
                                                            <span class="text-purple-600"><i
                                                                    class="fa-solid fa-arrow-up-from-bracket mr-1"></i>{{ $isId ? 'Dipromosikan' : 'Promoted' }}</span>
                                                            &bull;
                                                        @endif
                                                        {{ number_format($file->file_size / 1024, 0) }} KB
                                                    </p>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-1">
                                                @if ($isViewable)
                                                    <a href="{{ route('files.preview', $file) }}" title="Preview"
                                                        class="inline-flex items-center justify-center w-7 h-7 rounded text-gray-400 hover:text-indigo-600 hover:bg-indigo-50">
                                                        <i class="fa-solid fa-eye text-sm"></i>
                                                    </a>
                                                @endif
                                                <a href="{{ route('files.download', $file) }}" title="Download"
                                                    class="inline-flex items-center justify-center w-7 h-7 rounded text-gray-400 hover:text-emerald-600 hover:bg-emerald-50">
                                                    <i class="fa-solid fa-download text-sm"></i>
                                                </a>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="text-sm text-gray-500 italic text-center py-4">{{ $isId ? "Tidak ada file ulasan untuk Putaran $selectedRoundNumber." : "No review files for Round $selectedRoundNumber." }}
                                        </p>
                                    @endforelse
                                </div>
                            </div>

                            {{-- ==================== REVISIONS GRID (Author's Uploaded Revisions) ==================== --}}
                            <div class="bg-white border border-gray-200 shadow-sm rounded-xl overflow-hidden">
                                <div
                                    class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-gradient-to-r from-teal-50 to-emerald-50">
                                    <h3 class="text-base font-bold text-gray-900">
                                        <i class="fa-solid fa-file-circle-check text-teal-500 mr-2"></i>{{ $isId ? 'Revisi' : 'Revisions' }}
                                        <span class="text-xs text-gray-500 font-normal ml-2">({{ $isId ? 'Putaran' : 'Round' }}
                                            {{ $selectedRoundNumber }})</span>
                                        @if ($authorRevisionFiles->isNotEmpty())
                                            <span
                                                class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-teal-100 text-teal-700">
                                                {{ $authorRevisionFiles->count() }} {{ $isId ? 'file' : 'file(s)' }}
                                            </span>
                                        @endif
                                    </h3>
                                    @if ($authorRevisionFiles->isNotEmpty())
                                        <button type="button" @click="openNewRoundModal()"
                                            class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-indigo-600 bg-white border border-indigo-200 rounded-lg hover:bg-indigo-50 transition-colors">
                                            <i class="fa-solid fa-arrow-right-to-bracket mr-1.5"></i> {{ $isId ? 'Kirim ke Ulasan' : 'Send to Review' }}
                                        </button>
                                    @endif
                                </div>
                                <div class="p-6">
                                    @forelse($authorRevisionFiles as $file)
                                        <div
                                            class="flex items-center justify-between py-3 border-b border-gray-100 last:border-0 hover:bg-gray-50 rounded-lg px-3 -mx-3 transition-colors">
                                            <div class="flex items-center gap-3">
                                                @php
                                                    $ext = strtolower(pathinfo($file->file_name, PATHINFO_EXTENSION));
                                                    $iconClass = match ($ext) {
                                                        'pdf' => 'fa-file-pdf text-red-500',
                                                        'doc', 'docx' => 'fa-file-word text-blue-500',
                                                        default => 'fa-file text-gray-500',
                                                    };
                                                @endphp
                                                <div
                                                    class="w-9 h-9 rounded-lg bg-teal-50 flex items-center justify-center">
                                                    <i class="fa-solid {{ $iconClass }}"></i>
                                                </div>
                                                <div>
                                                    <p class="text-sm font-medium text-gray-900">
                                                        {{ $file->file_name }}
                                                    </p>
                                                    <p class="text-xs text-gray-500">
                                                        {{ $isId ? 'Diunggah oleh' : 'Uploaded by' }} <span
                                                            class="font-medium">{{ $file->uploader?->name ?? ($isId ? 'Penulis' : 'Author') }}</span>
                                                        &bull; {{ $file->created_at->format($isId ? 'd M Y - H:i' : 'M d, Y - H:i') }}
                                                    </p>
                                                </div>
                                            </div>
                                            <a href="{{ route('files.download', $file) }}"
                                                class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                                                <i class="fa-solid fa-download mr-1.5"></i> {{ $isId ? 'Unduh' : 'Download' }}
                                            </a>
                                        </div>
                                    @empty
                                        <div class="text-center py-8">
                                            <i class="fa-solid fa-clock-rotate-left text-gray-300 text-3xl"></i>
                                            <p class="text-sm text-gray-500 mt-3">{{ $isId ? "Tidak ada revisi untuk Putaran $selectedRoundNumber." : "No revisions for Round $selectedRoundNumber." }}
                                            </p>
                                            <p class="text-xs text-gray-400 mt-1">{{ $isId ? 'Penulis akan mengunggah naskah revisi di sini setelah revisi diminta.' : 'The author will upload revised files after revisions are requested.' }}</p>
                                        </div>
                                    @endforelse
                                </div>
                            </div>

                            {{-- Review Discussions - Stage 2 --}}
                            <x-discussion-panel :submission="$submission" :stageId="2" stageName="review"
                                :discussions="$allDiscussions" :participants="$participants" :journal="$journal" />
                        </div>

                        {{-- Sidebar --}}
                        <div class="lg:col-span-1 space-y-6">
                            {{-- Editor Decision Panel --}}
                            @if (auth()->user()->hasJournalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id))
                                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                                    <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-4">
                                        {{ $isId ? 'Keputusan Editor' : 'Editor Decision' }}</h4>

                                    @if ($submission->stage_id == 2 && $submission->status != 3)
                                        {{-- Active - Stage 2 and not declined --}}
                                        <div class="space-y-3">
                                            <button type="button" @click="openAcceptModal()"
                                                {{ !$canPerformAction ? 'disabled' : '' }}
                                                class="w-full inline-flex justify-center items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white {{ $canPerformAction ? 'bg-green-600 hover:bg-green-700' : 'bg-gray-100 text-gray-400 cursor-not-allowed' }}">
                                                <i class="fa-solid fa-check mr-2"></i> {{ $isId ? 'Terima Naskah' : 'Accept Submission' }}
                                            </button>
                                            {{-- Request Revisions - Opens Modal --}}
                                            <button type="button" @click="openRevisionModal()"
                                                {{ !$canPerformAction ? 'disabled' : '' }}
                                                class="w-full inline-flex justify-center items-center px-4 py-2 border {{ $canPerformAction ? 'border-yellow-300 text-yellow-700 bg-yellow-50 hover:bg-yellow-100' : 'border-gray-200 text-gray-400 bg-gray-50 cursor-not-allowed' }} shadow-sm text-sm font-medium rounded-md">
                                                <i class="fa-solid fa-pen mr-2"></i> {{ $isId ? 'Minta Revisi' : 'Request Revisions' }}
                                            </button>
                                            <form
                                                action="{{ route('journal.workflow.record-decision', ['journal' => $journal->slug, 'submission' => $submission->slug]) }}"
                                                method="POST"
                                                @if($canPerformAction) onsubmit="return confirm('{{ $isId ? 'Ini akan menolak naskah. Lanjutkan?' : 'This will decline the submission. Continue?' }}')" @endif>
                                                @csrf
                                                <input type="hidden" name="decision" value="decline">
                                                <button type="submit" {{ !$canPerformAction ? 'disabled' : '' }}
                                                    class="w-full inline-flex justify-center items-center px-4 py-2 border {{ $canPerformAction ? 'border-red-300 text-red-700 bg-white hover:bg-red-50' : 'border-gray-200 text-gray-400 bg-gray-50 cursor-not-allowed' }} shadow-sm text-sm font-medium rounded-md">
                                                    <i class="fa-solid fa-xmark mr-2"></i> {{ $isId ? 'Tolak' : 'Decline' }}
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        {{-- Disabled - Stage has passed or submission declined --}}
                                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-3 mb-4">
                                            <p class="text-sm text-gray-600 flex items-center">
                                                <i class="fa-solid fa-check-circle text-gray-400 mr-2"></i>
                                                @if ($submission->status == 3)
                                                    {{ $isId ? 'Naskah telah ditolak.' : 'Submission has been declined.' }}
                                                @elseif($submission->stage_id > 2)
                                                    {{ $isId ? 'Tahap review selesai. Dipindahkan ke' : 'Review stage complete. Moved to' }}
                                                    <strong
                                                        class="ml-1">{{ $isId ? ($submission->stage_id == 3 ? 'Penyuntingan' : ($submission->stage_id == 4 ? 'Produksi' : 'tahap berikutnya')) : ucfirst($stageNames[$submission->stage_id] ?? 'next stage') }}</strong>.
                                                @else
                                                    {{ $isId ? 'Menunggu tahap review.' : 'Awaiting review stage.' }}
                                                @endif
                                            </p>
                                        </div>
                                        <button disabled
                                            class="w-full mb-2 px-4 py-2 bg-gray-100 text-gray-400 rounded-md cursor-not-allowed text-sm font-medium">
                                            <i class="fa-solid fa-check mr-2"></i> {{ $isId ? 'Terima Naskah' : 'Accept Submission' }}
                                        </button>
                                        <button disabled
                                            class="w-full mb-2 px-4 py-2 bg-gray-100 text-gray-400 rounded-md cursor-not-allowed text-sm font-medium">
                                            <i class="fa-solid fa-pen mr-2"></i> {{ $isId ? 'Minta Revisi' : 'Request Revisions' }}
                                        </button>
                                        <button disabled
                                            class="w-full px-4 py-2 bg-gray-100 text-gray-400 rounded-md cursor-not-allowed text-sm font-medium">
                                            <i class="fa-solid fa-xmark mr-2"></i> {{ $isId ? 'Tolak' : 'Decline' }}
                                        </button>
                                    @endif
                                </div>
                            @endif

                            {{-- Participants (Modernized - OJS 3.3 Style) --}}
                            <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                                <div class="flex justify-between items-center mb-4">
                                    <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider">{{ $isId ? 'Partisipan' : 'Participants' }}
                                    </h4>
                                    @journalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id)
                                         <button type="button" @click="openAssignReviewerModal()"
                                             class="text-xs font-semibold px-3 py-1.5 bg-indigo-50 text-indigo-600 rounded-xl hover:bg-indigo-100 transition-colors flex items-center">
                                             <i class="fa-solid fa-plus text-xs mr-1"></i> {{ $isId ? 'Tugaskan' : 'Assign' }}
                                         </button>
                                    @endjournalPermission
                                </div>

                                @php
                                    // Group participants by role
                                    $groupedParticipants = [
                                        'Journal Manager' => [],
                                        'Editor' => [],
                                        'Section Editor' => [],
                                        'Author' => [],
                                        'Reviewer' => [],
                                    ];

                                    // Add editorial assignments
                                    foreach (
                                        $submission->editorialAssignments->where('is_active', true)
                                        as $assignment
                                    ) {
                                        $roleName = ucfirst(str_replace('_', ' ', $assignment->role));
                                        if (!isset($groupedParticipants[$roleName])) {
                                            $groupedParticipants[$roleName] = [];
                                        }
                                        $groupedParticipants[$roleName][] = [
                                            'user' => $assignment->user,
                                            'role' => $roleName,
                                            'assignment_id' => $assignment->id,
                                            'type' => 'editorial',
                                        ];
                                    }

                                    // Add all authors as participants
                                    foreach ($submission->authors as $author) {
                                        $groupedParticipants['Author'][] = [
                                            'user' => $author->user ?? \App\Models\User::where('email', $author->email)->first() ?? $author,
                                            'role' => 'Author',
                                            'type' => 'author',
                                        ];
                                    }

                                    // Role colors and initials
                                    $roleColors = [
                                        'Journal Manager' => 'bg-purple-500',
                                        'Editor' => 'bg-blue-500',
                                        'Section Editor' => 'bg-indigo-500',
                                        'Author' => 'bg-amber-500',
                                        'Reviewer' => 'bg-emerald-500',
                                    ];

                                    $userIsEditor = auth()
                                        ->user()
                                        ->hasJournalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id);
                                    $userIsSuperAdmin = auth()
                                        ->user()
                                        ->hasJournalPermission([\App\Models\Role::LEVEL_MANAGER], $journal->id);
                                @endphp

                                <div class="space-y-4">
                                    @foreach ($groupedParticipants as $role => $members)
                                        @if (count($members) > 0)
                                            {{-- Role Group Header --}}
                                            <div>
                                                <h5
                                                    class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-2">
                                                    {{ $roleLabels[$role] ?? $role }}
                                                </h5>
                                                <div class="space-y-2">
                                                    @foreach ($members as $member)
                                                        @php
                                                            $user = $member['user'];
                                                            $isCurrentUser = $user->id === auth()->id();
                                                            $initials = strtoupper(substr($user->name, 0, 1));
                                                            if (str_contains($user->name, ' ')) {
                                                                $parts = explode(' ', $user->name);
                                                                $initials = strtoupper(
                                                                    substr($parts[0], 0, 1) .
                                                                        substr($parts[1] ?? '', 0, 1),
                                                                );
                                                            }
                                                            $avatarColor = $roleColors[$role] ?? 'bg-gray-500';
                                                        @endphp
                                                        {{-- User Item --}}
                                                        <div
                                                            class="flex items-center gap-3 py-2 px-3 rounded-lg hover:bg-gray-50 transition-colors group">
                                                            {{-- Avatar --}}
                                                            <div
                                                                class="w-9 h-9 rounded-full {{ $avatarColor }} flex items-center justify-center text-white font-bold text-xs flex-shrink-0">
                                                                {{ $initials }}
                                                            </div>
                                                            {{-- Name --}}
                                                            <div class="flex-1 min-w-0">
                                                                <p
                                                                    class="text-sm font-semibold text-gray-900 truncate">
                                                                    {{ $user->name }}
                                                                    @if ($isCurrentUser)
                                                                        <span
                                                                            class="text-xs text-indigo-600 font-normal">({{ $isId ? 'Anda' : 'You' }})</span>
                                                                    @endif
                                                                </p>
                                                                <p class="text-xs text-gray-500 truncate">
                                                                    {{ $user->email }}
                                                                </p>
                                                            </div>

                                                            {{-- Editor View: Full Action Dropdown --}}
                                                            @if ($userIsEditor && !$isCurrentUser)
                                                                <div class="relative" x-data="{ openDropdown: false }">
                                                                    <button @click="openDropdown = !openDropdown"
                                                                        class="p-1.5 text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded transition-colors">
                                                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                                                    </button>

                                                                    {{-- Dropdown Menu --}}
                                                                    <div x-show="openDropdown"
                                                                        @click.away="openDropdown = false"
                                                                        x-transition:enter="transition ease-out duration-100"
                                                                        x-transition:enter-start="transform opacity-0 scale-95"
                                                                        x-transition:enter-end="transform opacity-100 scale-100"
                                                                        x-transition:leave="transition ease-in duration-75"
                                                                        x-transition:leave-start="transform opacity-100 scale-100"
                                                                        x-transition:leave-end="transform opacity-0 scale-95"
                                                                        class="absolute right-0 mt-2 w-48 rounded-lg shadow-lg bg-white ring-1 ring-black ring-opacity-5 z-10"
                                                                        style="display: none;">
                                                                        <div class="py-1">
                                                                            {{-- Notify Action --}}
                                                                            @if ($user->exists)
                                                                                <button type="button"
                                                                                    class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center gap-2">
                                                                                    <i
                                                                                        class="fa-solid fa-envelope text-indigo-500 w-4"></i>
                                                                                    <span>{{ $isId ? 'Kirim Email' : 'Send Email' }}</span>
                                                                                </button>
                                                                            @endif
 
                                                                            {{-- Login As (Super Admin Only) --}}
                                                                            @if ($userIsSuperAdmin && $user->exists && $user instanceof \App\Models\User)
                                                                                <form
                                                                                    action="{{ route('journal.users.login-as', ['journal' => $journal->slug, 'user' => $user]) }}"
                                                                                    method="POST" class="inline">
                                                                                    @csrf
                                                                                    <button type="submit"
                                                                                        class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center gap-2">
                                                                                        <i
                                                                                            class="fa-solid fa-user-shield text-purple-500 w-4"></i>
                                                                                        <span>{{ $isId ? 'Masuk Sebagai Pengguna' : 'Login As User' }}</span>
                                                                                    </button>
                                                                                </form>
                                                                            @endif
 
                                                                            <div class="border-t border-gray-100">
                                                                            </div>
 
                                                                            {{-- Remove Action (Not for Authors) --}}
                                                                            @if ($member['type'] === 'editorial')
                                                                                <form method="POST"
                                                                                    action="{{ route('journal.workflow.remove-editor', ['journal' => $journal->slug, 'submission' => $submission->slug, 'assignment' => $member['assignment_id']]) }}"
                                                                                    onsubmit="return confirm('{{ $isId ? 'Apakah Anda yakin ingin menghapus partisipan ini? Tindakan ini tidak dapat dibatalkan.' : 'Are you sure you want to remove this participant? This action cannot be undone.' }}');">
                                                                                    @csrf
                                                                                    @method('DELETE')
                                                                                    <button type="submit"
                                                                                        class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 flex items-center gap-2">
                                                                                        <i
                                                                                            class="fa-solid fa-trash w-4"></i>
                                                                                        <span>{{ $isId ? 'Hapus' : 'Remove' }}</span>
                                                                                    </button>
                                                                                </form>
                                                                            @endif
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach

                                    @if (array_sum(array_map('count', $groupedParticipants)) === 0)
                                        <p class="text-sm text-gray-400 italic text-center py-4">{{ $isId ? 'Tidak ada partisipan yang ditugaskan' : 'No participants assigned' }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif {{-- End of isAuthorView conditional --}}
                </div>
            @endif
            </div>

            {{-- ==================== COPYEDITING STAGE ==================== --}}
            <div x-show="activeStage === 'copyediting'" class="bg-gray-50/50 min-h-screen pt-6">
                <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                    {{-- Main Panel --}}
                    <div class="lg:col-span-3 space-y-6">

                        {{-- Draft Files (from Review Stage) - EDITOR ONLY --}}
                        @journalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id)
                            <div class="bg-white border border-gray-200 shadow-sm rounded-xl overflow-hidden">
                                <div class="px-6 py-4 border-b border-gray-200 bg-blue-50">
                                    <div class="flex items-start justify-between">
                                        <div>
                                            <h3 class="text-base font-bold text-gray-900">
                                                <i class="fa-solid fa-file-import text-blue-500 mr-2"></i>{{ $isId ? 'File Draf' : 'Draft Files' }}
                                            </h3>
                                            <p class="text-xs text-gray-600 mt-1">{{ $isId ? 'File dari tahap ulasan, siap untuk penyuntingan' : 'Files from the review stage, ready for copyediting' }}</p>
                                        </div>
                                        <button @click="openDraftFilesModal()"
                                            class="inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded-lg text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                            <i class="fa-solid fa-plus mr-1.5"></i>
                                            {{ $isId ? 'Unggah/Pilih File' : 'Upload/Select Files' }}
                                        </button>
                                    </div>
                                </div>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th scope="col"
                                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    {{ $isId ? 'File' : 'File' }}
                                                </th>
                                                <th scope="col"
                                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    {{ $isId ? 'Tipe' : 'Type' }}
                                                </th>
                                                <th scope="col"
                                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    {{ $isId ? 'Tanggal Ditambahkan' : 'Date Added' }}
                                                </th>
                                                <th scope="col"
                                                    class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    {{ $isId ? 'Aksi' : 'Actions' }}
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">
                                            @forelse($submission->files->where('stage', 'copyedit_draft') as $file)
                                                <tr class="hover:bg-gray-50 transition-colors">
                                                    <td class="px-6 py-4">
                                                        <div class="flex items-center">
                                                            @php
                                                                $extension = strtolower(
                                                                    pathinfo($file->file_name, PATHINFO_EXTENSION),
                                                                );
                                                                $iconClass = match ($extension) {
                                                                    'pdf' => 'fa-file-pdf text-red-500',
                                                                    'doc', 'docx' => 'fa-file-word text-blue-500',
                                                                    'xls', 'xlsx' => 'fa-file-excel text-green-500',
                                                                    'ppt',
                                                                    'pptx'
                                                                        => 'fa-file-powerpoint text-orange-500',
                                                                    default => 'fa-file-lines text-gray-500',
                                                                };
                                                            @endphp
                                                            <div
                                                                class="w-10 h-10 rounded-lg bg-blue-50 flex items-center justify-center mr-3 flex-shrink-0">
                                                                <i class="fa-solid {{ $iconClass }} text-lg"></i>
                                                            </div>
                                                            <div class="min-w-0 flex-1">
                                                                <p class="text-sm font-medium text-gray-900 break-all whitespace-normal">
                                                                    {{ $file->file_name }}
                                                                </p>
                                                                <p class="text-xs text-gray-500 mt-1">
                                                                    {{ number_format($file->file_size / 1024, 0) }} KB
                                                                </p>
                                                                {{-- OJS 3 Modern Sub-File Action Badges (More Information | Edit | Delete) --}}
                                                                <div class="flex items-center gap-1.5 mt-2 flex-wrap">
                                                                    <button type="button" @click="openFileInformationModal('{{ $file->id }}', @js($file->file_name))"
                                                                        class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold text-slate-600 bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 hover:border-indigo-200 border border-slate-200/60 transition-all shadow-2xs">
                                                                        <i class="fa-solid fa-circle-info mr-1.5 text-indigo-500 text-[10px]"></i>
                                                                        {{ $isId ? 'Informasi' : 'More Information' }}
                                                                    </button>

                                                                    @if (!$isAuthorView)
                                                                        <button type="button" @click="openEditFileModal('{{ $file->id }}', @js($file->file_name))"
                                                                            class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold text-slate-600 bg-slate-100 hover:bg-amber-50 hover:text-amber-600 hover:border-amber-200 border border-slate-200/60 transition-all shadow-2xs">
                                                                            <i class="fa-solid fa-pen-to-square mr-1.5 text-amber-500 text-[10px]"></i>
                                                                            {{ $isId ? 'Edit' : 'Edit' }}
                                                                        </button>

                                                                        <form action="{{ route('journal.files.destroy', ['journal' => $journal->slug, 'file' => $file->id]) }}"
                                                                            method="POST" class="inline" onsubmit="return confirm('{{ $isId ? 'Apakah Anda yakin ingin menghapus file ini?' : 'Are you sure you want to delete this file?' }}')">
                                                                            @csrf
                                                                            @method('DELETE')
                                                                            <button type="submit"
                                                                                class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold text-slate-600 bg-slate-100 hover:bg-rose-50 hover:text-rose-600 hover:border-rose-200 border border-slate-200/60 transition-all shadow-2xs">
                                                                                <i class="fa-solid fa-trash-can mr-1.5 text-rose-500 text-[10px]"></i>
                                                                                {{ $isId ? 'Hapus' : 'Delete' }}
                                                                            </button>
                                                                        </form>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap">
                                                        <span
                                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                            {{ $file->file_type_label }}
                                                        </span>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                        {{ $file->created_at->format('M d, Y') }}
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                        <div class="flex items-center justify-end gap-2">
                                                            @php
                                                                $viewableExtensions = [
                                                                    'pdf',
                                                                    'doc',
                                                                    'docx',
                                                                    'xls',
                                                                    'xlsx',
                                                                    'ppt',
                                                                    'pptx',
                                                                    'odt',
                                                                ];
                                                                $isViewable = in_array($extension, $viewableExtensions);
                                                            @endphp
                                                            @if ($isViewable)
                                                                <a href="{{ route('files.preview', $file) }}"
                                                                    title="Preview"
                                                                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 transition-colors">
                                                                    <i class="fa-solid fa-eye"></i>
                                                                </a>
                                                            @endif
                                                            <a href="{{ route('files.download', $file) }}"
                                                                title="Download"
                                                                class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-500 hover:text-emerald-600 hover:bg-emerald-50 transition-colors">
                                                                <i class="fa-solid fa-download"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="4"
                                                        class="px-6 py-8 text-center text-sm text-gray-500 italic">
                                                        {{ $isId ? 'Tidak ada file draf tersedia. File akan muncul di sini setelah diterima dari tahap Ulasan.' : 'No draft files available. Files will appear here after acceptance from the Review stage.' }}
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endjournalPermission

                        {{-- Copyedited Files (Final Edited Versions) --}}
                        <div class="bg-white border border-gray-200 shadow-sm rounded-xl overflow-hidden">
                            <div class="px-6 py-4 border-b border-gray-200 bg-teal-50">
                                <div class="flex items-start justify-between">
                                    <div>
                                        <h3 class="text-base font-bold text-gray-900">
                                            <i class="fa-solid fa-file-pen text-teal-500 mr-2"></i>{{ $isId ? 'Hasil Penyuntingan' : 'Copyedited' }}
                                        </h3>
                                        <p class="text-xs text-gray-600 mt-1">{{ $isId ? 'File final yang telah melalui proses penyuntingan, siap untuk Produksi' : 'Final files that have undergone copyediting, ready for Production' }}</p>
                                    </div>
                                    {{-- Authors can also upload copyedited files --}}
                                    @if (auth()->user()->hasJournalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id) ||
                                            $submission->user_id === auth()->id())
                                        <button @click="openFileModal('copyedited')"
                                            class="inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded-lg text-white bg-teal-600 hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500">
                                            <i class="fa-solid fa-upload mr-1.5"></i>
                                            {{ $isId ? 'Unggah File Hasil Sunting' : 'Upload Copyedited File' }}
                                        </button>
                                    @endif
                                </div>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th scope="col"
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                {{ $isId ? 'File' : 'File' }}
                                            </th>
                                            <th scope="col"
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                {{ $isId ? 'Tipe' : 'Type' }}
                                            </th>
                                            <th scope="col"
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                {{ $isId ? 'Tanggal Ditambahkan' : 'Date Added' }}
                                            </th>
                                            <th scope="col"
                                                class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                {{ $isId ? 'Aksi' : 'Actions' }}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        @forelse($submission->files->where('stage', 'copyedited') as $file)
                                            <tr class="hover:bg-gray-50 transition-colors">
                                                <td class="px-6 py-4">
                                                    <div class="flex items-center">
                                                        @php
                                                            $extension = strtolower(
                                                                pathinfo($file->file_name, PATHINFO_EXTENSION),
                                                            );
                                                            $iconClass = match ($extension) {
                                                                'pdf' => 'fa-file-pdf text-red-500',
                                                                'doc', 'docx' => 'fa-file-word text-blue-500',
                                                                'xls', 'xlsx' => 'fa-file-excel text-green-500',
                                                                'ppt', 'pptx' => 'fa-file-powerpoint text-orange-500',
                                                                default => 'fa-file-lines text-gray-500',
                                                            };
                                                        @endphp
                                                        <div
                                                            class="w-10 h-10 rounded-lg bg-teal-50 flex items-center justify-center mr-3 flex-shrink-0">
                                                            <i class="fa-solid {{ $iconClass }} text-lg"></i>
                                                        </div>
                                                        <div class="min-w-0 flex-1">
                                                                <p class="text-sm font-medium text-gray-900 break-all whitespace-normal">
                                                                    {{ $file->file_name }}
                                                                </p>
                                                                <p class="text-xs text-gray-500 mt-1">
                                                                    {{ number_format($file->file_size / 1024, 0) }} KB
                                                                </p>
                                                                {{-- OJS 3 Modern Sub-File Action Badges (More Information | Edit | Delete) --}}
                                                                <div class="flex items-center gap-1.5 mt-2 flex-wrap">
                                                                    <button type="button" @click="openFileInformationModal('{{ $file->id }}', @js($file->file_name))"
                                                                        class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold text-slate-600 bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 hover:border-indigo-200 border border-slate-200/60 transition-all shadow-2xs">
                                                                        <i class="fa-solid fa-circle-info mr-1.5 text-indigo-500 text-[10px]"></i>
                                                                        {{ $isId ? 'Informasi' : 'More Information' }}
                                                                    </button>

                                                                    @if (!$isAuthorView)
                                                                        <button type="button" @click="openEditFileModal('{{ $file->id }}', @js($file->file_name))"
                                                                            class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold text-slate-600 bg-slate-100 hover:bg-amber-50 hover:text-amber-600 hover:border-amber-200 border border-slate-200/60 transition-all shadow-2xs">
                                                                            <i class="fa-solid fa-pen-to-square mr-1.5 text-amber-500 text-[10px]"></i>
                                                                            {{ $isId ? 'Edit' : 'Edit' }}
                                                                        </button>

                                                                        <form action="{{ route('journal.files.destroy', ['journal' => $journal->slug, 'file' => $file->id]) }}"
                                                                            method="POST" class="inline" onsubmit="return confirm('{{ $isId ? 'Apakah Anda yakin ingin menghapus file ini?' : 'Are you sure you want to delete this file?' }}')">
                                                                            @csrf
                                                                            @method('DELETE')
                                                                            <button type="submit"
                                                                                class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold text-slate-600 bg-slate-100 hover:bg-rose-50 hover:text-rose-600 hover:border-rose-200 border border-slate-200/60 transition-all shadow-2xs">
                                                                                <i class="fa-solid fa-trash-can mr-1.5 text-rose-500 text-[10px]"></i>
                                                                                {{ $isId ? 'Hapus' : 'Delete' }}
                                                                            </button>
                                                                        </form>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap">
                                                    <span
                                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-teal-100 text-teal-800">
                                                        {{ $file->file_type_label }}
                                                    </span>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                    {{ $file->created_at->format('M d, Y') }}
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                    <div class="flex items-center justify-end gap-2">
                                                        @php
                                                            $viewableExtensions = [
                                                                'pdf',
                                                                'doc',
                                                                'docx',
                                                                'xls',
                                                                'xlsx',
                                                                'ppt',
                                                                'pptx',
                                                                'odt',
                                                            ];
                                                            $isViewable = in_array($extension, $viewableExtensions);
                                                        @endphp
                                                        @if ($isViewable)
                                                            <a href="{{ route('files.preview', $file) }}"
                                                                title="Preview"
                                                                class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 transition-colors">
                                                                <i class="fa-solid fa-eye"></i>
                                                            </a>
                                                        @endif
                                                        <a href="{{ route('files.download', $file) }}"
                                                            title="Download"
                                                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-500 hover:text-emerald-600 hover:bg-emerald-50 transition-colors">
                                                            <i class="fa-solid fa-download"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4"
                                                    class="px-6 py-8 text-center text-sm text-gray-500 italic">
                                                    {{ $isId ? 'Belum ada file hasil penyuntingan. Unggah versi final yang telah disunting di sini.' : 'No copyedited files yet. Upload the final edited versions here.' }}
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- Copyediting Discussions - Stage 3 --}}
                        <x-discussion-panel :submission="$submission" :stageId="3" stageName="copyediting"
                            :discussions="$allDiscussions" :participants="$participants" :journal="$journal" />
                    </div>

                    {{-- Sidebar --}}
                    <div class="lg:col-span-1 space-y-6">
                        @if (auth()->user()->hasJournalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id))
                            <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                                <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-4">{{ $isId ? 'Aksi Alur Kerja' : 'Workflow Actions' }}
                                </h4>
                                @if ($submission->stage_id == 3 && $submission->status != 3)
                                    {{-- Info Box --}}
                                    <div class="bg-teal-50 border border-teal-200 rounded-lg p-3 mb-4">
                                        <div class="flex items-start">
                                            <i class="fa-solid fa-info-circle text-teal-500 mt-0.5 mr-2"></i>
                                            <p class="text-xs text-teal-700">
                                                {{ $isId ? 'Lanjutkan file Hasil Penyuntingan ke tahap Produksi setelah proses penyuntingan selesai.' : 'Promote Copyedited files to Production stage when editing is complete.' }}
                                            </p>
                                        </div>
                                    </div>
                                    <button @click="openSendToProductionModal()"
                                        {{ !$canPerformAction ? 'disabled' : '' }}
                                        class="w-full inline-flex justify-center items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-lg text-white {{ $canPerformAction ? 'bg-teal-600 hover:bg-teal-700 focus:ring-teal-500 focus:ring-2 focus:ring-offset-2' : 'bg-gray-100 text-gray-400 cursor-not-allowed' }} transition-colors focus:outline-none">
                                        <i class="fa-solid fa-arrow-right mr-2"></i> {{ $isId ? 'Kirim ke Produksi' : 'Send to Production' }}
                                    </button>
                                @elseif($submission->stage_id > 3 && $submission->status != 3)
                                    <div x-data="{ changingDecision: false }">
                                        <div x-show="!changingDecision" class="space-y-3">
                                            <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                                                <p class="text-sm text-gray-600 flex items-center">
                                                    <i class="fa-solid fa-check-circle text-emerald-500 mr-2"></i>
                                                    {{ $isId ? 'Dikirim ke produksi.' : 'Sent to production.' }}
                                                </p>
                                            </div>
                                            <button @click="changingDecision = true"
                                                class="text-sm text-indigo-600 font-medium hover:underline focus:outline-none block">
                                                {{ $isId ? 'Ubah keputusan' : 'Change decision' }}
                                            </button>
                                        </div>

                                        <div x-show="changingDecision" style="display: none;" class="space-y-3">
                                            <div class="bg-teal-50 border border-teal-200 rounded-lg p-3 mb-2">
                                                <div class="flex items-start">
                                                    <i class="fa-solid fa-info-circle text-teal-500 mt-0.5 mr-2"></i>
                                                    <p class="text-xs text-teal-700">
                                                        {{ $isId ? 'Lanjutkan file Hasil Penyuntingan ke tahap Produksi setelah proses penyuntingan selesai.' : 'Promote Copyedited files to Production stage when editing is complete.' }}
                                                    </p>
                                                </div>
                                            </div>
                                            <button @click="openSendToProductionModal()"
                                                {{ !$canPerformAction ? 'disabled' : '' }}
                                                class="w-full inline-flex justify-center items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-lg text-white {{ $canPerformAction ? 'bg-teal-600 hover:bg-teal-700 focus:ring-teal-500 focus:ring-2 focus:ring-offset-2' : 'bg-gray-100 text-gray-400 cursor-not-allowed' }} transition-colors focus:outline-none">
                                                <i class="fa-solid fa-arrow-right mr-2"></i> {{ $isId ? 'Kirim ke Produksi' : 'Send to Production' }}
                                            </button>
                                            <button @click="changingDecision = false"
                                                class="text-xs text-gray-500 hover:text-gray-700 underline focus:outline-none w-full text-center block pt-1">
                                                {{ $isId ? 'Batal' : 'Cancel' }}
                                            </button>
                                        </div>
                                    </div>
                                @else
                                    <div class="bg-gray-50 border border-gray-200 rounded-lg p-3 mb-4">
                                        <p class="text-sm text-gray-600 flex items-center">
                                            <i class="fa-solid fa-check-circle text-gray-400 mr-2"></i>
                                            @if ($submission->status == 3)
                                                {{ $isId ? 'Naskah telah ditolak.' : 'Submission has been declined.' }}
                                            @else
                                                {{ $isId ? 'Menunggu tahap penyuntingan.' : 'Awaiting copyediting stage.' }}
                                            @endif
                                        </p>
                                    </div>
                                    <button disabled
                                        class="w-full inline-flex justify-center items-center px-4 py-2 bg-gray-100 text-gray-400 rounded-lg cursor-not-allowed text-sm font-medium">
                                        <i class="fa-solid fa-arrow-right mr-2"></i> {{ $isId ? 'Kirim ke Produksi' : 'Send to Production' }}
                                    </button>
                                @endif
                            </div>
                        @endif

                        {{-- Participants (Modernized - OJS 3.3 Style) --}}
                        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                            <div class="flex justify-between items-center mb-4">
                                <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider">{{ $isId ? 'Partisipan' : 'Participants' }}
                                </h4>
                                @journalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id)
                                    <button @click="openParticipantModal('copyediting')"
                                        class="text-xs font-medium px-3 py-1.5 bg-indigo-50 text-indigo-600 rounded-lg hover:bg-indigo-100 transition-colors">
                                        <i class="fa-solid fa-plus text-xs mr-1"></i> {{ $isId ? 'Tugaskan' : 'Assign' }}
                                    </button>
                                @endjournalPermission
                            </div>

                            @php
                                // Group participants by role
                                $groupedParticipants = [
                                    'Journal Manager' => [],
                                    'Editor' => [],
                                    'Section Editor' => [],
                                    'Author' => [],
                                    'Reviewer' => [],
                                ];

                                // Add editorial assignments
                                foreach ($submission->editorialAssignments->where('is_active', true) as $assignment) {
                                    $roleName = ucfirst(str_replace('_', ' ', $assignment->role));
                                    if (!isset($groupedParticipants[$roleName])) {
                                        $groupedParticipants[$roleName] = [];
                                    }
                                    $groupedParticipants[$roleName][] = [
                                        'user' => $assignment->user,
                                        'role' => $roleName,
                                        'assignment_id' => $assignment->id,
                                        'type' => 'editorial',
                                    ];
                                }

                                // Add all authors as participants
                                foreach ($submission->authors as $author) {
                                    $groupedParticipants['Author'][] = [
                                        'user' => $author->user ?? \App\Models\User::where('email', $author->email)->first() ?? $author,
                                        'role' => 'Author',
                                        'type' => 'author',
                                    ];
                                }

                                // Role colors and initials
                                $roleColors = [
                                    'Journal Manager' => 'bg-purple-500',
                                    'Editor' => 'bg-blue-500',
                                    'Section Editor' => 'bg-indigo-500',
                                    'Author' => 'bg-amber-500',
                                    'Reviewer' => 'bg-emerald-500',
                                ];

                                $userIsEditor = auth()
                                    ->user()
                                    ->hasJournalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id);
                                $userIsSuperAdmin = auth()
                                    ->user()
                                    ->hasJournalPermission([\App\Models\Role::LEVEL_MANAGER], $journal->id);
                            @endphp

                            <div class="space-y-4">
                                @foreach ($groupedParticipants as $role => $members)
                                    @if (count($members) > 0)
                                        {{-- Role Group Header --}}
                                        <div>
                                            <h5
                                                class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-2">
                                                {{ $roleLabels[$role] ?? $role }}
                                            </h5>
                                            <div class="space-y-2">
                                                @foreach ($members as $member)
                                                    @php
                                                        $user = $member['user'];
                                                        $isCurrentUser = $user->id === auth()->id();
                                                        $initials = strtoupper(substr($user->name, 0, 1));
                                                        if (str_contains($user->name, ' ')) {
                                                            $parts = explode(' ', $user->name);
                                                            $initials = strtoupper(
                                                                substr($parts[0], 0, 1) . substr($parts[1] ?? '', 0, 1),
                                                            );
                                                        }
                                                        $avatarColor = $roleColors[$role] ?? 'bg-gray-500';
                                                    @endphp
                                                    {{-- User Item --}}
                                                    <div
                                                        class="flex items-center gap-3 py-2 px-3 rounded-lg hover:bg-gray-50 transition-colors group">
                                                        {{-- Avatar --}}
                                                        <div
                                                            class="w-9 h-9 rounded-full {{ $avatarColor }} flex items-center justify-center text-white font-bold text-xs flex-shrink-0">
                                                            {{ $initials }}
                                                        </div>
                                                        {{-- Name --}}
                                                        <div class="flex-1 min-w-0">
                                                            <p class="text-sm font-semibold text-gray-900 truncate">
                                                                {{ $user->name }}
                                                                @if ($isCurrentUser)
                                                                    <span
                                                                        class="text-xs text-indigo-600 font-normal">({{ $isId ? 'Anda' : 'You' }})</span>
                                                                @endif
                                                            </p>
                                                            <p class="text-xs text-gray-500 truncate">
                                                                {{ $user->email }}
                                                            </p>
                                                        </div>

                                                        {{-- Editor View: Full Action Dropdown --}}
                                                        @if ($userIsEditor && !$isCurrentUser)
                                                            <div class="relative" x-data="{ openDropdown: false }">
                                                                <button @click="openDropdown = !openDropdown"
                                                                    class="p-1.5 text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded transition-colors">
                                                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                                                </button>

                                                                {{-- Dropdown Menu --}}
                                                                <div x-show="openDropdown"
                                                                    @click.away="openDropdown = false"
                                                                    x-transition:enter="transition ease-out duration-100"
                                                                    x-transition:enter-start="transform opacity-0 scale-95"
                                                                    x-transition:enter-end="transform opacity-100 scale-100"
                                                                    x-transition:leave="transition ease-in duration-75"
                                                                    x-transition:leave-start="transform opacity-100 scale-100"
                                                                    x-transition:leave-end="transform opacity-0 scale-95"
                                                                    class="absolute right-0 mt-2 w-48 rounded-lg shadow-lg bg-white ring-1 ring-black ring-opacity-5 z-10"
                                                                    style="display: none;">
                                                                    <div class="py-1">
                                                                        {{-- Notify Action --}}
                                                                        @if ($user->exists)
                                                                            <button type="button"
                                                                                class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center gap-2">
                                                                                <i
                                                                                    class="fa-solid fa-envelope text-indigo-500 w-4"></i>
                                                                                <span>{{ $isId ? 'Kirim Email' : 'Send Email' }}</span>
                                                                            </button>
                                                                        @endif

                                                                        {{-- Login As (Super Admin Only) --}}
                                                                        @if ($userIsSuperAdmin && $user->exists && $user instanceof \App\Models\User)
                                                                            <form
                                                                                action="{{ route('journal.users.login-as', ['journal' => $journal->slug, 'user' => $user]) }}"
                                                                                method="POST" class="inline">
                                                                                @csrf
                                                                                <button type="submit"
                                                                                    class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center gap-2">
                                                                                    <i
                                                                                        class="fa-solid fa-user-shield text-purple-500 w-4"></i>
                                                                                    <span>{{ $isId ? 'Masuk Sebagai Pengguna' : 'Login As User' }}</span>
                                                                                </button>
                                                                            </form>
                                                                        @endif

                                                                        <div class="border-t border-gray-100"></div>

                                                                        {{-- Remove Action (Not for Authors) --}}
                                                                        @if ($member['type'] === 'editorial')
                                                                            <form method="POST"
                                                                                action="{{ route('journal.workflow.remove-editor', ['journal' => $journal->slug, 'submission' => $submission->slug, 'assignment' => $member['assignment_id']]) }}"
                                                                                onsubmit="return confirm('{{ $isId ? 'Apakah Anda yakin ingin menghapus partisipan ini? Tindakan ini tidak dapat dibatalkan.' : 'Are you sure you want to remove this participant? This action cannot be undone.' }}');">
                                                                                @csrf
                                                                                @method('DELETE')
                                                                                <button type="submit"
                                                                                    class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 flex items-center gap-2">
                                                                                    <i
                                                                                        class="fa-solid fa-trash w-4"></i>
                                                                                    <span>{{ $isId ? 'Hapus' : 'Remove' }}</span>
                                                                                </button>
                                                                            </form>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                @endforeach

                                @if (array_sum(array_map('count', $groupedParticipants)) === 0)
                                    <p class="text-sm text-gray-400 italic text-center py-4">{{ $isId ? 'Tidak ada partisipan yang ditugaskan' : 'No participants assigned' }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @php
                $issueOptions = ($issues ?? collect())->map(function ($i) {
                    $title = $i->title ? " - {$i->title}" : '';
                    $status = $i->is_published ? ' [Published]' : ' [Future]';
                    return [
                        'id' => $i->id,
                        'label' => "Vol {$i->volume}, No {$i->number} ({$i->year}){$title}{$status}",
                        'is_published' => $i->is_published,
                    ];
                });
            @endphp
            {{-- ==================== PRODUCTION STAGE ==================== --}}
            <div x-show="activeStage === 'production'" class="bg-gray-50/50 min-h-screen pt-6"
                x-data='{
                    scheduleModalOpen: false,
                    issues: {{ json_encode($issueOptions) }},
                    selectedIssueId: "{{ $submission->issue_id ?? '' }}",
                    isLoadingIssues: false,
                
                    openScheduleModal() {
                        this.scheduleModalOpen = true;
                    }
                }'>
                <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">

                    {{-- Main Panel Area --}}
                    <div class="lg:col-span-3 space-y-6">


                        {{-- ====== PRODUCTION READY FILES PANEL ====== --}}
                        <div class="bg-white border border-gray-200 shadow-sm rounded-xl overflow-hidden">
                            <div
                                class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-gray-50">
                                <div>
                                    <h3 class="text-base font-bold text-gray-900">
                                        <i class="fa-solid fa-file-circle-check text-emerald-500 mr-2"></i>{{ $isId ? 'File Siap Produksi' : 'Production Ready Files' }}
                                    </h3>
                                    <p class="text-xs text-gray-500 mt-0.5">{{ $isId ? 'File hasil sunting yang dilanjutkan dari Penyuntingan. Unduh file ini untuk membuat galley final (PDF/HTML).' : 'Edited files promoted from Copyediting. Download these to create final galleys (PDF/HTML).' }}</p>
                                </div>
                            </div>

                            {{-- Production Ready Files Table --}}
                            @php
                                $productionReadyFiles = $submission->files->whereIn('stage', [
                                    'production',
                                    'production_ready',
                                ]);
                            @endphp
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                                {{ $isId ? 'Nama File' : 'File Name' }}</th>
                                            <th
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                                {{ $isId ? 'Ukuran' : 'Size' }}</th>
                                            <th
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                                {{ $isId ? 'Diunggah' : 'Uploaded' }}</th>
                                            <th
                                                class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                                {{ $isId ? 'Aksi' : 'Actions' }}</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        @forelse($productionReadyFiles as $file)
                                            <tr class="hover:bg-gray-50 transition-colors">
                                                <td class="px-6 py-4">
                                                    <div class="flex items-center">
                                                        <div
                                                            class="flex-shrink-0 w-10 h-10 rounded-lg bg-emerald-100 flex items-center justify-center mr-3">
                                                            <i class="fa-solid fa-file-lines text-emerald-600"></i>
                                                        </div>
                                                        <div>
                                                            <p class="text-sm font-medium text-gray-900">
                                                                {{ $file->file_name }}
                                                            </p>
                                                            <p class="text-xs text-gray-500">
                                                                {{ $file->file_type_label ?? ucfirst($file->file_type ?? 'Document') }}
                                                            </p>
                                                            {{-- OJS 3 Modern Sub-File Action Badges (More Information | Edit | Delete) --}}
                                                            <div class="flex items-center gap-1.5 mt-2 flex-wrap">
                                                                <button type="button" @click="openFileInformationModal('{{ $file->id }}', @js($file->file_name))"
                                                                    class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold text-slate-600 bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 hover:border-indigo-200 border border-slate-200/60 transition-all shadow-2xs">
                                                                    <i class="fa-solid fa-circle-info mr-1.5 text-indigo-500 text-[10px]"></i>
                                                                    {{ $isId ? 'Informasi' : 'More Information' }}
                                                                </button>

                                                                @if (!$isAuthorView)
                                                                    <button type="button" @click="openEditFileModal('{{ $file->id }}', @js($file->file_name))"
                                                                        class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold text-slate-600 bg-slate-100 hover:bg-amber-50 hover:text-amber-600 hover:border-amber-200 border border-slate-200/60 transition-all shadow-2xs">
                                                                        <i class="fa-solid fa-pen-to-square mr-1.5 text-amber-500 text-[10px]"></i>
                                                                        {{ $isId ? 'Edit' : 'Edit' }}
                                                                    </button>

                                                                    <form action="{{ route('journal.files.destroy', ['journal' => $journal->slug, 'file' => $file->id]) }}"
                                                                        method="POST" class="inline" onsubmit="return confirm('{{ $isId ? 'Apakah Anda yakin ingin menghapus file ini?' : 'Are you sure you want to delete this file?' }}')">
                                                                        @csrf
                                                                        @method('DELETE')
                                                                        <button type="submit"
                                                                            class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold text-slate-600 bg-slate-100 hover:bg-rose-50 hover:text-rose-600 hover:border-rose-200 border border-slate-200/60 transition-all shadow-2xs">
                                                                            <i class="fa-solid fa-trash-can mr-1.5 text-rose-500 text-[10px]"></i>
                                                                            {{ $isId ? 'Hapus' : 'Delete' }}
                                                                        </button>
                                                                    </form>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                    {{ number_format($file->file_size / 1024, 0) }} KB
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                    {{ $file->created_at->format('M d, Y') }}
                                                </td>
                                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                                    <a href="{{ route('files.download', $file) }}" target="_blank"
                                                        class="inline-flex items-center px-3 py-1.5 text-sm font-medium text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg transition-colors"
                                                        title="{{ $isId ? 'Unduh' : 'Download' }}">
                                                        <i class="fa-solid fa-download mr-1.5"></i> {{ $isId ? 'Unduh' : 'Download' }}
                                                    </a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="px-6 py-12 text-center">
                                                    <div class="flex flex-col items-center">
                                                        <div
                                                            class="w-12 h-12 bg-gray-100 rounded-full flex items-center justify-center mb-3">
                                                            <i
                                                                class="fa-solid fa-folder-open text-gray-400 text-xl"></i>
                                                        </div>
                                                        <p class="text-sm font-medium text-gray-900">{{ $isId ? 'Belum ada file siap produksi' : 'No production-ready files yet' }}</p>
                                                        <p class="text-xs text-gray-500 mt-1 max-w-xs">{{ $isId ? 'File akan muncul di sini setelah aksi "Kirim ke Produksi" dilakukan dari tahap Penyuntingan.' : 'Files will appear here after the "Send to Production" action from Copyediting stage.' }}</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>


                        {{-- Production Discussions - Stage 4 --}}
                        <x-discussion-panel :submission="$submission" :stageId="4" stageName="production"
                            :discussions="$allDiscussions" :participants="$participants" :journal="$journal" />

                    </div>

                    {{-- ====== SIDEBAR ====== --}}
                    <div class="lg:col-span-1 space-y-6">

                        {{-- Publication Status Card --}}
                        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                            <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-4">{{ $isId ? 'Publikasi' : 'Publication' }}
                            </h4>

                            {{-- Published State --}}
                            <template x-if="submissionStatus === 'published'">
                                <div>
                                    <div class="bg-emerald-50 border border-emerald-200 rounded-lg p-4 mb-4">
                                        <div class="flex items-center">
                                            <i class="fa-solid fa-check-circle text-emerald-500 text-xl mr-3"></i>
                                            <div>
                                                <p class="text-sm font-semibold text-emerald-800">{{ $isId ? 'Diterbitkan' : 'Published' }}</p>
                                                <p class="text-xs text-emerald-600"
                                                    x-text="pubState?.date_published || '{{ $submission->published_at?->format('M d, Y') }}'">
                                                    {{ $submission->published_at?->format('M d, Y') }}
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                    <p class="text-sm text-gray-600 mb-4"
                                        x-show="pubState?.issue_identifier || '{{ $submission->issue?->identifier }}'">
                                        <i class="fa-solid fa-book text-gray-400 mr-2"></i>
                                        <span x-text="pubState?.issue_identifier || '{{ $submission->issue?->identifier }}'">
                                            {{ $submission->issue?->identifier }}
                                        </span>
                                    </p>
                                    @journalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id)
                                        <div class="space-y-2">
                                            <button type="button" @click="setMainTab('publication')"
                                                class="w-full inline-flex justify-center items-center px-4 py-2 border border-gray-200 text-sm font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50 transition-colors">
                                                <i class="fa-solid fa-arrow-right mr-2"></i> {{ $isId ? 'Kelola di Tab Publikasi' : 'Manage in Publication Tab' }}
                                            </button>
                                            <button type="button" @click="openUnpublishModal()"
                                                class="w-full inline-flex justify-center items-center px-4 py-2 border border-red-200 text-sm font-medium rounded-lg text-red-700 bg-white hover:bg-red-50 transition-colors">
                                                <i class="fa-solid fa-eye-slash mr-2"></i> {{ $isId ? 'Batal Terbitkan' : 'Unpublish' }}
                                            </button>
                                        </div>
                                    @endjournalPermission
                                </div>
                            </template>

                            {{-- Scheduled / Issue Assigned State --}}
                            <template x-if="submissionStatus !== 'published' && (submissionStatus === 'scheduled' || pubState?.issue_id)">
                                <div>
                                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
                                        <div class="flex items-center">
                                            <i class="fa-solid fa-calendar-check text-blue-500 text-xl mr-3"></i>
                                            <div>
                                                <p class="text-sm font-semibold text-blue-800"
                                                    x-text="submissionStatus === 'scheduled' ? '{{ $isId ? 'Dijadwalkan' : 'Scheduled' }}' : '{{ $isId ? 'Terbitan Ditugaskan' : 'Issue Assigned' }}'">Scheduled</p>
                                                <p class="text-xs text-blue-600"
                                                    x-text="pubState?.issue_identifier || '{{ $submission->issue?->identifier }}'">
                                                    {{ $submission->issue?->identifier }}
                                                </p>
                                            </div>
                                        </div>
                                    </div>

                                    @journalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id)
                                        <div class="space-y-2">
                                            <button type="button" @click="setMainTab('publication', 'issue')"
                                                class="w-full inline-flex justify-center items-center px-4 py-2.5 border border-transparent text-sm font-medium rounded-lg text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition-colors">
                                                <i class="fa-solid fa-arrow-right mr-2"></i> {{ $isId ? 'Kelola di Tab Publikasi' : 'Manage in Publication Tab' }}
                                            </button>
                                        </div>
                                    @endjournalPermission
                                </div>
                            </template>

                            {{-- Not Scheduled State --}}
                            <template x-if="submissionStatus !== 'published' && submissionStatus !== 'scheduled' && !pubState?.issue_id">
                                <div>
                                    <p class="text-sm text-gray-500 mb-4">
                                        {{ $isId ? 'Naskah ini belum dijadwalkan untuk publikasi.' : 'This submission is not scheduled for publication yet.' }}
                                    </p>

                                    @journalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id)
                                        <button type="button" @click="setMainTab('publication')"
                                            class="w-full inline-flex justify-center items-center px-4 py-2.5 border border-transparent text-sm font-medium rounded-lg text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition-colors">
                                            <i class="fa-solid fa-arrow-right mr-2"></i> {{ $isId ? 'Jadwalkan untuk Publikasi' : 'Schedule for Publication' }}
                                        </button>
                                        <p class="text-xs text-gray-500 mt-2 text-center">
                                            {{ $isId ? 'Kelola galley dan jadwalkan publikasi di tab Publikasi.' : 'Manage galleys and schedule publication in the Publication tab.' }}
                                        </p>
                                    @endjournalPermission
                                </div>
                            </template>
                        </div>

                        {{-- Participants (Modernized - OJS 3.3 Style) --}}
                        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                            <div class="flex justify-between items-center mb-4">
                                <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider">{{ $isId ? 'Partisipan' : 'Participants' }}
                                </h4>
                                @journalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id)
                                    <button @click="openParticipantModal('production')"
                                        class="text-xs font-medium px-3 py-1.5 bg-indigo-50 text-indigo-600 rounded-lg hover:bg-indigo-100 transition-colors">
                                        <i class="fa-solid fa-plus text-xs mr-1"></i> {{ $isId ? 'Tugaskan' : 'Assign' }}
                                    </button>
                                @endjournalPermission
                            </div>

                            @php
                                // Group participants by role
                                $groupedParticipants = [
                                    'Journal Manager' => [],
                                    'Editor' => [],
                                    'Section Editor' => [],
                                    'Author' => [],
                                    'Reviewer' => [],
                                ];

                                // Add editorial assignments
                                foreach ($submission->editorialAssignments->where('is_active', true) as $assignment) {
                                    $roleName = ucfirst(str_replace('_', ' ', $assignment->role));
                                    if (!isset($groupedParticipants[$roleName])) {
                                        $groupedParticipants[$roleName] = [];
                                    }
                                    $groupedParticipants[$roleName][] = [
                                        'user' => $assignment->user,
                                        'role' => $roleName,
                                        'assignment_id' => $assignment->id,
                                        'type' => 'editorial',
                                    ];
                                }

                                // Add all authors as participants
                                foreach ($submission->authors as $author) {
                                    $groupedParticipants['Author'][] = [
                                        'user' => $author->user ?? \App\Models\User::where('email', $author->email)->first() ?? $author,
                                        'role' => 'Author',
                                        'type' => 'author',
                                    ];
                                }

                                // Role colors and initials
                                $roleColors = [
                                    'Journal Manager' => 'bg-purple-500',
                                    'Editor' => 'bg-blue-500',
                                    'Section Editor' => 'bg-indigo-500',
                                    'Author' => 'bg-amber-500',
                                    'Reviewer' => 'bg-emerald-500',
                                ];

                                $userIsEditor = auth()
                                    ->user()
                                    ->hasJournalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id);
                                $userIsSuperAdmin = auth()
                                    ->user()
                                    ->hasJournalPermission([\App\Models\Role::LEVEL_MANAGER], $journal->id);
                            @endphp

                            <div class="space-y-4">
                                @foreach ($groupedParticipants as $role => $members)
                                    @if (count($members) > 0)
                                        {{-- Role Group Header --}}
                                        <div>
                                            <h5
                                                class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-2">
                                                {{ $roleLabels[$role] ?? $role }}
                                            </h5>
                                            <div class="space-y-2">
                                                @foreach ($members as $member)
                                                    @php
                                                        $user = $member['user'];
                                                        $isCurrentUser = $user->id === auth()->id();
                                                        $initials = strtoupper(substr($user->name, 0, 1));
                                                        if (str_contains($user->name, ' ')) {
                                                            $parts = explode(' ', $user->name);
                                                            $initials = strtoupper(
                                                                substr($parts[0], 0, 1) . substr($parts[1] ?? '', 0, 1),
                                                            );
                                                        }
                                                        $avatarColor = $roleColors[$role] ?? 'bg-gray-500';
                                                    @endphp
                                                    {{-- User Item --}}
                                                    <div
                                                        class="flex items-center gap-3 py-2 px-3 rounded-lg hover:bg-gray-50 transition-colors group">
                                                        {{-- Avatar --}}
                                                        <div
                                                            class="w-9 h-9 rounded-full {{ $avatarColor }} flex items-center justify-center text-white font-bold text-xs flex-shrink-0">
                                                            {{ $initials }}
                                                        </div>
                                                        {{-- Name --}}
                                                        <div class="flex-1 min-w-0">
                                                            <p class="text-sm font-semibold text-gray-900 truncate">
                                                                {{ $user->name }}
                                                                @if ($isCurrentUser)
                                                                    <span
                                                                        class="text-xs text-indigo-600 font-normal">({{ $isId ? 'Anda' : 'You' }})</span>
                                                                @endif
                                                            </p>
                                                            <p class="text-xs text-gray-500 truncate">
                                                                {{ $user->email }}
                                                            </p>
                                                        </div>

                                                        {{-- Editor View: Full Action Dropdown --}}
                                                        @if ($userIsEditor && !$isCurrentUser)
                                                            <div class="relative" x-data="{ openDropdown: false }">
                                                                <button @click="openDropdown = !openDropdown"
                                                                    class="p-1.5 text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded transition-colors">
                                                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                                                </button>

                                                                {{-- Dropdown Menu --}}
                                                                <div x-show="openDropdown"
                                                                    @click.away="openDropdown = false"
                                                                    x-transition:enter="transition ease-out duration-100"
                                                                    x-transition:enter-start="transform opacity-0 scale-95"
                                                                    x-transition:enter-end="transform opacity-100 scale-100"
                                                                    x-transition:leave="transition ease-in duration-75"
                                                                    x-transition:leave-start="transform opacity-100 scale-100"
                                                                    x-transition:leave-end="transform opacity-0 scale-95"
                                                                    class="absolute right-0 mt-2 w-48 rounded-lg shadow-lg bg-white ring-1 ring-black ring-opacity-5 z-10"
                                                                    style="display: none;">
                                                                    <div class="py-1">
                                                                        {{-- Notify Action --}}
                                                                        @if ($user->exists)
                                                                            <button type="button"
                                                                                class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center gap-2">
                                                                                <i
                                                                                    class="fa-solid fa-envelope text-indigo-500 w-4"></i>
                                                                                <span>{{ $isId ? 'Kirim Email' : 'Send Email' }}</span>
                                                                            </button>
                                                                        @endif

                                                                        {{-- Login As (Super Admin Only) --}}
                                                                        @if ($userIsSuperAdmin && $user->exists && $user instanceof \App\Models\User)
                                                                            <form
                                                                                action="{{ route('journal.users.login-as', ['journal' => $journal->slug, 'user' => $user]) }}"
                                                                                method="POST" class="inline">
                                                                                @csrf
                                                                                <button type="submit"
                                                                                    class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center gap-2">
                                                                                    <i
                                                                                        class="fa-solid fa-user-shield text-purple-500 w-4"></i>
                                                                                    <span>{{ $isId ? 'Masuk Sebagai Pengguna' : 'Login As User' }}</span>
                                                                                </button>
                                                                            </form>
                                                                        @endif

                                                                        <div class="border-t border-gray-100"></div>

                                                                        {{-- Remove Action (Not for Authors) --}}
                                                                        @if ($member['type'] === 'editorial')
                                                                            <form method="POST"
                                                                                action="{{ route('journal.workflow.remove-editor', ['journal' => $journal->slug, 'submission' => $submission->slug, 'assignment' => $member['assignment_id']]) }}"
                                                                                onsubmit="return confirm('{{ $isId ? 'Apakah Anda yakin ingin menghapus partisipan ini? Tindakan ini tidak dapat dibatalkan.' : 'Are you sure you want to remove this participant? This action cannot be undone.' }}');">
                                                                                @csrf
                                                                                @method('DELETE')
                                                                                <button type="submit"
                                                                                    class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 flex items-center gap-2">
                                                                                    <i
                                                                                        class="fa-solid fa-trash w-4"></i>
                                                                                    <span>{{ $isId ? 'Hapus' : 'Remove' }}</span>
                                                                                </button>
                                                                            </form>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                @endforeach

                                @if (array_sum(array_map('count', $groupedParticipants)) === 0)
                                    <p class="text-sm text-gray-400 italic text-center py-4">{{ $isId ? 'Tidak ada partisipan yang ditugaskan' : 'No participants assigned' }}
                                    </p>
                                @endif
                            </div>
                        </div>

                    </div>
                </div>


            </div>

        </div>

        {{-- ==================== PUBLICATION TAB ==================== --}}
        @if (!($isAuthorView ?? false))
        <div x-show="activeTab === 'publication'" x-cloak>

            {{-- OJS 3.x Publication Header --}}
            <div class="bg-white border-b border-gray-200 -mx-6 -mt-6 px-6 py-4 mb-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="text-lg font-semibold text-gray-900">Publication</h2>

                        {{-- Reactive Status Badge --}}
                        <span
                            :class="pubState.status === 3 ? 'bg-emerald-100 text-emerald-700' : (pubState.status === 2 ? 'bg-blue-100 text-blue-700' : (pubState.status === 4 ? 'bg-orange-100 text-orange-700' : 'bg-gray-100 text-gray-700'))"
                            class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium">
                            <span
                                :class="pubState.status === 3 ? 'bg-emerald-500' : (pubState.status === 2 ? 'bg-blue-500' : (pubState.status === 4 ? 'bg-orange-500' : 'bg-gray-400'))"
                                class="w-1.5 h-1.5 rounded-full mr-1.5"></span>
                            <span x-text="pubState.status === 3 ? 'Published' : (pubState.status === 2 ? 'Scheduled' : (pubState.status === 4 ? 'Unpublished' : 'Unscheduled'))">
                                {{ $publication->status_label ?? 'Unscheduled' }}
                            </span>
                        </span>

                        {{-- Reactive Issue Badge --}}
                        <span x-show="pubState.issue_identifier" x-cloak
                            class="inline-flex items-center text-sm text-gray-600 bg-gray-50 border border-gray-200 px-2.5 py-0.5 rounded-md">
                            <i class="fa-solid fa-book text-gray-400 mr-1.5"></i>
                            <span x-text="pubState.issue_identifier">{{ $publication->issue?->identifier }}</span>
                        </span>

                        {{-- OJS 3.x Version Selector Dropdown --}}
                        <div class="relative" @click.away="versionMenuOpen = false">
                            <button type="button" @click="versionMenuOpen = !versionMenuOpen"
                                class="inline-flex items-center px-3 py-1.5 border border-gray-300 rounded-lg text-xs font-medium text-gray-700 bg-white hover:bg-gray-50 shadow-sm">
                                <i class="fa-solid fa-code-branch text-gray-400 mr-1.5"></i>
                                <span>Version: <strong x-text="pubState.version">{{ $publication->version ?? 1 }}</strong></span>
                                <span class="ml-1.5 text-gray-400" x-show="versions.length > 1" x-text="'(' + versions.length + ' All Versions)'"></span>
                                <i class="fa-solid fa-chevron-down text-[10px] ml-2 text-gray-400"></i>
                            </button>

                            <div x-show="versionMenuOpen" x-cloak
                                class="absolute left-0 mt-1 w-72 bg-white rounded-xl shadow-lg border border-gray-200 py-1 z-30">
                                <div class="px-3 py-2 border-b border-gray-100 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
                                    All Versions
                                </div>
                                <template x-for="ver in versions" :key="ver.id">
                                    <button type="button" @click="switchVersion(ver.id)"
                                        :class="ver.id === pubState.id ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-50'"
                                        class="w-full text-left px-3 py-2 text-xs flex items-center justify-between gap-2">
                                        <div>
                                            <span class="font-semibold" x-text="'Version ' + ver.version"></span>
                                            <span class="block text-[11px] text-gray-500" x-show="ver.issue_identifier" x-text="ver.issue_identifier"></span>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-medium"
                                            :class="ver.status === 3 ? 'bg-emerald-100 text-emerald-700' : (ver.status === 2 ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-700')"
                                            x-text="ver.status_label"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Preview / View & Contextual OJS 3.x Lifecycle Actions --}}
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('journal.public.article', ['journal' => $journal->slug, 'article' => $submission->seq_id ?? $submission->slug]) }}"
                            target="_blank"
                            class="inline-flex items-center px-3.5 py-2 border border-gray-300 text-sm font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50 shadow-sm transition-colors">
                            <i class="fa-solid fa-arrow-up-right-from-square mr-2 text-gray-500"></i>
                            <span x-text="pubState.status === 3 ? 'View' : 'Preview'">{{ $pubStatus === 3 ? 'View' : 'Preview' }}</span>
                        </a>

                        @journalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id)
                            {{-- Unscheduled (1) or Unpublished (4) --}}
                            <template x-if="pubState.status === 1 || pubState.status === 4">
                                <button type="button" @click="triggerScheduleOrPublish()"
                                    class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition-colors">
                                    <i class="fa-solid fa-calendar-plus mr-2"></i>
                                    <span x-text="hasPublishedVersion ? 'Publish' : 'Schedule For Publication'">Schedule For Publication</span>
                                </button>
                            </template>

                            {{-- Scheduled (2) --}}
                            <template x-if="pubState.status === 2">
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="openPublishModal(true)"
                                        class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition-colors">
                                        <i class="fa-solid fa-rocket mr-2"></i> Publish
                                    </button>
                                    <button type="button" @click="openUnscheduleModal()"
                                        class="inline-flex items-center px-3.5 py-2 border border-gray-300 text-sm font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50 shadow-sm transition-colors">
                                        <i class="fa-solid fa-calendar-xmark mr-2 text-gray-500"></i> Unschedule
                                    </button>
                                </div>
                            </template>

                            {{-- Published (3) --}}
                            <template x-if="pubState.status === 3">
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="openUnpublishModal()"
                                        class="inline-flex items-center px-3.5 py-2 border border-orange-200 text-sm font-medium rounded-lg text-orange-700 bg-white hover:bg-orange-50 shadow-sm transition-colors">
                                        <i class="fa-solid fa-eye-slash mr-2"></i> Unpublish
                                    </button>
                                    <button type="button" @click="openCreateVersionModal()"
                                        class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition-colors">
                                        <i class="fa-solid fa-code-branch mr-2"></i> Create New Version
                                    </button>
                                </div>
                            </template>
                        @endjournalPermission
                    </div>
                </div>
            </div>

            {{-- Split Layout: Sidebar + Content --}}
            <div class="flex gap-8">

                {{-- Left Vertical Sidebar Navigation --}}
                <nav class="w-56 flex-shrink-0">
                    <div class="sticky top-24 space-y-1">
                        <button type="button" @click="setPubTab('title')"
                            :class="pubTab === 'title' ? 'bg-indigo-50 text-indigo-700 border-l-4 border-indigo-600' :
                                'text-gray-600 hover:bg-gray-50 border-l-4 border-transparent'"
                            class="w-full text-left px-4 py-2.5 text-sm font-medium rounded-r-lg transition-colors">
                            <i class="fa-solid fa-heading w-5 mr-2 text-center"></i> Title & Abstract
                        </button>
                        <button type="button" @click="setPubTab('contributors')"
                            :class="pubTab === 'contributors' ?
                                'bg-indigo-50 text-indigo-700 border-l-4 border-indigo-600' :
                                'text-gray-600 hover:bg-gray-50 border-l-4 border-transparent'"
                            class="w-full text-left px-4 py-2.5 text-sm font-medium rounded-r-lg transition-colors flex items-center">
                            <i class="fa-solid fa-users w-5 mr-2 text-center"></i> Contributors
                            <span class="ml-auto text-xs bg-gray-200 text-gray-600 px-1.5 py-0.5 rounded"
                                x-text="allAuthors.length">{{ $pubAuthors->count() }}</span>
                        </button>
                        <button type="button" @click="setPubTab('metadata')"
                            :class="pubTab === 'metadata' ? 'bg-indigo-50 text-indigo-700 border-l-4 border-indigo-600' :
                                'text-gray-600 hover:bg-gray-50 border-l-4 border-transparent'"
                            class="w-full text-left px-4 py-2.5 text-sm font-medium rounded-r-lg transition-colors">
                            <i class="fa-solid fa-tags w-5 mr-2 text-center"></i> Metadata
                        </button>
                        <button type="button" @click="setPubTab('references')"
                            :class="pubTab === 'references' ? 'bg-indigo-50 text-indigo-700 border-l-4 border-indigo-600' :
                                'text-gray-600 hover:bg-gray-50 border-l-4 border-transparent'"
                            class="w-full text-left px-4 py-2.5 text-sm font-medium rounded-r-lg transition-colors">
                            <i class="fa-solid fa-quote-left w-5 mr-2 text-center"></i> References
                        </button>

                        <button type="button" @click="setPubTab('galleys')"
                            :class="pubTab === 'galleys' ? 'bg-indigo-50 text-indigo-700 border-l-4 border-indigo-600' :
                                'text-gray-600 hover:bg-gray-50 border-l-4 border-transparent'"
                            class="w-full text-left px-4 py-2.5 text-sm font-medium rounded-r-lg transition-colors flex items-center">
                            <i class="fa-solid fa-file-pdf w-5 mr-2 text-center"></i> Galleys
                            <span class="ml-auto text-xs bg-gray-200 text-gray-600 px-1.5 py-0.5 rounded"
                                x-text="galleys.length">{{ $pubGalleys->count() }}</span>
                        </button>
                        <button type="button" @click="setPubTab('license')"
                            :class="pubTab === 'license' ? 'bg-indigo-50 text-indigo-700 border-l-4 border-indigo-600' :
                                'text-gray-600 hover:bg-gray-50 border-l-4 border-transparent'"
                            class="w-full text-left px-4 py-2.5 text-sm font-medium rounded-r-lg transition-colors">
                            <i class="fa-solid fa-scale-balanced w-5 mr-2 text-center"></i> Permissions & Disclosure
                        </button>
                        <button type="button" @click="setPubTab('issue')"
                            :class="pubTab === 'issue' ? 'bg-indigo-50 text-indigo-700 border-l-4 border-indigo-600' :
                                'text-gray-600 hover:bg-gray-50 border-l-4 border-transparent'"
                            class="w-full text-left px-4 py-2.5 text-sm font-medium rounded-r-lg transition-colors">
                            <i class="fa-solid fa-book-open w-5 mr-2 text-center"></i> Issue
                        </button>
                        <button type="button" @click="setPubTab('identifiers')"
                            :class="pubTab === 'identifiers' ? 'bg-indigo-50 text-indigo-700 border-l-4 border-indigo-600' :
                                'text-gray-600 hover:bg-gray-50 border-l-4 border-transparent'"
                            class="w-full text-left px-4 py-2.5 text-sm font-medium rounded-r-lg transition-colors">
                            <i class="fa-solid fa-fingerprint w-5 mr-2 text-center"></i> Identifiers
                        </button>

                        <button type="button" @click="setPubTab('seo')"
                            :class="pubTab === 'seo' ? 'bg-indigo-50 text-indigo-700 border-l-4 border-indigo-600' :
                                'text-gray-600 hover:bg-gray-50 border-l-4 border-transparent'"
                            class="w-full text-left px-4 py-2.5 text-sm font-medium rounded-r-lg transition-colors">
                            <i class="fa-brands fa-google-scholar w-5 mr-2 text-center"></i> Google Scholar Forecaster
                        </button>
                    </div>
                </nav>

                {{-- Right Content Area --}}
                <div class="flex-1 min-w-0">

                    {{-- REACTIVE WARNING: PUBLISHED --}}
                    <div x-show="pubState.status === 3" x-cloak
                        class="bg-red-600 border-l-4 border-red-800 p-4 mb-6 rounded-r-lg shadow-sm">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fa-solid fa-triangle-exclamation text-white text-lg"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-white">
                                    <span class="font-bold block mb-0.5">This version has been published and can not be edited.</span>
                                    You must unpublish this version or create a new version before making any changes.
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- REACTIVE FORM VALIDATION ERRORS BANNER --}}
                    <div x-show="formErrorMessage || Object.keys(formErrors).length > 0" x-cloak
                        class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded-r-lg">
                        <div class="flex items-start justify-between">
                            <div class="flex items-start">
                                <i class="fa-solid fa-circle-exclamation text-red-500 text-lg mr-3 mt-0.5"></i>
                                <div>
                                    <p class="text-red-800 font-semibold text-sm" x-text="formErrorMessage || 'Please fix the following errors:'"></p>
                                    <ul class="mt-1 list-disc list-inside text-red-700 text-xs space-y-0.5"
                                        x-show="Object.keys(formErrors).length > 0">
                                        <template x-for="(msgs, field) in formErrors" :key="field">
                                            <li x-text="Array.isArray(msgs) ? msgs[0] : msgs"></li>
                                        </template>
                                    </ul>
                                </div>
                            </div>
                            <button type="button" @click="clearErrors()" class="text-red-400 hover:text-red-600">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    </div>

                    {{-- ====== TITLE & ABSTRACT ====== --}}
                    <div x-show="pubTab === 'title'"
                        class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                            <div>
                                <h3 class="text-base font-bold text-gray-900">Title & Abstract</h3>
                                <p class="text-xs text-gray-500 mt-0.5">Edit the publication title and abstract.</p>
                            </div>
                            <span x-show="savingStates.title === 'saved'" x-cloak class="text-xs font-medium text-emerald-600">
                                <i class="fa-solid fa-check mr-1"></i> Saved
                            </span>
                        </div>
                        <form @submit.prevent="saveTitleAbstract()" class="p-6">
                            <fieldset class="space-y-5" :disabled="pubState.status === 3 || savingStates.title === 'saving'">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Title <span
                                            class="text-red-500">*</span></label>
                                    <input type="text" name="title" x-model="pubState.title" required
                                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 text-lg font-medium disabled:bg-gray-50">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Subtitle</label>
                                    <input type="text" name="subtitle" x-model="pubState.subtitle"
                                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-50">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Abstract</label>
                                    <div wire:ignore>
                                        <textarea name="abstract" id="publicationAbstract" rows="8"
                                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">{{ $publication->abstract ?? $submission->abstract }}</textarea>
                                    </div>
                                    <p class="mt-1 text-xs text-gray-500">HTML formatting is allowed.</p>
                                </div>

                                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                                    <span x-show="savingStates.title === 'saved'" x-cloak class="text-xs text-emerald-600 font-medium">
                                        Saved &#10003;
                                    </span>
                                    <button type="submit"
                                        class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                                        <i class="fa-solid mr-2" :class="savingStates.title === 'saving' ? 'fa-spinner fa-spin' : 'fa-save'"></i>
                                        <span x-text="savingStates.title === 'saving' ? 'Saving...' : (savingStates.title === 'saved' ? 'Saved ✓' : 'Save')">Save</span>
                                    </button>
                                </div>
                            </fieldset>
                        </form>
                    </div>

                    {{-- ====== CONTRIBUTORS ====== --}}
                    <div x-show="pubTab === 'contributors'"
                        class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                            <div>
                                <h3 class="text-base font-bold text-gray-900">Contributors</h3>
                                <p class="text-xs text-gray-500 mt-0.5">Manage authors and contributors for this publication.</p>
                            </div>
                            @journalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id)
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="openContributorModal()"
                                        :disabled="pubState.status === 3"
                                        class="inline-flex items-center px-3 py-1.5 border border-transparent text-sm font-medium rounded-lg text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                                        <i class="fa-solid fa-plus mr-1.5"></i> Add Contributor
                                    </button>
                                    <button type="button" @click="openReorderModal()"
                                        :disabled="allAuthors.length < 2 || pubState.status === 3"
                                        class="inline-flex items-center px-3 py-1.5 border border-gray-300 text-sm font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50 shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                                        <i class="fa-solid fa-arrow-down-short-wide mr-1.5"></i> Order
                                    </button>
                                </div>
                            @endjournalPermission
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">#</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Affiliation</th>
                                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Primary</th>
                                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">In Browse</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <template x-for="(author, index) in allAuthors" :key="author.id">
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500" x-text="index + 1"></td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="w-8 h-8 rounded-full bg-gradient-to-br from-indigo-400 to-purple-500 flex items-center justify-center text-white text-xs font-bold mr-3"
                                                        x-text="(author.name || '?').charAt(0).toUpperCase()"></div>
                                                    <div>
                                                        <p class="text-sm font-medium text-gray-900" x-text="author.name"></p>
                                                        <template x-if="author.orcid">
                                                            <a :href="author.orcid_url || ('https://orcid.org/' + author.orcid)" target="_blank"
                                                                class="text-xs text-green-600 hover:underline">
                                                                <i class="fa-brands fa-orcid mr-0.5"></i> ORCID
                                                            </a>
                                                        </template>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500" x-text="author.email"></td>
                                            <td class="px-6 py-4 text-sm text-gray-500 max-w-xs truncate" x-text="author.affiliation || '-'"></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                <template x-if="author.is_corresponding">
                                                    <i class="fa-solid fa-check-circle text-emerald-500"></i>
                                                </template>
                                                <template x-if="!author.is_corresponding">
                                                    <span class="text-gray-300">-</span>
                                                </template>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                <template x-if="author.include_in_browse">
                                                    <i class="fa-solid fa-check-circle text-emerald-500"></i>
                                                </template>
                                                <template x-if="!author.include_in_browse">
                                                    <span class="text-gray-300">-</span>
                                                </template>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                                @journalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id)
                                                    <div class="flex items-center justify-end gap-1">
                                                        <button type="button"
                                                            :disabled="pubState.status === 3"
                                                            @click="openContributorModal(author)"
                                                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 disabled:opacity-50 disabled:cursor-not-allowed"
                                                            title="Edit">
                                                            <i class="fa-solid fa-pen"></i>
                                                        </button>
                                                        <button type="button"
                                                            :disabled="pubState.status === 3"
                                                            @click="deleteContributor(author.id)"
                                                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 disabled:opacity-50 disabled:cursor-not-allowed"
                                                            title="Remove">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>
                                                    </div>
                                                @endjournalPermission
                                            </td>
                                        </tr>
                                    </template>
                                    <template x-if="allAuthors.length === 0">
                                        <tr>
                                            <td colspan="7" class="px-6 py-12 text-center">
                                                <div class="flex flex-col items-center">
                                                    <div class="w-12 h-12 bg-gray-100 rounded-full flex items-center justify-center mb-3">
                                                        <i class="fa-solid fa-user-plus text-gray-400 text-xl"></i>
                                                    </div>
                                                    <p class="text-sm font-medium text-gray-900">No contributors yet</p>
                                                    <p class="text-xs text-gray-500 mt-1">Add authors and contributors to this publication.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- ====== METADATA ====== --}}
                    <div x-show="pubTab === 'metadata'"
                        class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                            <div>
                                <h3 class="text-base font-bold text-gray-900">Metadata</h3>
                                <p class="text-xs text-gray-500 mt-0.5">Keywords and other metadata for indexing.</p>
                            </div>
                            <span x-show="savingStates.metadata === 'saved'" x-cloak class="text-xs font-medium text-emerald-600">
                                <i class="fa-solid fa-check mr-1"></i> Saved
                            </span>
                        </div>
                        <form @submit.prevent="saveMetadata()" class="p-6">
                            <fieldset class="space-y-5" :disabled="pubState.status === 3 || savingStates.metadata === 'saving'">
                                <div x-data="keywordInputShow(@js($submission->keywords->pluck('content')->toArray()), {{ $pubStatus == 3 ? 'true' : 'false' }})">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Keywords</label>
                                    <input type="text" x-ref="keywordInput"
                                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
                                        placeholder="Type keyword and press Enter">
                                    <p class="mt-1 text-xs text-gray-500">Press Enter or comma to add keywords. Start typing to see suggestions.</p>
                                </div>

                                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                                    <span x-show="savingStates.metadata === 'saved'" x-cloak class="text-xs text-emerald-600 font-medium">
                                        Saved &#10003;
                                    </span>
                                    <button type="submit"
                                        class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                                        <i class="fa-solid mr-2" :class="savingStates.metadata === 'saving' ? 'fa-spinner fa-spin' : 'fa-save'"></i>
                                        <span x-text="savingStates.metadata === 'saving' ? 'Saving...' : (savingStates.metadata === 'saved' ? 'Saved ✓' : 'Save')">Save</span>
                                    </button>
                                </div>
                            </fieldset>
                        </form>
                    </div>

                    {{-- ====== REFERENCES ====== --}}
                    <div x-show="pubTab === 'references'"
                        class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                            <div>
                                <h3 class="text-base font-bold text-gray-900">References</h3>
                                <p class="text-xs text-gray-500 mt-0.5">Manage article references for indexing.</p>
                            </div>
                            <span x-show="savingStates.references === 'saved'" x-cloak class="text-xs font-medium text-emerald-600">
                                <i class="fa-solid fa-check mr-1"></i> Saved
                            </span>
                        </div>
                        <form @submit.prevent="saveReferences()" class="p-6">
                            <fieldset class="space-y-5" :disabled="pubState.status === 3 || savingStates.references === 'saving'">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">References</label>
                                    <textarea name="references" rows="15" x-model="pubState.references"
                                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 font-mono text-sm leading-6 disabled:bg-gray-50"
                                        placeholder="Paste your references here..."></textarea>
                                    <p class="mt-1 text-xs text-gray-500">Provide a list of references for your work.</p>
                                </div>

                                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                                    <span x-show="savingStates.references === 'saved'" x-cloak class="text-xs text-emerald-600 font-medium">
                                        Saved &#10003;
                                    </span>
                                    <button type="submit"
                                        class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                                        <i class="fa-solid mr-2" :class="savingStates.references === 'saving' ? 'fa-spinner fa-spin' : 'fa-save'"></i>
                                        <span x-text="savingStates.references === 'saving' ? 'Saving...' : (savingStates.references === 'saved' ? 'Saved ✓' : 'Save References')">Save References</span>
                                    </button>
                                </div>
                            </fieldset>
                        </form>
                    </div>

                    {{-- ====== SEO CHECK (Google Scholar) ====== --}}
                    <div x-show="pubTab === 'seo'" class="h-full">
                        <x-google-scholar-seo :analysis="$seoAnalysis" />
                    </div>

                    {{-- ====== ISSUE (SCHEDULING) ====== --}}
                    <div x-show="pubTab === 'issue'"
                        class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                            <div>
                                <h3 class="text-base font-bold text-gray-900">Issue</h3>
                                <p class="text-xs text-gray-500 mt-0.5">Assign this publication to an issue and manage publication details.</p>
                            </div>
                            <span x-show="savingStates.issue === 'saved'" x-cloak class="text-xs font-medium text-emerald-600">
                                <i class="fa-solid fa-check mr-1"></i> Saved
                            </span>
                        </div>

                        <div class="p-6 space-y-6">
                            {{-- OJS 3.x FieldSelectIssue Status Block (outside form to prevent nested forms) --}}
                            <div class="rounded-lg border p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
                                :class="pubState.status === 3 ? 'bg-emerald-50 border-emerald-200' : (pubState.status === 2 ? 'bg-blue-50 border-blue-200' : (pubState.issue_id ? 'bg-indigo-50 border-indigo-200' : 'bg-gray-50 border-gray-200'))">
                                <div class="flex items-start gap-3">
                                    <i class="fa-solid mt-0.5 text-lg"
                                        :class="pubState.status === 3 ? 'fa-check-circle text-emerald-500' : (pubState.status === 2 ? 'fa-calendar-check text-blue-500' : (pubState.issue_id ? 'fa-book text-indigo-500' : 'fa-circle-info text-gray-400'))"></i>
                                    <div>
                                        <p class="text-sm font-semibold text-gray-900"
                                            x-text="pubState.status === 3 ? ('Published in ' + (pubState.issue_identifier || 'Issue')) : (pubState.status === 2 ? ('Scheduled for publication in ' + (pubState.issue_identifier || 'Issue')) : (pubState.issue_id ? ('Assigned to ' + (pubState.issue_identifier || 'Issue')) : 'Not assigned to an issue'))">
                                        </p>
                                        <p class="text-xs text-gray-600 mt-0.5"
                                            x-text="pubState.status === 3 ? 'This version is published.' : (pubState.status === 2 ? 'Will be published when the issue is published, or click Publish to publish now.' : (pubState.issue_id ? 'Click Schedule For Publication or Publish in the header to complete.' : 'Select an issue below or click Assign to Issue.'))">
                                        </p>
                                    </div>
                                </div>
                                @journalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id)
                                    <div class="flex items-center gap-2 shrink-0">
                                        <button type="button" x-show="pubState.status !== 3" @click="openAssignIssueModal()"
                                            class="inline-flex items-center px-3 py-1.5 border border-gray-300 text-xs font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50 shadow-sm">
                                            <i class="fa-solid fa-book-open mr-1.5 text-indigo-500"></i>
                                            <span x-text="pubState.issue_id ? 'Change Issue' : 'Assign to Issue'"></span>
                                        </button>
                                        <button type="button" x-show="pubState.status === 2 || (pubState.issue_id && pubState.status !== 3)"
                                            @click="openUnscheduleModal()"
                                            class="inline-flex items-center px-3 py-1.5 border border-gray-300 text-xs font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50 shadow-sm">
                                            <i class="fa-solid fa-calendar-xmark mr-1.5 text-gray-500"></i> Unschedule
                                        </button>
                                    </div>
                                @endjournalPermission
                            </div>

                            <form @submit.prevent="saveIssue($event)" enctype="multipart/form-data">
                                <fieldset class="space-y-5" :disabled="pubState.status === 3 || savingStates.issue === 'saving'">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Issue</label>
                                            <select name="issue_id" x-model="issueFormId"
                                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-50">
                                                <option value="">-- Select Issue --</option>
                                                <optgroup label="Future Issues" x-show="futureIssues.length > 0">
                                                    <template x-for="issue in futureIssues" :key="issue.id">
                                                        <option :value="issue.id" :selected="issue.id === issueFormId" x-text="issue.label"></option>
                                                    </template>
                                                </optgroup>
                                                <optgroup label="Back Issues" x-show="backIssues.length > 0">
                                                    <template x-for="issue in backIssues" :key="issue.id">
                                                        <option :value="issue.id" :selected="issue.id === issueFormId" x-text="issue.label"></option>
                                                    </template>
                                                </optgroup>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Section</label>
                                            <template x-if="isLoadingSections">
                                                <div class="flex items-center py-2 text-sm text-gray-500">
                                                    <i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading...
                                                </div>
                                            </template>
                                            <template x-if="!isLoadingSections">
                                                <select name="section_id" x-model="pubState.section_id"
                                                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-50">
                                                    <option value="">-- Select Section --</option>
                                                    <template x-for="section in sections" :key="section.id">
                                                        <option :value="section.id"
                                                            :selected="String(section.id) === String(pubState.section_id || '')"
                                                            x-text="section.name"></option>
                                                    </template>
                                                </select>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Pages</label>
                                            <input type="text" name="pages" x-model="pubState.pages"
                                                placeholder="e.g., 1-12"
                                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-50">
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Date Published</label>
                                            <input type="date" name="date_published" x-model="pubState.date_published"
                                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-50">
                                        </div>
                                    </div>

                                    {{-- URL Path & Cover Image --}}
                                    <div class="grid grid-cols-1 gap-5">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">URL Path <span
                                                    class="text-gray-400 font-normal">(Optional)</span></label>
                                            <div class="flex items-center">
                                                <span
                                                    class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-gray-300 bg-gray-50 text-gray-500 text-sm h-[42px]">
                                                    /article/
                                                </span>
                                                <input type="text" name="url_path" x-model="pubState.url_path"
                                                    placeholder="custom-slug"
                                                    class="flex-1 rounded-r-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-50">
                                            </div>
                                            <p class="mt-1 text-xs text-gray-500">An optional path to use in the URL instead of the ID.</p>
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">Cover Image</label>

                                            <template x-if="coverPreview || pubState.cover_image_url">
                                                <div class="mb-3 flex items-start gap-4 p-3 bg-gray-50 border rounded-lg">
                                                    <img :src="coverPreview || pubState.cover_image_url"
                                                        alt="Cover Image"
                                                        class="h-20 w-auto rounded shadow-sm object-cover">
                                                    <div>
                                                        <div class="text-sm font-medium text-gray-900">Cover Image Preview</div>
                                                        <button type="button"
                                                            :disabled="pubState.status === 3"
                                                            @click="deleteCoverImage()"
                                                            class="text-red-600 text-xs mt-1 hover:underline block disabled:opacity-50 disabled:cursor-not-allowed">
                                                            Remove Cover Image
                                                        </button>
                                                    </div>
                                                </div>
                                            </template>

                                            <input type="file" id="cover_image" name="cover_image" accept="image/*"
                                                @change="coverPreview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : ''"
                                                class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition-colors">
                                            <p class="mt-1 text-xs text-gray-500">Formats: JPG, PNG, WEBP.</p>
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                                        <span x-show="savingStates.issue === 'saved'" x-cloak class="text-xs text-emerald-600 font-medium">
                                            Saved &#10003;
                                        </span>
                                        <button type="submit"
                                            class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                                            <i class="fa-solid mr-2" :class="savingStates.issue === 'saving' ? 'fa-spinner fa-spin' : 'fa-calendar-check'"></i>
                                            <span x-text="savingStates.issue === 'saving' ? 'Saving...' : (savingStates.issue === 'saved' ? 'Saved ✓' : 'Save')">Save</span>
                                        </button>
                                    </div>
                                </fieldset>
                            </form>
                        </div>
                    </div>

                    {{-- ====== GALLEYS (Publication Formats) ====== --}}
                    <div x-show="pubTab === 'galleys'"
                        class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                            <div>
                                <h3 class="text-base font-bold text-gray-900">
                                    <i class="fa-solid fa-file-pdf text-red-500 mr-2"></i>Publication Galleys
                                </h3>
                                <p class="text-xs text-gray-500 mt-0.5">Final formats available to readers (PDF, HTML, EPUB).</p>
                            </div>
                            @journalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id)
                                <button type="button" @click="openAddGalley()" :disabled="pubState.status === 3"
                                    class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                                    <i class="fa-solid fa-plus mr-2"></i> Add Galley
                                </button>
                            @endjournalPermission
                        </div>

                        {{-- Galleys Table --}}
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Format</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">File / URL</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Language</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <template x-for="galley in galleys" :key="galley.id">
                                        <tr class="hover:bg-gray-50 transition-colors">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold"
                                                    :class="galley.label_color || 'bg-gray-100 text-gray-800'">
                                                    <i class="fa-solid mr-1.5" :class="galley.label_icon || 'fa-file'"></i>
                                                    <span x-text="galley.label"></span>
                                                </span>
                                                <template x-if="galley.url_path">
                                                    <span class="block text-xs text-gray-400 mt-1" x-text="'/' + galley.url_path"></span>
                                                </template>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div>
                                                    <template x-if="galley.is_remote">
                                                        <p class="text-sm font-medium text-gray-900 truncate max-w-xs"
                                                            :title="galley.url_remote"
                                                            x-text="galley.url_remote"></p>
                                                    </template>
                                                    <template x-if="!galley.is_remote">
                                                        <div>
                                                            <p class="text-sm font-medium text-gray-900" x-text="galley.file_name || 'No file'"></p>
                                                            <template x-if="galley.file_size_kb">
                                                                <p class="text-xs text-gray-500" x-text="galley.file_size_kb + ' KB'"></p>
                                                            </template>
                                                        </div>
                                                    </template>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="text-sm text-gray-600" x-text="galley.locale_name || galley.locale"></span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <template x-if="galley.is_remote">
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-700">
                                                        <i class="fa-solid fa-link mr-1"></i> Remote
                                                    </span>
                                                </template>
                                                <template x-if="!galley.is_remote">
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700">
                                                        <i class="fa-solid fa-hdd mr-1"></i> Local
                                                    </span>
                                                </template>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                                <div class="flex items-center justify-end gap-1">
                                                    <template x-if="galley.download_url">
                                                        <a :href="galley.download_url" target="_blank"
                                                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-400 hover:text-emerald-600 hover:bg-emerald-50 transition-colors"
                                                            title="Download / View">
                                                            <i class="fa-solid" :class="galley.is_remote ? 'fa-external-link' : 'fa-download'"></i>
                                                        </a>
                                                    </template>
                                                    @journalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id)
                                                        <button type="button"
                                                            @click="openEditGalley(galley)"
                                                            :disabled="pubState.status === 3"
                                                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                                            title="Edit">
                                                            <i class="fa-solid fa-pen"></i>
                                                        </button>
                                                        <button type="button"
                                                            @click="deleteGalley(galley.id)"
                                                            :disabled="pubState.status === 3"
                                                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                                            title="Delete">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>
                                                    @endjournalPermission
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                    <template x-if="galleys.length === 0">
                                        <tr>
                                            <td colspan="5" class="px-6 py-12 text-center">
                                                <div class="flex flex-col items-center">
                                                    <div class="w-16 h-16 bg-gradient-to-br from-indigo-100 to-purple-100 rounded-full flex items-center justify-center mb-4">
                                                        <i class="fa-solid fa-file-pdf text-indigo-400 text-2xl"></i>
                                                    </div>
                                                    <p class="text-sm font-semibold text-gray-900">No galleys uploaded yet</p>
                                                    <p class="text-xs text-gray-500 mt-1 max-w-xs">Upload PDF, HTML, or EPUB files so readers can access the article.</p>
                                                    @journalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id)
                                                        <button type="button" @click="openAddGalley()"
                                                            :disabled="pubState.status === 3"
                                                            class="mt-4 inline-flex items-center px-4 py-2 text-sm font-medium text-indigo-600 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                                                            <i class="fa-solid fa-plus mr-2"></i> Add your first galley
                                                        </button>
                                                    @endjournalPermission
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <div x-show="galleys.length === 0" class="bg-blue-50 border-t border-blue-100 px-6 py-3">
                            <p class="text-xs text-blue-700 flex items-center">
                                <i class="fa-solid fa-circle-info mr-2 text-blue-500"></i>
                                Galleys provide downloadable reader formats (PDF, HTML, EPUB). You can still schedule or publish this submission without galleys per OJS 3.x defaults.
                            </p>
                        </div>
                    </div>

                    {{-- ====== LICENSE & FUNDING ====== --}}
                    <div x-show="pubTab === 'license'"
                        class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                            <div>
                                <h3 class="text-base font-bold text-gray-900">Permissions & Disclosure</h3>
                                <p class="text-xs text-gray-500 mt-0.5">Copyright and License Information</p>
                            </div>
                            <span x-show="savingStates.license === 'saved'" x-cloak class="text-xs font-medium text-emerald-600">
                                <i class="fa-solid fa-check mr-1"></i> Saved
                            </span>
                        </div>
                        <form @submit.prevent="saveLicense()" class="p-6">
                            <fieldset class="space-y-5" :disabled="pubState.status === 3 || savingStates.license === 'saving'">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Copyright Holder</label>
                                        <input type="text" name="copyright_holder" x-model="pubState.copyright_holder"
                                            placeholder="e.g., The Author(s)"
                                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-50">
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Copyright Year</label>
                                        <input type="number" name="copyright_year" x-model="pubState.copyright_year"
                                            min="1900" max="2100"
                                            class="block w-32 rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-50">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">License URL</label>
                                    <input type="url" name="license_url" x-model="pubState.license_url"
                                        placeholder="https://creativecommons.org/licenses/by/4.0/"
                                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-50">
                                    <p class="mt-1 text-xs text-gray-500">Common licenses: CC BY 4.0, CC BY-SA 4.0, CC BY-NC 4.0</p>
                                </div>

                                {{-- ── FUNDING INFORMATION ─────────────────────────────────── --}}
                                <div class="pt-4 border-t border-gray-100">
                                    <div class="flex items-center justify-between mb-3">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">Funding Information</label>
                                            <p class="text-xs text-gray-500 mt-0.5">Research funding sources. Required for Crossref deposit and funder compliance.</p>
                                        </div>
                                        <button type="button" @click="addFunder()" :disabled="pubState.status === 3"
                                            class="inline-flex items-center gap-1 text-xs text-indigo-600 hover:text-indigo-800 font-medium disabled:opacity-50 disabled:cursor-not-allowed">
                                            <i class="fa-solid fa-plus"></i> Add Funder
                                        </button>
                                    </div>

                                    <template x-for="(funder, index) in pubState.funding_info" :key="index">
                                        <div class="bg-gray-50 rounded-lg p-4 mb-3 border border-gray-200">
                                            <div class="flex items-start justify-between mb-3">
                                                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider" x-text="'Funder ' + (index + 1)"></span>
                                                <button type="button" @click="removeFunder(index)" :disabled="pubState.status === 3"
                                                    class="text-red-400 hover:text-red-600 text-xs disabled:opacity-50 disabled:cursor-not-allowed">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </div>
                                            <div class="grid grid-cols-1 gap-3">
                                                <div>
                                                    <label class="block text-xs font-medium text-gray-600 mb-1">Funder Name <span class="text-red-500">*</span></label>
                                                    <input type="text" x-model="funder.funder_name"
                                                        placeholder="e.g., National Science Foundation"
                                                        class="block w-full text-sm rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100">
                                                </div>
                                                <div class="grid grid-cols-2 gap-3">
                                                    <div>
                                                        <label class="block text-xs font-medium text-gray-600 mb-1">Funder DOI <span class="text-gray-400">(optional)</span></label>
                                                        <input type="text" x-model="funder.funder_doi"
                                                            placeholder="10.13039/501100003093"
                                                            class="block w-full text-sm rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100">
                                                        <p class="text-xs text-gray-400 mt-0.5">From <a href="https://www.crossref.org/services/funder-registry/" target="_blank" class="underline">Crossref Funder Registry</a></p>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-gray-600 mb-1">Grant / Award Number <span class="text-gray-400">(optional)</span></label>
                                                        <input type="text" x-model="funder.award_number"
                                                            placeholder="e.g., 123/UN1/2024"
                                                            class="block w-full text-sm rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                                    <span x-show="savingStates.license === 'saved'" x-cloak class="text-xs text-emerald-600 font-medium">
                                        Saved &#10003;
                                    </span>
                                    <button type="submit"
                                        class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                                        <i class="fa-solid mr-2" :class="savingStates.license === 'saving' ? 'fa-spinner fa-spin' : 'fa-save'"></i>
                                        <span x-text="savingStates.license === 'saving' ? 'Saving...' : (savingStates.license === 'saved' ? 'Saved ✓' : 'Save')">Save</span>
                                    </button>
                                </div>
                            </fieldset>
                        </form>
                    </div>

                    {{-- ====== IDENTIFIERS (DOI) ====== --}}
                    <div x-show="pubTab === 'identifiers'"
                        class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
                            <h3 class="text-base font-bold text-gray-900">Identifiers</h3>
                            <p class="text-xs text-gray-500 mt-0.5">Digital Object Identifier (DOI) for this publication.</p>
                        </div>
                        <div class="p-6 space-y-5">
                            {{-- DOI Status Banner (if disabled) --}}
                            <template x-if="!doiEnabled">
                                <div class="bg-amber-50 border border-amber-200 rounded-lg p-4">
                                    <div class="flex">
                                        <i class="fa-solid fa-exclamation-triangle text-amber-500 mt-0.5 mr-3"></i>
                                        <div>
                                            <p class="text-sm font-medium text-amber-800">DOI Assignment Disabled</p>
                                            <p class="text-xs text-amber-700 mt-1">
                                                DOI assignment is not enabled for this journal.
                                                <a href="{{ route('journal.settings.doi.edit', $journal->slug) }}"
                                                    class="underline hover:no-underline">Configure DOI Settings</a>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            {{-- DOI Input and Buttons --}}
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">DOI</label>
                                <div class="flex items-center gap-3">
                                    <div class="flex-1 flex items-center bg-gray-50 border border-gray-300 rounded-lg overflow-hidden">
                                        <span class="px-3 py-2.5 text-sm text-gray-500 bg-gray-100 border-r border-gray-300 whitespace-nowrap">https://doi.org/</span>
                                        <input type="text" :value="pubState.doi || ''" disabled
                                            :placeholder="pubState.doi ? '' : 'No DOI assigned'"
                                            class="flex-1 px-3 py-2.5 text-sm text-gray-700 bg-gray-50 border-0 focus:ring-0 cursor-not-allowed">
                                    </div>

                                    {{-- Assign Button (shown when no DOI) --}}
                                    <button type="button" x-show="!pubState.doi" @click="assignDoi()"
                                        :disabled="isAssigningDoi || !doiEnabled || pubState.status === 3"
                                        class="inline-flex items-center px-4 py-2.5 text-sm font-medium rounded-lg text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition-colors disabled:opacity-50 disabled:cursor-not-allowed whitespace-nowrap">
                                        <i class="fa-solid mr-2" :class="isAssigningDoi ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                        <span x-text="isAssigningDoi ? 'Assigning...' : 'Assign'">Assign</span>
                                    </button>

                                    {{-- Clear Button (shown when DOI exists) --}}
                                    <button type="button" x-show="pubState.doi" @click="clearDoi()"
                                        :disabled="isClearingDoi || pubState.status === 3"
                                        class="inline-flex items-center px-4 py-2.5 text-sm font-medium rounded-lg text-white bg-red-600 hover:bg-red-700 shadow-sm transition-colors disabled:opacity-50 disabled:cursor-not-allowed whitespace-nowrap">
                                        <i class="fa-solid mr-2" :class="isClearingDoi ? 'fa-spinner fa-spin' : 'fa-times'"></i>
                                        <span x-text="isClearingDoi ? 'Clearing...' : 'Clear'">Clear</span>
                                    </button>
                                </div>

                                <template x-if="pubState.doi">
                                    <p class="mt-2 text-xs text-gray-500">
                                        <a :href="'https://doi.org/' + pubState.doi" target="_blank"
                                            class="text-indigo-600 hover:underline">
                                            <i class="fa-solid fa-external-link mr-1"></i> View on doi.org
                                        </a>
                                    </p>
                                </template>
                                <template x-if="!pubState.doi">
                                    <p class="mt-2 text-xs text-gray-500">Click "Assign" to generate a DOI for this publication.</p>
                                </template>
                            </div>

                            {{-- Custom DOI Suffix (Manual Suffix Mode) --}}
                            <div x-show="!pubState.doi" class="pt-4 border-t border-gray-100">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Custom DOI Suffix <span class="text-gray-400 font-normal">(Optional)</span></label>
                                <form @submit.prevent="saveDoiSuffix()" class="flex items-center gap-3">
                                    <input type="text" name="doi_suffix" x-model="doiSuffixInput"
                                        :disabled="pubState.status === 3 || isSavingDoiSuffix"
                                        placeholder="e.g., j.2026.01.001"
                                        class="flex-1 rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 text-sm disabled:bg-gray-50">
                                    <button type="submit"
                                        :disabled="pubState.status === 3 || isSavingDoiSuffix"
                                        class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm disabled:opacity-50 disabled:cursor-not-allowed whitespace-nowrap">
                                        <i class="fa-solid mr-2" :class="isSavingDoiSuffix ? 'fa-spinner fa-spin' : 'fa-save'"></i>
                                        <span x-text="isSavingDoiSuffix ? 'Saving...' : 'Save Suffix'">Save Suffix</span>
                                    </button>
                                </form>
                                <p class="mt-1 text-xs text-gray-500">Allowed characters: letters, numbers, dots (.), underscores (_), and hyphens (-).</p>
                            </div>

                            {{-- Help Box --}}
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mt-4">
                                <div class="flex">
                                    <i class="fa-solid fa-info-circle text-blue-500 mt-0.5 mr-3"></i>
                                    <div class="text-xs text-blue-700">
                                        <p class="font-medium mb-1">About DOIs</p>
                                        <p>A DOI (Digital Object Identifier) is a persistent identifier used to uniquely
                                            identify scholarly articles. Once assigned, the DOI should not be changed as
                                            it may have been registered with external services like Crossref.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            {{-- ====== ADD/EDIT CONTRIBUTOR MODAL ====== --}}
            <div x-show="contributorModalOpen" x-cloak class="fixed z-50 inset-0 overflow-y-auto" role="dialog"
                aria-modal="true" @keydown.escape.window="if (contributorModalOpen) closeContributorModal()">
                <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                    <div x-show="contributorModalOpen" x-transition:enter="ease-out duration-300"
                        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                        x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0" class="fixed inset-0 bg-gray-500/75 transition-opacity"
                        @click="closeContributorModal()"></div>

                    <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

                    <div x-show="contributorModalOpen" x-transition:enter="ease-out duration-300"
                        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave="ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        class="relative z-50 inline-block align-bottom bg-white rounded-xl px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">

                        <div class="sm:flex sm:items-start justify-between mb-5">
                            <div class="sm:flex sm:items-start">
                                <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-indigo-100 sm:mx-0 sm:h-10 sm:w-10">
                                    <i class="fa-solid fa-user-plus text-indigo-600"></i>
                                </div>
                                <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                                    <h3 class="text-lg leading-6 font-semibold text-gray-900"
                                        x-text="editingContributor ? 'Edit Contributor' : 'Add Contributor'"></h3>
                                    <p class="mt-1 text-sm text-gray-500">Enter the contributor's information.</p>
                                </div>
                            </div>
                            <button type="button" @click="closeContributorModal()"
                                class="text-gray-400 hover:text-gray-600 p-1 rounded-lg">
                                <i class="fa-solid fa-xmark text-lg"></i>
                            </button>
                        </div>

                        <form @submit.prevent="saveContributor()" class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">First Name <span
                                            class="text-red-500">*</span></label>
                                    <input type="text" x-model="contributorForm.given_name" required
                                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Last Name <span
                                            class="text-red-500">*</span></label>
                                    <input type="text" x-model="contributorForm.family_name" required
                                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Email <span
                                        class="text-red-500">*</span></label>
                                <input type="email" x-model="contributorForm.email" required
                                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Affiliation</label>
                                <input type="text" x-model="contributorForm.affiliation"
                                    placeholder="e.g., Harvard University"
                                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Country</label>
                                    <select x-model="contributorForm.country"
                                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                                        <option value="">Select Country...</option>
                                        @foreach (config('countries', []) as $code => $name)
                                            <option value="{{ $code }}">{{ $name }}</option>
                                        @endforeach
                                        <template x-if="contributorForm.country && !@js(array_keys(config('countries', []))).includes(contributorForm.country)">
                                            <option :value="contributorForm.country" x-text="contributorForm.country"></option>
                                        </template>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">ORCID iD</label>
                                    <input type="text" x-model="contributorForm.orcid"
                                        placeholder="0000-0000-0000-0000"
                                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Contributor Role</label>
                                <select x-model="contributorForm.user_group_id"
                                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                                    <option value="author">Author</option>
                                    <option value="translator">Translator</option>
                                </select>
                            </div>

                            <div class="space-y-3 pt-2">
                                <div class="flex items-start">
                                    <div class="flex items-center h-5">
                                        <input type="checkbox" x-model="contributorForm.is_corresponding" id="contrib-corresponding"
                                            class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                                    </div>
                                    <div class="ml-3 text-sm">
                                        <label for="contrib-corresponding" class="font-medium text-gray-700">Principal contact for editorial correspondence</label>
                                    </div>
                                </div>
                                <div class="flex items-start">
                                    <div class="flex items-center h-5">
                                        <input type="checkbox" x-model="contributorForm.include_in_browse" id="contrib-browse"
                                            class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                                    </div>
                                    <div class="ml-3 text-sm">
                                        <label for="contrib-browse" class="font-medium text-gray-700">Include this contributor in browse lists</label>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-5 sm:grid sm:grid-cols-2 sm:gap-3 sm:grid-flow-row-dense">
                                <button type="submit" :disabled="isSavingContributor"
                                    class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-4 py-2.5 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none disabled:opacity-50 sm:col-start-2 sm:text-sm">
                                    <i class="fa-solid mr-2" :class="isSavingContributor ? 'fa-spinner fa-spin' : 'fa-save'"></i>
                                    <span x-text="isSavingContributor ? 'Saving...' : (editingContributor ? 'Update' : 'Add')"></span>
                                </button>
                                <button type="button" @click="closeContributorModal()"
                                    class="mt-3 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-4 py-2.5 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:col-start-1 sm:text-sm">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- ====== REORDER CONTRIBUTORS MODAL ====== --}}
            <div x-show="reorderModalOpen" x-cloak class="fixed z-50 inset-0 overflow-y-auto" role="dialog"
                aria-modal="true" @keydown.escape.window="if (reorderModalOpen) reorderModalOpen = false">
                <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                    <div x-show="reorderModalOpen" x-transition:enter="ease-out duration-300"
                        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                        x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0" class="fixed inset-0 bg-gray-500/75 transition-opacity"
                        @click="reorderModalOpen = false"></div>

                    <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

                    <div x-show="reorderModalOpen" x-transition:enter="ease-out duration-300"
                        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave="ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        class="relative z-50 inline-block align-bottom bg-white rounded-xl px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full sm:p-6">

                        <div class="sm:flex sm:items-start justify-between mb-5">
                            <div class="sm:flex sm:items-start">
                                <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-indigo-100 sm:mx-0 sm:h-10 sm:w-10">
                                    <i class="fa-solid fa-arrow-down-short-wide text-indigo-600"></i>
                                </div>
                                <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                                    <h3 class="text-lg leading-6 font-semibold text-gray-900">Order Contributors</h3>
                                    <p class="mt-1 text-sm text-gray-500">Use arrows to change the order.</p>
                                </div>
                            </div>
                            <button type="button" @click="reorderModalOpen = false"
                                class="text-gray-400 hover:text-gray-600 p-1 rounded-lg">
                                <i class="fa-solid fa-xmark text-lg"></i>
                            </button>
                        </div>

                        <div class="mt-2 text-sm text-gray-500 bg-gray-50 border border-gray-200 rounded-lg p-1 max-h-[300px] overflow-y-auto">
                            <ul class="space-y-1">
                                <template x-for="(author, index) in reorderList" :key="author.id">
                                    <li class="flex items-center justify-between p-2 bg-white border border-gray-200 rounded shadow-sm">
                                        <span class="font-medium text-gray-900 truncate flex-1 mr-2" x-text="author.name"></span>
                                        <div class="flex items-center space-x-1">
                                            <button type="button" @click="moveUp(index)" :disabled="index === 0"
                                                class="p-1 text-gray-400 hover:text-indigo-600 disabled:opacity-30 disabled:hover:text-gray-400">
                                                <i class="fa-solid fa-arrow-up"></i>
                                            </button>
                                            <button type="button" @click="moveDown(index)"
                                                :disabled="index === reorderList.length - 1"
                                                class="p-1 text-gray-400 hover:text-indigo-600 disabled:opacity-30 disabled:hover:text-gray-400">
                                                <i class="fa-solid fa-arrow-down"></i>
                                            </button>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </div>

                        <div class="mt-5 sm:grid sm:grid-cols-2 sm:gap-3 sm:grid-flow-row-dense">
                            <button type="button" @click="saveOrder()" :disabled="isSavingOrder"
                                class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-4 py-2.5 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none disabled:opacity-75 sm:col-start-2 sm:text-sm">
                                <i class="fa-solid fa-spinner fa-spin mr-2" x-show="isSavingOrder"></i>
                                <span x-text="isSavingOrder ? 'Saving...' : 'Done'"></span>
                            </button>
                            <button type="button" @click="reorderModalOpen = false"
                                class="mt-3 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-4 py-2.5 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:col-start-1 sm:text-sm">
                                Cancel
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ====== MODAL 1: ASSIGN TO ISSUE (OJS 3.x Step 1) ====== --}}
            <div x-show="assignIssueModalOpen" x-cloak class="fixed z-[60] inset-0 overflow-y-auto" role="dialog"
                aria-modal="true" @keydown.escape.window="if (assignIssueModalOpen) assignIssueModalOpen = false">
                <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                    <div x-show="assignIssueModalOpen" x-transition:enter="ease-out duration-200"
                        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                        x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0" class="fixed inset-0 bg-gray-900/60 transition-opacity"
                        @click="assignIssueModalOpen = false"></div>

                    <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

                    <div x-show="assignIssueModalOpen" x-transition:enter="ease-out duration-200"
                        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave="ease-in duration-150"
                        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        class="relative z-50 inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">

                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                            <h3 class="text-base font-semibold text-gray-900">Assign to Issue</h3>
                            <button type="button" @click="assignIssueModalOpen = false"
                                class="text-gray-400 hover:text-gray-600 p-1 rounded-lg">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>

                        <form @submit.prevent="saveAssignIssueStep1()" class="p-6 space-y-4">
                            <p class="text-sm text-gray-600">Select an issue to schedule for publication.</p>

                            <template x-if="issues.length === 0">
                                <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 text-xs text-amber-800">
                                    No issues found for this journal. Please create an issue first.
                                </div>
                            </template>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Issue <span class="text-red-500">*</span></label>
                                <select x-model="assignIssueModalSelection" required
                                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="">-- Select Issue --</option>
                                    <optgroup label="Future Issues" x-show="futureIssues.length > 0">
                                        <template x-for="issue in futureIssues" :key="issue.id">
                                            <option :value="issue.id" :selected="issue.id === assignIssueModalSelection" x-text="issue.label"></option>
                                        </template>
                                    </optgroup>
                                    <optgroup label="Back Issues" x-show="backIssues.length > 0">
                                        <template x-for="issue in backIssues" :key="issue.id">
                                            <option :value="issue.id" :selected="issue.id === assignIssueModalSelection" x-text="issue.label"></option>
                                        </template>
                                    </optgroup>
                                </select>
                            </div>

                            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                                <button type="button" @click="assignIssueModalOpen = false"
                                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
                                    Cancel
                                </button>
                                <button type="submit" :disabled="isAssigningIssueStep1 || !assignIssueModalSelection"
                                    class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                                    <i class="fa-solid mr-2" :class="isAssigningIssueStep1 ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                                    <span x-text="isAssigningIssueStep1 ? 'Saving...' : 'Save'">Save</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- ====== MODAL 2: PUBLISH / SCHEDULE CONFIRMATION (OJS 3.x Step 2) ====== --}}
            <div x-show="publishModalOpen" x-cloak class="fixed z-[60] inset-0 overflow-y-auto" role="dialog"
                aria-modal="true" @keydown.escape.window="if (publishModalOpen) publishModalOpen = false">
                <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                    <div x-show="publishModalOpen" x-transition:enter="ease-out duration-200"
                        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                        x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0" class="fixed inset-0 bg-gray-900/60 transition-opacity"
                        @click="publishModalOpen = false"></div>

                    <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

                    <div x-show="publishModalOpen" x-transition:enter="ease-out duration-200"
                        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave="ease-in duration-150"
                        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        class="relative z-50 inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">

                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                            <h3 class="text-base font-semibold text-gray-900"
                                x-text="isImmediatePublishTarget ? 'Publish' : 'Schedule For Publication'">Publish</h3>
                            <button type="button" @click="publishModalOpen = false"
                                class="text-gray-400 hover:text-gray-600 p-1 rounded-lg">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>

                        <div class="p-6 space-y-4">
                            {{-- Unmet OJS 3.x Prerequisites --}}
                            <template x-if="publishRequirementErrors.length > 0">
                                <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                                    <p class="text-sm font-semibold text-red-800 mb-2">
                                        <i class="fa-solid fa-circle-exclamation mr-1.5"></i>
                                        This publication cannot be published yet:
                                    </p>
                                    <ul class="list-disc list-inside text-xs text-red-700 space-y-1">
                                        <template x-for="(err, idx) in publishRequirementErrors" :key="idx">
                                            <li x-text="err"></li>
                                        </template>
                                    </ul>
                                </div>
                            </template>

                            {{-- Prerequisites Met --}}
                            <template x-if="publishRequirementErrors.length === 0">
                                <div class="space-y-3">
                                    <div class="rounded-lg p-4 border"
                                        :class="isImmediatePublishTarget ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-blue-50 border-blue-200 text-blue-900'">
                                        <p class="text-sm"
                                            x-text="isImmediatePublishTarget
                                                ? ('All publication requirements have been met. This will be published immediately in ' + (pubState.issue_identifier || 'the selected issue') + '. Are you sure you want to publish this?')
                                                : ('All publication requirements have been met. This will be published when ' + (pubState.issue_identifier || 'the selected issue') + ' is published. Are you sure you want to schedule this for publication?')">
                                        </p>
                                    </div>
                                    <div class="text-xs text-gray-600 bg-gray-50 rounded-lg p-3 border border-gray-200 flex items-center justify-between">
                                        <span><strong>Issue:</strong> <span x-text="pubState.issue_identifier || '-'"></span></span>
                                        <span><strong>Version:</strong> <span x-text="'v' + pubState.version"></span></span>
                                    </div>
                                </div>
                            </template>

                            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                                <button type="button" @click="publishModalOpen = false"
                                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
                                    Cancel
                                </button>
                                <template x-if="publishRequirementErrors.length === 0">
                                    <button type="button" @click="confirmPublish()" :disabled="isPublishingLifecycle"
                                        :class="isImmediatePublishTarget ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-indigo-600 hover:bg-indigo-700'"
                                        class="inline-flex items-center px-4 py-2 text-sm font-medium text-white rounded-lg shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                                        <i class="fa-solid mr-2" :class="isPublishingLifecycle ? 'fa-spinner fa-spin' : (isImmediatePublishTarget ? 'fa-rocket' : 'fa-calendar-check')"></i>
                                        <span x-text="isPublishingLifecycle ? 'Processing...' : (isImmediatePublishTarget ? 'Publish' : 'Schedule For Publication')"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ====== MODAL: UNSCHEDULE CONFIRMATION ====== --}}
            <div x-show="unscheduleModalOpen" x-cloak class="fixed z-[60] inset-0 overflow-y-auto" role="dialog"
                aria-modal="true" @keydown.escape.window="if (unscheduleModalOpen) unscheduleModalOpen = false">
                <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                    <div x-show="unscheduleModalOpen" x-transition:enter="ease-out duration-200"
                        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                        x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0" class="fixed inset-0 bg-gray-900/60 transition-opacity"
                        @click="unscheduleModalOpen = false"></div>

                    <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

                    <div x-show="unscheduleModalOpen" class="relative z-50 inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full">
                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                            <h3 class="text-base font-semibold text-gray-900">Unschedule</h3>
                            <button type="button" @click="unscheduleModalOpen = false" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                        <div class="p-6 space-y-4">
                            <p class="text-sm text-gray-600">Are you sure you no longer want this to be scheduled for publication?</p>
                            <div class="flex items-center justify-end gap-3 pt-2">
                                <button type="button" @click="unscheduleModalOpen = false"
                                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
                                    Cancel
                                </button>
                                <button type="button" @click="confirmUnschedule()" :disabled="isPublishingLifecycle"
                                    class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-amber-600 rounded-lg hover:bg-amber-700 shadow-sm disabled:opacity-50">
                                    <i class="fa-solid mr-2" :class="isPublishingLifecycle ? 'fa-spinner fa-spin' : 'fa-calendar-xmark'"></i>
                                    <span x-text="isPublishingLifecycle ? 'Unscheduling...' : 'Unschedule'">Unschedule</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ====== MODAL: UNPUBLISH CONFIRMATION ====== --}}
            <div x-show="unpublishModalOpen" x-cloak class="fixed z-[60] inset-0 overflow-y-auto" role="dialog"
                aria-modal="true" @keydown.escape.window="if (unpublishModalOpen) unpublishModalOpen = false">
                <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                    <div x-show="unpublishModalOpen" x-transition:enter="ease-out duration-200"
                        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                        x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0" class="fixed inset-0 bg-gray-900/60 transition-opacity"
                        @click="unpublishModalOpen = false"></div>

                    <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

                    <div x-show="unpublishModalOpen" class="relative z-50 inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full">
                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                            <h3 class="text-base font-semibold text-gray-900">Unpublish</h3>
                            <button type="button" @click="unpublishModalOpen = false" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                        <div class="p-6 space-y-4">
                            <p class="text-sm text-gray-600">Are you sure you want to unpublish this version? It will no longer be publicly visible and can be edited again.</p>
                            <div class="flex items-center justify-end gap-3 pt-2">
                                <button type="button" @click="unpublishModalOpen = false"
                                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
                                    Cancel
                                </button>
                                <button type="button" @click="confirmUnpublish()" :disabled="isPublishingLifecycle"
                                    class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-lg hover:bg-red-700 shadow-sm disabled:opacity-50">
                                    <i class="fa-solid mr-2" :class="isPublishingLifecycle ? 'fa-spinner fa-spin' : 'fa-eye-slash'"></i>
                                    <span x-text="isPublishingLifecycle ? 'Unpublishing...' : 'Unpublish'">Unpublish</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ====== MODAL: CREATE NEW VERSION CONFIRMATION ====== --}}
            <div x-show="createVersionModalOpen" x-cloak class="fixed z-[60] inset-0 overflow-y-auto" role="dialog"
                aria-modal="true" @keydown.escape.window="if (createVersionModalOpen) createVersionModalOpen = false">
                <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                    <div x-show="createVersionModalOpen" x-transition:enter="ease-out duration-200"
                        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                        x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0" class="fixed inset-0 bg-gray-900/60 transition-opacity"
                        @click="createVersionModalOpen = false"></div>

                    <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

                    <div x-show="createVersionModalOpen" class="relative z-50 inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full">
                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                            <h3 class="text-base font-semibold text-gray-900">Create New Version</h3>
                            <button type="button" @click="createVersionModalOpen = false" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                        <div class="p-6 space-y-4">
                            <p class="text-sm text-gray-600">Are you sure you want to create a new version of this publication? The published version will remain intact while you edit the new draft version.</p>
                            <div class="flex items-center justify-end gap-3 pt-2">
                                <button type="button" @click="createVersionModalOpen = false"
                                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
                                    Cancel
                                </button>
                                <button type="button" @click="confirmCreateVersion()" :disabled="isPublishingLifecycle"
                                    class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 shadow-sm disabled:opacity-50">
                                    <i class="fa-solid mr-2" :class="isPublishingLifecycle ? 'fa-spinner fa-spin' : 'fa-code-branch'"></i>
                                    <span x-text="isPublishingLifecycle ? 'Creating...' : 'Create New Version'">Create New Version</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
        @endif


            {{-- NEW DISCUSSION MODAL --}}
        <div x-show="discussionModalOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto"
            aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div @click="discussionModalOpen = false"
                    class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity" aria-hidden="true"></div>
                <div
                    class="relative z-50 inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full sm:p-6">
                    <div class="mb-4">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">{{ $isId ? 'Tambah Diskusi' : 'Add Discussion' }}</h3>
                    </div>

                    <form id="discussion-form"
                        action="{{ route('journal.discussion.create', ['journal' => $journal->slug, 'submission' => $submission]) }}"
                        method="POST">
                        @csrf
                        <input type="hidden" name="stage_id" x-model="discussionStageId">

                        {{-- Hidden inputs for attached files --}}
                        <template x-for="(file, index) in discussionFiles" :key="file.id">
                            <div>
                                <input type="hidden" :name="'attached_files[' + index + '][id]'"
                                    :value="file.id">
                                <input type="hidden" :name="'attached_files[' + index + '][name]'"
                                    :value="file.name">
                            </div>
                        </template>

                        <div class="space-y-4">
                            <div>
                                <label for="subject"
                                    class="block text-sm font-medium text-gray-700">{{ $isId ? 'Subjek' : 'Subject' }}</label>
                                <input type="text" name="subject" id="subject"
                                    class="mt-1 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md"
                                    required>
                            </div>

                            @if (auth()->user()->hasJournalPermission([\App\Models\Role::LEVEL_MANAGER, \App\Models\Role::LEVEL_SECTION_EDITOR], $journal->id))
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">{{ $isId ? 'Beri Tahu Peserta' : 'Notify Participants' }}</label>
                                    <div
                                        class="space-y-2 max-h-40 overflow-y-auto border border-gray-200 rounded-lg p-3 bg-gray-50">
                                        @forelse($participants as $participant)
                                            <label
                                                class="flex items-center gap-3 p-2 rounded-lg hover:bg-white cursor-pointer transition-colors">
                                                <input type="checkbox" name="participants[]"
                                                    value="{{ $participant->id }}" checked
                                                    class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                                                <div class="flex items-center gap-2 flex-1 min-w-0">
                                                    {{-- Avatar --}}
                                                    <div
                                                        class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-xs flex-shrink-0">
                                                        {{ strtoupper(substr($participant->name, 0, 1)) }}
                                                    </div>
                                                    <div class="min-w-0">
                                                        <span
                                                            class="text-sm font-medium text-gray-900 block truncate">{{ $participant->name }}</span>
                                                        <span
                                                            class="text-xs text-gray-500 block truncate">{{ $participant->email }}</span>
                                                    </div>
                                                </div>
                                                {{-- Role Badge --}}
                                                @php
                                                    $role =
                                                        $participant->id === $submission->user_id ? ($isId ? 'Penulis' : 'Author') : ($isId ? 'Editor' : 'Editor');
                                                @endphp
                                                <span
                                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $role === 'Author' || $role === 'Penulis' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700' }}">
                                                    {{ $role }}
                                                </span>
                                            </label>
                                        @empty
                                            <p class="text-sm text-gray-500 italic text-center py-2">{{ $isId ? 'Tidak ada peserta lain untuk diberitahu.' : 'No other participants to notify.' }}</p>
                                        @endforelse
                                    </div>
                                </div>
                            @endif

                            <div>
                                <label for="discussion-editor"
                                    class="block text-sm font-medium text-gray-700">{{ $isId ? 'Pesan' : 'Message' }}</label>
                                <div class="mt-1">
                                    <textarea name="body" id="discussion-editor"></textarea>
                                </div>
                            </div>

                            <div class="border-t border-gray-200 pt-4">
                                <div class="flex items-center justify-between">
                                    <h4 class="text-sm font-medium text-gray-900">{{ $isId ? 'File Lampiran' : 'Attached Files' }}</h4>
                                    <button type="button" @click="fileWizardOpen = true"
                                        class="text-sm text-indigo-600 font-medium hover:underline">
                                        {{ $isId ? '+ Lampirkan File' : '+ Attach File' }}
                                    </button>
                                </div>
                                <ul class="mt-3 space-y-2">
                                    <template x-for="file in discussionFiles" :key="file.id">
                                        <li
                                            class="flex items-center justify-between py-2 px-3 bg-gray-50 rounded border border-gray-200">
                                            <div class="flex items-center">
                                                <i class="fa-regular fa-file text-gray-400 mr-2"></i>
                                                <span class="text-sm text-gray-700" x-text="file.name"></span>
                                                <span class="ml-2 text-xs text-gray-500"
                                                    x-text="(file.size / 1024).toFixed(0) + ' KB'"></span>
                                            </div>
                                            <button type="button" class="text-xs text-red-600 hover:text-red-800"
                                                @click="discussionFiles = discussionFiles.filter(f => f.id !== file.id)">{{ $isId ? 'Hapus' : 'Remove' }}</button>
                                        </li>
                                    </template>
                                    <template x-if="discussionFiles.length === 0">
                                        <li class="text-sm text-gray-500 italic">{{ $isId ? 'Tidak ada file terlampir.' : 'No files attached.' }}</li>
                                    </template>
                                </ul>
                            </div>
                        </div>

                        <div class="mt-6 sm:grid sm:grid-cols-2 sm:gap-3 sm:grid-flow-row-dense">
                            <button type="button" @click="submitDiscussion()"
                                class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none sm:col-start-2 sm:text-sm">
                                {{ $isId ? 'Ya' : 'OK' }}
                            </button>
                            <button type="button" @click="discussionModalOpen = false"
                                class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:col-start-1 sm:text-sm">
                                {{ $isId ? 'Batal' : 'Cancel' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- FILE WIZARD MODAL (Nested/Overlay) --}}
        <div x-show="fileWizardOpen" style="display: none;" class="fixed inset-0 z-[60] overflow-y-auto"
            aria-labelledby="wizard-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-600 bg-opacity-75 transition-opacity" aria-hidden="true">
                </div>

                <div
                    class="relative z-50 inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
                    <div class="mb-4 border-b border-gray-200 pb-2">
                        <h3 class="text-lg leading-6 font-medium text-gray-900" id="wizard-title">
                            {{ $isId ? 'Tambah File ke Diskusi' : 'Add File to Discussion' }}
                        </h3>
                        <div class="flex space-x-2 mt-2">
                            <span :class="wizardStep >= 1 ? 'text-indigo-600 font-bold' : 'text-gray-400'"
                                class="text-xs">{{ $isId ? '1. Unggah' : '1. Upload' }}</span>
                            <span :class="wizardStep >= 2 ? 'text-indigo-600 font-bold' : 'text-gray-400'"
                                class="text-xs">2. Metadata</span>
                            <span :class="wizardStep >= 3 ? 'text-indigo-600 font-bold' : 'text-gray-400'"
                                class="text-xs">{{ $isId ? '3. Konfirmasi' : '3. Confirm' }}</span>
                        </div>
                    </div>

                    {{-- Step 1: Upload --}}
                    <div x-show="wizardStep === 1">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">{{ $isId ? 'Komponen Artikel' : 'Article Component' }}</label>
                                <select
                                    class="block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                                    <option>{{ $isId ? 'Naskah Artikel' : 'Article Text' }}</option>
                                    <option>{{ $isId ? 'Lainnya' : 'Other' }}</option>
                                </select>
                            </div>
                            <div x-show="!wizardIsUploading"
                                class="mt-2 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-md relative hover:bg-gray-50">
                                <div class="space-y-1 text-center">
                                    <i class="fa-solid fa-cloud-arrow-up text-gray-400 text-3xl"></i>
                                    <div class="flex text-sm text-gray-600 justify-center">
                                        <label
                                            class="relative cursor-pointer rounded-md font-medium text-indigo-600 hover:text-indigo-500 focus-within:outline-none focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-indigo-500">
                                            <span>{{ $isId ? 'Unggah file' : 'Upload a file' }}</span>
                                            <input type="file" class="sr-only" @change="handleFileUpload">
                                        </label>
                                    </div>
                                    <p class="text-xs text-gray-500">{{ $isId ? 'Seret dan lepas atau pilih file' : 'Drag and drop or select file' }}</p>
                                </div>
                            </div>
                            <div x-show="wizardIsUploading" class="mt-2 p-6 border-2 border-gray-200 rounded-md bg-gray-50 space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-medium text-gray-700">{{ $isId ? 'Mengunggah file...' : 'Uploading file...' }}</span>
                                    <span class="text-sm font-semibold text-indigo-600" x-text="wizardUploadProgress + '%'"></span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2.5">
                                    <div class="bg-indigo-600 h-2.5 rounded-full transition-all duration-150" :style="'width: ' + wizardUploadProgress + '%'"></div>
                                </div>
                            </div>
                        </div>
                        <div class="mt-5 sm:flex sm:flex-row-reverse">
                            <button type="button" @click="fileWizardOpen = false" :disabled="wizardIsUploading"
                                :class="wizardIsUploading ? 'opacity-50 cursor-not-allowed' : ''"
                                class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:w-auto sm:text-sm">{{ $isId ? 'Batal' : 'Cancel' }}</button>
                        </div>
                    </div>

                    {{-- Step 2: Metadata --}}
                    <template x-if="wizardStep === 2">
                        <div>
                            <div class="space-y-4">
                                <p class="text-sm text-gray-500">{{ $isId ? 'File berhasil diunggah. Silakan periksa metadata.' : 'File uploaded. Please review metadata.' }}</p>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">{{ $isId ? 'Nama File' : 'Filename' }}</label>
                                    <input type="text" x-model="tempUploadedFile.name"
                                        class="mt-1 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                                </div>
                            </div>
                            <div class="mt-5 sm:flex sm:flex-row-reverse">
                                <button type="button" @click="wizardStep = 3"
                                    class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm">{{ $isId ? 'Lanjutkan' : 'Continue' }}</button>
                                <button type="button" @click="fileWizardOpen = false"
                                    class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:w-auto sm:text-sm">{{ $isId ? 'Batal' : 'Cancel' }}</button>
                            </div>
                        </div>
                    </template>

                    {{-- Step 3: Confirm --}}
                    <div x-show="wizardStep === 3">
                        <div class="text-center py-4">
                            <div
                                class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-green-100 mb-3">
                                <i class="fa-solid fa-check text-green-600 text-lg"></i>
                            </div>
                            <h3 class="text-lg leading-6 font-medium text-gray-900">{{ $isId ? 'File Ditambahkan' : 'File Added' }}</h3>
                            <p class="text-sm text-gray-500 mt-2">{{ $isId ? 'File' : 'The file' }} <span class="font-bold"
                                    x-text="tempUploadedFile && tempUploadedFile.name"></span> {{ $isId ? 'siap untuk dilampirkan.' : 'is ready to be attached.' }}
                            </p>
                        </div>
                        <div class="mt-5 sm:grid sm:grid-cols-2 sm:gap-3 sm:grid-flow-row-dense">
                            <button type="button" @click="completeWizard()"
                                class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none sm:col-start-2 sm:text-sm">
                                {{ $isId ? 'Selesai' : 'Complete' }}
                            </button>
                            <button type="button" @click="addAnotherFile()"
                                class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:col-start-1 sm:text-sm">
                                {{ $isId ? 'Tambah File Lain' : 'Add Another File' }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Original File Modal for main submission files (kept for reference or reuse) --}}
        <div x-show="fileModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto"
            aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div @click="fileModalOpen = false"
                    class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity" aria-hidden="true"></div>
                <div
                    class="relative z-50 inline-block align-bottom bg-white rounded-[24px] px-6 pt-6 pb-6 text-left overflow-hidden shadow-[0_8px_30px_rgb(0,0,0,0.04)] transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">

                    <div class="sm:flex sm:items-start mb-5">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-10 w-10 rounded-full bg-emerald-100 sm:mx-0">
                            <i class="fa-solid fa-file-arrow-up text-emerald-600"></i>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left flex-1">
                            <h3 class="text-lg leading-6 font-semibold text-gray-900">{{ $isId ? 'Unggah File Naskah' : 'Upload Submission File' }}</h3>
                            <p class="mt-1 text-sm text-gray-500">
                                {{ $isId ? 'Mengunggah file ke tahap' : 'Uploading file to' }} <strong class="text-indigo-600"><span
                                        x-text="{submission: '{{ $isId ? 'Naskah' : 'Submission' }}', review: '{{ $isId ? 'Ulasan' : 'Review' }}', copyedited: '{{ $isId ? 'Hasil Penyuntingan' : 'Copyedited' }}', production: '{{ $isId ? 'Produksi' : 'Production' }}'}[uploadStage] || (uploadStage.charAt(0).toUpperCase() + uploadStage.slice(1))"></span></strong>{{ $isId ? '.' : ' stage.' }}
                            </p>
                        </div>
                    </div>

                    <form
                        action="{{ route('journal.workflow.file.store', ['journal' => $journal->slug, 'submission' => $submission->slug]) }}"
                        method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="stage" x-model="uploadStage">

                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">{{ $isId ? 'Pilih File' : 'Select File' }}</label>
                                <div
                                    class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-md hover:bg-gray-50 hover:border-indigo-400 transition-colors cursor-pointer relative group">
                                    <div class="space-y-1 text-center">
                                        <i
                                            class="fa-solid fa-cloud-arrow-up text-gray-400 text-3xl mb-3 group-hover:text-indigo-500 transition-colors"></i>
                                        <div class="flex text-sm text-gray-600 justify-center">
                                            <span
                                                class="relative bg-white rounded-md font-medium text-indigo-600 hover:text-indigo-500 focus-within:outline-none focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-indigo-500">
                                                <span>{{ $isId ? 'Unggah file' : 'Upload a file' }}</span>
                                            </span>
                                            <p class="pl-1">{{ $isId ? 'atau seret dan lepas' : 'or drag and drop' }}</p>
                                        </div>
                                        <p class="text-xs text-gray-500">
                                            {{ $isId ? 'PDF, DOC, DOCX, XLS hingga 10MB' : 'PDF, DOC, DOCX, XLS up to 10MB' }}
                                        </p>
                                        <p x-ref="fileNameDisplay"
                                            class="text-sm text-indigo-600 font-medium mt-2 min-h-[20px]"></p>
                                    </div>
                                    <input type="file" name="file"
                                        class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" required
                                        @change="$refs.fileNameDisplay.innerText = $event.target.files[0].name">
                                </div>
                            </div>
                        </div>

                        <div class="mt-5 sm:mt-6 sm:grid sm:grid-cols-2 sm:gap-3 sm:grid-flow-row-dense">
                            <button type="submit"
                                class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none sm:col-start-2 sm:text-sm">
                                <i class="fa-solid fa-upload mr-2 mt-0.5"></i> {{ $isId ? 'Unggah' : 'Upload' }}
                            </button>
                            <button type="button" @click="fileModalOpen = false"
                                class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:col-start-1 sm:text-sm">
                                {{ $isId ? 'Batal' : 'Cancel' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>


        {{-- ==================== ASSIGN EDITOR MODAL ==================== --}}

        

        {{-- ==================== ASSIGN PARTICIPANT MODAL ==================== --}}
        

        {{-- ==================== SEND TO REVIEW MODAL ==================== --}}
        <div x-show="sendToReviewModalOpen" x-cloak class="fixed z-50 inset-0 overflow-y-auto"
            aria-labelledby="send-review-modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="sendToReviewModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity"
                    @click="sendToReviewModalOpen = false"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="sendToReviewModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative z-50 inline-block align-bottom bg-white rounded-xl px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">

                    <div class="sm:flex sm:items-start">
                        <div
                            class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-indigo-100 sm:mx-0 sm:h-10 sm:w-10">
                            <i class="fa-solid fa-arrow-right text-indigo-600"></i>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left flex-1">
                            <h3 class="text-lg leading-6 font-semibold text-gray-900" id="send-review-modal-title">
                                {{ $isId ? 'Kirim ke Ulasan' : 'Send to Review' }}
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                {{ $isId ? 'Pilih file untuk dilanjutkan ke tahap Ulasan. File asli akan tetap berada di tahap Naskah.' : 'Select files to promote to the Review stage. Original files will remain in the Submission stage.' }}
                            </p>
                        </div>
                    </div>

                    <form
                        action="{{ route('journal.workflow.promote-review', ['journal' => $journal->slug, 'submission' => $submission->slug]) }}"
                        method="POST" class="mt-5">
                        @csrf

                        {{-- File Selection --}}
                        <div class="border border-gray-200 rounded-lg overflow-hidden">
                            <div class="bg-gray-50 px-4 py-3 border-b border-gray-200">
                                <h4 class="text-sm font-medium text-gray-900">
                                    <i class="fa-solid fa-file-lines text-gray-400 mr-2"></i>
                                    {{ $isId ? 'Pilih File untuk Dilanjutkan' : 'Select Files to Promote' }}
                                </h4>
                            </div>
                            <div class="max-h-64 overflow-y-auto">
                                <template x-if="isLoadingFiles">
                                    <div class="px-4 py-8 text-center">
                                        <i class="fa-solid fa-spinner fa-spin text-gray-400 text-xl"></i>
                                        <p class="text-sm text-gray-500 mt-2">{{ $isId ? 'Memuat file...' : 'Loading files...' }}</p>
                                    </div>
                                </template>
                                <template x-if="!isLoadingFiles && availableFiles.length === 0">
                                    <div class="px-4 py-8 text-center">
                                        <i class="fa-solid fa-folder-open text-gray-300 text-2xl"></i>
                                        <p class="text-sm text-gray-500 mt-2">{{ $isId ? 'Tidak ada file yang tersedia untuk dilanjutkan.' : 'No files available for promotion.' }}
                                        </p>
                                    </div>
                                </template>
                                <template x-if="!isLoadingFiles && availableFiles.length > 0">
                                    <div>
                                        {{-- Hidden inputs: only render for selected files --}}
                                        <template x-for="(file, idx) in selectedFilesForPromotion" :key="file.id">
                                            <div>
                                                <input type="hidden" :name="'selected_files[' + idx + '][id]'" :value="file.id">
                                                <input type="hidden" :name="'selected_files[' + idx + '][type]'" :value="file.type">
                                            </div>
                                        </template>
                                        <ul class="divide-y divide-gray-100">
                                            <template x-for="file in availableFiles" :key="file.id">
                                                <li class="px-4 py-3 hover:bg-gray-50 cursor-pointer"
                                                    @click="toggleFileSelection(file)">
                                                    <label class="flex items-center cursor-pointer">
                                                        {{-- Checkbox is visual-only, no name binding --}}
                                                        <input type="checkbox" :checked="isFileSelected(file)"
                                                            class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded"
                                                            @click.prevent="toggleFileSelection(file)">
                                                        <div class="ml-3 flex-1 min-w-0">
                                                            <p class="text-sm font-medium text-gray-900 truncate"
                                                                x-text="file.name"></p>
                                                            <p class="text-xs text-gray-500">
                                                                <span x-text="file.source"></span> &bull;
                                                                <span
                                                                    x-text="(file.size / 1024).toFixed(0) + ' KB'"></span>
                                                                &bull;
                                                                <span x-text="file.created_at"></span>
                                                            </p>
                                                        </div>
                                                    </label>
                                                </li>
                                            </template>
                                        </ul>
                                    </div>
                                </template>
                            </div>
                            <div class="bg-gray-50 px-4 py-2 border-t border-gray-200">
                                <p class="text-xs text-gray-500">
                                    <span x-text="selectedFilesForPromotion.length"></span> {{ $isId ? 'file terpilih' : 'file(s) selected' }}
                                </p>
                            </div>
                        </div>

                        <div class="mt-5 sm:grid sm:grid-cols-2 sm:gap-3 sm:grid-flow-row-dense">
                            <button type="submit"
                                class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-4 py-2.5 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:col-start-2 sm:text-sm">
                                <i class="fa-solid fa-arrow-right mr-2"></i> {{ $isId ? 'Kirim ke Ulasan' : 'Send to Review' }}
                            </button>
                            <button type="button" @click="sendToReviewModalOpen = false"
                                class="mt-3 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-4 py-2.5 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:col-start-1 sm:text-sm">
                                {{ $isId ? 'Batal' : 'Cancel' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ==================== ACCEPT & SKIP REVIEW MODAL ==================== --}}
        <div x-show="skipReviewModalOpen" x-cloak class="fixed z-50 inset-0 overflow-y-auto"
            aria-labelledby="skip-review-modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="skipReviewModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity"
                    @click="skipReviewModalOpen = false"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="skipReviewModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative z-50 inline-block align-bottom bg-white rounded-xl px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">

                    <div class="sm:flex sm:items-start">
                        <div
                            class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-emerald-100 sm:mx-0 sm:h-10 sm:w-10">
                            <i class="fa-solid fa-forward text-emerald-600"></i>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left flex-1">
                            <h3 class="text-lg leading-6 font-semibold text-gray-900" id="skip-review-modal-title">
                                {{ $isId ? 'Terima & Lewati Ulasan' : 'Accept & Skip Review' }}
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                {{ $isId ? 'Tindakan ini akan melewati tahap Ulasan dan memindahkan naskah langsung ke Penyuntingan.' : 'This will bypass the Review stage and move the submission directly to Copyediting.' }}
                            </p>
                        </div>
                    </div>

                    <form
                        action="{{ route('journal.workflow.skip-review', ['journal' => $journal->slug, 'submission' => $submission->slug]) }}"
                        method="POST" class="mt-5">
                        @csrf

                        {{-- Warning Banner --}}
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-4">
                            <div class="flex">
                                <i class="fa-solid fa-exclamation-triangle text-yellow-500 mt-0.5 mr-3"></i>
                                <div class="text-sm text-yellow-700">
                                    <p class="font-medium">{{ $isId ? 'Apakah Anda yakin?' : 'Are you sure?' }}</p>
                                    <p class="mt-1">{{ $isId ? 'Tindakan ini akan menerima naskah tanpa ulasan mitra bestari. Gunakan ini hanya untuk penulis tepercaya atau kasus khusus.' : 'This action will accept the submission without peer review. Use this only for trusted authors or special cases.' }}</p>
                                </div>
                            </div>
                        </div>

                        {{-- File Selection --}}
                        <div class="border border-gray-200 rounded-lg overflow-hidden">
                            <div class="bg-gray-50 px-4 py-3 border-b border-gray-200">
                                <h4 class="text-sm font-medium text-gray-900">
                                    <i class="fa-solid fa-file-lines text-gray-400 mr-2"></i>
                                    {{ $isId ? 'Pilih File untuk Dilanjutkan ke Penyuntingan' : 'Select Files to Promote to Copyediting' }}
                                </h4>
                            </div>
                            <div class="max-h-48 overflow-y-auto">
                                <template x-if="isLoadingFiles">
                                    <div class="px-4 py-6 text-center">
                                        <i class="fa-solid fa-spinner fa-spin text-gray-400"></i>
                                        <p class="text-sm text-gray-500 mt-2">{{ $isId ? 'Memuat file...' : 'Loading files...' }}</p>
                                    </div>
                                </template>
                                <template x-if="!isLoadingFiles && availableFiles.length > 0">
                                    <div>
                                        {{-- Hidden inputs: only render for selected files --}}
                                        <template x-for="(file, idx) in selectedFilesForPromotion" :key="file.id">
                                            <div>
                                                <input type="hidden" :name="'selected_files[' + idx + '][id]'" :value="file.id">
                                                <input type="hidden" :name="'selected_files[' + idx + '][type]'" :value="file.type">
                                            </div>
                                        </template>
                                        <ul class="divide-y divide-gray-100">
                                            <template x-for="file in availableFiles" :key="file.id">
                                                <li class="px-4 py-3 hover:bg-gray-50 cursor-pointer"
                                                    @click="toggleFileSelection(file)">
                                                    <label class="flex items-center cursor-pointer">
                                                        {{-- Checkbox is visual-only, no name binding --}}
                                                        <input type="checkbox" :checked="isFileSelected(file)"
                                                            class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300 rounded"
                                                            @click.prevent="toggleFileSelection(file)">
                                                        <div class="ml-3 flex-1 min-w-0">
                                                            <p class="text-sm font-medium text-gray-900 truncate"
                                                                x-text="file.name"></p>
                                                            <p class="text-xs text-gray-500"
                                                                x-text="file.source + ' &bull; ' + (file.size / 1024).toFixed(0) + ' KB'">
                                                            </p>
                                                        </div>
                                                    </label>
                                                </li>
                                            </template>
                                        </ul>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- Notes (Optional) --}}
                        <div class="mt-4">
                            <label for="skip-review-notes" class="block text-sm font-medium text-gray-700">{{ $isId ? 'Catatan (Opsional)' : 'Notes (Optional)' }}</label>
                            <textarea id="skip-review-notes" name="notes" rows="2" x-model="skipReviewNotes"
                                placeholder="{{ $isId ? 'Alasan melewatkan ulasan...' : 'Reason for skipping review...' }}"
                                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm"></textarea>
                        </div>

                        <div class="mt-5 sm:grid sm:grid-cols-2 sm:gap-3 sm:grid-flow-row-dense">
                            <button type="submit"
                                class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-4 py-2.5 bg-emerald-600 text-base font-medium text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 sm:col-start-2 sm:text-sm">
                                <i class="fa-solid fa-check mr-2"></i> {{ $isId ? 'Terima & Lewati Ulasan' : 'Accept & Skip Review' }}
                            </button>
                            <button type="button" @click="skipReviewModalOpen = false"
                                class="mt-3 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-4 py-2.5 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:col-start-1 sm:text-sm">
                                {{ $isId ? 'Batal' : 'Cancel' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ==================== ACCEPT SUBMISSION MODAL ==================== --}}
        <div x-show="acceptModalOpen" x-cloak class="fixed z-50 inset-0 overflow-y-auto"
            aria-labelledby="accept-modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="acceptModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity"
                    @click="acceptModalOpen = false"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="acceptModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative z-50 inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-5xl sm:w-full">

                    <!-- Form -->
                    <form
                        action="{{ route('journal.workflow.record-decision', ['journal' => $journal->slug, 'submission' => $submission->slug]) }}"
                        method="POST">
                        @csrf
                        <input type="hidden" name="decision" value="accept">

                        <!-- Modal Header -->
                        <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-emerald-50 to-green-50">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-semibold text-gray-900" id="accept-modal-title">
                                    {{ $isId ? 'Terima Naskah' : 'Accept Submission' }}
                                </h3>
                                <button type="button" @click="acceptModalOpen = false"
                                    class="text-gray-400 hover:text-gray-600">
                                    <i class="fa-solid fa-times text-lg"></i>
                                </button>
                            </div>
                        </div>

                        <div class="px-6 py-5 space-y-6 max-h-[70vh] overflow-y-auto">
                            <!-- Send Email Options -->
                            <div class="space-y-3">
                                <h4 class="text-sm font-semibold text-gray-900">{{ $isId ? 'Kirim Notifikasi Email' : 'Send Email Notification' }}</h4>
                                <div class="space-y-2">
                                    <label
                                        class="flex items-center space-x-3 p-3 border rounded-lg hover:bg-gray-50 cursor-pointer"
                                        :class="{ 'bg-emerald-50 border-emerald-500': acceptSendEmail }">
                                        <input type="radio" name="send_email" value="1"
                                            x-model="acceptSendEmail" :value="true"
                                            class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300">
                                        <div class="flex-1">
                                            <span class="block text-sm font-medium text-gray-900">{{ $isId ? 'Kirim email ke penulis' : 'Send email to author' }}</span>
                                            <span
                                                class="block text-xs text-gray-500">{{ $submission->authors->first()->name ?? 'Author' }}</span>
                                        </div>
                                    </label>
                                    <label
                                        class="flex items-center space-x-3 p-3 border rounded-lg hover:bg-gray-50 cursor-pointer"
                                        :class="{ 'bg-emerald-50 border-emerald-500': !acceptSendEmail }">
                                        <input type="radio" name="send_email" value="0"
                                            x-model="acceptSendEmail" :value="false"
                                            class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300">
                                        <div class="flex-1">
                                            <span class="block text-sm font-medium text-gray-900">{{ $isId ? 'Jangan kirim email' : 'Do not send email' }}</span>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <!-- Email Content -->
                            <div x-show="acceptSendEmail" class="space-y-2">
                                <label class="block text-sm font-medium text-gray-700">{{ $isId ? 'Isi Email' : 'Email Content' }}</label>
                                <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
                                    <textarea name="email_body" id="accept-email-editor" rows="6" x-model="acceptEmailBody" class="hidden"></textarea>
                                </div>
                            </div>

                            <!-- Files Selection -->
                            <div class="space-y-3">
                                <h4 class="text-sm font-medium text-gray-900">{{ $isId ? 'Pilih File Revisi untuk Dilanjutkan ke Penyuntingan' : 'Select Revised Files to move to Copyediting' }}</h4>
                                <p class="text-xs text-gray-500">{{ $isId ? 'Pilih file dari revisi penulis dan lampiran reviewer untuk dilanjutkan ke tahap berikutnya.' : 'Choose files from author revisions and reviewer attachments to promote to the next stage.' }}</p>

                                <div class="border rounded-md overflow-hidden bg-white">
                                    <div x-show="acceptIsLoading" class="p-4 text-center text-gray-500">
                                        <i class="fa-solid fa-spinner fa-spin mr-2"></i> {{ $isId ? 'Memuat file...' : 'Loading files...' }}
                                    </div>

                                    <ul x-show="!acceptIsLoading"
                                        class="divide-y divide-gray-200 max-h-48 overflow-y-auto">
                                        <template x-for="file in acceptFiles" :key="file.id">
                                            <li class="px-4 py-3 flex items-center hover:bg-gray-50 cursor-pointer"
                                                @click="toggleAcceptFile(file.id)">
                                                <input type="checkbox" name="selected_files[]"
                                                    :value="file.id"
                                                    :checked="acceptSelectedFiles.includes(file.id)"
                                                    class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300 rounded">
                                                <div class="ml-3">
                                                    <p class="text-sm font-medium text-gray-900" x-text="file.name">
                                                    </p>
                                                    <p class="text-xs text-gray-500">
                                                        <span x-text="file.source"></span> | <span
                                                            x-text="file.created_at"></span>
                                                    </p>
                                                </div>
                                            </li>
                                        </template>
                                        <li x-show="acceptFiles.length === 0"
                                            class="px-4 py-4 text-sm text-yellow-700 bg-yellow-50 rounded-b-md border-t border-yellow-200 italic text-center">
                                            {{ $isId ? 'Tidak ada file revisi yang ditemukan. Harap pastikan penulis telah mengunggah revisi sebelum melanjutkan.' : 'No revised files found. Please ensure the author has uploaded a revision before promoting.' }}
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex justify-end gap-3">
                            <button type="button" @click="acceptModalOpen = false"
                                class="px-4 py-2 bg-white border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">{{ $isId ? 'Batal' : 'Cancel' }}</button>
                            <button type="submit"
                                class="px-4 py-2 bg-emerald-600 border border-transparent rounded-md text-sm font-medium text-white hover:bg-emerald-700">
                                {{ $isId ? 'Simpan Keputusan' : 'Record Decision' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ==================== DECLINE SUBMISSION MODAL ==================== --}}
        <div x-show="declineModalOpen" x-cloak class="fixed z-50 inset-0 overflow-y-auto"
            aria-labelledby="decline-modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="declineModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity"
                    @click="declineModalOpen = false"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="declineModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative z-50 inline-block align-bottom bg-white rounded-xl px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">

                    <div class="sm:flex sm:items-start">
                        <div
                            class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                            <i class="fa-solid fa-ban text-red-600"></i>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left flex-1">
                            <h3 class="text-lg leading-6 font-semibold text-gray-900" id="decline-modal-title">
                                {{ $isId ? 'Tolak Naskah' : 'Decline Submission' }}
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                {{ $isId ? 'Tindakan ini akan menolak naskah. Harap berikan alasan penolakan.' : 'This will reject the submission. Please provide a reason for declining.' }}
                            </p>
                        </div>
                    </div>

                    <form
                        action="{{ route('journal.workflow.decline', ['journal' => $journal->slug, 'submission' => $submission->slug]) }}"
                        method="POST" class="mt-5">
                        @csrf

                        {{-- Reason Textarea --}}
                        <div>
                            <label for="decline-reason" class="block text-sm font-medium text-gray-700">
                                {{ $isId ? 'Alasan Penolakan' : 'Reason for Declining' }} <span class="text-red-500">*</span>
                            </label>
                            <textarea id="decline-reason" name="reason" rows="4" required minlength="10" x-model="declineReason"
                                placeholder="{{ $isId ? 'Harap jelaskan mengapa naskah ini ditolak. Alasan ini akan dicatat untuk referensi mendatang.' : 'Please explain why this submission is being declined. This will be logged for future reference.' }}"
                                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:ring-red-500 focus:border-red-500 sm:text-sm"></textarea>
                            <p class="mt-1 text-xs text-gray-500">{{ $isId ? 'Minimal 10 karakter diperlukan.' : 'Minimum 10 characters required.' }}</p>
                        </div>

                        {{-- Notify Author Checkbox --}}
                        <div class="mt-4 flex items-start">
                            <div class="flex items-center h-5">
                                <input id="notify-author" name="notify_author" type="checkbox"
                                    x-model="notifyAuthor"
                                    class="h-4 w-4 text-red-600 focus:ring-red-500 border-gray-300 rounded">
                            </div>
                            <div class="ml-3 text-sm">
                                <label for="notify-author" class="font-medium text-gray-700">{{ $isId ? 'Beri Tahu Penulis' : 'Notify the Author' }}</label>
                                <p class="text-gray-500">{{ $isId ? 'Kirim notifikasi email ke penulis tentang keputusan ini.' : 'Send an email notification to the author about this decision.' }}
                                </p>
                            </div>
                        </div>

                        <div class="mt-5 sm:grid sm:grid-cols-2 sm:gap-3 sm:grid-flow-row-dense">
                            <button type="submit" :disabled="declineReason.length < 10"
                                class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-4 py-2.5 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 disabled:opacity-50 disabled:cursor-not-allowed sm:col-start-2 sm:text-sm">
                                <i class="fa-solid fa-ban mr-2"></i> {{ $isId ? 'Tolak Naskah' : 'Decline Submission' }}
                            </button>
                            <button type="button" @click="declineModalOpen = false"
                                class="mt-3 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-4 py-2.5 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:col-start-1 sm:text-sm">
                                {{ $isId ? 'Batal' : 'Cancel' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ==================== REQUEST REVISIONS MODAL (OJS 3.3 Style) ==================== --}}
        <div x-show="revisionModalOpen" x-cloak class="fixed z-50 inset-0 overflow-y-auto"
            aria-labelledby="revision-modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="revisionModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity"
                    @click="resetRevisionModal()"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="revisionModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative z-50 inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-3xl sm:w-full">

                    {{-- Modal Header --}}
                    <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-amber-50 to-yellow-50">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div
                                    class="flex-shrink-0 flex items-center justify-center h-10 w-10 rounded-full bg-yellow-100">
                                    <i class="fa-solid fa-pen-to-square text-yellow-600"></i>
                                </div>
                                <div class="ml-4">
                                    <h3 class="text-lg font-semibold text-gray-900" id="revision-modal-title">
                                        {{ $isId ? 'Minta Revisi' : 'Request Revisions' }}
                                    </h3>
                                    <p class="text-sm text-gray-500">{{ $isId ? 'Konfigurasikan permintaan revisi untuk penulis' : 'Configure revision request for the author' }}</p>
                                </div>
                            </div>
                            <button type="button" @click="resetRevisionModal()"
                                class="text-gray-400 hover:text-gray-600 transition-colors">
                                <i class="fa-solid fa-times text-lg"></i>
                            </button>
                        </div>
                    </div>

                    {{-- Modal Body --}}
                    <form
                        action="{{ route('journal.workflow.request-revisions', ['journal' => $journal->slug, 'submission' => $submission->slug]) }}"
                        method="POST" @submit="revisionIsSubmitting = true">
                        @csrf

                        <div class="px-6 py-5 space-y-6 max-h-[70vh] overflow-y-auto">

                            {{-- Section A: New Review Round --}}
                            <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                                <h4 class="text-sm font-semibold text-gray-900 mb-3">
                                    <i class="fa-solid fa-rotate text-indigo-500 mr-2"></i>
                                    {{ $isId ? 'Wajibkan Ronde Ulasan Baru' : 'Require New Review Round' }}
                                </h4>
                                <div class="space-y-3">
                                    <label
                                        class="flex items-start gap-3 cursor-pointer p-3 rounded-lg border border-gray-200 bg-white hover:border-indigo-300 transition-colors"
                                        :class="{ 'border-indigo-500 ring-2 ring-indigo-100': !revisionNewRound }">
                                        <input type="radio" name="new_review_round" value="0"
                                            x-model="revisionNewRound" :value="false"
                                            class="mt-0.5 h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300">
                                        <div>
                                            <span class="text-sm font-medium text-gray-900">{{ $isId ? 'Tanpa ronde ulasan baru' : 'No new review round' }}</span>
                                            <p class="text-xs text-gray-500 mt-0.5">{{ $isId ? 'Revisi tidak akan melalui ronde ulasan mitra bestari baru.' : 'Revisions will not be subject to a new round of peer reviews.' }}</p>
                                        </div>
                                    </label>
                                    <label
                                        class="flex items-start gap-3 cursor-pointer p-3 rounded-lg border border-gray-200 bg-white hover:border-indigo-300 transition-colors"
                                        :class="{ 'border-indigo-500 ring-2 ring-indigo-100': revisionNewRound }">
                                        <input type="radio" name="new_review_round" value="1"
                                            x-model="revisionNewRound" :value="true"
                                            class="mt-0.5 h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300">
                                        <div>
                                            <span class="text-sm font-medium text-gray-900">{{ $isId ? 'Wajibkan ronde ulasan baru' : 'Require new review round' }}</span>
                                            <p class="text-xs text-gray-500 mt-0.5">{{ $isId ? 'Revisi akan melalui ronde ulasan mitra bestari baru.' : 'Revisions will be subject to a new round of peer reviews.' }}</p>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            {{-- Section B: Send Email --}}
                            <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                                <h4 class="text-sm font-semibold text-gray-900 mb-3">
                                    <i class="fa-solid fa-envelope text-blue-500 mr-2"></i>
                                    {{ $isId ? 'Kirim Email' : 'Send Email' }}
                                </h4>
                                <div class="space-y-3">
                                    <label
                                        class="flex items-start gap-3 cursor-pointer p-3 rounded-lg border border-gray-200 bg-white hover:border-blue-300 transition-colors"
                                        :class="{ 'border-blue-500 ring-2 ring-blue-100': revisionSendEmail }">
                                        <input type="radio" name="send_email" value="1"
                                            x-model="revisionSendEmail" :value="true"
                                            class="mt-0.5 h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300">
                                        <div>
                                            <span class="text-sm font-medium text-gray-900">{{ $isId ? 'Kirim notifikasi email' : 'Send email notification' }}</span>
                                            <p class="text-xs text-gray-500 mt-0.5">
                                                {{ $isId ? 'Beri tahu penulis:' : 'Notify author(s):' }} <span
                                                    class="font-medium text-gray-700">{{ $submission->authors->first()?->name ?? ($isId ? 'Penulis' : 'Author') }}</span>
                                            </p>
                                        </div>
                                    </label>
                                    <label
                                        class="flex items-start gap-3 cursor-pointer p-3 rounded-lg border border-gray-200 bg-white hover:border-blue-300 transition-colors"
                                        :class="{ 'border-blue-500 ring-2 ring-blue-100': !revisionSendEmail }">
                                        <input type="radio" name="send_email" value="0"
                                            x-model="revisionSendEmail" :value="false"
                                            class="mt-0.5 h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300">
                                        <div>
                                            <span class="text-sm font-medium text-gray-900">{{ $isId ? 'Jangan kirim email' : 'Do not send email' }}</span>
                                            <p class="text-xs text-gray-500 mt-0.5">{{ $isId ? 'Tidak ada notifikasi email yang akan dikirim.' : 'No email notification will be sent.' }}</p>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            {{-- Section C: Email Content --}}
                            <div x-show="revisionSendEmail" x-transition
                                class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                                <h4 class="text-sm font-semibold text-gray-900 mb-3">
                                    <i class="fa-solid fa-file-lines text-teal-500 mr-2"></i>
                                    {{ $isId ? 'Isi Email' : 'Email Content' }}
                                </h4>
                                <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
                                    <textarea name="email_body" id="revision-email-editor" x-model="revisionEmailBody" class="hidden"></textarea>
                                </div>
                                <p class="text-xs text-gray-500 mt-2">
                                    <i class="fa-solid fa-info-circle mr-1"></i>
                                    {{ $isId ? 'Sertakan umpan balik reviewer dan persyaratan revisi spesifik.' : 'Include reviewer feedback and specific revision requirements.' }}
                                </p>
                            </div>

                            {{-- Section D: Review Attachments --}}
                            <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                                <div class="flex items-center justify-between mb-3">
                                    <h4 class="text-sm font-semibold text-gray-900">
                                        <i class="fa-solid fa-paperclip text-purple-500 mr-2"></i>
                                        {{ $isId ? 'Lampiran Ulasan' : 'Review Attachments' }}
                                    </h4>
                                    <label
                                        class="inline-flex items-center text-xs font-medium text-indigo-600 hover:text-indigo-800 cursor-pointer transition-colors">
                                        <i class="fa-solid fa-upload mr-1"></i>
                                        {{ $isId ? 'Unggah File' : 'Upload File' }}
                                        <input type="file" class="sr-only"
                                            @change="uploadRevisionFile($event)">
                                    </label>
                                </div>
                                <p class="text-xs text-gray-500 mb-3">{{ $isId ? 'Pilih file untuk dibagikan ke penulis.' : 'Select files to share with the author(s).' }}
                                </p>

                                {{-- Hidden inputs for selected files --}}
                                <template x-for="(fileId, index) in revisionSelectedFiles" :key="fileId">
                                    <input type="hidden" :name="'selected_files[' + index + ']'"
                                        :value="fileId">
                                </template>

                                {{-- File List --}}
                                <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
                                    <template x-if="revisionIsLoadingFiles">
                                        <div class="px-4 py-6 text-center">
                                            <i class="fa-solid fa-spinner fa-spin text-gray-400 text-lg"></i>
                                            <p class="text-sm text-gray-500 mt-2">{{ $isId ? 'Memuat file...' : 'Loading files...' }}</p>
                                        </div>
                                    </template>

                                    <template
                                        x-if="!revisionIsLoadingFiles && revisionAttachments.length === 0 && revisionUploadedFiles.length === 0">
                                        <div class="px-4 py-6 text-center">
                                            <i class="fa-solid fa-folder-open text-gray-300 text-2xl"></i>
                                            <p class="text-sm text-gray-500 mt-2">{{ $isId ? 'Tidak ada lampiran reviewer yang tersedia.' : 'No reviewer attachments available.' }}
                                            </p>
                                        </div>
                                    </template>

                                    <template
                                        x-if="!revisionIsLoadingFiles && (revisionAttachments.length > 0 || revisionUploadedFiles.length > 0)">
                                        <ul class="divide-y divide-gray-100 max-h-48 overflow-y-auto">
                                            {{-- Existing Reviewer Files --}}
                                            <template x-for="file in revisionAttachments" :key="file.id">
                                                <li class="px-4 py-3 hover:bg-gray-50 cursor-pointer"
                                                    @click="toggleRevisionFile(file.id)">
                                                    <label class="flex items-center cursor-pointer">
                                                        <input type="checkbox"
                                                            :checked="isRevisionFileSelected(file.id)"
                                                            class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                                                        <div class="ml-3 flex-1 min-w-0">
                                                            <p class="text-sm font-medium text-gray-900 truncate"
                                                                x-text="file.name"></p>
                                                            <p class="text-xs text-gray-500">
                                                                <span
                                                                    class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium bg-purple-100 text-purple-700 mr-1">
                                                                    <i class="fa-solid fa-user-check mr-1"></i>
                                                                    <span x-text="file.uploader"></span>
                                                                </span>
                                                                <span x-text="file.uploaded_at"></span>
                                                            </p>
                                                        </div>
                                                    </label>
                                                </li>
                                            </template>

                                            {{-- Newly Uploaded Files --}}
                                            <template x-for="file in revisionUploadedFiles" :key="file.id">
                                                <li class="px-4 py-3 bg-green-50 border-l-4 border-green-400">
                                                    <label class="flex items-center">
                                                        <input type="checkbox" checked disabled
                                                            class="h-4 w-4 text-green-600 border-gray-300 rounded cursor-not-allowed">
                                                        <div class="ml-3 flex-1 min-w-0">
                                                            <p class="text-sm font-medium text-gray-900 truncate"
                                                                x-text="file.name"></p>
                                                            <p class="text-xs text-green-600">
                                                                <i class="fa-solid fa-check-circle mr-1"></i>
                                                                {{ $isId ? 'Baru diunggah' : 'Just uploaded' }}
                                                            </p>
                                                        </div>
                                                    </label>
                                                </li>
                                            </template>
                                        </ul>
                                    </template>
                                </div>

                                <div class="mt-2 flex items-center justify-between text-xs text-gray-500">
                                    <span>
                                        <span x-text="revisionSelectedFiles.length"></span> {{ $isId ? 'file terpilih' : 'file(s) selected' }}
                                    </span>
                                </div>
                            </div>

                        </div>

                        {{-- Modal Footer --}}
                        <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex justify-end gap-3">
                            <button type="button" @click="resetRevisionModal()"
                                class="px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                                {{ $isId ? 'Batal' : 'Cancel' }}
                            </button>
                            <button type="submit"
                                :disabled="revisionIsSubmitting || (revisionSendEmail && !revisionEmailBody)"
                                class="inline-flex items-center px-4 py-2.5 bg-yellow-500 text-white text-sm font-medium rounded-lg hover:bg-yellow-600 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                                <i class="fa-solid fa-gavel mr-2"></i>
                                <span
                                    x-text="revisionIsSubmitting ? '{{ $isId ? 'Mengirim...' : 'Submitting...' }}' : '{{ $isId ? 'Catat Keputusan Editorial' : 'Record Editorial Decision' }}'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ==================== DECISION NOTIFICATION MODAL (Author View) ==================== --}}
        <div x-show="showDecisionModal" x-cloak class="fixed z-50 inset-0 overflow-y-auto"
            aria-labelledby="decision-modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="showDecisionModal" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity"
                    @click="showDecisionModal = false; selectedDecision = null"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="showDecisionModal" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative z-50 inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full">

                    {{-- Modal Header --}}
                    <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-indigo-50 to-blue-50">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div
                                    class="flex-shrink-0 flex items-center justify-center h-10 w-10 rounded-full bg-indigo-100">
                                    <i class="fa-solid fa-envelope-open-text text-indigo-600"></i>
                                </div>
                                <div class="ml-4">
                                    <h3 class="text-lg font-semibold text-gray-900" id="decision-modal-title"
                                        x-text="selectedDecision?.type_label || '{{ $isId ? 'Keputusan Editorial' : 'Editorial Decision' }}'"></h3>
                                    <p class="text-sm text-gray-500" x-show="selectedDecision?.made_at"
                                        x-text="selectedDecision?.made_at ? new Date(selectedDecision.made_at).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' }) : ''">
                                    </p>
                                </div>
                            </div>
                            <button type="button" @click="showDecisionModal = false; selectedDecision = null"
                                class="text-gray-400 hover:text-gray-600 transition-colors">
                                <i class="fa-solid fa-times text-lg"></i>
                            </button>
                        </div>
                    </div>

                    {{-- Modal Body --}}
                    <div class="px-6 py-6 max-h-[60vh] overflow-y-auto">
                        {{-- Email Content --}}
                        <div x-show="selectedDecision?.email_body" class="prose prose-sm max-w-none">
                            <div x-html="selectedDecision?.email_body || ''"></div>
                        </div>

                        {{-- No Email Content --}}
                        <div x-show="!selectedDecision?.email_body" class="text-center py-8">
                            <i class="fa-solid fa-envelope-circle-check text-gray-300 text-4xl"></i>
                            <p class="text-gray-500 mt-4">{{ $isId ? 'Tidak ada pesan detail yang disertakan dengan keputusan ini.' : 'No detailed message was included with this decision.' }}</p>
                            <p class="text-sm text-gray-400 mt-1">{{ $isId ? 'Silakan hubungi editor jika Anda membutuhkan informasi lebih lanjut.' : 'Please contact the editor if you need more information.' }}</p>
                        </div>

                        {{-- New Round Notice --}}
                        <div x-show="selectedDecision?.new_review_round" class="mt-6 border-t border-gray-200 pt-4">
                            <div class="flex items-center gap-2 text-amber-600 bg-amber-50 px-4 py-3 rounded-lg">
                                <i class="fa-solid fa-rotate"></i>
                                <span class="text-sm font-medium">{{ $isId ? 'Naskah revisi Anda akan melalui ronde ulasan mitra bestari baru.' : 'Your revised manuscript will undergo a new round of peer review.' }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Modal Footer --}}
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex justify-end">
                        <button type="button" @click="showDecisionModal = false; selectedDecision = null"
                            class="px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                            {{ $isId ? 'Tutup' : 'Close' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ==================== REVISION UPLOAD MODAL (Author View) ==================== --}}
        <div x-show="revisionUploadModalOpen" x-cloak class="fixed z-50 inset-0 overflow-y-auto"
            aria-labelledby="revision-upload-modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="revisionUploadModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity"
                    @click="revisionUploadModalOpen = false"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="revisionUploadModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative z-50 inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">

                    {{-- Modal Header --}}
                    <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-teal-50 to-emerald-50">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div
                                    class="flex-shrink-0 flex items-center justify-center h-10 w-10 rounded-full bg-teal-100">
                                    <i class="fa-solid fa-file-arrow-up text-teal-600"></i>
                                </div>
                                <div class="ml-4">
                                    <h3 class="text-lg font-semibold text-gray-900"
                                        id="revision-upload-modal-title">
                                        {{ $isId ? 'Unggah Naskah Revisi' : 'Upload Revised Manuscript' }}
                                    </h3>
                                    <p class="text-sm text-gray-500">{{ $isId ? 'Kirimkan file revisi Anda' : 'Submit your revised files' }}</p>
                                </div>
                            </div>
                            <button type="button" @click="revisionUploadModalOpen = false"
                                class="text-gray-400 hover:text-gray-600 transition-colors">
                                <i class="fa-solid fa-times text-lg"></i>
                            </button>
                        </div>
                    </div>

                    {{-- Modal Body --}}
                    <form
                        action="{{ route('journal.submissions.files.store', ['journal' => $journal->slug, 'submission' => $submission->slug]) }}"
                        method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="stage" value="revision">
                        <input type="hidden" name="file_type" value="revision">

                        <div class="px-6 py-6 space-y-4">
                            <div
                                class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-teal-400 transition-colors">
                                <input type="file" name="file" id="revisionFileInput" class="sr-only"
                                    accept=".doc,.docx,.pdf,.odt,.rtf" required>
                                <label for="revisionFileInput" class="cursor-pointer">
                                    <i class="fa-solid fa-cloud-arrow-up text-4xl text-gray-400 mb-4 block"></i>
                                    <p class="text-sm font-medium text-gray-700">{{ $isId ? 'Klik untuk mengunggah naskah revisi Anda' : 'Click to upload your revised manuscript' }}</p>
                                    <p class="text-xs text-gray-500 mt-1">DOC, DOCX, PDF, ODT ({{ $isId ? 'Maks' : 'Max' }} 10MB)</p>
                                </label>
                            </div>

                            {{-- File Selected Preview --}}
                            <div id="revisionFilePreview" class="hidden bg-teal-50 rounded-lg p-4">
                                <div class="flex items-center gap-3">
                                    <i class="fa-solid fa-file-check text-teal-600 text-xl"></i>
                                    <div>
                                        <p class="text-sm font-medium text-gray-900" id="revisionFileName"></p>
                                        <p class="text-xs text-gray-500" id="revisionFileSize"></p>
                                    </div>
                                </div>
                            </div>

                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                                <p class="text-xs text-blue-700">
                                    <i class="fa-solid fa-info-circle mr-1"></i>
                                    {{ $isId ? 'Pastikan naskah revisi Anda sudah menanggapi semua komentar reviewer sebelum mengunggah.' : 'Please ensure your revised manuscript addresses all reviewer comments before uploading.' }}
                                </p>
                            </div>
                        </div>

                        {{-- Modal Footer --}}
                        <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex justify-end gap-3">
                            <button type="button" @click="revisionUploadModalOpen = false"
                                class="px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                                {{ $isId ? 'Batal' : 'Cancel' }}
                            </button>
                            <button type="submit"
                                class="inline-flex items-center px-4 py-2.5 bg-teal-600 text-white text-sm font-medium rounded-lg hover:bg-teal-700 transition-colors">
                                <i class="fa-solid fa-upload mr-2"></i> {{ $isId ? 'Unggah Revisi' : 'Upload Revision' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
            // Preview selected file for revision upload
            document.getElementById('revisionFileInput')?.addEventListener('change', function(e) {
                const file = e.target.files[0];
                const preview = document.getElementById('revisionFilePreview');
                const fileName = document.getElementById('revisionFileName');
                const fileSize = document.getElementById('revisionFileSize');

                if (file) {
                    preview.classList.remove('hidden');
                    fileName.textContent = file.name;
                    fileSize.textContent = (file.size / 1024 / 1024).toFixed(2) + ' MB';
                } else {
                    preview.classList.add('hidden');
                }
            });
        </script>

        {{-- ==================== NEW REVIEW ROUND MODAL (Editor View) ==================== --}}
        <div x-show="newRoundModalOpen" x-cloak class="fixed z-50 inset-0 overflow-y-auto"
            aria-labelledby="new-round-modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="newRoundModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity"
                    @click="resetNewRoundModal()"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="newRoundModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative z-50 inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">

                    {{-- Modal Header --}}
                    <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-indigo-50 to-purple-50">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div
                                    class="flex-shrink-0 flex items-center justify-center h-10 w-10 rounded-full bg-indigo-100">
                                    <i class="fa-solid fa-rotate text-indigo-600"></i>
                                </div>
                                <div class="ml-4">
                                    <h3 class="text-lg font-semibold text-gray-900" id="new-round-modal-title">
                                        {{ $isId ? 'Buat Ronde Ulasan Baru' : 'Create New Review Round' }}
                                    </h3>
                                    <p class="text-sm text-gray-500">{{ $isId ? 'Ronde' : 'Round' }}
                                        {{ ($submission->currentReviewRound()?->round ?? 0) + 1 }}
                                    </p>
                                </div>
                            </div>
                            <button type="button" @click="resetNewRoundModal()"
                                class="text-gray-400 hover:text-gray-600 transition-colors">
                                <i class="fa-solid fa-times text-lg"></i>
                            </button>
                        </div>
                    </div>

                    {{-- Modal Body --}}
                    <form method="POST" enctype="multipart/form-data"
                        action="{{ route('journal.workflow.create-new-round', ['journal' => $journal->slug, 'submission' => $submission->slug]) }}"
                        @submit="newRoundIsSubmitting = true">
                        @csrf
                        <div class="px-6 py-6 space-y-4">
                            <p class="text-sm text-gray-600">
                                {{ $isId ? 'Anda akan membuat ronde ulasan baru untuk naskah ini. Pilih file ulasan/revisi eksisting atau unggah file baru untuk dikirim ke reviewer.' : 'You are about to create a new review round for this submission. Select existing review/revision files or upload a new file to send to reviewers.' }}
                            </p>

                            {{-- File Selection --}}
                            <div class="space-y-2">
                                <label class="block text-sm font-medium text-gray-700">
                                    {{ $isId ? 'Pilih File Eksisting untuk Ulasan' : 'Select Existing Files for Review' }}
                                </label>

                                {{-- Loading State --}}
                                <div x-show="newRoundIsLoading" class="flex items-center justify-center py-8">
                                    <i class="fa-solid fa-spinner fa-spin text-indigo-500 text-2xl"></i>
                                    <span class="ml-3 text-sm text-gray-500">{{ $isId ? 'Memuat file ulasan...' : 'Loading review files...' }}</span>
                                </div>

                                {{-- File List --}}
                                <div x-show="!newRoundIsLoading"
                                    class="border border-gray-200 rounded-lg divide-y divide-gray-100 max-h-56 overflow-y-auto">
                                    <template x-if="newRoundFiles.length === 0">
                                        <div class="text-center py-6 px-4">
                                            <i class="fa-solid fa-folder-open text-gray-300 text-2xl"></i>
                                            <p class="text-sm text-gray-500 mt-2">{{ $isId ? 'Tidak ada file eksisting yang ditemukan.' : 'No existing files found.' }}</p>
                                        </div>
                                    </template>
                                    <template x-for="file in newRoundFiles" :key="file.id">
                                        <label class="flex items-center px-4 py-3 hover:bg-gray-50 cursor-pointer">
                                            <input type="checkbox" name="selected_files[]" :value="file.id"
                                                :checked="isNewRoundFileSelected(file.id)"
                                                @change="toggleNewRoundFile(file.id)"
                                                class="h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                                            <div class="ml-3 flex-1 min-w-0">
                                                <div class="flex items-center justify-between">
                                                    <p class="text-sm font-medium text-gray-900 truncate"
                                                        x-text="file.name"></p>
                                                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-100"
                                                        x-text="file.type_label"></span>
                                                </div>
                                                <p class="text-xs text-gray-500 mt-0.5">
                                                    <span x-text="file.uploader"></span> •
                                                    <span x-text="file.uploaded_at"></span>
                                                </p>
                                            </div>
                                        </label>
                                    </template>
                                </div>

                                <p class="text-xs text-gray-500 flex items-center gap-1.5 mt-2">
                                    <i class="fa-solid fa-info-circle text-gray-400"></i>
                                    <span x-text="newRoundSelectedFiles.length"></span> {{ $isId ? 'file terpilih untuk dipromosikan' : 'file(s) selected for promotion' }}
                                </p>
                            </div>

                            {{-- Optional File Upload Section --}}
                            <div class="space-y-2 pt-2 border-t border-gray-100">
                                <label class="block text-sm font-medium text-gray-700">
                                    {{ $isId ? 'Unggah File Baru (Opsional)' : 'Upload New File (Optional)' }}
                                </label>
                                <div class="flex items-center gap-3">
                                    <input type="file" name="new_file" @change="newRoundHasUploadedFile = $event.target.files.length > 0"
                                        class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer border border-gray-200 rounded-lg">
                                </div>
                                <p class="text-xs text-gray-400">
                                    {{ $isId ? 'Format yang didukung: PDF, DOC, DOCX (Maks. 30MB)' : 'Supported formats: PDF, DOC, DOCX (Max 30MB)' }}
                                </p>
                            </div>

                            {{-- Info Box --}}
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                                <p class="text-xs text-blue-700">
                                    <i class="fa-solid fa-lightbulb mr-1"></i>
                                    {{ $isId ? 'File yang dipilih dan/atau diunggah akan dijadikan file ulasan untuk ronde baru. Anda kemudian dapat menugaskan reviewer baru.' : 'Selected and/or uploaded files will be set as review files for the new round. You can then assign new reviewers.' }}
                                </p>
                            </div>
                        </div>

                        {{-- Modal Footer --}}
                        <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex justify-end gap-3">
                            <button type="button" @click="resetNewRoundModal()"
                                class="px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                                {{ $isId ? 'Batal' : 'Cancel' }}
                            </button>
                            <button type="submit"
                                :disabled="newRoundIsSubmitting || (newRoundSelectedFiles.length === 0 && !newRoundHasUploadedFile)"
                                :class="(newRoundIsSubmitting || (newRoundSelectedFiles.length === 0 && !newRoundHasUploadedFile)) ?
                                'opacity-50 cursor-not-allowed' : 'hover:bg-indigo-700'"
                                class="flex items-center px-4 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-lg transition-colors">
                                <i class="fa-solid fa-rotate mr-2"
                                    :class="newRoundIsSubmitting ? 'fa-spin' : ''"></i>
                                <span
                                    x-text="newRoundIsSubmitting ? '{{ $isId ? 'Membuat...' : 'Creating...' }}' : '{{ $isId ? 'Buat Ronde Ulasan Baru' : 'Create New Review Round' }}'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ==================== ACTIVITY LOG MODAL ==================== --}}
        <div x-show="showActivityLog" x-cloak class="fixed z-50 inset-0 overflow-y-auto"
            aria-labelledby="activity-log-modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="showActivityLog" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0" @click="showActivityLog = false"
                    class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity" aria-hidden="true"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="showActivityLog" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative z-50 inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-3xl sm:w-full">

                    {{-- Modal Header --}}
                    <div class="bg-indigo-600 px-6 py-5">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div
                                    class="flex-shrink-0 h-10 w-10 rounded-lg bg-indigo-500 flex items-center justify-center">
                                    <i class="fa-solid fa-clock-rotate-left text-white text-lg"></i>
                                </div>
                                <h3 class="ml-3 text-xl font-bold text-white" id="activity-log-modal-title">
                                    {{ $isId ? 'Log Aktivitas Naskah' : 'Submission Activity Log' }}
                                </h3>
                            </div>
                            <button @click="showActivityLog = false" type="button"
                                class="bg-indigo-500 hover:bg-indigo-700 rounded-lg p-2 text-white transition-colors focus:outline-none focus:ring-2 focus:ring-white">
                                <i class="fa-solid fa-times text-lg"></i>
                            </button>
                        </div>
                        <p class="mt-2 text-sm text-indigo-50">
                            {{ $isId ? 'Linimasa lengkap aksi dan peristiwa untuk' : 'Complete timeline of actions and events for' }} <span
                                class="font-semibold text-white">{{ $submission->submission_code }}</span>
                        </p>
                    </div>

                    {{-- Modal Body --}}
                    <div class="bg-white px-6 py-6 max-h-[calc(100vh-16rem)] overflow-y-auto">
                        @php
                            $allLogs = $submission->getTimelineLogs();
                        @endphp

                        @if ($allLogs->count() > 0)
                            {{-- Timeline Layout --}}
                            <div class="flow-root">
                                <ul role="list" class="-mb-8">
                                    @foreach ($allLogs as $log)
                                        @php
                                            $isLast = $loop->last;
                                            $colorMap = [
                                                'indigo' => [
                                                    'bg' => 'bg-indigo-500',
                                                    'text' => 'text-indigo-700',
                                                    'ring' => 'ring-indigo-100',
                                                ],
                                                'purple' => [
                                                    'bg' => 'bg-purple-500',
                                                    'text' => 'text-purple-700',
                                                    'ring' => 'ring-purple-100',
                                                ],
                                                'blue' => [
                                                    'bg' => 'bg-blue-500',
                                                    'text' => 'text-blue-700',
                                                    'ring' => 'ring-blue-100',
                                                ],
                                                'emerald' => [
                                                    'bg' => 'bg-emerald-500',
                                                    'text' => 'text-emerald-700',
                                                    'ring' => 'ring-emerald-100',
                                                ],
                                                'amber' => [
                                                    'bg' => 'bg-amber-500',
                                                    'text' => 'text-amber-700',
                                                    'ring' => 'ring-amber-100',
                                                ],
                                                'green' => [
                                                    'bg' => 'bg-green-500',
                                                    'text' => 'text-green-700',
                                                    'ring' => 'ring-green-100',
                                                ],
                                                'red' => [
                                                    'bg' => 'bg-red-500',
                                                    'text' => 'text-red-700',
                                                    'ring' => 'ring-red-100',
                                                ],
                                                'gray' => [
                                                    'bg' => 'bg-gray-400',
                                                    'text' => 'text-gray-700',
                                                    'ring' => 'ring-gray-100',
                                                ],
                                            ];
                                            $colors = $colorMap[$log->color] ?? $colorMap['gray'];
                                        @endphp
                                        <li x-data="{ showEmail: false }">
                                            <div class="relative pb-8">
                                                @if (!$isLast)
                                                    <span
                                                        class="absolute left-5 top-5 -ml-px h-full w-0.5 bg-gray-200"
                                                        aria-hidden="true"></span>
                                                @endif

                                                <div class="relative flex items-start space-x-3">
                                                    {{-- Icon --}}
                                                    <div class="relative">
                                                        <span
                                                            class="h-10 w-10 rounded-full {{ $colors['bg'] }} flex items-center justify-center ring-8 ring-white shadow-sm">
                                                            <i
                                                                class="fa-solid {{ $log->icon }} text-white text-sm"></i>
                                                        </span>
                                                    </div>

                                                    {{-- Content --}}
                                                    <div class="min-w-0 flex-1">
                                                        <div class="text-sm">
                                                            <p class="font-semibold text-gray-900 mb-1">
                                                                {{ $log->title }}
                                                            </p>
                                                            <p class="text-gray-600 leading-relaxed">
                                                                {{ $log->description }}
                                                            </p>
                                                        </div>

                                                        <div
                                                            class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-500">
                                                            <div class="flex items-center">
                                                                <i
                                                                    class="fa-solid fa-calendar mr-1.5 text-gray-400"></i>
                                                                <time
                                                                    datetime="{{ $log->created_at->toIso8601String() }}">
                                                                    {{ $log->created_at->format('M d, Y') }}
                                                                </time>
                                                            </div>
                                                            <div class="flex items-center">
                                                                <i class="fa-solid fa-clock mr-1.5 text-gray-400"></i>
                                                                {{ $log->created_at->format('H:i') }}
                                                            </div>
                                                            @if ($log->user)
                                                                <div class="flex items-center">
                                                                    <i
                                                                        class="fa-solid fa-user mr-1.5 text-gray-400"></i>
                                                                    <span
                                                                        class="font-medium text-gray-700">{{ $log->user->name }}</span>
                                                                    <span
                                                                        class="ml-1.5 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-700">
                                                                        {{ $log->user->primary_role_label }}
                                                                    </span>
                                                                </div>
                                                            @endif
                                                        </div>

                                                        {{-- Email Preview Toggle --}}
                                                        @if ($log->email_body)
                                                            <div class="mt-3">
                                                                <button @click="showEmail = !showEmail" class="inline-flex items-center px-2.5 py-1.5 border border-gray-300 shadow-sm text-xs font-medium rounded text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors">
                                                                    <i class="fa-solid fa-envelope mr-1.5 text-gray-500"></i>
                                                                    <span x-text="showEmail ? '{{ $isId ? 'Sembunyikan Email' : 'Hide Email' }}' : '{{ $isId ? 'Lihat Email' : 'View Email' }}'"></span>
                                                                </button>
                                                                <div x-show="showEmail" x-collapse class="mt-3 bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden text-sm">
                                                                    <div class="bg-gray-50 px-4 py-3 border-b border-gray-200 flex flex-col gap-1">
                                                                        <div class="text-xs text-gray-500 uppercase tracking-wider font-semibold">{{ $isId ? 'Subjek' : 'Subject' }}</div>
                                                                        <div class="font-medium text-gray-900">{{ $log->email_subject ?? ($isId ? 'Tanpa Subjek' : 'No Subject') }}</div>
                                                                    </div>
                                                                    <div class="p-4 prose prose-sm max-w-none text-gray-700">
                                                                        {!! clean($log->email_body) !!}
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endif

                                                        @if ($log->files && $log->files->count() > 0)
                                                            <div class="mt-3 flex flex-col gap-2">
                                                                @foreach ($log->files as $file)
                                                                    @php
                                                                        $fileUrl = isset($file->metadata['copied_from_discussion'])
                                                                            ? route('journal.discussion.file.download', ['journal' => $journal->slug, 'file' => $file->metadata['copied_from_discussion']])
                                                                            : route('files.download', $file);
                                                                    @endphp
                                                                    <a href="{{ $fileUrl }}" class="inline-flex items-center px-3 py-1.5 border border-gray-200 shadow-sm text-sm font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50 hover:text-indigo-600 transition-colors max-w-[20rem]">
                                                                        <i class="fa-solid fa-paperclip text-gray-400 mr-2 flex-shrink-0"></i>
                                                                        <span class="truncate">{{ $file->file_name }}</span>
                                                                        <span class="ml-2 text-xs text-gray-400 flex-shrink-0">({{ $file->file_size_formatted }})</span>
                                                                    </a>
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @else
                            {{-- Empty State --}}
                            <div class="text-center py-12">
                                <div
                                    class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-100 mb-4">
                                    <i class="fa-solid fa-timeline text-gray-400 text-2xl"></i>
                                </div>
                                <h3 class="text-sm font-medium text-gray-900 mb-1">{{ $isId ? 'Belum Ada Aktivitas' : 'No Activity Yet' }}</h3>
                                <p class="text-sm text-gray-500">{{ $isId ? 'Aktivitas akan muncul di sini saat ada tindakan yang dilakukan pada naskah ini.' : 'Activity will appear here as actions are taken on this submission.' }}</p>
                            </div>
                        @endif
                    </div>

                    {{-- Modal Footer --}}
                    <div class="bg-gray-50 px-6 py-4 sm:flex sm:flex-row-reverse border-t border-gray-200 gap-2">
                        <button @click="showActivityLog = false" type="button"
                            class="w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-4 py-2.5 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:w-auto">
                            {{ $isId ? 'Tutup' : 'Close' }}
                        </button>
                        @if ($submission->status == \App\Models\Submission::STATUS_PUBLISHED)
                            <a href="{{ route('journal.correspondence.download', ['journal' => $journal->slug, 'submission' => $submission->slug]) }}"
                                target="_blank"
                                class="w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-4 py-2.5 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:w-auto">
                                <i class="fa-solid fa-file-pdf text-red-500 mr-2"></i> {{ $isId ? 'Unduh Bukti Korespondensi' : 'Download Correspondence Proof' }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- ==================== SEND TO PRODUCTION MODAL (OJS 3.3 Style) ==================== --}}
        <div x-show="sendToProductionModalOpen" x-cloak class="fixed z-50 inset-0 overflow-y-auto"
            aria-labelledby="send-production-modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="sendToProductionModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0" @click="resetProductionModal()"
                    class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity" aria-hidden="true"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="sendToProductionModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative z-50 inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full">

                    {{-- Modal Header --}}
                    <div class="bg-white px-6 py-5">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div
                                    class="flex-shrink-0 h-10 w-10 rounded-lg bg-teal-500 flex items-center justify-center">
                                    <i class="fa-solid fa-cogs text-white text-lg"></i>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-xl font-bold text-green-500" id="send-production-modal-title">
                                        {{ $isId ? 'Kirim ke Produksi' : 'Send to Production' }}
                                    </h3>
                                    <p class="text-sm text-teal-100 mt-0.5">{{ $isId ? 'Catat keputusan editorial Anda' : 'Record your editorial decision' }}</p>
                                </div>
                            </div>
                            <button @click="resetProductionModal()" type="button"
                                class="bg-teal-500 hover:bg-teal-700 rounded-lg p-2 text-white transition-colors focus:outline-none focus:ring-2 focus:ring-white">
                                <i class="fa-solid fa-times text-lg"></i>
                            </button>
                        </div>
                    </div>

                    {{-- Modal Body --}}
                    <form
                        action="{{ route('journal.workflow.send-production', ['journal' => $journal->slug, 'submission' => $submission->slug]) }}"
                        method="POST" @submit="productionIsSubmitting = true">
                        @csrf

                        <div class="bg-white px-6 py-6 max-h-[calc(100vh-16rem)] overflow-y-auto">
                            {{-- Section A: Email Notification --}}
                            <div class="mb-6">
                                <h4 class="text-sm font-bold text-gray-900 mb-3 flex items-center">
                                    <i class="fa-solid fa-envelope text-teal-500 mr-2"></i>
                                    {{ $isId ? 'Kirim Email' : 'Send Email' }}
                                </h4>
                                <div class="space-y-3 bg-gray-50 rounded-lg p-4 border border-gray-200">
                                    <label class="flex items-start cursor-pointer group">
                                        <input type="radio" name="send_email" value="1"
                                            x-model="productionSendEmail" @change="productionSendEmail = true"
                                            class="h-4 w-4 text-teal-600 focus:ring-teal-500 border-gray-300 mt-0.5">
                                        <span class="ml-3 text-sm text-gray-700 group-hover:text-gray-900">
                                            {{ $isId ? 'Kirim notifikasi email ke penulis:' : 'Send an email notification to the author(s):' }}
                                            <span
                                                class="font-semibold text-teal-700">{{ $submission->author->name ?? ($submission->authors->first()?->name ?? ($isId ? 'Penulis' : 'Author')) }}</span>
                                        </span>
                                    </label>
                                    <label class="flex items-start cursor-pointer group">
                                        <input type="radio" name="send_email" value="0"
                                            x-model="productionSendEmail" @change="productionSendEmail = false"
                                            class="h-4 w-4 text-teal-600 focus:ring-teal-500 border-gray-300 mt-0.5">
                                        <span class="ml-3 text-sm text-gray-700 group-hover:text-gray-900">
                                            {{ $isId ? 'Jangan kirim notifikasi email' : 'Do not send an email notification' }}
                                        </span>
                                    </label>
                                </div>
                            </div>

                            {{-- Section B: Email Body (Rich Text) --}}
                            <div x-show="productionSendEmail" x-transition class="mb-6">
                                <h4 class="text-sm font-bold text-gray-900 mb-3 flex items-center">
                                    <i class="fa-solid fa-file-lines text-teal-500 mr-2"></i>
                                    {{ $isId ? 'Isi Email' : 'Email Content' }}
                                </h4>
                                <div class="border border-gray-200 rounded-lg overflow-hidden">
                                    <textarea id="production-email-editor" name="email_body" x-model="productionEmailBody"
                                        class="w-full min-h-[200px]"></textarea>
                                </div>
                                <p class="text-xs text-gray-500 mt-2">
                                    <i class="fa-solid fa-info-circle mr-1"></i>
                                    {{ $isId ? 'Email ini akan dikirim untuk memberi tahu penulis bahwa naskah mereka akan masuk ke tahap produksi.' : 'This email will be sent to notify the author that their submission is moving to production.' }}
                                </p>
                            </div>

                            {{-- Section C: Files to be Auto-Forwarded --}}
                            <div class="mb-4">
                                <h4 class="text-sm font-bold text-gray-900 mb-3 flex items-center">
                                    <i class="fa-solid fa-files text-teal-500 mr-2"></i>
                                    {{ $isId ? 'File yang Akan Diteruskan Otomatis' : 'Files to be Forwarded Automatically' }}
                                </h4>
                                <p class="text-xs text-gray-600 mb-3">
                                    {{ $isId ? 'File draf berikut akan diteruskan secara otomatis ke tahap Produksi:' : 'The following draft files will be automatically forwarded to the Production stage:' }}
                                </p>

                                @php
                                    $copyeditedFiles = $submission->files->where('stage', 'copyedited');
                                    $draftFiles      = $submission->files->where('stage', 'copyedit_draft');
                                    $hasAnyFiles     = $copyeditedFiles->count() > 0 || $draftFiles->count() > 0;
                                @endphp

                                <div class="border border-gray-200 rounded-lg overflow-hidden divide-y divide-gray-200">
                                    {{-- Copyedited Files Section --}}
                                    @if ($copyeditedFiles->count() > 0)
                                        <div class="bg-teal-50">
                                            <div class="px-4 py-2 border-b border-teal-100">
                                                <span class="text-xs font-bold uppercase tracking-wider text-teal-700">
                                                    <i class="fa-solid fa-check-circle mr-1"></i>
                                                    {{ $isId ? 'Telah Disunting' : 'Copyedited' }} ({{ $copyeditedFiles->count() }})
                                                </span>
                                            </div>
                                            @foreach ($copyeditedFiles as $file)
                                                <div class="flex items-center px-4 py-3 border-b border-teal-100 last:border-b-0 bg-white hover:bg-teal-50/50 transition-colors">
                                                    <input type="checkbox" name="selected_files[]" value="{{ $file->id }}" checked
                                                        class="h-4 w-4 text-teal-600 focus:ring-teal-500 border-gray-300 rounded mr-3 cursor-pointer">
                                                    <i class="fa-regular fa-file-lines text-teal-500 flex-shrink-0 mr-3"></i>
                                                    <div class="flex-1 min-w-0">
                                                        <p class="text-sm font-medium text-gray-900 break-all whitespace-normal">{{ $file->file_name }}</p>
                                                        <p class="text-xs text-gray-500">
                                                            {{ $file->created_at->format('M d, Y') }} &bull;
                                                            {{ number_format($file->file_size / 1024, 0) }} KB
                                                        </p>
                                                    </div>
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-teal-100 text-teal-800 flex-shrink-0 ml-2">
                                                        {{ $isId ? 'Telah Disunting' : 'Copyedited' }}
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    {{-- Draft Files Section --}}
                                    @if ($draftFiles->count() > 0)
                                        <div class="bg-blue-50">
                                            <div class="px-4 py-2 border-b border-blue-100">
                                                <span class="text-xs font-bold uppercase tracking-wider text-blue-700">
                                                    <i class="fa-solid fa-file-import mr-1"></i>
                                                    {{ $isId ? 'File Draf' : 'Draft Files' }} ({{ $draftFiles->count() }})
                                                </span>
                                            </div>
                                            @foreach ($draftFiles as $file)
                                                <div class="flex items-center px-4 py-3 border-b border-blue-100 last:border-b-0 bg-white hover:bg-blue-50/50 transition-colors">
                                                    <input type="checkbox" name="selected_files[]" value="{{ $file->id }}" checked
                                                        class="h-4 w-4 text-teal-600 focus:ring-teal-500 border-gray-300 rounded mr-3 cursor-pointer">
                                                    <i class="fa-regular fa-file text-blue-500 flex-shrink-0 mr-3"></i>
                                                    <div class="flex-1 min-w-0">
                                                        <p class="text-sm font-medium text-gray-900 break-all whitespace-normal">{{ $file->file_name }}</p>
                                                        <p class="text-xs text-gray-500">
                                                            {{ $file->created_at->format('M d, Y') }} &bull;
                                                            {{ number_format($file->file_size / 1024, 0) }} KB
                                                        </p>
                                                    </div>
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800 flex-shrink-0 ml-2">
                                                        {{ $isId ? 'Draf' : 'Draft' }}
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    {{-- Empty State --}}
                                    @if (!$hasAnyFiles)
                                        <div class="px-6 py-10 text-center bg-gray-50">
                                            <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-amber-100 mb-3">
                                                <i class="fa-solid fa-triangle-exclamation text-amber-500 text-xl"></i>
                                            </div>
                                            <p class="text-sm font-medium text-gray-900">{{ $isId ? 'Tidak ada file draf ditemukan' : 'No draft files found' }}</p>
                                            <p class="text-xs text-gray-500 mt-1">{{ $isId ? 'Tidak ada file draf atau yang telah disunting di Penyuntingan. Anda dapat melanjutkan, namun tidak ada file yang akan diteruskan ke Produksi.' : 'No draft or copyedited files exist in Copyediting. You may proceed, but no files will be forwarded to Production.' }}</p>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- Info Notice --}}
                            @if ($hasAnyFiles)
                                <div class="bg-teal-50 border border-teal-200 rounded-lg p-4">
                                    <div class="flex">
                                        <i class="fa-solid fa-circle-info text-teal-500 mt-0.5 mr-3 flex-shrink-0"></i>
                                        <div>
                                            <p class="text-sm font-medium text-teal-800">{{ $isId ? 'Penerusan File' : 'File Forwarding' }}</p>
                                            <p class="text-xs text-teal-700 mt-1">
                                                {{ $isId ? 'File yang dipilih di atas akan disalin secara otomatis ke tahap Produksi. Status naskah akan berubah menjadi "Dalam Produksi".' : 'Selected file(s) listed above will be automatically copied to the Production stage. The submission status will change to "In Production".' }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- Modal Footer --}}
                        <div
                            class="bg-gray-50 px-6 py-4 flex flex-col-reverse sm:flex-row sm:justify-end gap-3 border-t border-gray-200">
                            <button @click="resetProductionModal()" type="button"
                                class="inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-4 py-2.5 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500">
                                {{ $isId ? 'Batal' : 'Cancel' }}
                            </button>
                            <button type="submit" :disabled="productionIsSubmitting"
                                :class="productionIsSubmitting ? 'opacity-50 cursor-not-allowed' : ''"
                                class="inline-flex justify-center items-center rounded-lg border border-transparent shadow-sm px-5 py-2.5 bg-teal-600 text-sm font-medium text-white hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500">
                                <template x-if="productionIsSubmitting">
                                    <i class="fa-solid fa-spinner fa-spin mr-2"></i>
                                </template>
                                <template x-if="!productionIsSubmitting">
                                    <i class="fa-solid fa-gavel mr-2"></i>
                                </template>
                                <span
                                    x-text="productionIsSubmitting ? '{{ $isId ? 'Mencatat...' : 'Recording...' }}' : '{{ $isId ? 'Catat Keputusan Editorial' : 'Record Editorial Decision' }}'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ==================== EDIT FILE NAME MODAL (OJS 3 Style) ==================== --}}
        <div x-show="editFileModalOpen" x-cloak class="fixed z-50 inset-0 overflow-y-auto" aria-labelledby="edit-file-modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="editFileModalOpen" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @click="editFileModalOpen = false" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div x-show="editFileModalOpen" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" class="relative z-50 inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <div class="bg-white px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-gray-900" id="edit-file-modal-title">
                            {{ $isId ? 'Edit File' : 'Edit a file' }}
                        </h3>
                        <button @click="editFileModalOpen = false" type="button" class="text-gray-400 hover:text-gray-500">
                            <i class="fa-solid fa-times text-lg"></i>
                        </button>
                    </div>
                    <form @submit.prevent="submitEditFileName()">
                        <div class="p-6 space-y-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">
                                    {{ $isId ? 'Nama file (misal: Naskah; Tabel 1) *' : 'Name the file (e.g., Manuscript; Table 1) *' }}
                                </label>
                                <input type="text" x-model="editFileName" required
                                    class="w-full text-sm border border-gray-300 rounded-lg px-3.5 py-2.5 focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500">
                            </div>
                        </div>
                        <div class="bg-gray-50 px-6 py-4 flex justify-end gap-3 border-t border-gray-100">
                            <button type="button" @click="editFileModalOpen = false"
                                class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
                                {{ $isId ? 'Batal' : 'Cancel' }}
                            </button>
                            <button type="submit" :disabled="editFileSubmitting"
                                class="px-5 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 focus:outline-none flex items-center">
                                <template x-if="editFileSubmitting">
                                    <i class="fa-solid fa-spinner fa-spin mr-2"></i>
                                </template>
                                {{ $isId ? 'Simpan' : 'Save' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ==================== INFORMATION CENTER MODAL (OJS 3 Style) ==================== --}}
        <div x-show="fileInfoModalOpen" x-cloak class="fixed z-50 inset-0 overflow-y-auto" aria-labelledby="file-info-modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="fileInfoModalOpen" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @click="fileInfoModalOpen = false" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div x-show="fileInfoModalOpen" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" class="relative z-50 inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-3xl sm:w-full">
                    {{-- Modal Header --}}
                    <div class="bg-white px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                        <h3 class="text-base font-bold text-gray-900 truncate max-w-xl" id="file-info-modal-title">
                            {{ $isId ? 'Pusat Informasi: ' : 'Information Center: ' }} <span class="text-indigo-600" x-text="fileInfoFileName"></span>
                        </h3>
                        <button @click="fileInfoModalOpen = false" type="button" class="text-gray-400 hover:text-gray-500">
                            <i class="fa-solid fa-times text-lg"></i>
                        </button>
                    </div>

                    {{-- Tabs: History / Notes --}}
                    <div class="border-b border-gray-200 px-6 bg-gray-50/50">
                        <nav class="flex gap-6 -mb-px">
                            <button @click="fileInfoTab = 'history'" type="button"
                                :class="fileInfoTab === 'history' ? 'border-indigo-600 text-indigo-600 font-bold' : 'border-transparent text-gray-500 hover:text-gray-700'"
                                class="py-3 px-1 border-b-2 text-sm transition-colors">
                                {{ $isId ? 'Riwayat' : 'History' }}
                            </button>
                            <button @click="fileInfoTab = 'notes'" type="button"
                                :class="fileInfoTab === 'notes' ? 'border-indigo-600 text-indigo-600 font-bold' : 'border-transparent text-gray-500 hover:text-gray-700'"
                                class="py-3 px-1 border-b-2 text-sm transition-colors">
                                {{ $isId ? 'Catatan' : 'Notes' }}
                            </button>
                        </nav>
                    </div>

                    {{-- Modal Body --}}
                    <div class="p-6 max-h-[60vh] overflow-y-auto">
                        {{-- Loading Spinner --}}
                        <template x-if="fileInfoLoading">
                            <div class="flex items-center justify-center py-12">
                                <i class="fa-solid fa-spinner fa-spin text-indigo-600 text-2xl mr-3"></i>
                                <span class="text-sm text-gray-500">{{ $isId ? 'Memuat data...' : 'Loading data...' }}</span>
                            </div>
                        </template>

                        <template x-if="!fileInfoLoading">
                            <div>
                                {{-- TAB 1: HISTORY --}}
                                <div x-show="fileInfoTab === 'history'">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-4 py-2.5 text-left text-xs font-semibold text-gray-500 uppercase">{{ $isId ? 'Tanggal' : 'Date' }}</th>
                                                <th class="px-4 py-2.5 text-left text-xs font-semibold text-gray-500 uppercase">{{ $isId ? 'Pengguna' : 'User' }}</th>
                                                <th class="px-4 py-2.5 text-left text-xs font-semibold text-gray-500 uppercase">{{ $isId ? 'Peristiwa' : 'Event' }}</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-100">
                                            <template x-for="(item, idx) in fileInfoHistory" :key="idx">
                                                <tr class="hover:bg-gray-50/50">
                                                    <td class="px-4 py-3 whitespace-nowrap text-xs text-gray-500" x-text="item.date"></td>
                                                    <td class="px-4 py-3 whitespace-nowrap text-xs font-medium text-gray-900" x-text="item.user"></td>
                                                    <td class="px-4 py-3 text-xs text-gray-700">
                                                        <p x-text="item.event"></p>
                                                        <template x-if="item.download_url">
                                                            <a :href="item.download_url" class="inline-block mt-1 text-xs text-indigo-600 hover:underline font-semibold">
                                                                <i class="fa-solid fa-download mr-1"></i>{{ $isId ? 'Unduh' : 'Download' }}
                                                            </a>
                                                        </template>
                                                    </td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>

                                {{-- TAB 2: NOTES --}}
                                <div x-show="fileInfoTab === 'notes'" class="space-y-6">
                                    {{-- Notes List --}}
                                    <div>
                                        <template x-if="fileInfoNotes.length === 0">
                                            <p class="text-sm text-gray-500 italic py-4 text-center">
                                                {{ $isId ? 'Tidak ada catatan untuk ditampilkan.' : 'There are no notes to display.' }}
                                            </p>
                                        </template>
                                        <div class="space-y-3">
                                            <template x-for="(note, nIdx) in fileInfoNotes" :key="note.id || nIdx">
                                                <div class="bg-gray-50 border border-gray-200 rounded-lg p-3.5">
                                                    <div class="flex items-center justify-between mb-1.5">
                                                        <span class="text-xs font-bold text-gray-900" x-text="note.user_name"></span>
                                                        <span class="text-[11px] text-gray-400" x-text="note.created_at"></span>
                                                    </div>
                                                    <p class="text-xs text-gray-700 whitespace-pre-line" x-text="note.note"></p>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    {{-- Form Add Note --}}
                                    <form @submit.prevent="submitFileNote()" class="pt-4 border-t border-gray-200">
                                        <h4 class="text-xs font-bold text-gray-900 uppercase tracking-wider mb-2">
                                            {{ $isId ? 'Tambah Catatan' : 'Add Note' }}
                                        </h4>
                                        <textarea x-model="newNoteText" rows="3" required
                                            placeholder="{{ $isId ? 'Tulis catatan untuk file ini...' : 'Write note for this file...' }}"
                                            class="w-full text-xs border border-gray-300 rounded-lg p-3 focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500"></textarea>
                                        <div class="mt-2 flex justify-end">
                                            <button type="submit" :disabled="newNoteSubmitting"
                                                class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium rounded-lg transition-colors">
                                                <template x-if="newNoteSubmitting">
                                                    <i class="fa-solid fa-spinner fa-spin mr-2"></i>
                                                </template>
                                                {{ $isId ? 'Tambah Catatan' : 'Add Note' }}
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        {{-- ==================== MANAGE DRAFT FILES MODAL (Copyediting) ==================== --}}
        <div x-show="draftFilesModalOpen" x-cloak class="fixed z-50 inset-0 overflow-y-auto"
            aria-labelledby="draft-files-modal-title" role="dialog" aria-modal="true" x-data="{
                draftTab: 'upload',
                reviewFiles: [],
                selectedReviewFiles: [],
                isLoadingReviewFiles: false,
                isSubmittingSelection: false,
            
                async loadReviewFiles() {
                    this.isLoadingReviewFiles = true;
                    try {
                        const res = await fetch('{{ route('journal.workflow.review-stage-files', ['journal' => $journal->slug, 'submission' => $submission->slug]) }}');
                        const data = await res.json();
                        this.reviewFiles = data.files || [];
                    } catch (e) {
                        console.error('Failed to load review files:', e);
                    }
                    this.isLoadingReviewFiles = false;
                },
            
                toggleReviewFile(fileId) {
                    const index = this.selectedReviewFiles.indexOf(fileId);
                    if (index > -1) {
                        this.selectedReviewFiles.splice(index, 1);
                    } else {
                        this.selectedReviewFiles.push(fileId);
                    }
                },
            
                async copySelectedFiles() {
                    if (this.selectedReviewFiles.length === 0) {
                        alert('{{ $isId ? 'Harap pilih minimal satu file untuk disalin.' : 'Please select at least one file to copy.' }}');
                        return;
                    }
            
                    this.isSubmittingSelection = true;
                    try {
                        const res = await fetch('{{ route('journal.workflow.copy-review-to-draft', ['journal' => $journal->slug, 'submission' => $submission->slug]) }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                file_ids: this.selectedReviewFiles
                            })
                        });
            
                        const data = await res.json();
                        if (data.success) {
                            window.location.reload();
                        } else {
                            alert('{{ $isId ? 'Gagal menyalin file. Silakan coba lagi.' : 'Failed to copy files. Please try again.' }}');
                        }
                    } catch (e) {
                        console.error('Failed to copy files:', e);
                        alert('{{ $isId ? 'Terjadi kesalahan. Silakan coba lagi.' : 'An error occurred. Please try again.' }}');
                    }
                    this.isSubmittingSelection = false;
                },
            
                init() {
                    this.$watch('draftTab', (tab) => {
                        if (tab === 'select' && this.reviewFiles.length === 0) {
                            this.loadReviewFiles();
                        }
                    });
                }
            }">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="draftFilesModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0" @click="draftFilesModalOpen = false"
                    class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity" aria-hidden="true"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="draftFilesModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative z-50 inline-block align-bottom bg-white rounded-[24px] text-left overflow-hidden shadow-[0_8px_30px_rgb(0,0,0,0.04)] transform transition-all sm:my-8 sm:align-middle sm:max-w-3xl sm:w-full">

                    {{-- Header --}}
                    <div class="px-6 pt-6 pb-4 flex items-start justify-between flex-shrink-0">
                        <div class="flex items-start space-x-4 flex-1">
                            <div class="flex-shrink-0 flex items-center justify-center h-10 w-10 rounded-full bg-blue-100">
                                <i class="fa-solid fa-file-import text-blue-600"></i>
                            </div>
                            <div class="flex-1">
                                <h3 class="text-lg leading-6 font-semibold text-gray-900">
                                    {{ $isId ? 'Kelola File Draf' : 'Manage Draft Files' }}
                                </h3>
                                <p class="mt-1 text-sm text-gray-500">
                                    {{ $isId ? 'Unggah file baru atau pilih file yang tersedia untuk dilanjutkan ke tahap penyuntingan.' : 'Upload a new file or select from available files to promote to the copyediting stage.' }}
                                </p>
                            </div>
                        </div>
                        <button type="button" @click="draftFilesModalOpen = false"
                            class="text-gray-400 hover:text-gray-600 transition-colors p-1.5 rounded-full hover:bg-gray-100 focus:outline-none">
                            <i class="fa-solid fa-times text-lg"></i>
                        </button>
                    </div>

                    {{-- Tabs --}}
                    <div class="border-b border-gray-200 bg-gray-50">
                        <nav class="flex -mb-px">
                            <button @click="draftTab = 'upload'"
                                :class="draftTab === 'upload' ? 'border-blue-600 text-blue-600' :
                                    'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="w-1/2 py-4 px-1 text-center border-b-2 font-medium text-sm transition-colors">
                                <i class="fa-solid fa-upload mr-2"></i>
                                {{ $isId ? 'Unggah File Baru' : 'Upload New File' }}
                            </button>
                            <button @click="draftTab = 'select'"
                                :class="draftTab === 'select' ? 'border-blue-600 text-blue-600' :
                                    'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="w-1/2 py-4 px-1 text-center border-b-2 font-medium text-sm transition-colors">
                                <i class="fa-solid fa-check-square mr-2"></i>
                                {{ $isId ? 'Pilih dari Ulasan' : 'Select from Review' }}
                            </button>
                        </nav>
                    </div>

                    {{-- Tab Content --}}
                    <div class="px-6 py-6">
                        {{-- Upload New File Tab --}}
                        <div x-show="draftTab === 'upload'">
                            <form method="POST"
                                action="{{ route('journal.submissions.files.store', ['journal' => $journal->slug, 'submission' => $submission->slug]) }}"
                                enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="stage" value="copyedit_draft">
                                <input type="hidden" name="file_type" value="manuscript">

                                <div class="space-y-4">
                                    <div
                                        class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center hover:border-blue-400 transition-colors">
                                        <input type="file" name="file" id="draftFileInput"
                                            accept=".doc,.docx,.pdf,.odt,.rtf" required class="hidden">
                                        <label for="draftFileInput" class="cursor-pointer">
                                            <i class="fa-solid fa-cloud-arrow-up text-4xl text-gray-400 mb-3"></i>
                                            <p class="text-sm text-gray-600 mb-1">{{ $isId ? 'Klik untuk mengunggah atau seret dan lepas' : 'Click to upload or drag and drop' }}</p>
                                            <p class="text-xs text-gray-500">{{ $isId ? 'DOC, DOCX, PDF, ODT, RTF (maks 20MB)' : 'DOC, DOCX, PDF, ODT, RTF (max 20MB)' }}</p>
                                        </label>
                                    </div>

                                    <div id="draftFilePreview"
                                        class="hidden bg-blue-50 border border-blue-200 rounded-lg p-4">
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center">
                                                <i class="fa-solid fa-file-word text-blue-600 text-2xl mr-3"></i>
                                                <div>
                                                    <p id="draftFileName" class="text-sm font-medium text-gray-900">
                                                    </p>
                                                    <p id="draftFileSize" class="text-xs text-gray-500"></p>
                                                </div>
                                            </div>
                                            <button type="button"
                                                onclick="document.getElementById('draftFileInput').value = ''; document.getElementById('draftFilePreview').classList.add('hidden');"
                                                class="text-red-500 hover:text-red-700">
                                                <i class="fa-solid fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-6 flex justify-end gap-3">
                                    <button type="button" @click="draftFilesModalOpen = false"
                                        class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">
                                        {{ $isId ? 'Batal' : 'Cancel' }}
                                    </button>
                                    <button type="submit"
                                        class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">
                                        <i class="fa-solid fa-upload mr-2"></i>
                                        {{ $isId ? 'Unggah File' : 'Upload File' }}
                                    </button>
                                </div>
                            </form>
                        </div>

                        {{-- Select from Review Tab --}}
                        <div x-show="draftTab === 'select'">
                            <div x-show="isLoadingReviewFiles" class="text-center py-8">
                                <i class="fa-solid fa-spinner fa-spin text-3xl text-blue-600 mb-3"></i>
                                <p class="text-sm text-gray-600">{{ $isId ? 'Memuat file ulasan...' : 'Loading review files...' }}</p>
                            </div>

                            <div x-show="!isLoadingReviewFiles && reviewFiles.length === 0"
                                class="text-center py-8">
                                <i class="fa-solid fa-inbox text-4xl text-gray-300 mb-3"></i>
                                <p class="text-sm text-gray-600">{{ $isId ? 'Tidak ada file yang tersedia dari tahap Ulasan.' : 'No files available from the Review stage.' }}</p>
                            </div>

                            <div x-show="!isLoadingReviewFiles && reviewFiles.length > 0">
                                <p class="text-sm text-gray-600 mb-4">
                                    {{ $isId ? 'Pilih file dari tahap Ulasan untuk disalin ke File Draf. File asli akan tetap berada di tahap Ulasan.' : 'Select files from the Review stage to copy to Draft Files. The original files will remain in the Review stage.' }}
                                </p>

                                <div class="space-y-2 max-h-96 overflow-y-auto">
                                    <template x-for="file in reviewFiles" :key="file.id">
                                        <label
                                            class="flex items-center p-3 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer transition-colors">
                                            <input type="checkbox" :value="file.id"
                                                @change="toggleReviewFile(file.id)"
                                                :checked="selectedReviewFiles.includes(file.id)"
                                                class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                                            <div class="ml-3 flex-1">
                                                <div class="flex items-center justify-between">
                                                    <p class="text-sm font-medium text-gray-900" x-text="file.name">
                                                    </p>
                                                    <span class="text-xs text-gray-500"
                                                        x-text="(file.size / 1024).toFixed(0) + ' KB'"></span>
                                                </div>
                                                <p class="text-xs text-gray-500">
                                                    {{ $isId ? 'Diunggah oleh' : 'Uploaded by' }} <span x-text="file.uploader"></span> {{ $isId ? 'pada' : 'on' }} <span
                                                        x-text="file.uploaded_at"></span>
                                                </p>
                                            </div>
                                        </label>
                                    </template>
                                </div>

                                <div class="mt-6 flex justify-between items-center">
                                    <p class="text-sm text-gray-600">
                                        <span x-text="selectedReviewFiles.length"></span> {{ $isId ? 'file terpilih' : 'file(s) selected' }}
                                    </p>
                                    <div class="flex gap-3">
                                        <button type="button" @click="draftFilesModalOpen = false"
                                            class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">
                                            {{ $isId ? 'Batal' : 'Cancel' }}
                                        </button>
                                        <button type="button" @click="copySelectedFiles()"
                                            :disabled="selectedReviewFiles.length === 0 || isSubmittingSelection"
                                            :class="selectedReviewFiles.length === 0 || isSubmittingSelection ?
                                                'opacity-50 cursor-not-allowed' : ''"
                                            class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">
                                            <i class="fa-solid fa-copy mr-2"
                                                :class="isSubmittingSelection ? 'fa-spinner fa-spin' : 'fa-copy'"></i>
                                            <span
                                                x-text="isSubmittingSelection ? '{{ $isId ? 'Menyalin...' : 'Copying...' }}' : '{{ $isId ? 'Salin ke File Draf' : 'Copy to Draft Files' }}'"></span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>


        {{-- Review Details Modal --}}
        <div x-show="reviewDetailsModalOpen" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="reviewDetailsModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0" class="fixed inset-0 transition-opacity"
                    aria-hidden="true">
                    <div class="absolute inset-0 bg-gray-900/50 backdrop-blur-sm"></div>
                </div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="reviewDetailsModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative z-50 inline-block align-bottom bg-white rounded-[24px] text-left overflow-hidden shadow-[0_8px_30px_rgb(0,0,0,0.04)] transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full">

                    <div class="bg-white p-6 sm:p-8">
                        {{-- Modal Header --}}
                        <div class="flex items-center justify-between pb-4 border-b border-gray-100 mb-6">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold flex-shrink-0">
                                    <i class="fa-solid fa-clipboard-check text-lg"></i>
                                </div>
                                <h3 class="text-lg font-bold text-gray-900" id="modal-title">
                                    {{ $isId ? 'Detail Ulasan' : 'Review Details' }}
                                </h3>
                            </div>
                            <button type="button" @click="closeReviewDetailsModal()" class="text-gray-400 hover:text-gray-600 transition-colors p-1.5 rounded-lg hover:bg-gray-100">
                                <i class="fa-solid fa-times text-lg"></i>
                            </button>
                        </div>

                        {{-- Modal Body Content --}}
                        <template x-if="selectedReview">
                            <div class="space-y-6">
                                <div>
                                    <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">{{ $isId ? 'Rekomendasi' : 'Recommendation' }}</h4>
                                    <span
                                        class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-100"
                                        x-text="selectedReview?.recommendation_label || selectedReview?.recommendation"></span>
                                </div>

                                <div>
                                    <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">{{ $isId ? 'Komentar untuk Penulis' : 'Comments for Author' }}</h4>
                                    <div class="bg-slate-50 border border-slate-200/80 p-4 rounded-xl text-sm text-slate-700 prose prose-sm max-w-none leading-relaxed"
                                        x-html="selectedReview?.comments_for_author || '<em>{{ $isId ? 'Tidak ada komentar yang diberikan.' : 'No comments provided.' }}</em>'">
                                    </div>
                                </div>

                                {{-- Evaluation Form Answers Section (Form Review Terisi) --}}
                                <template x-if="selectedReview?.form_responses && selectedReview.form_responses.length > 0">
                                    <div class="pt-6 border-t border-gray-100">
                                        <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">{{ $isId ? 'Hasil Formulir Evaluasi' : 'Evaluation Form Answers' }}</h4>
                                        <div class="space-y-4">
                                            <template x-for="(item, idx) in selectedReview.form_responses" :key="item.id || idx">
                                                <div class="p-4 bg-slate-50 border border-slate-200/80 rounded-2xl space-y-3">
                                                    <div class="flex items-start gap-2.5">
                                                        <span class="flex-shrink-0 flex items-center justify-center w-6 h-6 rounded-lg bg-slate-700 text-white text-[11px] font-bold shadow-sm" x-text="idx + 1"></span>
                                                        <div class="flex-1">
                                                            <h5 class="text-xs font-bold text-slate-900 leading-snug" x-text="item.question"></h5>
                                                            <template x-if="item.description">
                                                                <p class="text-[11px] text-slate-500 mt-0.5" x-text="item.description"></p>
                                                            </template>
                                                        </div>
                                                    </div>

                                                    <div class="pl-8">
                                                        {{-- Text / Textarea --}}
                                                        <template x-if="item.element_type === 'text' || item.element_type === 'textarea'">
                                                            <div class="p-3 bg-white border border-slate-200 rounded-xl text-xs text-slate-800 font-medium leading-relaxed"
                                                                 x-text="item.response_value && item.response_value.trim() !== '' ? item.response_value.replace(/<[^>]*>?/gm, '') : '{{ $isId ? '(Tidak ada jawaban)' : '(No response provided)' }}'"></div>
                                                        </template>

                                                        {{-- Checkbox --}}
                                                        <template x-if="item.element_type === 'checkbox'">
                                                            <div class="space-y-1.5">
                                                                <template x-for="opt in (item.options || [])" :key="opt.value">
                                                                    <div class="flex items-center gap-2.5 p-2.5 rounded-xl border text-xs font-medium"
                                                                         :class="Boolean(item.response_value && (item.response_value.includes(opt.value) || item.response_value.includes(opt.label))) ? 'border-blue-400 bg-blue-50/50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-100/50 text-slate-400 opacity-60'">
                                                                        <input type="checkbox" disabled :checked="Boolean(item.response_value && (item.response_value.includes(opt.value) || item.response_value.includes(opt.label)))" class="rounded border-slate-300 text-blue-600 w-3.5 h-3.5 cursor-not-allowed">
                                                                        <span x-text="opt.label"></span>
                                                                    </div>
                                                                </template>
                                                            </div>
                                                        </template>

                                                        {{-- Radio --}}
                                                        <template x-if="item.element_type === 'radio'">
                                                            <div class="space-y-1.5">
                                                                <template x-for="opt in (item.options || [])" :key="opt.value">
                                                                    <div class="flex items-center gap-2.5 p-2.5 rounded-xl border text-xs font-medium"
                                                                         :class="Boolean(item.response_value && String(item.response_value).trim() !== '' && (String(item.response_value).trim().toLowerCase() === String(opt.value).trim().toLowerCase() || String(item.response_value).trim().toLowerCase() === String(opt.label).trim().toLowerCase())) ? 'border-blue-400 bg-blue-50/50 text-blue-900 font-bold' : 'border-slate-200 bg-slate-100/50 text-slate-400 opacity-60'">
                                                                        <input type="radio" disabled :checked="Boolean(item.response_value && String(item.response_value).trim() !== '' && (String(item.response_value).trim().toLowerCase() === String(opt.value).trim().toLowerCase() || String(item.response_value).trim().toLowerCase() === String(opt.label).trim().toLowerCase()))" class="border-slate-300 text-blue-600 w-3.5 h-3.5 cursor-not-allowed">
                                                                        <span x-text="opt.label"></span>
                                                                    </div>
                                                                </template>
                                                            </div>
                                                        </template>

                                                        {{-- Select --}}
                                                        <template x-if="item.element_type === 'select'">
                                                            <div class="p-2.5 bg-white border border-slate-200 rounded-xl text-xs font-bold text-slate-800"
                                                                 x-text="item.response_value || '-'"></div>
                                                        </template>

                                                        {{-- Rating --}}
                                                        <template x-if="item.element_type === 'rating'">
                                                            <div class="flex items-center gap-1.5 p-2.5 bg-white border border-slate-200 rounded-xl"
                                                                 x-data="{ numRating: parseInt((String(item.response_value || '').match(/\d+/) || [0])[0]) || 0 }">
                                                                <template x-for="starIdx in 5" :key="starIdx">
                                                                    <i class="fa-solid fa-star text-base transition-colors"
                                                                       :class="numRating >= starIdx ? 'text-amber-400' : 'text-slate-300'"></i>
                                                                </template>
                                                                <span class="text-xs font-bold text-slate-700 ml-2" x-text="numRating > 0 ? numRating + '/5' : '-'"></span>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                @if (!$isAuthorView)
                                    <div class="pt-6 border-t border-gray-100">
                                        <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">{{ $isId ? 'Komentar untuk Editor (Internal)' : 'Comments for Editor (Internal)' }}</h4>
                                        <div class="bg-amber-50/70 border border-amber-200/80 p-4 rounded-xl text-sm text-slate-700 prose prose-sm max-w-none leading-relaxed"
                                            x-html="selectedReview?.comments_for_editor || '<em>{{ $isId ? 'Tidak ada komentar rahasia yang diberikan.' : 'No confidential comments provided.' }}</em>'">
                                        </div>
                                    </div>

                                    {{-- Reviewer Rating Section --}}
                                    <div class="pt-6 border-t border-gray-100" x-data="{ 
                                        hoverRating: 0,
                                        isSaving: false,
                                        showSaved: false,
                                        async saveRating(val) {
                                            this.isSaving = true;
                                            try {
                                                const response = await fetch(`{{ route('journal.workflow.review-assignment.rate', ['journal' => $journal->slug, 'reviewAssignment' => '__ID__']) }}`.replace('__ID__', selectedReview.id), {
                                                    method: 'POST',
                                                    headers: {
                                                        'Content-Type': 'application/json',
                                                        'Accept': 'application/json',
                                                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                                    },
                                                    body: JSON.stringify({ quality_rating: val })
                                                });
                                                if (response.ok) {
                                                    this.showSaved = true;
                                                    selectedReview.quality_rating = val;
                                                    setTimeout(() => this.showSaved = false, 2000);
                                                }
                                            } catch (e) {
                                                console.error(e);
                                            }
                                            this.isSaving = false;
                                        }
                                    }">
                                        <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">{{ $isId ? 'Penilaian Kualitas Reviewer' : 'Reviewer Quality Rating' }}</h4>
                                        <div class="flex items-center gap-1">
                                            <template x-for="i in 5">
                                                <button @click="saveRating(i)" 
                                                        @mouseenter="hoverRating = i" 
                                                        @mouseleave="hoverRating = 0"
                                                        type="button"
                                                        class="text-2xl transition-all duration-150 focus:outline-none hover:scale-110"
                                                        :class="(hoverRating || selectedReview?.quality_rating || 0) >= i ? 'text-yellow-400' : 'text-gray-300'">
                                                    <i class="fa-solid fa-star"></i>
                                                </button>
                                            </template>
                                            <span x-show="isSaving" class="ml-2 text-xs text-gray-400">
                                                <i class="fa-solid fa-spinner fa-spin"></i>
                                            </span>
                                            <span x-show="showSaved" x-cloak x-transition class="ml-2 text-xs text-green-600 font-medium bg-green-50 px-2 py-1 rounded-full border border-green-100">
                                                <i class="fa-solid fa-check"></i> {{ $isId ? 'Tersimpan!' : 'Saved!' }}
                                            </span>
                                        </div>
                                        <p class="mt-1 text-xs text-gray-400">{{ $isId ? 'Beri penilaian kualitas ulasan ini untuk catatan editorial internal.' : 'Rate the quality of this review for internal editorial records.' }}</p>
                                    </div>
                                @endif

                                {{-- Reviewer Files Section (Gambar 3 OJS style) --}}
                                <div class="pt-6 border-t border-gray-100">
                                    <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">{{ $isId ? 'Berkas Mitra Bestari' : 'Reviewer Files' }}</h4>
                                    
                                    <template x-if="!selectedReview?.files || selectedReview?.files.length === 0">
                                        <p class="text-xs text-gray-400 italic">{{ $isId ? 'Tidak ada berkas yang diunggah.' : 'No files uploaded.' }}</p>
                                    </template>
                                    
                                    <template x-if="selectedReview?.files && selectedReview?.files.length > 0">
                                        <div class="space-y-2">
                                            <template x-for="file in selectedReview.files" :key="file.id">
                                                <div class="flex items-center justify-between p-3 bg-slate-50 border border-slate-200/80 rounded-xl hover:bg-slate-100 transition-colors">
                                                    <div class="flex items-center gap-3 min-w-0">
                                                        <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                                                            <i class="fa-solid fa-file-word text-sm"></i>
                                                        </div>
                                                        <div class="min-w-0">
                                                            <a :href="file.download_url" 
                                                               class="text-xs font-bold text-indigo-600 hover:text-indigo-800 hover:underline truncate block"
                                                               x-text="file.file_name"></a>
                                                            <span class="text-[10px] text-gray-400" x-text="`ID: ${file.id}`"></span>
                                                        </div>
                                                    </div>
                                                    <div class="text-right">
                                                        <span class="text-[11px] text-gray-400" x-text="new Date(file.created_at).toLocaleDateString(undefined, {month: 'short', day: 'numeric', year: 'numeric'})"></span>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </template>
                                </div>

                                <div class="pt-4 border-t border-gray-100 text-xs text-gray-400 flex items-center justify-between">
                                    <span>
                                        {{ $isId ? 'Diselesaikan pada:' : 'Completed at:' }} <span class="font-bold text-gray-600"
                                            x-text="new Date(selectedReview?.completed_at).toLocaleDateString(undefined, {month: 'long', day: 'numeric', year: 'numeric'})"></span>
                                    </span>
                                </div>
                            </div>
                        </template>
                    </div>
                    <div class="bg-slate-50 px-6 py-4 flex justify-end border-t border-slate-100">
                        <button type="button" @click="closeReviewDetailsModal()"
                            class="px-5 py-2.5 bg-white border border-gray-300 rounded-xl text-xs font-bold text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors shadow-sm">
                            {{ $isId ? 'Tutup' : 'Close' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Edit Review Assignment Modal --}}
        <div x-show="editReviewModalOpen" x-cloak class="fixed z-50 inset-0 overflow-y-auto" aria-labelledby="edit-review-modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="editReviewModalOpen" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @click="editReviewModalOpen = false" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity" aria-hidden="true"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div x-show="editReviewModalOpen" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" class="relative z-50 inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <div class="bg-white px-6 py-6">
                        <div class="flex items-center justify-between mb-6">
                            <h3 class="text-lg font-bold text-gray-900" id="edit-review-modal-title">
                                <i class="fa-solid fa-edit text-indigo-500 mr-2"></i>{{ $isId ? 'Edit Penugasan Ulasan' : 'Edit Review Assignment' }}
                            </h3>
                            <button @click="editReviewModalOpen = false" class="text-gray-400 hover:text-gray-600 transition-colors">
                                <i class="fa-solid fa-times"></i>
                            </button>
                        </div>
                        <form @submit.prevent="submitEditReview()" class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">{{ $isId ? 'Metode Ulasan' : 'Review Method' }}</label>
                                <select x-model="editReviewMethod" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                                    <option value="blind">{{ $isId ? 'Buta Tunggal' : 'Blind' }}</option>
                                    <option value="double_blind">{{ $isId ? 'Buta Ganda' : 'Double Blind' }}</option>
                                    <option value="open">{{ $isId ? 'Terbuka' : 'Open' }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">{{ $isId ? 'Bentuk Ulasan (Review Form)' : 'Review Form' }}</label>
                                <select x-model="editReviewFormId" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                                    <option value="">{{ $isId ? 'None / Free Form Review' : 'None / Free Form Review' }}</option>
                                    @php
                                        $activeReviewForms = $journal->reviewForms()->active()->get();
                                    @endphp
                                    @foreach ($activeReviewForms as $form)
                                        <option value="{{ $form->id }}">{{ $form->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ $isId ? 'Batas Respons' : 'Response Due Date' }}</label>
                                    <input type="date" x-model="editResponseDueDate" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ $isId ? 'Batas Ulasan' : 'Review Due Date' }}</label>
                                    <input type="date" x-model="editReviewDueDate" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                                </div>
                            </div>
                            <div class="mt-6 flex justify-end gap-3 pt-4 border-t border-gray-100">
                                <button type="button" @click="editReviewModalOpen = false" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">{{ $isId ? 'Batal' : 'Cancel' }}</button>
                                <button type="submit" :disabled="editIsSubmitting" class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700 disabled:opacity-50 flex items-center transition-colors">
                                    <i x-show="editIsSubmitting" class="fa-solid fa-spinner fa-spin mr-2"></i>
                                    {{ $isId ? 'Simpan Perubahan' : 'Save Changes' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    {{-- ========== ADD/EDIT GALLEY MODAL (Extracted Component) ========== --}}
    <x-submissions.galley-modal :journal="$journal" :submission="$submission" :pubStatus="$pubStatus" />


        @include('submissions.partials.modal-assign-editor')
        @include('submissions.partials.modal-assign-participant')
        @include('submissions.partials.modal-assign-reviewer')
    </div>
    <style>
        .ck-editor__editable {
            min-height: 250px !important;
        }

        .ck-editor__editable:focus {
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1) !important;
        }
    </style>
    <script>
        // File preview for Draft Files upload
        document.addEventListener('DOMContentLoaded', function() {
            const draftFileInput = document.getElementById('draftFileInput');
            if (draftFileInput) {
                draftFileInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    const preview = document.getElementById('draftFilePreview');
                    const fileName = document.getElementById('draftFileName');
                    const fileSize = document.getElementById('draftFileSize');

                    if (file) {
                        preview.classList.remove('hidden');
                        fileName.textContent = file.name;
                        fileSize.textContent = (file.size / 1024 / 1024).toFixed(2) + ' MB';
                    } else {
                        preview.classList.add('hidden');
                    }
                });
            }
        });
    </script>
    <script>
        window.__initialPublicationStatus = {{ (int) ($pubStatus ?? 1) }};
        document.addEventListener('DOMContentLoaded', function() {
            const abstractTextarea = document.querySelector('#publicationAbstract');
            if (abstractTextarea) {
                ClassicEditor
                    .create(abstractTextarea, {
                        toolbar: {
                            items: [
                                'heading', '|',
                                'bold', 'italic', '|',
                                'bulletedList', 'numberedList', '|',
                                'outdent', 'indent', '|',
                                'link', 'blockQuote', 'insertTable', '|',
                                'undo', 'redo'
                            ]
                        }
                    })
                    .then(editor => {
                        window.publicationAbstractEditor = editor;
                        if (window.__initialPublicationStatus === 3) {
                            editor.enableReadOnlyMode('published-lock');
                        }
                        editor.model.document.on('change:data', () => {
                            const html = editor.getData();
                            abstractTextarea.value = html;
                            window.dispatchEvent(new CustomEvent('publication-abstract-changed', {
                                detail: { abstract: html }
                            }));
                        });
                        window.addEventListener('publication-state-updated', (e) => {
                            const pub = e.detail?.publication;
                            if (!pub) return;
                            if (Number(pub.status) === 3) {
                                editor.enableReadOnlyMode('published-lock');
                            } else {
                                editor.disableReadOnlyMode('published-lock');
                            }
                            if (e.detail?.syncEditors) {
                                editor.setData(pub.abstract ?? '');
                                abstractTextarea.value = pub.abstract ?? '';
                            }
                        });
                    })
                    .catch(error => {
                        console.error('CKEditor initialization failed:', error);
                    });
            }
        });
    </script>


    {{-- Keyword Input (Tagify) for Publication Metadata --}}
    <script>
        function keywordInputShow(initialKeywords = [], initialReadOnly = false) {
            const searchUrl = {!! json_encode(route('journal.workflow.publication.keywords.search', ['journal' => $journal->slug, 'submission' => $submission])) !!};
            return {
                tagify: null,
                isReadOnly: Boolean(initialReadOnly),

                init() {
                    window.__publicationKeywords = Array.isArray(initialKeywords) ? initialKeywords : [];

                    if (!document.querySelector('link[href*="tagify"]')) {
                        const link = document.createElement('link');
                        link.rel = 'stylesheet';
                        link.href = 'https://cdn.jsdelivr.net/npm/@yaireo/tagify/dist/tagify.css';
                        document.head.appendChild(link);
                    }

                    if (!window.Tagify) {
                        const script = document.createElement('script');
                        script.src = 'https://cdn.jsdelivr.net/npm/@yaireo/tagify';
                        script.onload = () => this.initializeTagify(initialKeywords);
                        document.head.appendChild(script);
                    } else {
                        this.initializeTagify(initialKeywords);
                    }

                    window.addEventListener('publication-state-updated', (e) => {
                        const pub = e.detail?.publication;
                        if (!pub) return;
                        this.isReadOnly = Number(pub.status) === 3;
                        if (this.tagify) {
                            if (e.detail?.syncEditors) {
                                const kws = Array.isArray(pub.keywords) ? pub.keywords : [];
                                this.tagify.setReadonly(false);
                                this.tagify.removeAllTags();
                                if (kws.length > 0) {
                                    this.tagify.addTags(kws);
                                }
                                window.__publicationKeywords = kws;
                            }
                            this.tagify.setReadonly(this.isReadOnly);
                        }
                    });
                },

                initializeTagify(initialKeywords) {
                    const input = this.$refs.keywordInput;
                    if (!input) return;

                    this.tagify = new Tagify(input, {
                        delimiters: ",|Enter",
                        maxTags: 20,
                        dropdown: {
                            enabled: 1,
                            maxItems: 10,
                            classname: "tagify__dropdown",
                            closeOnSelect: true
                        },
                        whitelist: [],
                        enforceWhitelist: false,
                        editTags: {
                            clicks: 1,
                            keepInvalid: false
                        }
                    });

                    if (initialKeywords && initialKeywords.length > 0) {
                        this.tagify.addTags(initialKeywords);
                    }

                    if (this.isReadOnly) {
                        this.tagify.setReadonly(true);
                    }

                    let controller;
                    this.tagify.on('input', (e) => {
                        if (this.isReadOnly) return;
                        const value = e.detail.value;
                        this.tagify.settings.whitelist.length = 0;

                        if (value.length < 2) return;

                        controller && controller.abort();
                        controller = new AbortController();

                        fetch(`${searchUrl}?query=${encodeURIComponent(value)}`, {
                                headers: { 'Accept': 'application/json' },
                                signal: controller.signal
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (Array.isArray(data)) {
                                    this.tagify.settings.whitelist = data.map(k => k.content);
                                    this.tagify.dropdown.show(value);
                                }
                            })
                            .catch(err => {
                                if (err.name !== 'AbortError') {
                                    console.error('Keyword fetch error:', err);
                                }
                            });
                    });

                    this.tagify.on('add remove', () => {
                        this.updateHiddenInputs();
                    });

                    this.updateHiddenInputs();
                },

                updateHiddenInputs() {
                    const tags = this.tagify ? this.tagify.value : [];
                    const values = tags.map(tag => tag.value);
                    window.__publicationKeywords = values;
                    window.dispatchEvent(new CustomEvent('publication-keywords-changed', {
                        detail: { keywords: values }
                    }));

                    const form = this.$refs.keywordInput?.closest('form');
                    if (!form) return;

                    form.querySelectorAll('input[name^="keywords["]').forEach(input => input.remove());

                    tags.forEach((tag, index) => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = `keywords[${index}]`;
                        input.value = tag.value;
                        form.appendChild(input);
                    });
                }
            }
        }
    </script>

    {{-- Funding Manager Alpine.js Component --}}
    <script>
        function fundingManager(initialFunders) {
            return {
                funders: Array.isArray(initialFunders) ? initialFunders : [],

                addFunder() {
                    this.funders.push({ funder_name: '', funder_doi: '', award_number: '' });
                },

                removeFunder(index) {
                    this.funders.splice(index, 1);
                },
            };
        }
    </script>

</x-app-layout>
