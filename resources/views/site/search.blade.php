@extends('layouts.portal')

@section('title', __('Search Results') . ' - ' . \App\Facades\Settings::site('site_title', 'IAMJOS'))

@section('content')
    <div x-data="{
        mobileFilters: false,
        activeTab: '{{ $category === 'journals' ? 'journals' : ($category === 'articles' ? 'articles' : 'all') }}'
    }" class="pb-14">

        {{-- T&F SEARCH HEADER BAND --}}
        <div class="bg-[#F4F4F4] border-b border-[#DCDCDC]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h1 class="tf-h1 tf-serif">{{ __('Search Results') }}</h1>
                        <p class="mt-1 text-sm text-[#555555]">
                            @if ($query)
                                {{ __('Showing results for') }} "<strong class="text-[#222222]">{{ $query }}</strong>"
                            @else
                                {{ __('Explore our collection of academic journals and peer-reviewed articles') }}
                            @endif
                        </p>
                    </div>

                    {{-- Refine Search Form (Preserves category, journal_id, sort) --}}
                    <div class="w-full md:w-96">
                        <form action="{{ route('portal.search') }}" method="GET" class="flex gap-1.5">
                            @if(!empty($category))
                                <input type="hidden" name="category" value="{{ $category }}">
                            @endif
                            @if(!empty($journalId))
                                <input type="hidden" name="journal_id" value="{{ $journalId }}">
                            @endif
                            @if(!empty($sort))
                                <input type="hidden" name="sort" value="{{ $sort }}">
                            @endif
                            <input type="text"
                                   name="q"
                                   value="{{ $query }}"
                                   placeholder="{{ __('Refine search...') }}"
                                   class="tf-input flex-1">
                            <button type="submit" class="tf-btn-primary shrink-0 px-4">
                                <i class="fa-solid fa-magnifying-glass text-xs"></i>
                                <span class="sr-only">{{ __('Search') }}</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-7">
            <div class="flex flex-col lg:flex-row gap-7">

                {{-- SIDEBAR FILTERS --}}
                <aside class="w-full lg:w-72 flex-shrink-0">
                    <button @click="mobileFilters = !mobileFilters"
                            type="button"
                            class="lg:hidden tf-btn-outline w-full justify-between mb-4">
                        <span>{{ __('Filters') }}</span>
                        <i class="fa-solid" :class="mobileFilters ? 'fa-chevron-up' : 'fa-sliders'"></i>
                    </button>

                    <div :class="mobileFilters ? 'block' : 'hidden lg:block'" class="space-y-5">
                        <form action="{{ route('portal.search') }}" method="GET" id="filterForm" class="space-y-5">
                            <input type="hidden" name="q" value="{{ $query }}">

                            {{-- Filter Group: Content Type --}}
                            <div class="tf-card overflow-hidden">
                                <div class="tf-card-header">
                                    <h3 class="tf-card-title">{{ __('Content Type') }}</h3>
                                </div>
                                <div class="p-4 space-y-2">
                                    @foreach(['all' => __('All results'), 'journals' => __('Journals'), 'articles' => __('Articles')] as $val => $label)
                                        <label class="flex items-center gap-2.5 cursor-pointer text-sm text-[#333333] hover:text-[var(--tf-link)]">
                                            <input type="radio"
                                                   name="category"
                                                   value="{{ $val }}"
                                                   {{ $category == $val ? 'checked' : '' }}
                                                   onchange="this.form.submit()"
                                                   class="w-4 h-4 text-[#10147E] border-[#CCCCCC] focus:ring-[#005596]">
                                            <span>{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Filter Group: Source Journal --}}
                            <div class="tf-card overflow-hidden">
                                <div class="tf-card-header">
                                    <h3 class="tf-card-title">{{ __('Source Journal') }}</h3>
                                </div>
                                <div class="p-3 space-y-1 max-h-60 overflow-y-auto custom-scrollbar">
                                    <label class="flex items-center gap-2.5 p-1.5 rounded-[2px] hover:bg-[#F4F6F9] cursor-pointer text-sm text-[#333333]">
                                        <input type="radio"
                                               name="journal_id"
                                               value=""
                                               {{ empty($journalId) ? 'checked' : '' }}
                                               onchange="this.form.submit()"
                                               class="w-4 h-4 text-[#10147E] border-[#CCCCCC] focus:ring-[#005596]">
                                        <span>{{ __('All Journals') }}</span>
                                    </label>
                                    @foreach($filterJournals as $fj)
                                        <label class="flex items-start gap-2.5 p-1.5 rounded-[2px] hover:bg-[#F4F6F9] cursor-pointer">
                                            <input type="radio"
                                                   name="journal_id"
                                                   value="{{ $fj->id }}"
                                                   {{ $journalId == $fj->id ? 'checked' : '' }}
                                                   onchange="this.form.submit()"
                                                   class="w-4 h-4 mt-0.5 text-[#10147E] border-[#CCCCCC] focus:ring-[#005596]">
                                            <div class="flex-1 min-w-0">
                                                <div class="text-xs font-semibold text-[#222222] line-clamp-1">
                                                    {{ $fj->name }}
                                                </div>
                                                <div class="text-[11px] text-[#555555]">{{ $fj->published_count }} {{ __('Articles') }}</div>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Filter Group: Sort --}}
                            <div class="tf-card overflow-hidden">
                                <div class="tf-card-header">
                                    <h3 class="tf-card-title">{{ __('Sort By') }}</h3>
                                </div>
                                <div class="p-4">
                                    <select name="sort"
                                            onchange="this.form.submit()"
                                            class="tf-input w-full text-xs">
                                        <option value="relevance" {{ $sort == 'relevance' ? 'selected' : '' }}>{{ __('Relevance') }}</option>
                                        <option value="newest" {{ $sort == 'newest' ? 'selected' : '' }}>{{ __('Newest Published') }}</option>
                                        <option value="oldest" {{ $sort == 'oldest' ? 'selected' : '' }}>{{ __('Oldest Published') }}</option>
                                    </select>
                                </div>
                            </div>
                        </form>

                        {{-- Popular Keywords --}}
                        @if($popularKeywords->isNotEmpty())
                            <div class="tf-card overflow-hidden">
                                <div class="tf-card-header">
                                    <h3 class="tf-card-title">{{ __('Popular Keywords') }}</h3>
                                </div>
                                <div class="p-4 flex flex-wrap gap-1.5">
                                    @foreach($popularKeywords as $kw)
                                        <a href="{{ route('portal.search', ['q' => $kw->content]) }}"
                                           class="tf-btn-utility text-[11px]">
                                            {{ strtolower($kw->content) }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </aside>

                {{-- MAIN CONTENT AREA --}}
                <main class="flex-1 min-w-0">

                    {{-- T&F Tab Bar --}}
                    <div class="flex items-center gap-6 border-b border-[#DCDCDC] mb-6 overflow-x-auto no-scrollbar">
                        @foreach(['all' => __('Top Results'), 'journals' => __('Journals'), 'articles' => __('Articles')] as $id => $name)
                            <button type="button"
                                    @click="activeTab = '{{ $id }}'"
                                    :class="activeTab === '{{ $id }}' ? 'is-active' : ''"
                                    class="tf-nav-tab cursor-pointer">
                                {{ $name }}
                            </button>
                        @endforeach
                    </div>

                    <div class="space-y-8">

                        {{-- JOURNALS SECTION --}}
                        <div x-show="activeTab === 'all' || activeTab === 'journals'">
                            @if($journals->isNotEmpty())
                                <div class="mb-8">
                                    <div class="tf-section-header">
                                        <h2 class="tf-h2">{{ __('Scholarly Journals') }}</h2>
                                        <span class="text-xs text-[#555555]">{{ $journals->count() }}</span>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        @foreach($journals as $journal)
                                            <div class="tf-card p-4 hover:border-[var(--tf-link)] transition-colors">
                                                <div class="flex items-start gap-3.5">
                                                    <div class="w-11 h-14 bg-[#10147E] rounded-[2px] flex items-center justify-center flex-shrink-0 text-white text-xs font-bold">
                                                        {{ strtoupper(substr($journal->abbreviation ?? $journal->name, 0, 2)) }}
                                                    </div>
                                                    <div class="flex-1 min-w-0">
                                                        <h3 class="text-base font-bold leading-snug mb-1">
                                                            <a href="{{ route('journal.public.home', $journal->slug) }}" class="tf-link">
                                                                {{ $journal->name }}
                                                            </a>
                                                        </h3>
                                                        <div class="flex flex-wrap items-center gap-2 text-xs text-[#555555] mb-2">
                                                            @if($journal->abbreviation)
                                                                <span class="font-semibold text-[#333333]">{{ $journal->abbreviation }}</span>
                                                                <span class="text-[#CCCCCC]">|</span>
                                                            @endif
                                                            <span>{{ $journal->submissions_count }} {{ __('Articles') }}</span>
                                                        </div>
                                                        <p class="text-xs text-[#555555] line-clamp-2 leading-relaxed">
                                                            {{ strip_tags($journal->description) }}
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- ARTICLES SECTION --}}
                        <div x-show="activeTab === 'all' || activeTab === 'articles'">
                            @if($articles->isNotEmpty())
                                <div>
                                    <div class="tf-section-header">
                                        <h2 class="tf-h2">{{ __('Research Articles') }}</h2>
                                        <span class="text-xs text-[#555555]">{{ method_exists($articles, 'total') ? $articles->total() : $articles->count() }}</span>
                                    </div>
                                    <div class="divide-y divide-[#E5E5E5]">
                                        @foreach($articles as $article)
                                            <article class="tf-article-row">
                                                <div class="flex flex-wrap items-center gap-2 mb-1.5 text-xs">
                                                    <span class="tf-badge-oa">Open Access</span>
                                                    @if ($article->journal)
                                                        <a href="{{ route('journal.public.home', $article->journal->slug) }}"
                                                           class="tf-link font-semibold">
                                                            {{ $article->journal->name }}
                                                        </a>
                                                    @endif
                                                    @if ($article->section)
                                                        <span class="text-[#CCCCCC]">|</span>
                                                        <span class="text-[#555555] font-medium">{{ $article->section->title }}</span>
                                                    @endif
                                                </div>

                                                <h3 class="text-[17px] font-semibold leading-snug mb-1.5">
                                                    @if ($article->journal)
                                                        <a href="{{ route('journal.public.article', [$article->journal->slug, $article->seq_id]) }}"
                                                           class="tf-link tf-serif">
                                                            {{ $article->title }}
                                                        </a>
                                                    @else
                                                        <span class="tf-serif text-[#222222]">{{ $article->title }}</span>
                                                    @endif
                                                </h3>

                                                @if ($article->authors->isNotEmpty())
                                                    <p class="text-[13px] text-[#333333] mb-2">
                                                        {{ $article->authors->pluck('display_name')->join(', ') }}
                                                    </p>
                                                @endif

                                                @if ($article->abstract)
                                                    <p class="text-xs text-[#555555] leading-relaxed line-clamp-3 mb-3">
                                                        {{ Str::limit(strip_tags($article->abstract), 360) }}
                                                    </p>
                                                @endif

                                                <div class="flex flex-wrap items-center justify-between gap-3 pt-1 text-xs text-[#555555]">
                                                    <div class="flex flex-wrap items-center gap-3">
                                                        <span>
                                                            <strong class="text-[#333333]">{{ __('Published') }}:</strong>
                                                            {{ $article->published_at ? $article->published_at->format('d-M-Y') : 'N/A' }}
                                                        </span>
                                                        @if ($article->journal)
                                                            <a href="{{ route('journal.public.article', [$article->journal->slug, $article->seq_id]) }}"
                                                               class="tf-btn-utility">
                                                                {{ __('View Article') }} &rarr;
                                                            </a>
                                                        @endif
                                                    </div>

                                                    <div class="flex items-center gap-3">
                                                        <span><strong class="text-[#333333]">{{ number_format($article->views_count) }}</strong> {{ __('views') }}</span>
                                                        <span class="text-[#DCDCDC]">|</span>
                                                        <span><strong class="text-[#333333]">{{ number_format($article->downloads_count) }}</strong> {{ __('downloads') }}</span>
                                                    </div>
                                                </div>
                                            </article>
                                        @endforeach
                                    </div>

                                    @if(method_exists($articles, 'hasPages') && $articles->hasPages())
                                        <div class="mt-8 pt-4 border-t border-[#DCDCDC]">
                                            {{ $articles->links() }}
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        {{-- EMPTY STATE --}}
                        @if($journals->isEmpty() && $articles->isEmpty())
                            <div class="bg-[#F4F4F4] border border-[#DCDCDC] rounded-[3px] p-12 text-center">
                                <i class="fa-solid fa-magnifying-glass text-3xl text-[#777777] mb-3"></i>
                                <h2 class="tf-h2 mb-2">{{ __('No Matching Results Found') }}</h2>
                                <p class="text-sm text-[#555555] max-w-md mx-auto mb-6 leading-relaxed">
                                    {{ __('We could not find any journals or articles matching your current search parameters.') }}
                                </p>
                                <a href="{{ route('portal.search') }}" class="tf-btn-primary">
                                    {{ __('Clear all filters') }}
                                </a>
                            </div>
                        @endif

                    </div>
                </main>
            </div>
        </div>
    </div>

    <style>
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: #F4F4F4; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #CCCCCC; border-radius: 2px; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
    </style>
@endsection
