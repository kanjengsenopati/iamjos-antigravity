<?php

namespace App\Support;

use App\Facades\Settings;

/**
 * Single source of truth for public & auth theme configuration.
 * All values have safe fallback defaults so existing installations render
 * cleanly even before any theme settings are saved in the database.
 */
class PublicThemeConfig
{
    public const DEFAULT_TYPOGRAPHY = 'inter_fraunces';
    public const DEFAULT_HEADER_THEME = 'light';
    public const DEFAULT_FOOTER_THEME = 'dark';
    public const DEFAULT_PRIMARY_COLOR = '#12355b';
    public const DEFAULT_ACCENT_COLOR = '#e8a317';
    public const DEFAULT_HERO_STAT_STYLE = 'overlapping_strip';
    public const DEFAULT_HERO_STAT_ALIGNMENT = 'center';
    public const DEFAULT_JOURNAL_COVER_STYLE = 'classic_academic_spine';
    public const DEFAULT_HERO_STYLE = 'navy-grid';
    public const DEFAULT_HERO_ALIGNMENT = 'left';
    public const DEFAULT_HERO_BUTTON_STYLE = 'icon_text';

    /**
     * Curated typography presets (Bunny Fonts).
     *
     * @return array<string, array{label:string, description:string, sans:string, serif:string, sans_name:string, serif_name:string, font_url:string}>
     */
    public static function typographyPresets(): array
    {
        return [
            'inter_fraunces' => [
                'label'       => 'Inter + Fraunces',
                'description' => 'Modern Academic Editorial (Clean UI sans + warm editorial display serif)',
                'sans_name'   => 'Inter',
                'serif_name'  => 'Fraunces',
                'sans'        => '"Inter", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif',
                'serif'       => '"Fraunces", "Georgia", ui-serif, serif',
                'font_url'    => 'https://fonts.bunny.net/css?family=inter:400,500,600,700|fraunces:500,600,700&display=swap',
            ],
            'opensans_merriweather' => [
                'label'       => 'Open Sans + Merriweather',
                'description' => 'Classic Scholarly Crisp (Taylor & Francis Online reference pairing)',
                'sans_name'   => 'Open Sans',
                'serif_name'  => 'Merriweather',
                'sans'        => '"Open Sans", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif',
                'serif'       => '"Merriweather", "Georgia", ui-serif, serif',
                'font_url'    => 'https://fonts.bunny.net/css?family=open-sans:400,500,600,700|merriweather:400,700&display=swap',
            ],
            'jakarta_lora' => [
                'label'       => 'Plus Jakarta Sans + Lora',
                'description' => 'Contemporary Clean (Geometric humanist sans + refined literary serif)',
                'sans_name'   => 'Plus Jakarta Sans',
                'serif_name'  => 'Lora',
                'sans'        => '"Plus Jakarta Sans", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif',
                'serif'       => '"Lora", "Georgia", ui-serif, serif',
                'font_url'    => 'https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700|lora:500,600,700&display=swap',
            ],
            'sourcesans_merriweather' => [
                'label'       => 'Source Sans 3 + Merriweather',
                'description' => 'Scholarly STM (High-legibility scientific sans + classic serif)',
                'sans_name'   => 'Source Sans 3',
                'serif_name'  => 'Merriweather',
                'sans'        => '"Source Sans 3", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif',
                'serif'       => '"Merriweather", "Georgia", ui-serif, serif',
                'font_url'    => 'https://fonts.bunny.net/css?family=source-sans-3:400,500,600,700|merriweather:400,700&display=swap',
            ],
        ];
    }

    /**
     * Header theme variants.
     *
     * @return array<string, string>
     */
    public static function headerThemes(): array
    {
        return [
            'light'  => 'Light (White Bar + Brand Breadcrumb)',
            'navy'   => 'Navy (Deep Academic Navy Bar)',
            'dark'   => 'Dark (Charcoal #1E1E1E Bar)',
            'accent' => 'Brand Primary (Uses Primary Color)',
        ];
    }

