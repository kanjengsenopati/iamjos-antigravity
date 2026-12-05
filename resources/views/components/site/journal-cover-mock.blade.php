@props([
    'journal',
    'size' => 'md',
])

@php
    $theme = \App\Support\PublicThemeConfig::resolve();
    $coverStyle = $theme['journal_cover_style'] ?? \App\Support\PublicThemeConfig::DEFAULT_JOURNAL_COVER_STYLE;

    $abbr = trim((string) ($journal->abbreviation ?? ''));
    $name = trim((string) ($journal->name ?? 'Academic Journal'));
    $displayAbbr = $abbr !== '' ? $abbr : strtoupper(substr($name, 0, 2));
    $issnText = $journal->issn_online
        ? 'e-ISSN ' . $journal->issn_online
        : ($journal->issn_print ? 'p-ISSN ' . $journal->issn_print : __('Peer-Reviewed'));
    $isCompact = $size === 'xs';

    $sizeClasses = match ($size) {
        'xs' => 'w-12 h-16',
        'lg' => 'w-24 sm:w-28 md:w-[126px] aspect-[3/4]',
        'horizontal' => 'w-28 h-38',
        default => 'w-24 sm:w-28 aspect-[3/4]',
    };
@endphp

@if($isCompact)
    {{-- Compact XS Thumbnail (List View Row) --}}
    <div data-journal-cover-style="{{ $coverStyle }}"
         class="{{ $sizeClasses }} rounded-[2px] overflow-hidden flex text-left relative shrink-0 border {{ $coverStyle === 'minimalist_scholarly_frame' ? 'bg-[#FAF8F4] border-[#C6BEB0]' : ($coverStyle === 'modern_stm_editorial' ? 'bg-white border-slate-300' : 'border-black/15 text-white') }}"
         @if($coverStyle === 'classic_academic_spine')
             style="background-color: var(--tf-primary, #12355b);"
         @elseif($coverStyle === 'geometric_scientific_mesh')
             style="background: linear-gradient(145deg, #0b2239 0%, var(--tf-primary, #12355b) 65%, #164e63 100%);"
         @endif>
        @if($coverStyle === 'classic_academic_spine')
            <div class="w-1 shrink-0" style="background-color: var(--tf-ac-accent, #e8a317);"></div>
            <div class="flex-1 flex items-center justify-center px-1 text-[10px] font-serif font-bold tracking-tight text-white text-center leading-tight">
                {{ \Illuminate\Support\Str::limit($displayAbbr, 8, '') }}
            </div>
        @elseif($coverStyle === 'modern_stm_editorial')
            <div class="w-full flex flex-col">
                <div class="h-4 w-full" style="background-color: var(--tf-primary, #12355b);"></div>
                <div class="h-[2px] w-full" style="background-color: var(--tf-ac-accent, #e8a317);"></div>
                <div class="flex-1 flex items-center justify-center px-1 text-[9px] font-serif font-bold text-[#16202e] text-center leading-tight">
                    {{ \Illuminate\Support\Str::limit($displayAbbr, 8, '') }}
                </div>
            </div>
        @elseif($coverStyle === 'minimalist_scholarly_frame')
            <div class="flex-1 m-0.5 border border-[#C6BEB0] flex items-center justify-center px-1 text-[9px] font-serif font-bold text-center leading-tight"
                 style="color: var(--tf-primary, #12355b);">
                {{ \Illuminate\Support\Str::limit($displayAbbr, 8, '') }}
            </div>
        @else
            <div class="flex-1 flex flex-col items-center justify-center px-1 text-center">
                <span class="text-[10px] font-extrabold tracking-tight text-white leading-tight">{{ \Illuminate\Support\Str::limit($displayAbbr, 8, '') }}</span>
                <span class="w-4 h-[1.5px] mt-1" style="background-color: var(--tf-ac-accent, #e8a317);"></span>
            </div>
        @endif
    </div>
@elseif($coverStyle === 'modern_stm_editorial')
    {{-- Style 2: Modern STM Editorial --}}
    <div data-journal-cover-style="modern_stm_editorial"
         class="{{ $sizeClasses }} rounded-[3px] bg-white border border-[#CCCCCC] shadow-xs overflow-hidden flex flex-col text-left select-none">
        <div class="px-2.5 py-2 text-white" style="background-color: var(--tf-primary, #12355b);">
            <div class="text-[7px] font-bold uppercase tracking-wider opacity-85">OPEN ACCESS</div>
            <div class="text-[11px] font-extrabold tracking-tight leading-none mt-0.5 truncate">{{ $displayAbbr }}</div>
        </div>
        <div class="h-[3px] w-full shrink-0" style="background-color: var(--tf-ac-accent, #e8a317);"></div>
        <div class="p-2.5 flex-1 flex flex-col justify-between bg-gradient-to-b from-white to-slate-50 min-w-0">
            <div class="tf-serif text-[9px] font-bold text-[#16202e] leading-snug line-clamp-4">{{ $name }}</div>
            <div class="pt-1.5 border-t border-slate-200 text-[7px] font-mono text-slate-500 truncate">{{ $issnText }}</div>
        </div>
    </div>
