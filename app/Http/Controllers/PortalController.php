<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use App\Models\Journal;
use App\Models\Role;
use App\Models\SiteContent;
use App\Models\SiteContentBlock;
use App\Models\SitePage;
use App\Models\Submission;
use App\Models\User;
use App\Facades\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class PortalController extends Controller
{
    /**
     * Display the portal landing page with dynamic blocks.
     */
    public function index(): View
    {
        // Get active blocks ordered by sort_order
        $blocks = SiteContentBlock::getActiveBlocks();

        // Get site settings
        $settings = Cache::remember('site_settings', 3600, function () {
            return SiteContent::getAll();
        });

        // Lazy load data only for active blocks
        $blockData = $this->loadBlockData($blocks);

        return view('site.index', [
            'blocks' => $blocks,
            'blockData' => $blockData,
            'settings' => $settings,
        ]);
    }

    /**
     * Load data for active blocks (lazy loading pattern).
     */
    protected function loadBlockData($blocks): array
    {
        $data = [];
        $blockKeys = $blocks->pluck('key')->toArray();

        // Common statistics (used by multiple blocks)
        if (array_intersect(['hero_search', 'stats_counter'], $blockKeys)) {
            $stats = Cache::remember('portal_stats', 60, function () {
                // Get optional base offsets from database for persistence
                $baseJournals = (int)SiteContent::get('stats_journals_base', 0);
                $baseArticles = (int)SiteContent::get('stats_articles_base', 0);
                $baseAuthors = (int)SiteContent::get('stats_authors_base', 0);
                $baseDownloads = (int)SiteContent::get('stats_downloads_base', 0);

                return [
                    'total_journals' => Journal::where('enabled', true)->where('visible', true)->count() + $baseJournals,
                    'total_articles' => Submission::where('status', Submission::STATUS_PUBLISHED)
                        ->whereHas('journal', fn($q) => $q->where('enabled', true)->where('visible', true))
                        ->count() + $baseArticles,
                    'total_authors'  => \App\Models\User::whereHas('roles', fn($q) => $q->where('name', 'Author'))->count() + $baseAuthors,
                    'total_downloads' => \App\Models\ArticleMetric::where('type', 'download')->count() + $baseDownloads,
                ];
            });

            $data['hero_search'] = $stats;
            $data['stats_counter'] = $stats;
        }

        // Featured Journals
        if (in_array('featured_journals', $blockKeys)) {
            $data['featured_journals'] = [
                'journals' => Cache::remember('featured_journals', 300, function () use ($blocks) {
                    $featuredBlock = $blocks->where('key', 'featured_journals')->first();
                    $featuredIds = $featuredBlock->getConfig('featured_ids', []);

                    if (!empty($featuredIds)) {
                        // Use specifically selected journals
                        return Journal::where('enabled', true)
                            ->where('visible', true)
                            ->whereIn('id', $featuredIds)
                            ->withCount(['submissions' => fn($q) => $q->where('status', Submission::STATUS_PUBLISHED)])
                            ->withCount(['issues' => fn($q) => $q->where('is_published', true)])
                            ->orderBy('name')
                            ->get();
                    } else {
                        // Fallback to auto-selection by submission count
                        return Journal::where('enabled', true)
                            ->where('visible', true)
                            ->orderByDesc('created_at')
                            ->withCount(['submissions' => fn($q) => $q->where('status', Submission::STATUS_PUBLISHED)])
                            ->withCount(['issues' => fn($q) => $q->where('is_published', true)])
                            ->take(8)
                            ->get();
                    }
                }),
            ];
        }

        // Journal Directory
        if (in_array('journal_directory', $blockKeys)) {
            $data['journal_directory'] = [
                'journals' => Cache::remember('all_journals', 300, function () {
                    return Journal::where('enabled', true)
                        ->where('visible', true)
                        ->withCount(['submissions' => fn($q) => $q->where('status', Submission::STATUS_PUBLISHED)])
                        ->withCount(['issues' => fn($q) => $q->where('is_published', true)])
                        ->with('currentIssue')
                        ->orderBy('name')
                        ->get();
                }),
            ];
        }

        // Latest Articles
        if (in_array('latest_articles', $blockKeys)) {
            $data['latest_articles'] = [
                'latest_articles' => Cache::remember('latest_articles', 300, function () {
                    return Submission::where('status', Submission::STATUS_PUBLISHED)
                        ->whereHas('journal', fn($q) => $q->where('enabled', true)->where('visible', true))
                        ->with(['authors', 'journal', 'section', 'issue'])
                        ->latest('published_at')
                        ->take(6)
                        ->get();
                }),
            ];
        }

        // Subject Categories
        if (in_array('subject_categories', $blockKeys)) {
            $data['subject_categories'] = [
                'categories' => Cache::remember('subject_categories', 3600, function () {
                    return \App\Models\Category::whereNull('journal_id') // Only site-level categories
                        ->where('is_active', true) // Only active categories
                        ->orderBy('sort_order')
                        ->get()
                        ->map(function ($category) {
                            return [
                                'name' => $category->name,
                                'slug' => $category->slug,
                                'description' => $category->description,
                                'icon' => $category->icon ?? 'fa-folder',
                                'color' => $category->color ?? 'blue',
                                'journal_count' => 0, // Can be enhanced later
                            ];
                        });
                }),
            ];
        }

        return $data;
    }

    /**
     * Handle search from portal.
     */
    public function search(Request $request): View
    {
        $query = trim((string) $request->get('q', ''));
        $rawCategory = (string) $request->get('category', 'all');
        $subject = trim((string) $request->get('subject', ''));
        $journalId = $request->get('journal_id', '');
        $sort = $request->get('sort', 'relevance');

        // Support legacy ?category=<subject-slug> links gracefully
        if (!in_array($rawCategory, ['all', 'journals', 'articles'], true) && $rawCategory !== '') {
            if ($subject === '') {
                $subject = $rawCategory;
            }
            $category = 'all';
        } else {
            $category = $rawCategory !== '' ? $rawCategory : 'all';
        }

        $subjectCategory = null;
        $subjectTerm = '';
        if ($subject !== '') {
            $subjectCategory = \App\Models\Category::whereNull('journal_id')
                ->where('slug', $subject)
                ->first();
            $subjectTerm = $subjectCategory?->name ?? str_replace(['-', '_'], ' ', $subject);
        }

        $isPureSubjectBrowse = $subjectTerm !== '' && ($query === '' || strcasecmp($query, $subjectTerm) === 0);

        $journals = collect();
        $articles = collect();

        // Load Popular Keywords (Top 10 most used across active submissions) with caching
        $popularKeywords = Cache::remember('portal_popular_keywords_global', 3600, function () {
            return \App\Models\Keyword::whereHas('submissions')
                ->withCount('submissions')
                ->orderByDesc('submissions_count')
                ->take(10)
                ->get();
        });

        // Load all active & visible journals for the filter sidebar
        $filterJournals = Journal::where('enabled', true)
            ->where('visible', true)
            ->withCount(['submissions as published_count' => fn($q) => $q->where('status', Submission::STATUS_PUBLISHED)])
            ->orderBy('name')
            ->get();

        if (strlen($query) >= 2 || $subjectTerm !== '' || !empty($category) || !empty($journalId)) {
            // 1. Search Journals (only if category is 'all' or 'journals')
            if ($category === 'all' || $category === 'journals') {
                $journals = Journal::where('enabled', true)
                    ->where('visible', true)
                    ->when($query && !$isPureSubjectBrowse, function ($q) use ($query) {
                        $q->where(function ($sub) use ($query) {
                            $sub->where('name', 'like', "%{$query}%")
                                ->orWhere('abbreviation', 'like', "%{$query}%")
                                ->orWhere('description', 'like', "%{$query}%");
                        });
                    })
                    ->when($subjectTerm !== '', function ($q) use ($subject, $subjectTerm) {
                        $q->where(function ($sub) use ($subject, $subjectTerm) {
                            $sub->where('name', 'like', "%{$subjectTerm}%")
                                ->orWhere('abbreviation', 'like', "%{$subjectTerm}%")
                                ->orWhere('description', 'like', "%{$subjectTerm}%")
                                ->orWhere('search_description', 'like', "%{$subjectTerm}%")
                                ->orWhereHas('categories', function ($catQ) use ($subject, $subjectTerm) {
                                    $catQ->where('slug', $subject)
                                        ->orWhere('name', 'like', "%{$subjectTerm}%");
                                });
                        });
                    })
                    ->withCount(['submissions' => fn($q) => $q->where('status', Submission::STATUS_PUBLISHED)])
                    ->take(12)
                    ->get();
            }

            // 2. Search Articles (only if category is 'all' or 'articles')
            if ($category === 'all' || $category === 'articles') {
                $articlesQuery = Submission::where('status', Submission::STATUS_PUBLISHED)
                    ->whereHas('journal', fn($q) => $q->where('enabled', true)->where('visible', true))
                    ->when($query && !$isPureSubjectBrowse, function ($q) use ($query) {
                        $q->where(function ($sub) use ($query) {
                            $sub->where('title', 'like', "%{$query}%")
                                ->orWhere('abstract', 'like', "%{$query}%")
                                ->orWhereHas('keywords', function ($kw) use ($query) {
                                    $kw->where('content', 'like', "%{$query}%");
                                })
                                ->orWhereHas('authors', function ($auth) use ($query) {
                                    $auth->where('given_name', 'like', "%{$query}%")
                                        ->orWhere('family_name', 'like', "%{$query}%");
                                });
                        });
                    })
                    ->when($subjectTerm !== '', function ($q) use ($subject, $subjectTerm) {
                        $q->where(function ($sub) use ($subject, $subjectTerm) {
                            $sub->where('title', 'like', "%{$subjectTerm}%")
                                ->orWhere('abstract', 'like', "%{$subjectTerm}%")
                                ->orWhereHas('keywords', function ($kw) use ($subjectTerm) {
                                    $kw->where('content', 'like', "%{$subjectTerm}%");
                                })
                                ->orWhereHas('section', function ($sec) use ($subjectTerm) {
                                    $sec->where('title', 'like', "%{$subjectTerm}%");
                                })
                                ->orWhereHas('journal', function ($jq) use ($subject, $subjectTerm) {
                                    $jq->where('name', 'like', "%{$subjectTerm}%")
                                        ->orWhere('description', 'like', "%{$subjectTerm}%")
                                        ->orWhereHas('categories', function ($catQ) use ($subject, $subjectTerm) {
                                            $catQ->where('slug', $subject)
                                                ->orWhere('name', 'like', "%{$subjectTerm}%");
                                        });
                                });
                        });
                    })
                    ->when($journalId, function ($q) use ($journalId) {
                        $q->where('journal_id', $journalId);
                    })
                    ->with(['authors', 'journal', 'section', 'issue']);

                // Sort handling
                match ($sort) {
                    'newest' => $articlesQuery->latest('published_at'),
                    'oldest' => $articlesQuery->oldest('published_at'),
                    default => $articlesQuery->latest('published_at'),
                };

                $articles = $articlesQuery->paginate(15)->withQueryString();
            }
        }

        $settings = SiteContent::getAll();

        return view('site.search', compact(
            'query', 'journals', 'articles', 'category', 'subject', 'sort',
            'journalId', 'settings', 'popularKeywords', 'filterJournals'
        ));
    }

    /**
     * Display all journals page with filtering.
     */
    public function journals(Request $request): \Illuminate\View\View|\Illuminate\Http\JsonResponse
    {
        if ($request->has('debug_counts')) {
            return response()->json([
                'total_journals' => \App\Models\Journal::count(),
                'total_issues' => \App\Models\Issue::count(),
                'total_issues_with_trashed' => \App\Models\Issue::withTrashed()->count(),
                'total_submissions' => \App\Models\Submission::count(),
                'total_submissions_with_trashed' => \App\Models\Submission::withTrashed()->count(),
                'published_issues' => \App\Models\Issue::where('is_published', true)->count(),
                'published_submissions' => \App\Models\Submission::where('status', 'published')->count(),
                'connection' => config('database.default'),
                'database' => config('database.connections.pgsql.database'),
            ]);
        }

        $search = $request->get('search', '');
        $alpha = $request->get('alpha', '');
        $sort = $request->get('sort', 'name');

        $journals = Journal::where('enabled', true)
            ->where('visible', true)
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('abbreviation', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($alpha && $alpha !== 'all', function ($query) use ($alpha) {
                $query->where('name', 'like', "{$alpha}%");
            })
            ->withCount(['submissions' => fn($q) => $q->where('status', Submission::STATUS_PUBLISHED)])
            ->withCount(['issues' => fn($q) => $q->where('is_published', true)])
            ->when($sort === 'articles', fn($q) => $q->orderByDesc('submissions_count'))
            ->when($sort === 'name', fn($q) => $q->orderBy('name'))
            ->when($sort === 'newest', fn($q) => $q->latest('created_at'))
            ->paginate(12)
            ->withQueryString();

        $alphabet = array_merge(['all'], range('A', 'Z'));
        $totalJournals = Journal::where('enabled', true)->where('visible', true)->count();
        $settings = SiteContent::getAll();

        // Load subject categories for filter
        $subjectCategories = \App\Models\Category::whereNull('journal_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        // Load accreditations for filter
        $accreditations = \App\Models\Accreditation::active()
            ->ordered()
            ->get();

        return view('site.journals', compact('journals', 'search', 'alpha', 'sort', 'alphabet', 'totalJournals', 'settings', 'subjectCategories', 'accreditations'));
    }

    /**
     * Display the About Us page.
     */
    public function about(): View
    {
        // Merge with site settings (for about_content from SiteSetting)
        $siteSettings = (object) [
            'about_content' => Settings::site('about_content', ''),
        ];

        $settings = SiteContent::getAll();

        return view('site.about', compact('siteSettings', 'settings'));
    }

    /**
     * Display a custom site page.
     */
    public function page(string $slug): View
    {
        $page = SitePage::where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $settings = SiteContent::getAll();

        return view('site.page', compact('page', 'settings'));
    }
}
