{{-- Featured Journals Block - Editorial Crisp Grid Cards --}}
@props(['block', 'data' => []])

@php
    $config = $block->config ?? [];
    $title = trim((string) ($config['title'] ?? '')) ?: __('Featured Journals');
    $subtitle = trim((string) ($config['subtitle'] ?? ''));
    $columns = (int) ($config['columns'] ?? 4);
    $limit = (int) ($config['limit'] ?? 8);
    $showStats = $config['show_stats'] ?? true;

    $gridColsMap = [
        2 => 'lg:grid-cols-2',
        3 => 'lg:grid-cols-3',
        4 => 'lg:grid-cols-4',
    ];
    $gridColsClass = $gridColsMap[$columns] ?? 'lg:grid-cols-4';

    $journals = $data['journals'] ?? collect();
@endphp

<section class="py-12 bg-white border-b border-[#E5E5E5]">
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
                {{ __('View all journals') }} &rarr;
            </a>
        </div>

        {{-- Journals Grid --}}
        @if($journals->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 {{ $gridColsClass }} gap-5">
                @foreach($journals->take($limit) as $journal)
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
                                     style="background-color: var(--tf-primary, #10147E);">
                                    {{ strtoupper(substr($journal->abbreviation ?? $journal->name, 0, 2)) }}
                                </div>
                            @endif
                        </div>

                        {{-- Card Body --}}
                        <div class="flex-1 p-4 flex flex-col">
                            <div class="flex flex-wrap items-center gap-1.5 mb-2">
                                @if($journal->is_open_access ?? true)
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

                            @if($journal->description)
                                <p class="text-[13px] text-[#555555] line-clamp-2 leading-relaxed mb-3">
                                    {{ strip_tags($journal->description) }}
                                </p>
                            @endif

                            @if($journal->issn_online || $journal->issn_print)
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
                        <div class="px-4 py-3 bg-[#F4F4F4] border-t border-[#E5E5E5] flex items-center gap-2">
                            <a href="{{ route('journal.public.home', $journalSlug) }}"
                               class="tf-btn-outline flex-1 text-center text-xs py-1.5 px-2.5">
                                {{ __('View Journal') }}
                            </a>
                            <a href="{{ route('journal.public.current', $journalSlug) }}"
                               class="tf-btn-primary flex-1 text-center text-xs py-1.5 px-2.5">
                                {{ __('Current Issue') }}
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="text-center py-10 bg-[#F4F4F4] rounded-[3px] border border-[#DCDCDC]">
                <i class="fa-solid fa-book text-3xl text-[#999999] mb-2"></i>
                <p class="text-sm text-[#555555]">{{ __('No journals available yet.') }}</p>
            </div>
        @endif
    </div>
</section>
