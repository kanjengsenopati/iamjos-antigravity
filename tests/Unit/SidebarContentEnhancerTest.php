<?php

namespace Tests\Unit;

use App\Models\Journal;
use App\Support\SidebarContentEnhancer;
use Tests\TestCase;

class SidebarContentEnhancerTest extends TestCase
{
    protected function tearDown(): void
    {
        app()->setLocale('en');
        parent::tearDown();
    }

    public function test_converts_leaf_issn_blocks_into_compact_tf_sidebar_issn_card_elements(): void
    {
        $html = implode("\n", [
            '<p class="rounded-3xl p-8 bg-white shadow-xl">E-ISSN: 2775-1234</p>',
            '<div style="padding: 24px; border-radius: 24px;">P-ISSN: 2775-5678</div>',
            '<span class="rounded-2xl p-6">ISSN: 1234-5678</span>',
        ]);

        $output = SidebarContentEnhancer::enhance($html);

        $this->assertSame(3, substr_count($output, 'tf-sidebar-issn-card'));
        $this->assertStringContainsString('E-ISSN', $output);
        $this->assertStringContainsString('2775-1234', $output);
        $this->assertStringContainsString('P-ISSN', $output);
        $this->assertStringContainsString('2775-5678', $output);
        $this->assertStringContainsString('ISSN', $output);
        $this->assertStringContainsString('1234-5678', $output);
        $this->assertStringContainsString('<svg', $output);
        $this->assertStringNotContainsString('rounded-3xl', $output);
        $this->assertStringNotContainsString('p-8', $output);
        $this->assertStringNotContainsString('padding: 24px', $output);
    }

    public function test_leaf_element_guard_preserves_wrapper_divs_containing_lists_links_buttons_or_images(): void
    {
        $html = implode("\n", [
            '<div class="menu-wrapper">E-ISSN: 2775-1234<ul><li><a href="/history">📜 History</a></li></ul></div>',
            '<div class="banner-wrapper">P-ISSN: 2775-5678<img src="/images/cover.png" alt="Journal Cover"></div>',
            '<div class="action-wrapper">ISSN: 9999-8888<button type="button">Copy ISSN</button></div>',
            '<p class="link-wrapper">E-ISSN: 1111-2222 <a href="https://portal.issn.org">Verify</a></p>',
        ]);

        $output = SidebarContentEnhancer::enhance($html);

        $this->assertSame(0, substr_count($output, 'tf-sidebar-issn-card'));
        $this->assertStringContainsString('class="menu-wrapper"', $output);
        $this->assertStringContainsString('<ul>', $output);
        $this->assertStringContainsString('<img', $output);
        $this->assertStringContainsString('<button', $output);
        $this->assertStringContainsString('https://portal.issn.org', $output);
    }

