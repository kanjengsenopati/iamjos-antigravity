<?php

namespace App\Services;

use App\Models\Submission;
use Illuminate\Support\Str;

class GoogleScholarValidator
{
    const LABEL_REFERENCES = 'References & Citations';

    /**
     * Validate the submission against Google Scholar indexing guidelines.
     *
     * @param Submission $submission
     * @return array
     */
    public function validate(Submission $submission, ?\App\Models\Publication $publication = null): array
    {
        // Resolve Publication (OJS 3.3 Style)
        $publication = $publication ?? $submission->currentPublication ?? $submission->publications()->latest('version')->first();

        // Fallback to Submission if no publication found (Draft/Legacy)
        $data = $publication ?? $submission;

        $checks = [];
        $score = 0;

        // 1. Title Check
        // Weight: 20
        $titleCheck = $this->checkTitle($data->title ?? $submission->title);
        $checks[] = $titleCheck;
        $score += $titleCheck['score'];

        // 2. Abstract Check
        // Weight: 20
        $abstractCheck = $this->checkAbstract($data->abstract ?? $submission->abstract);
        $checks[] = $abstractCheck;
        $score += $abstractCheck['score'];

        // 3. Authors Check
        // Weight: 20
        $authorsCollection = ($publication && $publication->authors()->count() > 0)
            ? $publication->authors()->get()
            : $submission->authors()->get();
        $authorsCheck = $this->checkAuthors($authorsCollection);
        $checks[] = $authorsCheck;
        $score += $authorsCheck['score'];

        // 4. Keywords Check
        // Weight: 10
        $keywordsData = $data->keywords;
        $isEmptyKeywords = empty($keywordsData)
            || (is_string($keywordsData) && trim($keywordsData) === '[]')
            || ($keywordsData instanceof \Countable && count($keywordsData) === 0);
        if ($isEmptyKeywords && $submission->keywords()->count() > 0) {
            $keywordsData = $submission->keywords()->pluck('content');
        }
        $keywordsCheck = $this->checkKeywords($keywordsData);
        $checks[] = $keywordsCheck;
        $score += $keywordsCheck['score'];

        // 5. References Check
        // Weight: 10
        // Use structured citations first (if parsed and non-empty),
        // then fall back to raw references text.
        // Note: $data->citations returns a Collection (never null), so ?? won't work.
        // Must explicitly check isEmpty() before falling back.
        $references = null;

        // 1. Try Publication citations (structured, from DB)
        if ($data instanceof \App\Models\Publication && $data->citations->isNotEmpty()) {
            $references = $data->citations;
        }

        // 2. Fallback: Publication raw references text
        if (empty($references) && !empty($data->references)) {
            $references = $data->references;
        }

        // 3. Fallback: Submission raw references text
        if (empty($references) && !empty($submission->references)) {
            $references = $submission->references;
        }

        $referencesCheck = $this->checkReferences($references);
        $checks[] = $referencesCheck;
        $score += $referencesCheck['score'];

        // 6. Galley (PDF) Check
        // Weight: 10
        $galleyCheck = $this->checkGalleys($submission); // Galleys usually stay on submission or linked via publication
        $checks[] = $galleyCheck;
        $score += $galleyCheck['score'];

        // 7. Publication Date Check
        // Weight: 10
        $dateCheck = $this->checkPublicationDate($data->date_published ?? $submission->published_at);
        $checks[] = $dateCheck;
        $score += $dateCheck['score'];

        // Calculate Status
        $status = 'bad';
        if ($score >= 80) {
            $status = 'good';
        } elseif ($score >= 50) {
            $status = 'warning';
        }

        return [
            'score' => $score,
            'status' => $status,
            'checks' => $checks,
        ];
    }

