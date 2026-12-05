@php
    $primaryColor = $settings['primary_color'] ?? '#10147E';
    $secondaryColor = $settings['secondary_color'] ?? '#005596';

    // Get PDF Galley for citation_pdf_url (Google Scholar) — strict PDF only, never fallback to HTML/XML
    $pdfGalley = $article->galleys?->first(function ($galley) {
        $label = strtolower(trim((string) ($galley->label ?? '')));
        $mime = strtolower(trim((string) (optional($galley->file)->mime_type ?? '')));
        return str_contains($mime, 'pdf') || str_contains($label, 'pdf');
    });

    // Get HTML Galley separately for citation_fulltext_html_url (Google Scholar)
    $htmlGalley = $article->galleys?->first(function ($galley) {
        $label = strtolower(trim((string) ($galley->label ?? '')));
        $mime = strtolower(trim((string) (optional($galley->file)->mime_type ?? '')));
        return str_contains($mime, 'html') || $label === 'html' || str_contains($label, 'html');
    });

    // Publication date logic
    $publicationDate = $issue?->published_at ?? $article->published_at;

    // -------------------------------------------------------
    // Pre-compute shared variables used in both meta tags
    // and the references section HTML
    // -------------------------------------------------------
    $pub         = $article->currentPublication ?? $article;
    $pubTitle    = $pub->title ?? $article->title;
    $pubDate     = $pub->date_published ?? ($issue?->published_at ?? $article->published_at);
    $pubPages    = $pub->pages ?? $article->pages;
    $pubDoi      = $pub->doi ?? $article->doi;
    $pubKeywords = $pub->keywords ?? $article->keywords;
    $pubAbstract = $pub->abstract ?? $article->abstract;
    
    // Fetch ALL authors across both submission_id and publication_id scopes
    // Deduplicate by first_name+last_name+email to prevent duplicate citation_author meta tags
    $pubAuthors  = \App\Models\SubmissionAuthor::where(function ($q) use ($article, $pub) {
        $q->where('submission_id', $article->id);
        if (isset($pub->id)) {
            $q->orWhere('publication_id', $pub->id);
        }
    })->orderBy('sort_order')->orderBy('created_at')->get()->unique(function ($author) {
        return strtolower(trim(($author->first_name ?? '') . '|' . ($author->last_name ?? '') . '|' . ($author->email ?? '')));
    })->values();

    // BCP47 locale (id_ID → id, en_US → en)
    $rawLocale   = $article->locale ?? app()->getLocale() ?? 'en';
    $bcp47Locale = preg_replace('/_[A-Z]{2}$/', '', $rawLocale);

    // ISSN — prioritize model fields, then fallback to journal settings
    $issnOnline = $journal->issn_online ?? $journal->getSetting('issn.online') ?? null;
    $issnPrint  = $journal->issn_print  ?? $journal->getSetting('issn.print')  ?? null;
    $issnValue  = $issnOnline ?? $issnPrint ?? null;

    // Pages
    $firstPage = $lastPage = null;
    if ($pubPages) {
        $pageParts = explode('-', $pubPages, 2);
        $firstPage = trim($pageParts[0]);
        $lastPage  = isset($pageParts[1]) ? trim($pageParts[1]) : null;
    }

    // Keywords
    $processedKeywords = [];
    if ($pubKeywords) {
        $rawK = is_string($pubKeywords)
            ? (str_starts_with(trim($pubKeywords), '[') ? json_decode($pubKeywords, true) : explode(',', $pubKeywords))
            : (is_iterable($pubKeywords) ? $pubKeywords : []);
        foreach ($rawK as $k) {
            $val = is_array($k)
                ? ($k['value'] ?? ($k['content'] ?? ($k['name'] ?? null)))
                : (is_object($k) ? ($k->content ?? ($k->value ?? ($k->name ?? null))) : $k);
            if ($val) $processedKeywords[] = trim((string) $val);
        }
    }

    // Build parsed references array — split raw text by newline, strip empty lines
    // OJS uses Citation objects; we use the raw references field split by newline as equivalent
    $parsedRefs = [];
    $rawRefs = $pub->references ?? $article->references ?? null;
    if ($rawRefs) {
        $parsedRefs = array_values(array_filter(
            array_map('trim', explode("\n", $rawRefs)),
            fn($r) => strlen($r) > 5
        ));
    }

    // PDF galley URL — SEO-friendly direct PDF download route (.pdf suffix for Google Scholar)
    $pdfGalleyUrl = null;
    if ($pdfGalley) {
        $pdfSlug = \Illuminate\Support\Str::slug($pubTitle) ?: ('article-' . $article->seq_id);
        $pdfGalleyUrl = route('journal.article.download.pdf', [
            'journal'  => $journal->slug,
            'seq_id'   => $article->seq_id,
            'filename' => $pdfSlug,
        ]);
    }

    $htmlGalleyUrl = null;
    if ($htmlGalley) {
        $htmlGalleyUrl = route('journal.article.galley', [
            'journal' => $journal->slug,
            'article' => $article->seq_id,
            'galley'  => $htmlGalley->seq_id ?? $htmlGalley->id,
        ]);
    }

    // Copyright
    $copyrightHolder = $pub->copyright_holder ?? ($journal->publisher ?? $journal->name);
    $copyrightYear   = $pub->copyright_year ?? ($issue->year ?? date('Y'));
    $licenseUrl      = $pub->license_url ?? ($journal->license_url ?? null);

    $articleUrl = route('journal.public.article', ['journal' => $journal->slug, 'article' => $article->seq_id]);
