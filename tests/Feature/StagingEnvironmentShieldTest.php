<?php

namespace Tests\Feature;

use App\Jobs\DepositCrossrefJob;
use App\Jobs\SendToWhatsappNotificationJob;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Section;
use App\Models\Submission;
use App\Models\User;
use App\Services\WaGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class StagingEnvironmentShieldTest extends TestCase
{
    use RefreshDatabase;

    public function test_staging_host_adds_noindex_header_and_blocks_robots_txt(): void
    {
        $response = $this->get('https://staging.iamjos.id/robots.txt');

        $response->assertStatus(200);
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->assertStringContainsString("User-agent: *\nDisallow: /", $response->getContent());
        $this->assertStringNotContainsString('Sitemap:', $response->getContent());
    }

    public function test_app_env_staging_adds_noindex_header_and_blocks_robots_txt_even_on_custom_host(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'staging';

        try {
            $response = $this->get('http://localhost/robots.txt');

            $response->assertStatus(200);
            $response->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
            $this->assertStringContainsString("User-agent: *\nDisallow: /", $response->getContent());
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_production_host_allows_robots_txt_and_omits_staging_noindex_header(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            Journal::factory()->create([
                'slug' => 'mlj',
                'path' => 'mlj',
                'enabled' => true,
            ]);

            $response = $this->get('https://multilingualjournal.org/robots.txt');

            $response->assertStatus(200);
            $this->assertNull($response->headers->get('X-Robots-Tag'));
            $this->assertStringContainsString('Allow: /', $response->getContent());
            $this->assertStringContainsString('Sitemap: https://multilingualjournal.org/sitemap.xml', $response->getContent());
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_wa_gateway_skips_live_whatsapp_dispatch_in_staging(): void
    {
        Bus::fake();

        $originalEnv = $this->app['env'];
        $this->app['env'] = 'staging';

        try {
            $result = WaGateway::send('081234567890', 'Test staging message');

            $this->assertFalse($result);
            Bus::assertNotDispatched(SendToWhatsappNotificationJob::class);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_publication_observer_skips_crossref_deposit_job_in_staging(): void
    {
        Bus::fake([DepositCrossrefJob::class]);

        $originalEnv = $this->app['env'];
        $this->app['env'] = 'staging';

        try {
            $journal = Journal::factory()->create([
                'enabled' => true,
                'doi_enabled' => true,
                'doi_prefix' => '10.1234',
                'settings' => [
                    'crossref_automatic_deposit' => true,
                    'crossref_username' => 'testuser',
                    'crossref_password' => 'testpass',
                ],
            ]);

            $section = Section::factory()->create([
                'journal_id' => $journal->id,
                'is_active' => true,
            ]);

            $issue = Issue::factory()->create([
                'journal_id' => $journal->id,
                'is_published' => true,
                'published_at' => now(),
            ]);

            $author = User::factory()->create();

            $submission = Submission::factory()->create([
                'journal_id' => $journal->id,
                'section_id' => $section->id,
                'user_id' => $author->id,
                'issue_id' => $issue->id,
                'status' => Submission::STATUS_IN_PRODUCTION,
                'stage' => Submission::STAGE_PRODUCTION,
                'stage_id' => Submission::STAGE_ID_PRODUCTION,
            ]);

            $publication = Publication::factory()->create([
                'submission_id' => $submission->id,
                'section_id' => $section->id,
                'issue_id' => $issue->id,
                'version' => 1,
                'status' => Publication::STATUS_QUEUED,
                'doi' => '10.1234/staging.001',
                'doi_suffix' => 'staging.001',
            ]);

            $publication->update([
                'status' => Publication::STATUS_PUBLISHED,
                'date_published' => now(),
            ]);

            Bus::assertNotDispatched(DepositCrossrefJob::class);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