    private function checkTitle(?string $title): array
    {
        if (empty($title)) {
            return [
                'label' => 'Article Title',
                'status' => false,
                'message' => 'Title is empty.',
                'score' => 0
            ];
        }

        $wordCount = str_word_count(strip_tags($title));
        $isAllCaps = strtoupper($title) === $title && strlen($title) > 5;

        if ($isAllCaps) {
            return [
                'label' => 'Article Title',
                'status' => false,
                'message' => 'Title should not be in all capital letters.',
                'score' => 10 // Partial credit
            ];
        }

        if ($wordCount < 5) { // Relaxed min slightly
            return [
                'label' => 'Article Title',
                'status' => false,
                'message' => "Title is too short ($wordCount words). Aim for 10-20 words.",
                'score' => 10
            ];
        }

        if ($wordCount > 30) { // Relaxed max slightly
            return [
                'label' => 'Article Title',
                'status' => 'warning', // Warning instead of fail
                'message' => "Title is quite long ($wordCount words). Optimal is 10-20 words.",
                'score' => 15
            ];
        }

        return [
            'label' => 'Article Title',
            'status' => true,
            'message' => 'Perfect title length and formatting.',
            'score' => 20
        ];
    }

    private function checkAbstract(?string $abstract): array
    {
        if (empty($abstract)) {
            return [
                'label' => 'Abstract',
                'status' => false,
                'message' => 'Abstract is missing.',
                'score' => 0
            ];
        }

        $wordCount = str_word_count(strip_tags($abstract));

        if ($wordCount < 100) {
            return [
                'label' => 'Abstract',
                'status' => false,
                'message' => "Abstract is too short ($wordCount words). Minimum 100 words required.",
                'score' => 5
            ];
        }

        if ($wordCount > 300) {
            return [
                'label' => 'Abstract',
                'status' => 'warning',
                'message' => "Abstract is a bit long ($wordCount words). Recommended maximum is 300 words.",
                'score' => 15
            ];
        }

        return [
            'label' => 'Abstract',
            'status' => true,
            'message' => 'Abstract length is optimal.',
            'score' => 20
        ];
    }

    private function checkAuthors($authors): array
    {
        if ($authors->isEmpty()) {
            return [
                'label' => 'Authors',
                'status' => false,
                'message' => 'No authors listed.',
                'score' => 0
            ];
        }

        $missingAffiliation = [];
        $singleNameAuthors = [];

        foreach ($authors as $author) {
            $fullName = trim($author->name ?? '');
            if (empty($fullName)) {
                $fullName = trim(($author->given_name ?? '') . ' ' . ($author->family_name ?? ''));
            }
            if (empty($fullName)) {
                $fullName = trim(($author->first_name ?? '') . ' ' . ($author->last_name ?? ''));
            }
            if (empty($fullName)) {
                $fullName = $author->email ?? 'Unknown Author';
            }

            if (empty(trim($author->affiliation ?? ''))) {
                $missingAffiliation[] = $fullName;
            }

            $nameParts = array_filter(explode(' ', $fullName));
            if (count($nameParts) < 2) {
                $singleNameAuthors[] = $fullName;
            }
        }

        if (!empty($missingAffiliation)) {
            return [
                'label' => 'Authors Affiliation',
                'status' => false,
                'message' => 'Missing affiliation for: ' . implode(', ', $missingAffiliation) . '.',
                'score' => 5
            ];
        }

        if (!empty($singleNameAuthors)) {
            return [
                'label' => 'Author Names',
                'status' => 'warning',
                'message' => 'Some authors have single names (' . implode(', ', $singleNameAuthors) . '). "First Last" format is preferred.',
                'score' => 15
            ];
        }

        return [
            'label' => 'Authors',
            'status' => true,
            'message' => 'All authors have valid names and affiliations.',
            'score' => 20
        ];
    }

