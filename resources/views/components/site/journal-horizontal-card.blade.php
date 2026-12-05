@props(['journal', 'brandColor' => '#10147E', 'secondaryColor' => '#005596'])

<div class="tf-card card-hover p-5 flex flex-col md:flex-row gap-5">
    {{-- Thumbnail / Cover --}}
    <div class="flex-shrink-0 mx-auto md:mx-0">
        @if($journal->thumbnail_path)
            <img src="{{ Storage::disk('public')->url($journal->thumbnail_path) }}" 
                 alt="{{ $journal->name }}" 
                 class="w-28 h-38 object-cover rounded-[2px] border border-[#DCDCDC]">
        @else
            <div class="w-28 h-38 rounded-[2px] border border-[#CCCCCC] flex flex-col items-center justify-center p-3 text-center text-white"
                 style="background-color: var(--tf-primary);">
                <span class="text-xl font-bold">{{ strtoupper(substr($journal->abbreviation ?? $journal->name, 0, 2)) }}</span>
                <span class="text-[11px] mt-1 opacity-85 line-clamp-2 leading-tight">
                    {{ $journal->abbreviation ?? 'Journal' }}
                </span>
            </div>
        @endif
    </div>

    {{-- Content --}}
    <div class="flex-grow flex flex-col justify-between min-w-0">
        <div>
            {{-- Top Row: Badges --}}
            <div class="flex flex-wrap items-center gap-2 mb-2">
                @if($journal->is_open_access ?? true)
                    <span class="tf-badge-oa">Open Access</span>
                @endif
                @if($journal->sinta_level)
                    <span class="tf-badge-neutral">SINTA {{ $journal->sinta_level }}</span>
                @endif
            </div>

            {{-- Title --}}
            <h3 class="text-lg md:text-xl font-bold mb-1.5 leading-snug">
                <a href="{{ route('journal.public.home', $journal->slug) }}" class="tf-link">
                   {{ $journal->name }}
                </a>
            </h3>

            {{-- ISSN --}}
            @if($journal->issn_online || $journal->issn_print)
                <div class="flex flex-wrap items-center gap-4 text-xs text-[#555555] mb-2.5">
                    @if($journal->issn_online)
                        <span><strong class="text-[#333333]">e-ISSN:</strong> {{ $journal->issn_online }}</span>
                    @endif
                    @if($journal->issn_print)
                        <span><strong class="text-[#333333]">p-ISSN:</strong> {{ $journal->issn_print }}</span>
                    @endif
                </div>
            @endif

            {{-- Description --}}
            <div class="text-sm text-[#333333] mb-3 line-clamp-2 leading-relaxed">
                {{ strip_tags($journal->description) }}
            </div>
        </div>

        {{-- Bottom Row: Metrics & Actions --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mt-auto pt-3 border-t border-[#E5E5E5]">
            {{-- Metrics --}}
            <div class="flex flex-wrap items-center gap-4 text-xs text-[#555555]">
                <span><strong class="text-[#222222]">{{ $journal->issues_count ?? 0 }}</strong> {{ __('Issues') }}</span>
                <span class="text-[#DCDCDC]">|</span>
                <span><strong class="text-[#222222]">{{ $journal->submissions_count ?? 0 }}</strong> {{ __('Articles') }}</span>
            </div>

            {{-- Actions --}}
            <div class="flex items-center gap-2">
                <a href="{{ route('journal.public.current', $journal->slug) }}" class="tf-btn-utility whitespace-nowrap">
                    {{ __('Current Issue') }}
                </a>
                <a href="{{ route('journal.public.home', $journal->slug) }}" class="tf-btn-primary tf-btn-sm px-3.5 whitespace-nowrap">
                    {{ __('View Journal') }} &rarr;
                </a>
            </div>
        </div>
    </div>
</div>
