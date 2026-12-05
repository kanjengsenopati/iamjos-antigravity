{{-- Master Public Layout Component for Journal Pages (OJS 3.3 Parity) --}}
@props(['journal', 'settings' => [], 'title' => null, 'description' => null, 'article' => false])

@php
$primaryColor = $settings['primary_color'] ?? '#10147E';
$secondaryColor = $settings['secondary_color'] ?? '#005596';
$linkColor = (strtoupper($primaryColor) === '#10147E') ? '#005596' : $primaryColor;

// OJS 3.3 Header Logic:
// If homepage_image exists AND show_homepage_image_in_header is TRUE -> show as header background
// Otherwise -> show standard branding header
$showImageInHeader = $journal->homepage_image_path && $journal->show_homepage_image_in_header;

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

<!-- Favicon -->
@if(function_exists('current_journal') && current_journal() && current_journal()->favicon_path)
    <link rel="icon" href="{{ Storage::disk('public')->url(current_journal()->favicon_path) }}">
@else
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
@endif
<link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
<meta name="generator" content="Open Journal Systems 3.3.0.14" />

{{-- ============================================ --}}
{{-- ACADEMIC METADATA (GS / OJS COMPLIANCE)      --}}
{{-- ============================================ --}}
@stack('meta_tags')

{{-- Dublin Core Metadata (Fallback — only on non-article pages that don't push to meta_tags stack) --}}
@unless($attributes->has('article'))
<meta name="DC.Title" content="{{ $title ?? $journal->name }}">
<meta name="DC.Publisher" content="{{ $journal->publisher ?? $journal->name }}">
@if($journal->issn_online)
<meta name="DC.Source.ISSN" content="{{ $journal->issn_online }}">
@endif
@endunless

{{-- Secondary SEO Meta Tags --}}
<meta name="description" content="{{ $description ?? ($journal->description ?? 'Open-access academic journal platform') }}">
<meta name="keywords" content="{{ $journal->keywords ?? 'academic, journal, research, publication, open access' }}">
@if($journal->block_search_indexing)
<meta name="robots" content="noindex, nofollow">
@else
<meta name="robots" content="index, follow">
@endif
<link rel="canonical" href="{{ url()->current() }}">

    {{-- Default Open Graph Tags --}}
    <meta property="og:locale" content="{{ str_replace('_', '-', app()->getLocale()) }}">
    <meta property="og:type" content="{{ $article ? 'article' : 'website' }}">
    <meta property="og:title" content="{{ $title ?? $journal->name }}">
    <meta property="og:description" content="{{ $description ?? Str::limit($journal->description ?? '', 200) }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:site_name" content="{{ $journal->name ?? 'IAMJOS' }}">
    @if($journal->logo_path ?? false)
        <meta property="og:image" content="{{ Storage::disk('public')->url($journal->logo_path) }}">
    @endif

    {{-- Twitter Card Tags --}}
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $title ?? $journal->name }}">
    <meta name="twitter:description" content="{{ $description ?? Str::limit($journal->description ?? '', 200) }}">

    {{-- Custom Meta Tags (Distribution Settings) --}}
    @if($journal->custom_headers)
        {!! $journal->custom_headers !!}
    @endif

    @if($journal->custom_meta_tags)
        {!! $journal->custom_meta_tags !!}
    @endif

    {{-- Fonts (Taylor & Francis Editorial Crisp: Open Sans + Merriweather) --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=open-sans:400,500,600,700&family=merriweather:400,700&display=swap" rel="stylesheet" />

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

        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: #f4f4f4; }
        ::-webkit-scrollbar-thumb { background: #cccccc; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #999999; }

        /* Crisp solid academic accent text */
        .text-gradient {
            color: var(--tf-primary);
        }

        /* Crisp flat editorial button styles */
        .btn-primary {
            background-color: var(--tf-primary);
            color: #ffffff;
            border: 1px solid var(--tf-primary);
            border-radius: 3px;
            transition: filter 0.15s ease;
        }
        .btn-primary:hover {
            filter: brightness(0.88);
        }

        /* Flat hairline card hover */
        .card-hover {
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }
        .card-hover:hover {
            border-color: var(--tf-link);
        }

        /* Line clamp utilities */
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

        /* Custom prose styling */
        .prose-journal {
            --tw-prose-body: #333333;
            --tw-prose-headings: #222222;
            --tw-prose-links: var(--tf-link);
        }
    </style>

    @stack('styles')
</head>

<body class="tf-public antialiased bg-white text-[#333333]" x-data="{ mobileMenuOpen: false }">

    {{-- Top Utility Bar (T&F Academic Portal Strip) --}}
    <div class="bg-[#222222] text-[#E5E5E5] text-xs border-b border-[#333333]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-9 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('portal.home') }}" class="font-bold tracking-tight text-white hover:underline shrink-0">
                    {{ $siteTitle }}
                </a>
                <span class="text-[#666666] hidden sm:inline">|</span>
                <span class="text-[#CCCCCC] truncate hidden sm:inline">{{ $siteIntro }}</span>
            </div>
            <div class="flex items-center gap-4 shrink-0">
                <a href="{{ route('portal.home') }}" class="text-[#E5E5E5] hover:text-white hover:underline hidden sm:inline">
                    {{ __('All Journals') }}
                </a>
                @guest
                    <a href="{{ route('login') }}" class="text-[#E5E5E5] hover:text-white hover:underline">{{ __('Log in') }}</a>
                    <a href="{{ route('register') }}" class="text-[#E5E5E5] hover:text-white hover:underline">{{ __('Register') }}</a>
                @else
                    <a href="{{ route('journal.submissions.index', $journal->slug) }}" class="text-[#E5E5E5] hover:text-white hover:underline">
                        {{ __('Dashboard') }}
                    </a>
                @endguest
            </div>
        </div>
    </div>

    @if($showImageInHeader)
        {{-- CASE 1: Homepage Image as Header Background --}}
        <header class="relative min-h-[200px] md:min-h-[240px] flex items-center border-b border-[#DCDCDC]"
                style="background-image: url('{{ Storage::disk('public')->url($journal->homepage_image_path) }}'); background-size: cover; background-position: center;">
            {{-- Dark Overlay for readability --}}
            <div class="absolute inset-0 bg-[#141926]/80"></div>
            
            {{-- Header Content --}}
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-7 w-full">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="flex items-start sm:items-center gap-5 min-w-0">
                        {{-- Logo --}}
                        @if($journal->logo_path)
                            <img src="{{ Storage::disk('public')->url($journal->logo_path) }}" 
                                 alt="{{ $journal->name }}" 
                                 class="h-16 md:h-20 w-auto shrink-0 rounded-[2px] bg-white/95 p-1">
                        @else
                            <div class="w-16 h-20 md:w-20 md:h-24 shrink-0 rounded-[2px] border border-white/25 flex items-center justify-center text-white text-2xl font-bold"
                                 style="background-color: {{ $primaryColor }};">
                                {{ strtoupper(substr($journal->abbreviation ?? $journal->name ?? 'J', 0, 2)) }}
                            </div>
                        @endif
                        
                        {{-- Journal Title & Description --}}
                        <div class="text-white min-w-0">
                            <h1 class="text-2xl md:text-[30px] font-bold leading-tight tracking-[-0.02em]">
                                {{ $journal->name ?? 'Academic Journal' }}
                            </h1>
                            @if($journal->description)
                                <p class="text-sm text-white/85 mt-1.5 max-w-2xl leading-relaxed">
                                    {{ Str::limit(strip_tags($journal->description), 160) }}
                                </p>
                            @endif
                            {{-- ISSN Metadata --}}
                            @if($journal->issn_online || $journal->issn_print)
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 mt-3 text-xs text-white/90">
                                    @if($journal->issn_online)
                                        <span><strong>e-ISSN:</strong> {{ $journal->issn_online }}</span>
                                    @endif
                                    @if($journal->issn_print)
                                        <span><strong>p-ISSN:</strong> {{ $journal->issn_print }}</span>
                                    @endif
                                    <span class="tf-badge-oa">Open Access</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Primary Editorial CTA Cluster --}}
                    <div class="flex flex-wrap md:flex-col gap-2 shrink-0">
                        <a href="{{ route('journal.submissions.create', $journal->slug) }}" class="tf-btn-primary text-center">
                            {{ __('Submit an article') }}
                        </a>
                        <a href="{{ route('journal.public.author-guidelines', $journal->slug) }}" class="tf-btn-outline text-center">
                            {{ __('Instructions for authors') }}
                        </a>
                    </div>
                </div>
            </div>
        </header>
    @else
        {{-- CASE 2: Standard Branding Header (T&F Crisp #F4F4F4 Band) --}}
        <header class="bg-[#F4F4F4] border-b border-[#DCDCDC]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
                    <div class="flex items-start sm:items-center gap-4 min-w-0">
                        {{-- Logo --}}
                        @if($journal->logo_path)
                            <img src="{{ Storage::disk('public')->url($journal->logo_path) }}" 
                                 alt="{{ $journal->name }}" 
                                 class="h-16 md:h-20 w-auto shrink-0 rounded-[2px] border border-[#DCDCDC] bg-white p-1">
                        @else
                            <div class="w-16 h-20 shrink-0 rounded-[2px] border border-[#CCCCCC] flex items-center justify-center text-white text-xl font-bold"
                                 style="background-color: {{ $primaryColor }};">
                                {{ strtoupper(substr($journal->abbreviation ?? $journal->name ?? 'J', 0, 2)) }}
                            </div>
                        @endif
                        
                        {{-- Journal Title & Description --}}
                        <div class="min-w-0">
                            <h1 class="text-2xl md:text-[28px] font-bold text-[#222222] leading-tight tracking-[-0.02em]">
                                {{ $journal->name ?? 'Academic Journal' }}
                            </h1>
                            @if($journal->description)
                                <p class="text-sm text-[#555555] mt-1 max-w-2xl leading-relaxed">
                                    {{ Str::limit(strip_tags($journal->description), 160) }}
                                </p>
                            @endif
                            @if($journal->issn_online || $journal->issn_print)
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 mt-2.5 text-xs text-[#555555]">
                                    @if($journal->issn_online)
                                        <span><strong class="text-[#333333]">e-ISSN:</strong> {{ $journal->issn_online }}</span>
                                    @endif
                                    @if($journal->issn_print)
                                        <span><strong class="text-[#333333]">p-ISSN:</strong> {{ $journal->issn_print }}</span>
                                    @endif
                                    <span class="tf-badge-oa">Open Access</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Primary Editorial CTA Cluster --}}
                    <div class="flex flex-wrap md:flex-col gap-2 shrink-0">
                        <a href="{{ route('journal.submissions.create', $journal->slug) }}" class="tf-btn-primary text-center">
                            {{ __('Submit an article') }}
                        </a>
                        <a href="{{ route('journal.public.author-guidelines', $journal->slug) }}" class="tf-btn-outline text-center">
                            {{ __('Instructions for authors') }}
                        </a>
                    </div>
                </div>
            </div>
        </header>
    @endif

    {{-- Dynamic Navigation Bar --}}
    <x-public.navbar :journal="$journal" :primary-menu="$primaryMenu ?? collect()" :user-menu="$userMenu ?? collect()" />

    {{-- MAIN LAYOUT CONTAINER --}}
    <div class="min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            {{-- FLEX WRAPPER: Column on Mobile, Row on Desktop --}}
            <div class="flex flex-col lg:flex-row gap-8 items-start">

                {{-- LEFT COLUMN: Main Content --}}
                <main class="w-full lg:w-3/4 min-w-0">
                    {{-- Flash Messages --}}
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

                    {{-- Page Content --}}
                    {{ $slot }}
                </main>

                {{-- RIGHT COLUMN: Sidebar (Always rendered with T&F Journal Menu + Dynamic Blocks) --}}
                <aside class="w-full lg:w-1/4 flex-shrink-0 space-y-5">
                    <x-public.sidebar :journal="$journal" />
                </aside>

            </div>
        </div>
    </div>

    {{-- Footer (Taylor & Francis Editorial Charcoal) --}}
    <footer class="bg-[#1E1E1E] text-[#CCCCCC] mt-16 border-t border-[#333333]">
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
                            <div class="w-11 h-11 rounded-[2px] flex items-center justify-center text-white font-bold text-sm"
                                 style="background-color: {{ $primaryColor }};">
                                {{ strtoupper(substr($journal->abbreviation ?? 'J', 0, 2)) }}
                            </div>
                        @endif
                        <div>
                            <h3 class="text-base font-bold text-white">{{ $journal->abbreviation ?? $journal->name }}</h3>
                            <p class="text-xs text-[#AAAAAA]">{{ $journal->name }}</p>
                        </div>
                    </div>
                    <p class="text-sm text-[#AAAAAA] mb-4 max-w-md leading-relaxed">
                        {{ $settings['footer_description'] ?? ($journal->description ?? 'A peer-reviewed scholarly journal.') }}
                    </p>
                    @if($journal->issn_online || $journal->issn_print)
                        <div class="flex flex-wrap gap-3 text-xs">
                            @if($journal->issn_online)
                                <span class="bg-[#2B2B2B] border border-[#3D3D3D] px-2.5 py-1 rounded-[2px] text-[#E5E5E5]">
                                    e-ISSN: {{ $journal->issn_online }}
                                </span>
                            @endif
                            @if($journal->issn_print)
                                <span class="bg-[#2B2B2B] border border-[#3D3D3D] px-2.5 py-1 rounded-[2px] text-[#E5E5E5]">
                                    p-ISSN: {{ $journal->issn_print }}
                                </span>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Quick Links --}}
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-tight text-white mb-4">Journal</h4>
                    <ul class="space-y-2 text-sm">
                        <li><a href="{{ route('journal.public.current', $journal->slug) }}" class="text-[#CCCCCC] hover:text-white hover:underline">Current Issue</a></li>
                        <li><a href="{{ route('journal.public.archives', $journal->slug) }}" class="text-[#CCCCCC] hover:text-white hover:underline">Archives</a></li>
                        <li><a href="{{ route('journal.public.about', $journal->slug) }}" class="text-[#CCCCCC] hover:text-white hover:underline">About</a></li>
                        <li><a href="{{ route('journal.public.editorial-team', $journal->slug) }}" class="text-[#CCCCCC] hover:text-white hover:underline">Editorial Board</a></li>
                    </ul>
                </div>

                {{-- For Authors --}}
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-tight text-white mb-4">For Authors</h4>
                    <ul class="space-y-2 text-sm">
                        <li><a href="{{ route('journal.public.author-guidelines', $journal->slug) }}" class="text-[#CCCCCC] hover:text-white hover:underline">Author Guidelines</a></li>
                        <li><a href="{{ route('journal.submissions.create', $journal->slug) }}" class="text-[#CCCCCC] hover:text-white hover:underline">Submit Manuscript</a></li>
                        <li><a href="{{ route('login') }}" class="text-[#CCCCCC] hover:text-white hover:underline">Login / Register</a></li>
                    </ul>

                    {{-- Social Links --}}
                    @if(!empty($settings['social_facebook']) || !empty($settings['social_twitter']) || !empty($settings['social_linkedin']))
                        <div class="flex space-x-2.5 mt-5">
                            @if(!empty($settings['social_facebook']))
                                <a href="{{ $settings['social_facebook'] }}" target="_blank" 
                                   class="w-8 h-8 rounded-[3px] bg-[#2B2B2B] border border-[#3D3D3D] flex items-center justify-center text-[#CCCCCC] hover:bg-white hover:text-[#222222] transition-colors">
                                    <i class="fa-brands fa-facebook-f text-xs"></i>
                                </a>
                            @endif
                            @if(!empty($settings['social_twitter']))
                                <a href="{{ $settings['social_twitter'] }}" target="_blank"
                                   class="w-8 h-8 rounded-[3px] bg-[#2B2B2B] border border-[#3D3D3D] flex items-center justify-center text-[#CCCCCC] hover:bg-white hover:text-[#222222] transition-colors">
                                    <i class="fa-brands fa-x-twitter text-xs"></i>
                                </a>
                            @endif
                            @if(!empty($settings['social_linkedin']))
                                <a href="{{ $settings['social_linkedin'] }}" target="_blank"
                                   class="w-8 h-8 rounded-[3px] bg-[#2B2B2B] border border-[#3D3D3D] flex items-center justify-center text-[#CCCCCC] hover:bg-white hover:text-[#222222] transition-colors">
                                    <i class="fa-brands fa-linkedin-in text-xs"></i>
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            {{-- Custom Page Footer (from admin settings) --}}
            @if($journal->page_footer)
                <div class="border-t border-[#333333] mt-8 pt-8">
                    <div class="prose prose-sm prose-invert max-w-none text-[#AAAAAA]">
                        {!! clean($journal->page_footer) !!}
                    </div>
                </div>
            @endif

            {{-- Bottom Bar --}}
            <div class="border-t border-[#333333] mt-8 pt-6 flex flex-col md:flex-row items-center justify-between text-xs text-[#999999]">
                <p>
                    © {{ date('Y') }} {{ $journal->name ?? 'IAMJOS' }}. 
                    @if($journal->publisher)
                        Published by {{ $journal->publisher }}.
                    @endif
                </p>
                <div class="mt-3 md:mt-0 flex items-center space-x-4">
                    <a href="{{ route('portal.home') }}" class="text-[#CCCCCC] hover:text-white hover:underline">
                        <i class="fa-solid fa-arrow-left mr-1"></i> Back to Portal
                    </a>
                    <span class="text-[#555555]">|</span>
                    <span>Powered by <strong class="text-[#CCCCCC]">{{ $siteTitle }}</strong></span>
                </div>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>

</html>