@endphp

<x-layouts.public :journal="$journal" :settings="$settings" :title="$pubTitle . ' | ' . $journal->name" :canonical="$articleUrl" :article="true" :hide-sidebar="true">



    {{-- ============================================ --}}
    {{-- GOOGLE SCHOLAR META TAGS (Keep existing) --}}
    {{-- ============================================ --}}
    {{-- ============================================ --}}
    {{-- GOOGLE SCHOLAR / HIGHWIRE PRESS META TAGS --}}
    {{-- CRITICAL for academic indexing --}}
    {{-- ============================================ --}}
    @push('meta_tags')
<meta property="og:type" content="article">
<meta property="og:description" content="{{ Str::limit(trim(strip_tags(html_entity_decode($pubAbstract ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8'))), 200) }}">
@if($pubDate)
<meta property="article:published_time" content="{{ $pubDate->toIso8601String() }}">
@endif
@php
    $metaTags = [];
    $metaTags[] = '<meta name="gs_meta_revision" content="1.1"/>';
    $metaTags[] = '<meta name="citation_journal_title" content="' . htmlspecialchars($journal->name) . '"/>';
    if ($journal->abbreviation) {
        $metaTags[] = '<meta name="citation_journal_abbrev" content="' . htmlspecialchars($journal->abbreviation) . '"/>';
    }
    if ($journal->publisher) {
        $metaTags[] = '<meta name="citation_publisher" content="' . htmlspecialchars($journal->publisher) . '"/>';
    }
    if ($issnValue) {
        $metaTags[] = '<meta name="citation_issn" content="' . htmlspecialchars($issnValue) . '"/>';
    }
    $metaTags[] = '<meta name="citation_title" content="' . htmlspecialchars($pubTitle) . '"/>';
    $metaTags[] = '<meta name="citation_language" content="' . $bcp47Locale . '"/>';
    if ($pubDate) {
        $metaTags[] = '<meta name="citation_date" content="' . $pubDate->format('Y/m/d') . '"/>';
        $metaTags[] = '<meta name="citation_publication_date" content="' . $pubDate->format('Y/m/d') . '"/>';
    }
    if ($article->published_at && $pubDate && $article->published_at->format('Y-m-d') !== $pubDate->format('Y-m-d')) {
        $metaTags[] = '<meta name="citation_online_date" content="' . $article->published_at->format('Y/m/d') . '"/>';
    }
    if ($issue) {
        if ($issue->volume && ($issue->show_volume ?? true)) {
            $metaTags[] = '<meta name="citation_volume" content="' . htmlspecialchars($issue->volume) . '"/>';
        }
        if ($issue->number && ($issue->show_number ?? true)) {
            $metaTags[] = '<meta name="citation_issue" content="' . htmlspecialchars($issue->number) . '"/>';
        }
    }
    if ($firstPage) {
        $metaTags[] = '<meta name="citation_firstpage" content="' . htmlspecialchars($firstPage) . '"/>';
    }
    if ($lastPage) {
        $metaTags[] = '<meta name="citation_lastpage" content="' . htmlspecialchars($lastPage) . '"/>';
    }
    if ($pubDoi) {
        $metaTags[] = '<meta name="citation_doi" content="' . htmlspecialchars($pubDoi) . '"/>';
    }
    foreach ($pubAuthors as $author) {
        $authorName = trim(($author->first_name ?? '') . ' ' . ($author->last_name ?? ''));
        if (empty($authorName)) {
            $authorName = $author->preferred_public_name ?? $author->name ?? null;
        }
        if ($authorName) {
            $metaTags[] = '<meta name="citation_author" content="' . htmlspecialchars($authorName) . '"/>';
            if ($author->affiliation) {
                $metaTags[] = '<meta name="citation_author_institution" content="' . htmlspecialchars($author->affiliation) . '"/>';
            }
            if ($author->orcid) {
                $metaTags[] = '<meta name="citation_author_orcid" content="' . htmlspecialchars($author->orcid) . '"/>';
            }
        }
    }
    foreach ($processedKeywords as $keyword) {
        $metaTags[] = '<meta name="citation_keywords" xml:lang="' . $bcp47Locale . '" content="' . htmlspecialchars($keyword) . '"/>';
    }
    $metaTags[] = '<meta name="citation_abstract_html_url" content="' . $articleUrl . '"/>';
    if ($htmlGalleyUrl) {
        $metaTags[] = '<meta name="citation_fulltext_html_url" content="' . $htmlGalleyUrl . '"/>';
    }
    if ($pdfGalleyUrl) {
        $metaTags[] = '<meta name="citation_pdf_url" content="' . $pdfGalleyUrl . '"/>';
    }
    $cleanPubAbstract = $pubAbstract
        ? trim(preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode($pubAbstract, ENT_QUOTES | ENT_HTML5, 'UTF-8'))))
        : '';
    if ($cleanPubAbstract !== '') {
        $metaTags[] = '<meta name="citation_abstract" xml:lang="' . $bcp47Locale . '" content="' . htmlspecialchars($cleanPubAbstract, ENT_QUOTES, 'UTF-8') . '"/>';
    }
    // citation_reference: prefer structured citations from DB (high precision),
    // fallback to runtime parser if citations haven't been processed yet.
    $dbCitations = $article->currentPublication?->citations ?? collect();
    if ($dbCitations->isNotEmpty()) {
        foreach ($dbCitations as $cit) {
            $metaTags[] = '<meta name="citation_reference" content="' . htmlspecialchars($cit->toScholarMetaContent()) . '"/>';
        }
    } elseif (!empty($parsedRefs)) {
        foreach ($parsedRefs as $ref) {
            $structuredRef = \App\Services\CitationParserService::toScholarMeta($ref);
            $metaTags[] = '<meta name="citation_reference" content="' . htmlspecialchars($structuredRef) . '"/>';
        }
    }


    // Dublin Core Metadata
    $metaTags[] = '<link rel="schema.DC" href="http://purl.org/dc/elements/1.1/"/>';
    $metaTags[] = '<meta name="DC.Title" content="' . htmlspecialchars($pubTitle) . '"/>';
    foreach ($pubAuthors as $author) {
        $dcName = trim(($author->first_name ?? '') . ' ' . ($author->last_name ?? ''));
        if (empty($dcName)) {
            $dcName = $author->preferred_public_name ?? $author->name ?? null;
        }
        if ($dcName) {
            $metaTags[] = '<meta name="DC.Creator.PersonalName" content="' . htmlspecialchars($dcName) . '"/>';
        }
    }
    if ($cleanPubAbstract !== '') {
        $metaTags[] = '<meta name="DC.Description" xml:lang="' . $bcp47Locale . '" content="' . htmlspecialchars($cleanPubAbstract, ENT_QUOTES, 'UTF-8') . '"/>';
    }
    if ($pubDate) {
        $metaTags[] = '<meta name="DC.Date.created" scheme="ISO8601" content="' . $pubDate->format('Y-m-d') . '"/>';
        $metaTags[] = '<meta name="DC.Date.dateSubmitted" scheme="ISO8601" content="' . ($article->submitted_at ? $article->submitted_at->format('Y-m-d') : $pubDate->format('Y-m-d')) . '"/>';
        $metaTags[] = '<meta name="DC.Date.issued" scheme="ISO8601" content="' . $pubDate->format('Y-m-d') . '"/>';
    }
    if ($pub->updated_at ?? false) {
        $metaTags[] = '<meta name="DC.Date.modified" scheme="ISO8601" content="' . $pub->updated_at->format('Y-m-d') . '"/>';
    }
    $metaTags[] = '<meta name="DC.Format" scheme="IMT" content="application/pdf"/>';
    $metaTags[] = '<meta name="DC.Language" scheme="ISO639-1" content="' . $bcp47Locale . '"/>';
    $metaTags[] = '<meta name="DC.Identifier" content="' . $article->seq_id . '"/>';
    if ($pubPages) {
        $metaTags[] = '<meta name="DC.Identifier.pageNumber" content="' . htmlspecialchars($pubPages) . '"/>';
    }
    if ($pubDoi) {
        $metaTags[] = '<meta name="DC.Identifier.DOI" content="' . htmlspecialchars($pubDoi) . '"/>';
    }
    $metaTags[] = '<meta name="DC.Identifier.URI" content="' . $articleUrl . '"/>';
    $metaTags[] = '<meta name="DC.Rights" content="Copyright (c) ' . $copyrightYear . ' ' . htmlspecialchars($copyrightHolder) . '"/>';
    if ($licenseUrl) {
        $metaTags[] = '<meta name="DC.Rights" content="' . htmlspecialchars($licenseUrl) . '"/>';
    }
    $metaTags[] = '<meta name="DC.Source" content="' . htmlspecialchars($journal->name) . '"/>';
    if ($issnValue) {
        $metaTags[] = '<meta name="DC.Source.ISSN" content="' . htmlspecialchars($issnValue) . '"/>';
    }
    if ($issue) {
        if ($issue->volume) {
            $metaTags[] = '<meta name="DC.Source.Volume" content="' . htmlspecialchars($issue->volume) . '"/>';
        }
        if ($issue->number) {
            $metaTags[] = '<meta name="DC.Source.Issue" content="' . htmlspecialchars($issue->number) . '"/>';
        }
    }
    $metaTags[] = '<meta name="DC.Source.URI" content="' . route('journal.public.home', $journal->slug) . '"/>';
    foreach ($processedKeywords as $keyword) {
        $metaTags[] = '<meta name="DC.Subject" xml:lang="' . $bcp47Locale . '" content="' . htmlspecialchars($keyword) . '"/>';
    }
    $metaTags[] = '<meta name="DC.Type" content="Text.Serial.Journal"/>';
    $metaTags[] = '<meta name="DC.Type.articleType" content="' . htmlspecialchars($article->section?->title ?? 'Articles') . '"/>';
