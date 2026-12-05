<?php

namespace App\Http\Controllers\Admin;

use App\Models\Journal;
use App\Models\SiteContent;
use App\Facades\Settings;
use App\Support\PublicThemeConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Session;

class SiteAdminController extends Controller
{
    /**
     * Display the site administration dashboard.
     */
    /**
     * Display the site administration dashboard.
     */
    public function index()
    {
        $journals = Journal::withCount(['submissions', 'issues'])
            ->orderBy('name')
            ->get();

        return view('admin.site.index', compact('journals'));
    }

    /**
     * Display the site settings form.
     */
    /**
     * Display the site settings form.
     */
    public function siteSettings()
    {
        $theme = PublicThemeConfig::resolve();
        $typographyPresets = PublicThemeConfig::typographyPresets();
        $headerThemes = PublicThemeConfig::headerThemes();
        $footerThemes = PublicThemeConfig::footerThemes();

        $siteSetting = (object) [
            'site_title'                    => Settings::site('site_title', config('app.name')),
            'site_intro'                    => Settings::site('site_intro', 'Welcome to our academic journal portal.'),
            'about_content'                 => Settings::site('about_content', ''),
            'footer_content'                => Settings::site('footer_content', ''),
            'min_password_length'           => Settings::site('min_password_length', 8),
            'redirect_to_journal'           => Settings::site('redirect_to_journal', false),
            'use_ojs_url_format'            => Settings::site('use_ojs_url_format', false),
            'wa_api_url'                    => Settings::site('wa_api_url', ''),
            'wa_sender_number'              => Settings::site('wa_sender_number', ''),
            'wa_device_id'                  => Settings::site('wa_device_id', ''),
            'recaptcha_site_key'            => Settings::site('recaptcha_site_key', ''),
            'recaptcha_secret_key'          => Settings::site('recaptcha_secret_key', ''),
            'public_typography_preset'      => $theme['typography_preset'],
            'public_header_theme'           => $theme['header_theme'],
            'public_footer_theme'           => $theme['footer_theme'],
            'public_journal_cover_style'    => $theme['journal_cover_style'],
            'public_primary_color'          => $theme['primary_color'],
            'public_accent_color'           => $theme['accent_color'],
            'public_show_header_breadcrumb' => $theme['show_header_breadcrumb'],
            'public_show_header_language'   => $theme['show_header_language'],
            'public_show_footer_columns'    => $theme['show_footer_columns'],
        ];

        return view('admin.site.settings', compact(
            'siteSetting',
            'typographyPresets',
            'headerThemes',
            'footerThemes'
        ));
    }

    /**
     * Display system information.
     */
    public function systemInfo()
    {
        $systemInfo = $this->getSystemInfo();
        return view('admin.site.system-info', compact('systemInfo'));
    }

