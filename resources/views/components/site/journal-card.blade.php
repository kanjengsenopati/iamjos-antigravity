@props(['journal', 'brandColor' => '#10147E'])

<article class="tf-card card-hover overflow-hidden flex flex-col h-full">
    {{-- Card Header: Cover Image --}}
    <div class="relative aspect-[16/10] overflow-hidden bg-[#F4F4F4] border-b border-[#E5E5E5] flex items-center justify-center p-4">
        @if($journal->thumbnail_path)
            <img src="{{ Storage::disk('public')->url($journal->thumbnail_path) }}" 
                 alt="{{ $journal->name }}" 
                 class="w-full h-full object-contain"
                 loading="lazy">
        @else
            <div class="w-16 h-20 rounded-[2px] border border-[#CCCCCC] flex items-center justify-center text-white text-xl font-bold"
                 style="background-color: var(--tf-primary);">
                {{ strtoupper(substr($journal->abbreviation ?? $journal->name, 0, 2)) }}
            </div>
        @endif

        {{-- Accreditation Badge --}}
        @if($journal->sinta_level)
            <div class="absolute top-2.5 right-2.5">
                <span class="tf-badge-neutral bg-white">
                    Sinta {{ $journal->sinta_level }}
                </span>
            </div>
        @endif
    </div>

    {{-- Card Body --}}
    <div class="flex flex-col flex-grow p-5">
        {{-- Tags Row --}}
        <div class="flex flex-wrap items-center gap-1.5 mb-2.5">
            @if($journal->is_open_access ?? true)
                <span class="tf-badge-oa">Open Access</span>
            @endif
            @if($journal->is_scopus_indexed)
                <span class="tf-badge-neutral">Scopus</span>
            @endif
            @if($journal->abbreviation)
                <span class="text-[11px] font-bold uppercase text-[#555555] ml-auto">
                    {{ $journal->abbreviation }}
                </span>
            @endif
        </div>

        {{-- Title --}}
        <h3 class="text-[16px] font-bold leading-snug mb-2 line-clamp-2">
            <a href="{{ route('journal.public.home', $journal->slug) }}" class="tf-link">
                {{ $journal->name }}
            </a>
        </h3>

        {{-- Meta Info --}}
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-[#555555] mb-4">
            @if($journal->issn_print)
                <span><strong class="text-[#333333]">p-ISSN:</strong> {{ $journal->issn_print }}</span>
            @endif
            @if($journal->issn_online)
                <span><strong class="text-[#333333]">e-ISSN:</strong> {{ $journal->issn_online }}</span>
            @endif
            @if(!$journal->issn_print && !$journal->issn_online)
                <span class="text-[#777777]">{{ __('Peer-Reviewed Journal') }}</span>
            @endif
        </div>

        {{-- Stats Row --}}
        <div class="grid grid-cols-2 gap-2 mt-auto pt-3 border-t border-[#E5E5E5] text-xs">
            <div class="bg-[#F4F4F4] rounded-[2px] px-2.5 py-2 text-center">
                <span class="text-[#555555] block">{{ __('Issues') }}</span>
                <span class="text-sm font-bold text-[#222222]">{{ number_format($journal->issues_count ?? 0) }}</span>
            </div>
            <div class="bg-[#F4F4F4] rounded-[2px] px-2.5 py-2 text-center">
                <span class="text-[#555555] block">{{ __('Articles') }}</span>
                <span class="text-sm font-bold text-[#222222]">{{ number_format($journal->submissions_count ?? 0) }}</span>
            </div>
        </div>
    </div>

    {{-- Action Footer --}}
    <div class="px-5 pb-5 flex items-center gap-2">
        <a href="{{ route('journal.public.home', $journal->slug) }}"
           class="tf-btn-primary tf-btn-sm flex-1 text-center whitespace-nowrap">
            {{ __('Explore Journal') }}
        </a>
        <a href="{{ route('journal.submissions.create', $journal->slug) }}"
           class="tf-btn-outline tf-btn-sm px-3 whitespace-nowrap">
            {{ __('Submit') }}
        </a>
    </div>
</article>
