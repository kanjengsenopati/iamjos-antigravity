{{-- Layer 4: Second Top Bar (Deep Navy #10147E) --}}
<nav aria-label="{{ __('Journal sections') }}" class="tf-second-bar hidden md:block bg-[#10147E] text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-6">
                @if($isCustomPrimaryMenu && $primaryMenuItems->isNotEmpty())
                    {{-- Custom Primary Menu Configured in Admin --}}
                    @foreach($primaryMenuItems as $item)
                        @if($item->is_divider ?? false)
                            <div class="w-px h-4 bg-white/25 mx-1"></div>
                        @elseif(isset($item->children) && $item->children->isNotEmpty())
                            <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative">
                                <button type="button"
                                        @click="open = !open"
                                        :aria-expanded="open"
                                        class="tf-second-bar-item focus:outline-none">
                                    @if($item->icon ?? false)
                                        <i class="{{ $item->icon }} text-xs opacity-85"></i>
                                    @endif
                                    <span>{{ __($item->label) }}</span>
                                    <svg class="w-3 h-3 opacity-80 transition-transform duration-150" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                                    </svg>
                                </button>
                                <div x-show="open" x-cloak
                                     x-transition:enter="transition ease-out duration-120"
                                     x-transition:enter-start="opacity-0 -translate-y-1"
                                     x-transition:enter-end="opacity-100 translate-y-0"
                                     class="tf-dropdown-panel left-0 w-60">
                                    @foreach($item->children as $child)
                                        @if($child->is_divider ?? false)
                                            <hr class="my-1 border-[#E5E5E5]">
                                        @else
                                            <a href="{{ $child->resolved_url }}"
                                               target="{{ $child->target ?? '_self' }}"
                                               class="tf-dropdown-item">
                                                @if($child->icon ?? false)
                                                    <i class="{{ $child->icon }} text-[#555555] w-4 text-center text-xs"></i>
                                                @endif
                                                <span>{{ __($child->label) }}</span>
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <a href="{{ $item->resolved_url }}"
                               target="{{ $item->target ?? '_self' }}"
                               class="tf-second-bar-item {{ request()->url() === $item->resolved_url ? 'is-active' : '' }}">
                                @if($item->icon ?? false)
                                    <i class="{{ $item->icon }} text-xs opacity-85"></i>
                                @endif
                                <span>{{ __($item->label) }}</span>
                            </a>
                        @endif
                    @endforeach
                @else
                    {{-- Default 4 Editorial Groups --}}
                    {{-- 1. Submit an article --}}
                    <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative">
                        <button type="button"
                                @click="open = !open"
                                :aria-expanded="open"
                                class="tf-second-bar-item {{ request()->routeIs('journal.submissions.*', 'journal.public.author-guidelines', 'journal.info.authors') ? 'is-active' : '' }} focus:outline-none">
                            <span>{{ __('Submit an article') }}</span>
                            <svg class="w-3 h-3 opacity-80 transition-transform duration-150" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="open" x-cloak
                             x-transition:enter="transition ease-out duration-120"
                             x-transition:enter-start="opacity-0 -translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="tf-dropdown-panel left-0 w-60">
                            <a href="{{ route('journal.submissions.create', $journal->slug) }}" class="tf-dropdown-item font-semibold">
                                {{ __('Submit an article') }}
                            </a>
                            <a href="{{ route('journal.public.author-guidelines', $journal->slug) }}" class="tf-dropdown-item">
                                {{ __('Instructions for authors') }}
                            </a>
                            <a href="{{ route('journal.info.authors', $journal->slug) }}" class="tf-dropdown-item">
                                {{ __('Information for authors') }}
                            </a>
                        </div>
                    </div>

                    {{-- 2. About this journal --}}
                    <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative">
                        <button type="button"
                                @click="open = !open"
                                :aria-expanded="open"
                                class="tf-second-bar-item {{ request()->routeIs('journal.public.about', 'journal.public.editorial-team', 'journal.public.contact') ? 'is-active' : '' }} focus:outline-none">
                            <span>{{ __('About this journal') }}</span>
                            <svg class="w-3 h-3 opacity-80 transition-transform duration-150" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="open" x-cloak
                             x-transition:enter="transition ease-out duration-120"
                             x-transition:enter-start="opacity-0 -translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="tf-dropdown-panel left-0 w-56">
                            <a href="{{ route('journal.public.about', $journal->slug) }}" class="tf-dropdown-item">
                                {{ __('Aims & scope') }}
                            </a>
                            <a href="{{ route('journal.public.editorial-team', $journal->slug) }}" class="tf-dropdown-item">
                                {{ __('Editorial board') }}
                            </a>
                            <a href="{{ route('journal.public.contact', $journal->slug) }}" class="tf-dropdown-item">
                                {{ __('Contact journal') }}
                            </a>
                        </div>
                    </div>

                    {{-- 3. Browse all articles & issues --}}
                    <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative">
                        <button type="button"
                                @click="open = !open"
                                :aria-expanded="open"
                                class="tf-second-bar-item {{ request()->routeIs('journal.public.current', 'journal.public.archives', 'journal.public.issue*', 'journal.public.article*', 'journal.public.search', 'journal.announcement.*') ? 'is-active' : '' }} focus:outline-none">
                            <span>{{ __('Browse all articles & issues') }}</span>
                            <svg class="w-3 h-3 opacity-80 transition-transform duration-150" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="open" x-cloak
                             x-transition:enter="transition ease-out duration-120"
                             x-transition:enter-start="opacity-0 -translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="tf-dropdown-panel left-0 w-60">
                            <a href="{{ route('journal.public.current', $journal->slug) }}" class="tf-dropdown-item">
                                {{ __('Current issue') }}
                            </a>
                            <a href="{{ route('journal.public.archives', $journal->slug) }}" class="tf-dropdown-item">
                                {{ __('List of issues') }}
                            </a>
                            <a href="{{ route('journal.public.search', $journal->slug) }}" class="tf-dropdown-item">
                                {{ __('Search articles') }}
                            </a>
                            @if($journal->enable_announcements)
                                <hr class="my-1 border-[#E5E5E5]">
                                <a href="{{ route('journal.announcement.index', $journal->slug) }}" class="tf-dropdown-item">
                                    {{ __('Announcements') }}
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- 4. Journal information --}}
                    <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative">
                        <button type="button"
                                @click="open = !open"
                                :aria-expanded="open"
                                class="tf-second-bar-item {{ request()->routeIs('journal.info.*') ? 'is-active' : '' }} focus:outline-none">
                            <span>{{ __('Journal information') }}</span>
                            <svg class="w-3 h-3 opacity-80 transition-transform duration-150" :class="{ 'rotate-180': open }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="open" x-cloak
                             x-transition:enter="transition ease-out duration-120"
                             x-transition:enter-start="opacity-0 -translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="tf-dropdown-panel left-0 w-60">
                            <a href="{{ route('journal.info.readers', $journal->slug) }}" class="tf-dropdown-item">
                                {{ __('Information for readers') }}
                            </a>
                            <a href="{{ route('journal.info.librarians', $journal->slug) }}" class="tf-dropdown-item">
                                {{ __('Information for librarians') }}
                            </a>
                            @if($journal->enable_oai || $journal->enable_lockss)
                                <hr class="my-1 border-[#E5E5E5]">
                            @endif
                            @if($journal->enable_oai)
                                <a href="{{ route('journal.oai', $journal->slug) }}" class="tf-dropdown-item">
                                    {{ __('OAI-PMH Repository') }}
                                </a>
                            @endif
                            @if($journal->enable_lockss)
                                <a href="{{ route('journal.lockss.manifest', $journal->slug) }}" class="tf-dropdown-item">
                                    {{ __('LOCKSS Manifest') }}
                                </a>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</nav>