    /**
     * Footer theme variants.
     *
     * @return array<string, string>
     */
    public static function footerThemes(): array
    {
        return [
            'dark'   => 'Dark (Charcoal #1E1E1E)',
            'navy'   => 'Navy (Deep Academic Navy)',
            'light'  => 'Light (Crisp Gray #F4F4F4)',
            'accent' => 'Brand Primary (Uses Primary Color)',
        ];
    }

    /**
     * Curated default Hero Section background themes (4 academic/scientific options).
     *
     * @return array<string, string>
     */
    public static function heroBackgroundThemes(): array
    {
        return [
            'navy-grid'          => 'Dark Navy Dot-Grid (#12355b + Gold Accent)',
            'editorial-light'    => 'Editorial Crisp Light (#F4F4F4)',
            'academic-gradient'  => 'Royal Academic Gradient (Scientific Grid)',
            'scientific-emerald' => 'Scientific Emerald Slate (Deep Teal-Slate)',
        ];
    }

    /**
     * Hero content alignment options.
     *
     * @return array<string, string>
     */
    public static function heroAlignments(): array
    {
        return [
            'left'   => 'Left Aligned (Modern Editorial)',
            'center' => 'Center Aligned (Classic Search Portal)',
        ];
    }

    /**
     * Hero search CTA button display styles.
     *
     * @return array<string, string>
     */
    public static function heroSearchButtonStyles(): array
    {
        return [
            'icon_text' => 'Icon + Text (Search Icon & Label)',
            'text_only' => 'Text Only (Label Only)',
            'icon_only' => 'Icon Only (Compact Search Icon)',
        ];
    }

    /**
     * Curated flat academic/scientific stat card theme styles for Hero Section.
     *
     * @return array<string, string>
     */
    public static function heroStatCardStyles(): array
    {
        return [
            'overlapping_strip'    => 'Overlapping Academic Strip (Unified White Bar)',
            'editorial_top_accent' => 'Editorial Top-Accent Cards (3px Top Bar)',
            'scholarly_ledger'     => 'Scholarly Metric Ledger (STM Left Accent)',
            'minimal_framed_bar'   => 'Minimal Framed Scientific Bar (Compact Circle Icons)',
        ];
    }

    /**
     * Hero stat card content alignment options.
     *
     * @return array<string, string>
     */
    public static function heroStatAlignments(): array
    {
        return [
            'left'   => 'Left Aligned (Rata Kiri)',
            'center' => 'Center Aligned (Rata Tengah)',
        ];
    }

    /**
     * Curated Default Premium Journal Cover Mock styles (4 academic/scientific options).
     *
     * @return array<string, string>
     */
    public static function journalCoverStyles(): array
    {
        return [
            'classic_academic_spine'    => 'Classic Academic Spine (Deep Primary + Gold Spine)',
            'modern_stm_editorial'      => 'Modern STM Editorial (Crisp White + Primary Band)',
            'geometric_scientific_mesh' => 'Geometric Scientific Mesh (Dark Gradient + Grid)',
            'minimalist_scholarly_frame'=> 'Minimalist Scholarly Frame (Warm Ivory + Double Border)',
        ];
    }