@elseif($coverStyle === 'geometric_scientific_mesh')
    {{-- Style 3: Geometric Scientific Mesh --}}
    <div data-journal-cover-style="geometric_scientific_mesh"
         class="{{ $sizeClasses }} rounded-[3px] shadow-xs overflow-hidden flex flex-col justify-between p-2.5 text-white text-left relative border border-black/15 select-none"
         style="background: linear-gradient(145deg, #0b2239 0%, var(--tf-primary, #12355b) 65%, #164e63 100%);">
        <div class="absolute inset-0 pointer-events-none opacity-25"
             style="background-image: linear-gradient(to right, rgba(255,255,255,0.35) 1px, transparent 1px), linear-gradient(to bottom, rgba(255,255,255,0.35) 1px, transparent 1px); background-size: 13px 13px;"
             aria-hidden="true"></div>
        <div class="relative z-10 flex items-center justify-between">
            <span class="text-[7px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded-[2px] text-slate-950"
                  style="background-color: var(--tf-ac-accent, #e8a317);">JOURNAL</span>
        </div>
        <div class="relative z-10 my-auto min-w-0">
            <div class="text-xs sm:text-sm font-extrabold tracking-tight leading-none mb-1.5 truncate">{{ $displayAbbr }}</div>
            <div class="w-7 h-[2px] mb-1.5" style="background-color: var(--tf-ac-accent, #e8a317);"></div>
            <div class="text-[8.5px] leading-snug text-white/90 line-clamp-3 font-medium">{{ $name }}</div>
        </div>
        <div class="relative z-10 text-[7px] font-mono text-white/75 truncate">{{ $issnText }}</div>
    </div>
@elseif($coverStyle === 'minimalist_scholarly_frame')
    {{-- Style 4: Minimalist Scholarly Frame --}}
    <div data-journal-cover-style="minimalist_scholarly_frame"
         class="{{ $sizeClasses }} rounded-[3px] bg-[#FAF8F4] border border-[#D8D2C5] shadow-xs p-1.5 flex select-none">
        <div class="flex-1 border border-[#C6BEB0] p-2 flex flex-col justify-between text-center min-w-0">
            <div class="space-y-1">
                <div class="text-[7px] font-bold uppercase tracking-wider" style="color: var(--tf-primary, #12355b);">PEER-REVIEWED</div>
                <div class="w-7 h-[1.5px] mx-auto" style="background-color: var(--tf-ac-accent, #e8a317);"></div>
            </div>
            <div class="my-auto min-w-0">
                <div class="tf-serif text-[11px] font-bold tracking-tight truncate" style="color: var(--tf-primary, #12355b);">{{ $displayAbbr }}</div>
                <div class="tf-serif text-[8px] text-slate-700 leading-snug mt-1 line-clamp-3">{{ $name }}</div>
            </div>
            <div class="text-[7px] font-mono text-slate-500 border-t border-[#E2DDD3] pt-1 truncate">{{ $issnText }}</div>
        </div>
    </div>
@else
    {{-- Style 1 (Default): Classic Academic Spine --}}
    <div data-journal-cover-style="classic_academic_spine"
         class="{{ $sizeClasses }} rounded-[3px] shadow-xs overflow-hidden flex text-white text-left relative border border-black/15 select-none"
         style="background-color: var(--tf-primary, #12355b);">
        <div class="absolute inset-0 pointer-events-none opacity-25"
             style="background-image: radial-gradient(rgba(255,255,255,0.45) 1px, transparent 1px); background-size: 10px 10px;"
             aria-hidden="true"></div>
        <div class="w-2 shrink-0 relative z-10" style="background-color: var(--tf-ac-accent, #e8a317);"></div>
        <div class="flex-1 p-2.5 flex flex-col justify-between relative z-10 min-w-0">
            <div class="text-[7px] font-bold uppercase tracking-wider text-white/80">OPEN ACCESS</div>
            <div class="my-auto min-w-0">
                <div class="tf-serif text-xs font-bold tracking-tight leading-tight truncate">{{ $displayAbbr }}</div>
                <div class="text-[8px] text-white/85 leading-snug mt-1 line-clamp-3">{{ $name }}</div>
            </div>
            <div class="pt-1.5 border-t border-white/20 text-[7px] font-mono text-white/75 truncate">{{ $issnText }}</div>
        </div>
    </div>
@endif
