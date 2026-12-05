<?php

namespace Tests\Feature;

use App\Facades\Settings;
use App\Models\Journal;
use App\Models\SiteContentBlock;
use App\Models\User;
use App\Support\PublicThemeConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SiteSettingsDynamicThemeTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        $role = Role::where('name', 'Super Admin')->where('guard_name', 'web')->first();
        if (!$role) {
            \Illuminate\Support\Facades\DB::table('roles')->insert([
                'id' => 1,
                'name' => 'Super Admin',
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $role = Role::find(1);
        }
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_public_and_auth_pages_render_200_with_safe_fallback_defaults(): void
    {
        $theme = PublicThemeConfig::resolve();
        $this->assertSame(PublicThemeConfig::DEFAULT_TYPOGRAPHY, $theme['typography_preset']);
        $this->assertSame(PublicThemeConfig::DEFAULT_HEADER_THEME, $theme['header_theme']);
        $this->assertSame(PublicThemeConfig::DEFAULT_FOOTER_THEME, $theme['footer_theme']);

        $this->get(route('portal.home'))
            ->assertOk()
            ->assertSee($theme['font_url']);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee($theme['font_url'])
            ->assertSee('data-typography-preset="inter_fraunces"', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee($theme['font_url']);

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee($theme['font_url']);
    }

    public function test_admin_can_persist_global_theme_and_typography_in_site_settings(): void
    {
        $admin = $this->createSuperAdmin();

        // Both admin pages must render HTTP 200 with valid cross-links & live header/footer/cover previews
        $this->actingAs($admin)->get(route('admin.site.settings.form'))
            ->assertOk()
            ->assertSee('data-preview="header-theme"', false)
            ->assertSee('data-preview="footer-theme"', false)
            ->assertSee('data-preview="journal-cover-style"', false);
        $this->actingAs($admin)->get(route('admin.site.appearance.index'))->assertOk();

        $response = $this->actingAs($admin)->post(route('admin.site.settings.update'), [
            'site_title' => 'Dynamic Test Portal',
            'site_intro' => 'Scholarly Portal',
            'min_password_length' => 8,
            'theme_settings_submitted' => '1',
            'public_typography_preset' => 'opensans_merriweather',
            'public_header_theme' => 'navy',
            'public_footer_theme' => 'light',
            'public_primary_color' => '#1b4332',
            'public_accent_color' => '#d97706',
            'public_show_header_breadcrumb' => '1',
            // intentionally omit public_show_header_language and public_show_footer_columns to verify false persistence
        ]);

        $response->assertRedirect();
        Settings::flushSite();
        Settings::flushSystem();

        $resolved = PublicThemeConfig::resolve();
        $this->assertSame('opensans_merriweather', $resolved['typography_preset']);
        $this->assertSame('navy', $resolved['header_theme']);
        $this->assertSame('light', $resolved['footer_theme']);
        $this->assertSame('#1b4332', $resolved['primary_color']);
        $this->assertSame('#d97706', $resolved['accent_color']);
        $this->assertTrue($resolved['show_header_breadcrumb']);
        $this->assertFalse($resolved['show_header_language']);
        $this->assertFalse($resolved['show_footer_columns']);

        // Verify reflected on Portal Home & Auth Login
        $this->get(route('portal.home'))
            ->assertOk()
            ->assertSee('open-sans', false)
            ->assertSee('data-header-theme="navy"', false)
            ->assertSee('data-footer-theme="light"', false)
            ->assertSee('#1b4332', false);

        auth()->logout();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-typography-preset="opensans_merriweather"', false)
            ->assertSee('--tf-primary: #1b4332;', false);
    }

    public function test_admin_can_configure_hero_journals_and_latest_articles_with_tabular_mode(): void
    {
        $admin = $this->createSuperAdmin();

        Journal::factory()->create([
            'name' => 'Journal of Dynamic Testing',
            'slug' => 'jdt-dynamic',
            'enabled' => true,
            'visible' => true,
        ]);

        $heroBlock = SiteContentBlock::create([
            'key' => 'hero_search',
            'title' => 'Hero',
            'is_active' => true,
            'sort_order' => 1,
            'config' => [],
        ]);

        $journalsBlock = SiteContentBlock::create([
            'key' => 'featured_journals',
            'title' => 'Featured Journals',
            'is_active' => true,
            'sort_order' => 2,
            'config' => [],
        ]);

        $articlesBlock = SiteContentBlock::create([
            'key' => 'latest_articles',
            'title' => 'Latest Publications',
            'is_active' => true,
            'sort_order' => 3,
            'config' => [],
        ]);

        $this->actingAs($admin)->put(route('admin.site.appearance.update', $heroBlock), [
            'title' => 'Hero',
            'is_active_submitted' => '1',
            'is_active' => '1',
            'config' => [
                'hero_style' => 'editorial-light',
                'eyebrow' => 'DYNAMIC EYEBROW',
                'headline' => 'Custom Portal Headline',
                'cta_label' => 'Find Research',
                'show_search_bar' => '1',
            ],
        ])->assertRedirect();

        $this->actingAs($admin)->put(route('admin.site.appearance.update', $journalsBlock), [
            'title' => 'Featured Journals',
            'is_active_submitted' => '1',
            'is_active' => '1',
            'config' => [
                'title' => 'Curated Journals',
                'default_view_mode' => 'tabular',
                'allow_view_toggle' => '1',
                'show_oa_badge' => '0',
                'columns' => '3',
                'limit' => '6',
            ],
        ])->assertRedirect();

        $this->actingAs($admin)->put(route('admin.site.appearance.update', $articlesBlock), [
            'title' => 'Latest Publications',
            'is_active_submitted' => '1',
            'is_active' => '1',
            'config' => [
                'title' => 'Recent Papers',
                'default_view_mode' => 'tabular',
                'allow_view_toggle' => '1',
                'show_abstract' => '0',
            ],
        ])->assertRedirect();

        $journalsBlock->refresh();
        $this->assertSame('tabular', $journalsBlock->getConfig('default_view_mode'));
        $this->assertFalse($journalsBlock->getConfig('show_oa_badge'));

        $this->get(route('portal.home'))
            ->assertOk()
            ->assertSee('data-hero-style="editorial-light"', false)
            ->assertSee('DYNAMIC EYEBROW')
            ->assertSee('Custom Portal Headline')
            ->assertSee('Find Research')
            ->assertSee('Curated Journals')
            ->assertSee('data-default-view-mode="tabular"', false)
            ->assertSee('Recent Papers');
    }

    public function test_hero_stat_cards_on_off_four_styles_and_deduplication(): void
    {
        $admin = $this->createSuperAdmin();

        $heroBlock = SiteContentBlock::create([
            'key' => 'hero_search',
            'title' => 'Hero',
            'is_active' => true,
            'sort_order' => 1,
            'config' => [],
        ]);

        // Also create standalone stats_counter block to verify auto-deduplication when Hero stats are ON
        SiteContentBlock::create([
            'key' => 'stats_counter',
            'title' => 'Stats Counter',
            'is_active' => true,
            'sort_order' => 2,
            'config' => [],
        ]);

        foreach (array_keys(PublicThemeConfig::heroStatCardStyles()) as $styleKey) {
            $this->actingAs($admin)->put(route('admin.site.appearance.update', $heroBlock), [
                'title' => 'Hero',
                'is_active_submitted' => '1',
                'is_active' => '1',
                'config' => [
                    'show_hero_stats' => '1',
                    'hero_stat_style' => $styleKey,
                    'hero_stat_alignment' => $styleKey === 'minimal_framed_bar' ? 'center' : 'left',
                ],
            ])->assertRedirect();

            $expectedStatAlign = $styleKey === 'minimal_framed_bar' ? 'center' : 'left';
            $html = $this->get(route('portal.home'))
                ->assertOk()
                ->assertSee('data-hero-stat-style="' . $styleKey . '"', false)
                ->assertSee('data-hero-stat-alignment="' . $expectedStatAlign . '"', false)
                ->getContent();

            // Standalone stats_counter Alpine x-data="statsCounter()" should be skipped when Hero stats are ON
            $this->assertStringNotContainsString('x-data="statsCounter()"', $html);
        }

        // Turn Hero Stat Cards OFF
        $this->actingAs($admin)->put(route('admin.site.appearance.update', $heroBlock), [
            'title' => 'Hero',
            'is_active_submitted' => '1',
            'is_active' => '1',
            'config' => [
                'show_hero_stats' => '0',
                'hero_stat_style' => 'scholarly_ledger',
            ],
        ])->assertRedirect();

        $this->get(route('portal.home'))
            ->assertOk()
            ->assertDontSee('data-hero-stat-style=', false);
    }

    public function test_hero_background_themes_alignment_search_button_and_custom_image(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $admin = $this->createSuperAdmin();

        $heroBlock = SiteContentBlock::create([
            'key' => 'hero_search',
            'title' => 'Hero',
            'is_active' => true,
            'sort_order' => 1,
            'config' => [],
        ]);

        // 1. Verify all 4 default Hero background themes + alignment + search button styles
        foreach (array_keys(PublicThemeConfig::heroBackgroundThemes()) as $themeKey) {
            $this->actingAs($admin)->put(route('admin.site.appearance.update', $heroBlock), [
                'title' => 'Hero',
                'is_active_submitted' => '1',
                'is_active' => '1',
                'config' => [
                    'hero_style' => $themeKey,
                    'hero_alignment' => 'center',
                    'search_button_style' => 'icon_only',
                    'hero_overlay_opacity' => '75',
                ],
            ])->assertRedirect();

            $this->get(route('portal.home'))
                ->assertOk()
                ->assertSee('data-hero-style="' . $themeKey . '"', false)
                ->assertSee('data-hero-alignment="center"', false)
                ->assertSee('data-search-button-style="icon_only"', false)
                ->assertSee('data-has-custom-bg="false"', false);
        }

        // 2. Upload custom Hero background image + verify scrim overlay rendering
        $fakeImage = \Illuminate\Http\UploadedFile::fake()->image('hero-campus.jpg', 1920, 600);
        $this->actingAs($admin)->put(route('admin.site.appearance.update', $heroBlock), [
            'title' => 'Hero',
            'is_active_submitted' => '1',
            'is_active' => '1',
            'background_image' => $fakeImage,
            'config' => [
                'hero_style' => 'navy-grid',
                'hero_alignment' => 'left',
                'search_button_style' => 'icon_text',
                'hero_overlay_opacity' => '70',
            ],
        ])->assertRedirect();

        $heroBlock->refresh();
        $savedPath = $heroBlock->getConfig('background_image');
        $this->assertNotEmpty($savedPath);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($savedPath);

        $this->get(route('portal.home'))
            ->assertOk()
            ->assertSee('data-has-custom-bg="true"', false)
            ->assertSee('data-hero-alignment="left"', false)
            ->assertSee('data-search-button-style="icon_text"', false)
            ->assertSee('rgba(12, 27, 48, 0.70)', false);

        // 3. Remove custom Hero background image via checkbox
        $this->actingAs($admin)->put(route('admin.site.appearance.update', $heroBlock), [
            'title' => 'Hero',
            'is_active_submitted' => '1',
            'is_active' => '1',
            'remove_background_image' => '1',
            'config' => [
                'hero_style' => 'scientific-emerald',
                'hero_alignment' => 'center',
                'search_button_style' => 'text_only',
            ],
        ])->assertRedirect();

        $heroBlock->refresh();
        $this->assertNull($heroBlock->getConfig('background_image'));
        \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($savedPath);

        $this->get(route('portal.home'))
            ->assertOk()
            ->assertSee('data-has-custom-bg="false"', false)
            ->assertSee('data-hero-style="scientific-emerald"', false)
            ->assertSee('data-search-button-style="text_only"', false);
    }

    public function test_wide_modal_ajax_config_and_stay_in_modal_json_save(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $admin = $this->createSuperAdmin();

        $heroBlock = SiteContentBlock::create([
            'key' => 'hero_search',
            'title' => 'Hero Search',
            'is_active' => true,
            'sort_order' => 1,
            'config' => ['hero_style' => 'academic-gradient', 'hero_alignment' => 'center'],
        ]);

        // Index page uses Wide Modal button for hero_search and includes proper input borders
        $this->actingAs($admin)->get(route('admin.site.appearance.index'))
            ->assertOk()
            ->assertSee('editBlock(' . $heroBlock->id . ')', false)
            ->assertSee('border border-slate-300 bg-white', false)
            ->assertSee('max-w-6xl', false);

        // Fetch config JSON for Wide Modal
        $this->actingAs($admin)->getJson(route('admin.site.appearance.config', $heroBlock))
            ->assertOk()
            ->assertJsonPath('key', 'hero_search')
            ->assertJsonPath('config.hero_style', 'academic-gradient')
            ->assertJsonStructure(['id', 'key', 'title', 'is_active', 'config', 'background_image_url', 'site_title']);

        // Save via AJAX FormData (Accept: application/json) and verify JSON payload returns updated URL without redirect
        $fakeImage = \Illuminate\Http\UploadedFile::fake()->image('modal-bg.jpg', 1920, 600);
        $response = $this->actingAs($admin)->putJson(route('admin.site.appearance.update', $heroBlock), [
            'title' => 'Hero Search Updated',
            'is_active_submitted' => '1',
            'is_active' => '1',
            'background_image' => $fakeImage,
            'config' => [
                'hero_style' => 'scientific-emerald',
                'hero_alignment' => 'center',
                'search_button_style' => 'icon_text',
                'hero_overlay_opacity' => '75',
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('block.title', 'Hero Search Updated')
            ->assertJsonPath('block.config.hero_style', 'scientific-emerald');
        $this->assertNotEmpty($response->json('block.background_image_url'));
    }

    public function test_four_default_premium_journal_cover_mock_styles_persist_and_render(): void
    {
        $admin = $this->createSuperAdmin();

        Journal::factory()->create([
            'name' => 'Indonesian Transactions on AI',
            'abbreviation' => 'IT-AI',
            'slug' => 'it-ai',
            'thumbnail_path' => null,
            'logo_path' => null,
            'enabled' => true,
            'visible' => true,
        ]);

        SiteContentBlock::create([
            'key' => 'featured_journals',
            'title' => 'Featured Journals',
            'is_active' => true,
            'sort_order' => 1,
            'config' => ['default_view_mode' => 'grid', 'columns' => 4, 'limit' => 8],
        ]);

        foreach (array_keys(PublicThemeConfig::journalCoverStyles()) as $coverStyle) {
            $this->actingAs($admin)->post(route('admin.site.settings.update'), [
                'site_title' => 'Mock Cover Portal',
                'min_password_length' => 8,
                'theme_settings_submitted' => '1',
                'public_journal_cover_style' => $coverStyle,
            ])->assertRedirect();

            Settings::flushSystem();
            $this->assertSame($coverStyle, PublicThemeConfig::resolve()['journal_cover_style']);

            $this->get(route('portal.home'))
                ->assertOk()
                ->assertSee('data-journal-cover-style="' . $coverStyle . '"', false)
                ->assertSee('IT-AI');
        }
    }
}
