@php
    $siteTitle = \App\Facades\Settings::site('site_title', config('app.name', 'IAMJOS'));
    $siteLogo = $settings['site_logo'] ?? \App\Facades\Settings::site('site_logo');
    $journalLogo = (isset($journal) && $journal && !empty($journal->logo_path)) ? $journal->logo_path : null;
    $activeLocale = $currentLocale ?? session('app_locale', app()->getLocale());
    $isIndonesian = in_array($activeLocale, ['id', 'id_ID'], true);

    try {
        $navJournals = \Illuminate\Support\Facades\Cache::remember('tf_nav_journals_top5', 300, function () {
            return \App\Models\Journal::where('enabled', true)
                ->where('visible', true)
                ->orderBy('name')
                ->limit(5)
                ->get(['id', 'name', 'slug', 'abbreviation']);
        });
    } catch (\Throwable $e) {
        $navJournals = collect();
    }
@endphp

{{-- Layer 1: Main Top Bar (Sticky on Vertical Scroll: Portal Brand, Global Dropdowns, Locale, Auth) --}}
<div class="tf-main-bar sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-[#DCDCDC] shadow-xs">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 md:h-[72px] flex items-center justify-between gap-4">
        {{-- Left: Journal Logo (banner) or Portal Brand --}}
        <div class="flex items-center min-w-0 flex-1">
            @if($journalLogo)
            <a href="{{ route('journal.public.home', $journal->slug) }}" class="flex items-center min-w-0" title="{{ $journal->name }}">
                <img src="{{ Storage::disk('public')->url($journalLogo) }}"
                     alt="{{ $journal->name }}"
                     class="h-10 md:h-auto md:max-h-12 w-auto max-w-[200px] md:max-w-[320px] object-contain object-left">
            </a>
            @else
            <a href="{{ route('portal.home') }}" class="flex items-center gap-2.5 shrink-0 group">
                @if(!empty($siteLogo))
                    <img src="{{ Storage::disk('public')->url($siteLogo) }}"
                         alt="{{ $siteTitle }}"
                         class="h-8 w-auto object-contain">
                @else
                    <div class="w-8 h-8 rounded-[3px] flex items-center justify-center text-white font-bold text-xs tracking-tight shrink-0"
                         style="background-color: #10147E;">
                        {{ strtoupper(substr($siteTitle, 0, 2)) }}
                    </div>
                @endif
                <span class="font-bold text-[#222222] text-sm sm:text-base tracking-tight truncate max-w-[180px] group-hover:text-[var(--tf-link)] transition-colors">
                    {{ $siteTitle }}
                </span>
            </a>
            @endif
        </div>

        {{-- Right: Global Dropdowns, Language Switcher, Auth, Mobile Menu Trigger (NO Cart) --}}
        <div class="flex items-center gap-3 sm:gap-4 shrink-0">
            {{-- Desktop Dropdowns: Journals, Search, Publish --}}
            <nav aria-label="{{ __('Portal navigation') }}" class="hidden md:flex items-center gap-5 mr-2">
                {{-- Journals Dropdown --}}
                <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative">
                    <button type="button"
                            @click="open = !open"
                            :aria-expanded="open"
                            class="tf-main-bar-link focus:outline-none">
                        <span>{{ __('Journals') }}</span>
                        <svg class="w-3.5 h-3.5 text-[#555555] transition-transform duration-150" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                        </svg>
                    </button>

                    <div x-show="open" x-cloak
                         x-transition:enter="transition ease-out duration-120"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="tf-dropdown-panel left-0 w-72">
                        <a href="{{ route('portal.journals') }}" class="tf-dropdown-item font-semibold">
                            <span>{{ __('All Journals') }}</span>
                        </a>
                        <a href="{{ route('portal.home') }}" class="tf-dropdown-item">
                            <span>{{ __('Portal Home') }}</span>
                        </a>
                        @if($navJournals->isNotEmpty())
                            <div class="tf-dropdown-header mt-1">{{ __('Featured Journals') }}</div>
                            @foreach($navJournals as $navJournal)
                                <a href="{{ route('journal.public.home', $navJournal->slug) }}" class="tf-dropdown-item justify-between">
                                    <span class="truncate">{{ $navJournal->name }}</span>
                                    @if($navJournal->abbreviation)
                                        <span class="text-[11px] font-semibold text-[#555555] bg-[#F4F4F4] border border-[#DCDCDC] px-1.5 py-0.5 rounded-[2px] shrink-0">{{ $navJournal->abbreviation }}</span>
                                    @endif
                                </a>
                            @endforeach
                        @endif
                        <hr class="my-1 border-[#E5E5E5]">
                        <a href="{{ route('portal.journals') }}" class="tf-dropdown-item font-semibold text-[var(--tf-link)]">
                            <span>{{ __('Browse full directory') }} &rarr;</span>
                        </a>
                    </div>
                </div>

                {{-- Search Dropdown --}}
                <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative">
                    <button type="button"
                            @click="open = !open"
                            :aria-expanded="open"
                            class="tf-main-bar-link focus:outline-none">
                        <span>{{ __('Search') }}</span>
                        <svg class="w-3.5 h-3.5 text-[#555555] transition-transform duration-150" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                        </svg>
                    </button>

                    <div x-show="open" x-cloak
                         x-transition:enter="transition ease-out duration-120"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="tf-dropdown-panel left-0 w-64">
                        <a href="{{ route('portal.search') }}" class="tf-dropdown-item">
                            <span>{{ __('Search All Journals & Articles') }}</span>
                        </a>
                        @if(isset($journal) && $journal)
                            <a href="{{ route('journal.public.search', $journal->slug) }}" class="tf-dropdown-item">
                                <span>{{ __('Search This Journal') }}</span>
                            </a>
                            <a href="{{ route('journal.public.archives', $journal->slug) }}" class="tf-dropdown-item">
                                <span>{{ __('Browse Archives') }}</span>
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Publish Dropdown --}}
                <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative">
                    <button type="button"
                            @click="open = !open"
                            :aria-expanded="open"
                            class="tf-main-bar-link focus:outline-none">
                        <span>{{ __('Publish') }}</span>
                        <svg class="w-3.5 h-3.5 text-[#555555] transition-transform duration-150" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                        </svg>
                    </button>

                    <div x-show="open" x-cloak
                         x-transition:enter="transition ease-out duration-120"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="tf-dropdown-panel left-0 w-64">
                        <a href="{{ isset($journal) && $journal ? route('journal.submissions.create', $journal->slug) : route('portal.journals') }}" class="tf-dropdown-item font-semibold">
                            <span>{{ __('Submit an Article') }}</span>
                        </a>
                        @if(isset($journal) && $journal)
                            <a href="{{ route('journal.public.author-guidelines', $journal->slug) }}" class="tf-dropdown-item">
                                <span>{{ __('Author Guidelines') }}</span>
                            </a>
                            <a href="{{ route('journal.info.authors', $journal->slug) }}" class="tf-dropdown-item">
                                <span>{{ __('Information for Authors') }}</span>
                            </a>
                        @endif
                        <hr class="my-1 border-[#E5E5E5]">
                        <a href="{{ route('portal.about') }}" class="tf-dropdown-item">
                            <span>{{ __('About Portal') }}</span>
                        </a>
                    </div>
                </div>
            </nav>

            {{-- Language Switcher --}}
            <div class="hidden sm:inline-flex items-center border border-[#DCDCDC] rounded-[3px] overflow-hidden text-[11px] font-bold">
                <a href="{{ route('locale.switch', 'en') }}"
                   class="px-2 py-1 transition-colors {{ !$isIndonesian ? 'bg-[#10147E] text-white' : 'bg-white text-[#555555] hover:bg-[#F4F4F4]' }}">
                    EN
                </a>
                <a href="{{ route('locale.switch', 'id') }}"
                   class="px-2 py-1 border-l border-[#DCDCDC] transition-colors {{ $isIndonesian ? 'bg-[#10147E] text-white' : 'bg-white text-[#555555] hover:bg-[#F4F4F4]' }}">
                    ID
                </a>
            </div>

            {{-- Desktop Auth --}}
            <div class="hidden md:flex items-center gap-3">
                @auth
                    <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative">
                        <button type="button"
                                @click="open = !open"
                                class="flex items-center gap-2 text-[13px] font-semibold text-[#222222] hover:text-[var(--tf-link)] focus:outline-none transition-colors">
                            <img class="h-7 w-7 rounded-[2px] object-cover border border-[#DCDCDC]"
                                 src="{{ Auth::user()->profile_photo_url ?? 'https://ui-avatars.com/api/?name=' . urlencode(Auth::user()->name) . '&background=10147E&color=fff' }}"
                                 alt="{{ Auth::user()->name }}">
                            <span class="max-w-[130px] truncate hidden lg:inline">{{ Auth::user()->name }}</span>
                            <svg class="w-3.5 h-3.5 text-[#555555] transition-transform duration-150" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>

                        <div x-show="open" x-cloak
                             x-transition:enter="transition ease-out duration-120"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             class="tf-dropdown-panel right-0 w-56 origin-top-right">
                            <div class="px-3.5 py-2.5 border-b border-[#E5E5E5] bg-[#F4F4F4]">
                                <p class="text-[11px] font-bold uppercase text-[#555555]">{{ __('Logged in as') }}</p>
                                <p class="text-[13px] font-semibold text-[#222222] truncate">{{ Auth::user()->name }}</p>
                            </div>

                            <div class="py-1">
                                @if($hasUserMenu)
                                    @foreach($userMenuItems as $item)
                                        @if($item->is_divider ?? false)
                                            <hr class="my-1 border-[#E5E5E5]">
                                        @else
                                            <a href="{{ $item->resolved_url }}" target="{{ $item->target ?? '_self' }}" class="tf-dropdown-item">
                                                @if($item->icon ?? false)
                                                    <i class="{{ $item->icon }} text-[#555555] w-4 text-center text-xs"></i>
                                                @endif
                                                <span>{{ __($item->label) }}</span>
                                            </a>
                                            @if(isset($item->children) && $item->children->isNotEmpty())
                                                @foreach($item->children as $child)
                                                    @if($child->is_divider ?? false)
                                                        <hr class="my-1 border-[#E5E5E5]">
                                                    @else
                                                        <a href="{{ $child->resolved_url }}" target="{{ $child->target ?? '_self' }}" class="tf-dropdown-item pl-7 text-[#555555]">
                                                            <span>{{ __($child->label) }}</span>
                                                        </a>
                                                    @endif
                                                @endforeach
                                            @endif
                                        @endif
                                    @endforeach
                                @else
                                    <a href="{{ isset($journal) && $journal ? route('journal.submissions.index', $journal->slug) : (auth()->user()->hasRole('Super Admin') ? route('admin.site.index') : route('journal.select')) }}"
                                       class="tf-dropdown-item">
                                        <span>{{ __('Dashboard') }}</span>
                                    </a>
                                    <a href="{{ isset($journal) && $journal ? route('journal.profile.edit', $journal->slug) : route('profile.edit') }}"
                                       class="tf-dropdown-item">
                                        <span>{{ __('Profile') }}</span>
                                    </a>
                                @endif
                            </div>

                            <hr class="my-1 border-[#E5E5E5]">
                            <form method="POST" action="{{ isset($journal) && $journal ? route('journal.logout', $journal->slug) : route('logout') }}">
                                @csrf
                                <button type="submit" class="tf-dropdown-item text-[#B91C1C] hover:bg-[#FDF2F2] hover:text-[#991B1B] font-semibold">
                                    <span>{{ __('Logout') }}</span>
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="flex items-center gap-2 text-[13px] font-semibold text-[#222222]">
                        <svg class="w-4 h-4 text-[#555555] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="8" r="4"/>
                        </svg>
                        <a href="{{ isset($journal) && $journal ? route('journal.login', $journal->slug) : route('login') }}"
                           class="text-[#222222] hover:text-[var(--tf-link)] hover:underline">
                            {{ __('Login') }}
                        </a>
                        <span class="text-[#BDBDBD]">|</span>
                        <a href="{{ isset($journal) && $journal ? route('journal.register', $journal->slug) : route('register') }}"
                           class="text-[#222222] hover:text-[var(--tf-link)] hover:underline">
                            {{ __('Register') }}
                        </a>
                    </div>
                @endauth
            </div>

            {{-- Mobile Submit CTA + Hamburger --}}
            <div class="md:hidden flex items-center gap-2">
                @if(isset($journal) && $journal)
                    <a href="{{ route('journal.submissions.create', $journal->slug) }}"
                       class="tf-btn-primary py-1.5 px-3 text-xs">
                        {{ __('Submit') }}
                    </a>
                @endif
                <button type="button"
                        @click="mobileOpen = !mobileOpen"
                        :aria-expanded="mobileOpen"
                        aria-label="{{ __('Toggle navigation menu') }}"
                        class="p-2 text-[#222222] hover:bg-[#F4F4F4] rounded-[3px] border border-[#DCDCDC] transition-colors">
                    <svg x-show="!mobileOpen" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <svg x-show="mobileOpen" x-cloak class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M18 6 6 18M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Mobile Drawer (Main Top Bar + Second Top Bar + Quick Search) --}}
