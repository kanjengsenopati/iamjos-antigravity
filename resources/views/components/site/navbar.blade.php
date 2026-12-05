{{--
    Dynamic Portal Navigation Component (Editorial Crisp 2-Layer Portal Header: Main Top Bar + Deep Navy Breadcrumb Bar)
--}}
@props([
    'primaryMenu' => null,
    'isCustomPrimaryMenu' => false,
    'userMenu' => null,
    'settings' => [],
    'journal' => null,
    'pageTitle' => null,
    'showBreadcrumb' => true,
])

@php
    use App\Facades\Settings;
    use Illuminate\Support\Facades\Cache;
    use Illuminate\Support\Facades\Storage;

    $settings = is_array($settings) ? $settings : [];
    $journal = $journal ?? null;

    $primaryMenuItems = $primaryMenu ?? collect();
    $userMenuItems = $userMenu ?? collect();
    $hasCustomPrimaryMenu = (bool) ($isCustomPrimaryMenu && $primaryMenuItems->isNotEmpty());

    $navSiteTitle = Settings::site('site_title', config('app.name'));
    $navSiteLogo = $settings['site_logo'] ?? Settings::site('site_logo');
    $activeLocale = $currentLocale ?? session('app_locale', app()->getLocale());
    $isIndonesian = in_array($activeLocale, ['id', 'id_ID'], true);

    try {
        $navJournals = Cache::remember('portal_navbar_featured_journals', 300, function () {
            return \App\Models\Journal::where('enabled', true)
                ->where('visible', true)
                ->orderBy('name')
                ->limit(5)
                ->get(['id', 'name', 'slug', 'abbreviation']);
        });
    } catch (\Throwable $e) {
        $navJournals = collect();
    }

    $loginUrl = $journal ? route('journal.login', $journal->slug) : route('login');
    $registerUrl = $journal ? route('journal.register', $journal->slug) : route('register');
    $submitUrl = $journal ? route('journal.submissions.create', $journal->slug) : route('portal.journals');
    $resolvedPageTitle = trim((string) ($pageTitle ?? ''));

    $publicTheme = \App\Support\PublicThemeConfig::resolve();
    $headerTheme = $publicTheme['header_theme'];
    $showBreadcrumbBar = $showBreadcrumb && $publicTheme['show_header_breadcrumb'];
    $showLanguageSwitcher = $publicTheme['show_header_language'];
    $headerThemeClasses = match ($headerTheme) {
        'navy'   => 'bg-[#12355b] text-white border-[#0f2d4d]',
        'dark'   => 'bg-[#1E1E1E] text-white border-[#333333]',
        'accent' => 'text-white border-black/15',
        default  => 'bg-white text-[#222222] border-[#DCDCDC]',
    };
    $headerInlineStyle = $headerTheme === 'accent' ? 'background-color: var(--tf-primary, #12355b);' : '';
@endphp

