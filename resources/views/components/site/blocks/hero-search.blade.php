{{-- Hero Search Block - Editorial Crisp Search Band --}}
@props(['block', 'data' => []])

@php
    use App\Facades\Settings;
    use Illuminate\Support\Facades\Cache;
    use Illuminate\Support\Facades\Storage;

    $config = $block->config ?? [];
    $journalsCount = $data['total_journals'] ?? 0;

    $siteTitle = Settings::site('site_title', config('app.name'));
    $siteIntro = Settings::site('site_intro', '');

    $rawHeroStyle = (string) ($config['hero_style'] ?? \App\Support\PublicThemeConfig::DEFAULT_HERO_STYLE);
    $validHeroStyles = array_keys(\App\Support\PublicThemeConfig::heroBackgroundThemes());
    $heroStyle = in_array($rawHeroStyle, $validHeroStyles, true)
        ? $rawHeroStyle
        : \App\Support\PublicThemeConfig::DEFAULT_HERO_STYLE;

    $rawHeroAlignment = (string) ($config['hero_alignment'] ?? \App\Support\PublicThemeConfig::DEFAULT_HERO_ALIGNMENT);
    $validAlignments = array_keys(\App\Support\PublicThemeConfig::heroAlignments());
    $heroAlignment = in_array($rawHeroAlignment, $validAlignments, true)
        ? $rawHeroAlignment
        : \App\Support\PublicThemeConfig::DEFAULT_HERO_ALIGNMENT;
    $isCentered = $heroAlignment === 'center';

    $rawSearchButtonStyle = (string) ($config['search_button_style'] ?? \App\Support\PublicThemeConfig::DEFAULT_HERO_BUTTON_STYLE);
    $validButtonStyles = array_keys(\App\Support\PublicThemeConfig::heroSearchButtonStyles());
    $searchButtonStyle = in_array($rawSearchButtonStyle, $validButtonStyles, true)
        ? $rawSearchButtonStyle
        : \App\Support\PublicThemeConfig::DEFAULT_HERO_BUTTON_STYLE;

    $bgImage = trim((string) ($config['background_image'] ?? ''));
    $hasCustomBg = $bgImage !== '';
    $bgImageUrl = $hasCustomBg ? Storage::disk('public')->url($bgImage) : null;
    $overlayOpacity = max(40, min(85, (int) ($config['hero_overlay_opacity'] ?? 65)));
    $overlayAlpha = number_format($overlayOpacity / 100, 2, '.', '');

    $eyebrow = trim((string) ($config['eyebrow'] ?? '')) ?: $siteTitle;
    $headline = trim((string) ($config['headline'] ?? '')) ?: $siteTitle;
    $subheadline = trim((string) ($config['subheadline'] ?? '')) ?: $siteIntro;
    $searchPlaceholder = trim((string) ($config['search_placeholder'] ?? '')) ?: __('Enter keywords, authors, DOI, or journal titles...');
    $ctaLabel = trim((string) ($config['cta_label'] ?? '')) ?: __('Search');
    $showSearchBar = (bool) ($config['show_search_bar'] ?? true);
    $showQuickLinks = (bool) ($config['show_quick_links'] ?? true);
    $showPopularTopics = (bool) ($config['show_popular_topics'] ?? true);
    $showHeroStats = (bool) ($config['show_hero_stats'] ?? true);
    $rawHeroStatStyle = (string) ($config['hero_stat_style'] ?? \App\Support\PublicThemeConfig::DEFAULT_HERO_STAT_STYLE);
    $validHeroStatStyles = array_keys(\App\Support\PublicThemeConfig::heroStatCardStyles());
    $heroStatStyle = in_array($rawHeroStatStyle, $validHeroStatStyles, true)
        ? $rawHeroStatStyle
        : \App\Support\PublicThemeConfig::DEFAULT_HERO_STAT_STYLE;
    $rawHeroStatAlignment = (string) ($config['hero_stat_alignment'] ?? \App\Support\PublicThemeConfig::DEFAULT_HERO_STAT_ALIGNMENT);
    $validHeroStatAlignments = array_keys(\App\Support\PublicThemeConfig::heroStatAlignments());
    $heroStatAlignment = in_array($rawHeroStatAlignment, $validHeroStatAlignments, true)
        ? $rawHeroStatAlignment
        : \App\Support\PublicThemeConfig::DEFAULT_HERO_STAT_ALIGNMENT;
    $statCentered = $heroStatAlignment === 'center';
    $isEditorialLight = !$hasCustomBg && $heroStyle === 'editorial-light';

    $heroInlineStyle = match (true) {
        $hasCustomBg => 'background-color: #0c1b30;',
        $heroStyle === 'editorial-light' => '',
        $heroStyle === 'academic-gradient' => 'background: linear-gradient(135deg, #0c2340 0%, #163b66 55%, #1e4b7a 100%);',
        $heroStyle === 'scientific-emerald' => 'background: linear-gradient(135deg, #0d3336 0%, #134e4a 60%, #1a5d57 100%);',
        default => 'background-color: var(--tf-ac-navy, #12355b);',
    };

    $heroStats = [
        [
            'key'   => 'journals',
            'label' => __('Journals'),
            'sub'   => __('Active Titles'),
            'value' => (int) ($data['total_journals'] ?? 0),
        ],
        [
            'key'   => 'articles',
            'label' => __('Articles'),
            'sub'   => __('Peer-Reviewed'),
            'value' => (int) ($data['total_articles'] ?? 0),
        ],
        [
            'key'   => 'authors',
            'label' => __('Authors'),
            'sub'   => __('Contributors'),
            'value' => (int) ($data['total_authors'] ?? 0),
        ],
        [
            'key'   => 'downloads',
            'label' => __('Downloads'),
            'sub'   => __('PDF & Fulltext'),
            'value' => (int) ($data['total_downloads'] ?? 0),
        ],
    ];

    try {
        $popularKeywords = $showPopularTopics
            ? Cache::remember('portal_popular_keywords_hero', 3600, function () {
                return \App\Models\Keyword::withCount('submissions')
                    ->orderBy('submissions_count', 'desc')
                    ->limit(4)
                    ->get();
            })
            : collect();
    } catch (\Throwable $e) {
        $popularKeywords = collect();
    }
