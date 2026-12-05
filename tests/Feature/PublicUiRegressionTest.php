<?php

namespace Tests\Feature;

use App\Facades\Settings;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Section;
use App\Models\SidebarBlock;
use App\Models\SiteContent;
use App\Models\SiteContentBlock;
use App\Models\SitePage;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PublicUiRegressionTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;
    private Issue $issue;
    private Submission $submission;
    private Announcement $announcement;
    private SitePage $sitePage;
    private SidebarBlock $customMenuBlock;
    private SidebarBlock $customPageBlock;

    /** @var array<int, array{id: int, title: ?string, description: ?string, content: ?string, config: mixed}> */
    private array $siteBlockSnapshots = [];

    private string $originalMenuBlockContent = '';
    private string $originalPageBlockSidebarContent = '';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolesAndPermissionsSeeder']);

        $publishedAt = Carbon::parse('2026-12-04 10:00:00');
        $authorUser = User::factory()->create(['name' => 'Budi Santoso']);

        Settings::setSite('site_title', 'APTIKOM Scholarly Portal');
        Settings::setSite('site_intro', 'Peer-Reviewed Academic Publishing');
        Settings::setSite('about_content', '<p>About the scholarly publishing portal.</p>');
        Settings::flushSite();

        $this->journal = Journal::factory()->create([
            'name' => 'Indonesian Journal of Applied Computing',
            'slug' => 'ijac-test',
            'path' => 'ijac-test',
            'abbreviation' => 'IJAC',
            'description' => 'Peer-reviewed journal in Computer Science and Quantum Computing.',
            'summary' => '<p>Summary of Indonesian Journal of Applied Computing.</p>',
            'show_summary' => true,
            'publisher' => 'APTIKOM Publishing',
            'issn_online' => '2775-1234',
            'url_issn_online' => 'https://issn.brin.go.id/terbit/detail/27751234',
            'issn_print' => '2775-5678',
            'url_issn_print' => 'https://issn.brin.go.id/terbit/detail/27755678',
            'enabled' => true,
            'visible' => true,
            'enable_oai' => true,
            'enable_lockss' => true,
            'enable_announcements' => true,
            'show_announcements_on_homepage' => true,
            'num_announcements_homepage' => 5,
            'custom_headers' => '<script type="text/javascript">var sc_project=7654321;</script><noscript><div class="statcounter"><span>SC</span></div></noscript>',
            'settings' => [
                'masthead' => [
                    'about' => '<p>Journal aims and scope details.</p>',
                    'editorial_team' => '<p>Editor-in-Chief: Prof. Budi Santoso</p>',
                ],
                'contact' => [
                    'email' => 'editor@ijac.test',
                ],
            ],
        ]);

        $section = Section::factory()->create([
            'journal_id' => $this->journal->id,
            'name' => 'Research Articles',
            'title' => 'Research Articles',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->issue = Issue::factory()->create([
            'journal_id' => $this->journal->id,
            'seq_id' => 11,
            'volume' => '5',
            'number' => '2',
            'year' => 2026,
            'title' => 'Special Issue on Quantum Systems',
            'show_volume' => true,
            'show_number' => true,
            'show_year' => true,
            'show_title' => true,
            'is_published' => true,
            'published_at' => $publishedAt,
        ]);

        $this->submission = Submission::factory()->create([
            'journal_id' => $this->journal->id,
            'section_id' => $section->id,
            'user_id' => $authorUser->id,
            'issue_id' => $this->issue->id,
            'seq_id' => 101,
            'title' => 'Quantum Algorithms for Applied Computer Science',
            'abstract' => '<p>A rigorous study on quantum algorithms and computer science applications.</p>',
            'status' => Submission::STATUS_PUBLISHED,
            'stage' => Submission::STAGE_PRODUCTION,
            'submitted_at' => Carbon::parse('2026-11-10 08:00:00'),
            'published_at' => $publishedAt,
        ]);

        $publication = Publication::factory()->create([
            'submission_id' => $this->submission->id,
            'section_id' => $section->id,
            'issue_id' => $this->issue->id,
            'version' => 1,
            'status' => Publication::STATUS_PUBLISHED,
            'title' => 'Quantum Algorithms for Applied Computer Science',
            'abstract' => '<p>A rigorous study on quantum algorithms and computer science applications.</p>',
            'pages' => '1-14',
            'doi' => '10.1234/ijac.2026.5.2.1',
            'keywords' => json_encode(['Quantum', 'Computer Science']),
            'date_published' => '2026-12-04',
            'created_at' => $publishedAt,
            'updated_at' => $publishedAt,
        ]);

        SubmissionAuthor::factory()->create([
            'submission_id' => $this->submission->id,
            'publication_id' => $publication->id,
            'user_id' => $authorUser->id,
            'first_name' => 'Budi',
            'last_name' => 'Santoso',
            'affiliation' => 'Universitas Indonesia',
        ]);

        $this->announcement = Announcement::create([
            'journal_id' => $this->journal->id,
            'user_id' => $authorUser->id,
            'title' => 'Call for Papers 2027',
            'excerpt' => 'Submit manuscripts for Volume 6.',
            'content' => '<p>We invite original research papers for Volume 6.</p>',
            'is_active' => true,
            'is_urgent' => false,
            'published_at' => $publishedAt,
            'created_at' => $publishedAt,
            'updated_at' => $publishedAt,
        ]);

        $this->originalMenuBlockContent = implode("\n", [
            '<p class="rounded-3xl p-6">E-ISSN: 2775-1234</p>',
            '<p class="rounded-3xl p-6">P-ISSN: 2775-5678</p>',
            '<a href="/about">📖 About This Journal</a>',
            '<ul>',
            '  <li><a href="/history">📜 History</a></li>',
            '  <li><a href="/scope">🎯 Focus & Scope</a></li>',
            '  <li><a href="/ethics">🔒 Publication Ethics</a></li>',
            '  <li><a href="/indexing">📊 Indexing</a></li>',
            '</ul>',
            '<div>KODE_STATCOUNTER</div>',
        ]);

        $this->customMenuBlock = SidebarBlock::create([
            'journal_id' => $this->journal->id,
            'type' => 'block',
            'title' => 'Menu',
            'show_title' => true,
            'content' => $this->originalMenuBlockContent,
            'is_active' => true,
            'position' => 'right',
            'order' => 1,
        ]);

        $this->originalPageBlockSidebarContent = '<p>E-ISSN: 2775-1234</p><a href="/ethics">🔒 Publication Ethics</a>';

        $this->customPageBlock = SidebarBlock::create([
            'journal_id' => $this->journal->id,
            'type' => 'page',
            'slug' => 'ethics-policy',
            'title' => 'Ethics Policy',
            'show_title' => true,
            'sidebar_content' => $this->originalPageBlockSidebarContent,
            'content' => '<p>Comprehensive publication ethics policy for authors and editors.</p>',
            'is_active' => true,
            'position' => 'right',
            'order' => 2,
        ]);

        Category::create([
            'journal_id' => null,
            'name' => 'Computer Science',
            'slug' => 'computer-science',
            'path' => 'computer-science',
            'description' => 'Computer Science and Quantum Systems',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->sitePage = SitePage::create([
            'slug' => 'editorial-standards',
            'title' => 'Editorial Standards',
            'content' => '<p>Platform-wide editorial standards and integrity guidelines.</p>',
            'meta_description' => 'Editorial standards',
            'is_published' => true,
            'sort_order' => 1,
            'created_by' => $authorUser->id,
            'updated_by' => $authorUser->id,
            'created_at' => $publishedAt,
            'updated_at' => $publishedAt,
        ]);

        $blockDefs = [
            ['key' => 'hero_search', 'title' => 'Hero Search', 'sort_order' => 1, 'config' => ['headline' => 'APTIKOM Scholarly Portal', 'subheadline' => 'Discover peer-reviewed journals and articles']],
            ['key' => 'stats_counter', 'title' => 'Stats Counter', 'sort_order' => 2, 'config' => []],
            ['key' => 'featured_journals', 'title' => 'Featured Journals', 'sort_order' => 3, 'config' => ['columns' => 3]],
            ['key' => 'subject_categories', 'title' => 'Browse by Subject', 'sort_order' => 4, 'config' => []],
            ['key' => 'latest_articles', 'title' => 'Latest Articles', 'sort_order' => 5, 'config' => ['columns' => 3, 'limit' => 6]],
            ['key' => 'journal_directory', 'title' => 'Journal Directory', 'sort_order' => 6, 'config' => ['columns' => 3]],
            ['key' => 'indexing_partners', 'title' => 'Indexing Partners', 'sort_order' => 7, 'config' => []],
            ['key' => 'newsletter_cta', 'title' => 'Publish CTA', 'sort_order' => 8, 'config' => []],
        ];

        foreach ($blockDefs as $def) {
            $block = SiteContentBlock::create([
                'key' => $def['key'],
                'title' => $def['title'],
                'description' => $def['title'] . ' section',
                'content' => null,
                'config' => $def['config'],
                'is_active' => true,
                'sort_order' => $def['sort_order'],
            ]);

            $this->siteBlockSnapshots[] = [
                'id' => $block->id,
                'title' => $block->title,
                'description' => $block->description,
                'content' => $block->content,
                'config' => $block->config,
            ];
        }

        SiteContent::clearCache();
        SiteContentBlock::clearCache();
        Cache::flush();
    }

    public function test_all_core_public_routes_return_http_200(): void
    {
        $routes = [
            route('portal.home'),
            route('portal.journals'),
            route('portal.search'),
            route('portal.search', ['subject' => 'computer-science']),
            route('portal.search', ['q' => 'Quantum', 'category' => 'articles']),
            route('portal.about'),
            route('site.page', ['slug' => $this->sitePage->slug]),
            route('journal.public.home', ['journal' => $this->journal->slug]),
            route('journal.public.current', ['journal' => $this->journal->slug]),
            route('journal.public.archives', ['journal' => $this->journal->slug]),
            route('journal.public.issue', ['journal' => $this->journal->slug, 'issue' => $this->issue->seq_id]),
            route('journal.public.article', ['journal' => $this->journal->slug, 'article' => $this->submission->seq_id]),
            route('journal.public.search', ['journal' => $this->journal->slug, 'q' => 'Quantum']),
            route('journal.public.about', ['journal' => $this->journal->slug]),
            route('journal.announcement.index', ['journal' => $this->journal->slug]),
            route('journal.announcement.show', ['journal' => $this->journal->slug, 'id' => $this->announcement->id]),
            route('journal.custom-page', ['journal' => $this->journal->slug, 'path' => $this->customPageBlock->slug]),
            route('journal.register', ['journal' => $this->journal->slug]),
        ];

        foreach ($routes as $url) {
            $response = $this->get($url);
            $this->assertSame(200, $response->getStatusCode(), "Expected HTTP 200 for route: {$url}");
        }
    }

    public function test_portal_ui_structure_search_about_and_footer_hygiene(): void
    {
        $home = $this->get(route('portal.home'));
        $home->assertStatus(200);
        $homeHtml = $home->getContent();

        $this->assertMatchesRegularExpression('/<body[^>]*class="[^"]*\btf-public\b[^"]*"/i', $homeHtml);
        $this->assertStringContainsString('<header', $homeHtml);
        $this->assertStringContainsString('#10147E', $homeHtml);
        $this->assertStringContainsString(route('portal.search'), $homeHtml);
        $this->assertStringContainsString('name="q"', $homeHtml);
        $this->assertStringContainsString('name="category"', $homeHtml);
        $this->assertStringContainsString('bg-[#1E1E1E]', $homeHtml);

        $portalPages = [
            'portal.home' => $homeHtml,
            'portal.journals' => $this->get(route('portal.journals'))->assertStatus(200)->getContent(),
            'portal.search' => $this->get(route('portal.search', ['q' => 'Quantum', 'category' => 'articles']))->assertStatus(200)->getContent(),
            'portal.about' => $this->get(route('portal.about'))->assertStatus(200)->getContent(),
            'site.page' => $this->get(route('site.page', ['slug' => $this->sitePage->slug]))->assertStatus(200)->getContent(),
        ];

        foreach ($portalPages as $name => $html) {
            $this->assertMatchesRegularExpression('/<body[^>]*class="[^"]*\btf-public\b[^"]*"/i', $html, "{$name} missing .tf-public body class");
            $this->assertStringContainsString('#10147E', $html, "{$name} missing navy breadcrumb bar");
            $this->assertStringContainsString('bg-[#1E1E1E]', $html, "{$name} missing charcoal footer");
            $this->assertStringNotContainsString('Editorial Crisp UI', $html, "{$name} leaked internal parity label");
            $this->assertStringNotContainsString('Taylor & Francis Online Reference Parity', $html, "{$name} leaked internal parity label");
            $this->assertStringNotContainsString('Taylor &amp; Francis Online Reference Parity', $html, "{$name} leaked internal parity label");
            $this->assertStringNotContainsString('rounded-3xl', $html, "{$name} still uses legacy rounded-3xl");
            $this->assertStringNotContainsString('bg-indigo-600', $html, "{$name} still uses legacy bg-indigo-600");
        }

        // Verify portal.search supports subject & category=articles filters cleanly
        $subjectSearch = $this->get(route('portal.search', ['subject' => 'computer-science']));
        $subjectSearch->assertStatus(200);
        $subjectHtml = $subjectSearch->getContent();
        $this->assertTrue(
            str_contains($subjectHtml, $this->journal->name) || str_contains($subjectHtml, $this->submission->title),
            'Subject search should return matching Computer Science journal or article.'
        );

        $articleSearch = $this->get(route('portal.search', ['q' => 'Quantum', 'category' => 'articles']));
        $articleSearch->assertStatus(200);
        $articleSearch->assertSee($this->submission->title);

        // Verify portal.about works even when site about_content is empty (no missing $settings failure)
        Settings::setSite('about_content', '');
        Settings::flushSite();
        $this->get(route('portal.about'))->assertStatus(200);
    }

    public function test_journal_public_ui_3layer_header_banner_contrast_sidebar_svg_and_db_immutability(): void
    {
        // Enable header background image to test white search input/select contrast
        $this->journal->update([
            'homepage_image_path' => 'journals/header-bg.jpg',
            'show_homepage_image_in_header' => true,
        ]);

        $homeResponse = $this->get(route('journal.public.home', ['journal' => $this->journal->slug]));
        $homeResponse->assertStatus(200);
        $html = $homeResponse->getContent();

        // 1. Body class & 3-layer header + banner band
        $this->assertMatchesRegularExpression('/<body[^>]*class="[^"]*\btf-public\b[^"]*"/i', $html);
        $this->assertStringContainsString('#10147E', $html);
        $this->assertStringContainsString(route('portal.home'), $html);
        $this->assertStringContainsString(route('portal.journals'), $html);
        $this->assertStringContainsString('Submit an article', $html);
        $this->assertStringContainsString('About this journal', $html);
        $this->assertStringContainsString('Browse all articles', $html);
        $this->assertStringContainsString('Journal information', $html);

        // 2. White #FFFFFF search input/select contrast when header image is active (attribute-order independent)
        $this->assertMatchesRegularExpression(
            '/<input\b(?=[^>]*\bname=["\']q["\'])(?=[^>]*\bclass=["\'][^"\']*(?:bg-\[#FFFFFF\]|bg-white)[^"\']*["\'])(?=[^>]*\bclass=["\'][^"\']*text-\[#222222\][^"\']*["\'])[^>]*>/i',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<select\b(?=[^>]*\bx-model=["\']scope["\'])(?=[^>]*\bclass=["\'][^"\']*(?:bg-\[#FFFFFF\]|bg-white)[^"\']*["\'])(?=[^>]*\bclass=["\'][^"\']*text-\[#222222\][^"\']*["\'])[^>]*>/i',
            $html
        );

        // 3. Vertical Journal Menu structure
        $this->assertStringContainsString('tf-sidebar-menu', $html);
        $this->assertStringContainsString('tf-sidebar-item', $html);
        $this->assertStringContainsString('Journal Menu', $html);
        $this->assertStringContainsString('Journal homepage', $html);
        $this->assertStringContainsString('Current issue', $html);
        $this->assertStringContainsString('List of issues', $html);

        // 4. Custom SidebarBlock rendered with inline <svg> icons & zero raw emojis, StatCounter preserved
        $this->assertStringContainsString('tf-sidebar-issn-card', $html);
        $this->assertStringContainsString('tf-sidebar-svg-icon', $html);
        $this->assertStringContainsString('<svg', $html);
        $this->assertStringContainsString('var sc_project=7654321;', $html);
        $this->assertStringNotContainsString('KODE_STATCOUNTER', $html);

        foreach (['📜', '🎯', '🔍', '🔒', '🌐', '📊', '🗂️', '📖', '⚖️'] as $emoji) {
            $this->assertStringNotContainsString($emoji, $html, "Raw emoji {$emoji} should not be rendered in sidebar output.");
        }

        // Render portal home & custom page too before checking DB immutability
        $this->get(route('portal.home'))->assertStatus(200);
        $customPageResponse = $this->get(route('journal.custom-page', [
            'journal' => $this->journal->slug,
            'path' => $this->customPageBlock->slug,
        ]));
        $customPageResponse->assertStatus(200);
        $this->assertStringNotContainsString('🔒', $customPageResponse->getContent());

        // 5. Assert SidebarBlock & SiteContentBlock DB records remain 100% unchanged
        $freshMenuBlock = SidebarBlock::findOrFail($this->customMenuBlock->id);
        $freshPageBlock = SidebarBlock::findOrFail($this->customPageBlock->id);

        $this->assertSame($this->originalMenuBlockContent, $freshMenuBlock->content);
        $this->assertSame($this->originalPageBlockSidebarContent, $freshPageBlock->sidebar_content);

        foreach ($this->siteBlockSnapshots as $snapshot) {
            $freshSiteBlock = SiteContentBlock::findOrFail($snapshot['id']);
            $this->assertSame($snapshot['title'], $freshSiteBlock->title);
            $this->assertSame($snapshot['description'], $freshSiteBlock->description);
            $this->assertSame($snapshot['content'], $freshSiteBlock->content);
            $this->assertSame($snapshot['config'], $freshSiteBlock->config);
        }
    }

    public function test_public_dates_use_dd_mmm_yyyy_while_google_scholar_seo_and_citation_widget_are_preserved(): void
    {
        // Visitor-facing dates across journal & portal pages must use dd-mmm-yyyy (04-Dec-2026)
        $pagesExpectingFormattedDate = [
            'journal.public.home' => route('journal.public.home', ['journal' => $this->journal->slug]),
            'journal.public.current' => route('journal.public.current', ['journal' => $this->journal->slug]),
            'journal.public.issue' => route('journal.public.issue', ['journal' => $this->journal->slug, 'issue' => $this->issue->seq_id]),
            'journal.public.archives' => route('journal.public.archives', ['journal' => $this->journal->slug]),
            'journal.announcement.index' => route('journal.announcement.index', ['journal' => $this->journal->slug]),
            'journal.announcement.show' => route('journal.announcement.show', ['journal' => $this->journal->slug, 'id' => $this->announcement->id]),
            'journal.public.search' => route('journal.public.search', ['journal' => $this->journal->slug, 'q' => 'Quantum']),
            'portal.home' => route('portal.home'),
            'portal.search' => route('portal.search', ['q' => 'Quantum', 'category' => 'articles']),
        ];

        foreach ($pagesExpectingFormattedDate as $name => $url) {
            $response = $this->get($url);
            $response->assertStatus(200);
            $this->assertStringContainsString('04-Dec-2026', $response->getContent(), "{$name} should display visitor-facing date in d-M-Y (04-Dec-2026) format.");
        }

        // Article detail: visitor-facing Published date is 04-Dec-2026, while SEO meta & JSON-LD preserve scholarly formats
        $articleResponse = $this->get(route('journal.public.article', [
            'journal' => $this->journal->slug,
            'article' => $this->submission->seq_id,
        ]));
        $articleResponse->assertStatus(200);
        $articleHtml = $articleResponse->getContent();

        $this->assertStringContainsString('04-Dec-2026', $articleHtml);
        $this->assertStringContainsString('<meta name="citation_title" content="Quantum Algorithms for Applied Computer Science"', $articleHtml);
        $this->assertStringContainsString('<meta name="citation_publication_date" content="2026/12/04"', $articleHtml);
        $this->assertStringContainsString('<meta name="citation_date" content="2026/12/04"', $articleHtml);
        $this->assertStringContainsString('<meta name="DC.Date.issued" scheme="ISO8601" content="2026-12-04"', $articleHtml);
        $this->assertStringContainsString('x-ref="citationOutput"', $articleHtml);

        // Ensure no duplicate DC.Title or og:type tags from layout fallback
        $this->assertSame(1, substr_count($articleHtml, 'name="DC.Title"'));
        $this->assertSame(1, substr_count($articleHtml, 'property="og:type"'));
        $this->assertStringContainsString('<meta property="og:type" content="article">', $articleHtml);

        // Verify JSON-LD datePublished preserves ISO-8601 format
        $this->assertMatchesRegularExpression('/"datePublished"\s*:\s*"2026-12-04/', $articleHtml);

        // Footer hygiene on journal layout as well
        $this->assertStringNotContainsString('Editorial Crisp UI', $articleHtml);
        $this->assertStringNotContainsString('Taylor & Francis Online Reference Parity', $articleHtml);
        $this->assertStringNotContainsString('Taylor &amp; Francis Online Reference Parity', $articleHtml);

        // Article detail uses :hide-sidebar="true" so the layout's Journal Menu <aside> is not nested
        $this->assertStringNotContainsString('tf-sidebar-menu', $articleHtml);
    }

    public function test_second_top_bar_hides_oai_and_lockss_when_disabled_and_announcement_empty_renders_200(): void
    {
        $this->journal->update([
            'enable_oai' => false,
            'enable_lockss' => false,
        ]);

        $homeHtml = $this->get(route('journal.public.home', ['journal' => $this->journal->slug]))
            ->assertStatus(200)
            ->getContent();

        $this->assertStringNotContainsString('OAI-PMH Repository', $homeHtml);
        $this->assertStringNotContainsString('LOCKSS Manifest', $homeHtml);

        // Empty announcement index still compiles & renders HTTP 200 without </x-public-layout> error
        Announcement::where('journal_id', $this->journal->id)->delete();
        $this->get(route('journal.announcement.index', ['journal' => $this->journal->slug]))
            ->assertStatus(200)
            ->assertSee('No announcements have been published.');
    }

    public function test_portal_home_and_search_exclude_submissions_from_soft_deleted_and_hidden_journals(): void
    {
        $author = User::factory()->create(['name' => 'Test Researcher']);

        $deletedJournal = Journal::factory()->create([
            'name' => 'Deleted Journal Alpha',
            'slug' => 'deleted-journal-alpha',
            'path' => 'deleted-journal-alpha',
            'enabled' => true,
            'visible' => true,
        ]);
        Submission::factory()->create([
            'journal_id' => $deletedJournal->id,
            'user_id' => $author->id,
            'seq_id' => 201,
            'title' => 'Quantum Orphaned Deleted Journal Paper',
            'status' => Submission::STATUS_PUBLISHED,
            'published_at' => Carbon::parse('2026-12-04 12:00:00'),
        ]);
        $deletedJournal->delete();

        $hiddenJournal = Journal::factory()->create([
            'name' => 'Hidden Journal Beta',
            'slug' => 'hidden-journal-beta',
            'path' => 'hidden-journal-beta',
            'enabled' => false,
            'visible' => false,
        ]);
        Submission::factory()->create([
            'journal_id' => $hiddenJournal->id,
            'user_id' => $author->id,
            'seq_id' => 202,
            'title' => 'Quantum Hidden Disabled Journal Paper',
            'status' => Submission::STATUS_PUBLISHED,
            'published_at' => Carbon::parse('2026-12-04 12:00:00'),
        ]);

        Cache::flush();

        // portal.search must exclude both deleted and disabled/hidden journal submissions
        $searchHtml = $this->get(route('portal.search', ['q' => 'Quantum', 'category' => 'articles']))
            ->assertStatus(200)
            ->getContent();
        $this->assertStringContainsString('Quantum Algorithms for Applied Computer Science', $searchHtml);
        $this->assertStringNotContainsString('Quantum Orphaned Deleted Journal Paper', $searchHtml);
        $this->assertStringNotContainsString('Quantum Hidden Disabled Journal Paper', $searchHtml);

        // portal.home (latest_articles block) must also exclude deleted and disabled/hidden journal submissions
        $homeHtml = $this->get(route('portal.home'))
            ->assertStatus(200)
            ->getContent();
        $this->assertStringContainsString('Quantum Algorithms for Applied Computer Science', $homeHtml);
        $this->assertStringNotContainsString('Quantum Orphaned Deleted Journal Paper', $homeHtml);
        $this->assertStringNotContainsString('Quantum Hidden Disabled Journal Paper', $homeHtml);
    }
}
