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

    $headline = trim((string) ($config['headline'] ?? '')) ?: $siteTitle;
    $subheadline = trim((string) ($config['subheadline'] ?? '')) ?: $siteIntro;

    try {
        $popularKeywords = Cache::remember('portal_popular_keywords_hero', 3600, function () {
            return \App\Models\Keyword::withCount('submissions')
                ->orderBy('submissions_count', 'desc')
                ->limit(4)
                ->get();
        });
    } catch (\Throwable $e) {
        $popularKeywords = collect();
    }
@endphp

<section class="relative overflow-hidden bg-[#12355b] text-white">
    {{-- Dot-Grid Texture Overlay --}}
    <div class="tf-hero-grid absolute inset-0 pointer-events-none" aria-hidden="true"></div>
    {{-- Ambient Top-Right Warm Gold Glow --}}
    <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-[#e8a317]/20 blur-3xl pointer-events-none" aria-hidden="true"></div>

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 pb-20 sm:pt-20 sm:pb-24">

        {{-- Eyebrow (Gold Uppercase Tracked Text) --}}
        <div class="flex flex-wrap items-center gap-3">
            <p class="tf-eyebrow">{{ $siteTitle }}</p>
            @if (($config['show_social_proof'] ?? false) && $journalsCount > 0)
                <span class="text-white/30" aria-hidden="true">&middot;</span>
                <div class="flex items-center gap-2">
                    @if (!empty($config['logos']))
                        <div class="flex -space-x-1.5 overflow-hidden">
                            @foreach (array_slice($config['logos'], 0, 4) as $logo)
                                <img class="inline-block h-5 w-5 rounded-[2px] border border-white/25 object-contain bg-white"
                                    src="{{ Storage::disk('public')->url($logo) }}" alt="Institution Logo" />
                            @endforeach
                        </div>
                    @endif
                    <span class="text-xs text-white/75 font-medium">
                        {{ __('Trusted across') }} {{ number_format($journalsCount) }} {{ __('peer-reviewed journals') }}
                    </span>
                </div>
            @endif
        </div>

        {{-- Headline (Fraunces Editorial Display) --}}
        @if($headline)
            <h1 class="tf-serif mt-3 max-w-3xl text-3xl sm:text-5xl lg:text-[56px] font-semibold leading-[1.1] tracking-[-0.01em] text-white">
                {!! __($headline) !!}
            </h1>
        @endif

        {{-- Subtitle --}}
        @if($subheadline)
            <p class="mt-4 max-w-2xl text-base sm:text-lg text-white/80 leading-relaxed">
                {{ __($subheadline) }}
            </p>
        @endif

        {{-- Elevated Floating White Search Bar with Gold Accent CTA --}}
        <form action="{{ route('portal.search') }}" method="GET" class="mt-8 max-w-3xl">
            <div class="flex flex-col sm:flex-row items-stretch bg-white rounded-xl shadow-lg overflow-hidden p-1.5 gap-1.5">
                <div class="relative flex-1 min-w-0 flex items-center">
                    <svg class="w-5 h-5 text-[#12355b] absolute left-3 pointer-events-none shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z" />
                    </svg>
                    <input type="text" name="q"
                        aria-label="{{ __('Search keywords, authors, DOI, or journal titles') }}"
                        class="w-full h-11 pl-10 pr-3 text-[15px] sm:text-base bg-white text-[#16202e] placeholder-[#5b6878]/70 border-0 focus:outline-none focus:ring-0"
                        placeholder="{{ __('Enter keywords, authors, DOI, or journal titles...') }}">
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
                        aria-label="{{ __('Search') }}"
                        class="tf-btn-accent h-11 px-5 shrink-0">
                        <span>{{ __('Search') }}</span>
                    </button>
                </div>
            </div>
        </form>

        {{-- Quick Sub-Links & Popular Queries --}}
        <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
            <a href="{{ route('portal.search') }}" class="text-white font-medium underline decoration-2 decoration-[#e8a317] underline-offset-4 hover:text-[#e8a317] transition-colors">
                {{ __('Advanced search') }}
            </a>
            <a href="{{ route('portal.journals') }}" class="text-white/80 hover:text-white hover:underline transition-colors">
                {{ __('Browse all journals') }}
            </a>
            <a href="{{ route('portal.about') }}" class="text-white/80 hover:text-white hover:underline transition-colors">
                {{ __('About') }}
            </a>

            @if($popularKeywords->isNotEmpty())
                <span class="text-white/30 hidden sm:inline" aria-hidden="true">|</span>
                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="font-medium text-white/70">{{ __('Popular:') }}</span>
                    @foreach($popularKeywords as $keyword)
                        <a href="{{ route('portal.search', ['q' => $keyword->content]) }}"
                            class="px-2.5 py-0.5 rounded-md bg-white/10 border border-white/15 text-white/90 hover:bg-[#e8a317] hover:text-[#16202e] hover:border-[#e8a317] transition-colors">
                            {{ $keyword->content }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

    </div>
</section>