    private function checkKeywords($keywords): array
    {
        $keywordArray = [];
        if (is_string($keywords)) {
            $trimmed = trim($keywords);
            if ($trimmed !== '' && str_starts_with($trimmed, '[')) {
                $decoded = json_decode($trimmed, true);
                if (is_array($decoded)) {
                    $keywordArray = $decoded;
                }
            }
            if (empty($keywordArray) && $trimmed !== '') {
                $keywordArray = explode(',', $trimmed);
            }
        } elseif (is_array($keywords)) {
            $keywordArray = $keywords;
        } elseif ($keywords instanceof \Traversable) {
            $keywordArray = iterator_to_array($keywords, false);
        }

        $normalized = [];
        foreach ($keywordArray as $item) {
            $val = is_array($item)
                ? ($item['value'] ?? $item['content'] ?? $item['name'] ?? '')
                : (is_object($item) ? ($item->content ?? $item->value ?? $item->name ?? '') : (string) $item);
            $val = trim((string) $val);
            if ($val !== '') {
                $normalized[] = $val;
            }
        }

        $count = count($normalized);

        if ($count < 3) {
            return [
                'label' => 'Keywords',
                'status' => false,
                'message' => "Too few keywords ($count). Minimum 3 required.",
                'score' => 0
            ];
        }

        if ($count > 10) {
            return [
                'label' => 'Keywords',
                'status' => 'warning',
                'message' => "Too many keywords ($count). Recommended maximum is 6.",
                'score' => 5
            ];
        }

        return [
            'label' => 'Keywords',
            'status' => true,
            'message' => 'Keyword count is optimal.',
            'score' => 10
        ];
    }

    private function checkReferences($references): array
    {
        $count = 0;
        if (is_string($references)) {
            $lines = preg_split('/\R/u', $references) ?: [];
            $count = count(array_filter(array_map('trim', $lines), static fn (string $l): bool => $l !== ''));
        } elseif (is_array($references)) {
            $count = count(array_filter($references, static fn ($item): bool => trim((string) (is_object($item) ? ($item->raw_citation ?? '') : $item)) !== ''));
        } elseif ($references instanceof \Traversable) {
            foreach ($references as $item) {
                $text = is_object($item) ? (string) ($item->raw_citation ?? $item->id ?? '') : (string) $item;
                if (trim($text) !== '') {
                    $count++;
                }
            }
        }

        if ($count === 0) {
            return [
                'label' => self::LABEL_REFERENCES,
                'status' => false,
                'message' => 'No references provided. Google Scholar requires citations to trace the citation graph.',
                'score' => 0
            ];
        }

        if ($count < 10) {
            return [
                'label' => self::LABEL_REFERENCES,
                'status' => 'warning',
                'message' => "Reference count is low ($count). Google Scholar prefers at least 10+ robust citations.",
                'score' => 5
            ];
        }

        return [
            'label' => self::LABEL_REFERENCES,
            'status' => true,
            'message' => "Good number of references found ($count).",
            'score' => 10
        ];
    }

    private function checkGalleys(Submission $submission): array
    {
        $galleys = method_exists($submission, 'galleys')
            ? $submission->galleys()->with('file')->get()
            : collect();

        if ($galleys->isEmpty()) {
            return [
                'label' => 'Galley (PDF)',
                'status' => false,
                'message' => 'No publication galleys found. At least one PDF galley is required.',
                'score' => 0
            ];
        }

        $hasPdf = false;
        foreach ($galleys as $galley) {
            $label = strtolower(trim((string) ($galley->label ?? '')));
            $mime = strtolower(trim((string) ($galley->file?->mime_type ?? '')));
            if (\Illuminate\Support\Str::contains($label, 'pdf') || \Illuminate\Support\Str::contains($mime, 'pdf')) {
                $hasPdf = true;
                break;
            }
        }

        if (!$hasPdf) {
            return [
                'label' => 'Galley (PDF)',
                'status' => false,
                'message' => 'No PDF galley found. At least one PDF galley is required.',
                'score' => 0
            ];
        }

        return [
            'label' => 'Galley (PDF)',
            'status' => true,
            'message' => 'Galley files are available.',
            'score' => 10
        ];
    }

    private function checkPublicationDate($date): array
    {
        if (empty($date)) {
            return [
                'label' => 'Publication Date',
                'status' => false, // Critical? Or just warning if not yet published?
                // Context: "Must be set (for published articles)"
                'message' => 'Publication date is not set.',
                'score' => 0
            ];
        }

        return [
            'label' => 'Publication Date',
            'status' => true,
            'message' => 'Publication date is set.',
            'score' => 10
        ];
    }
}
