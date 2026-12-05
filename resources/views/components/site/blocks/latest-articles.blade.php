{{-- Latest Articles Block - Dynamic Grid & Tabular Views --}}
@props(['block', 'data' => []])

@php
    $config = $block->config ?? [];
    $title = trim((string) ($config['title'] ?? '')) ?: __('Latest Published Articles');
    $subtitle = trim((string) ($config['subtitle'] ?? ''));
    $ctaLabel = trim((string) ($config['cta_label'] ?? '')) ?: __('View all articles');
    $columns = (int) ($config['columns'] ?? 3);
    $limit = (int) ($config['limit'] ?? 6);
    $rawViewMode = $config['default_view_mode'] ?? 'grid';
    $defaultViewMode = in_array($rawViewMode, ['grid', 'tabular'], true) ? $rawViewMode : 'grid';
    $allowViewToggle = (bool) ($config['allow_view_toggle'] ?? true);
    $showOaBadge = (bool) ($config['show_oa_badge'] ?? true);
    $showAbstract = (bool) ($config['show_abstract'] ?? true);
    $showAuthors = (bool) ($config['show_authors'] ?? true);
    $showJournal = (bool) ($config['show_journal'] ?? true);
    $showDoi = (bool) ($config['show_doi'] ?? true);
    $showDate = (bool) ($config['show_date'] ?? true);
    $abstractLength = (int) ($config['abstract_length'] ?? 150);

    $gridColsMap = [
        2 => 'lg:grid-cols-2',
        3 => 'lg:grid-cols-3',
        4 => 'lg:grid-cols-4',
    ];
    $gridColsClass = $gridColsMap[$columns] ?? 'lg:grid-cols-3';

    $articles = ($data['latest_articles'] ?? collect())->take($limit);
@endphp