    /**
     * Resolve active public theme configuration with safe defaults.
     *
     * @return array<string, mixed>
     */
    public static function resolve(): array
    {
        $presets = self::typographyPresets();
        $headerThemes = self::headerThemes();
        $footerThemes = self::footerThemes();
        $journalCoverStyles = self::journalCoverStyles();

        try {
            $typoKey = (string) Settings::system('public_typography_preset', self::DEFAULT_TYPOGRAPHY);
            $headerTheme = (string) Settings::system('public_header_theme', self::DEFAULT_HEADER_THEME);
            $footerTheme = (string) Settings::system('public_footer_theme', self::DEFAULT_FOOTER_THEME);
            $journalCoverStyle = (string) Settings::system('public_journal_cover_style', self::DEFAULT_JOURNAL_COVER_STYLE);
            $primaryColor = (string) Settings::system('public_primary_color', self::DEFAULT_PRIMARY_COLOR);
            $accentColor = (string) Settings::system('public_accent_color', self::DEFAULT_ACCENT_COLOR);
            $showBreadcrumb = (bool) Settings::system('public_show_header_breadcrumb', true);
            $showLanguage = (bool) Settings::system('public_show_header_language', true);
            $showFooterColumns = (bool) Settings::system('public_show_footer_columns', true);
        } catch (\Throwable $e) {
            $typoKey = self::DEFAULT_TYPOGRAPHY;
            $headerTheme = self::DEFAULT_HEADER_THEME;
            $footerTheme = self::DEFAULT_FOOTER_THEME;
            $journalCoverStyle = self::DEFAULT_JOURNAL_COVER_STYLE;
            $primaryColor = self::DEFAULT_PRIMARY_COLOR;
            $accentColor = self::DEFAULT_ACCENT_COLOR;
            $showBreadcrumb = true;
            $showLanguage = true;
            $showFooterColumns = true;
        }

        if (!isset($presets[$typoKey])) {
            $typoKey = self::DEFAULT_TYPOGRAPHY;
        }
        if (!isset($headerThemes[$headerTheme])) {
            $headerTheme = self::DEFAULT_HEADER_THEME;
        }
        if (!isset($footerThemes[$footerTheme])) {
            $footerTheme = self::DEFAULT_FOOTER_THEME;
        }
        if (!isset($journalCoverStyles[$journalCoverStyle])) {
            $journalCoverStyle = self::DEFAULT_JOURNAL_COVER_STYLE;
        }

        $primaryColor = self::sanitizeHex($primaryColor, self::DEFAULT_PRIMARY_COLOR);
        $accentColor = self::sanitizeHex($accentColor, self::DEFAULT_ACCENT_COLOR);
        $preset = $presets[$typoKey];

        return [
            'typography_preset'       => $typoKey,
            'font_url'                => $preset['font_url'],
            'font_sans'               => $preset['sans'],
            'font_serif'              => $preset['serif'],
            'font_sans_name'          => $preset['sans_name'],
            'font_serif_name'         => $preset['serif_name'],
            'header_theme'            => $headerTheme,
            'footer_theme'            => $footerTheme,
            'journal_cover_style'     => $journalCoverStyle,
            'primary_color'           => $primaryColor,
            'accent_color'            => $accentColor,
            'show_header_breadcrumb'  => $showBreadcrumb,
            'show_header_language'    => $showLanguage,
            'show_footer_columns'     => $showFooterColumns,
        ];
    }

    /**
     * Build inline CSS variable overrides for .tf-public layouts.
     */
    public static function cssVariables(?string $journalPrimaryOverride = null): string
    {
        $theme = self::resolve();
        $primary = $journalPrimaryOverride
            ? self::sanitizeHex($journalPrimaryOverride, $theme['primary_color'])
            : $theme['primary_color'];
        $accent = $theme['accent_color'];

        return sprintf(
            "--tf-font-sans: %s; --tf-font-serif: %s; --tf-font-display: %s; --tf-ac-navy: %s; --tf-ac-accent: %s; --tf-primary: %s;",
            $theme['font_sans'],
            $theme['font_serif'],
            $theme['font_serif'],
            $theme['primary_color'],
            $accent,
            $primary
        );
    }

    /**
     * Validate and sanitize a 6-digit hex color string.
     */
    public static function sanitizeHex(?string $color, string $fallback): string
    {
        $color = trim((string) $color);
        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $color) === 1) {
            return $color;
        }

        return $fallback;
    }
}