    public function test_replaces_raw_emojis_and_en_id_labels_on_menu_links_with_inline_svg_icons(): void
    {
        app()->setLocale('en');

        $htmlEn = implode("\n", [
            '<a href="/about" class="bg-indigo-900 rounded-full px-6 py-4">📖 About This Journal</a>',
            '<a href="/history">📜 History</a>',
            '<a href="/scope">🎯 Focus & Scope</a>',
            '<a href="/peer-review">🔍 Peer Review Process</a>',
            '<a href="/ethics">🔒 Publication Ethics</a>',
            '<a href="/oa-policy">🌐 Open Access Policy</a>',
            '<a href="/indexing">📊 Indexing</a>',
            '<a href="/archive">🗂️ Archive Policy</a>',
            '<a href="/oa-statement">📖 Open Access Statement</a>',
            '<a href="/license">⚖️ Journal License</a>',
            '<a href="/apc">💰 Article Processing Charge</a>',
            '<a href="/editorial">👥 Editorial Board</a>',
            '<a href="/contact">📧 Contact Us</a>',
            '<a href="/template">📄 Author Template</a>',
            '<a href="/frequency">📅 Publication Frequency</a>',
            '<a href="/other">🚀 Additional Resource</a>',
        ]);

        $outputEn = SidebarContentEnhancer::enhance($htmlEn);

        $this->assertStringContainsString('tf-sidebar-cta-btn', $outputEn);
        $this->assertStringContainsString('tf-sidebar-custom-link', $outputEn);
        $this->assertStringContainsString('tf-sidebar-svg-icon', $outputEn);
        $this->assertStringContainsString('<svg', $outputEn);
        $this->assertGreaterThanOrEqual(16, substr_count($outputEn, 'tf-sidebar-svg-icon'));

        $rawEmojis = ['📜', '🎯', '🔍', '🔎', '🔒', '🔐', '🌐', '📊', '📈', '🗂️', '🗂', '📁', '📖', '📚', '⚖️', '⚖', '💰', '💳', '👥', '👤', '📧', '✉️', '📄', '📝', '📅', '🚀'];
        foreach ($rawEmojis as $emoji) {
            $this->assertStringNotContainsString($emoji, $outputEn, "Raw emoji {$emoji} should be removed in EN output");
        }

        // Indonesian labels (with and without emojis, simulating pre/post localization)
        app()->setLocale('id');

        $htmlId = implode("\n", [
            '<a href="/tentang">📖 Tentang Jurnal Ini</a>',
            '<a href="/sejarah">📜 Sejarah</a>',
            '<a href="/fokus">🎯 Fokus & Ruang Lingkup</a>',
            '<a href="/mitra-bestari">Proses Mitra Bestari</a>',
            '<a href="/etika">Etika Publikasi</a>',
            '<a href="/kebijakan-oa">Kebijakan Akses Terbuka</a>',
            '<a href="/indeksasi">Indeksasi</a>',
            '<a href="/pengarsipan">Kebijakan Pengarsipan</a>',
            '<a href="/pernyataan-oa">Pernyataan Akses Terbuka</a>',
            '<a href="/lisensi">⚖️ Lisensi Jurnal</a>',
        ]);

        $outputId = SidebarContentEnhancer::enhance($htmlId);

        $this->assertStringContainsString('tf-sidebar-cta-btn', $outputId);
        $this->assertStringContainsString('tf-sidebar-custom-link', $outputId);
        $this->assertGreaterThanOrEqual(10, substr_count($outputId, 'tf-sidebar-svg-icon'));
        foreach ($rawEmojis as $emoji) {
            $this->assertStringNotContainsString($emoji, $outputId, "Raw emoji {$emoji} should be removed in ID output");
        }
    }

    public function test_normalizes_sidebar_section_banners_with_semantic_icons_and_single_line_alignment(): void
    {
        app()->setLocale('en');

        $html = implode("\n", [
            '<div style="background-color: #0b3c78; color: #fff; text-align: center;">✍️ For Author</div>',
            '<div style="background-color: #0b3c78; color: #fff; text-align: center;">📄 Template</div>',
            '<div style="background-color: #0b3c78; color: #fff; text-align: center;">📞 Contact Us</div>',
            '<div style="background-color: #0b3c78; color: #fff; text-align: center;">📊 Visitors</div>',
        ]);

        $output = SidebarContentEnhancer::enhance($html);

        $this->assertSame(4, substr_count($output, 'tf-sidebar-section-banner"'));
        $this->assertSame(4, substr_count($output, 'tf-sidebar-section-banner-title'));
        $this->assertStringContainsString('For Author', $output);
        $this->assertStringContainsString('Template', $output);
        $this->assertStringContainsString('Contact Us', $output);
        $this->assertStringContainsString('Visitors', $output);
        // Semantic icons: pen tool (M12 20h9), file text (polyline points="14 2 14 8 20 8"), mail (m22 7-8.97), bar chart (x1="18" y1="20")
        $this->assertStringContainsString('M12 20h9', $output);
        $this->assertStringContainsString('14 2 14 8 20 8', $output);
        $this->assertStringContainsString('m22 7-8.97', $output);
        $this->assertStringContainsString('x1="18" y1="20"', $output);
    }

