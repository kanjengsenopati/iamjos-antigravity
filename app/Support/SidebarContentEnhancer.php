<?php

namespace App\Support;

use App\Models\Journal;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use DOMXPath;

class SidebarContentEnhancer
{
    private const SVG_SCROLL = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="tf-sidebar-svg-icon shrink-0"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15.5 14"/></svg>';

    private const SVG_TARGET = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="tf-sidebar-svg-icon shrink-0"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/></svg>';

    private const SVG_SEARCH = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="tf-sidebar-svg-icon shrink-0"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>';

    private const SVG_SHIELD_CHECK = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="tf-sidebar-svg-icon shrink-0"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>';

    private const SVG_GLOBE = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="tf-sidebar-svg-icon shrink-0"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>';

    private const SVG_BAR_CHART = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="tf-sidebar-svg-icon shrink-0"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>';

    private const SVG_ARCHIVE = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="tf-sidebar-svg-icon shrink-0"><rect x="2" y="4" width="20" height="5" rx="1"/><path d="M4 9v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9"/><path d="M10 13h4"/></svg>';

    private const SVG_BOOK_OPEN = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="tf-sidebar-svg-icon shrink-0"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>';

    private const SVG_SCALE = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="tf-sidebar-svg-icon shrink-0"><path d="m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="m2 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="M7 21h10"/><path d="M12 3v18"/><path d="M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2"/></svg>';

    private const SVG_CREDIT_CARD = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="tf-sidebar-svg-icon shrink-0"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>';

    private const SVG_USERS = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="tf-sidebar-svg-icon shrink-0"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';

    private const SVG_MAIL = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="tf-sidebar-svg-icon shrink-0"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>';

    private const SVG_FILE_TEXT = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="tf-sidebar-svg-icon shrink-0"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>';

    private const SVG_PEN_TOOL = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="tf-sidebar-svg-icon shrink-0"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>';

    private const SVG_CALENDAR = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="tf-sidebar-svg-icon shrink-0"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>';

    private const SVG_ISSN = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="tf-sidebar-svg-icon shrink-0"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>';

    private const SVG_CHEVRON_RIGHT = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="tf-sidebar-chevron shrink-0 text-[#777777]"><polyline points="9 18 15 12 9 6"/></svg>';

    private const ID_LOCALE_REPLACEMENTS = [
        'About This Journal' => 'Tentang Jurnal Ini',
        'About the Journal' => 'Tentang Jurnal Ini',
        'History' => 'Sejarah',
        'Focus & Scope' => 'Fokus & Ruang Lingkup',
        'Peer Review Process' => 'Proses Mitra Bestari',
        'Publication Ethics' => 'Etika Publikasi',
        'Open Access Policy' => 'Kebijakan Akses Terbuka',
        'Open Access Statement' => 'Pernyataan Akses Terbuka',
        'Repository Policy' => 'Kebijakan Repositori',
        'Indexing' => 'Indeksasi',
        'Archive Policy' => 'Kebijakan Pengarsipan',
        'Journal License' => 'Lisensi Jurnal',
        'Policy of Plagiarism' => 'Kebijakan Plagiarisme',
        'Article Processing Charge' => 'Biaya Pemrosesan Artikel',
        'People' => 'Pengelola',
        'Peer-Reviewers' => 'Mitra Bestari',
        'Publisher' => 'Penerbit',
        'Contact' => 'Kontak',
        'For Author' => 'Untuk Penulis',
        'Publication Frequency' => 'Frekuensi Publikasi',
        'Template' => 'Templat',
        'Contact Us' => 'Hubungi Kami',
        'Visitors' => 'Pengunjung',
        'Author Guidelines' => 'Panduan Penulis',
        'Kontak Us' => 'Hubungi Kami',
        'Stat Counter' => 'Statistik Pengunjung',
    ];

