{{-- Journal Directory Block - Complete Listing with Working Filter, Sort & Grid/List View --}}
@props(['block', 'data' => []])

@php
    $config = $block->config ?? [];
    $title = trim((string) ($config['title'] ?? '')) ?: __('Journal Directory');
    $subtitle = trim((string) ($config['subtitle'] ?? ''));
    $ctaLabel = trim((string) ($config['cta_label'] ?? '')) ?: __('Browse directory');
    $layout = $config['default_view_mode'] ?? ($config['layout'] ?? 'grid');
    $allowViewToggle = (bool) ($config['allow_view_toggle'] ?? true);
    $columns = (int) ($config['columns'] ?? 4);
    $showSearch = $config['show_search'] ?? true;
    $showFilter = $config['show_filter'] ?? true;

    $gridColsMap = [
        2 => 'lg:grid-cols-2',
        3 => 'lg:grid-cols-3',
        4 => 'lg:grid-cols-4',
    ];
    $gridColsClass = $gridColsMap[$columns] ?? 'lg:grid-cols-4';

    $journals = $data['journals'] ?? collect();
    $initialViewMode = in_array($layout, ['list', 'tabular'], true) ? 'list' : 'grid';
@endphp

<section class="py-12 bg-white border-b border-[#E5E5E5]"
         x-data="journalDirectory('{{ $initialViewMode }}', {{ $journals->count() }})"
         id="journal-directory">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {{-- Section Header --}}
        <div class="tf-section-header">
            <div class="min-w-0">
                <h2 class="tf-h2">{{ __($title) }}</h2>
                @if($subtitle)
                    <p class="text-xs text-[#555555] mt-0.5">{{ __($subtitle) }}</p>
                @endif
            </div>
            <a href="{{ route('portal.journals') }}" class="tf-link text-[13px] font-semibold shrink-0">
                {{ __($ctaLabel) }} ({{ $journals->count() }}) &rarr;
            </a>
        </div>

        {{-- Search & Filter Bar --}}
        @if($showSearch || $showFilter)
            <div class="mb-6 flex flex-col md:flex-row gap-3 items-stretch md:items-center justify-between">
                @if($showSearch)
                    <div class="relative w-full md:w-80">
                        <svg class="w-4 h-4 text-[#777777] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z" />
                        </svg>
                        <input type="text"
                               x-model="searchQuery"
                               @input="filterJournals()"
                               aria-label="{{ __('Filter journals') }}"
                               placeholder="{{ __('Search journals by title or ISSN...') }}"
                               class="tf-input tf-input-with-icon w-full pr-3 py-2 text-[13px]">
                    </div>
                @endif

                @if($showFilter)
                    <div class="flex items-center justify-between md:justify-end gap-3">
                        <select x-model="sortBy"
                                @change="filterJournals()"
                                aria-label="{{ __('Sort journals') }}"
                                class="tf-input py-2 px-3 text-[13px] font-semibold text-[#222222] cursor-pointer">
                            <option value="name">{{ __('Sort by Name (A-Z)') }}</option>
                            <option value="articles">{{ __('Most Articles') }}</option>
                            <option value="newest">{{ __('Newest') }}</option>
                        </select>

                        {{-- Layout Toggle (Grid / Tabular) --}}
                        @if($allowViewToggle)
                            <div class="tf-view-toggle" role="group" aria-label="{{ __('Switch view mode') }}">
                                <button type="button"
                                        @click="viewMode = 'grid'"
                                        aria-label="{{ __('Grid view') }}"
                                        :class="viewMode === 'grid' ? 'is-active' : ''"
                                        class="tf-view-toggle-btn">
                                    <i class="fa-solid fa-grip text-[11px]"></i>
                                    <span>{{ __('Grid') }}</span>
                                </button>
                                <button type="button"
                                        @click="viewMode = 'list'"
                                        aria-label="{{ __('Tabular view') }}"
                                        :class="viewMode === 'list' ? 'is-active' : ''"
                                        class="tf-view-toggle-btn border-l border-[#DCDCDC]">
                                    <i class="fa-solid fa-table-list text-[11px]"></i>
                                    <span>{{ __('Tabular') }}</span>
                                </button>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        @if($journals->isNotEmpty())
            {{-- GRID CONTAINER --}}
            <div x-show="viewMode === 'grid'"
                 x-ref="gridContainer"
                 class="grid grid-cols-1 sm:grid-cols-2 {{ $gridColsClass }} gap-5">
                @foreach($journals as $journal)
                    <div class="journal-dir-item"
                         data-name="{{ strtolower($journal->name) }}"
                         data-abbr="{{ strtolower(($journal->abbreviation ?? '') . ' ' . ($journal->issn_online ?? '') . ' ' . ($journal->issn_print ?? '')) }}"
                         data-articles="{{ (int) ($journal->submissions_count ?? 0) }}"
                         data-created="{{ $journal->created_at?->timestamp ?? 0 }}">
                        <x-site.journal-card :journal="$journal" />
                    </div>
                @endforeach
            </div>

            {{-- LIST CONTAINER --}}
            <div x-show="viewMode === 'list'"
                 x-cloak
                 x-ref="listContainer"
                 class="space-y-3">
                @foreach($journals as $journal)
                    <div class="journal-dir-item tf-card p-4 flex flex-col sm:flex-row sm:items-center gap-4"
                         data-name="{{ strtolower($journal->name) }}"
                         data-abbr="{{ strtolower(($journal->abbreviation ?? '') . ' ' . ($journal->issn_online ?? '') . ' ' . ($journal->issn_print ?? '')) }}"
                         data-articles="{{ (int) ($journal->submissions_count ?? 0) }}"
                         data-created="{{ $journal->created_at?->timestamp ?? 0 }}">
                        {{-- Cover / Monogram --}}
                        <div class="w-12 h-16 shrink-0 rounded-[2px] border border-[#CCCCCC] overflow-hidden bg-[#F4F4F4] flex items-center justify-center">
                            @if($journal->thumbnail_path ?? $journal->logo_path)
                                <img src="{{ Storage::disk('public')->url($journal->thumbnail_path ?? $journal->logo_path) }}"
                                     alt="{{ $journal->name }}"
                                     class="w-full h-full object-contain bg-white p-0.5">
                            @else
                                <div class="w-full h-full flex items-center justify-center text-white text-xs font-bold"
                                     style="background-color: var(--tf-primary, #10147E);">
                                    {{ strtoupper(substr($journal->abbreviation ?? $journal->name, 0, 2)) }}
                                </div>
                            @endif
                        </div>

                        {{-- Info --}}
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                @if($journal->is_open_access ?? true)
                                    <span class="tf-badge-oa">{{ __('Open Access') }}</span>
                                @endif
                                @if($journal->abbreviation)
                                    <span class="tf-badge-neutral">{{ $journal->abbreviation }}</span>
                                @endif
                            </div>
                            <h3 class="text-[15px] font-bold leading-snug truncate">
                                <a href="{{ route('journal.public.home', $journal->slug) }}" class="tf-link tf-serif">
                                    {{ $journal->name }}
                                </a>
                            </h3>
                            <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[#555555]">
                                @if($journal->issn_online)
                                    <span><strong class="text-[#333333]">e-ISSN:</strong> {{ $journal->issn_online }}</span>
                                @endif
                                @if($journal->issn_print)
                                    <span><strong class="text-[#333333]">p-ISSN:</strong> {{ $journal->issn_print }}</span>
                                @endif
                                <span class="tabular-nums">{{ number_format($journal->issues_count ?? 0) }} {{ __('Issues') }}</span>
                                <span class="tabular-nums">{{ number_format($journal->submissions_count ?? 0) }} {{ __('Articles') }}</span>
                            </div>
                        </div>

                        {{-- Actions --}}
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('journal.public.home', $journal->slug) }}"
                               class="tf-btn-outline tf-btn-sm px-3 whitespace-nowrap">
                                {{ __('View Journal') }}
                            </a>
                            @if($journal->currentIssue)
                                <a href="{{ route('journal.public.current', $journal->slug) }}"
                                   class="tf-btn-primary tf-btn-sm px-3 whitespace-nowrap">
                                    {{ __('Current Issue') }}
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Empty Search Notice --}}
            <div x-show="visibleCount === 0" x-cloak class="text-center py-8 bg-[#F4F4F4] border border-[#DCDCDC] rounded-[3px]">
                <p class="text-sm text-[#555555]">{{ __('No journals match your filter criteria.') }}</p>
            </div>

            {{-- Footer Link --}}
            <div class="text-center mt-8">
                <a href="{{ route('portal.journals') }}" class="tf-btn-outline text-[13px]">
                    {{ __('View All') }} {{ number_format($journals->count()) }} {{ __('Journals') }} &rarr;
                </a>
            </div>
        @else
            <div class="text-center py-10 bg-[#F4F4F4] rounded-[3px] border border-[#DCDCDC]">
                <i class="fa-solid fa-book text-3xl text-[#999999] mb-2"></i>
                <p class="text-sm text-[#555555]">{{ __('No journals available.') }}</p>
            </div>
        @endif
    </div>
