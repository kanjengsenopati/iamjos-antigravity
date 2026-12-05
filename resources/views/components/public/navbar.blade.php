{{-- Dynamic Public Navbar Component (OJS 3.3 Style) --}}
@props(['journal', 'primaryMenu' => null, 'userMenu' => null])

@php
    $primaryColor = $journal->getWebsiteSettings()['primary_color'] ?? '#10147E';
    $secondaryColor = $journal->getWebsiteSettings()['secondary_color'] ?? '#005596';

    // Use passed menu or fallback to view composer data
    $primaryMenuItems = $primaryMenu ?? ($primaryNavItems ?? collect());
    $userMenuItems = $userMenu ?? ($userNavItems ?? collect());

    // Check if menus have items
    $hasPrimaryMenu = $primaryMenuItems->isNotEmpty();
    $hasUserMenu = $userMenuItems->isNotEmpty();
@endphp

{{-- Primary Navigation Bar (Taylor & Francis Crisp Horizontal Tab Strip) --}}
<nav class="sticky top-0 z-50 bg-white border-b border-[#DCDCDC]" x-data="{ mobileOpen: false }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-12">
            {{-- Left Side: Menu --}}
            <div class="flex items-center gap-6 flex-1 min-w-0">

                {{-- Desktop Navigation (Primary Menu - Always Visible) --}}
                <div class="hidden md:flex items-center space-x-5">
                    {{-- Primary Menu Items (Always shown for all users) --}}
                    @if ($hasPrimaryMenu)
                        {{-- Dynamic Primary Menu from Admin Settings --}}
                        @foreach ($primaryMenuItems as $item)
                            @if ($item->is_divider ?? false)
                                <div class="w-px h-4 bg-[#DCDCDC] mx-1"></div>
                            @elseif(isset($item->children) && $item->children->isNotEmpty())
                                {{-- Dropdown Menu --}}
                                <div x-data="{ open: false }" class="relative">
                                    <button @click="open = !open" @click.outside="open = false"
                                        class="tf-nav-tab focus:outline-none">
                                        @if ($item->icon ?? false)
                                            <i class="{{ $item->icon }} text-[#555555] text-xs"></i>
                                        @endif
                                        {{ __($item->label) }}
                                        <i class="fa-solid fa-chevron-down text-[10px] text-[#555555] transition-transform duration-150"
                                            :class="{ 'rotate-180': open }"></i>
                                    </button>

                                    {{-- Dropdown Panel --}}
                                    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-120"
                                        x-transition:enter-start="opacity-0 -translate-y-1"
                                        x-transition:enter-end="opacity-100 translate-y-0"
                                        x-transition:leave="transition ease-in duration-100"
                                        x-transition:leave-start="opacity-100 translate-y-0"
                                        x-transition:leave-end="opacity-0 -translate-y-1"
                                        class="absolute left-0 mt-0.5 w-60 bg-white rounded-[3px] border border-[#DCDCDC] shadow-md py-1 z-50">
                                        @foreach ($item->children as $child)
                                            @if ($child->is_divider ?? false)
                                                <hr class="my-1 border-[#E5E5E5]">
                                            @else
                                                <a href="{{ $child->resolved_url }}"
                                                    target="{{ $child->target ?? '_self' }}"
                                                    class="flex items-center gap-2.5 px-3.5 py-2 text-[13px] text-[#222222] hover:bg-[#F4F6F9] hover:text-[var(--tf-link)] transition-colors">
                                                    @if ($child->icon ?? false)
                                                        <i class="{{ $child->icon }} text-[#555555] w-4 text-center text-xs"></i>
                                                    @endif
                                                    {{ __($child->label) }}
                                                </a>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                {{-- Regular Link --}}
                                <a href="{{ $item->resolved_url }}" target="{{ $item->target ?? '_self' }}"
                                    class="tf-nav-tab {{ request()->url() === $item->resolved_url ? 'is-active' : '' }}">
                                    @if ($item->icon ?? false)
                                        <i class="{{ $item->icon }} text-xs opacity-75"></i>
                                    @endif
                                    {{ __($item->label) }}
                                </a>
                            @endif
                        @endforeach
                    @else
                        {{-- Default Primary Navigation Links --}}
                        <a href="{{ route('journal.public.home', $journal->slug) }}"
                            class="tf-nav-tab {{ request()->routeIs('journal.public.home') ? 'is-active' : '' }}">
                            {{ __('Journal homepage') }}
                        </a>
                        <a href="{{ route('journal.public.current', $journal->slug) }}"
                            class="tf-nav-tab {{ request()->routeIs('journal.public.current') ? 'is-active' : '' }}">
                            {{ __('Current issue') }}
                        </a>
                        <a href="{{ route('journal.public.archives', $journal->slug) }}"
                            class="tf-nav-tab {{ request()->routeIs('journal.public.archives') ? 'is-active' : '' }}">
                            {{ __('Archives') }}
                        </a>
                        <a href="{{ route('journal.public.about', $journal->slug) }}"
                            class="tf-nav-tab {{ request()->routeIs('journal.public.about') ? 'is-active' : '' }}">
                            {{ __('Aims & scope') }}
                        </a>

                        {{-- More Dropdown --}}
                        <div x-data="{ open: false }" class="relative">
                            <button @click="open = !open" @click.outside="open = false"
                                class="tf-nav-tab focus:outline-none">
                                {{ __('Journal information') }}
                                <i class="fa-solid fa-chevron-down text-[10px] text-[#555555] transition-transform duration-150"
                                    :class="{ 'rotate-180': open }"></i>
                            </button>
                            <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-120"
                                x-transition:enter-start="opacity-0 -translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                class="absolute left-0 mt-0.5 w-60 bg-white rounded-[3px] border border-[#DCDCDC] shadow-md py-1 z-50">
                                <a href="{{ route('journal.public.editorial-team', $journal->slug) }}"
                                    class="flex items-center gap-2.5 px-3.5 py-2 text-[13px] text-[#222222] hover:bg-[#F4F6F9] hover:text-[var(--tf-link)]">
                                    <i class="fa-solid fa-users text-[#555555] w-4 text-center text-xs"></i> {{ __('Editorial Team') }}
                                </a>
                                <a href="{{ route('journal.public.author-guidelines', $journal->slug) }}"
                                    class="flex items-center gap-2.5 px-3.5 py-2 text-[13px] text-[#222222] hover:bg-[#F4F6F9] hover:text-[var(--tf-link)]">
                                    <i class="fa-solid fa-file-alt text-[#555555] w-4 text-center text-xs"></i> {{ __('Author Guidelines') }}
                                </a>
                                <hr class="my-1 border-[#E5E5E5]">
                                <a href="{{ route('journal.public.search', $journal->slug) }}"
                                    class="flex items-center gap-2.5 px-3.5 py-2 text-[13px] text-[#222222] hover:bg-[#F4F6F9] hover:text-[var(--tf-link)]">
                                    <i class="fa-solid fa-search text-[#555555] w-4 text-center text-xs"></i> {{ __('Search') }}
                                </a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Right Side: Search & User Menu --}}
            <div class="hidden md:flex items-center space-x-3 shrink-0">
                {{-- Search Trigger --}}
                <div x-data="{ searchOpen: false }" class="relative">
                    <button @click="searchOpen = !searchOpen; $nextTick(() => $refs.searchInput?.focus())"
                        class="p-2 text-[#333333] hover:text-[var(--tf-link)] hover:bg-[#F4F6F9] rounded-[3px] transition-colors"
                        title="{{ __('Search in this journal') }}">
                        <i class="fa-solid fa-search text-sm"></i>
                    </button>

                    {{-- Search Dropdown --}}
                    <div x-show="searchOpen" x-cloak @click.outside="searchOpen = false"
                        x-transition:enter="transition ease-out duration-120"
                        x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                        class="absolute right-0 mt-1.5 w-80 bg-white rounded-[3px] shadow-md border border-[#DCDCDC] p-3.5 z-50">
                        <form action="{{ route('journal.public.search', $journal->slug) }}" method="GET">
                            <div class="flex items-stretch">
                                <input type="text" name="q" x-ref="searchInput"
                                    placeholder="{{ __('Search articles, authors, DOI...') }}"
                                    class="tf-input flex-1 rounded-r-none border-r-0 text-[13px]">
                                <button type="submit" class="tf-btn-primary rounded-l-none px-3.5 text-[13px]">
                                    {{ __('Search') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                @auth
                    {{-- OJS 3.3 Style User Dropdown --}}
                    <div x-data="{ open: false }" class="relative">
                        {{-- Trigger --}}
                        <button @click="open = !open" @click.outside="open = false"
                            class="flex items-center gap-2 text-[13px] text-[#222222] focus:outline-none hover:text-[var(--tf-link)] transition group">

                            {{-- Avatar --}}
                            <img class="h-7 w-7 rounded-[2px] object-cover border border-[#DCDCDC]"
                                src="{{ Auth::user()->profile_photo_url ?? 'https://ui-avatars.com/api/?name=' . urlencode(Auth::user()->name) . '&background=10147E&color=fff' }}"
                                alt="{{ Auth::user()->name }}" />

                            {{-- Name & Chevron --}}
                            <span
                                class="font-semibold max-w-[120px] truncate hidden lg:block">{{ Auth::user()->name }}</span>
                            <i class="fa-solid fa-chevron-down text-[#555555] text-[10px] transition-transform duration-150"
                                :class="{ 'rotate-180': open }"></i>
                        </button>

                        {{-- Dropdown Menu --}}
                        <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            class="absolute right-0 mt-1.5 w-56 bg-white rounded-[3px] shadow-md border border-[#DCDCDC] py-1 z-50 origin-top-right">

                            {{-- Header --}}
                            <div class="px-3.5 py-2.5 border-b border-[#E5E5E5] bg-[#F4F4F4]">
                                <p class="text-[11px] text-[#555555] uppercase tracking-tight font-bold">Logged in as</p>
                                <p class="text-[13px] font-semibold text-[#222222] truncate">{{ Auth::user()->name }}</p>
                            </div>

                            {{-- Menu Items --}}
                            <div class="py-1">
                                @if ($hasUserMenu)
                                    @foreach ($userMenuItems as $item)
                                        @if ($item->is_divider ?? false)
                                            <div class="border-t border-gray-100 my-1"></div>
                                        @else
                                            <a href="{{ $item->resolved_url }}" target="{{ $item->target ?? '_self' }}"
                                                class="flex items-center gap-3 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-slate-900">
                                                @if ($item->icon ?? false)
                                                    <i class="{{ $item->icon }} text-slate-400 w-4 text-center"></i>
                                                @endif
                                                {{ __($item->label) }}
                                            </a>
                                            @if (isset($item->children) && $item->children->isNotEmpty())
                                                @foreach ($item->children as $child)
                                                    @if ($child->is_divider ?? false)
                                                        <div class="border-t border-gray-100 my-1"></div>
                                                    @else
                                                        <a href="{{ $child->resolved_url }}" target="{{ $child->target ?? '_self' }}"
                                                            class="flex items-center gap-3 px-8 py-2 text-sm text-slate-600 hover:bg-slate-50 hover:text-slate-900">
                                                            @if ($child->icon ?? false)
                                                                <i class="{{ $child->icon }} text-slate-400 w-4 text-center"></i>
                                                            @endif
                                                            {{ __($child->label) }}
                                                        </a>
                                                    @endif
                                                @endforeach
                                            @endif
                                        @endif
                                    @endforeach
                                @else
                                    <a href="{{ route('journal.submissions.index', $journal->slug) }}"
                                        class="flex items-center gap-3 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-slate-900">
                                        <i class="fa-solid fa-gauge-high text-slate-400 w-4 text-center"></i>
                                        Dashboard
                                    </a>

                                    <a href="{{ route('journal.profile.edit', $journal->slug) }}"
                                        class="flex items-center gap-3 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-slate-900">
                                        <i class="fa-solid fa-user-circle text-slate-400 w-4 text-center"></i>
                                        {{ __('View Profile') }}
                                    </a>
                                @endif
                            </div>

                            <div class="border-t border-gray-100 my-1"></div>

                            {{-- Logout --}}
                            <form method="POST"
                                action="{{ isset($journal) ? route('journal.logout', $journal->slug) : route('logout') }}">
                                @csrf
                                <button type="submit"
                                    class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 flex items-center gap-3">
                                    <i class="fa-solid fa-sign-out-alt text-red-400 w-4 text-center"></i>
                                    {{ __('Logout') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    {{-- Guest Links --}}
                    <div class="flex items-center gap-2">
                        <a href="{{ route('journal.login', $journal->slug) }}"
                            class="tf-btn-utility">
                            {{ __('Login') }}
                        </a>
                        <a href="{{ route('journal.register', $journal->slug) }}"
                            class="tf-btn-primary py-1.5 px-3 text-xs">
                            {{ __('Register') }}
                        </a>
                    </div>
                @endauth
            </div>

            {{-- Mobile Menu Button --}}
            <div class="md:hidden flex items-center space-x-2">
                <a href="{{ route('journal.submissions.create', $journal->slug) }}"
                    class="tf-btn-primary py-1.5 px-3 text-xs">
                    {{ __('Submit') }}
                </a>
                <button @click="mobileOpen = !mobileOpen"
                    class="p-2 text-[#222222] hover:bg-[#F4F4F4] rounded-[3px] border border-[#DCDCDC] transition-colors">
                    <i class="fa-solid text-sm" :class="mobileOpen ? 'fa-times' : 'fa-bars'"></i>
                </button>
            </div>
        </div>
    </div>

    {{-- Mobile Menu Drawer --}}
    <div x-show="mobileOpen" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-4" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-4"
        class="md:hidden border-t border-white/10 bg-white shadow-xl">
        <div class="px-4 py-4 space-y-1">

            {{-- Search Box (Mobile) --}}
            <form action="{{ route('journal.public.search', $journal->slug) }}" method="GET" class="mb-4">
                <div class="relative">
                    <input type="text" name="q" placeholder="Search articles..."
                        class="w-full pl-10 pr-4 py-2.5 text-sm border border-slate-200 rounded-lg">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fa-solid fa-search text-slate-400"></i>
                    </div>
                </div>
            </form>

            {{-- Mobile Menu Items --}}
            {{-- Primary Menu Items (Always shown for all users) --}}
            @if ($hasPrimaryMenu)
                {{-- Dynamic Mobile Primary Menu --}}
                @foreach ($primaryMenuItems as $item)
                    @if (!($item->is_divider ?? false))
                        <a href="{{ $item->resolved_url }}" target="{{ $item->target ?? '_self' }}"
                            class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50 rounded-lg">
                            @if ($item->icon ?? false)
                                <i class="{{ $item->icon }} text-slate-400 w-5 text-center"></i>
                            @endif
                            {{ __($item->label) }}
                        </a>

                        {{-- Nested Children (Mobile) --}}
                        @if (isset($item->children) && $item->children->isNotEmpty())
                            @foreach ($item->children as $child)
                                @if (!($child->is_divider ?? false))
                                    <a href="{{ $child->resolved_url }}" target="{{ $child->target ?? '_self' }}"
                                        class="flex items-center gap-3 px-8 py-2 text-sm text-slate-600 hover:bg-slate-50 rounded-lg">
                                        @if ($child->icon ?? false)
                                            <i class="{{ $child->icon }} text-slate-400 w-4 text-center"></i>
                                        @endif
                                        {{ __($child->label) }}
                                    </a>
                                @endif
                            @endforeach
                        @endif
                    @endif
                @endforeach
            @else
                {{-- Default Mobile Primary Links --}}
                <a href="{{ route('journal.public.home', $journal->slug) }}"
                    class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50 rounded-lg">
                    <i class="fa-solid fa-house text-slate-400 w-5 text-center"></i> {{ __('Home') }}
                </a>
                <a href="{{ route('journal.public.about', $journal->slug) }}"
                    class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50 rounded-lg">
                    <i class="fa-solid fa-info-circle text-slate-400 w-5 text-center"></i> {{ __('About') }}
                </a>
                <a href="{{ route('journal.public.current', $journal->slug) }}"
                    class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50 rounded-lg">
                    <i class="fa-solid fa-book-open text-slate-400 w-5 text-center"></i> {{ __('Current Issue') }}
                </a>
                <a href="{{ route('journal.public.archives', $journal->slug) }}"
                    class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50 rounded-lg">
                    <i class="fa-solid fa-archive text-slate-400 w-5 text-center"></i> {{ __('Archives') }}
                </a>
                <a href="{{ route('journal.public.editorial-team', $journal->slug) }}"
                    class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50 rounded-lg">
                    <i class="fa-solid fa-users text-slate-400 w-5 text-center"></i> {{ __('Editorial Team') }}
                </a>
                <a href="{{ route('journal.public.author-guidelines', $journal->slug) }}"
                    class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50 rounded-lg">
                    <i class="fa-solid fa-file-alt text-slate-400 w-5 text-center"></i> {{ __('Author Guidelines') }}
                </a>
            @endif

            {{-- User Menu Items for Authenticated Users (Mobile) --}}
            @auth
                @if ($hasUserMenu)
                    {{-- Dynamic Mobile User Menu --}}
                    @foreach ($userMenuItems as $item)
                        @if (!($item->is_divider ?? false))
                            <a href="{{ $item->resolved_url }}" target="{{ $item->target ?? '_self' }}"
                                class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50 rounded-lg">
                                @if ($item->icon ?? false)
                                    <i class="{{ $item->icon }} text-slate-400 w-5 text-center"></i>
                                @endif
                                {{ __($item->label) }}
                            </a>

                            {{-- Nested Children (Mobile) --}}
                            @if (isset($item->children) && $item->children->isNotEmpty())
                                @foreach ($item->children as $child)
                                    @if (!($child->is_divider ?? false))
                                        <a href="{{ $child->resolved_url }}" target="{{ $child->target ?? '_self' }}"
                                            class="flex items-center gap-3 px-8 py-2 text-sm text-slate-600 hover:bg-slate-50 rounded-lg">
                                            @if ($child->icon ?? false)
                                                <i class="{{ $child->icon }} text-slate-400 w-4 text-center"></i>
                                            @endif
                                            {{ __($child->label) }}
                                        </a>
                                    @endif
                                @endforeach
                            @endif
                        @endif
                    @endforeach
                @else
                    {{-- Default User Navigation Links (Mobile) --}}
                    <a href="{{ route('journal.submissions.index', $journal->slug) }}"
                        class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50 rounded-lg">
                        <i class="fa-solid fa-gauge-high text-slate-400 w-5 text-center"></i> {{ __('Dashboard') }}
                    </a>
                    <a href="{{ route('journal.submissions.index', $journal->slug) }}"
                        class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-50 rounded-lg">
                        <i class="fa-solid fa-paper-plane text-slate-400 w-5 text-center"></i> {{ __('Submissions') }}
                    </a>
                @endif
            @endauth

            {{-- Mobile Submit Button --}}
            <div class="pt-4 border-t border-slate-100 mt-4">
                <a href="{{ route('journal.submissions.create', $journal->slug) }}"
                    class="flex items-center justify-center gap-2 px-4 py-3 text-sm font-semibold text-white rounded-lg"
                    style="background: {{ $primaryColor }};">
                    <i class="fa-solid fa-paper-plane"></i>
                    {{ __('Submit Manuscript') }}
                </a>
            </div>

            {{-- Mobile Auth Links --}}
            @guest
                <div class="pt-4 border-t border-slate-100 mt-4 flex gap-3">
                    <a href="{{ route('journal.login', $journal->slug) }}"
                        class="flex-1 text-center px-4 py-2.5 text-sm font-medium border border-slate-300 text-slate-700 rounded-lg hover:bg-slate-50">
                        {{ __('Login') }}
                    </a>
                    <a href="{{ route('journal.register', $journal->slug) }}"
                        class="flex-1 text-center px-4 py-2.5 text-sm font-medium text-white rounded-lg"
                        style="background: {{ $primaryColor }};">
                        {{ __('Register') }}
                    </a>
                </div>
            @endguest
        </div>
    </div>
</nav>
