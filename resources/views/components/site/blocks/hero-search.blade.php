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

    $heroStyle = (string) ($config['hero_style'] ?? 'navy-grid');
    $eyebrow = trim((string) ($config['eyebrow'] ?? '')) ?: $siteTitle;
    $headline = trim((string) ($config['headline'] ?? '')) ?: $siteTitle;
    $subheadline = trim((string) ($config['subheadline'] ?? '')) ?: $siteIntro;
    $searchPlaceholder = trim((string) ($config['search_placeholder'] ?? '')) ?: __('Enter keywords, authors, DOI, or journal titles...');
    $ctaLabel = trim((string) ($config['cta_label'] ?? '')) ?: __('Search');
    $showSearchBar = (bool) ($config['show_search_bar'] ?? true);
    $showQuickLinks = (bool) ($config['show_quick_links'] ?? true);
    $showPopularTopics = (bool) ($config['show_popular_topics'] ?? true);
    $isEditorialLight = $heroStyle === 'editorial-light';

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
    class="relative overflow-hidden {{ $isEditorialLight ? 'bg-[#F4F4F4] text-[#222222] border-b border-[#DCDCDC]' : 'text-white' }}"
    @unless($isEditorialLight) style="background-color: var(--tf-ac-navy, #12355b);" @endunless>
    @unless($isEditorialLight)
        {{-- Dot-Grid Texture Overlay --}}
        <div class="tf-hero-grid absolute inset-0 pointer-events-none" aria-hidden="true"></div>
        {{-- Ambient Top-Right Accent Glow --}}
        <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full blur-3xl pointer-events-none opacity-20"
             style="background-color: var(--tf-ac-accent, #e8a317);" aria-hidden="true"></div>
    @endunless

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 pb-20 sm:pt-20 sm:pb-24">

        {{-- Eyebrow --}}
        <div class="flex flex-wrap items-center gap-3">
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
            <h1 class="tf-serif mt-3 max-w-3xl text-3xl sm:text-5xl lg:text-[56px] font-semibold leading-[1.1] tracking-[-0.01em] {{ $isEditorialLight ? 'text-[#16202e]' : 'text-white' }}">
                {!! __($headline) !!}
            </h1>
        @endif

        {{-- Subtitle --}}
        @if($subheadline)
            <p class="mt-4 max-w-2xl text-base sm:text-lg {{ $isEditorialLight ? 'text-[#5b6878]' : 'text-white/80' }} leading-relaxed">
                {{ __($subheadline) }}
            </p>
        @endif

        {{-- Search Bar --}}
        @if($showSearchBar)
            <form action="{{ route('portal.search') }}" method="GET" class="mt-8 max-w-3xl">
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
                            class="{{ $isEditorialLight ? 'tf-btn-primary rounded-lg' : 'tf-btn-accent' }} h-11 px-5 shrink-0">
                            <span>{{ $ctaLabel }}</span>
                        </button>
                    </div>
                </div>
            </form>
        @endif

        {{-- Quick Sub-Links & Popular Queries --}}
        @if($showQuickLinks || ($showPopularTopics && $popularKeywords->isNotEmpty()))
            <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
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