</section>

@pushOnce('scripts')
<script>
function journalDirectory(initialMode = 'grid', totalCount = 0) {
    return {
        searchQuery: '',
        sortBy: 'name',
        viewMode: initialMode,
        visibleCount: totalCount,

        filterJournals() {
            const query = this.searchQuery.trim().toLowerCase();
            const containers = [this.$refs.gridContainer, this.$refs.listContainer].filter(Boolean);
            let matched = 0;

            containers.forEach((container, idx) => {
                const items = Array.from(container.children).filter(el => el.classList.contains('journal-dir-item'));

                items.sort((a, b) => {
                    if (this.sortBy === 'articles') {
                        return Number(b.dataset.articles || 0) - Number(a.dataset.articles || 0);
                    }
                    if (this.sortBy === 'newest') {
                        return Number(b.dataset.created || 0) - Number(a.dataset.created || 0);
                    }
                    return (a.dataset.name || '').localeCompare(b.dataset.name || '');
                });

                items.forEach((item) => {
                    container.appendChild(item);
                    const name = item.dataset.name || '';
                    const abbr = item.dataset.abbr || '';
                    const isMatch = query === '' || name.includes(query) || abbr.includes(query);
                    item.style.display = isMatch ? '' : 'none';
                    if (idx === 0 && isMatch) {
                        matched++;
                    }
                });
            });

            this.visibleCount = matched;
        }
    }
}
</script>
@endPushOnce
