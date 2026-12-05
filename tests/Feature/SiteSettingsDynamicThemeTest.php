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

        // Both admin pages must render HTTP 200 with valid cross-links
        $this->actingAs($admin)->get(route('admin.site.settings.form'))->assertOk();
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
}