<div x-show="mobileOpen" x-cloak
     x-transition:enter="transition ease-out duration-150"
     x-transition:enter-start="opacity-0 -translate-y-2"
     x-transition:enter-end="opacity-100 translate-y-0"
     x-transition:leave="transition ease-in duration-100"
     x-transition:leave-start="opacity-100 translate-y-0"
     x-transition:leave-end="opacity-0 -translate-y-2"
     class="md:hidden bg-white border-b border-[#DCDCDC] shadow-md">
    <div class="px-4 py-4 space-y-4">
        {{-- Quick Search --}}
        <form action="{{ isset($journal) && $journal ? route('journal.public.search', $journal->slug) : route('portal.search') }}" method="GET">
            <div class="tf-search-group">
                <input type="text" name="q" placeholder="{{ __('Enter keywords, authors, DOI, etc') }}" class="tf-search-input">
                <button type="submit" class="tf-search-submit px-3" aria-label="{{ __('Search') }}">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                </button>
            </div>
        </form>

        {{-- Journal Sections (Layer 4 mirrored for mobile) --}}
        @if(isset($journal) && $journal)
            <div>
                <p class="text-[11px] font-bold uppercase text-[#555555] mb-1.5">{{ __('Journal Navigation') }}</p>
                @if($isCustomPrimaryMenu && $primaryMenuItems->isNotEmpty())
                    <div class="border border-[#DCDCDC] rounded-[3px] divide-y divide-[#E5E5E5]">
                        @foreach($primaryMenuItems as $item)
                            @if(!($item->is_divider ?? false))
                                <a href="{{ $item->resolved_url }}" target="{{ $item->target ?? '_self' }}"
                                   class="block px-3 py-2 text-sm font-semibold text-[#222222] hover:bg-[#F4F6F9]">
                                    {{ __($item->label) }}
                                </a>
                                @if(isset($item->children) && $item->children->isNotEmpty())
                                    <div class="bg-[#FAFAFA] divide-y divide-[#E5E5E5]">
                                        @foreach($item->children as $child)
                                            @if(!($child->is_divider ?? false))
                                                <a href="{{ $child->resolved_url }}" target="{{ $child->target ?? '_self' }}"
                                                   class="block pl-6 pr-3 py-1.5 text-[13px] text-[#333333] hover:bg-[#F4F6F9]">
                                                    {{ __($child->label) }}
                                                </a>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            @endif
                        @endforeach
                    </div>
                @else
                    <div class="border border-[#DCDCDC] rounded-[3px] divide-y divide-[#E5E5E5]">
                        <a href="{{ route('journal.submissions.create', $journal->slug) }}" class="block px-3 py-2 text-sm font-semibold text-[#10147E] hover:bg-[#F4F6F9]">{{ __('Submit an article') }}</a>
                        <a href="{{ route('journal.public.author-guidelines', $journal->slug) }}" class="block px-3 py-2 text-sm text-[#222222] hover:bg-[#F4F6F9]">{{ __('Instructions for authors') }}</a>
                        <a href="{{ route('journal.public.current', $journal->slug) }}" class="block px-3 py-2 text-sm text-[#222222] hover:bg-[#F4F6F9]">{{ __('Current issue') }}</a>
                        <a href="{{ route('journal.public.archives', $journal->slug) }}" class="block px-3 py-2 text-sm text-[#222222] hover:bg-[#F4F6F9]">{{ __('Browse all articles & issues') }}</a>
                        <a href="{{ route('journal.public.about', $journal->slug) }}" class="block px-3 py-2 text-sm text-[#222222] hover:bg-[#F4F6F9]">{{ __('About this journal') }}</a>
                        <a href="{{ route('journal.public.editorial-team', $journal->slug) }}" class="block px-3 py-2 text-sm text-[#222222] hover:bg-[#F4F6F9]">{{ __('Editorial board') }}</a>
                        <a href="{{ route('journal.public.contact', $journal->slug) }}" class="block px-3 py-2 text-sm text-[#222222] hover:bg-[#F4F6F9]">{{ __('Contact journal') }}</a>
                        @if($journal->enable_announcements)
                            <a href="{{ route('journal.announcement.index', $journal->slug) }}" class="block px-3 py-2 text-sm text-[#222222] hover:bg-[#F4F6F9]">{{ __('Announcements') }}</a>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        {{-- Portal Links & Language --}}
        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-[#E5E5E5] text-xs font-semibold">
            <div class="flex items-center gap-3">
                <a href="{{ route('portal.home') }}" class="tf-link">{{ __('Portal Home') }}</a>
                <a href="{{ route('portal.journals') }}" class="tf-link">{{ __('All Journals') }}</a>
                <a href="{{ route('portal.search') }}" class="tf-link">{{ __('Portal Search') }}</a>
            </div>
            <div class="inline-flex items-center border border-[#DCDCDC] rounded-[3px] overflow-hidden text-[11px] font-bold">
                <a href="{{ route('locale.switch', 'en') }}" class="px-2 py-1 {{ !$isIndonesian ? 'bg-[#10147E] text-white' : 'bg-white text-[#555555]' }}">EN</a>
                <a href="{{ route('locale.switch', 'id') }}" class="px-2 py-1 border-l border-[#DCDCDC] {{ $isIndonesian ? 'bg-[#10147E] text-white' : 'bg-white text-[#555555]' }}">ID</a>
            </div>
        </div>

        {{-- Auth Actions (Mobile) --}}
        @auth
            <div class="pt-3 border-t border-[#E5E5E5] flex items-center justify-between gap-2">
                <a href="{{ isset($journal) && $journal ? route('journal.submissions.index', $journal->slug) : route('journal.select') }}"
                   class="tf-btn-outline flex-1 py-2 text-xs">
                    {{ __('Dashboard') }}
                </a>
                <form method="POST" action="{{ isset($journal) && $journal ? route('journal.logout', $journal->slug) : route('logout') }}" class="flex-1">
                    @csrf
                    <button type="submit" class="tf-btn-utility w-full py-2 text-xs text-[#B91C1C] border-[#F5C2C2]">
                        {{ __('Logout') }}
                    </button>
                </form>
            </div>
        @else
            <div class="pt-3 border-t border-[#E5E5E5] flex gap-2">
                <a href="{{ isset($journal) && $journal ? route('journal.login', $journal->slug) : route('login') }}"
                   class="tf-btn-outline flex-1 py-2 text-xs">
                    {{ __('Login') }}
                </a>
                <a href="{{ isset($journal) && $journal ? route('journal.register', $journal->slug) : route('register') }}"
                   class="tf-btn-primary flex-1 py-2 text-xs">
                    {{ __('Register') }}
                </a>
            </div>
        @endauth
    </div>
</div>
