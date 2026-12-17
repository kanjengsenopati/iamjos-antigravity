@php
  /**
   * Crossref XML Deposit — Schema 5.3.1
   * Reference: https://www.crossref.org/schemas/crossref5.3.1.xsd
   * Markup guide: https://www.crossref.org/documentation/schema-library/markup-guide-record-types/journals-and-articles/
   */

  // XML 1.0 safe escape: decode HTML5 entities, strip illegal XML control chars, encode with ENT_XML1
  $escape = function ($string) {
    if ($string === null || $string === '') return '';
    $decoded = html_entity_decode(trim((string) $string), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $decoded);
    return htmlspecialchars($cleaned ?? '', ENT_XML1 | ENT_QUOTES, 'UTF-8');
  };

  $splitPages = function ($pages) {
    if (empty($pages)) return ['', ''];
    $parts = preg_split('/[-–—]/u', trim((string) $pages), 2);
    return [trim($parts[0] ?? ''), trim($parts[1] ?? '')];
  };

  // Clean abstract: decode HTML5 entities, strip tags, normalize whitespace, XML-escape
  $cleanAbstract = function ($string) use ($escape) {
    if (empty($string)) return '';
    $decoded = html_entity_decode((string) $string, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $plain   = strip_tags($decoded);
    $plain   = preg_replace('/\s+/u', ' ', $plain);
    return $escape(trim((string) $plain));
  };

  // ISO 639-1 2-letter language code (id_ID / id-ID → id)
  $toBcp47 = function ($locale) {
    if (preg_match('/^([a-z]{2})/i', trim((string) ($locale ?? '')), $m)) {
      return strtolower($m[1]);
    }
    return 'en';
  };

  // Normalize DOI string (strip https://doi.org/ or doi: prefix & trailing punctuation)
  $normalizeDoi = function ($doi) {
    if (empty($doi)) return null;
    $clean = trim((string) $doi);
    $clean = preg_replace('/^https?:\/\/(?:dx\.)?doi\.org\//i', '', $clean);
    $clean = preg_replace('/^doi:\s*/i', '', $clean);
    $clean = rtrim(trim((string) $clean), '.,;)]"\'');
    return preg_match('/^10\.\d{4,9}\/\S+$/i', $clean) ? $clean : null;
  };

  // Detect DOI in a reference string and extract it
  $extractDoi = function ($ref) use ($normalizeDoi) {
    if (preg_match('/\b(10\.\d{4,9}\/\S+)/i', (string) $ref, $m)) {
      return $normalizeDoi($m[1]);
    }
    return null;
  };

  $depositorEmail = $journal->getSetting('crossref_depositor_email')
    ?: ($journal->email_reply_to ?: 'admin@example.com');

  // Group submissions by issue_id so each <journal> carries its own <journal_issue> (Crossref 5.3.1 compliant)
  $groupedSubmissions = collect($submissions)->groupBy(fn($s) => $s->issue_id ?? 'no-issue');
@endphp
<doi_batch xmlns="http://www.crossref.org/schema/5.3.1"
  xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
  version="5.3.1"
  xsi:schemaLocation="http://www.crossref.org/schema/5.3.1 https://www.crossref.org/schemas/crossref5.3.1.xsd">

  <head>
    <doi_batch_id>{!! $escape($batchId) !!}</doi_batch_id>
    {{-- timestamp: 17 digit (YYYYMMDDHHMMSSmmm) — max 19 digit for Crossref Java long --}}
    <timestamp>{{ now()->format('YmdHis') }}{{ substr(str_pad(now()->format('u'), 6, '0', STR_PAD_LEFT), 0, 3) }}</timestamp>
    <depositor>
      <depositor_name>{!! $escape($journal->getSetting('crossref_depositor_name') ?: $journal->name) !!}</depositor_name>
      <email_address>{!! $escape($depositorEmail) !!}</email_address>
    </depositor>
    <registrant>{!! $escape($journal->publisher ?? $journal->name) !!}</registrant>
  </head>

  <body>
    @foreach ($groupedSubmissions as $issueGroup)
      @php
        $firstItem = $issueGroup->first();
        $groupIssue = $firstItem?->issue;
      @endphp
      <journal>
        <journal_metadata language="{!! $escape($toBcp47($firstItem?->locale ?? 'en')) !!}">
          <full_title>{!! $escape($journal->name) !!}</full_title>
          @if ($journal->abbreviation)
            <abbrev_title>{!! $escape($journal->abbreviation) !!}</abbrev_title>
          @endif
          @if ($journal->issn_online)
            <issn media_type="electronic">{!! $escape($journal->issn_online) !!}</issn>
          @endif
          @if ($journal->issn_print)
            <issn media_type="print">{!! $escape($journal->issn_print) !!}</issn>
          @endif
        </journal_metadata>

        {{-- ISSUE DATA — only year is required; month/day are optional --}}
        @if ($groupIssue)
          @php
            $issueDate = $groupIssue->published_at ?? null;
          @endphp
          <journal_issue>
            <publication_date media_type="online">
              @if ($issueDate)
                <month>{{ $issueDate->format('m') }}</month>
                <day>{{ $issueDate->format('d') }}</day>
              @endif
              <year>{{ $groupIssue->year ?? ($issueDate ? $issueDate->format('Y') : date('Y')) }}</year>
            </publication_date>
            @if ($groupIssue->volume)
              <journal_volume>
                <volume>{!! $escape($groupIssue->volume) !!}</volume>
              </journal_volume>
            @endif
            @if ($groupIssue->number)
              <issue>{!! $escape($groupIssue->number) !!}</issue>
            @endif
            @if (!empty($groupIssue->doi))
              <doi_data>
                <doi>{!! $escape($groupIssue->doi) !!}</doi>
                <resource>{!! $escape(route('journal.public.issue', ['journal' => $journal->slug, 'issue' => $groupIssue->seq_id ?? $groupIssue->id])) !!}</resource>
              </doi_data>
            @endif
          </journal_issue>
        @endif

        {{-- ARTICLES LOOP --}}
        @foreach ($issueGroup as $article)
          @php
            $pub = $article->currentPublication;
            $doi = ($pub && !empty($pub->doi)) ? trim((string) $pub->doi) : null;
          @endphp
          @if ($pub && $doi)
            <journal_article
              xmlns:jats="http://www.ncbi.nlm.nih.gov/JATS1"
              xmlns:ai="http://www.crossref.org/AccessIndicators.xsd"
              publication_type="full_text"
              reference_distribution_opts="any">

              {{-- TITLES: include subtitle if available --}}
              <titles>
                <title>{!! $escape(strip_tags((string) $pub->title)) !!}</title>
                @if ($pub->subtitle)
                  <subtitle>{!! $escape(strip_tags((string) $pub->subtitle)) !!}</subtitle>
                @endif
              </titles>

              {{-- CONTRIBUTORS: only emit when at least one author has a valid name --}}
              @php
                $validAuthors = ($pub->authors ?? collect())->filter(function ($a) {
                  return trim((string) ($a->last_name ?? '')) !== '' || trim((string) ($a->first_name ?? '')) !== '';
                })->values();
              @endphp
              @if ($validAuthors->isNotEmpty())
                <contributors>
                  @foreach ($validAuthors as $index => $author)
                    @php
                      $rawFirst = trim((string) ($author->first_name ?? ''));
                      $rawLast  = trim((string) ($author->last_name ?? ''));
                      // Mononym handling per Crossref standard: put single name in <surname> only (no duplicate <given_name>)
                      if ($rawLast !== '') {
                        $givenName  = $rawFirst;
                        $familyName = $rawLast;
                      } else {
                        $givenName  = '';
                        $familyName = $rawFirst;
                      }

                      $cleanOrcid = null;
                      $rawOrcid   = $author->orcid ?? ($author->user->orcid_id ?? null);
                      if ($rawOrcid) {
                        $candidate = preg_replace('/^https?:\/\/(www\.)?orcid\.org\//i', '', trim((string) $rawOrcid));
                        if (preg_match('/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/i', (string) $candidate)) {
                          $cleanOrcid = strtoupper((string) $candidate);
                        }
                      }
                      $orcidVerified = !empty($author->orcid_verified) || !empty($author->user->orcid_verified);
                    @endphp
                    <person_name contributor_role="author" sequence="{{ $index === 0 ? 'first' : 'additional' }}">
                      @if ($givenName !== '')
                        <given_name>{!! $escape($givenName) !!}</given_name>
                      @endif
                      <surname>{!! $escape($familyName) !!}</surname>
                      @if ($author->affiliation)
                        <affiliations>
                          <institution>
                            <institution_name>{!! $escape($author->affiliation) !!}</institution_name>
                          </institution>
                        </affiliations>
                      @endif
                      @if ($cleanOrcid)
                        <ORCID authenticated="{{ $orcidVerified ? 'true' : 'false' }}">https://orcid.org/{!! $escape($cleanOrcid) !!}</ORCID>
                      @endif
                    </person_name>
                  @endforeach
                </contributors>
              @endif

              {{-- ABSTRACT (JATS) --}}
              @if ($pub->abstract)
                <jats:abstract>
                  <jats:p>{!! $cleanAbstract($pub->abstract) !!}</jats:p>
                </jats:abstract>
              @endif

              {{-- PUBLICATION DATE (required by Crossref 5.3.1 XSD) --}}
              @php
                $pubDateResolved = $pub->date_published
                  ?? ($article->issue?->published_at ?? ($article->published_at ?? $pub->created_at));
              @endphp
              <publication_date media_type="online">
                @if ($pubDateResolved)
                  <month>{{ $pubDateResolved->format('m') }}</month>
                  <day>{{ $pubDateResolved->format('d') }}</day>
                  <year>{{ $pubDateResolved->format('Y') }}</year>
                @else
                  <year>{{ date('Y') }}</year>
                @endif
              </publication_date>

              {{-- PAGES --}}
              @if ($pub->pages)
                @php [$firstPage, $lastPage] = $splitPages($pub->pages); @endphp
                @if ($firstPage !== '')
                  <pages>
                    <first_page>{!! $escape($firstPage) !!}</first_page>
                    @if ($lastPage !== '')
                      <last_page>{!! $escape($lastPage) !!}</last_page>
                    @endif
                  </pages>
                @endif
              @endif

              {{-- FUNDING INFORMATION (Crossref Funder Registry) — MUST precede <ai:program> in crossref5.3.1.xsd --}}
              @php
                $fundingInfo = is_array($pub->funding_info ?? null) ? $pub->funding_info : [];
                $validFunders = collect($fundingInfo)->filter(fn($f) => is_array($f) && trim((string) ($f['funder_name'] ?? '')) !== '')->values();
              @endphp
              @if ($validFunders->isNotEmpty())
                <fr:program xmlns:fr="http://www.crossref.org/fundref.xsd" name="fundref">
                  @foreach ($validFunders as $funder)
                    <fr:assertion name="fundgroup">
                      <fr:assertion name="funder_name">
                        {!! $escape($funder['funder_name']) !!}
                        @if (!empty($funder['funder_doi']))
                          <fr:assertion name="funder_identifier">{!! $escape($funder['funder_doi']) !!}</fr:assertion>
                        @endif
                      </fr:assertion>
                      @if (!empty($funder['award_number']))
                        <fr:assertion name="award_number">{!! $escape($funder['award_number']) !!}</fr:assertion>
                      @endif
                    </fr:assertion>
                  @endforeach
                </fr:program>
              @endif

              {{-- ACCESS INDICATORS (license) --}}
              @php $licenseUrl = $pub->license_url ?? ($journal->license_url ?? 'https://creativecommons.org/licenses/by/4.0'); @endphp
              <ai:program name="AccessIndicators">
                <ai:license_ref>{!! $escape($licenseUrl) !!}</ai:license_ref>
              </ai:program>

              {{-- DOI DATA --}}
              @php
                $articleIdentifier = $article->seq_id ?? $article->id;
                $articleUrl = route('journal.public.article', [
                  'journal' => $journal->slug,
                  'article' => $articleIdentifier,
                ]);
                // PDF galley detection for Similarity Check (iParadigms)
                $galleys = $article->galleys ?? collect();
                $pdfGalley = $galleys->first(function ($g) {
                  $label = strtolower((string) ($g->label ?? ''));
                  $mime = strtolower((string) ($g->file?->mime_type ?? ''));
                  return str_contains($label, 'pdf') || $mime === 'application/pdf';
                });
                $pdfUrl = $pdfGalley
                  ? route('journal.article.galley', [
                      'journal' => $journal->slug,
                      'article' => $articleIdentifier,
                      'galley'  => $pdfGalley->seq_id ?? $pdfGalley->id,
                    ])
                  : null;
              @endphp
              <doi_data>
                <doi>{!! $escape($doi) !!}</doi>
                <resource>{!! $escape($articleUrl) !!}</resource>
                @if ($pdfUrl)
                  <collection property="crawler-based">
                    <item crawler="iParadigms">
                      <resource>{!! $escape($pdfUrl) !!}</resource>
                    </item>
                  </collection>
                @endif
              </doi_data>

              {{-- CITATION LIST --}}
              @php
                $doiForKey = $doi ?? $batchId;
                $citationRecords = $pub->citations ?? collect();
                $useCitationTable = $citationRecords->isNotEmpty();
                $parsedRefs = $useCitationTable ? [] : ($pub->parsed_references ?? []);
              @endphp
              @if ($useCitationTable || count($parsedRefs) > 0)
                <citation_list>
                  @if ($useCitationTable)
                    @foreach ($citationRecords as $cit)
                      @php
                        $citationKey = 'key-' . preg_replace('/[^a-zA-Z0-9\-]/', '-', $doiForKey) . '-' . $cit->seq;
                        $cleanCitDoi = $normalizeDoi($cit->doi ?? null);
                      @endphp
                      <citation key="{!! $escape($citationKey) !!}">
                        @if (!empty($cit->source))
                          <journal_title>{!! $escape(strip_tags((string) $cit->source)) !!}</journal_title>
                        @endif
                        @if (!empty($cit->authors))
                          <author>{!! $escape(strip_tags(is_array($cit->authors) ? implode(', ', $cit->authors) : (string) $cit->authors)) !!}</author>
                        @endif
                        @if (!empty($cit->volume))
                          <volume>{!! $escape($cit->volume) !!}</volume>
                        @endif
                        @if (!empty($cit->issue))
                          <issue>{!! $escape($cit->issue) !!}</issue>
                        @endif
                        @if (!empty($cit->first_page))
                          <first_page>{!! $escape($cit->first_page) !!}</first_page>
                        @endif
                        @if (!empty($cit->year))
                          <cYear>{!! $escape($cit->year) !!}</cYear>
                        @endif
                        @if ($cleanCitDoi)
                          <doi>{!! $escape($cleanCitDoi) !!}</doi>
                        @endif
                        @if (!empty($cit->title))
                          <article_title>{!! $escape(strip_tags((string) $cit->title)) !!}</article_title>
                        @endif
                        @if (!empty($cit->raw_citation))
                          <unstructured_citation>{!! $escape(strip_tags((string) $cit->raw_citation)) !!}</unstructured_citation>
                        @endif
                      </citation>
                    @endforeach
                  @else
                    @foreach ($parsedRefs as $index => $ref)
                      @php
                        $refText = trim((string) $ref);
                        $refDoi  = $extractDoi($refText);
                        $citationKey = 'key-' . preg_replace('/[^a-zA-Z0-9\-]/', '-', $doiForKey) . '-' . ($index + 1);
                      @endphp
                      @if ($refText !== '')
                        <citation key="{!! $escape($citationKey) !!}">
                          @if ($refDoi)
                            <doi>{!! $escape($refDoi) !!}</doi>
                          @endif
                          <unstructured_citation>{!! $escape(strip_tags($refText)) !!}</unstructured_citation>
                        </citation>
                      @endif
                    @endforeach
                  @endif
                </citation_list>
              @endif

            </journal_article>
          @endif
        @endforeach

      </journal>
    @endforeach
  </body>
</doi_batch>