<section class="py-12 bg-white border-b border-[#E5E5E5]"
         data-default-view-mode="{{ $defaultViewMode }}"
         x-data="{ viewMode: '{{ $defaultViewMode }}' }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {{-- Section Header + Public Grid/Tabular Toggle --}}
        <div class="tf-section-header flex-wrap">
            <div class="min-w-0">
                <h2 class="tf-h2 tf-serif">{{ __($title) }}</h2>
                @if($subtitle)
                    <p class="text-xs text-[#555555] mt-0.5">{{ __($subtitle) }}</p>
                @endif
            </div>
            <div class="flex items-center gap-3 shrink-0">
                @if($allowViewToggle && $articles->isNotEmpty())
                    <div class="tf-view-toggle" role="group" aria-label="{{ __('Switch view mode') }}">
                        <button type="button" @click="viewMode = 'grid'"
                            :class="viewMode === 'grid' ? 'is-active' : ''"
                            class="tf-view-toggle-btn">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                            </svg>
                            <span>{{ __('Grid') }}</span>
                        </button>
                        <button type="button" @click="viewMode = 'tabular'"
                            :class="viewMode === 'tabular' ? 'is-active' : ''"
                            class="tf-view-toggle-btn border-l border-[#DCDCDC]">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18M3 6h18M3 18h18" />
                            </svg>
                            <span>{{ __('Tabular') }}</span>
                        </button>
                    </div>
                @endif
                <a href="{{ route('portal.search', ['category' => 'articles', 'sort' => 'newest']) }}"
                    class="tf-link text-[13px] font-semibold">
                    {{ __($ctaLabel) }} &rarr;
                </a>
            </div>
        </div>

        @if ($articles->isNotEmpty())
            {{-- GRID VIEW --}}
            <div x-show="viewMode === 'grid'" @if($defaultViewMode !== 'grid') x-cloak @endif
                 class="grid grid-cols-1 md:grid-cols-2 {{ $gridColsClass }} gap-5">
                @foreach ($articles as $article)
                    @php
                        $journalSlug = $article->journal?->slug;
                        $articleUrl = $journalSlug
                            ? route('journal.public.article', [$journalSlug, $article->seq_id])
                            : '#';
                        $publishedDate = $article->published_at ?? $article->issue?->published_at;
                    @endphp
                    <article class="tf-card flex flex-col justify-between overflow-hidden">
                        <div class="p-5">
                            <div class="flex flex-wrap items-center gap-2 mb-2.5">
                                @if($showOaBadge && ($article->journal?->is_open_access ?? true))
                                    <span class="tf-badge-oa">{{ __('Open Access') }}</span>
                                @endif
                                @if ($showJournal && $article->journal)
                                    <a href="{{ route('journal.public.home', $article->journal->slug) }}"
                                        class="tf-badge-neutral hover:border-[var(--tf-link,#005596)] hover:text-[var(--tf-link,#005596)]">
                                        @if ($article->journal->abbreviation)
                                            {{ $article->journal->abbreviation }}
                                        @else
                                            {{ Str::limit($article->journal->name, 22) }}
                                        @endif
                                    </a>
                                @endif
                            </div>

                            <h3 class="text-[15px] font-semibold leading-snug mb-2 line-clamp-2">
                                <a href="{{ $articleUrl }}" class="tf-link tf-serif">
                                    {{ $article->title }}
                                </a>
                            </h3>

                            @if ($showAuthors && $article->authors && $article->authors->isNotEmpty())
                                <p class="text-xs text-[#555555] mb-2.5 line-clamp-1">
                                    {{ $article->authors->pluck('name')->take(3)->join(', ') }}
                                    @if ($article->authors->count() > 3)
                                        <span>+{{ $article->authors->count() - 3 }} {{ __('more') }}</span>
                                    @endif
                                </p>
                            @endif

                            @if ($showAbstract && $article->abstract)
                                <p class="text-[13px] text-[#333333] line-clamp-3 leading-relaxed">
                                    {{ Str::limit(strip_tags($article->abstract), $abstractLength) }}
                                </p>
                            @endif
                        </div>

                        <div class="px-5 py-3 bg-[#F4F4F4] border-t border-[#E5E5E5] flex items-center justify-between text-xs text-[#555555]">
                            <div class="flex items-center gap-3">
                                @if ($showDate && $publishedDate)
                                    <span>{{ $publishedDate->format('d-M-Y') }}</span>
                                @endif
                                @if ($showDoi && $article->doi)
                                    <span class="font-semibold text-[#333333]">DOI</span>
                                @endif
                            </div>

                            <a href="{{ $articleUrl }}" class="tf-link font-semibold">
                                {{ __('Read article') }} &rarr;
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- TABULAR VIEW --}}
            <div x-show="viewMode === 'tabular'" @if($defaultViewMode !== 'tabular') x-cloak @endif
                 class="tf-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead class="bg-[#F4F4F4] border-b border-[#DCDCDC] text-xs font-bold uppercase text-[#222222]">
                            <tr>
                                <th class="px-4 py-3">{{ __('Article Title') }}</th>
                                @if($showJournal)
                                    <th class="px-4 py-3 whitespace-nowrap">{{ __('Journal') }}</th>
                                @endif
                                @if($showDate)
                                    <th class="px-4 py-3 whitespace-nowrap">{{ __('Published') }}</th>
                                @endif
                                <th class="px-4 py-3 text-right whitespace-nowrap">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E5E5E5]">
                            @foreach ($articles as $article)
                                @php
                                    $journalSlug = $article->journal?->slug;
                                    $articleUrl = $journalSlug
                                        ? route('journal.public.article', [$journalSlug, $article->seq_id])
                                        : '#';
                                    $publishedDate = $article->published_at ?? $article->issue?->published_at;
                                @endphp
                                <tr class="hover:bg-[#F9FAFB] transition-colors">
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a href="{{ $articleUrl }}" class="tf-link tf-serif font-semibold">
                                                {{ $article->title }}
                                            </a>
                                            @if($showOaBadge && ($article->journal?->is_open_access ?? true))
                                                <span class="tf-badge-oa">{{ __('Open Access') }}</span>
                                            @endif
                                        </div>
                                        @if ($showAuthors && $article->authors && $article->authors->isNotEmpty())
                                            <p class="text-xs text-[#555555] mt-0.5 line-clamp-1">
                                                {{ $article->authors->pluck('name')->take(4)->join(', ') }}
                                            </p>
                                        @endif
                                    </td>
                                    @if($showJournal)
                                        <td class="px-4 py-3 text-xs whitespace-nowrap">
                                            @if($article->journal)
                                                <a href="{{ route('journal.public.home', $article->journal->slug) }}" class="tf-badge-neutral hover:text-[var(--tf-link,#005596)]">
                                                    {{ $article->journal->abbreviation ?: Str::limit($article->journal->name, 24) }}
                                                </a>
                                            @else
                                                &mdash;
                                            @endif
                                        </td>
                                    @endif
                                    @if($showDate)
                                        <td class="px-4 py-3 text-xs text-[#555555] whitespace-nowrap">
                                            {{ $publishedDate ? $publishedDate->format('d-M-Y') : '—' }}
                                        </td>
                                    @endif
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <a href="{{ $articleUrl }}" class="tf-btn-utility">
                                            {{ __('Read article') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="text-center py-10 bg-[#F4F4F4] rounded-[3px] border border-[#DCDCDC]">
                <i class="fa-regular fa-file-lines text-3xl text-[#999999] mb-2"></i>
                <p class="text-sm text-[#555555]">{{ __('No articles published yet.') }}</p>
            </div>
        @endif
    </div>
</section>