    public function test_preserves_script_noscript_style_and_kode_statcounter_verbatim(): void
    {
        $statCounter = <<<'HTML'
<!-- Default Statcounter code -->
<script type="text/javascript">
var sc_project=1234567;
var sc_invisible=1;
if (1 < 2 && 3 > 1) { document.write("<span class='sc'>ok</span>"); }
</script>
<noscript><div class="statcounter"><a title="Web Analytics" href="https://statcounter.com/" target="_blank"><img class="statcounter" src="https://c.statcounter.com/1234567/0/abcdef/1/" alt="Web Analytics"></a></div></noscript>
HTML;

        $journal = new Journal([
            'custom_headers' => $statCounter,
        ]);

        $inlineStyle = '<style>.tf-custom > a { color: #10147E; content: "A & B"; }</style>';
        $inlineScript = '<script>window.__SIDEBAR_CHECK__ = (5 > 2 && 1 < 4);</script>';

        $html = implode("\n", [
            $inlineStyle,
            '<p>E-ISSN: 2775-1234</p>',
            '<a href="/history">📜 History</a>',
            '<div class="stat-box">KODE_STATCOUNTER</div>',
            $inlineScript,
        ]);

        $output = SidebarContentEnhancer::enhance($html, $journal);

        $this->assertStringNotContainsString('KODE_STATCOUNTER', $output);
        $this->assertStringContainsString($statCounter, $output);
        $this->assertStringContainsString($inlineStyle, $output);
        $this->assertStringContainsString($inlineScript, $output);
        $this->assertStringContainsString('tf-sidebar-issn-card', $output);
        $this->assertStringContainsString('tf-sidebar-svg-icon', $output);
    }

    public function test_rejects_javascript_and_data_hrefs_xss_guard(): void
    {
        $html = implode("\n", [
            '<a href="javascript:alert(1)">📜 Malicious History</a>',
            '<a href="  JaVaScRiPt:void(0)">🎯 Trap Link</a>',
            '<a href="data:text/html,<script>alert(1)</script>">📖 About This Journal</a>',
            '<a href="https://example.org/focus-scope">🎯 Focus & Scope</a>',
        ]);

        $output = SidebarContentEnhancer::enhance($html);

        $lowerOutput = strtolower($output);
        $this->assertStringNotContainsString('javascript:', $lowerOutput);
        $this->assertStringNotContainsString('data:text/html', $lowerOutput);

        // Safe external link should still be enhanced properly
        $this->assertStringContainsString('href="https://example.org/focus-scope"', $output);
        $this->assertSame(1, substr_count($output, 'tf-sidebar-custom-link'));
        $this->assertSame(0, substr_count($output, 'tf-sidebar-cta-btn'));
        $this->assertStringContainsString('tf-sidebar-svg-icon', $output);
    }

    public function test_never_emits_nested_anchor_tags_when_block_type_is_page(): void
    {
        $html = implode("\n", [
            '<p>E-ISSN: 2775-1234</p>',
            '<a href="/about">📖 About This Journal</a>',
            '<a href="/scope">🎯 Focus & Scope</a>',
        ]);

        $output = SidebarContentEnhancer::enhance($html, null, 'page');

        $this->assertDoesNotMatchRegularExpression('/<a\b/i', $output);
        $this->assertStringContainsString('tf-sidebar-issn-card', $output);
        $this->assertStringContainsString('About This Journal', $output);
        $this->assertTrue(
            str_contains($output, 'Focus &amp; Scope') || str_contains($output, 'Focus & Scope'),
            'Teaser link label should remain visible after removing nested <a>.'
        );
        $this->assertStringNotContainsString('📖', $output);
        $this->assertStringNotContainsString('🎯', $output);
    }

