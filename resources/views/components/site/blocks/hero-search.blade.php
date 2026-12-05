{{-- Hero Search Block - Modern Light SaaS Style (PrebuiltUI) --}}
@props(['block', 'data' => []])

@php
    $config = $block->config ?? [];

    // Data (Optional binding, keeping it available if needed in future)
    $journalsCount = $data['total_journals'] ?? 50;

    // Headline configuration — dari database block config, kosong jika tidak diset
    $headline = $config['headline'] ?? '';
    $subheadline = $config['subheadline'] ?? '';

    // Fetch top 3 popular keywords from database with caching
    $popularKeywords = Cache::remember('portal_popular_keywords_hero', 3600, function () {
        return \App\Models\Keyword::withCount('submissions')
            ->orderBy('submissions_count', 'desc')
            ->limit(3)
            ->get();
    });
@endphp

<section class="w-full bg-[#F4F4F4] border-b border-[#DCDCDC] py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col items-center text-center">

        {{-- 1. SOCIAL PROOF --}}
        @if ($config['show_social_proof'] ?? false)
            <div class="flex flex-wrap items-center justify-center gap-3 mb-4">
                @if (!empty($config['logos']))
                    <div class="flex -space-x-2 overflow-hidden">
                        @foreach (array_slice($config['logos'], 0, 4) as $logo)
                            <img class="inline-block h-7 w-7 rounded-[2px] border border-[#DCDCDC] object-contain bg-white"
                                src="{{ Storage::disk('public')->url($logo) }}" alt="Institution Logo" />
                        @endforeach
                    </div>
                @endif
                <span class="text-xs text-[#555555] font-semibold">
                    {{ __('Trusted by') }} {{ $journalsCount }}+ {{ __('Institutions') }}
                </span>
            </div>
        @endif

        {{-- 2. HEADLINE --}}
        @if($headline)
        <h1 class="text-3xl md:text-[38px] font-bold tracking-[-0.02em] text-[#222222] mb-3 max-w-4xl leading-tight">
            {!! __($headline) !!}
        </h1>
        @endif

        {{-- 3. SUBTITLE --}}
        @if($subheadline)
        <p class="text-[15px] md:text-base text-[#555555] mb-6 max-w-2xl mx-auto leading-relaxed">
            {{ __($subheadline) }}
        </p>
        @endif

        {{-- 4. SEARCH BAR (Taylor & Francis Crisp Integrated Bar) --}}
        <form action="{{ route('portal.search') }}" method="GET" class="w-full max-w-2xl mx-auto mt-1">
            <div class="flex items-stretch">
                <input type="text" name="q"
                    class="tf-input flex-1 min-w-0 h-12 rounded-r-none border-r-0 text-[14px]"
                    placeholder="{{ __('Enter keywords, authors, DOI, or journal titles...') }}">
                <button type="submit"
                    class="tf-btn-primary h-12 rounded-l-none px-6 text-sm shrink-0">
                    <i class="fa-solid fa-search text-xs"></i>
                    <span>{{ __('Search') }}</span>
                </button>
            </div>
        </form>

        {{-- 5. QUICK TAGS --}}
        @if($popularKeywords->isNotEmpty())
            <div class="mt-5 flex flex-wrap justify-center items-center gap-2 text-xs text-[#555555]">
                <span class="font-semibold text-[#555555]">{{ __('Popular Queries:') }}</span>
                @foreach($popularKeywords as $keyword)
                    <a href="{{ route('portal.search', ['q' => $keyword->content]) }}"
                        class="px-2.5 py-1 rounded-[3px] bg-white border border-[#DCDCDC] text-[#333333] hover:border-[var(--tf-link)] hover:text-[var(--tf-link)] transition-colors">
                        {{ $keyword->content }}
                    </a>
                @endforeach
            </div>
        @endif

    </div>
</section>
