<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- SEO Meta Tags --}}
    @php
        use App\Facades\Settings;
        $siteTitle = Settings::site('site_title', config('app.name'));
        $siteIntro = Settings::site('site_intro', '');
        $siteDesc  = Settings::site('site_description', $siteIntro);
    @endphp
    <title>{{ $siteTitle }}{{ $siteIntro ? ' - ' . $siteIntro : '' }}</title>
    <meta name="description" content="{{ $siteDesc }}">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ route('portal.home') }}">

    {{-- Favicon --}}
    <link rel="icon" type="image/webp" href="{{ asset('assets/media/logos/logo.webp') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/media/logos/logo.webp') }}">

    {{-- Open Graph --}}
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $siteTitle }}">
    <meta property="og:description" content="{{ $siteDesc }}">
    <meta property="og:url" content="{{ route('portal.home') }}">
    <meta property="og:site_name" content="{{ $siteTitle }}">
    <meta property="og:image" content="{{ asset('assets/media/logos/logo.webp') }}">
    <meta property="og:image:width" content="512">
    <meta property="og:image:height" content="512">

    {{-- Twitter Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $siteTitle }}">
    <meta name="twitter:description" content="{{ $siteDesc }}">
    <meta name="twitter:image" content="{{ asset('assets/media/logos/logo.webp') }}">

    {{-- Dynamic Public Theme & Fonts --}}
    @php
        $publicTheme = \App\Support\PublicThemeConfig::resolve();
    @endphp
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="{{ $publicTheme['font_url'] }}" rel="stylesheet">

    {{-- Font Awesome --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    {{-- Alpine.js Plugins --}}
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/intersect@3.x.x/dist/cdn.min.js"></script>
    
    {{-- Alpine.js --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    {{-- Vite --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    <style>
        [x-cloak] { display: none !important; }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        /* Line clamp utilities */
        .line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .line-clamp-3 { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
    </style>

    @stack('styles')
</head>

<body class="tf-public antialiased bg-white text-[#333333]" style="{{ \App\Support\PublicThemeConfig::cssVariables() }}">
    {{-- ============================================ --}}
    {{-- DYNAMIC NAVIGATION BAR & BREADCRUMB --}}
    {{-- ============================================ --}}
    <x-site.navbar
        :primaryMenu="$primaryMenu ?? null"
        :isCustomPrimaryMenu="$isCustomPrimaryMenu ?? false"
        :userMenu="$userMenu ?? null"
        :settings="$settings ?? []" />

    {{-- ============================================ --}}
    {{-- DYNAMIC CONTENT BLOCKS --}}
    {{-- Render active blocks in sort_order --}}
    {{-- ============================================ --}}
    <main>
        @php
            $heroBlock = $blocks->firstWhere('key', 'hero_search');
            $heroRendersStats = $heroBlock && (bool) ($heroBlock->config['show_hero_stats'] ?? true);
        @endphp
        @foreach($blocks as $block)
            @if($block->key === 'stats_counter' && $heroRendersStats)
                @continue
            @endif
            @php
                $componentName = 'site.blocks.' . str_replace('_', '-', $block->key);
                $currentBlockData = $blockData[$block->key] ?? [];
            @endphp

            @if(View::exists("components.{$componentName}"))
                <x-dynamic-component :component="$componentName" :block="$block" :data="$currentBlockData" />
            @else
                {{-- Fallback for missing components (dev mode) --}}
                @if(config('app.debug'))
                    <div class="bg-yellow-50 border border-yellow-200 p-4 text-center text-yellow-700">
                        <i class="fa-solid fa-exclamation-triangle mr-2"></i>
                        Missing component: {{ $componentName }}
                    </div>
                @endif
            @endif
        @endforeach
    </main>

    {{-- ============================================ --}}
    {{-- DYNAMIC FOOTER --}}
    {{-- ============================================ --}}
    <x-site.footer :footerMenu="$footerMenu ?? null" :settings="$settings ?? []" />
    @livewireScripts
    @stack('scripts')
</body>

</html>
