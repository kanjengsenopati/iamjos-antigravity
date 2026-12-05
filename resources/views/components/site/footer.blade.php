{{--
    Dynamic Portal Footer Component (Charcoal Multi-Column Editorial Footer)
    Uses $footerMenu from SiteLayoutComposer
--}}
@props(['footerMenu' => null, 'settings' => []])

@php
    use App\Facades\Settings;

    $settings = is_array($settings) ? $settings : [];
    $footer = $settings['footer_content'] ?? Settings::site('footer_content');
    $siteTitle = Settings::site('site_title', config('app.name'));
    $siteIntro = Settings::site('site_intro', '');
    $footerMenuItems = $footerMenu ?? collect();
    $activeLocale = $currentLocale ?? session('app_locale', app()->getLocale());
    $isIndonesian = in_array($activeLocale, ['id', 'id_ID'], true);
    $publicTheme = \App\Support\PublicThemeConfig::resolve();
    $footerTheme = $publicTheme['footer_theme'];
    $showFooterColumns = $publicTheme['show_footer_columns'];
    $footerThemeClasses = match ($footerTheme) {
        'navy'   => 'bg-[#12355b] text-[#E2E8F0] border-[#0f2d4d]',
        'light'  => 'bg-[#F4F4F4] text-[#333333] border-[#DCDCDC]',
        'accent' => 'text-white border-black/15',
        default  => 'bg-[#1E1E1E] text-[#CCCCCC] border-[#333333]',
    };
    $footerInlineStyle = $footerTheme === 'accent' ? 'background-color: var(--tf-primary, #12355b);' : '';
    $footerBottomClasses = match ($footerTheme) {
        'navy'   => 'bg-[#0f2d4d] border-[#1d4673] text-[#CBD5E1]',
        'light'  => 'bg-[#EAEAEA] border-[#DCDCDC] text-[#555555]',
        'accent' => 'bg-black/20 border-white/15 text-white/85',
        default  => 'bg-[#161616] border-[#2E2E2E] text-[#999999]',
    };
@endphp

