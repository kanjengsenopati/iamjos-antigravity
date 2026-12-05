{{-- Featured Journals Block - Dynamic Grid & Tabular Views --}}
@props(['block', 'data' => []])

@php
    $config = $block->config ?? [];
    $title = trim((string) ($config['title'] ?? '')) ?: __('Featured Journals');
    $subtitle = trim((string) ($config['subtitle'] ?? ''));
    $ctaLabel = trim((string) ($config['cta_label'] ?? '')) ?: __('View all journals');
    $columns = (int) ($config['columns'] ?? 4);
    $limit = (int) ($config['limit'] ?? 8);
    $rawViewMode = $config['default_view_mode'] ?? 'grid';
    $defaultViewMode = in_array($rawViewMode, ['grid', 'tabular'], true) ? $rawViewMode : 'grid';
    $allowViewToggle = (bool) ($config['allow_view_toggle'] ?? true);
    $showOaBadge = (bool) ($config['show_oa_badge'] ?? true);
    $showDescription = (bool) ($config['show_description'] ?? true);
    $showIssn = (bool) ($config['show_issn'] ?? true);
    $showStats = (bool) ($config['show_stats'] ?? true);

    $gridColsMap = [
        2 => 'lg:grid-cols-2',
        3 => 'lg:grid-cols-3',
        4 => 'lg:grid-cols-4',
    ];
    $gridColsClass = $gridColsMap[$columns] ?? 'lg:grid-cols-4';

    $journals = ($data['journals'] ?? collect())->take($limit);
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
                @if($allowViewToggle && $journals->isNotEmpty())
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
                <a href="{{ route('portal.journals') }}" class="tf-link text-[13px] font-semibold">
                    {{ __($ctaLabel) }} &rarr;
                </a>
            </div>
        </div>

        @if($journals->isNotEmpty())
            {{-- GRID VIEW --}}
            <div x-show="viewMode === 'grid'" @if($defaultViewMode !== 'grid') x-cloak @endif
                 class="grid grid-cols-1 md:grid-cols-2 {{ $gridColsClass }} gap-5">
                @foreach($journals as $journal)
                    @php
                        $journalSlug = $journal->slug ?? $journal->path;
                    @endphp
                    <article class="tf-card flex flex-col overflow-hidden h-full">
                        {{-- Portrait Cover Frame --}}
                        <div class="bg-[#F4F4F4] border-b border-[#E5E5E5] p-4 flex items-center justify-center">
                            @if($journal->thumbnail_path)
                                <img src="{{ Storage::disk('public')->url($journal->thumbnail_path) }}"
                                     alt="{{ $journal->name }}"
                                     class="w-24 aspect-[3/4] object-contain bg-white p-1 border border-[#CCCCCC] rounded-[2px]"
                                     loading="lazy">
                            @else
                                <div class="w-24 aspect-[3/4] rounded-[2px] border border-[#CCCCCC] flex items-center justify-center text-white text-lg font-bold"
                                     style="background-color: var(--tf-primary, #12355b);">
                                    {{ strtoupper(substr($journal->abbreviation ?? $journal->name, 0, 2)) }}
                                </div>
                            @endif
                        </div>

                        {{-- Card Body --}}
                        <div class="flex-1 p-4 flex flex-col">
                            <div class="flex flex-wrap items-center gap-1.5 mb-2">
                                @if($showOaBadge && ($journal->is_open_access ?? true))
                                    <span class="tf-badge-oa">{{ __('Open Access') }}</span>
                                @endif
                                @if($journal->abbreviation)
                                    <span class="tf-badge-neutral ml-auto">{{ $journal->abbreviation }}</span>
                                @endif
                            </div>

                            <h3 class="text-[15px] font-bold leading-snug mb-2 line-clamp-2">
                                <a href="{{ route('journal.public.home', $journalSlug) }}" class="tf-link tf-serif">
                                    {{ $journal->name }}
                                </a>
                            </h3>

                            @if($showDescription && $journal->description)
                                <p class="text-[13px] text-[#555555] line-clamp-2 leading-relaxed mb-3">
                                    {{ strip_tags($journal->description) }}
                                </p>
                            @endif

                            @if($showIssn && ($journal->issn_online || $journal->issn_print))
                                <div class="mt-auto pt-2 text-[11px] text-[#555555] space-y-0.5">
                                    @if($journal->issn_online)
                                        <div><strong class="text-[#333333]">e-ISSN:</strong> {{ $journal->issn_online }}</div>
                                    @endif
                                    @if($journal->issn_print)
                                        <div><strong class="text-[#333333]">p-ISSN:</strong> {{ $journal->issn_print }}</div>
                                    @endif
                                </div>
                            @endif

                            @if($showStats)
                                <div class="mt-3 pt-2.5 border-t border-[#E5E5E5] flex items-center justify-between text-xs text-[#555555] tabular-nums">
                                    <span>{{ number_format($journal->issues_count ?? 0) }} {{ __('Issues') }}</span>
                                    <span>{{ number_format($journal->submissions_count ?? 0) }} {{ __('Articles') }}</span>
                                </div>
                            @endif
                        </div>

                        {{-- Action Footer --}}
                        <div class="px-3.5 py-3 bg-[#F4F4F4] border-t border-[#E5E5E5] grid grid-cols-2 gap-2">
                            <a href="{{ route('journal.public.home', $journalSlug) }}"
                               class="tf-btn-outline tf-btn-sm whitespace-nowrap text-center min-w-0">
                                {{ __('View Journal') }}
                            </a>
                            <a href="{{ route('journal.public.current', $journalSlug) }}"
                               class="tf-btn-primary tf-btn-sm whitespace-nowrap text-center min-w-0">
                                {{ __('Current Issue') }}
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
                                <th class="px-4 py-3">{{ __('Journal') }}</th>
                                @if($showIssn)
                                    <th class="px-4 py-3 whitespace-nowrap">{{ __('ISSN') }}</th>
                                @endif
                                @if($showStats)
                                    <th class="px-4 py-3 text-right whitespace-nowrap">{{ __('Issues') }}</th>
                                    <th class="px-4 py-3 text-right whitespace-nowrap">{{ __('Articles') }}</th>
                                @endif
                                <th class="px-4 py-3 text-right whitespace-nowrap">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E5E5E5]">
                            @foreach($journals as $journal)
                                @php $journalSlug = $journal->slug ?? $journal->path; @endphp
                                <tr class="hover:bg-[#F9FAFB] transition-colors">
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a href="{{ route('journal.public.home', $journalSlug) }}" class="tf-link tf-serif font-semibold">
                                                {{ $journal->name }}
                                            </a>
                                            @if($showOaBadge && ($journal->is_open_access ?? true))
                                                <span class="tf-badge-oa">{{ __('Open Access') }}</span>
                                            @endif
                                            @if($journal->abbreviation)
                                                <span class="tf-badge-neutral">{{ $journal->abbreviation }}</span>
                                            @endif
                                        </div>
                                        @if($showDescription && $journal->description)
                                            <p class="text-xs text-[#555555] line-clamp-1 mt-0.5">{{ strip_tags($journal->description) }}</p>
                                        @endif
                                    </td>
                                    @if($showIssn)
                                        <td class="px-4 py-3 text-xs text-[#555555] whitespace-nowrap">
                                            @if($journal->issn_online)<div>e: {{ $journal->issn_online }}</div>@endif
                                            @if($journal->issn_print)<div>p: {{ $journal->issn_print }}</div>@endif
                                            @if(!$journal->issn_online && !$journal->issn_print)&mdash;@endif
                                        </td>
                                    @endif
                                    @if($showStats)
                                        <td class="px-4 py-3 text-right text-xs font-semibold text-[#222222] tabular-nums">
                                            {{ number_format($journal->issues_count ?? 0) }}
                                        </td>
                                        <td class="px-4 py-3 text-right text-xs font-semibold text-[#222222] tabular-nums">
                                            {{ number_format($journal->submissions_count ?? 0) }}
                                        </td>
                                    @endif
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <a href="{{ route('journal.public.home', $journalSlug) }}" class="tf-btn-utility">
                                            {{ __('View Journal') }}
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
                <i class="fa-solid fa-book text-3xl text-[#999999] mb-2"></i>
                <p class="text-sm text-[#555555]">{{ __('No journals available yet.') }}</p>
            </div>
        @endif
    </div>
</section>