    private const BLOATED_CLASSES = [
        'rounded-3xl',
        'rounded-2xl',
        'rounded-xl',
        'rounded-full',
        'p-5',
        'p-6',
        'p-7',
        'p-8',
        'py-4',
        'py-5',
        'py-6',
        'py-8',
        'px-5',
        'px-6',
        'px-8',
        'shadow-sm',
        'shadow',
        'shadow-md',
        'shadow-lg',
        'shadow-xl',
        'shadow-2xl',
    ];

    /**
     * Pure render-time enhancer for custom sidebar HTML blocks.
     * Never mutates database records.
     */
    public static function enhance(string $html, ?Journal $journal = null, string $blockType = 'block'): string
    {
        if (trim($html) === '') {
            return $html;
        }

        $workingHtml = str_replace('KODE_STATCOUNTER', $journal?->custom_headers ?? '', $html);

        if (trim($workingHtml) === '') {
            return '';
        }

        // Protect <script>, <noscript>, <style> verbatim before DOM parsing
        [$protectedHtml, $protectedBlocks, $tokenPrefix] = self::protectRawBlocks($workingHtml);

        $previousLibxml = libxml_use_internal_errors(true);

        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $wrapped = '<div id="__tf_root__">' . $protectedHtml . '</div>';
            $encoded = mb_encode_numericentity($wrapped, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8');

            $loaded = $dom->loadHTML(
                '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $encoded . '</body></html>'
            );

            if (! $loaded) {
                return self::restoreRawBlocks($protectedHtml, $protectedBlocks);
            }

            $root = $dom->getElementById('__tf_root__');
            if (! $root instanceof DOMElement) {
                return self::restoreRawBlocks($protectedHtml, $protectedBlocks);
            }

            $xpath = new DOMXPath($dom);

            if (self::resolveLocale() === 'id') {
                self::localizeTextNodes($root, $tokenPrefix);
            }

            self::stripBloatedFormatting($xpath);
            self::normalizeIssnCards($dom, $xpath);

            if ($blockType === 'page') {
                self::neutralizeAllAnchorsForPageBlock($dom, $xpath, $tokenPrefix);
            } else {
                self::enhanceLinks($dom, $xpath, $tokenPrefix);
            }

            self::replaceRemainingTextEmojis($dom, $root, $tokenPrefix);
            self::normalizeSectionBanners($dom, $xpath, $tokenPrefix);

            $output = '';
            foreach ($root->childNodes as $child) {
                $output .= $dom->saveHTML($child);
            }

            return self::restoreRawBlocks($output, $protectedBlocks);
        } catch (\Throwable) {
            return self::restoreRawBlocks($protectedHtml, $protectedBlocks);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxml);
        }
    }

    private static function resolveLocale(): string
    {
        if (function_exists('app')) {
            try {
                return (string) app()->getLocale();
            } catch (\Throwable) {
                return 'en';
            }
        }

        return 'en';
    }

    /**
     * Extract <script>, <noscript>, <style> blocks with collision-checked HTML comment tokens.
     *
     * @return array{0: string, 1: array<string, string>, 2: string}
     */
    private static function protectRawBlocks(string $html): array
    {
        $prefix = '__TF_PROT_' . bin2hex(random_bytes(4)) . '_';
        while (str_contains($html, $prefix)) {
            $prefix = '__TF_PROT_' . bin2hex(random_bytes(4)) . '_';
        }

        $blocks = [];
        $index = 0;

        $protected = preg_replace_callback(
            '/<(script|noscript|style)\b[^>]*>[\s\S]*?<\/\1\s*>/i',
            static function (array $matches) use (&$blocks, &$index, $prefix): string {
                $token = '<!--' . $prefix . $index . '__-->';
                $blocks[$token] = $matches[0];
                $index++;

                return $token;
            },
            $html
        );

        return [$protected ?? $html, $blocks, $prefix];
    }

    /**
     * @param array<string, string> $blocks
     */
    private static function restoreRawBlocks(string $html, array $blocks): string
    {
        if ($blocks === []) {
            return $html;
        }

        return strtr($html, $blocks);
    }

    private static function localizeTextNodes(DOMElement $root, string $tokenPrefix): void
    {
        $textNodes = [];
        self::collectLocalizableTextNodes($root, $textNodes, $tokenPrefix);

        foreach ($textNodes as $textNode) {
            $value = $textNode->nodeValue ?? '';
            if ($value === '') {
                continue;
            }

            $translated = strtr($value, self::ID_LOCALE_REPLACEMENTS);
            if ($translated !== $value) {
                $textNode->nodeValue = $translated;
            }
        }
    }

    /**
     * @param list<DOMText> $collected
     */
    private static function collectLocalizableTextNodes(DOMNode $node, array &$collected, string $tokenPrefix): void
    {
        if ($node instanceof DOMElement) {
            $tag = strtolower($node->tagName);
            if (in_array($tag, ['script', 'noscript', 'style', 'textarea', 'code'], true)) {
                return;
            }
        }

        if ($node instanceof DOMText) {
            if (! str_contains($node->nodeValue ?? '', $tokenPrefix)) {
                $collected[] = $node;
            }

            return;
        }

        foreach ($node->childNodes as $child) {
            self::collectLocalizableTextNodes($child, $collected, $tokenPrefix);
        }
    }

    private static function stripBloatedFormatting(DOMXPath $xpath): void
    {
        $nodes = $xpath->query('//*[@id="__tf_root__"]//*[self::div or self::p or self::span or self::section or self::ul or self::li]');
        if (! $nodes) {
            return;
        }

        foreach ($nodes as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            if ($node->hasAttribute('class')) {
                $classes = preg_split('/\s+/', trim($node->getAttribute('class'))) ?: [];
                $filtered = array_values(array_filter(
                    $classes,
                    static fn (string $cls): bool => $cls !== '' && ! in_array($cls, self::BLOATED_CLASSES, true)
                ));

                if ($filtered === []) {
                    $node->removeAttribute('class');
                } else {
                    $node->setAttribute('class', implode(' ', $filtered));
                }
            }

            if ($node->hasAttribute('style')) {
                $cleanedStyle = self::stripBloatedInlineStyles($node->getAttribute('style'));
                if ($cleanedStyle === '') {
                    $node->removeAttribute('style');
                } else {
                    $node->setAttribute('style', $cleanedStyle);
                }
            }
        }
    }

    private static function stripBloatedInlineStyles(string $style): string
    {
        $declarations = array_filter(array_map('trim', explode(';', $style)));
        $kept = [];

        foreach ($declarations as $decl) {
            if (! str_contains($decl, ':')) {
                continue;
            }

            [$prop, $val] = array_map('trim', explode(':', $decl, 2));
            $propLower = strtolower($prop);

            if (in_array($propLower, ['border-radius', 'box-shadow', 'padding', 'padding-top', 'padding-bottom', 'padding-left', 'padding-right'], true)) {
                continue;
            }

            $kept[] = $prop . ': ' . $val;
        }

        return implode('; ', $kept);
    }

    /**
     * Normalize leaf ISSN elements (p/div/span) matching ^(E-ISSN|P-ISSN|ISSN)\s*:\s*(\S.+)$
     * that have NO descendant a, ul, ol, img, or button.
     */
    private static function normalizeIssnCards(DOMDocument $dom, DOMXPath $xpath): void
    {
        $candidates = $xpath->query('//*[@id="__tf_root__"]//*[self::p or self::div or self::span]');
        if (! $candidates) {
            return;
        }

        $matchedElements = [];
        foreach ($candidates as $el) {
            if ($el instanceof DOMElement) {
                $matchedElements[] = $el;
            }
        }

        // Process innermost nodes first so parent wrapper divs are skipped when a child <p> matches
        $matchedElements = array_reverse($matchedElements);

        foreach ($matchedElements as $el) {
            if (! $el->parentNode) {
                continue;
            }

            // Leaf-element guard: must NOT contain a, ul, ol, img, button, or already-converted ISSN card
            $forbidden = $xpath->query('.//*[self::a or self::ul or self::ol or self::img or self::button or self::table or self::form or self::iframe or contains(concat(" ", normalize-space(@class), " "), " tf-sidebar-issn-card ")]', $el);
            if ($forbidden && $forbidden->length > 0) {
                continue;
            }

            // If element is a wrapper div/p containing nested p/div, skip the wrapper so only the leaf converts
            $nestedBlocks = $xpath->query('.//*[self::p or self::div]', $el);
            if ($nestedBlocks && $nestedBlocks->length > 0) {
                continue;
            }

            // If element is a <span> whose parent <p> or <div> has identical trimmed text, let the parent convert instead
            if (strtolower($el->tagName) === 'span' && $el->parentNode instanceof DOMElement) {
                $parentTag = strtolower($el->parentNode->tagName);
                if (in_array($parentTag, ['p', 'div'], true)
                    && self::normalizeWhitespace($el->parentNode->textContent) === self::normalizeWhitespace($el->textContent)
                ) {
                    continue;
                }
            }

            $text = self::normalizeWhitespace($el->textContent);
            if (! preg_match('/^(E-ISSN|P-ISSN|ISSN)\s*:\s*(\S.+)$/iu', $text, $matches)) {
                continue;
            }

            $label = strtoupper($matches[1]) . ':';
            $value = trim($matches[2]);

            $card = $dom->createElement('div');
            $card->setAttribute('class', 'tf-sidebar-issn-card');

            self::appendSvgFragment($dom, $card, self::SVG_ISSN);

            $labelSpan = $dom->createElement('span');
            $labelSpan->setAttribute('class', 'tf-sidebar-issn-label');
            $labelSpan->appendChild($dom->createTextNode($label));
            $card->appendChild($labelSpan);

            $card->appendChild($dom->createTextNode(' '));

            $valueSpan = $dom->createElement('span');
            $valueSpan->setAttribute('class', 'tf-sidebar-issn-value');
            $valueSpan->appendChild($dom->createTextNode($value));
            $card->appendChild($valueSpan);

            $el->parentNode->replaceChild($card, $el);
        }
    }

    /**
     * When $blockType === 'page', NEVER emit or preserve inner <a> tags.
     */
    private static function neutralizeAllAnchorsForPageBlock(DOMDocument $dom, DOMXPath $xpath, string $tokenPrefix): void
    {
        $anchors = $xpath->query('//*[@id="__tf_root__"]//a');
        if (! $anchors) {
            return;
        }

        $anchorList = [];
        foreach ($anchors as $a) {
            if ($a instanceof DOMElement) {
                $anchorList[] = $a;
            }
        }

        foreach ($anchorList as $anchor) {
            if (! $anchor->parentNode) {
                continue;
            }

            $span = $dom->createElement('span');

            if (self::hasUnsafeHref($anchor) || self::containsProtectedToken($anchor, $tokenPrefix) || self::containsMediaElement($xpath, $anchor)) {
                while ($anchor->firstChild) {
                    $span->appendChild($anchor->firstChild);
                }
                $anchor->parentNode->replaceChild($span, $anchor);
                continue;
            }

            $rawText = self::normalizeWhitespace($anchor->textContent);
            $cleanText = self::stripAllEmojis($rawText);

            if ($cleanText !== '') {
                $svg = self::resolveSvgForText($rawText, $cleanText);
                $span->setAttribute('class', 'tf-sidebar-page-item inline-flex items-center gap-2');
                self::appendSvgFragment($dom, $span, $svg);
                $labelNode = $dom->createElement('span');
                $labelNode->appendChild($dom->createTextNode($cleanText));
                $span->appendChild($labelNode);
            } else {
                while ($anchor->firstChild) {
                    $span->appendChild($anchor->firstChild);
                }
            }

            $anchor->parentNode->replaceChild($span, $anchor);
        }
    }

    private static function enhanceLinks(DOMDocument $dom, DOMXPath $xpath, string $tokenPrefix): void
    {
        $anchors = $xpath->query('//*[@id="__tf_root__"]//a');
        if (! $anchors) {
            return;
        }

        $anchorList = [];
        foreach ($anchors as $a) {
            if ($a instanceof DOMElement) {
                $anchorList[] = $a;
            }
        }

        foreach ($anchorList as $anchor) {
            if (! $anchor->parentNode) {
                continue;
            }

            // Security guard: neutralize javascript:/data:/vbscript: links
            if (self::hasUnsafeHref($anchor)) {
                $neutralSpan = $dom->createElement('span');
                $neutralSpan->setAttribute('class', 'tf-sidebar-neutralized-link');
                $neutralSpan->appendChild($dom->createTextNode(self::normalizeWhitespace($anchor->textContent)));
                $anchor->parentNode->replaceChild($neutralSpan, $anchor);
                continue;
            }

            $href = trim($anchor->getAttribute('href'));
            if ($href === '' || self::containsProtectedToken($anchor, $tokenPrefix) || self::containsMediaElement($xpath, $anchor)) {
                continue;
            }

            $rawText = self::normalizeWhitespace($anchor->textContent);
            $cleanText = self::stripAllEmojis($rawText);

            if ($cleanText === '') {
                continue;
            }

            $originalClasses = $anchor->getAttribute('class');
            $isCta = self::isPrimaryCtaLink($cleanText, $originalClasses);
            $svg = self::resolveSvgForText($rawText, $cleanText, $href);

            // Preserve safe attributes
            $target = $anchor->getAttribute('target');
            $rel = $anchor->getAttribute('rel');
            $title = $anchor->getAttribute('title');

            while ($anchor->firstChild) {
                $anchor->removeChild($anchor->firstChild);
            }
            $anchor->removeAttribute('style');

            if ($isCta) {
                $anchor->setAttribute('class', 'tf-sidebar-cta-btn');
                self::appendSvgFragment($dom, $anchor, $svg);
                $labelSpan = $dom->createElement('span');
                $labelSpan->appendChild($dom->createTextNode($cleanText));
                $anchor->appendChild($labelSpan);
            } else {
                $anchor->setAttribute('class', 'tf-sidebar-custom-link');
                $inner = $dom->createElement('span');
                $inner->setAttribute('class', 'tf-sidebar-link-left inline-flex items-center gap-2 min-w-0');
                self::appendSvgFragment($dom, $inner, $svg);
                $labelSpan = $dom->createElement('span');
                $labelSpan->appendChild($dom->createTextNode($cleanText));
                $inner->appendChild($labelSpan);

                $anchor->appendChild($inner);
                self::appendSvgFragment($dom, $anchor, self::SVG_CHEVRON_RIGHT);
            }

            if ($target !== '') {
                $anchor->setAttribute('target', $target);
            }
            if ($rel !== '') {
                $anchor->setAttribute('rel', $rel);
            }
            if ($title !== '') {
                $anchor->setAttribute('title', $title);
            }

            // Prevent parent <li> or <p> from adding double borders/padding around full-width link items
            if ($anchor->parentNode instanceof DOMElement) {
                $parentTag = strtolower($anchor->parentNode->tagName);
                if (in_array($parentTag, ['li', 'p'], true) && self::elementHasOnlySingleChildElement($anchor->parentNode, $anchor)) {
                    $existingParentClass = trim($anchor->parentNode->getAttribute('class'));
                    $wrapClasses = 'tf-sidebar-link-wrap !m-0 !p-0 !border-0';
                    $anchor->parentNode->setAttribute(
                        'class',
                        $existingParentClass !== '' ? $existingParentClass . ' ' . $wrapClasses : $wrapClasses
                    );
                }
            }
        }
    }

    private static function replaceRemainingTextEmojis(DOMDocument $dom, DOMElement $root, string $tokenPrefix): void
    {
        $textNodes = [];
        self::collectTextNodes($root, $textNodes, $tokenPrefix);

        $emojiRegex = '/([\x{1F1E6}-\x{1F1FF}]{2}|\p{Extended_Pictographic}(?:\x{FE0F}|\x{200D}\p{Extended_Pictographic}\x{FE0F}?)*)/u';

        foreach ($textNodes as $textNode) {
            $value = $textNode->nodeValue ?? '';
            if ($value === '' || ! preg_match($emojiRegex, $value)) {
                continue;
            }

            $parts = preg_split($emojiRegex, $value, -1, PREG_SPLIT_DELIM_CAPTURE);
            if (! is_array($parts) || ! $textNode->parentNode) {
                continue;
            }

            $fragment = $dom->createDocumentFragment();

            foreach ($parts as $part) {
                if ($part === '') {
                    continue;
                }

                if (preg_match($emojiRegex, $part)) {
                    $svg = self::mapEmojiToSvg($part) ?? self::resolveSvgForText($value, self::stripAllEmojis($value));
                    self::appendSvgFragment($dom, $fragment, $svg);
                } else {
                    $cleanPart = str_replace("\u{FE0F}", '', $part);
                    if ($cleanPart !== '') {
                        $fragment->appendChild($dom->createTextNode($cleanPart));
                    }
                }
            }

            $textNode->parentNode->replaceChild($fragment, $textNode);
        }
    }

    /**
     * Normalize colored sidebar section title banners (e.g. "For Author", "Template", "Contact Us", "Visitors")
     * so icon and title align cleanly on a single line with high-contrast white semantic icons.
     */
    private static function normalizeSectionBanners(DOMDocument $dom, DOMXPath $xpath, string $tokenPrefix): void
    {
        $candidates = $xpath->query('//*[@id="__tf_root__"]//*[self::div or self::p or self::h2 or self::h3 or self::h4]');
        if (! $candidates) {
            return;
        }

        $elements = [];
        foreach ($candidates as $el) {
            if ($el instanceof DOMElement) {
                $elements[] = $el;
            }
        }

        foreach ($elements as $el) {
            if (! $el->parentNode || self::containsProtectedToken($el, $tokenPrefix)) {
                continue;
            }

            $existingClass = trim($el->getAttribute('class'));
            if (str_contains($existingClass, 'tf-sidebar-issn-card') || str_contains($existingClass, 'tf-sidebar-section-banner')) {
                continue;
            }

            // Skip wrapper containers that hold links, lists, images, forms, tables, or nested blocks
            $forbidden = $xpath->query('.//*[self::a or self::ul or self::ol or self::img or self::button or self::table or self::form or self::iframe or self::div or self::p]', $el);
            if ($forbidden && $forbidden->length > 0) {
                continue;
            }

            $style = strtolower($el->getAttribute('style'));
            $hasColoredBg = (bool) preg_match('/background(?:-color)?\s*:/i', $style)
                || (bool) preg_match('/\bbg-(?!white\b|transparent\b|gray-50\b|slate-50\b|neutral-50\b)[a-z0-9#\[\]-]+/i', $existingClass);

            if (! $hasColoredBg) {
                continue;
            }

            $rawText = self::normalizeWhitespace($el->textContent);
            $cleanText = self::stripAllEmojis($rawText);
            if ($cleanText === '' || mb_strlen($cleanText, 'UTF-8') > 60) {
                continue;
            }

            $svg = self::resolveSvgForText($rawText, $cleanText);

            while ($el->firstChild) {
                $el->removeChild($el->firstChild);
            }

            $el->setAttribute(
                'class',
                $existingClass !== '' ? $existingClass . ' tf-sidebar-section-banner' : 'tf-sidebar-section-banner'
            );

            self::appendSvgFragment($dom, $el, $svg);
            $labelSpan = $dom->createElement('span');
            $labelSpan->setAttribute('class', 'tf-sidebar-section-banner-title');
            $labelSpan->appendChild($dom->createTextNode($cleanText));
            $el->appendChild($labelSpan);
        }
    }

    /**
     * @param list<DOMText> $collected
     */
    private static function collectTextNodes(DOMNode $node, array &$collected, string $tokenPrefix): void
    {
        if ($node instanceof DOMElement) {
            $tag = strtolower($node->tagName);
            $cls = $node->getAttribute('class');

            if (in_array($tag, ['script', 'noscript', 'style', 'svg'], true)
                || str_contains($cls, 'tf-sidebar-custom-link')
                || str_contains($cls, 'tf-sidebar-cta-btn')
                || str_contains($cls, 'tf-sidebar-issn-card')
            ) {
                return;
            }
        }

        if ($node instanceof DOMText) {
            if (! str_contains($node->nodeValue ?? '', $tokenPrefix)) {
                $collected[] = $node;
            }

            return;
        }

        foreach ($node->childNodes as $child) {
            self::collectTextNodes($child, $collected, $tokenPrefix);
        }
    }

    private static function hasUnsafeHref(DOMElement $anchor): bool
    {
        if (! $anchor->hasAttribute('href')) {
            return false;
        }

        $href = $anchor->getAttribute('href');
        $decoded = html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $collapsed = preg_replace('/[\x00-\x20\x7F]+/u', '', $decoded) ?? '';

        return (bool) preg_match('/^(javascript|data|vbscript):/i', $collapsed);
    }

    private static function containsProtectedToken(DOMElement $element, string $tokenPrefix): bool
    {
        foreach ($element->childNodes as $child) {
            if ($child->nodeType === XML_COMMENT_NODE && str_contains($child->nodeValue ?? '', $tokenPrefix)) {
                return true;
            }
            if ($child instanceof DOMElement && self::containsProtectedToken($child, $tokenPrefix)) {
                return true;
            }
        }

        return false;
    }

    private static function containsMediaElement(DOMXPath $xpath, DOMElement $element): bool
    {
        $media = $xpath->query('.//*[self::img or self::svg or self::video or self::iframe]', $element);

        return $media !== false && $media->length > 0;
    }

    private static function elementHasOnlySingleChildElement(DOMElement $parent, DOMElement $target): bool
    {
        foreach ($parent->childNodes as $child) {
            if ($child->isSameNode($target)) {
                continue;
            }
            if ($child->nodeType === XML_TEXT_NODE && trim($child->nodeValue ?? '') === '') {
                continue;
            }

            return false;
        }

        return true;
    }

    private static function isPrimaryCtaLink(string $cleanText, string $originalClasses): bool
    {
        $lower = mb_strtolower($cleanText, 'UTF-8');

        $ctaPhrases = [
            'about this journal',
            'about the journal',
            'tentang jurnal ini',
            'submit an article',
            'submit article',
            'submit manuscript',
            'kirim artikel',
        ];

        foreach ($ctaPhrases as $phrase) {
            if ($lower === $phrase || str_contains($lower, $phrase)) {
                return true;
            }
        }

        return (bool) preg_match('/\b(bg-indigo-\d+|bg-blue-\d+|bg-primary-\d+|tf-btn-primary|btn-primary)\b/i', $originalClasses);
    }

    private static function resolveSvgForText(string $rawText, string $cleanText, string $href = ''): string
    {
        $emojiRegex = '/([\x{1F1E6}-\x{1F1FF}]{2}|\p{Extended_Pictographic}(?:\x{FE0F}|\x{200D}\p{Extended_Pictographic}\x{FE0F}?)*)/u';

        if (preg_match_all($emojiRegex, $rawText, $matches)) {
            foreach ($matches[0] as $emoji) {
                $mapped = self::mapEmojiToSvg($emoji);
                if ($mapped !== null) {
                    return $mapped;
                }
            }
        }

        if ($href !== '' && str_starts_with(strtolower($href), 'mailto:')) {
            return self::SVG_MAIL;
        }

        $lower = mb_strtolower($cleanText, 'UTF-8');

        $keywordRules = [
            // Specific multi-word statements first before broader policy/about matches
            [['open access statement', 'pernyataan akses terbuka'], self::SVG_BOOK_OPEN],
            [['author guidelines', 'panduan penulis', 'instructions for authors'], self::SVG_BOOK_OPEN],
            [['about this journal', 'about the journal', 'tentang jurnal', 'about', 'tentang'], self::SVG_BOOK_OPEN],
            [['history', 'sejarah'], self::SVG_SCROLL],
            [['focus & scope', 'focus and scope', 'fokus & ruang lingkup', 'fokus dan ruang lingkup', 'aims & scope', 'aims and scope', 'aims', 'ruang lingkup'], self::SVG_TARGET],
            [['peer-reviewers', 'peer reviewers'], self::SVG_USERS],
            [['peer review', 'mitra bestari', 'search', 'pencarian'], self::SVG_SEARCH],
            [['publication ethics', 'etika publikasi', 'plagiarism', 'plagiarisme', 'ethics', 'etika'], self::SVG_SHIELD_CHECK],
            [['open access policy', 'kebijakan akses terbuka', 'open access', 'akses terbuka', 'repository', 'repositori'], self::SVG_GLOBE],
            [['indexing', 'indeksasi', 'statistik pengunjung', 'stat counter', 'visitors', 'pengunjung', 'stat'], self::SVG_BAR_CHART],
            [['archive policy', 'kebijakan pengarsipan', 'archive', 'arsip'], self::SVG_ARCHIVE],
            [['license', 'lisensi'], self::SVG_SCALE],
            [['apc', 'biaya', 'fee', 'article processing charge'], self::SVG_CREDIT_CARD],
            [['editorial', 'people', 'pengelola', 'reviewer', 'penerbit', 'publisher'], self::SVG_USERS],
            [['contact', 'kontak', 'hubungi'], self::SVG_MAIL],
            [['for author', 'untuk penulis'], self::SVG_PEN_TOOL],
            [['template', 'templat', 'author', 'penulis'], self::SVG_FILE_TEXT],
            [['frequency', 'frekuensi'], self::SVG_CALENDAR],
        ];

        foreach ($keywordRules as [$keywords, $svg]) {
            foreach ($keywords as $keyword) {
                if (str_contains($lower, $keyword)) {
                    return $svg;
                }
            }
        }

        return self::SVG_FILE_TEXT;
    }

    private static function mapEmojiToSvg(string $emoji): ?string
    {
        $normalized = str_replace("\u{FE0F}", '', $emoji);

        $map = [
            '📜' => self::SVG_SCROLL,
            '🎯' => self::SVG_TARGET,
            '🔍' => self::SVG_SEARCH,
            '🔎' => self::SVG_SEARCH,
            '🔒' => self::SVG_SHIELD_CHECK,
            '🔐' => self::SVG_SHIELD_CHECK,
            '🌐' => self::SVG_GLOBE,
            '📊' => self::SVG_BAR_CHART,
            '📈' => self::SVG_BAR_CHART,
            '🗂' => self::SVG_ARCHIVE,
            '📁' => self::SVG_ARCHIVE,
            '📖' => self::SVG_BOOK_OPEN,
            '📚' => self::SVG_BOOK_OPEN,
            '⚖' => self::SVG_SCALE,
            '💰' => self::SVG_CREDIT_CARD,
            '💳' => self::SVG_CREDIT_CARD,
            '👥' => self::SVG_USERS,
            '👤' => self::SVG_USERS,
            '📧' => self::SVG_MAIL,
            '✉' => self::SVG_MAIL,
            '📄' => self::SVG_FILE_TEXT,
            '📝' => self::SVG_FILE_TEXT,
            '📅' => self::SVG_CALENDAR,
        ];

        return $map[$normalized] ?? null;
    }

    private static function stripAllEmojis(string $text): string
    {
        $cleaned = preg_replace(
            '/([\x{1F1E6}-\x{1F1FF}]{2}|\p{Extended_Pictographic}(?:\x{FE0F}|\x{200D}\p{Extended_Pictographic}\x{FE0F}?)*|\x{FE0F}|\x{200D})/u',
            '',
            $text
        ) ?? $text;

        return self::normalizeWhitespace($cleaned);
    }

    private static function normalizeWhitespace(string $text): string
    {
        $normalized = str_replace("\u{00A0}", ' ', $text);

        return trim(preg_replace('/\s+/u', ' ', $normalized) ?? $normalized);
    }

    private static function appendSvgFragment(DOMDocument $dom, DOMNode $target, string $svgMarkup): void
    {
        $fragment = $dom->createDocumentFragment();
        if ($fragment->appendXML($svgMarkup)) {
            $target->appendChild($fragment);
        }
    }
}