    public function test_handles_utf8_indonesian_characters_without_php83_deprecations_and_fails_open(): void
    {
        $deprecations = [];
        set_error_handler(function (int $severity, string $message) use (&$deprecations): bool {
            if ($severity === E_DEPRECATED || $severity === E_USER_DEPRECATED) {
                $deprecations[] = $message;
            }

            return false;
        });

        try {
            $utf8Html = '<div class="note"><p>Kebijakan Pengarsipan &amp; Hak Cipta — “Jurnal Terakreditasi” • Edisi Café / Naïve — Rp 500.000</p><a href="/etika">🔒 Etika Publikasi — “Integritas”</a></div>';
            $enhanced = SidebarContentEnhancer::enhance($utf8Html);

            $this->assertSame([], $deprecations, 'No PHP 8.3 deprecation warnings should be emitted.');
            $this->assertStringContainsString('“Jurnal Terakreditasi”', $enhanced);
            $this->assertStringContainsString('Café / Naïve', $enhanced);
            $this->assertStringContainsString('— Rp 500.000', $enhanced);
            $this->assertStringNotContainsString('Ã¢', $enhanced);
            $this->assertStringContainsString('tf-sidebar-svg-icon', $enhanced);

            // Fail-open edge cases
            $this->assertSame('', SidebarContentEnhancer::enhance(''));
            $this->assertSame('   ', SidebarContentEnhancer::enhance('   '));
            $plain = 'Plain text without HTML tags';
            $this->assertStringContainsString($plain, SidebarContentEnhancer::enhance($plain));

            $malformed = '<div><p><b>Unclosed tags & broken markup';
            $malformedOutput = SidebarContentEnhancer::enhance($malformed);
            $this->assertStringContainsString('Unclosed tags', $malformedOutput);
        } finally {
            restore_error_handler();
        }
    }

    public function test_entity_encoded_xss_nested_page_anchors_and_wrapper_issn_edge_cases(): void
    {
        // Entity/control-char obfuscated XSS hrefs must be neutralized
        $xssHtml = implode("\n", [
            '<a href="&#106;&#97;&#118;&#97;&#115;&#99;&#114;&#105;&#112;&#116;:alert(1)">📖 About This Journal</a>',
            '<a href="java&#x09;script:alert(1)">🎯 Focus &amp; Scope</a>',
            '<a href="data:image/svg+xml,<svg onload=alert(1)>">SVG</a>',
            '<a href="vbscript:msgbox(1)">VBS</a>',
        ]);
        $xssOut = SidebarContentEnhancer::enhance($xssHtml);
        $this->assertDoesNotMatchRegularExpression('/<a\b/i', $xssOut);
        $this->assertStringNotContainsString('javascript:', strtolower($xssOut));
        $this->assertStringNotContainsString('vbscript:', strtolower($xssOut));
        $this->assertStringNotContainsString('data:image/svg+xml', strtolower($xssOut));

        // Nested <a> inside page block must never leave any <a> tag
        $pageHtml = '<p>See <a href="/outer">Outer <a href="/inner">Inner</a></a> and <a href="javascript:alert(1)">Evil</a> and <a href="/emoji">📖</a></p>';
        $pageOut = SidebarContentEnhancer::enhance($pageHtml, null, 'page');
        $this->assertDoesNotMatchRegularExpression('/<a\b/i', $pageOut);
        $this->assertStringContainsString('Outer', $pageOut);
        $this->assertStringContainsString('Inner', $pageOut);

        // Wrapper <div> with E-ISSN + <ul> stays untouched while inner leaf <p> converts
        $wrapperHtml = '<div>E-ISSN: 2775-1234<ul><li><a href="/h">📜 History</a></li></ul></div><div><p>E-ISSN: 2775-9999</p><ul><li>Item</li></ul></div>';
        $wrapperOut = SidebarContentEnhancer::enhance($wrapperHtml);
        $this->assertSame(1, substr_count($wrapperOut, 'tf-sidebar-issn-card'));
        $this->assertStringContainsString('2775-9999', $wrapperOut);
    }

    public function test_indonesian_locale_does_not_corrupt_href_urls_or_css_classes(): void
    {
        app()->setLocale('id');

        $html = '<div class="Publisher-card"><a href="https://example.org/History">📜 History</a> <a href="/Contact-Us">📧 Contact Us</a> <a href="/Template/guide.pdf">📄 Template</a></div>';
        $output = SidebarContentEnhancer::enhance($html);

        $this->assertStringContainsString('class="Publisher-card"', $output);
        $this->assertStringContainsString('href="https://example.org/History"', $output);
        $this->assertStringContainsString('href="/Contact-Us"', $output);
        $this->assertStringContainsString('href="/Template/guide.pdf"', $output);
        $this->assertStringContainsString('Sejarah', $output);
        $this->assertStringContainsString('Hubungi Kami', $output);
        $this->assertStringContainsString('Templat', $output);
    }
}