<div x-data="{ mobileMenuOpen: false }">
    {{-- LAYER 1: MAIN TOP BAR (Dynamic Header Theme Style) --}}
    <header data-header-theme="{{ $headerTheme }}" class="tf-portal-header border-b sticky top-0 z-50 transition-colors {{ $headerThemeClasses }}" @if($headerInlineStyle) style="{{ $headerInlineStyle }}" @endif>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">

            {{-- Left: Brand Logo + Primary Navigation --}}
            <div class="flex items-center gap-6 min-w-0">
                <a href="{{ route('portal.home') }}" class="flex items-center gap-2.5 shrink-0">
                    @if (!empty($navSiteLogo))
                        <img src="{{ Storage::disk('public')->url($navSiteLogo) }}" class="h-8 w-auto object-contain" alt="{{ $navSiteTitle }}">
                    @elseif($navSiteTitle)
                        <div class="w-8 h-8 text-white rounded-[3px] flex items-center justify-center font-bold text-sm" style="background-color: var(--tf-primary, #10147E);">
                            {{ strtoupper(substr($navSiteTitle, 0, 2)) }}
                        </div>
                    @else
                        <div class="w-8 h-8 text-white rounded-[3px] flex items-center justify-center" style="background-color: var(--tf-primary, #10147E);">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        </div>
                    @endif
                    @if($navSiteTitle)
                        <span class="hidden sm:block font-bold text-[#222222] tracking-tight text-[15px] truncate max-w-[200px]">
                            {{ $navSiteTitle }}
                        </span>
                    @endif
                </a>

                {{-- Desktop Navigation --}}
                <nav class="hidden md:flex items-center gap-5" aria-label="{{ __('Portal navigation') }}">
                    @if ($hasCustomPrimaryMenu)
                        @foreach ($primaryMenuItems as $item)
                            @if ($item->is_divider ?? false)
                                <div class="w-px h-4 bg-[#DCDCDC] mx-0.5" aria-hidden="true"></div>
                            @elseif (isset($item->children) && $item->children->isNotEmpty())
                                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                                    <button type="button" @click="open = !open"
                                        class="tf-nav-tab inline-flex items-center gap-1.5 text-[13px] font-semibold text-[#222222] hover:text-[#005596] py-2 focus:outline-none">
                                        @if (!empty($item->icon))
                                            <i class="{{ $item->icon }} text-xs text-[#555555]"></i>
                                        @endif
                                        <span>{{ __($item->label) }}</span>
                                        <svg class="w-3 h-3 text-[#555555] transition-transform duration-150" :class="open && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>

                                    <div x-show="open" x-cloak x-transition
                                        class="absolute left-0 mt-0.5 w-60 bg-white border border-[#DCDCDC] rounded-[3px] shadow-md py-1 z-50">
                                        @foreach ($item->children as $child)
                                            @if ($child->is_divider ?? false)
                                                <hr class="my-1 border-[#E5E5E5]">
                                            @else
                                                <a href="{{ $child->resolved_url }}" target="{{ $child->target ?? '_self' }}"
                                                    class="flex items-center gap-2 px-3.5 py-2 text-[13px] text-[#222222] hover:bg-[#F4F6F9] hover:text-[#005596]">
                                                    @if (!empty($child->icon))
                                                        <i class="{{ $child->icon }} text-xs text-[#555555] w-4 text-center"></i>
                                                    @endif
                                                    <span>{{ __($child->label) }}</span>
                                                </a>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <a href="{{ $item->resolved_url }}" target="{{ $item->target ?? '_self' }}"
                                    class="tf-nav-tab inline-flex items-center gap-1.5 text-[13px] font-semibold {{ request()->url() === $item->resolved_url ? 'is-active text-[#10147E]' : 'text-[#222222] hover:text-[#005596]' }}">
                                    @if (!empty($item->icon))
                                        <i class="{{ $item->icon }} text-xs opacity-75"></i>
                                    @endif
                                    <span>{{ __($item->label) }}</span>
                                </a>
                            @endif
                        @endforeach
                    @else
                        {{-- Default Portal Dropdown: Journals --}}
                        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                            <button type="button" @click="open = !open"
                                class="tf-nav-tab inline-flex items-center gap-1 text-[13px] font-semibold text-[#222222] hover:text-[#005596] focus:outline-none {{ request()->routeIs('portal.journals') ? 'is-active' : '' }}">
                                <span>{{ __('Journals') }}</span>
                                <svg class="w-3 h-3 text-[#555555] transition-transform duration-150" :class="open && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div x-show="open" x-cloak x-transition
                                class="absolute left-0 mt-0.5 w-72 bg-white border border-[#DCDCDC] rounded-[3px] shadow-md py-1.5 z-50">
                                <a href="{{ route('portal.journals') }}"
                                    class="block px-3.5 py-2 text-[13px] font-semibold text-[#10147E] hover:bg-[#F4F6F9]">
                                    {{ __('All Journals') }}
                                </a>
                                <a href="{{ route('portal.home') }}"
                                    class="block px-3.5 py-2 text-[13px] text-[#222222] hover:bg-[#F4F6F9] hover:text-[#005596]">
                                    {{ __('Portal Home') }}
                                </a>
                                @if ($navJournals->isNotEmpty())
                                    <hr class="my-1 border-[#E5E5E5]">
                                    <div class="px-3.5 py-1 text-[11px] font-bold uppercase text-[#555555]">
                                        {{ __('Active Journals') }}
                                    </div>
                                    @foreach ($navJournals as $navJournal)
                                        <a href="{{ route('journal.public.home', $navJournal->slug) }}"
                                            class="block px-3.5 py-1.5 text-[13px] text-[#222222] hover:bg-[#F4F6F9] hover:text-[#005596] truncate"
                                            title="{{ $navJournal->name }}">
                                            {{ $navJournal->name }}
                                        </a>
                                    @endforeach
                                    <hr class="my-1 border-[#E5E5E5]">
                                @endif
                                <a href="{{ route('portal.journals') }}"
                                    class="block px-3.5 py-2 text-[12px] font-semibold text-[#005596] hover:bg-[#F4F6F9] hover:underline">
                                    {{ __('Browse full directory') }} &rarr;
                                </a>
                            </div>
                        </div>

                        {{-- Default Portal Dropdown: Search --}}
                        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                            <button type="button" @click="open = !open"
                                class="tf-nav-tab inline-flex items-center gap-1 text-[13px] font-semibold text-[#222222] hover:text-[#005596] focus:outline-none {{ request()->routeIs('portal.search') ? 'is-active' : '' }}">
                                <span>{{ __('Search') }}</span>
                                <svg class="w-3 h-3 text-[#555555] transition-transform duration-150" :class="open && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div x-show="open" x-cloak x-transition
                                class="absolute left-0 mt-0.5 w-64 bg-white border border-[#DCDCDC] rounded-[3px] shadow-md py-1.5 z-50">
                                <a href="{{ route('portal.search') }}"
                                    class="block px-3.5 py-2 text-[13px] text-[#222222] hover:bg-[#F4F6F9] hover:text-[#005596]">
                                    {{ __('Search All Journals & Articles') }}
                                </a>
                                <a href="{{ route('portal.search', ['category' => 'articles', 'sort' => 'newest']) }}"
                                    class="block px-3.5 py-2 text-[13px] text-[#222222] hover:bg-[#F4F6F9] hover:text-[#005596]">
                                    {{ __('Latest Published Articles') }}
                                </a>
                                @if ($journal)
                                    <hr class="my-1 border-[#E5E5E5]">
                                    <a href="{{ route('journal.public.search', $journal->slug) }}"
                                        class="block px-3.5 py-2 text-[13px] text-[#222222] hover:bg-[#F4F6F9] hover:text-[#005596]">
                                        {{ __('Search This Journal') }}
                                    </a>
                                    <a href="{{ route('journal.public.archives', $journal->slug) }}"
                                        class="block px-3.5 py-2 text-[13px] text-[#222222] hover:bg-[#F4F6F9] hover:text-[#005596]">
                                        {{ __('Browse Archives') }}
                                    </a>
                                @endif
                            </div>
                        </div>

                        {{-- Default Portal Dropdown: Publish --}}
                        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                            <button type="button" @click="open = !open"
                                class="tf-nav-tab inline-flex items-center gap-1 text-[13px] font-semibold text-[#222222] hover:text-[#005596] focus:outline-none {{ request()->routeIs('portal.about') ? 'is-active' : '' }}">
                                <span>{{ __('Publish') }}</span>
                                <svg class="w-3 h-3 text-[#555555] transition-transform duration-150" :class="open && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div x-show="open" x-cloak x-transition
                                class="absolute left-0 mt-0.5 w-60 bg-white border border-[#DCDCDC] rounded-[3px] shadow-md py-1.5 z-50">
                                <a href="{{ $submitUrl }}"
                                    class="block px-3.5 py-2 text-[13px] font-semibold text-[#10147E] hover:bg-[#F4F6F9]">
                                    {{ __('Submit an Article') }}
                                </a>
                                @if ($journal)
                                    <a href="{{ route('journal.public.author-guidelines', $journal->slug) }}"
                                        class="block px-3.5 py-2 text-[13px] text-[#222222] hover:bg-[#F4F6F9] hover:text-[#005596]">
                                        {{ __('Author Guidelines') }}
                                    </a>
                                    <a href="{{ route('journal.info.authors', $journal->slug) }}"
                                        class="block px-3.5 py-2 text-[13px] text-[#222222] hover:bg-[#F4F6F9] hover:text-[#005596]">
                                        {{ __('Information for Authors') }}
                                    </a>
                                @endif
                                <hr class="my-1 border-[#E5E5E5]">
                                <a href="{{ route('portal.about') }}"
                                    class="block px-3.5 py-2 text-[13px] text-[#222222] hover:bg-[#F4F6F9] hover:text-[#005596]">
                                    {{ __('About Portal') }}
                                </a>
                            </div>
                        </div>
                    @endif
                </nav>
            </div>

            {{-- Right: Locale Switcher + Auth / User Actions + Mobile Toggle --}}
            <div class="flex items-center gap-3 shrink-0">
                {{-- Language Switcher (EN | ID) --}}
                @if ($showLanguageSwitcher)
                    <div class="hidden sm:inline-flex items-center border border-[#DCDCDC] rounded-[3px] text-[11px] font-bold overflow-hidden">
                        <a href="{{ route('locale.switch', 'en') }}"
                            class="px-2 py-1 transition-colors {{ !$isIndonesian ? 'text-white' : 'bg-white text-[#555555] hover:bg-[#F4F4F4]' }}"
                            @if(!$isIndonesian) style="background-color: var(--tf-primary, #12355b);" @endif>
                            EN
                        </a>
                        <span class="w-px h-4 bg-[#DCDCDC]" aria-hidden="true"></span>
                        <a href="{{ route('locale.switch', 'id') }}"
                            class="px-2 py-1 transition-colors {{ $isIndonesian ? 'text-white' : 'bg-white text-[#555555] hover:bg-[#F4F4F4]' }}"
                            @if($isIndonesian) style="background-color: var(--tf-primary, #12355b);" @endif>
                            ID
                        </a>
                    </div>
                @endif

                @auth
                    {{-- Authenticated User Menu --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = !open"
                            class="flex items-center gap-2 text-[13px] text-[#222222] hover:text-[#005596] transition-colors">
                            <div class="w-7 h-7 rounded-[2px] flex items-center justify-center text-white text-xs font-bold overflow-hidden" style="background-color: var(--tf-primary, #10147E);">
                                @if (auth()->user()->avatar)
                                    <img src="{{ asset(auth()->user()->avatar) }}" alt="{{ auth()->user()->name }}" class="w-7 h-7 object-cover">
                                @else
                                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                @endif
                            </div>
                            <span class="hidden lg:block font-semibold max-w-[140px] truncate">{{ auth()->user()->name }}</span>
                            <svg class="w-3 h-3 text-[#555555] transition-transform" :class="open && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div x-show="open" x-cloak x-transition
                            class="absolute right-0 mt-1.5 w-52 bg-white border border-[#DCDCDC] rounded-[3px] shadow-md z-50">
                            <div class="px-3.5 py-2 border-b border-[#E5E5E5] bg-[#F4F4F4]">
                                <p class="text-[11px] font-bold uppercase text-[#555555]">{{ __('Signed in as') }}</p>
                                <p class="text-[13px] font-semibold text-[#222222] truncate">{{ auth()->user()->name }}</p>
                            </div>
                            <div class="py-1">
                                <a href="{{ auth()->user()->hasRole('Super Admin') ? route('admin.site.index') : route('journal.select') }}"
                                    class="flex items-center gap-2.5 px-3.5 py-2 text-[13px] text-[#222222] hover:bg-[#F4F6F9] hover:text-[#005596]">
                                    <svg class="w-4 h-4 text-[#555555]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z" />
                                    </svg>
                                    <span>{{ __('Dashboard') }}</span>
                                </a>
                                <a href="{{ route('profile.edit') }}"
                                    class="flex items-center gap-2.5 px-3.5 py-2 text-[13px] text-[#222222] hover:bg-[#F4F6F9] hover:text-[#005596]">
                                    <svg class="w-4 h-4 text-[#555555]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    <span>{{ __('Edit Profile') }}</span>
                                </a>
                                <hr class="border-[#E5E5E5] my-1">
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                        class="w-full text-left flex items-center gap-2.5 px-3.5 py-2 text-[13px] text-[#9B1C1C] hover:bg-[#FDF2F2]">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                        </svg>
                                        <span>{{ __('Logout') }}</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @else
                    {{-- Guest User Actions --}}
                    @if ($userMenuItems->isNotEmpty())
                        <div class="hidden md:flex items-center gap-3">
                            @foreach ($userMenuItems as $item)
                                @if ($item->is_divider ?? false)
                                    <span class="w-px h-3.5 bg-[#DCDCDC]" aria-hidden="true"></span>
                                @else
                                    <a href="{{ $item->resolved_url }}" target="{{ $item->target ?? '_self' }}"
                                        class="tf-link text-[13px] font-semibold">
                                        {{ __($item->label) }}
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    @else
                        <div class="hidden sm:flex items-center gap-2 text-[13px]">
                            <svg class="w-4 h-4 text-[#555555]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            <a href="{{ $loginUrl }}" class="font-semibold text-[#222222] hover:text-[#005596] hover:underline">
                                {{ __('Login') }}
                            </a>
                            <span class="text-[#CCCCCC]" aria-hidden="true">|</span>
                            <a href="{{ $registerUrl }}" class="font-semibold text-[#005596] hover:text-[#003B6F] hover:underline">
                                {{ __('Register') }}
                            </a>
                        </div>
                    @endif
                @endauth

                <button type="button" @click="mobileMenuOpen = !mobileMenuOpen"
                    aria-label="{{ __('Toggle navigation menu') }}"
                    class="md:hidden p-2 border border-[#DCDCDC] rounded-[3px] text-[#222222] hover:bg-[#F4F4F4]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path x-show="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        <path x-show="mobileMenuOpen" x-cloak stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </header>

    {{-- MOBILE DRAWER --}}
    <div x-show="mobileMenuOpen" x-cloak class="md:hidden bg-white border-b border-[#DCDCDC]">
        <div class="px-4 py-4 space-y-2">
            {{-- Quick Search --}}
            <form action="{{ route('portal.search') }}" method="GET" class="pb-2">
                <div class="flex items-stretch">
                    <input type="text" name="q" placeholder="{{ __('Search journals or articles...') }}"
                        class="tf-input flex-1 rounded-r-none border-r-0 text-[13px]">
                    <button type="submit" class="tf-btn-primary rounded-l-none px-3.5 text-xs">
                        {{ __('Search') }}
                    </button>
                </div>
            </form>

            {{-- Primary Menu Items --}}
            @if ($hasCustomPrimaryMenu)
                @foreach ($primaryMenuItems as $item)
                    @if ($item->is_divider ?? false)
                        <hr class="border-[#E5E5E5] my-1.5">
                    @elseif (isset($item->children) && $item->children->isNotEmpty())
                        <details class="border-b border-[#E5E5E5] py-1.5">
                            <summary class="py-1.5 text-[13px] font-semibold text-[#222222] cursor-pointer">
                                {{ __($item->label) }}
                            </summary>
                            <div class="ml-3 mt-1 space-y-1">
                                @foreach ($item->children as $child)
                                    @if ($child->is_divider ?? false)
                                        <hr class="border-[#E5E5E5] my-1">
                                    @else
                                        <a href="{{ $child->resolved_url }}" target="{{ $child->target ?? '_self' }}"
                                            class="block py-1.5 text-[13px] text-[#555555] hover:text-[#005596]">
                                            {{ __($child->label) }}
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        </details>
                    @else
                        <a href="{{ $item->resolved_url }}" target="{{ $item->target ?? '_self' }}"
                            class="block py-2 text-[13px] font-semibold text-[#222222] border-b border-[#E5E5E5]">
                            {{ __($item->label) }}
                        </a>
                    @endif
                @endforeach
            @else
                <a href="{{ route('portal.home') }}" class="block py-2 text-[13px] font-semibold text-[#222222] border-b border-[#E5E5E5]">{{ __('Portal Home') }}</a>
                <a href="{{ route('portal.journals') }}" class="block py-2 text-[13px] font-semibold text-[#222222] border-b border-[#E5E5E5]">{{ __('All Journals') }}</a>
                <a href="{{ route('portal.search') }}" class="block py-2 text-[13px] font-semibold text-[#222222] border-b border-[#E5E5E5]">{{ __('Search') }}</a>
                <a href="{{ route('portal.about') }}" class="block py-2 text-[13px] font-semibold text-[#222222] border-b border-[#E5E5E5]">{{ __('About') }}</a>
            @endif

            {{-- Locale Switcher (Mobile) --}}
            <div class="flex items-center justify-between pt-2">
                <span class="text-xs font-semibold text-[#555555]">{{ __('Language') }}</span>
                <div class="inline-flex items-center border border-[#DCDCDC] rounded-[3px] text-xs font-bold overflow-hidden">
                    <a href="{{ route('locale.switch', 'en') }}" class="px-2.5 py-1 {{ !$isIndonesian ? 'bg-[#10147E] text-white' : 'bg-white text-[#555555]' }}">EN</a>
                    <a href="{{ route('locale.switch', 'id') }}" class="px-2.5 py-1 {{ $isIndonesian ? 'bg-[#10147E] text-white' : 'bg-white text-[#555555]' }}">ID</a>
                </div>
            </div>

            {{-- Auth Actions (Mobile) --}}
            @auth
                <hr class="border-[#E5E5E5] my-2">
                <a href="{{ auth()->user()->hasRole('Super Admin') ? route('admin.site.index') : route('journal.select') }}"
                    class="block py-2 text-[13px] font-semibold text-[#222222] hover:text-[#005596]">
                    {{ __('Dashboard') }}
                </a>
                <a href="{{ route('profile.edit') }}"
                    class="block py-2 text-[13px] font-semibold text-[#222222] hover:text-[#005596]">
                    {{ __('Edit Profile') }}
                </a>
                <form action="{{ route('logout') }}" method="POST" class="pt-1">
                    @csrf
                    <button type="submit" class="w-full text-left py-2 text-[13px] font-semibold text-[#9B1C1C]">
                        {{ __('Logout') }}
                    </button>
                </form>
            @else
                <hr class="border-[#E5E5E5] my-2">
                @if ($userMenuItems->isNotEmpty())
                    @foreach ($userMenuItems as $item)
                        @if (!($item->is_divider ?? false))
                            <a href="{{ $item->resolved_url }}" target="{{ $item->target ?? '_self' }}"
                                class="block py-2 text-[13px] font-semibold text-[#222222]">
                                {{ __($item->label) }}
                            </a>
                        @endif
                    @endforeach
                @else
                    <div class="flex items-center gap-3 pt-1">
                        <a href="{{ $loginUrl }}" class="tf-btn-utility flex-1 text-center">{{ __('Login') }}</a>
                        <a href="{{ $registerUrl }}" class="tf-btn-primary flex-1 text-center text-xs py-2">{{ __('Register') }}</a>
                    </div>
                @endif
            @endauth
        </div>
    </div>

    {{-- LAYER 2: BREADCRUMB BAR (Dynamic Theme Color & Visibility) --}}
    @if ($showBreadcrumbBar)
        <nav aria-label="{{ __('Breadcrumb') }}" class="tf-breadcrumb-bar text-white text-xs border-b border-black/15 min-h-[38px] flex items-center" style="background-color: var(--tf-primary, #12355b);">
            <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-2">
                <ol class="flex flex-wrap items-center gap-1.5 leading-tight">
                    <li>
                        <a href="{{ route('portal.home') }}" class="text-white/90 hover:text-white hover:underline font-medium">
                            {{ __('Home') }}
                        </a>
                    </li>

                    @if (request()->routeIs('portal.journals'))
                        <li aria-hidden="true" class="flex items-center text-white/75">
                            <svg class="w-2.5 h-2.5 opacity-75" viewBox="0 0 10 10" fill="currentColor">
                                <path d="M3 1.5L7.5 5 3 8.5V1.5z" />
                            </svg>
                        </li>
                        <li class="font-semibold text-white" aria-current="page">{{ __('All Journals') }}</li>
                    @elseif (request()->routeIs('portal.search'))
                        <li aria-hidden="true" class="flex items-center text-white/75">
                            <svg class="w-2.5 h-2.5 opacity-75" viewBox="0 0 10 10" fill="currentColor">
                                <path d="M3 1.5L7.5 5 3 8.5V1.5z" />
                            </svg>
                        </li>
                        <li class="font-semibold text-white" aria-current="page">{{ __('Search') }}</li>
                    @elseif (request()->routeIs('portal.about'))
                        <li aria-hidden="true" class="flex items-center text-white/75">
                            <svg class="w-2.5 h-2.5 opacity-75" viewBox="0 0 10 10" fill="currentColor">
                                <path d="M3 1.5L7.5 5 3 8.5V1.5z" />
                            </svg>
                        </li>
                        <li class="font-semibold text-white" aria-current="page">{{ __('About') }}</li>
                    @elseif (request()->routeIs('site.page') || $resolvedPageTitle !== '')
                        <li aria-hidden="true" class="flex items-center text-white/75">
                            <svg class="w-2.5 h-2.5 opacity-75" viewBox="0 0 10 10" fill="currentColor">
                                <path d="M3 1.5L7.5 5 3 8.5V1.5z" />
                            </svg>
                        </li>
                        <li class="font-semibold text-white truncate max-w-[260px] sm:max-w-md" aria-current="page">
                            {{ $resolvedPageTitle !== '' ? $resolvedPageTitle : __('Page') }}
                        </li>
                    @endif
                </ol>
            </div>
        </nav>
    @endif
</div>
