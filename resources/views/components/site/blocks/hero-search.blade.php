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

<section class="w-full bg-[#F4F4F4] border-b border-[#DCDCDC] py-10 md:py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col items-center text-center">

        {{-- Optional Institutional Social Proof --}}
        @if (($config['show_social_proof'] ?? false) && $journalsCount > 0)
            <div class="flex flex-wrap items-center justify-center gap-2.5 mb-3">
                @if (!empty($config['logos']))
                    <div class="flex -space-x-1.5 overflow-hidden">
                        @foreach (array_slice($config['logos'], 0, 4) as $logo)
                            <img class="inline-block h-6 w-6 rounded-[2px] border border-[#DCDCDC] object-contain bg-white"
                                src="{{ Storage::disk('public')->url($logo) }}" alt="Institution Logo" />
                        @endforeach
                    </div>
                @endif
                <span class="text-xs text-[#555555] font-semibold">
                    {{ __('Trusted across') }} {{ number_format($journalsCount) }} {{ __('peer-reviewed journals') }}
                </span>
            </div>
        @endif

        {{-- Headline --}}
        @if($headline)
            <h1 class="tf-serif text-2xl sm:text-3xl md:text-[34px] font-bold tracking-[-0.02em] text-[#222222] mb-2.5 max-w-4xl leading-tight">
                {!! __($headline) !!}
            </h1>
        @endif

        {{-- Subtitle --}}
        @if($subheadline)
            <p class="text-[14px] md:text-[15px] text-[#555555] mb-6 max-w-2xl mx-auto leading-relaxed">
                {{ __($subheadline) }}
            </p>
        @endif

        {{-- Integrated Portal Search Form with Scope Selector --}}
        <form action="{{ route('portal.search') }}" method="GET" class="w-full max-w-3xl mx-auto">
            <div class="flex flex-col sm:flex-row items-stretch border border-[#CCCCCC] rounded-[3px] bg-white overflow-hidden">
                <input type="text" name="q"
                    aria-label="{{ __('Search keywords, authors, DOI, or journal titles') }}"
                    class="flex-1 min-w-0 h-11 px-3.5 text-[14px] bg-white text-[#222222] placeholder-[#777777] border-0 focus:outline-none focus:ring-0"
                    placeholder="{{ __('Enter keywords, authors, DOI, or journal titles...') }}">

                <div class="flex items-stretch border-t sm:border-t-0 sm:border-l border-[#DCDCDC]">
                    <select name="category"
                        aria-label="{{ __('Search scope') }}"
                        class="h-11 px-3 pr-7 text-[13px] font-semibold bg-[#FAFAFA] text-[#222222] border-0 focus:outline-none focus:ring-0 cursor-pointer">
                        <option value="all">{{ __('All Content') }}</option>
                        <option value="journals">{{ __('Journals') }}</option>
                        <option value="articles">{{ __('Articles') }}</option>
                    </select>

                    <button type="submit"
                        aria-label="{{ __('Search') }}"
                        class="h-11 px-5 bg-[#006DB6] hover:bg-[#005596] text-white text-[13px] font-semibold inline-flex items-center justify-center gap-2 transition-colors shrink-0 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z" />
                        </svg>
                        <span>{{ __('Search') }}</span>
                    </button>
                </div>
            </div>
        </form>

        {{-- Quick Action Links & Popular Queries --}}
        <div class="mt-4 flex flex-wrap items-center justify-center gap-x-4 gap-y-2 text-xs">
            <a href="{{ route('portal.journals') }}" class="tf-link font-semibold">
                {{ __('Browse all journals') }}
            </a>
            <span class="text-[#CCCCCC]" aria-hidden="true">&middot;</span>
            <a href="{{ route('portal.about') }}" class="tf-link font-semibold">
                {{ __('About') }}
            </a>

            @if($popularKeywords->isNotEmpty())
                <span class="text-[#CCCCCC] hidden sm:inline" aria-hidden="true">|</span>
                <div class="flex flex-wrap items-center justify-center gap-1.5">
                    <span class="font-semibold text-[#555555]">{{ __('Popular:') }}</span>
                    @foreach($popularKeywords as $keyword)
                        <a href="{{ route('portal.search', ['q' => $keyword->content]) }}"
                            class="px-2 py-0.5 rounded-[2px] bg-white border border-[#DCDCDC] text-[#333333] hover:border-[var(--tf-link,#005596)] hover:text-[var(--tf-link,#005596)] transition-colors">
                            {{ $keyword->content }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

    </div>
</section>