@endphp
{!! implode("\n", $metaTags) !!}
@endpush
    {{-- Schema.org JSON-LD for ScholarlyArticle --}}
    @php
        $schemaData = [
            '@context' => 'https://schema.org',
            '@type' => 'ScholarlyArticle',
            'headline' => $pubTitle,
            'name' => $pubTitle,
            'description' => Str::limit($cleanPubAbstract, 300),
            'author' =>
                $pubAuthors
                    ?->map(function ($author) {
                        $a = [
                            '@type' => 'Person',
                            'name' => $author->name ?: trim(($author->first_name ?? $author->given_name ?? '') . ' ' . ($author->last_name ?? $author->family_name ?? '')),
                        ];
                        if (!empty($author->affiliation)) {
                            $a['affiliation'] = [
                                '@type' => 'Organization',
                                'name' => $author->affiliation,
                            ];
                        }
                        return $a;
                    })
                    ->toArray() ?? [],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $journal->publisher ?? $journal->name,
            ],
            'mainEntityOfPage' => $articleUrl,
        ];

        if ($publicationDate) {
            $schemaData['datePublished'] = $publicationDate->toIso8601String();
        }

        if ($article->created_at) {
            $schemaData['dateCreated'] = $article->created_at->toIso8601String();
        }

        if ($pub->updated_at) {
            $schemaData['dateModified'] = $pub->updated_at->toIso8601String();
        }

        if ($issue) {
            $schemaData['isPartOf'] = [
                '@type' => 'PublicationIssue',
                'issueNumber' => $issue->number ?? '',
                'isPartOf' => [
                    '@type' => 'PublicationVolume',
                    'volumeNumber' => $issue->volume ?? '',
                    'isPartOf' => [
                        '@type' => 'Periodical',
                        'name' => $journal->name,
                        'issn' => $journal->issn_online ?? $journal->issn_print,
                    ],
                ],
            ];
        }

        if ($pubDoi) {
            $schemaData['identifier'] = [
                '@type' => 'PropertyValue',
                'propertyID' => 'DOI',
                'value' => $pubDoi,
            ];
            $schemaData['sameAs'] = 'https://doi.org/' . $pubDoi;
        }
    @endphp
    <script type="application/ld+json">
        {!! json_encode($schemaData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
    </script>

    {{-- ============================================ --}}
    {{-- 2-COLUMN LAYOUT: MAIN CONTENT + SIDEBAR --}}
    {{-- T&F EDITORIAL CRISP DESIGN --}}
    {{-- ============================================ --}}
    <div class="flex flex-col lg:flex-row gap-10">

        {{-- ================= LEFT COLUMN (MAIN CONTENT - 75%) ================= --}}
        <main class="w-full lg:w-3/4 min-w-0 space-y-10">

            {{-- PREVIEW MODE BANNER (OJS STYLE) --}}
            @if (request()->has('preview') || request()->boolean('preview') || !empty($isPreview))
                <div class="p-3.5 rounded-[3px] bg-[#FDF8EC] border border-[#E8D39E] border-l-[3px] border-l-[#D94E1F] text-[#222222] flex items-start gap-3 mb-6">
                    <i class="fa-solid fa-eye text-[#D94E1F] mt-0.5 shrink-0"></i>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="tf-badge-oa">
                                {{ app()->getLocale() === 'id' ? 'MODE PRATINJAU' : 'PREVIEW MODE' }}
                            </span>
                            <span class="text-xs font-bold text-[#222222]">
                                {{ app()->getLocale() === 'id' ? 'Naskah Belum Diterbitkan' : 'Unpublished Manuscript' }}
                            </span>
                        </div>
                        <p class="text-xs text-[#555555] mt-1 leading-normal">
                            {{ app()->getLocale() === 'id'
                                ? 'Ini adalah tampilan pratinjau (preview) naskah yang belum diterbitkan secara resmi. Akses ini hanya tersedia untuk kebutuhan peninjauan editorial.'
                                : 'This is an unpublished preview of this article for editorial review purposes. It is not publicly accessible.' }}
                        </p>
                    </div>
                </div>
            @endif

            {{-- 1. TITLE --}}
            <div class="flex items-center gap-2 mb-2">
                <span class="text-xs font-bold uppercase tracking-tight text-[#555555]">{{ $article->section?->title ?? __('Research Article') }}</span>
                <span class="tf-badge-oa">Open Access</span>
            </div>
            <h1 class="text-2xl md:text-[32px] tf-serif font-bold text-[#222222] leading-tight tracking-[-0.015em] !mt-1">
                {{ $article->title }}
            </h1>
            {!! app(\App\Services\CitationService::class)->generateCOinS($article, $journal) !!}

            @if ($article->subtitle)
                <p class="text-xl text-slate-600 -mt-6">{{ $article->subtitle }}</p>
            @endif

            {{-- 2. AUTHORS --}}
            <div class="space-y-3">
                @if ($pubAuthors && $pubAuthors->isNotEmpty())
                    @foreach ($pubAuthors as $author)
                        <div class="leading-snug">
                            <div class="font-bold text-slate-900 text-lg">
                                {{ $author->name ?: trim(($author->first_name ?? $author->given_name ?? '') . ' ' . ($author->last_name ?? $author->family_name ?? '')) }}
                                @if ($author->is_corresponding && $author->email)
                                    @php
                                        $b64Email = base64_encode($author->email);
                                    @endphp
                                    <a href="#" 
                                       onclick="event.preventDefault(); window.location.href = 'mailto:' + atob('{{ $b64Email }}');"
                                       class="text-orange-500 hover:text-orange-600 transition-colors text-sm ml-1" 
                                       title="Contact Corresponding Author">
                                        <i class="fa-solid fa-envelope"></i>
                                    </a>
                                @elseif ($author->is_corresponding)
                                    <span class="text-orange-500 text-sm ml-1" title="Corresponding Author">
                                        <i class="fa-solid fa-envelope"></i>
                                    </span>
                                @endif
                                @if ($author->orcid)
                                    <a href="https://orcid.org/{{ $author->orcid }}" target="_blank"
                                        class="text-green-600 hover:text-green-700 ml-2"
                                        title="ORCID: {{ $author->orcid }}">
                                        <i class="fa-brands fa-orcid text-lg"></i>
                                    </a>
                                @endif
                            </div>
                            @if ($author->affiliation)
                                <div class="text-slate-500 text-sm italic">{{ $author->affiliation }}</div>
                            @endif
                        </div>
                    @endforeach
                @endif
            </div>

            {{-- 3. DOI --}}
            @php
                $doi = $article->currentPublication->doi ?? $article->doi;
            @endphp
            @if ($doi)
                <div class="flex items-center gap-2 flex-wrap text-sm">
                    <span class="font-bold text-[#222222]">DOI:</span>
                    <a href="https://doi.org/{{ $doi }}" target="_blank"
                        class="tf-link break-all">
                        https://doi.org/{{ $doi }}
                    </a>
                </div>
            @endif

            {{-- 4. KEYWORDS --}}
            @php
                $rawKeywords = $article->currentPublication->keywords ?? $article->keywords;
                $keywords = [];
                if (!empty($rawKeywords)) {
                    if (is_string($rawKeywords)) {
                        $keywords = array_filter(array_map('trim', explode(',', $rawKeywords)));
                    } elseif (is_array($rawKeywords)) {
                        $keywords = $rawKeywords;
                    }
                }
            @endphp

            @if (!empty($keywords))
                <div class="mb-6 text-sm">
                    <span class="font-bold text-[#222222]">Keywords:</span>
                    <span class="text-[#333333]">
                        @foreach ($keywords as $keyword)
                            @if (!$loop->first)
                                ,
                            @endif
                            <a href="{{ route('journal.public.search', ['journal' => $journal->slug, 'q' => $keyword]) }}"
                                class="tf-link">{{ $keyword }}</a>
                        @endforeach
                    </span>
                </div>
            @endif

            {{-- 5. ABSTRACT (Orange Underline) --}}
            @if ($article->abstract)
                <div class="pt-4 border-t border-[#DCDCDC]">
                    <h3 class="tf-h2 mb-3">
                        Abstract
                    </h3>
                    <div class="prose max-w-none tf-serif text-[15px] text-[#333333] leading-[1.75]">
                        {!! clean($article->abstract) !!}
                    </div>
                </div>
            @endif

            {{-- 6. DOWNLOADS CHART --}}
            <div class="pt-6 border-t border-[#DCDCDC]">
                <h3 class="tf-h2 mb-5">
                    Downloads
                </h3>

                {{-- Summary Stats (Inline) --}}
                <div class="flex gap-8 mb-6 text-center">
                    <div>
                        <div class="text-3xl font-bold text-blue-600">
                            {{ number_format($article->views_count) }}
                        </div>
                        <div class="text-sm text-slate-600 mt-1">Total Views</div>
                    </div>
                    <div>
                        <div class="text-3xl font-bold text-green-600">
                            {{ number_format($article->downloads_count) }}
                        </div>
                        <div class="text-sm text-slate-600 mt-1">Total Downloads</div>
                    </div>
                </div>

                {{-- Chart --}}
                <div class="h-64 w-full">
                    <canvas id="statsChart"></canvas>
                </div>

                {{-- Geographic Distribution (Admin Only) --}}
                @if (auth()->check() &&
                        auth()->user()->hasJournalPermission([
                            \App\Models\Role::LEVEL_ADMIN,
                            \App\Models\Role::LEVEL_MANAGER,
                            \App\Models\Role::LEVEL_EDITOR
                        ], $journal->id) &&
                        !empty($countryStats))
                    <div class="mt-8 pt-6 border-t border-slate-200">
                        <h4 class="text-lg font-bold text-slate-700 mb-4">
                            <i class="fa-solid fa-globe mr-2"></i>
                            Geographic Distribution (Top 10 Countries)
                        </h4>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="bg-slate-50 text-slate-600">
                                    <tr>
                                        <th class="px-4 py-2 text-left font-semibold">Country</th>
                                        <th class="px-4 py-2 text-right font-semibold">Views</th>
                                        <th class="px-4 py-2 text-left font-semibold">Percentage</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($countryStats as $stat)
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-4 py-3 font-medium text-slate-800">
                                                <i class="fa-solid fa-flag mr-2 text-slate-400"></i>
                                                {{ $stat->country_code }}
                                            </td>
                                            <td class="px-4 py-3 text-right text-slate-700">
                                                {{ number_format($stat->views) }}
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="flex items-center gap-2">
                                                    <div class="flex-1 bg-slate-200 rounded-full h-2 overflow-hidden">
                                                        <div class="h-full rounded-full bg-gradient-to-r from-blue-500 to-blue-600"
                                                            style="width: {{ $stat->percentage }}%"></div>
                                                    </div>
                                                    <span class="text-xs text-slate-500 min-w-[3rem] text-right">
                                                        {{ number_format($stat->percentage, 1) }}%
                                                    </span>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>

            {{-- 7. REFERENCES — OJS-compatible structure --}}
            {{-- OJS: <section class="item references"> with <p> per citation --}}
            {{-- Source: pkp/ojs article_details.tpl --}}
            @if (!empty($parsedRefs))
                <section class="item references pt-6 border-t border-[#DCDCDC]" id="references">
                    <h2 class="tf-h2 mb-4">
                        References
                    </h2>
                    <div class="value space-y-2 text-[#333333] text-sm leading-relaxed">
                        @foreach ($parsedRefs as $ref)
                            @php
                                // Escape the reference text, then linkify URLs (OJS: getRawCitationWithLinks())
                                $safeRef = e($ref);
                                $linkedRef = preg_replace_callback(
                                    '/(https?:\/\/[^\s\)\]>]+)/',
                                    function ($m) {
                                        $url = $m[1];
                                        // Strip trailing punctuation that's not part of the URL
                                        $trailing = '';
                                        if (preg_match('/[.,;:)\]]+$/', $url, $t)) {
                                            $url = substr($url, 0, -strlen($t[0]));
                                            $trailing = e($t[0]);
                                        }
                                        return '<a href="' . $url . '" target="_blank" rel="noopener noreferrer" '
                                            . 'class="text-blue-600 hover:text-blue-800 hover:underline break-all">'
                                            . $url . '</a>' . $trailing;
                                    },
                                    $safeRef
                                );
                            @endphp
                            <p class="reference-item">{!! $linkedRef !!}</p>
                        @endforeach
                    </div>
                </section>
            @elseif ($article->currentPublication->references ?? $article->references ?? null)
                {{-- Fallback: raw references text (OJS fallback: citationsRaw|escape|nl2br) --}}
                @php
                    $rawRefText = $article->currentPublication->references ?? $article->references;
                @endphp
                <section class="item references pt-6 border-t border-[#DCDCDC]" id="references">
                    <h2 class="tf-h2 mb-4">
                        References
                    </h2>
                    <div class="value text-[#333333] text-sm leading-relaxed">
                        {!! nl2br(e($rawRefText)) !!}
                    </div>
                </section>
            @endif

            {{-- 7.5. CITED BY --}}
            @php
                $citingSubmissions = $article->getCitingSubmissions();
            @endphp
            @if ($citingSubmissions->isNotEmpty())
                <section class="item cited-by pt-6 border-t border-[#DCDCDC]" id="citedBy">
                    <h2 class="tf-h2 mb-4">
                        Cited By
                    </h2>
                    <div class="space-y-4 text-[#333333] text-sm">
                        @foreach ($citingSubmissions as $citing)
                            @php
                                $citingAuthors = $citing->currentPublication->authors ?? $citing->authors;
                                $authorsText = $citingAuthors ? $citingAuthors->map(fn($a) => trim($a->first_name . ' ' . $a->last_name))->implode(', ') : '';
                            @endphp
                            <div class="border-l-[3px] border-[var(--tf-primary)] pl-4 py-1">
                                <p class="font-medium text-[#222222]">
                                    <a href="{{ route('journal.public.article', ['journal' => $citing->journal->slug, 'article' => $citing->seq_id]) }}" class="tf-link">
                                        {{ $citing->currentPublication->title ?? $citing->title }}
                                    </a>
                                </p>
                                <p class="text-[#555555] mt-1">{{ $authorsText }}</p>
                                <p class="text-[#555555] text-xs mt-1">
                                    {{ $citing->journal->name }}, Vol. {{ $citing->issue->volume ?? '-' }} No. {{ $citing->issue->number ?? '-' }} ({{ $citing->issue->year ?? '-' }})
                                </p>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- 8. SIMILAR ARTICLES --}}
            @if ($relatedArticles && $relatedArticles->isNotEmpty())
                <div class="pt-6 border-t border-[#DCDCDC]">
                    <h3 class="tf-h2 mb-4">
                        <i class="fa-solid fa-newspaper mr-2 text-[var(--tf-primary)]"></i>Similar Articles
                    </h3>
                    <div class="space-y-3 text-sm text-[#333333]">
                        @foreach ($relatedArticles as $related)
                            <div>
                                @php
                                    $authors = $related->authors
                                        ? $related->authors
                                            ->map(function ($author) {
                                                return trim($author->first_name . ' ' . $author->last_name);
                                            })
                                            ->implode(', ')
                                        : '';
                                    $issueLink = $related->issue
                                        ? route('journal.public.issue', [$journal->slug, $related->issue->seq_id])
                                        : '#';
                                    $issueText = $journal->name;
                                    if ($related->issue) {
                                        $issueText .=
                                            ': Vol. ' .
                                            ($related->issue->volume ?? '-') .
                                            ' No. ' .
                                            ($related->issue->number ?? '-') .
                                            ' (' .
                                            ($related->issue->year ?? '-') .
                                            '): ' .
                                            ($related->issue->published_at
                                                ? $related->issue->published_at->format('F')
                                                : '') .
                                            ': ' .
                                            $journal->name;
                                    }
                                @endphp
                                {{ $authors }},
                                <a href="{{ route('journal.public.article', ['journal' => $journal->slug, 'article' => $related->seq_id]) }}"
                                    class="tf-link font-medium">
                                    {{ $related->title }}
                                </a>,
                                <a href="{{ $issueLink }}" class="tf-link">
                                    {{ $issueText }}
                                </a>
                                @if (!empty($related->doi))
                                    <div class="text-xs mt-0.5">
                                        <span class="font-bold text-[#333333]">DOI:</span>
                                        <a href="https://doi.org/{{ $related->doi }}" target="_blank"
                                            class="tf-link">
                                            https://doi.org/{{ $related->doi }}
                                        </a>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

        </main>

        {{-- ================= RIGHT COLUMN (SIDEBAR - 25%) ================= --}}
        {{-- ================= RIGHT COLUMN (SIDEBAR - 25%) ================= --}}
        <aside class="w-full lg:w-1/4 space-y-6">

            {{-- ISSUE COVER (Clickable - Links to Issue Page) --}}
            @if ($issue)
                @if ($issue->cover_path)
                    <a href="{{ route('journal.public.issue', [$journal->slug, $issue->seq_id ?? $issue->id]) }}"
                        class="block hover:opacity-95 transition">
                        <img src="{{ Storage::disk('public')->url($issue->cover_path) }}" alt="{{ $issue->title }}"
                            class="w-full rounded-[2px] border border-[#DCDCDC]">
                    </a>
                @endif
            @endif

            {{-- FULL TEXT BUTTONS --}}
            <div class="tf-card overflow-hidden">
                <div class="tf-card-header flex items-center gap-2">
                    <i class="fa-solid fa-download text-[var(--tf-primary)] text-xs"></i>
                    <h4 class="tf-card-title">Full Text</h4>
                </div>
                <div class="p-4">
                    @if ($article->galleys && $article->galleys->isNotEmpty())
                        <div class="space-y-2">
                            @foreach ($article->galleys as $galley)
                                @php
                                    $downloadRoute = route('journal.article.galley', ['journal' => $journal->slug, 'article' => $article->seq_id, 'galley' => $galley->seq_id ?? $galley->id]);
                                @endphp
                                <a href="{{ $downloadRoute }}"
                                    class="tf-btn-primary w-full justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                        </path>
                                    </svg>
                                    {{ $galley->label ?? 'PDF' }}
                                </a>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-[#555555] text-center py-3">
                            <i class="fa-solid fa-file-circle-xmark mr-1"></i>
                            No files available.
                        </p>
                    @endif
                </div>
            </div>

            {{-- ISSUE INFORMATION --}}
            @if ($issue)
                <div class="tf-card overflow-hidden">
                    <div class="tf-card-header">
                        <h4 class="tf-card-title">Issue</h4>
                    </div>
                    <div class="p-4">
                        <a href="{{ route('journal.public.issue', [$journal->slug, $issue->seq_id ?? $issue->id]) }}"
                            class="block group">
                            <p class="font-semibold text-[#222222] group-hover:text-[var(--tf-link)] group-hover:underline">
                                Vol. {{ $issue->volume }} No. {{ $issue->number }} ({{ $issue->year }})
                            </p>
                            @if ($issue->title)
                                <p class="text-xs text-[#555555] mt-1">{{ $issue->title }}</p>
                            @endif
                        </a>
                    </div>
                </div>
            @endif

            @inject('citationService', 'App\Services\CitationService')
            @php
                $citations = $citationService->getAllFormats($article);
            @endphp

            <div x-data="{ format: 'APA', citations: @js($citations) }" class="tf-card overflow-hidden">
                <div class="tf-card-header">
                    <h4 class="tf-card-title">
                        More Citation Formats
                    </h4>
                </div>
                <div class="p-4">
                    <select x-model="format" class="tf-input w-full mb-3 text-xs p-2 bg-white">
                        <template x-for="(v, k) in citations" :key="k">
                            <option x-text="k"></option>
                        </template>
                    </select>

                    <div x-ref="citationOutput" class="bg-[#F4F4F4] p-3 border border-[#DCDCDC] rounded-[2px] text-xs font-mono leading-relaxed break-words text-[#333333]"
                        x-html="citations[format]"></div>

                    <button type="button"
                        @click="
                            if ($refs.citationOutput) {
                                navigator.clipboard.writeText($refs.citationOutput.innerText);
                            }
                            $el.innerText='Copied';
                            setTimeout(()=> $el.innerText='Copy Citation',2000);
                        "
                        class="mt-3 text-xs font-semibold tf-link cursor-pointer">
                        Copy Citation
                    </button>

                    {{-- DOWNLOAD --}}
                    <div class="mt-4 border-t border-[#E5E5E5] pt-3 text-xs text-[#333333] space-y-1.5">
                        <p class="font-bold text-[#222222] mb-1.5">Download Citation</p>
                        <a href="{{ route('citation.ris', ['journal' => $journal->slug, 'article' => $article->seq_id]) }}"
                            class="block tf-link">
                            ⬇ EndNote / Zotero / Mendeley (RIS)
                        </a>
                        <a href="{{ route('citation.bibtex', ['journal' => $journal->slug, 'article' => $article->seq_id]) }}"
                            class="block tf-link">
                            ⬇ BibTeX
                        </a>
                        <a href="{{ route('journal.article.jats', ['journal' => $journal->slug, 'article' => $article->seq_id]) }}"
                            class="block tf-link">
                            ⬇ JATS XML
                        </a>
                    </div>
                </div>
            </div>

            {{-- ARTICLE METADATA --}}
            <div class="tf-card overflow-hidden">
                <div class="tf-card-header">
                    <h4 class="tf-card-title">Article Info</h4>
                </div>
                <div class="p-4">
                    <dl class="space-y-3 text-sm">
                        @if ($publicationDate)
                            <div>
                                <dt class="text-[11px] font-bold text-[#555555] uppercase">Published</dt>
                                <dd class="text-[#222222] font-medium mt-0.5">{{ $publicationDate->format('d-M-Y') }}</dd>
                            </div>
                        @endif
                        @if ($article->section)
                            <div>
                                <dt class="text-[11px] font-bold text-[#555555] uppercase">Section</dt>
                                <dd class="text-[#222222] font-medium mt-0.5">{{ $article->section->name }}</dd>
                            </div>
                        @endif
                        @if ($article->pages)
                            <div>
                                <dt class="text-[11px] font-bold text-[#555555] uppercase">Pages</dt>
                                <dd class="text-[#222222] font-medium mt-0.5">{{ $article->pages }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </div>

            {{-- LICENSE --}}
            <x-public.article-license :journal="$journal" :publication="$article->currentPublication ?? $article" />

            {{-- FUNDING INFORMATION --}}
            @php
                $fundingInfo = $article->currentPublication?->funding_info ?? [];
            @endphp
            @if (!empty($fundingInfo) && is_array($fundingInfo))
                <div class="tf-card overflow-hidden">
                    <div class="tf-card-header flex items-center gap-2">
                        <i class="fa-solid fa-hand-holding-dollar text-[var(--tf-primary)] text-xs"></i>
                        <h4 class="tf-card-title">Funding</h4>
                    </div>
                    <div class="p-4">
                        <ul class="space-y-2 text-sm text-[#333333]">
                            @foreach ($fundingInfo as $funder)
                                @if (!empty($funder['funder_name']))
                                    <li>
                                        <span class="font-semibold text-[#222222]">{{ $funder['funder_name'] }}</span>
                                        @if (!empty($funder['award_number']))
                                            <span class="text-[#555555]"> — Grant: {{ $funder['award_number'] }}</span>
                                        @endif
                                        @if (!empty($funder['funder_doi']))
                                            <a href="https://doi.org/{{ $funder['funder_doi'] }}" target="_blank"
                                               class="ml-1 text-xs tf-link">
                                                <i class="fa-solid fa-external-link-alt"></i>
                                            </a>
                                        @endif
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            {{-- SHARE BUTTONS --}}
            <div class="tf-card overflow-hidden">
                <div class="tf-card-header">
                    <h4 class="tf-card-title">Share</h4>
                </div>
                <div class="p-4">
                    <div class="flex gap-2">
                        <a href="https://twitter.com/intent/tweet?url={{ urlencode(url()->current()) }}&text={{ urlencode($article->title) }}"
                            target="_blank" rel="noopener"
                            class="tf-btn-utility flex-1 py-2" aria-label="Share on X">
                            <i class="fa-brands fa-x-twitter"></i>
                        </a>
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}"
                            target="_blank" rel="noopener"
                            class="tf-btn-utility flex-1 py-2" aria-label="Share on Facebook">
                            <i class="fa-brands fa-facebook-f"></i>
                        </a>
                        <a href="https://www.linkedin.com/shareArticle?mini=true&url={{ urlencode(url()->current()) }}&title={{ urlencode($article->title) }}"
                            target="_blank" rel="noopener"
                            class="tf-btn-utility flex-1 py-2" aria-label="Share on LinkedIn">
                            <i class="fa-brands fa-linkedin-in"></i>
                        </a>
                        <a href="https://api.whatsapp.com/send?text={{ urlencode($article->title . ' ' . url()->current()) }}"
                            target="_blank" rel="noopener"
                            class="tf-btn-utility flex-1 py-2" aria-label="Share on WhatsApp">
                            <i class="fa-brands fa-whatsapp"></i>
                        </a>
                    </div>
                </div>
            </div>

        </aside>
    </div>

    {{-- ============================================ --}}
    {{-- CHART.JS INITIALIZATION SCRIPT --}}
    {{-- ============================================ --}}
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const ctx = document.getElementById('statsChart');
                if (!ctx) return;

                const chartLabels = @json($chartLabels ?? []);
                const viewsData = @json($viewsData ?? []);
                const downloadsData = @json($downloadsData ?? []);

                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: chartLabels,
                        datasets: [{
                                label: 'Views',
                                data: viewsData,
                                borderColor: 'rgb(59, 130, 246)',
                                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                                borderWidth: 2,
                                fill: true,
                                tension: 0.4,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                pointBackgroundColor: 'rgb(59, 130, 246)',
                                pointBorderColor: '#fff',
                                pointBorderWidth: 2,
                            },
                            {
                                label: 'Downloads',
                                data: downloadsData,
                                borderColor: 'rgb(34, 197, 94)',
                                backgroundColor: 'rgba(34, 197, 94, 0.1)',
                                borderWidth: 2,
                                fill: true,
                                tension: 0.4,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                pointBackgroundColor: 'rgb(34, 197, 94)',
                                pointBorderColor: '#fff',
                                pointBorderWidth: 2,
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        interaction: {
                            mode: 'index',
                            intersect: false,
                        },
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top',
                                labels: {
                                    usePointStyle: true,
                                    padding: 15,
                                    font: {
                                        size: 12,
                                        weight: '600'
                                    }
                                }
                            },
                            tooltip: {
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                titleFont: {
                                    size: 13,
                                    weight: 'bold'
                                },
                                bodyFont: {
                                    size: 12
                                },
                                padding: 12,
                                cornerRadius: 8,
                                displayColors: true,
                                callbacks: {
                                    label: function(context) {
                                        return context.dataset.label + ': ' + context.parsed.y
                                            .toLocaleString();
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0,
                                    font: {
                                        size: 11
                                    }
                                },
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.05)'
                                }
                            },
                            x: {
                                ticks: {
                                    font: {
                                        size: 11
                                    }
                                },
                                grid: {
                                    display: false
                                }
                            }
                        }
                    }
                });
            });
        </script>
    @endpush

</x-layouts.public>