<footer data-footer-theme="{{ $footerTheme }}" class="tf-portal-footer border-t {{ $footerThemeClasses }}" @if($footerInlineStyle) style="{{ $footerInlineStyle }}" @endif>

    {{-- OPTIONAL CUSTOM FOOTER CONTENT --}}
    @if($footer)
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-6 border-b border-[#2E2E2E]">
            <div class="prose prose-sm prose-invert max-w-none text-[#BBBBBB]">
                {!! $footer !!}
            </div>
        </div>
    @endif

    {{-- MULTI-COLUMN EDITORIAL GRID --}}
    @if($showFooterColumns)
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">

            {{-- Column 1: Platform Identity --}}
            <div class="lg:col-span-1">
                <a href="{{ route('portal.home') }}" class="inline-flex items-center gap-2.5 mb-3">
                    <div class="w-7 h-7 rounded-[2px] flex items-center justify-center text-white text-xs font-bold bg-[#10147E]">
                        {{ strtoupper(substr($siteTitle ?: 'IJ', 0, 2)) }}
                    </div>
                    <span class="text-sm font-bold text-white tracking-tight">{{ $siteTitle }}</span>
                </a>
                @if($siteIntro)
                    <p class="text-xs text-[#AAAAAA] leading-relaxed mb-3">
                        {{ $siteIntro }}
                    </p>
                @else
                    <p class="text-xs text-[#AAAAAA] leading-relaxed mb-3">
                        {{ __('Peer-reviewed scholarly publishing portal for open access academic journals and research articles.') }}
                    </p>
                @endif
                <a href="{{ route('portal.about') }}" class="text-xs font-semibold text-[#7DB8E8] hover:text-white hover:underline">
                    {{ __('About this platform') }} &rarr;
                </a>
            </div>

            {{-- Column 2: Explore (+ Custom Footer Menu if configured) --}}
            <div>
                <h3 class="text-xs font-bold uppercase text-white mb-3 tracking-normal">
                    {{ __('Explore') }}
                </h3>
                <ul class="space-y-2 text-xs">
                    <li>
                        <a href="{{ route('portal.home') }}" class="text-[#CCCCCC] hover:text-white hover:underline">
                            {{ __('Portal Home') }}
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('portal.journals') }}" class="text-[#CCCCCC] hover:text-white hover:underline">
                            {{ __('All Journals') }}
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('portal.search') }}" class="text-[#CCCCCC] hover:text-white hover:underline">
                            {{ __('Search Articles & Journals') }}
                        </a>
                    </li>
                    @if($footerMenuItems->isNotEmpty())
                        @foreach($footerMenuItems as $item)
                            @if(!($item->is_divider ?? false))
                                <li>
                                    <a href="{{ $item->resolved_url }}" target="{{ $item->target ?? '_self' }}"
                                        class="text-[#CCCCCC] hover:text-white hover:underline">
                                        {{ __($item->label) }}
                                    </a>
                                </li>
                            @endif
                        @endforeach
                    @endif
                </ul>
            </div>

            {{-- Column 3: For Authors & Publishers --}}
            <div>
                <h3 class="text-xs font-bold uppercase text-white mb-3 tracking-normal">
                    {{ __('For Authors & Publishers') }}
                </h3>
                <ul class="space-y-2 text-xs">
                    <li>
                        <a href="{{ route('portal.journals') }}" class="text-[#CCCCCC] hover:text-white hover:underline">
                            {{ __('Browse Journals to Submit') }}
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('portal.search', ['category' => 'articles', 'sort' => 'newest']) }}" class="text-[#CCCCCC] hover:text-white hover:underline">
                            {{ __('Latest Published Research') }}
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('portal.about') }}" class="text-[#CCCCCC] hover:text-white hover:underline">
                            {{ __('Publishing Policies & About') }}
                        </a>
                    </li>
                    @guest
                        <li>
                            <a href="{{ route('login') }}" class="text-[#CCCCCC] hover:text-white hover:underline">
                                {{ __('Sign In') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('register') }}" class="text-[#CCCCCC] hover:text-white hover:underline">
                                {{ __('Register Account') }}
                            </a>
                        </li>
                    @else
                        <li>
                            <a href="{{ auth()->user()->hasRole('Super Admin') ? route('admin.site.index') : route('journal.select') }}"
                                class="text-[#CCCCCC] hover:text-white hover:underline">
                                {{ __('Editorial Dashboard') }}
                            </a>
                        </li>
                    @endguest
                </ul>
            </div>

            {{-- Column 4: Resources & Language --}}
            <div>
                <h3 class="text-xs font-bold uppercase text-white mb-3 tracking-normal">
                    {{ __('Resources') }}
                </h3>
                <ul class="space-y-2 text-xs">
                    <li>
                        <a href="{{ route('sitemap') }}" class="text-[#CCCCCC] hover:text-white hover:underline">
                            {{ __('XML Sitemap') }}
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('portal.search', ['category' => 'journals']) }}" class="text-[#CCCCCC] hover:text-white hover:underline">
                            {{ __('Journal Directory') }}
                        </a>
                    </li>
                    <li class="pt-1">
                        <span class="text-[#999999] block mb-1.5">{{ __('Language') }}:</span>
                        <div class="inline-flex items-center border border-[#444444] rounded-[3px] overflow-hidden text-[11px] font-bold">
                            <a href="{{ route('locale.switch', 'en') }}"
                                class="px-2.5 py-1 {{ !$isIndonesian ? 'bg-[#10147E] text-white' : 'bg-[#262626] text-[#CCCCCC] hover:text-white' }}">
                                EN
                            </a>
                            <a href="{{ route('locale.switch', 'id') }}"
                                class="px-2.5 py-1 {{ $isIndonesian ? 'bg-[#10147E] text-white' : 'bg-[#262626] text-[#CCCCCC] hover:text-white' }}">
                                ID
                            </a>
                        </div>
                    </li>
                </ul>
            </div>

        </div>
    </div>
    @endif

    {{-- BOTTOM BAR: COPYRIGHT --}}
    <div class="py-4 border-t {{ $footerBottomClasses }}">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row justify-between items-center gap-3 text-xs">
            <div>
                &copy; {{ date('Y') }}
                @if($siteTitle)
                    <strong class="text-[#CCCCCC]">{{ $siteTitle }}</strong>.
                @endif
                {{ __('All rights reserved.') }}
            </div>
            <div class="flex items-center gap-1.5">
                <span>{{ __('Powered by') }}</span>
                <a href="{{ config('app.url') }}" class="text-[#CCCCCC] hover:text-white hover:underline font-semibold">
                    {{ $siteTitle ?: 'IamJOS' }}
                </a>
            </div>
        </div>
    </div>
</footer>
