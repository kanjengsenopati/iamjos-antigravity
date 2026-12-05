{{-- Latest Articles Block - Cross-Journal Feed --}}
@props(['block', 'data' => []])

@php
    $config = $block->config ?? [];
    $title = $config['title'] ?? '';
    $subtitle = $config['subtitle'] ?? '';
    $layout = $config['layout'] ?? 'cards';
    $columns = $config['columns'] ?? 3;
    $limit = $config['limit'] ?? 6;
    $showAbstract = $config['show_abstract'] ?? true;
    $showAuthors = $config['show_authors'] ?? true;
    $showJournal = $config['show_journal'] ?? true;
    $abstractLength = $config['abstract_length'] ?? 150;

    $articles = $data['latest_articles'] ?? collect();
@endphp

<section class="py-12 bg-white border-t border-[#E5E5E5]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {{-- Section Header --}}
        <div class="tf-section-header">
            <div>
                @if($title)
                <h2 class="tf-h2">
                    {{ __($title) }}
                </h2>
                @endif
                @if($subtitle)
                <p class="text-xs text-[#555555] mt-0.5">
                    {{ __($subtitle) }}
                </p>
                @endif
            </div>
            <a href="{{ route('portal.search', ['sort' => 'newest']) }}"
                class="tf-link text-[13px] font-semibold shrink-0">
                {{ __('View all articles') }} &rarr;
            </a>
        </div>

        {{-- Articles Grid --}}
        @if ($articles->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-{{ $columns }} gap-5">
                @foreach ($articles->take($limit) as $article)
                    <article class="tf-card card-hover flex flex-col justify-between overflow-hidden">
                        {{-- Article Header --}}
                        <div class="p-5">
                            {{-- Journal Badge + Open Access --}}
                            <div class="flex flex-wrap items-center gap-2 mb-2.5">
                                <span class="tf-badge-oa">Open Access</span>
                                @if ($showJournal && $article->journal)
                                    <a href="{{ route('journal.public.home', $article->journal->slug) }}"
                                        class="tf-badge-neutral hover:border-[var(--tf-link)] hover:text-[var(--tf-link)]">
                                        @if ($article->journal->abbreviation)
                                            {{ $article->journal->abbreviation }}
                                        @else
                                            {{ Str::limit($article->journal->name, 20) }}
                                        @endif
                                    </a>
                                @endif
                            </div>

                            {{-- Title --}}
                            <h3 class="text-[15px] font-semibold leading-snug mb-2 line-clamp-2">
                                <a href="{{ route('journal.public.article', [$article->journal->slug ?? 'journal', $article->seq_id]) }}"
                                    class="tf-link tf-serif">
                                    {{ $article->title }}
                                </a>
                            </h3>

                            {{-- Authors --}}
                            @if ($showAuthors && $article->authors && $article->authors->isNotEmpty())
                                <p class="text-xs text-[#555555] mb-2.5 line-clamp-1">
                                    {{ $article->authors->pluck('name')->take(3)->join(', ') }}
                                    @if ($article->authors->count() > 3)
                                        <span>+{{ $article->authors->count() - 3 }} more</span>
                                    @endif
                                </p>
                            @endif

                            {{-- Abstract --}}
                            @if ($showAbstract && $article->abstract)
                                <p class="text-[13px] text-[#333333] line-clamp-3 leading-relaxed">
                                    {{ Str::limit(strip_tags($article->abstract), $abstractLength) }}
                                </p>
                            @endif
                        </div>

                        {{-- Article Footer --}}
                        <div class="px-5 py-3 bg-[#F4F4F4] border-t border-[#E5E5E5] flex items-center justify-between text-xs text-[#555555]">
                            <div class="flex items-center gap-3">
                                @if ($article->published_at || $article->issue?->published_at)
                                    <span>
                                        {{ ($article->published_at ?? $article->issue->published_at)->format('d M Y') }}
                                    </span>
                                @endif
                                @if ($article->doi)
                                    <span class="font-semibold text-[#333333]">DOI</span>
                                @endif
                            </div>

                            <a href="{{ route('journal.public.article', [$article->journal->slug ?? 'journal', $article->seq_id]) }}"
                                class="tf-link font-semibold">
                                {{ __('Read article') }} &rarr;
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="text-center py-10 bg-[#F4F4F4] rounded-[3px] border border-[#DCDCDC]">
                <i class="fa-regular fa-file-lines text-3xl text-[#999999] mb-2"></i>
                <p class="text-sm text-[#555555]">{{ __('No articles published yet.') }}</p>
            </div>
        @endif
    </div>
</section>
