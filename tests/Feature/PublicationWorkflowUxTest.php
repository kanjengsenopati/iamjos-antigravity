<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\Journal;
use App\Models\Keyword;
use App\Models\Publication;
use App\Models\PublicationGalley;
use App\Models\Role;
use App\Models\Section;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\SubmissionLog;
use App\Models\User;
use App\Services\DoiService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicationWorkflowUxTest extends TestCase
{
    use RefreshDatabase;

    protected Journal $journal;
    protected Section $section;
    protected Issue $futureIssue;
    protected Issue $backIssue;
    protected User $editor;
    protected User $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => RolesAndPermissionsSeeder::class]);

        $this->journal = Journal::factory()->create([
            'enabled' => true,
            'doi_enabled' => true,
            'doi_prefix' => '10.1234',
            'doi_objects' => ['articles'],
            'doi_suffix_type' => 'manual',
        ]);

        $this->section = Section::factory()->create([
            'journal_id' => $this->journal->id,
            'is_active' => true,
        ]);

        $this->futureIssue = Issue::factory()->create([
            'journal_id' => $this->journal->id,
            'volume' => 10,
            'number' => 1,
            'year' => (int) now()->addYear()->format('Y'),
            'title' => 'Future Issue Vol 10',
            'is_published' => false,
            'published_at' => null,
            'url_path' => 'future-issue-v10',
            'seq_id' => 101,
        ]);

        $this->backIssue = Issue::factory()->create([
            'journal_id' => $this->journal->id,
            'volume' => 9,
            'number' => 2,
            'year' => (int) now()->subYear()->format('Y'),
            'title' => 'Back Issue Vol 9',
            'is_published' => true,
            'published_at' => now()->subDay(),
            'url_path' => 'back-issue-v9',
            'seq_id' => 102,
        ]);

        $this->editor = User::factory()->create();
        $this->editor->assignRole('Editor');
        $editorRole = Role::withoutGlobalScope('journal')
            ->where('name', 'Editor')
            ->whereNull('journal_id')
            ->firstOrFail();
        $this->editor->journalRoles()->create([
            'journal_id' => $this->journal->id,
            'role_id' => $editorRole->id,
        ]);

        $this->author = User::factory()->create();
        $this->author->assignRole('Author');
        $authorRole = Role::withoutGlobalScope('journal')
            ->where('name', 'Author')
            ->whereNull('journal_id')
            ->firstOrFail();
        $this->author->journalRoles()->create([
            'journal_id' => $this->journal->id,
            'role_id' => $authorRole->id,
        ]);
    }

    /**
     * Helper to create a submission and its initial publication.
     *
     * @return array{0: Submission, 1: Publication}
     */
    protected function makeSubmission(array $subOverrides = [], array $pubOverrides = []): array
    {
        $submission = Submission::factory()->create(array_merge([
            'journal_id' => $this->journal->id,
            'section_id' => $this->section->id,
            'user_id' => $this->author->id,
            'issue_id' => null,
            'status' => Submission::STATUS_IN_PRODUCTION,
            'stage' => Submission::STAGE_PRODUCTION,
            'stage_id' => Submission::STAGE_ID_PRODUCTION,
            'published_at' => null,
        ], $subOverrides));

        \App\Models\EditorialAssignment::create([
            'submission_id' => $submission->id,
            'user_id' => $this->editor->id,
            'assigned_by' => $this->editor->id,
            'role' => 'editor',
            'is_active' => true,
            'date_assigned' => now(),
        ]);

        $publication = Publication::factory()->create(array_merge([
            'submission_id' => $submission->id,
            'section_id' => $this->section->id,
            'issue_id' => $submission->issue_id,
            'version' => 1,
            'status' => Publication::STATUS_QUEUED,
            'title' => $submission->title,
            'date_published' => null,
        ], $pubOverrides));

        return [$submission, $publication];
    }

    public function test_route_binding_redirects_slug_to_seq_id_on_get_but_not_on_post_put_delete_for_submission_and_issue(): void
    {
        [$submission, $publication] = $this->makeSubmission();
        $contributor = SubmissionAuthor::factory()->create([
            'submission_id' => $submission->id,
            'publication_id' => $publication->id,
            'given_name' => 'Jane',
            'family_name' => 'Doe',
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'name' => 'Jane Doe',
        ]);

        // GET with submission slug -> 301 redirect to seq_id
        $getSubRes = $this->actingAs($this->editor)->get(route('journal.workflow.show', [
            'journal' => $this->journal->slug,
            'submission' => $submission->slug,
        ]));
        $getSubRes->assertStatus(301);
        $this->assertStringContainsString((string) $submission->seq_id, (string) $getSubRes->headers->get('Location'));

        // GET with issue url_path -> 301 redirect to seq_id
        $getIssueRes = $this->actingAs($this->editor)->get(route('journal.issues.show', [
            'journal' => $this->journal->slug,
            'issue' => $this->futureIssue->url_path,
        ]));
        $getIssueRes->assertStatus(301);
        $this->assertStringContainsString((string) $this->futureIssue->seq_id, (string) $getIssueRes->headers->get('Location'));

        // POST with submission slug -> 200 (NOT 301 or 405)
        $postRes = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.references.update', [
                'journal' => $this->journal->slug,
                'submission' => $submission->slug,
            ]),
            ['references' => "Ref 1\nRef 2", 'publication_id' => $publication->id]
        );
        $postRes->assertStatus(200)->assertJsonPath('success', true);
        $this->assertSame("Ref 1\nRef 2", $publication->fresh()->references);

        // PUT with submission slug -> 200
        $putRes = $this->actingAs($this->editor)->putJson(
            route('journal.workflow.publication.contributor.update', [
                'journal' => $this->journal->slug,
                'submission' => $submission->slug,
                'author' => $contributor->id,
            ]),
            [
                'publication_id' => $publication->id,
                'given_name' => 'Janet',
                'family_name' => 'Smith',
                'email' => 'janet@example.com',
                'include_in_browse' => true,
            ]
        );
        $putRes->assertStatus(200)->assertJsonPath('success', true);
        $this->assertSame('Janet', $contributor->fresh()->given_name);

        // DELETE with submission slug -> 200
        $delRes = $this->actingAs($this->editor)->deleteJson(
            route('journal.workflow.publication.contributor.destroy', [
                'journal' => $this->journal->slug,
                'submission' => $submission->slug,
                'author' => $contributor->id,
            ]),
            ['publication_id' => $publication->id]
        );
        $delRes->assertStatus(200)->assertJsonPath('success', true);
        $this->assertDatabaseMissing('submission_authors', ['id' => $contributor->id]);

        // POST issue publish with url_path -> 302 (NOT 301 or 405)
        $issuePublishRes = $this->actingAs($this->editor)->post(
            route('journal.issues.publish', [
                'journal' => $this->journal->slug,
                'issue' => $this->futureIssue->url_path,
            ])
        );
        $issuePublishRes->assertStatus(302);
        $this->assertTrue((bool) $this->futureIssue->fresh()->is_published);
    }

    public function test_workflow_view_renders_ojs3x_publication_ux_elements_and_uses_seq_id_routes(): void
    {
        [$submission] = $this->makeSubmission(['title' => 'OJS 3.x UX Alignment Test']);

        $response = $this->actingAs($this->editor)->get(route('journal.workflow.show', [
            'journal' => $this->journal->slug,
            'submission' => $submission,
        ]));

        $response->assertStatus(200);
        $html = $response->getContent();
        $decodedHtml = html_entity_decode($html, ENT_QUOTES, 'UTF-8');

        $response->assertSee('Schedule For Publication', false);
        $response->assertSee('Assign to Issue', false);
        $response->assertSee('Future Issues', false);
        $response->assertSee('Back Issues', false);
        $response->assertSee('Create New Version', false);
        $response->assertSee('Custom DOI Suffix', false);

        // Controller-supplied grouped issue options preserved (not overwritten)
        $this->assertStringContainsString('"group":"future"', $decodedHtml);
        $this->assertStringContainsString('"group":"back"', $decodedHtml);

        // Authenticated web keyword search route used instead of /api/keywords
        $expectedKeywordUrl = route('journal.workflow.publication.keywords.search', [
            'journal' => $this->journal->slug,
            'submission' => $submission,
        ]);
        $this->assertStringContainsString($expectedKeywordUrl, str_replace('\/', '/', $decodedHtml));
        $this->assertStringNotContainsString('/api/keywords', $decodedHtml);

        // Publication & galley URLs use seq_id, never submission->slug
        $this->assertStringNotContainsString("/{$submission->slug}/publication", $decodedHtml);
        $this->assertStringNotContainsString("/{$submission->slug}/galley", $decodedHtml);

        // No nested unschedule form or misleading galley blocker inside publication tab
        $this->assertStringNotContainsString('Required for Publication', $decodedHtml);
    }

    public function test_author_view_hides_publication_tab_and_blocks_publication_endpoints(): void
    {
        [$submission, $publication] = $this->makeSubmission();

        $viewRes = $this->actingAs($this->author)->get(route('journal.submissions.show', [
            'journal' => $this->journal->slug,
            'submission' => $submission,
        ]));
        $viewRes->assertStatus(200);
        $viewRes->assertDontSee('Assign to Issue', false);
        $viewRes->assertDontSee('Permissions & Disclosure', false);

        $postRes = $this->actingAs($this->author)->postJson(
            route('journal.workflow.publication.title.update', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            ['publication_id' => $publication->id, 'title' => 'Hijacked Title']
        );
        $postRes->assertStatus(403);
    }

    public function test_step1_assign_issue_only_sets_issue_without_scheduling_and_returns_open_publish_modal(): void
    {
        [$submission, $publication] = $this->makeSubmission();

        $res = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.issue.assign', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            [
                'only_assign_issue' => true,
                'issue_id' => $this->futureIssue->id,
                'publication_id' => $publication->id,
            ]
        );

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('open_publish_modal', true)
            ->assertJsonPath('publication.status', Publication::STATUS_QUEUED)
            ->assertJsonPath('publication.issue_id', $this->futureIssue->id);

        $this->assertSame($this->futureIssue->id, $submission->fresh()->issue_id);
        $this->assertSame(Publication::STATUS_QUEUED, $publication->fresh()->status);
    }

    public function test_step2_publish_validates_ojs3x_prerequisites_without_requiring_galleys(): void
    {
        // 1. Declined submission -> 422
        [$declinedSub, $declinedPub] = $this->makeSubmission([
            'status' => Submission::STATUS_REJECTED,
            'issue_id' => $this->futureIssue->id,
        ], ['issue_id' => $this->futureIssue->id]);

        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.publish', ['journal' => $this->journal->slug, 'submission' => $declinedSub]),
            ['publication_id' => $declinedPub->id]
        )->assertStatus(422)->assertJsonStructure(['requirement_errors']);

        // 2. Review stage -> 422
        [$reviewSub, $reviewPub] = $this->makeSubmission([
            'stage_id' => Submission::STAGE_ID_REVIEW,
            'status' => Submission::STATUS_IN_REVIEW,
            'issue_id' => $this->futureIssue->id,
        ], ['issue_id' => $this->futureIssue->id]);

        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.publish', ['journal' => $this->journal->slug, 'submission' => $reviewSub]),
            ['publication_id' => $reviewPub->id]
        )->assertStatus(422)->assertJsonStructure(['requirement_errors']);

        // 3. No issue_id -> 422
        [$noIssueSub, $noIssuePub] = $this->makeSubmission(['issue_id' => null], ['issue_id' => null]);

        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.publish', ['journal' => $this->journal->slug, 'submission' => $noIssueSub]),
            ['publication_id' => $noIssuePub->id]
        )->assertStatus(422)->assertJsonStructure(['requirement_errors']);

        // 4. Production stage + issue assigned + ZERO galleys -> 200 (OJS 3.x default)
        [$readySub, $readyPub] = $this->makeSubmission([
            'issue_id' => $this->backIssue->id,
        ], ['issue_id' => $this->backIssue->id]);
        $this->assertSame(0, $readySub->galleys()->count());

        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.publish', ['journal' => $this->journal->slug, 'submission' => $readySub]),
            ['publication_id' => $readyPub->id]
        )->assertStatus(200)->assertJsonPath('publication.status', Publication::STATUS_PUBLISHED);
    }

    public function test_publish_with_future_issue_schedules_publication(): void
    {
        [$submission, $publication] = $this->makeSubmission([
            'issue_id' => $this->futureIssue->id,
        ], [
            'issue_id' => $this->futureIssue->id,
            'date_published' => null,
        ]);

        $res = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.publish', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            ['publication_id' => $publication->id]
        );

        $res->assertStatus(200)
            ->assertJsonPath('publication.status', Publication::STATUS_SCHEDULED)
            ->assertJsonPath('submission_status', Submission::STATUS_SCHEDULED);

        $this->assertSame(Publication::STATUS_SCHEDULED, $publication->fresh()->status);
        $this->assertSame(Submission::STATUS_SCHEDULED, $submission->fresh()->status);
    }

    public function test_publish_with_back_issue_or_past_date_or_immediate_flag_publishes_immediately(): void
    {
        // A. Back Issue
        [$sub1, $pub1] = $this->makeSubmission([
            'issue_id' => $this->backIssue->id,
        ], ['issue_id' => $this->backIssue->id]);

        $res1 = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.publish', ['journal' => $this->journal->slug, 'submission' => $sub1]),
            ['publication_id' => $pub1->id]
        );

        $res1->assertStatus(200)
            ->assertJsonPath('publication.status', Publication::STATUS_PUBLISHED)
            ->assertJsonPath('submission_status', Submission::STATUS_PUBLISHED);

        $pub1Fresh = $pub1->fresh();
        $this->assertNotNull($pub1Fresh->date_published);
        $this->assertNotNull($pub1Fresh->copyright_holder);
        $this->assertNotNull($pub1Fresh->copyright_year);
        $this->assertDatabaseHas('submission_logs', [
            'submission_id' => $sub1->id,
            'event_type' => SubmissionLog::EVENT_PUBLISHED,
        ]);

        // B. Future Issue with immediate=true
        [$sub2, $pub2] = $this->makeSubmission([
            'issue_id' => $this->futureIssue->id,
            'status' => Submission::STATUS_SCHEDULED,
        ], [
            'issue_id' => $this->futureIssue->id,
            'status' => Publication::STATUS_SCHEDULED,
        ]);

        $res2 = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.publish', ['journal' => $this->journal->slug, 'submission' => $sub2]),
            ['publication_id' => $pub2->id, 'immediate' => true]
        );

        $res2->assertStatus(200)
            ->assertJsonPath('publication.status', Publication::STATUS_PUBLISHED)
            ->assertJsonPath('submission_status', Submission::STATUS_PUBLISHED);
    }

    public function test_unschedule_reverts_scheduled_publication_and_optionally_clears_issue(): void
    {
        [$submission, $publication] = $this->makeSubmission([
            'issue_id' => $this->futureIssue->id,
            'status' => Submission::STATUS_SCHEDULED,
        ], [
            'issue_id' => $this->futureIssue->id,
            'status' => Publication::STATUS_SCHEDULED,
        ]);

        // Unschedule keeping issue_id
        $res1 = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.unschedule', ['journal' => $this->journal->slug, 'submission' => $submission]),
            ['publication_id' => $publication->id, 'clear_issue' => false]
        );
        $res1->assertStatus(200)
            ->assertJsonPath('publication.status', Publication::STATUS_QUEUED)
            ->assertJsonPath('submission_status', Submission::STATUS_IN_PRODUCTION)
            ->assertJsonPath('publication.issue_id', $this->futureIssue->id);

        // Re-schedule then unschedule with clear_issue=true
        $publication->update(['status' => Publication::STATUS_SCHEDULED]);
        $submission->update(['status' => Submission::STATUS_SCHEDULED]);

        $res2 = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.unschedule', ['journal' => $this->journal->slug, 'submission' => $submission]),
            ['publication_id' => $publication->id, 'clear_issue' => true]
        );
        $res2->assertStatus(200)
            ->assertJsonPath('publication.status', Publication::STATUS_QUEUED)
            ->assertJsonPath('publication.issue_id', null);

        $this->assertNull($submission->fresh()->issue_id);
    }

    public function test_unpublish_reverts_published_version_to_queued_and_updates_submission_status(): void
    {
        [$submission, $publication] = $this->makeSubmission([
            'issue_id' => $this->backIssue->id,
            'status' => Submission::STATUS_PUBLISHED,
            'published_at' => now(),
        ], [
            'issue_id' => $this->backIssue->id,
            'status' => Publication::STATUS_PUBLISHED,
            'date_published' => now(),
        ]);

        $res = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.unpublish', ['journal' => $this->journal->slug, 'submission' => $submission]),
            ['publication_id' => $publication->id]
        );

        $res->assertStatus(200)
            ->assertJsonPath('publication.status', Publication::STATUS_QUEUED)
            ->assertJsonPath('submission_status', Submission::STATUS_IN_PRODUCTION);

        $this->assertNull($submission->fresh()->published_at);
    }

    public function test_create_version_and_show_version_lifecycle(): void
    {
        [$submission, $v1] = $this->makeSubmission([
            'issue_id' => $this->backIssue->id,
            'status' => Submission::STATUS_PUBLISHED,
            'published_at' => now(),
        ], [
            'issue_id' => $this->backIssue->id,
            'version' => 1,
            'status' => Publication::STATUS_PUBLISHED,
            'date_published' => now(),
        ]);

        SubmissionAuthor::factory()->create([
            'submission_id' => $submission->id,
            'publication_id' => $v1->id,
            'given_name' => 'Alice',
            'family_name' => 'Writer',
            'first_name' => 'Alice',
            'last_name' => 'Writer',
            'name' => 'Alice Writer',
        ]);

        $createRes = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.version.store', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ])
        );

        $createRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('publication.version', 2)
            ->assertJsonPath('publication.status', Publication::STATUS_QUEUED)
            ->assertJsonCount(2, 'versions')
            ->assertJsonCount(1, 'authors');

        $v2Id = $createRes->json('publication.id');
        $this->assertSame(Publication::STATUS_PUBLISHED, $v1->fresh()->status);

        // Show v1
        $this->actingAs($this->editor)->getJson(
            route('journal.workflow.publication.version.show', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
                'publication' => $v1->id,
            ])
        )->assertStatus(200)->assertJsonPath('publication.version', 1);

        // Show v2
        $this->actingAs($this->editor)->getJson(
            route('journal.workflow.publication.version.show', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
                'publication' => $v2Id,
            ])
        )->assertStatus(200)->assertJsonPath('publication.version', 2);

        // Mismatched submission -> 404
        [$otherSub] = $this->makeSubmission();
        $this->actingAs($this->editor)->getJson(
            route('journal.workflow.publication.version.show', [
                'journal' => $this->journal->slug,
                'submission' => $otherSub,
                'publication' => $v1->id,
            ])
        )->assertStatus(404);
    }

    public function test_ajax_update_title_abstract_and_syncs_latest_version_to_submission(): void
    {
        [$submission, $publication] = $this->makeSubmission();

        $res = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.title.update', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            [
                'publication_id' => $publication->id,
                'title' => 'Updated Research Title',
                'subtitle' => 'A Novel Approach',
                'abstract' => '<p>Detailed abstract content for Google Scholar.</p>',
            ]
        );

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('publication.title', 'Updated Research Title')
            ->assertJsonStructure(['seo_analysis' => ['score', 'status', 'checks']]);

        $this->assertSame('Updated Research Title', $submission->fresh()->title);
        $this->assertSame('A Novel Approach', $publication->fresh()->subtitle);
    }

    public function test_ajax_update_metadata_and_clearing_all_keywords(): void
    {
        [$submission, $publication] = $this->makeSubmission();

        // Add keywords
        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.metadata.update', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            ['publication_id' => $publication->id, 'keywords' => ['AI', 'OJS 3']]
        )->assertStatus(200)
            ->assertJsonCount(2, 'publication.keywords');

        $this->assertSame(2, $submission->keywords()->count());

        // Clear all keywords with empty array
        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.metadata.update', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            ['publication_id' => $publication->id, 'keywords' => []]
        )->assertStatus(200)
            ->assertJsonCount(0, 'publication.keywords');

        $this->assertSame(0, $submission->keywords()->count());
        $this->assertNull($publication->fresh()->keywords);
    }

    public function test_keywords_autocomplete_route_is_accessible_via_web_session(): void
    {
        [$submission] = $this->makeSubmission();
        Keyword::create(['content' => 'Artificial Intelligence']);
        Keyword::create(['content' => 'Biomedical Informatics']);

        $res = $this->actingAs($this->editor)->getJson(
            route('journal.workflow.publication.keywords.search', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
                'query' => 'Artif',
            ])
        );

        $res->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonFragment(['content' => 'Artificial Intelligence']);
    }

    public function test_ajax_update_references_and_license_with_funding_info(): void
    {
        [$submission, $publication] = $this->makeSubmission();

        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.references.update', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            [
                'publication_id' => $publication->id,
                'references' => "Smith J. (2025). Journal of Testing.",
            ]
        )->assertStatus(200)
            ->assertJsonPath('publication.references', 'Smith J. (2025). Journal of Testing.');

        $funders = [
            [
                'funder_name' => 'National Science Foundation',
                'funder_doi' => '10.13039/100000001',
                'award_number' => 'NSF-2026-01',
            ],
        ];

        $licenseRes = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.license.update', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            [
                'publication_id' => $publication->id,
                'copyright_holder' => 'The Authors',
                'copyright_year' => 2026,
                'license_url' => 'https://creativecommons.org/licenses/by/4.0/',
                'funding_info' => json_encode($funders),
            ]
        );

        $licenseRes->assertStatus(200)
            ->assertJsonPath('publication.copyright_holder', 'The Authors')
            ->assertJsonPath('publication.copyright_year', 2026)
            ->assertJsonPath('publication.funding_info.0.funder_name', 'National Science Foundation');
    }

    public function test_ajax_contributors_crud_boolean_flags_and_reorder(): void
    {
        [$submission, $publication] = $this->makeSubmission();

        // Store contributor with apostrophe & include_in_browse = false
        $storeRes = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.contributor.store', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            [
                'publication_id' => $publication->id,
                'given_name' => "O'Connor",
                'family_name' => 'Liam',
                'email' => 'liam@example.com',
                'affiliation' => "Queen's University",
                'is_corresponding' => true,
                'include_in_browse' => false,
            ]
        );

        $storeRes->assertStatus(200)
            ->assertJsonPath('authors.0.given_name', "O'Connor")
            ->assertJsonPath('authors.0.is_corresponding', true)
            ->assertJsonPath('authors.0.include_in_browse', false);

        $author1Id = $storeRes->json('authors.0.id');

        // Store second contributor
        $storeRes2 = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.contributor.store', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            [
                'publication_id' => $publication->id,
                'given_name' => 'Maya',
                'family_name' => 'Lin',
                'email' => 'maya@example.com',
                'is_corresponding' => false,
                'include_in_browse' => true,
            ]
        )->assertStatus(200);

        $author2Id = $storeRes2->json('authors.1.id');

        // Update contributor keeping include_in_browse false
        $this->actingAs($this->editor)->putJson(
            route('journal.workflow.publication.contributor.update', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
                'author' => $author2Id,
            ]),
            [
                'publication_id' => $publication->id,
                'given_name' => 'Maya',
                'family_name' => 'Lin-Updated',
                'email' => 'maya@example.com',
                'is_corresponding' => false,
                'include_in_browse' => false,
            ]
        )->assertStatus(200)
            ->assertJsonPath('authors.1.family_name', 'Lin-Updated')
            ->assertJsonPath('authors.1.include_in_browse', false);

        // Reorder contributors
        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.contributors.reorder', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            [
                'publication_id' => $publication->id,
                'order' => [$author2Id, $author1Id],
            ]
        )->assertStatus(200)
            ->assertJsonPath('authors.0.id', $author2Id)
            ->assertJsonPath('authors.1.id', $author1Id);

        // Delete contributor
        $this->actingAs($this->editor)->deleteJson(
            route('journal.workflow.publication.contributor.destroy', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
                'author' => $author1Id,
            ]),
            ['publication_id' => $publication->id]
        )->assertStatus(200)->assertJsonCount(1, 'authors');
    }

    public function test_ajax_issue_tab_save_and_identifiers_doi_suffix(): void
    {
        [$submission, $publication] = $this->makeSubmission();

        $issueRes = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.issue.assign', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            [
                'publication_id' => $publication->id,
                'issue_id' => $this->futureIssue->id,
                'section_id' => $this->section->id,
                'pages' => '15-29',
                'url_path' => 'custom-article-path',
                'date_published' => now()->addMonth()->format('Y-m-d'),
            ]
        );

        $issueRes->assertStatus(200)
            ->assertJsonPath('publication.pages', '15-29')
            ->assertJsonPath('publication.url_path', 'custom-article-path');

        // Custom DOI suffix
        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.doi.suffix', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            [
                'publication_id' => $publication->id,
                'doi_suffix' => 'custom.001',
            ]
        )->assertStatus(200)->assertJsonPath('publication.doi_suffix', 'custom.001');

        // Assign DOI using custom suffix
        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.doi.assign', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            ['publication_id' => $publication->id]
        )->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('doi', '10.1234/custom.001');

        // Suffix cannot be changed once DOI is assigned
        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.doi.suffix', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            [
                'publication_id' => $publication->id,
                'doi_suffix' => 'another.002',
            ]
        )->assertStatus(422);
    }

    public function test_published_version_is_locked_with_403_across_publication_and_galley_mutations(): void
    {
        Storage::fake('local');

        [$submission, $publication] = $this->makeSubmission([
            'issue_id' => $this->backIssue->id,
            'status' => Submission::STATUS_PUBLISHED,
            'published_at' => now(),
        ], [
            'issue_id' => $this->backIssue->id,
            'status' => Publication::STATUS_PUBLISHED,
            'date_published' => now(),
        ]);

        $author = SubmissionAuthor::factory()->create([
            'submission_id' => $submission->id,
            'publication_id' => $publication->id,
            'given_name' => 'Locked',
            'family_name' => 'Author',
            'first_name' => 'Locked',
            'last_name' => 'Author',
            'name' => 'Locked Author',
        ]);

        $galley = PublicationGalley::create([
            'submission_id' => $submission->id,
            'label' => 'PDF',
            'locale' => 'en',
            'is_remote' => true,
            'url_remote' => 'https://example.com/test.pdf',
            'seq' => 0,
        ]);

        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.title.update', ['journal' => $this->journal->slug, 'submission' => $submission]),
            ['publication_id' => $publication->id, 'title' => 'Blocked']
        )->assertStatus(403);

        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.metadata.update', ['journal' => $this->journal->slug, 'submission' => $submission]),
            ['publication_id' => $publication->id, 'keywords' => ['blocked']]
        )->assertStatus(403);

        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.references.update', ['journal' => $this->journal->slug, 'submission' => $submission]),
            ['publication_id' => $publication->id, 'references' => 'Blocked']
        )->assertStatus(403);

        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.license.update', ['journal' => $this->journal->slug, 'submission' => $submission]),
            ['publication_id' => $publication->id, 'copyright_holder' => 'Blocked']
        )->assertStatus(403);

        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.contributor.store', ['journal' => $this->journal->slug, 'submission' => $submission]),
            ['publication_id' => $publication->id, 'given_name' => 'A', 'family_name' => 'B', 'email' => 'ab@example.com']
        )->assertStatus(403);

        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.contributors.reorder', ['journal' => $this->journal->slug, 'submission' => $submission]),
            ['publication_id' => $publication->id, 'order' => [$author->id]]
        )->assertStatus(403);

        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.issue.assign', ['journal' => $this->journal->slug, 'submission' => $submission]),
            ['publication_id' => $publication->id, 'issue_id' => $this->futureIssue->id]
        )->assertStatus(403);

        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.doi.assign', ['journal' => $this->journal->slug, 'submission' => $submission]),
            ['publication_id' => $publication->id]
        )->assertStatus(403);

        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.doi.clear', ['journal' => $this->journal->slug, 'submission' => $submission]),
            ['publication_id' => $publication->id]
        )->assertStatus(403);

        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.doi.suffix', ['journal' => $this->journal->slug, 'submission' => $submission]),
            ['publication_id' => $publication->id, 'doi_suffix' => 'blocked']
        )->assertStatus(403);

        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.galley.store', ['journal' => $this->journal->slug, 'submission' => $submission]),
            [
                'label' => 'PDF',
                'locale' => 'en',
                'is_remote' => false,
                'file' => UploadedFile::fake()->create('test.pdf', 100, 'application/pdf'),
            ]
        )->assertStatus(403);

        $this->actingAs($this->editor)->deleteJson(
            route('journal.workflow.galley.destroy', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
                'galley' => $galley->id,
            ])
        )->assertStatus(403);
    }

    public function test_issue_controller_publish_and_unpublish_sync_publications_table(): void
    {
        [$submission, $publication] = $this->makeSubmission([
            'issue_id' => $this->futureIssue->id,
            'status' => Submission::STATUS_SCHEDULED,
        ], [
            'issue_id' => $this->futureIssue->id,
            'status' => Publication::STATUS_SCHEDULED,
        ]);

        // Publish issue -> submission and publication become Published
        $this->actingAs($this->editor)->post(
            route('journal.issues.publish', [
                'journal' => $this->journal->slug,
                'issue' => $this->futureIssue,
            ])
        )->assertStatus(302);

        $this->assertSame(Publication::STATUS_PUBLISHED, $publication->fresh()->status);
        $this->assertSame(Submission::STATUS_PUBLISHED, $submission->fresh()->status);

        // Unpublish issue -> submission and publication revert to Scheduled
        $this->actingAs($this->editor)->post(
            route('journal.issues.unpublish', [
                'journal' => $this->journal->slug,
                'issue' => $this->futureIssue,
            ])
        )->assertStatus(302);

        $this->assertSame(Publication::STATUS_SCHEDULED, $publication->fresh()->status);
        $this->assertSame(Submission::STATUS_SCHEDULED, $submission->fresh()->status);
    }

    public function test_published_submission_renders_http_200_for_editor_and_author_views(): void
    {
        [$submission, $publication] = $this->makeSubmission([
            'issue_id' => $this->backIssue->id,
            'status' => Submission::STATUS_PUBLISHED,
            'published_at' => now(),
        ], [
            'issue_id' => $this->backIssue->id,
            'status' => Publication::STATUS_PUBLISHED,
            'date_published' => now(),
            'doi' => '10.1234/published.001',
            'doi_suffix' => 'published.001',
        ]);

        // Editor workflow view must return 200 (never 500 RouteNotFoundException)
        $this->actingAs($this->editor)->get(route('journal.workflow.show', [
            'journal' => $this->journal->slug,
            'submission' => $submission,
        ]))->assertStatus(200);

        // Author submissions view must return 200
        $this->actingAs($this->author)->get(route('journal.submissions.show', [
            'journal' => $this->journal->slug,
            'submission' => $submission,
        ]))->assertStatus(200);
    }

    public function test_create_new_version_succeeds_when_v1_has_doi_assigned(): void
    {
        [$submission, $v1] = $this->makeSubmission([
            'issue_id' => $this->backIssue->id,
            'status' => Submission::STATUS_PUBLISHED,
            'published_at' => now(),
        ], [
            'issue_id' => $this->backIssue->id,
            'version' => 1,
            'status' => Publication::STATUS_PUBLISHED,
            'date_published' => now(),
            'doi' => '10.1234/v1.doi.001',
            'doi_suffix' => 'v1.doi.001',
            'doi_status' => 'deposited',
            'crossref_batch_id' => 'batch-123',
        ]);

        $res = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.version.store', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ])
        );

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('publication.version', 2)
            ->assertJsonPath('publication.status', Publication::STATUS_QUEUED)
            ->assertJsonPath('publication.doi', null)
            ->assertJsonPath('publication.doi_suffix', null);

        $v2 = Publication::findOrFail($res->json('publication.id'));
        $this->assertNull($v2->doi);
        $this->assertNull($v2->doi_suffix);
        $this->assertSame('10.1234/v1.doi.001', $v1->fresh()->doi);
        $this->assertSame('v1.doi.001', $v1->fresh()->doi_suffix);
    }

    public function test_cross_version_contributor_idor_cannot_mutate_delete_or_reorder_published_v1_author(): void
    {
        [$submission, $v1] = $this->makeSubmission([
            'issue_id' => $this->backIssue->id,
            'status' => Submission::STATUS_PUBLISHED,
            'published_at' => now(),
        ], [
            'issue_id' => $this->backIssue->id,
            'version' => 1,
            'status' => Publication::STATUS_PUBLISHED,
            'date_published' => now(),
        ]);

        $v1Author = SubmissionAuthor::factory()->create([
            'submission_id' => $submission->id,
            'publication_id' => $v1->id,
            'given_name' => 'Immutable',
            'family_name' => 'Author',
            'first_name' => 'Immutable',
            'last_name' => 'Author',
            'name' => 'Immutable Author',
            'email' => 'immutable@example.com',
            'sort_order' => 0,
        ]);

        $v2Res = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.version.store', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ])
        )->assertStatus(200);

        $v2Id = $v2Res->json('publication.id');
        $v2AuthorId = $v2Res->json('authors.0.id');
        $this->assertNotSame($v1Author->id, $v2AuthorId);

        // Attempt to update v1 author using v2 publication_id -> rejected
        $this->actingAs($this->editor)->putJson(
            route('journal.workflow.publication.contributor.update', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
                'author' => $v1Author->id,
            ]),
            [
                'publication_id' => $v2Id,
                'given_name' => 'Hacked',
                'family_name' => 'Name',
                'email' => 'immutable@example.com',
            ]
        )->assertStatus(404);
        $this->assertSame('Immutable', $v1Author->fresh()->given_name);

        // Attempt to delete v1 author using v2 publication_id -> rejected
        $this->actingAs($this->editor)->deleteJson(
            route('journal.workflow.publication.contributor.destroy', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
                'author' => $v1Author->id,
            ]),
            ['publication_id' => $v2Id]
        )->assertStatus(404);
        $this->assertDatabaseHas('submission_authors', ['id' => $v1Author->id]);

        // Attempt to reorder v1 author using v2 publication_id -> 422 and v1 untouched
        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.contributors.reorder', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            [
                'publication_id' => $v2Id,
                'order' => [$v1Author->id, $v2AuthorId],
            ]
        )->assertStatus(422);

        $this->assertSame($v1->id, $v1Author->fresh()->publication_id);
        $this->assertSame(0, $v1Author->fresh()->sort_order);
    }

    public function test_clearing_issue_id_on_scheduled_publication_resets_both_publication_and_submission_status(): void
    {
        [$submission, $publication] = $this->makeSubmission([
            'issue_id' => $this->futureIssue->id,
            'status' => Submission::STATUS_SCHEDULED,
        ], [
            'issue_id' => $this->futureIssue->id,
            'status' => Publication::STATUS_SCHEDULED,
        ]);

        $res = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.issue.assign', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            [
                'publication_id' => $publication->id,
                'issue_id' => null,
            ]
        );

        $res->assertStatus(200)
            ->assertJsonPath('publication.status', Publication::STATUS_QUEUED)
            ->assertJsonPath('publication.issue_id', null)
            ->assertJsonPath('submission_status', Submission::STATUS_IN_PRODUCTION);

        $this->assertSame(Publication::STATUS_QUEUED, $publication->fresh()->status);
        $this->assertSame(Submission::STATUS_IN_PRODUCTION, $submission->fresh()->status);
        $this->assertNull($submission->fresh()->issue_id);
    }

    public function test_issue_controller_publish_does_not_publish_unscheduled_queued_v2_draft(): void
    {
        [$submission, $v1] = $this->makeSubmission([
            'issue_id' => $this->futureIssue->id,
            'status' => Submission::STATUS_SCHEDULED,
        ], [
            'issue_id' => $this->futureIssue->id,
            'version' => 1,
            'status' => Publication::STATUS_SCHEDULED,
        ]);

        // Create unscheduled v2 draft (inherits issue_id from v1 with STATUS_QUEUED)
        $v2 = $v1->createNewVersion();
        $this->assertSame($this->futureIssue->id, $v2->issue_id);
        $this->assertSame(Publication::STATUS_QUEUED, $v2->status);

        // Also create a second submission assigned to the issue in Step 1 only (STATUS_QUEUED, not scheduled)
        [$unscheduledSub, $unscheduledPub] = $this->makeSubmission([
            'issue_id' => $this->futureIssue->id,
            'status' => Submission::STATUS_IN_PRODUCTION,
        ], [
            'issue_id' => $this->futureIssue->id,
            'version' => 1,
            'status' => Publication::STATUS_QUEUED,
        ]);

        $this->actingAs($this->editor)->post(
            route('journal.issues.publish', [
                'journal' => $this->journal->slug,
                'issue' => $this->futureIssue,
            ])
        )->assertStatus(302);

        $this->assertSame(Publication::STATUS_PUBLISHED, $v1->fresh()->status);
        $this->assertSame(Submission::STATUS_PUBLISHED, $submission->fresh()->status);
        $this->assertSame(Publication::STATUS_QUEUED, $v2->fresh()->status);
        $this->assertSame(Publication::STATUS_QUEUED, $unscheduledPub->fresh()->status);
        $this->assertSame(Submission::STATUS_IN_PRODUCTION, $unscheduledSub->fresh()->status);
    }

    public function test_custom_doi_suffix_is_honored_by_assign_doi_even_under_default_journal_mode(): void
    {
        $this->journal->update(['doi_suffix_type' => 'default']);

        [$submission, $publication] = $this->makeSubmission();

        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.doi.suffix', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            [
                'publication_id' => $publication->id,
                'doi_suffix' => 'custom.default.001',
            ]
        )->assertStatus(200)
            ->assertJsonPath('publication.doi_suffix', 'custom.default.001');

        $assignRes = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.doi.assign', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            ['publication_id' => $publication->id]
        );

        $assignRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('doi', '10.1234/custom.default.001')
            ->assertJsonPath('doi_suffix', 'custom.default.001');

        $freshPub = $publication->fresh();
        $this->assertSame('10.1234/custom.default.001', $freshPub->doi);
        $this->assertSame('custom.default.001', $freshPub->doi_suffix);
    }

    public function test_keywords_search_escapes_like_wildcards_percent_and_underscore(): void
    {
        [$submission] = $this->makeSubmission();
        Keyword::create(['content' => 'Alpha']);
        Keyword::create(['content' => '100% Pure']);
        Keyword::create(['content' => 'foo_bar']);
        Keyword::create(['content' => 'fooxbar']);

        // '%' must only match literal '%'
        $percentRes = $this->actingAs($this->editor)->getJson(
            route('journal.workflow.publication.keywords.search', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
                'query' => '%',
            ])
        );
        $percentRes->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonFragment(['content' => '100% Pure'])
            ->assertJsonMissing(['content' => 'Alpha']);

        // '_' must only match literal '_'
        $underscoreRes = $this->actingAs($this->editor)->getJson(
            route('journal.workflow.publication.keywords.search', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
                'query' => '_',
            ])
        );
        $underscoreRes->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonFragment(['content' => 'foo_bar'])
            ->assertJsonMissing(['content' => 'fooxbar']);
    }

    public function test_migration_up_and_down_rollback_for_issues_url_path_unique_succeeds(): void
    {
        $originalDefault = DB::getDefaultConnection();
        config([
            'database.connections.sqlite_mig_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);
        DB::purge('sqlite_mig_test');
        DB::setDefaultConnection('sqlite_mig_test');

        try {
            Schema::create('issues', function ($table) {
                $table->uuid('id')->primary();
                $table->uuid('journal_id');
                $table->integer('volume')->default(1);
                $table->integer('number')->default(1);
                $table->integer('year')->default(2026);
                $table->string('title')->nullable();
                $table->boolean('is_published')->default(false);
                $table->timestamp('published_at')->nullable();
                $table->string('cover_path')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });

            $mig1 = require base_path('database/migrations/2026_01_27_101744_add_display_fields_to_issues_table.php');
            $mig2 = require base_path('database/migrations/2026_02_24_220705_modify_url_path_in_issues_table.php');

            $mig1->up();
            DB::table('issues')->insert([
                'id' => '00000000-0000-0000-0000-000000000001',
                'journal_id' => '00000000-0000-0000-0000-000000000010',
                'volume' => 1,
                'number' => 2,
                'year' => 2026,
                'title' => null,
                'url_path' => null,
            ]);

            $mig2->up();

            $this->assertTrue(Schema::hasIndex('issues', 'issues_journal_id_url_path_unique'));
            $this->assertSame(
                'v1-n2-2026',
                DB::table('issues')->where('id', '00000000-0000-0000-0000-000000000001')->value('url_path')
            );

            // Rollback mig2 then mig1 must succeed cleanly without 'no such index'
            $mig2->down();
            $this->assertTrue(Schema::hasIndex('issues', 'issues_journal_id_url_path_unique'));

            $mig1->down();
            $this->assertFalse(Schema::hasColumn('issues', 'url_path'));
        } finally {
            DB::setDefaultConnection($originalDefault);
            DB::purge('sqlite_mig_test');
        }
    }

    public function test_legacy_null_publication_id_and_get_or_create_publication_authors_can_be_updated_reordered_and_deleted(): void
    {
        // Part A: Submission without Publication yet -> getOrCreatePublication() migrates in-place
        $subA = Submission::factory()->create([
            'journal_id' => $this->journal->id,
            'section_id' => $this->section->id,
            'user_id' => $this->author->id,
            'status' => Submission::STATUS_IN_PRODUCTION,
            'stage' => Submission::STAGE_PRODUCTION,
            'stage_id' => Submission::STAGE_ID_PRODUCTION,
        ]);

        \App\Models\EditorialAssignment::create([
            'submission_id' => $subA->id,
            'user_id' => $this->editor->id,
            'assigned_by' => $this->editor->id,
            'role' => 'editor',
            'is_active' => true,
            'date_assigned' => now(),
        ]);

        $a1 = SubmissionAuthor::factory()->create([
            'submission_id' => $subA->id,
            'publication_id' => null,
            'given_name' => 'Legacy',
            'family_name' => 'First',
            'first_name' => 'Legacy',
            'last_name' => 'First',
            'name' => 'Legacy First',
            'email' => 'legacy1@example.com',
            'sort_order' => 0,
        ]);
        $a2 = SubmissionAuthor::factory()->create([
            'submission_id' => $subA->id,
            'publication_id' => null,
            'given_name' => 'Legacy',
            'family_name' => 'Second',
            'first_name' => 'Legacy',
            'last_name' => 'Second',
            'name' => 'Legacy Second',
            'email' => 'legacy2@example.com',
            'sort_order' => 1,
        ]);

        $this->actingAs($this->editor)->get(route('journal.workflow.show', [
            'journal' => $this->journal->slug,
            'submission' => $subA,
        ]))->assertStatus(200);

        $subAV1 = $subA->fresh()->currentPublication;
        $this->assertNotNull($subAV1);
        $this->assertSame($subAV1->id, $a1->fresh()->publication_id);
        $this->assertSame($subA->id, $a1->fresh()->submission_id);
        $this->assertSame(2, SubmissionAuthor::where('submission_id', $subA->id)->count());

        $this->actingAs($this->editor)->putJson(
            route('journal.workflow.publication.contributor.update', [
                'journal' => $this->journal->slug,
                'submission' => $subA,
                'author' => $a1->id,
            ]),
            [
                'publication_id' => $subAV1->id,
                'given_name' => 'LegacyUpdated',
                'family_name' => 'First',
                'email' => 'legacy1@example.com',
            ]
        )->assertStatus(200)->assertJsonPath('authors.0.given_name', 'LegacyUpdated');

        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.contributors.reorder', [
                'journal' => $this->journal->slug,
                'submission' => $subA,
            ]),
            [
                'publication_id' => $subAV1->id,
                'order' => [$a2->id, $a1->id],
            ]
        )->assertStatus(200)->assertJsonPath('authors.0.id', $a2->id);

        $this->actingAs($this->editor)->deleteJson(
            route('journal.workflow.publication.contributor.destroy', [
                'journal' => $this->journal->slug,
                'submission' => $subA,
                'author' => $a2->id,
            ]),
            ['publication_id' => $subAV1->id]
        )->assertStatus(200)->assertJsonCount(1, 'authors');

        // Part B: Existing v1 with 0 authors + legacy publication_id=null authors rendered by show.blade.php
        [$subB, $v1] = $this->makeSubmission();
        $b1 = SubmissionAuthor::factory()->create([
            'submission_id' => $subB->id,
            'publication_id' => null,
            'given_name' => 'Unmigrated',
            'family_name' => 'Alpha',
            'first_name' => 'Unmigrated',
            'last_name' => 'Alpha',
            'name' => 'Unmigrated Alpha',
            'email' => 'unmigrated1@example.com',
            'sort_order' => 0,
        ]);
        $b2 = SubmissionAuthor::factory()->create([
            'submission_id' => $subB->id,
            'publication_id' => null,
            'given_name' => 'Unmigrated',
            'family_name' => 'Beta',
            'first_name' => 'Unmigrated',
            'last_name' => 'Beta',
            'name' => 'Unmigrated Beta',
            'email' => 'unmigrated2@example.com',
            'sort_order' => 1,
        ]);

        $viewRes = $this->actingAs($this->editor)->get(route('journal.workflow.show', [
            'journal' => $this->journal->slug,
            'submission' => $subB,
        ]));
        $viewRes->assertStatus(200);
        $viewRes->assertSee('Unmigrated Alpha', false);

        // Mutate using original UUIDs rendered by show.blade.php
        $this->actingAs($this->editor)->putJson(
            route('journal.workflow.publication.contributor.update', [
                'journal' => $this->journal->slug,
                'submission' => $subB,
                'author' => $b1->id,
            ]),
            [
                'publication_id' => $v1->id,
                'given_name' => 'Migrated',
                'family_name' => 'Alpha',
                'email' => 'unmigrated1@example.com',
            ]
        )->assertStatus(200)->assertJsonPath('authors.0.given_name', 'Migrated');

        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.contributors.reorder', [
                'journal' => $this->journal->slug,
                'submission' => $subB,
            ]),
            [
                'publication_id' => $v1->id,
                'order' => [$b2->id, $b1->id],
            ]
        )->assertStatus(200)->assertJsonPath('authors.0.id', $b2->id);

        $this->actingAs($this->editor)->deleteJson(
            route('journal.workflow.publication.contributor.destroy', [
                'journal' => $this->journal->slug,
                'submission' => $subB,
                'author' => $b2->id,
            ]),
            ['publication_id' => $v1->id]
        )->assertStatus(200)->assertJsonCount(1, 'authors');

        // Publish v1, create v2, delete v2's author -> v1 remains locked (403) and IDOR blocked (404/422)
        $v1->update([
            'issue_id' => $this->backIssue->id,
            'status' => Publication::STATUS_PUBLISHED,
            'date_published' => now(),
        ]);
        $subB->update([
            'issue_id' => $this->backIssue->id,
            'status' => Submission::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $v2Res = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.version.store', [
                'journal' => $this->journal->slug,
                'submission' => $subB,
            ])
        )->assertStatus(200);
        $v2Id = $v2Res->json('publication.id');
        $v2AuthorId = $v2Res->json('authors.0.id');

        $this->actingAs($this->editor)->deleteJson(
            route('journal.workflow.publication.contributor.destroy', [
                'journal' => $this->journal->slug,
                'submission' => $subB,
                'author' => $v2AuthorId,
            ]),
            ['publication_id' => $v2Id]
        )->assertStatus(200)->assertJsonCount(0, 'authors');

        // v1 author is NOT leaked into emptied v2 view and cannot be mutated via v2 or v1
        $v2Show = $this->actingAs($this->editor)->get(route('journal.workflow.show', [
            'journal' => $this->journal->slug,
            'submission' => $subB,
            'version' => $v2Id,
        ]))->assertStatus(200);
        $this->assertStringNotContainsString($b1->id, $v2Show->getContent());

        $this->actingAs($this->editor)->putJson(
            route('journal.workflow.publication.contributor.update', [
                'journal' => $this->journal->slug,
                'submission' => $subB,
                'author' => $b1->id,
            ]),
            [
                'publication_id' => $v2Id,
                'given_name' => 'CrossVersionHack',
                'family_name' => 'Alpha',
                'email' => 'unmigrated1@example.com',
            ]
        )->assertStatus(404);

        $this->actingAs($this->editor)->putJson(
            route('journal.workflow.publication.contributor.update', [
                'journal' => $this->journal->slug,
                'submission' => $subB,
                'author' => $b1->id,
            ]),
            [
                'publication_id' => $v1->id,
                'given_name' => 'PublishedEdit',
                'family_name' => 'Alpha',
                'email' => 'unmigrated1@example.com',
            ]
        )->assertStatus(403);
    }

    public function test_cross_issue_publish_unpublish_and_draft_v2_issue_clearing_preserve_submission_sync(): void
    {
        $issueB = Issue::factory()->create([
            'journal_id' => $this->journal->id,
            'volume' => 11,
            'number' => 1,
            'year' => (int) now()->addYears(2)->format('Y'),
            'title' => 'Future Issue Vol 11',
            'is_published' => false,
            'published_at' => null,
            'url_path' => 'future-issue-v11',
            'seq_id' => 103,
        ]);

        // v1 scheduled in futureIssue, v2 draft assigned to issueB, submission.issue_id pointing to issueB
        [$submission, $v1] = $this->makeSubmission([
            'issue_id' => $issueB->id,
            'status' => Submission::STATUS_SCHEDULED,
        ], [
            'issue_id' => $this->futureIssue->id,
            'version' => 1,
            'status' => Publication::STATUS_SCHEDULED,
        ]);

        $v2 = $v1->createNewVersion();
        $v2->update(['issue_id' => $issueB->id]);

        // Publish futureIssue -> v1 and submission both become published, submission.issue_id syncs to futureIssue
        $this->actingAs($this->editor)->post(
            route('journal.issues.publish', [
                'journal' => $this->journal->slug,
                'issue' => $this->futureIssue,
            ])
        )->assertStatus(302);

        $this->assertSame(Publication::STATUS_PUBLISHED, $v1->fresh()->status);
        $this->assertSame(Publication::STATUS_QUEUED, $v2->fresh()->status);
        $this->assertSame(Submission::STATUS_PUBLISHED, $submission->fresh()->status);
        $this->assertSame($this->futureIssue->id, $submission->fresh()->issue_id);

        // Clearing draft v2 issue_id must preserve submission.issue_id = futureIssue and submission.status = published
        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.issue.assign', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            [
                'publication_id' => $v2->id,
                'issue_id' => null,
            ]
        )->assertStatus(200)
            ->assertJsonPath('publication.issue_id', null)
            ->assertJsonPath('submission_status', Submission::STATUS_PUBLISHED);

        $this->assertSame($this->futureIssue->id, $submission->fresh()->issue_id);
        $this->assertSame(Submission::STATUS_PUBLISHED, $submission->fresh()->status);

        // Re-assign v2 to issueB (Step 1) -> published v1 still keeps submission.issue_id = futureIssue
        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.issue.assign', [
                'journal' => $this->journal->slug,
                'submission' => $submission,
            ]),
            [
                'only_assign_issue' => true,
                'publication_id' => $v2->id,
                'issue_id' => $issueB->id,
            ]
        )->assertStatus(200);
        $this->assertSame($this->futureIssue->id, $submission->fresh()->issue_id);

        // Simulate legacy desync where submission.issue_id pointed to issueB while v1 is published in futureIssue
        $submission->update(['issue_id' => $issueB->id]);

        // Unpublish futureIssue -> v1 and submission both revert to scheduled on futureIssue
        $this->actingAs($this->editor)->post(
            route('journal.issues.unpublish', [
                'journal' => $this->journal->slug,
                'issue' => $this->futureIssue,
            ])
        )->assertStatus(302);

        $this->assertSame(Publication::STATUS_SCHEDULED, $v1->fresh()->status);
        $this->assertSame(Submission::STATUS_SCHEDULED, $submission->fresh()->status);
        $this->assertSame($this->futureIssue->id, $submission->fresh()->issue_id);
        $this->assertNull($submission->fresh()->published_at);
    }

    public function test_multi_version_doi_assignment_regenerate_all_and_duplicate_custom_suffix_return_clean_responses(): void
    {
        // 1. Default mode: v1 and v2 assignDoi must not collide with 500
        $this->journal->update(['doi_suffix_type' => 'default']);

        [$sub1, $v1] = $this->makeSubmission([
            'issue_id' => $this->backIssue->id,
        ], [
            'issue_id' => $this->backIssue->id,
            'version' => 1,
            'status' => Publication::STATUS_QUEUED,
        ]);

        $v1Assign = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.doi.assign', [
                'journal' => $this->journal->slug,
                'submission' => $sub1,
            ]),
            ['publication_id' => $v1->id]
        );
        $v1Assign->assertStatus(200);
        $expectedBaseSuffix = "{$this->journal->path}.v{$this->backIssue->volume}i{$this->backIssue->number}.{$sub1->seq_id}";
        $this->assertSame("10.1234/{$expectedBaseSuffix}", $v1Assign->json('doi'));

        // Publish v1, create v2, assign DOI to v2 in default mode
        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.publish', [
                'journal' => $this->journal->slug,
                'submission' => $sub1,
            ]),
            ['publication_id' => $v1->id]
        )->assertStatus(200);

        $v2Create = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.version.store', [
                'journal' => $this->journal->slug,
                'submission' => $sub1,
            ])
        )->assertStatus(200);
        $v2Id = $v2Create->json('publication.id');

        $v2Assign = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.doi.assign', [
                'journal' => $this->journal->slug,
                'submission' => $sub1,
            ]),
            ['publication_id' => $v2Id]
        );
        $v2Assign->assertStatus(200)
            ->assertJsonPath('doi', "10.1234/{$expectedBaseSuffix}.v2")
            ->assertJsonPath('doi_suffix', "{$expectedBaseSuffix}.v2");

        // 2. Custom pattern mode: v3 also gets unique suffix
        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.publish', [
                'journal' => $this->journal->slug,
                'submission' => $sub1,
            ]),
            ['publication_id' => $v2Id]
        )->assertStatus(200);

        $this->journal->update([
            'doi_suffix_type' => 'custom_pattern',
            'doi_custom_pattern' => '%j.v%vi%i.%a',
        ]);
        $v3Create = $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.version.store', [
                'journal' => $this->journal->slug,
                'submission' => $sub1,
            ])
        )->assertStatus(200);
        $v3Id = $v3Create->json('publication.id');

        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.doi.assign', [
                'journal' => $this->journal->slug,
                'submission' => $sub1,
            ]),
            ['publication_id' => $v3Id]
        )->assertStatus(200)
            ->assertJsonPath('doi', "10.1234/{$expectedBaseSuffix}.v3");

        // 3. DoiService::regenerateAll() when v1 and v2 are both published succeeds with failed = 0
        $this->journal->update(['doi_suffix_type' => 'default']);
        [$sub2, $sub2V1] = $this->makeSubmission([
            'issue_id' => $this->backIssue->id,
            'status' => Submission::STATUS_PUBLISHED,
            'published_at' => now(),
        ], [
            'issue_id' => $this->backIssue->id,
            'version' => 1,
            'status' => Publication::STATUS_PUBLISHED,
            'date_published' => now(),
            'doi' => "10.1234/{$this->journal->path}.v9i2.99999",
            'doi_suffix' => "{$this->journal->path}.v9i2.99999",
        ]);
        // Align sub2V1 doi to its actual default DOI so v2 collides without ensureUniqueSuffix
        $sub2DefaultSuffix = "{$this->journal->path}.v{$this->backIssue->volume}i{$this->backIssue->number}.{$sub2->seq_id}";
        $sub2V1->update([
            'doi' => "10.1234/{$sub2DefaultSuffix}",
            'doi_suffix' => $sub2DefaultSuffix,
        ]);
        $sub2V2 = $sub2V1->createNewVersion();
        $sub2V2->update([
            'status' => Publication::STATUS_PUBLISHED,
            'date_published' => now(),
            'doi' => null,
            'doi_suffix' => null,
        ]);

        $stats = DoiService::regenerateAll($this->journal->fresh());
        $this->assertSame(0, $stats['failed']);
        $this->assertSame(2, $stats['success']);
        $this->assertSame("10.1234/{$sub2DefaultSuffix}.v2", $sub2V2->fresh()->doi);

        // 4. Duplicate custom suffix on updateDoiSuffix and assignDoi returns 422 (never 500)
        [$sub3, $sub3Pub] = $this->makeSubmission();
        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.doi.suffix', [
                'journal' => $this->journal->slug,
                'submission' => $sub3,
            ]),
            [
                'publication_id' => $sub3Pub->id,
                'doi_suffix' => $sub2DefaultSuffix,
            ]
        )->assertStatus(422)->assertJsonStructure(['errors' => ['doi_suffix']]);

        // Force pre-existing colliding doi_suffix directly in DB, then call assignDoi -> 422
        $sub3Pub->update(['doi_suffix' => $sub2DefaultSuffix]);
        $this->actingAs($this->editor)->postJson(
            route('journal.workflow.publication.doi.assign', [
                'journal' => $this->journal->slug,
                'submission' => $sub3,
            ]),
            ['publication_id' => $sub3Pub->id]
        )->assertStatus(422)->assertJsonStructure(['errors' => ['doi_suffix']]);
    }
}
