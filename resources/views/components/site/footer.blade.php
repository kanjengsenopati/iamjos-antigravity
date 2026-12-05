{{--
    Dynamic Portal Footer Component (Dark Theme & Grid Layout)
    Uses $footerMenu from PublicNavigationComposer
--}}
@php
    use App\Facades\Settings;

    $footer    = Settings::site('footer_content');
    $siteTitle = Settings::site('site_title', config('app.name'));
    $siteIntro = Settings::site('site_intro', '');
@endphp

<footer class="bg-[#1E1E1E] text-[#CCCCCC] border-t border-[#333333]">

    {{-- MAIN FOOTER CONTENT --}}
    @if($footer)
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="prose prose-sm prose-invert max-w-none text-[#AAAAAA]">
                {!! $footer !!}
            </div>
        </div>
    @endif

    {{-- BOTTOM BAR: COPYRIGHT --}}
    <div class="bg-[#161616] py-5 border-t border-[#2E2E2E]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row justify-between items-center gap-3 text-xs text-[#999999]">
            <div>
                &copy; {{ date('Y') }}
                @if($siteTitle)
                    <strong class="text-[#CCCCCC]">{{ $siteTitle }}</strong>.
                @endif
                All rights reserved.
            </div>
            @if($siteTitle)
            <div class="flex items-center gap-1">
                Powered by <a href="{{ config('app.url') }}" class="text-[#CCCCCC] hover:text-white hover:underline font-semibold ml-1">{{ $siteTitle }}</a>
                @if($siteIntro)
                    <span class="ml-1">&middot; {{ $siteIntro }}</span>
                @endif
            </div>
            @endif
        </div>
    </div>
</footer>