@endphp

<section data-hero-style="{{ $heroStyle }}"
    data-hero-alignment="{{ $heroAlignment }}"
    data-search-button-style="{{ $searchButtonStyle }}"
    data-has-custom-bg="{{ $hasCustomBg ? 'true' : 'false' }}"
    class="relative overflow-hidden {{ $isEditorialLight ? 'bg-[#F4F4F4] text-[#222222] border-b border-[#DCDCDC]' : 'text-white' }}"
    @if($heroInlineStyle !== '') style="{{ $heroInlineStyle }}" @endif>
    @if($hasCustomBg)
        {{-- Custom Uploaded Hero Background Image + Scrim Overlay --}}
        <div class="absolute inset-0 bg-cover bg-center bg-no-repeat pointer-events-none"
             style="background-image: url('{{ e($bgImageUrl) }}');" aria-hidden="true"></div>
        <div class="absolute inset-0 pointer-events-none"
             style="background: rgba(12, 27, 48, {{ $overlayAlpha }});" aria-hidden="true"></div>
    @elseif(!$isEditorialLight)
        {{-- Default Academic Pattern Texture Overlay --}}
        <div class="{{ $heroStyle === 'academic-gradient' ? 'tf-hero-sci-grid' : 'tf-hero-grid' }} absolute inset-0 pointer-events-none" aria-hidden="true"></div>
        {{-- Ambient Top-Right Accent Glow --}}
        <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full blur-3xl pointer-events-none opacity-20"
             style="background-color: var(--tf-ac-accent, #e8a317);" aria-hidden="true"></div>
    @endif

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 {{ $showHeroStats ? 'pt-14 pb-20 sm:pt-20 sm:pb-24' : 'py-14 sm:py-20' }} {{ $isCentered ? 'flex flex-col items-center text-center' : '' }}">

        {{-- Eyebrow --}}
        <div class="flex flex-wrap items-center gap-3 {{ $isCentered ? 'justify-center' : '' }}">
            <p class="tf-eyebrow" @if($isEditorialLight) style="color: var(--tf-primary, #12355b);" @endif>{{ __($eyebrow) }}</p>
            @if (($config['show_social_proof'] ?? false) && $journalsCount > 0)
                <span class="{{ $isEditorialLight ? 'text-[#CCCCCC]' : 'text-white/30' }}" aria-hidden="true">&middot;</span>
                <div class="flex items-center gap-2">
                    @if (!empty($config['logos']))
                        <div class="flex -space-x-1.5 overflow-hidden">
                            @foreach (array_slice($config['logos'], 0, 4) as $logo)
                                <img class="inline-block h-5 w-5 rounded-[2px] border {{ $isEditorialLight ? 'border-[#DCDCDC]' : 'border-white/25' }} object-contain bg-white"
                                    src="{{ Storage::disk('public')->url($logo) }}" alt="Institution Logo" />
                            @endforeach
                        </div>
                    @endif
                    <span class="text-xs {{ $isEditorialLight ? 'text-[#555555]' : 'text-white/75' }} font-medium">
                        {{ __('Trusted across') }} {{ number_format($journalsCount) }} {{ __('peer-reviewed journals') }}
                    </span>
                </div>
            @endif
        </div>

        {{-- Headline --}}
        @if($headline)
            <h1 class="tf-serif mt-3 max-w-3xl text-3xl sm:text-5xl lg:text-[56px] font-semibold leading-[1.1] tracking-[-0.01em] {{ $isEditorialLight ? 'text-[#16202e]' : 'text-white' }} {{ $isCentered ? 'mx-auto' : '' }}">
                {!! __($headline) !!}
            </h1>
        @endif

        {{-- Subtitle --}}
        @if($subheadline)
            <p class="mt-4 max-w-2xl text-base sm:text-lg {{ $isEditorialLight ? 'text-[#5b6878]' : 'text-white/80' }} leading-relaxed {{ $isCentered ? 'mx-auto' : '' }}">
                {{ __($subheadline) }}
            </p>
        @endif

        {{-- Search Bar --}}
        @if($showSearchBar)
            <form action="{{ route('portal.search') }}" method="GET" class="mt-8 w-full max-w-3xl {{ $isCentered ? 'mx-auto text-left' : '' }}">
                <div class="flex flex-col sm:flex-row items-stretch bg-white rounded-xl {{ $isEditorialLight ? 'border border-[#DCDCDC] shadow-sm' : 'shadow-lg' }} overflow-hidden p-1.5 gap-1.5">
                    <div class="relative flex-1 min-w-0 flex items-center">
                        <svg class="w-5 h-5 absolute left-3 pointer-events-none shrink-0" style="color: var(--tf-primary, #12355b);" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z" />
                        </svg>
                        <input type="text" name="q"
                            aria-label="{{ __('Search keywords, authors, DOI, or journal titles') }}"
                            class="w-full h-11 pl-10 pr-3 text-[15px] sm:text-base bg-white text-[#16202e] placeholder-[#5b6878]/70 border-0 focus:outline-none focus:ring-0"
                            placeholder="{{ $searchPlaceholder }}">
                    </div>

                    <div class="flex items-stretch gap-1.5 border-t sm:border-t-0 sm:border-l border-[#dde3ec] pt-1.5 sm:pt-0 sm:pl-1.5">
                        <select name="category"
                            aria-label="{{ __('Search scope') }}"
                            class="h-11 px-3 pr-7 text-[13px] font-semibold bg-[#f6f8fb] text-[#16202e] rounded-lg border-0 focus:outline-none focus:ring-0 cursor-pointer">
                            <option value="all">{{ __('All Content') }}</option>
                            <option value="journals">{{ __('Journals') }}</option>
                            <option value="articles">{{ __('Articles') }}</option>
                        </select>

                        <button type="submit"
                            aria-label="{{ $ctaLabel }}"
                            title="{{ $ctaLabel }}"
                            class="{{ $isEditorialLight ? 'tf-btn-primary rounded-lg' : 'tf-btn-accent' }} h-11 {{ $searchButtonStyle === 'icon_only' ? 'w-11 px-0 justify-center' : 'px-5 gap-2' }} shrink-0 inline-flex items-center">
                            @if($searchButtonStyle === 'icon_text' || $searchButtonStyle === 'icon_only')
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z" />
                                </svg>
                            @endif
                            @if($searchButtonStyle === 'icon_only')
                                <span class="sr-only">{{ $ctaLabel }}</span>
                            @else
                                <span>{{ $ctaLabel }}</span>
                            @endif
                        </button>
                    </div>
                </div>
            </form>
        @endif

        {{-- Quick Sub-Links & Popular Queries --}}
        @if($showQuickLinks || ($showPopularTopics && $popularKeywords->isNotEmpty()))
            <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm {{ $isCentered ? 'justify-center' : '' }}">
                @if($showQuickLinks)
                    <a href="{{ route('portal.search') }}"
                       class="{{ $isEditorialLight ? 'tf-link font-semibold' : 'text-white font-medium underline decoration-2 underline-offset-4 hover:opacity-90' }}"
                       @unless($isEditorialLight) style="text-decoration-color: var(--tf-ac-accent, #e8a317);" @endunless>
                        {{ __('Advanced search') }}
                    </a>
                    <a href="{{ route('portal.journals') }}" class="{{ $isEditorialLight ? 'tf-link font-medium' : 'text-white/80 hover:text-white hover:underline' }} transition-colors">
                        {{ __('Browse all journals') }}
                    </a>
                    <a href="{{ route('portal.about') }}" class="{{ $isEditorialLight ? 'tf-link font-medium' : 'text-white/80 hover:text-white hover:underline' }} transition-colors">
                        {{ __('About') }}
                    </a>
                @endif

                @if($showPopularTopics && $popularKeywords->isNotEmpty())
                    @if($showQuickLinks)
                        <span class="{{ $isEditorialLight ? 'text-[#CCCCCC]' : 'text-white/30' }} hidden sm:inline" aria-hidden="true">|</span>
                    @endif
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        <span class="font-medium {{ $isEditorialLight ? 'text-[#555555]' : 'text-white/70' }}">{{ __('Popular:') }}</span>
                        @foreach($popularKeywords as $keyword)
                            <a href="{{ route('portal.search', ['q' => $keyword->content]) }}"
                                class="px-2.5 py-0.5 rounded-md border transition-colors {{ $isEditorialLight ? 'bg-white border-[#DCDCDC] text-[#333333] hover:border-[var(--tf-link,#005596)] hover:text-[var(--tf-link,#005596)]' : 'bg-white/10 border-white/15 text-white/90 hover:bg-white/20' }}">
                                {{ $keyword->content }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

    </div>
</section>

{{-- Hero Section Stat Cards (ON/OFF + 4 Academic/Scientific Flat Styles + Alignment) --}}
@if($showHeroStats)
    <section class="relative z-10 -mt-8 mb-6" data-hero-stat-style="{{ $heroStatStyle }}" data-hero-stat-alignment="{{ $heroStatAlignment }}">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if($heroStatStyle === 'editorial_top_accent')
                {{-- Style 2: Editorial Top-Accent Cards (4 Cards, 3px Primary Top Bar) --}}
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach($heroStats as $stat)
                        <div class="bg-white border border-[#dde3ec] border-t-[3px] rounded-lg p-4 shadow-xs flex {{ $statCentered ? 'flex-col-reverse items-center text-center gap-2' : 'items-start justify-between text-left gap-3' }}"
                             style="border-top-color: var(--tf-primary, #12355b);">
                            <div class="min-w-0">
                                <div class="text-[11px] font-bold uppercase tracking-wide text-[#5b6878]">{{ $stat['label'] }}</div>
                                <div class="tf-display text-2xl sm:text-3xl font-semibold text-[#16202e] mt-1 leading-none tabular-nums">
                                    {{ number_format($stat['value']) }}
                                </div>
                                <div class="text-xs text-[#5b6878] mt-1.5">{{ $stat['sub'] }}</div>
                            </div>
                            <div class="w-9 h-9 rounded-md bg-[#f1f5f9] border border-[#e2e8f0] flex items-center justify-center shrink-0"
                                 style="color: var(--tf-primary, #12355b);" aria-hidden="true">
                                @if($stat['key'] === 'journals')
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                                @elseif($stat['key'] === 'articles')
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                @elseif($stat['key'] === 'authors')
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                @else
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3" /></svg>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @elseif($heroStatStyle === 'scholarly_ledger')
                {{-- Style 3: Scholarly Metric Ledger (STM Left 3px Accent Bar) --}}
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                    @foreach($heroStats as $idx => $stat)
                        <div class="bg-white border border-[#dcdcdc] border-l-[3px] rounded-[3px] px-4 py-3.5 {{ $statCentered ? 'text-center' : 'text-left' }}"
                             style="border-left-color: {{ $idx % 2 === 0 ? 'var(--tf-primary, #12355b)' : 'var(--tf-ac-accent, #e8a317)' }};">
                            <div class="flex items-center {{ $statCentered ? 'justify-center' : 'justify-start' }} gap-1.5 text-[11px] font-bold uppercase tracking-tight text-[#555555]">
                                <span style="color: var(--tf-primary, #12355b);" aria-hidden="true">
                                    @if($stat['key'] === 'journals')
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                                    @elseif($stat['key'] === 'articles')
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                    @elseif($stat['key'] === 'authors')
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                    @else
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3" /></svg>
                                    @endif
                                </span>
                                <span>{{ $stat['label'] }}</span>
                            </div>
                            <div class="tf-display text-2xl sm:text-3xl font-bold text-[#16202e] mt-1.5 leading-none tabular-nums">
                                {{ number_format($stat['value']) }}
                            </div>
                            <div class="text-xs text-[#5b6878] mt-1">{{ $stat['sub'] }}</div>
                        </div>
                    @endforeach
                </div>
            @elseif($heroStatStyle === 'minimal_framed_bar')
                {{-- Style 4: Minimal Framed Scientific Bar (Compact Circle Outline Icons) --}}
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                    @foreach($heroStats as $stat)
                        <div class="bg-white border border-[#e2e8f0] hover:border-[var(--tf-primary,#12355b)] transition-colors rounded-xl px-4 py-3.5 flex items-center {{ $statCentered ? 'justify-center text-left' : 'justify-start text-left' }} gap-3.5 shadow-xs">
                            <div class="w-10 h-10 rounded-full border border-[#dde3ec] bg-[#f8fafc] text-[#cc8f14] flex items-center justify-center shrink-0" aria-hidden="true">
                                @if($stat['key'] === 'journals')
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                                @elseif($stat['key'] === 'articles')
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                @elseif($stat['key'] === 'authors')
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                @else
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3" /></svg>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <div class="tf-display text-xl sm:text-2xl font-semibold leading-tight tabular-nums" style="color: var(--tf-primary, #12355b);">
                                    {{ number_format($stat['value']) }}
                                </div>
                                <div class="text-xs font-semibold uppercase tracking-wide text-[#5b6878] truncate">
                                    {{ $stat['label'] }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                {{-- Style 1 (Default): Overlapping Academic Strip --}}
                <dl class="tf-stat-strip grid grid-cols-2 md:grid-cols-4 divide-y md:divide-y-0 md:divide-x divide-[#dde3ec] overflow-hidden">
                    @foreach($heroStats as $stat)
                        <div class="px-5 py-5 flex flex-col {{ $statCentered ? 'items-center text-center' : 'items-start text-left' }}">
                            <div class="mb-1.5 text-[#cc8f14]" aria-hidden="true">
                                @if($stat['key'] === 'journals')
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                                @elseif($stat['key'] === 'articles')
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                @elseif($stat['key'] === 'authors')
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                @else
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3" /></svg>
                                @endif
                            </div>
                            <dd class="tf-display text-2xl sm:text-3xl font-semibold leading-tight tabular-nums" style="color: var(--tf-primary, #12355b);">
                                {{ number_format($stat['value']) }}
                            </dd>
                            <dt class="mt-1 text-xs font-medium uppercase tracking-wider text-[#5b6878]">
                                {{ $stat['label'] }}
                            </dt>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>
    </section>
@endif
