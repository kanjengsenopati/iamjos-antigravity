{{-- Master Public Layout for Journal Pages --}}
@props(['journal', 'settings' => [], 'title' => null, 'description' => null, 'canonical' => null, 'article' => false, 'hideSidebar' => false])

@php
    $settings = ($settings ?? null) ?: ($attributes->get('settings') ?? []);
    if (!is_array($settings)) {
        $settings = [];
    }
    $title = $title ?? $attributes->get('title');
    $description = $description ?? $attributes->get('description');
    $canonical = $canonical ?? $attributes->get('canonical');
    $article = (bool) ($article ?? $attributes->get('article', false));
    $hideSidebar = (bool) ($hideSidebar ?? $attributes->get('hideSidebar', false));

    $primaryColor = $settings['primary_color'] ?? '#10147E';
    $secondaryColor = $settings['secondary_color'] ?? '#005596';
    $linkColor = (strtoupper($primaryColor) === '#10147E') ? '#005596' : $primaryColor;
    $canonicalUrl = $canonical ?? url()->current();
    $sidebarBlocks = $sidebarBlocks ?? collect();

    $siteTitle = \App\Facades\Settings::site('site_title', 'IAMJOS');
    $siteIntro = \App\Facades\Settings::site('site_intro', 'Indonesian Academic Journal System');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Basic SEO Meta Tags --}}
    <title>{{ $title ?? $journal->name ?? $siteTitle }}</title>

    {{-- Favicon --}}
    @if($journal->favicon_path ?? false)
        <link rel="icon" href="{{ Storage::disk('public')->url($journal->favicon_path) }}">
    @elseif(function_exists('current_journal') && current_journal() && current_journal()->favicon_path)
        <link rel="icon" href="{{ Storage::disk('public')->url(current_journal()->favicon_path) }}">
    @else
        <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @endif
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
    <meta name="generator" content="Open Journal Systems 3.3.0.14" />

    {{-- Academic Metadata (Google Scholar / Highwire Press / DC) --}}
    @stack('meta_tags')

    {{-- Dublin Core & Open Graph Fallback (only on non-article pages to prevent duplicate tags) --}}
    @unless($article)
        <meta name="DC.Title" content="{{ $title ?? $journal->name }}">
        <meta name="DC.Publisher" content="{{ $journal->publisher ?? $journal->name }}">
        @if($journal->issn_online)
            <meta name="DC.Source.ISSN" content="{{ $journal->issn_online }}">
        @endif
        <meta property="og:type" content="website">
        <meta property="og:description" content="{{ $description ?? Str::limit(strip_tags($journal->description ?? ''), 200) }}">
    @endunless

    {{-- Secondary SEO Meta Tags --}}
    <meta name="description" content="{{ $description ?? ($journal->description ?? 'Open-access academic journal platform') }}">
    <meta name="keywords" content="{{ $journal->keywords ?? 'academic, journal, research, publication, open access' }}">
    @if($journal->block_search_indexing)
        <meta name="robots" content="noindex, nofollow">
    @else
        <meta name="robots" content="index, follow">
    @endif
    <link rel="canonical" href="{{ $canonicalUrl }}">

    {{-- Default Open Graph Tags --}}
    <meta property="og:locale" content="{{ str_replace('_', '-', app()->getLocale()) }}">
    <meta property="og:title" content="{{ $title ?? $journal->name }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:site_name" content="{{ $journal->name ?? $siteTitle }}">
    @if($journal->logo_path ?? false)
        <meta property="og:image" content="{{ Storage::disk('public')->url($journal->logo_path) }}">
    @else
        <meta property="og:image" content="{{ asset('assets/media/logos/logo.webp') }}">
        <meta property="og:image:width" content="512">
        <meta property="og:image:height" content="512">
    @endif

    {{-- Twitter Card Tags --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title ?? $journal->name }}">
    <meta name="twitter:description" content="{{ $description ?? Str::limit(strip_tags($journal->description ?? ''), 200) }}">
    @if($journal->logo_path ?? false)
        <meta name="twitter:image" content="{{ Storage::disk('public')->url($journal->logo_path) }}">
    @else
        <meta name="twitter:image" content="{{ asset('assets/media/logos/logo.webp') }}">
    @endif

    {{-- Custom Meta Tags (Distribution Settings) --}}
    @if($journal->custom_headers)
        {!! $journal->custom_headers !!}
    @endif
    @if($journal->custom_meta_tags)
        {!! $journal->custom_meta_tags !!}
    @endif

    {{-- Dynamic Public Theme & Fonts --}}
    @php
        $publicTheme = \App\Support\PublicThemeConfig::resolve();
        $hasJournalCustomPrimary = !empty($settings['primary_color']);
    @endphp
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="{{ $publicTheme['font_url'] }}" rel="stylesheet" />

    {{-- Font Awesome --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

    {{-- Alpine.js Plugins --}}
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/collapse@3.x.x/dist/cdn.min.js"></script>

    {{-- Alpine.js --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    {{-- Vite Assets --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Dynamic CSS Variables --}}
    <style>
        :root {
            --primary-color: {{ $primaryColor }};
            --secondary-color: {{ $secondaryColor }};
            --primary-50: {{ $primaryColor }}10;
            --primary-100: {{ $primaryColor }}20;
        }

        .tf-public {
            --tf-primary: {{ $primaryColor }};
            --tf-link: {{ $linkColor }};
            --tf-tint: {{ $primaryColor }}12;
        }

        [x-cloak] { display: none !important; }

        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: #f4f4f4; }
        ::-webkit-scrollbar-thumb { background: #cccccc; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #999999; }

        .text-gradient { color: var(--tf-primary); }

        .btn-primary {
            background-color: var(--tf-primary);
            color: #ffffff;
            border: 1px solid var(--tf-primary);
            border-radius: 3px;
            transition: filter 0.15s ease;
        }
        .btn-primary:hover { filter: brightness(0.88); }

        .card-hover { transition: border-color 0.15s ease, background-color 0.15s ease; }
        .card-hover:hover { border-color: var(--tf-link); }

        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .line-clamp-3 {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .prose-journal {
            --tw-prose-body: #333333;
            --tw-prose-headings: #222222;
            --tw-prose-links: var(--tf-link);
        }
    </style>

    @stack('styles')
</head>

<body class="tf-public antialiased bg-white text-[#222222] min-h-screen flex flex-col" style="{{ \App\Support\PublicThemeConfig::cssVariables($hasJournalCustomPrimary ? $primaryColor : null) }}" x-data="{ mobileMenuOpen: false }">

    {{-- 3-Layer Editorial Header + Journal Banner Band --}}
    <x-public.navbar
        :journal="$journal"
        :settings="$settings"
        :primary-menu="$primaryMenu ?? collect()"
        :is-custom-primary-menu="$isCustomPrimaryMenu ?? false"
        :user-menu="$userMenu ?? collect()"
        :title="$title"
    />

    {{-- Main Layout Container --}}
    <div class="flex-1">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="flex flex-col lg:flex-row gap-8 items-start">

                {{-- Main Content Column --}}
                <main class="w-full {{ !$hideSidebar ? 'lg:w-3/4' : '' }} min-w-0">
                    @if(session('success'))
                        <div class="mb-5 p-3.5 bg-[#EDF7F0] border border-[#B7DFC5] text-[#1D6B3B] rounded-[3px] text-sm">
                            {{ __(session('success')) }}
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="mb-5 p-3.5 bg-[#FDF2F2] border border-[#F5C2C2] text-[#9B1C1C] rounded-[3px] text-sm">
                            {{ __(session('error')) }}
                        </div>
                    @endif

                    {{ $slot }}
                </main>

                {{-- Right Sidebar Column --}}
                @unless($hideSidebar)
                    <aside class="w-full lg:w-1/4 shrink-0 space-y-5">
                        <x-public.sidebar :journal="$journal" :sidebar-blocks="$sidebarBlocks ?? collect()" />
                    </aside>
                @endunless

            </div>
        </div>
    </div>

    {{-- Editorial Charcoal Footer --}}
    <footer class="tf-footer bg-[#1E1E1E] text-[#CCCCCC] mt-16 border-t border-[#333333]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                {{-- Journal Info --}}
                <div class="md:col-span-2">
                    <div class="flex items-center space-x-3 mb-4">
                        @if($journal->logo_path)
                            <img src="{{ Storage::disk('public')->url($journal->logo_path) }}"
                                 alt="{{ $journal->name }}"
                                 class="h-11 w-auto brightness-0 invert opacity-85">
                        @else
                            <div class="w-11 h-11 rounded-[2px] flex items-center justify-center text-white font-bold text-sm shrink-0"
                                 style="background-color: {{ $primaryColor }};">
                                {{ strtoupper(substr($journal->abbreviation ?? $journal->name ?? 'J', 0, 2)) }}
                            </div>
                        @endif
                        <div>
                            <h3 class="text-base font-bold text-white">{{ $journal->abbreviation ?? $journal->name }}</h3>
                            <p class="text-xs text-[#AAAAAA]">{{ $journal->name }}</p>
                        </div>
                    </div>
                    <p class="text-sm text-[#AAAAAA] mb-4 max-w-md leading-relaxed">
                        {{ $settings['footer_description'] ?? ($journal->description ?? __('A peer-reviewed scholarly journal.')) }}
                    </p>
                    @if($journal->issn_online || $journal->issn_print)
                        <div class="flex flex-wrap gap-3 text-xs">
                            @if($journal->issn_online)
                                <span class="bg-[#2B2B2B] border border-[#3D3D3D] px-2.5 py-1 rounded-[2px] text-[#E5E5E5] tabular-nums">
                                    e-ISSN:
                                    @if($journal->url_issn_online)
                                        <a href="{{ $journal->url_issn_online }}" target="_blank" rel="noopener noreferrer" class="text-white hover:underline">{{ $journal->issn_online }}</a>
                                    @else
                                        {{ $journal->issn_online }}
                                    @endif
                                </span>
                            @endif
                            @if($journal->issn_print)
                                <span class="bg-[#2B2B2B] border border-[#3D3D3D] px-2.5 py-1 rounded-[2px] text-[#E5E5E5] tabular-nums">
                                    p-ISSN:
                                    @if($journal->url_issn_print)
                                        <a href="{{ $journal->url_issn_print }}" target="_blank" rel="noopener noreferrer" class="text-white hover:underline">{{ $journal->issn_print }}</a>
                                    @else
                                        {{ $journal->issn_print }}
                                    @endif
                                </span>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Quick Links --}}
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-tight text-white mb-4">{{ __('Journal') }}</h4>
                    <ul class="space-y-2 text-sm">
                        <li><a href="{{ route('journal.public.current', $journal->slug) }}" class="text-[#CCCCCC] hover:text-white hover:underline">{{ __('Current issue') }}</a></li>
                        <li><a href="{{ route('journal.public.archives', $journal->slug) }}" class="text-[#CCCCCC] hover:text-white hover:underline">{{ __('Archives') }}</a></li>
                        <li><a href="{{ route('journal.public.about', $journal->slug) }}" class="text-[#CCCCCC] hover:text-white hover:underline">{{ __('About') }}</a></li>
                        <li><a href="{{ route('journal.public.editorial-team', $journal->slug) }}" class="text-[#CCCCCC] hover:text-white hover:underline">{{ __('Editorial board') }}</a></li>
                    </ul>
                </div>

                {{-- For Authors --}}
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-tight text-white mb-4">{{ __('For authors') }}</h4>
                    <ul class="space-y-2 text-sm">
                        <li><a href="{{ route('journal.public.author-guidelines', $journal->slug) }}" class="text-[#CCCCCC] hover:text-white hover:underline">{{ __('Instructions for authors') }}</a></li>
                        <li><a href="{{ route('journal.submissions.create', $journal->slug) }}" class="text-[#CCCCCC] hover:text-white hover:underline">{{ __('Submit an article') }}</a></li>
                        <li>
                            <a href="{{ route('journal.login', $journal->slug) }}" class="text-[#CCCCCC] hover:text-white hover:underline">{{ __('Login') }}</a>
                            <span class="text-[#666666] mx-1">/</span>
                            <a href="{{ route('journal.register', $journal->slug) }}" class="text-[#CCCCCC] hover:text-white hover:underline">{{ __('Register') }}</a>
                        </li>
                    </ul>

                    @if(!empty($settings['social_facebook']) || !empty($settings['social_twitter']) || !empty($settings['social_linkedin']))
                        <div class="flex space-x-2.5 mt-5">
                            @if(!empty($settings['social_facebook']))
                                <a href="{{ $settings['social_facebook'] }}" target="_blank" rel="noopener noreferrer"
                                   class="w-8 h-8 rounded-[3px] bg-[#2B2B2B] border border-[#3D3D3D] flex items-center justify-center text-[#CCCCCC] hover:bg-white hover:text-[#222222] transition-colors">
                                    <i class="fa-brands fa-facebook-f text-xs"></i>
                                </a>
                            @endif
                            @if(!empty($settings['social_twitter']))
                                <a href="{{ $settings['social_twitter'] }}" target="_blank" rel="noopener noreferrer"
                                   class="w-8 h-8 rounded-[3px] bg-[#2B2B2B] border border-[#3D3D3D] flex items-center justify-center text-[#CCCCCC] hover:bg-white hover:text-[#222222] transition-colors">
                                    <i class="fa-brands fa-x-twitter text-xs"></i>
                                </a>
                            @endif
                            @if(!empty($settings['social_linkedin']))
                                <a href="{{ $settings['social_linkedin'] }}" target="_blank" rel="noopener noreferrer"
                                   class="w-8 h-8 rounded-[3px] bg-[#2B2B2B] border border-[#3D3D3D] flex items-center justify-center text-[#CCCCCC] hover:bg-white hover:text-[#222222] transition-colors">
                                    <i class="fa-brands fa-linkedin-in text-xs"></i>
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            {{-- Custom Page Footer --}}
            @if(!empty($journal->page_footer))
                <div class="border-t border-[#333333] mt-8 pt-8">
                    <div class="prose prose-sm prose-invert max-w-none text-[#AAAAAA]">
                        {!! clean($journal->page_footer) !!}
                    </div>
                </div>
            @endif

            {{-- Bottom Bar --}}
            <div class="border-t border-[#333333] mt-8 pt-6 flex flex-col md:flex-row items-center justify-between gap-3 text-xs text-[#AAAAAA]">
                <p>
                    &copy; {{ date('Y') }} {{ $journal->name ?? $siteTitle }}.
                    @if($journal->publisher)
                        {{ __('Published by') }} {{ $journal->publisher }}.
                    @endif
                </p>
                <div class="flex items-center space-x-4">
                    <a href="{{ route('portal.home') }}" class="text-[#CCCCCC] hover:text-white hover:underline">
                        &larr; {{ __('Back to Portal') }}
                    </a>
                    <span class="text-[#555555]">|</span>
                    <span>{{ __('Powered by') }} <strong class="text-white">{{ $siteTitle }}</strong></span>
                </div>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>

</html>
