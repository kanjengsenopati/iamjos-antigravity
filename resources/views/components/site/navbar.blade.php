{{--
Dynamic Portal Navigation Component (OJS 3.3 Style)
--}}
@props(['primaryMenu' => null, 'userMenu' => null, 'settings' => []])

@php
    use App\Facades\Settings;
    // Use passed menu data or fallback to direct queries if not provided
    $primaryMenuItems = $primaryMenu ?? collect();
    $userMenuItems    = $userMenu ?? collect();
    // Site title dari Settings (SiteSetting table) — lebih reliable dari SiteContent
    $navSiteTitle = Settings::site('site_title', config('app.name'));
    $navSiteLogo  = $settings['site_logo'] ?? Settings::site('site_logo');
@endphp

<div x-data="{ mobileMenuOpen: false }">
    {{-- Top Utility Bar (T&F Portal Strip) --}}
    <div class="bg-[#222222] text-[#E5E5E5] text-xs border-b border-[#333333]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-9 flex items-center justify-between gap-4">
            <span class="text-[#CCCCCC] truncate">{{ Settings::site('site_intro', 'Peer-Reviewed Academic Journals') }}</span>
            <div class="flex items-center gap-4 shrink-0">
                @guest
                    <a href="{{ route('login') }}" class="text-[#E5E5E5] hover:text-white hover:underline">{{ __('Log in') }}</a>
                    <a href="{{ route('register') }}" class="text-[#E5E5E5] hover:text-white hover:underline">{{ __('Register') }}</a>
                @else
                    <a href="{{ auth()->user()->hasRole('Super Admin') ? route('admin.site.index') : route('journal.select') }}" class="text-[#E5E5E5] hover:text-white hover:underline">
                        {{ __('Dashboard') }}
                    </a>
                @endguest
            </div>
        </div>
    </div>

    <header class="bg-white border-b border-[#DCDCDC] sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
 
            {{-- LOGO --}}
            <a href="{{ route('portal.home') }}" class="flex items-center gap-2.5 shrink-0">
                @if (!empty($navSiteLogo))
                    <img src="{{ Storage::disk('public')->url($navSiteLogo) }}" class="h-8" alt="{{ $navSiteTitle }}">
                @elseif($navSiteTitle)
                    <div class="w-8 h-8 text-white rounded-[3px] flex items-center justify-center font-bold text-sm" style="background-color: var(--tf-primary);">
                        {{ strtoupper(substr($navSiteTitle, 0, 2)) }}
                    </div>
                @else
                    <div class="w-8 h-8 text-white rounded-[3px] flex items-center justify-center" style="background-color: var(--tf-primary);">
                        <i class="fa-solid fa-book-open text-xs text-white"></i>
                    </div>
                @endif
                @if($navSiteTitle)
                <span class="hidden sm:block font-bold text-[#222222] tracking-tight text-base">
                    {{ $navSiteTitle }}
                </span>
                @endif
            </a>
 
            {{-- PRIMARY MENU --}}
            <nav class="hidden md:flex items-center gap-5">
                @foreach ($primaryMenuItems as $item)
                    {{-- DROPDOWN --}}
                    @if (isset($item->children) && $item->children->isNotEmpty())
                        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                            <button @click="open = !open"
                                class="tf-nav-tab focus:outline-none">
                                @if ($item->icon)
                                    <i class="{{ $item->icon }} text-xs text-[#555555]"></i>
                                @endif
                                <span>{{ __($item->label) }}</span>
                                <i class="fa-solid fa-chevron-down text-[10px] text-[#555555] transition-transform" :class="open && 'rotate-180'"></i>
                            </button>
 
                            <div x-show="open" x-cloak x-transition
                                class="absolute mt-0.5 w-52 bg-white border border-[#DCDCDC] rounded-[3px] shadow-md py-1 z-50">
                                @foreach ($item->children as $child)
                                    <a href="{{ $child->resolved_url }}" target="{{ $child->target }}"
                                        class="block px-3.5 py-2 text-[13px] text-[#222222] hover:bg-[#F4F6F9] hover:text-[var(--tf-link)]">
                                        {{ __($child->label) }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        {{-- SINGLE LINK --}}
                        <a href="{{ $item->resolved_url }}" target="{{ $item->target }}"
                            class="tf-nav-tab {{ request()->url() === $item->resolved_url ? 'is-active' : '' }}">
                            @if ($item->icon)
                                <i class="{{ $item->icon }} text-xs opacity-75"></i>
                            @endif
                            <span>{{ __($item->label) }}</span>
                        </a>
                    @endif
                @endforeach
            </nav>
 
            {{-- USER ACTION --}}
            <div class="flex items-center gap-3">
                @auth
                    {{-- Authenticated User Menu --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button @click="open = !open"
                            class="flex items-center gap-2 text-[13px] text-[#222222] hover:text-[var(--tf-link)] transition-colors">
                            {{-- User Avatar --}}
                            <div
                                class="w-7 h-7 rounded-[2px] flex items-center justify-center text-white text-xs font-bold" style="background-color: var(--tf-primary);">
                                @if (auth()->user()->avatar)
                                    <img src="{{ asset(auth()->user()->avatar) }}" alt="{{ auth()->user()->name }}"
                                        class="w-7 h-7 rounded-[2px] object-cover">
                                @else
                                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                @endif
                            </div>
                            {{-- User Name --}}
                            <span class="hidden lg:block font-semibold">{{ auth()->user()->name }}</span>
                            {{-- Dropdown Arrow --}}
                            <i class="fa-solid fa-chevron-down text-[10px] text-[#555555] transition-transform" :class="open && 'rotate-180'"></i>
                        </button>
 
                        {{-- Dropdown Menu --}}
                        <div x-show="open" x-cloak x-transition
                            class="absolute right-0 mt-1.5 w-48 bg-white border border-[#DCDCDC] rounded-[3px] shadow-md z-50">
                            <div class="py-1">
                                <a href="{{ auth()->user()->hasRole('Super Admin') ? route('admin.site.index') : route('journal.select') }}"
                                    class="block px-3.5 py-2 text-[13px] text-[#222222] hover:bg-[#F4F6F9] hover:text-[var(--tf-link)]">
                                    <i class="fa-solid fa-tachometer-alt mr-2 text-[#555555]"></i>
                                    Dashboard
                                </a>
                                <a href="{{ ($j = request()->route('journal') ?? \App\Models\Journal::first()) ? route('journal.profile.edit', $j) : '#' }}"
                                    class="block px-3.5 py-2 text-[13px] text-[#222222] hover:bg-[#F4F6F9] hover:text-[var(--tf-link)]">
                                    <i class="fa-solid fa-user-edit mr-2 text-[#555555]"></i>
                                    Edit Profile
                                </a>
                                <hr class="border-[#E5E5E5] my-1">
                                <a href="{{ route('logout') }}"
                                    onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
                                    class="block px-3.5 py-2 text-[13px] text-[#9B1C1C] hover:bg-[#FDF2F2]">
                                    <i class="fa-solid fa-sign-out-alt mr-2"></i>
                                    Logout
                                </a>
                                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
                                    @csrf
                                </form>
                            </div>
                        </div>
                    </div>
                @else
                    {{-- Guest User Actions --}}
                    @if ($userMenuItems->isNotEmpty())
                        {{-- Custom User Menu Items --}}
                        @foreach ($userMenuItems as $item)
                            <a href="{{ $item->resolved_url }}"
                                class="hidden md:block tf-link text-[13px] font-semibold">
                                {{ __($item->label) }}
                            </a>
                        @endforeach
                    @else
                        {{-- Default Login/Register --}}
                        <a href="{{ route('login') }}" class="tf-btn-utility hidden sm:inline-flex">{{ __('Login') }}</a>
                        <a href="{{ route('register') }}" class="tf-btn-primary py-1.5 px-3.5 text-xs">
                            {{ __('Register') }}
                        </a>
                    @endif
                @endauth
 
                <button @click="mobileMenuOpen = !mobileMenuOpen" class="md:hidden p-2 border border-[#DCDCDC] rounded-[3px] text-[#222222]">
                    <i class="fa-solid fa-bars text-base"></i>
                </button>
            </div>
        </div>
    </header>
 
    {{-- MOBILE MENU --}}
    <div x-show="mobileMenuOpen" x-cloak class="md:hidden bg-white border-t">
        <div class="px-4 py-3 space-y-2">
            {{-- Primary Menu Items --}}
            @foreach ($primaryMenuItems as $item)
                @if (isset($item->children) && $item->children->isNotEmpty())
                    <details>
                        <summary class="py-2 font-medium cursor-pointer">
                            {{ __($item->label) }}
                        </summary>
                        <div class="ml-4">
                            @foreach ($item->children as $child)
                                <a href="{{ $child->resolved_url }}" class="block py-1 text-slate-600">
                                    {{ __($child->label) }}
                                </a>
                            @endforeach
                        </div>
                    </details>
                @else
                    <a href="{{ $item->resolved_url }}" class="block py-2 font-medium">
                        {{ __($item->label) }}
                    </a>
                @endif
            @endforeach
 
            {{-- Guest Actions (Only show if not logged in) --}}
            @guest
                @if ($userMenuItems->isEmpty())
                    <hr class="border-slate-200 my-2">
                    <a href="{{ route('login') }}" class="block py-2 font-medium">{{ __('Login') }}</a>
                    <a href="{{ route('register') }}" class="block py-2 font-medium text-blue-600">{{ __('Register') }}</a>
                @endif
            @endguest
        </div>
    </div>
</div>