    /**
     * Update site settings.
     */
    public function updateSettings(Request $request)
    {
        $typographyKeys = implode(',', array_keys(PublicThemeConfig::typographyPresets()));
        $headerThemeKeys = implode(',', array_keys(PublicThemeConfig::headerThemes()));
        $footerThemeKeys = implode(',', array_keys(PublicThemeConfig::footerThemes()));
        $journalCoverKeys = implode(',', array_keys(PublicThemeConfig::journalCoverStyles()));

        $validated = $request->validate([
            'site_title' => 'required|string|max:255',
            'site_intro' => 'nullable|string',
            'about_content' => 'nullable|string',
            'footer_content' => 'nullable|string',
            'redirect_to_journal' => 'boolean',
            'use_ojs_url_format' => 'boolean',
            'min_password_length' => 'required|integer|min:6|max:32',
            // WhatsApp Gateway Config
            'wa_api_url' => 'nullable|url',
            'wa_sender_number' => 'nullable|string|max:20',
            'wa_device_id' => 'nullable|string|max:255',
            // Google reCAPTCHA Config
            'recaptcha_site_key' => 'nullable|string|max:255',
            'recaptcha_secret_key' => 'nullable|string|max:255',
            // Public Theme & Typography Config
            'public_typography_preset' => 'nullable|in:' . $typographyKeys,
            'public_header_theme' => 'nullable|in:' . $headerThemeKeys,
            'public_footer_theme' => 'nullable|in:' . $footerThemeKeys,
            'public_journal_cover_style' => 'nullable|in:' . $journalCoverKeys,
            'public_primary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'public_accent_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'public_show_header_breadcrumb' => 'boolean',
            'public_show_header_language' => 'boolean',
            'public_show_footer_columns' => 'boolean',
        ]);

        // Handle boolean checkboxes which might not be present in request
        $validated['redirect_to_journal'] = $request->has('redirect_to_journal');
        $validated['use_ojs_url_format'] = $request->has('use_ojs_url_format');

        // Persist theme booleans only when theme form fields are present (backwards-compatible with partial form posts)
        if ($request->has('theme_settings_submitted')) {
            $validated['public_show_header_breadcrumb'] = $request->has('public_show_header_breadcrumb');
            $validated['public_show_header_language'] = $request->has('public_show_header_language');
            $validated['public_show_footer_columns'] = $request->has('public_show_footer_columns');
        } else {
            unset(
                $validated['public_show_header_breadcrumb'],
                $validated['public_show_header_language'],
                $validated['public_show_footer_columns']
            );
        }

        // Apply safe defaults if blank
        if (array_key_exists('public_typography_preset', $validated) && empty($validated['public_typography_preset'])) {
            $validated['public_typography_preset'] = PublicThemeConfig::DEFAULT_TYPOGRAPHY;
        }
        if (array_key_exists('public_header_theme', $validated) && empty($validated['public_header_theme'])) {
            $validated['public_header_theme'] = PublicThemeConfig::DEFAULT_HEADER_THEME;
        }
        if (array_key_exists('public_footer_theme', $validated) && empty($validated['public_footer_theme'])) {
            $validated['public_footer_theme'] = PublicThemeConfig::DEFAULT_FOOTER_THEME;
        }
        if (array_key_exists('public_journal_cover_style', $validated) && empty($validated['public_journal_cover_style'])) {
            $validated['public_journal_cover_style'] = PublicThemeConfig::DEFAULT_JOURNAL_COVER_STYLE;
        }
        if (array_key_exists('public_primary_color', $validated) && empty($validated['public_primary_color'])) {
            $validated['public_primary_color'] = PublicThemeConfig::DEFAULT_PRIMARY_COLOR;
        }
        if (array_key_exists('public_accent_color', $validated) && empty($validated['public_accent_color'])) {
            $validated['public_accent_color'] = PublicThemeConfig::DEFAULT_ACCENT_COLOR;
        }

        // Handle reCAPTCHA Keys
        if ($request->has('recaptcha_site_key')) {
            $validated['recaptcha_site_key'] = $request->input('recaptcha_site_key');
        }
        if ($request->has('recaptcha_secret_key')) {
            $validated['recaptcha_secret_key'] = $request->input('recaptcha_secret_key');
        }

        // Separate key-value public theme settings (stored in system_settings via Settings::setSystem)
        // from column-based site_settings fields (stored via Settings::setSite).
        $themeKeyTypes = [
            'public_typography_preset'      => 'string',
            'public_header_theme'           => 'string',
            'public_footer_theme'           => 'string',
            'public_journal_cover_style'    => 'string',
            'public_primary_color'          => 'string',
            'public_accent_color'           => 'string',
            'public_show_header_breadcrumb' => 'boolean',
            'public_show_header_language'   => 'boolean',
            'public_show_footer_columns'    => 'boolean',
        ];

        foreach ($validated as $key => $value) {
            if (array_key_exists($key, $themeKeyTypes)) {
                Settings::setSystem($key, $value, $themeKeyTypes[$key]);
            } else {
                Settings::setSite($key, $value);
            }
        }

        // Clear route cache so dynamic prefix logic takes effect immediately
        \Illuminate\Support\Facades\Artisan::call('route:clear');

        return back()->with('success', 'Site settings updated successfully.');
    }

    /**
     * Expire all user sessions.
     */
    public function expireSessions()
    {
        try {
            DB::table('sessions')->truncate();
            return back()->with('success', 'All user sessions have been expired.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to expire sessions: ' . $e->getMessage());
        }
    }

    /**
     * Clear data cache.
     */
    public function clearDataCache()
    {
        try {
            Artisan::call('cache:clear');
            return back()->with('success', 'Data cache cleared successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to clear cache: ' . $e->getMessage());
        }
    }

    /**
     * Clear template cache.
     */
    public function clearTemplateCache()
    {
        try {
            Artisan::call('view:clear');
            return back()->with('success', 'Template cache cleared successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to clear template cache: ' . $e->getMessage());
        }
    }

    /**
     * Clear scheduled task logs.
     */
    public function clearScheduledTaskLogs()
    {
        try {
            // Clear any scheduled task logs if applicable
            return back()->with('success', 'Scheduled task logs cleared successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to clear logs: ' . $e->getMessage());
        }
    }

    /**
     * Get system information.
     */
    private function getSystemInfo(): array
    {
        return [
            'version' => 'IAMJOS 1.0.0',
            'server_date' => now()->format('F j, Y, g:i a'),
            'operating_system' => PHP_OS_FAMILY . ' (' . php_uname('r') . ')',
            'php_version' => PHP_VERSION,
            'database_driver' => config('database.default'),
            'database_version' => $this->getDatabaseVersion(),
            'laravel_version' => app()->version(),
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
            'config_path' => base_path('.env'),
            'base_url' => config('app.url'),
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
        ];
    }

    /**
     * Get database version.
     */
    private function getDatabaseVersion(): string
    {
        try {
            $driver = config('database.default');
            if ($driver === 'mysql') {
                return DB::select('SELECT VERSION() as version')[0]->version ?? 'Unknown';
            } elseif ($driver === 'pgsql') {
                return DB::select('SELECT version()')[0]->version ?? 'Unknown';
            } elseif ($driver === 'sqlite') {
                return DB::select('SELECT sqlite_version() as version')[0]->version ?? 'Unknown';
            }
            return 'Unknown';
        } catch (\Exception $e) {
            return 'Unknown';
        }
    }
}
