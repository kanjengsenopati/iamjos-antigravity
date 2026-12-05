<x-layouts.public :journal="$journal" :settings="$settings" :title="$title">
    <div x-data="{
        q: @js($query ?? ''),
        type: @js($type ?? 'all'),
        year: @js($year ?? '')
    }" class="space-y-7">
        {{-- Editorial Search Header Box --}}
        <section class="bg-[#F4F4F4] border border-[#DCDCDC] rounded-[3px] p-5 sm:p-6">
            <div class="mb-4">
                <h1 class="tf-h1 mb-1">{{ __('Search Articles') }}</h1>
                <p class="text-sm text-[#555555]">
                    {{ __('Search titles, abstracts, keywords, or authors published in') }} {{ $journal->name }}.
                </p>
            </div>

            <form action="{{ route('journal.public.search', ['journal' => $journal->slug]) }}" method="GET" class="space-y-4">
                <div class="flex flex-col sm:flex-row gap-2">
                    <div class="relative flex-1">
                        <input type="text"
                               name="q"
                               x-model="q"
                               placeholder="{{ __('Search title, keywords, or authors...') }}"
                               class="tf-input w-full pr-3"
                               autofocus>
                    </div>
                    <button type="submit" class="tf-btn-primary shrink-0">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        <span>{{ __('Search') }}</span>
                    </button>
                </div>

                {{-- Filter Controls --}}
                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="{{ __('Search scope') }}">
                        @foreach([
                            ['val' => 'all', 'label' => __('All')],
                            ['val' => 'title', 'label' => __('Title')],
                            ['val' => 'author', 'label' => __('Author')],
                            ['val' => 'keywords', 'label' => __('Keywords')]
                        ] as $option)
                            <button type="button"
                                    @click="type = '{{ $option['val'] }}'"
                                    :class="type === '{{ $option['val'] }}'
                                        ? 'bg-[var(--tf-primary)] text-white border-[var(--tf-primary)]'
                                        : 'bg-white text-[#333333] border-[#CCCCCC] hover:border-[var(--tf-link)] hover:text-[var(--tf-link)]'"
                                    class="px-3 py-1.5 border rounded-[3px] text-xs font-semibold transition-colors cursor-pointer">
                                {{ $option['label'] }}
                            </button>
                        @endforeach
                        <input type="hidden" name="type" x-model="type">
                    </div>

                    @if (isset($years) && $years->count() > 0)
                        <div class="flex items-center gap-2">
                            <label for="journal-search-year" class="text-xs font-semibold text-[#555555]">
                                {{ __('Year') }}:
                            </label>
                            <select id="journal-search-year"
                                    name="year"
                                    x-model="year"
                                    class="tf-input py-1.5 px-2.5 text-xs">
                                <option value="">{{ __('Any Year') }}</option>
                                @foreach ($years as $y)
                                    <option value="{{ $y }}">{{ $y }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
            </form>
        </section>

        {{-- Results Section --}}
        @if ($query)
            <div>
                <div class="tf-section-header">
                    <div>
                        <h2 class="tf-h2">
                            @if ($totalFound > 0)
                                {{ number_format($totalFound) }} {{ __('Results') }}
                            @else
                                {{ __('No articles matched') }}
                            @endif
                        </h2>
                        <p class="text-xs text-[#555555] mt-0.5">
                            {{ __('Query') }}: <span class="text-[#222222] font-semibold">"{{ $query }}"</span>
                        </p>
                    </div>

                    @if ($totalFound > 0)
                        <a href="{{ route('journal.public.search', ['journal' => $journal->slug]) }}"
                           class="tf-btn-utility">
                            <i class="fa-solid fa-xmark"></i>
                            {{ __('Clear') }}
                        </a>
                    @endif
                </div>

                @if ($totalFound > 0 && $results->count() > 0)
                    <div class="divide-y divide-[#E5E5E5]">
                        @foreach ($results as $article)
                            <article class="tf-article-row">
                                <div class="flex flex-wrap items-center gap-2 mb-1.5 text-xs">
                                    @if ($article->section)
                                        <span class="font-bold uppercase text-[#555555]">
                                            {{ $article->section->name }}
                                        </span>
                                    @endif
                                    <span class="tf-badge-oa">Open Access</span>
                                    @if ($article->issue)
                                        <span class="tf-badge-neutral">
                                            {{ $article->issue->identifier }}
                                        </span>
                                    @endif
                                    @if ($article->published_at)
                                        <span class="text-[#555555] ml-auto">
                                            {{ __('Published') }}: {{ $article->published_at->format('d-M-Y') }}
                                        </span>
                                    @endif
                                </div>

                                <h3 class="text-[17px] font-semibold leading-snug mb-1.5">
                                    <a href="{{ route('journal.public.article', ['journal' => $journal->slug, 'article' => $article->seq_id]) }}"
                                       class="tf-link tf-serif">
                                        {{ $article->title }}
                                    </a>
                                </h3>

                                @if ($article->authors->count() > 0)
                                    <p class="text-[13px] text-[#333333] mb-2">
                                        {{ $article->authors->map(fn($a) => trim($a->first_name . ' ' . $a->last_name))->join(', ') }}
                                    </p>
                                @endif

                                @if ($article->abstract)
                                    <p class="text-xs text-[#555555] leading-relaxed line-clamp-2 mb-3">
                                        {{ Str::limit(strip_tags($article->abstract), 220) }}
                                    </p>
                                @endif

                                @php $doi = $article->currentPublication->doi ?? $article->doi; @endphp
                                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <a href="{{ route('journal.public.article', ['journal' => $journal->slug, 'article' => $article->seq_id]) }}"
                                           class="tf-btn-utility">
                                            {{ __('Abstract') }}
                                        </a>
                                        @if ($article->files->where('file_type', 'galley')->count() > 0)
                                            <a href="{{ route('journal.public.article.reader', ['journal' => $journal->slug, 'article' => $article->seq_id]) }}"
                                               class="tf-btn-utility">
                                                <i class="fa-regular fa-file-pdf text-[#D94E1F]"></i>
                                                {{ __('PDF Full-Text') }}
                                            </a>
                                        @endif
                                    </div>

                                    @if ($doi)
                                        <span class="text-xs text-[#555555]">
                                            <strong class="text-[#333333]">DOI:</strong> {{ $doi }}
                                        </span>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>

                    @if ($results->hasPages())
                        <div class="mt-8 pt-4 border-t border-[#DCDCDC]">
                            {{ $results->links() }}
                        </div>
                    @endif
                @else
                    <div class="bg-[#F4F4F4] border border-[#DCDCDC] rounded-[3px] p-10 text-center">
                        <i class="fa-solid fa-magnifying-glass text-3xl text-[#777777] mb-3"></i>
                        <h3 class="text-base font-bold text-[#222222] mb-1">{{ __('No articles found') }}</h3>
                        <p class="text-sm text-[#555555] max-w-md mx-auto mb-5">
                            {{ __('No articles matched') }} <strong class="text-[#222222]">"{{ $query }}"</strong>.
                            {{ __('Try another keyword or clear filters.') }}
                        </p>
                        <a href="{{ route('journal.public.search', ['journal' => $journal->slug]) }}" class="tf-btn-outline">
                            {{ __('Reset Search') }}
                        </a>
                    </div>
                @endif
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <a href="{{ route('journal.public.current', ['journal' => $journal->slug]) }}"
                   class="tf-card p-6 hover:border-[var(--tf-link)] transition-colors block">
                    <div class="flex items-center gap-2.5 mb-2">
                        <i class="fa-solid fa-book-open text-[var(--tf-primary)]"></i>
                        <h2 class="tf-h2">{{ __('Current Issue') }}</h2>
                    </div>
                    <p class="text-sm text-[#555555] leading-relaxed mb-4">
                        {{ __('Discover the latest peer-reviewed research articles published in the current issue.') }}
                    </p>
                    <span class="tf-link text-xs font-semibold">{{ __('Browse Current Issue') }} &rarr;</span>
                </a>

                <a href="{{ route('journal.public.archives', ['journal' => $journal->slug]) }}"
                   class="tf-card p-6 hover:border-[var(--tf-link)] transition-colors block">
                    <div class="flex items-center gap-2.5 mb-2">
                        <i class="fa-solid fa-box-archive text-[var(--tf-primary)]"></i>
                        <h2 class="tf-h2">{{ __('Archives') }}</h2>
                    </div>
                    <p class="text-sm text-[#555555] leading-relaxed mb-4">
                        {{ __('Access our complete collection of previously published volumes and issues.') }}
                    </p>
                    <span class="tf-link text-xs font-semibold">{{ __('Browse Archives') }} &rarr;</span>
                </a>
            </div>
        @endif
    </div>
</x-layouts.public>
