@php
    $showImageInHeader = ($journal->homepage_image_path ?? false) && ($journal->show_homepage_image_in_header ?? false);
    $isOpenAccess = $journal->is_open_access ?? true;

    $bannerCover = $journal->thumbnail_path;
    if (!$bannerCover) {
        try {
            $bannerCover = $journal->currentIssue?->cover_path;
        } catch (\Throwable $e) {
            $bannerCover = null;
        }
    }
    if (!$bannerCover) {
        $bannerCover = $journal->logo_path;
    }

    $shortDescription = \Illuminate\Support\Str::limit(
        trim(strip_tags((string) ($journal->description ?? $journal->summary ?? ''))),
        200
    );

    $currentUrl = url()->current();
    $encodedUrl = urlencode($currentUrl);
    $encodedTitle = urlencode($journal->name ?? 'Academic Journal');
@endphp

{{-- Layer 3: Journal Banner Band (#F4F4F4 or Cover Background with #141926/80 Overlay) --}}
<section class="tf-banner-band {{ $showImageInHeader ? 'has-cover-bg relative' : 'bg-[#F4F4F4]' }} border-b border-[#DCDCDC]"
         @if($showImageInHeader)
             style="background-image: url('{{ Storage::disk('public')->url($journal->homepage_image_path) }}'); background-size: cover; background-position: center;"
         @endif>
    @if($showImageInHeader)
        <div class="absolute inset-0 bg-[#141926]/80" aria-hidden="true"></div>
    @endif

    <div class="{{ $showImageInHeader ? 'relative z-10' : '' }} max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Column 1: Journal Cover / Monogram --}}
            <div class="lg:col-span-2 flex justify-start">
                <a href="{{ route('journal.public.home', $journal->slug) }}" class="block shrink-0" aria-label="{{ $journal->name }}">
                    @if($bannerCover)
                        <img src="{{ Storage::disk('public')->url($bannerCover) }}"
                             alt="{{ $journal->name }}"
                             class="w-24 sm:w-28 md:w-[126px] aspect-[3/4] object-contain bg-white p-1 border border-[#CCCCCC] rounded-[2px]">
                    @else
                        <div class="w-24 sm:w-28 md:w-[126px] aspect-[3/4] rounded-[2px] border border-[#CCCCCC] flex items-center justify-center text-white text-2xl font-bold tf-serif"
                             style="background-color: var(--tf-primary);">
                            {{ strtoupper(substr($journal->abbreviation ?? $journal->name ?? 'J', 0, 2)) }}
                        </div>
                    @endif
                </a>
            </div>

            {{-- Column 2: Journal Title, Open Access Status, Description, Integrated Search --}}
            <div class="lg:col-span-7 min-w-0">
                <h1 class="tf-serif text-xl sm:text-2xl md:text-[26px] font-bold leading-tight {{ $showImageInHeader ? 'text-white' : 'text-[#222222]' }}">
                    <a href="{{ route('journal.public.home', $journal->slug) }}" class="hover:underline">
                        {{ $journal->name ?? 'Academic Journal' }}
                    </a>
                </h1>

                <div class="flex flex-wrap items-center gap-2 mt-1.5">
                    <span class="inline-flex items-center gap-1.5 text-xs font-bold {{ $showImageInHeader ? 'text-[#FF9E7D]' : 'text-[#D94E1F]' }}">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/>
                        </svg>
                        <span>{{ $isOpenAccess ? __('Open Access') : __('Peer-Reviewed') }}</span>
                    </span>
                    <span class="text-xs {{ $showImageInHeader ? 'text-white/80' : 'text-[#555555]' }}">
                        &middot; {{ $isOpenAccess ? __('Open Access: free to read and download') : __('Peer-Reviewed Scholarly Journal') }}
                    </span>
                </div>

                @if($shortDescription !== '')
                    <p class="text-[13px] leading-relaxed mt-2 {{ $showImageInHeader ? 'text-white/90' : 'text-[#333333]' }}">
                        {{ $shortDescription }}
                    </p>
                @endif

                {{-- Integrated Search Form --}}
                <form x-data="{ scope: 'journal' }"
                      :action="scope === 'journal' ? '{{ route('journal.public.search', $journal->slug) }}' : '{{ route('portal.search') }}'"
                      method="GET"
                      class="mt-4">
                    <div class="tf-search-group bg-white border border-[#BDBDBD] rounded-[3px] flex items-stretch overflow-hidden">
                        <label for="tf-journal-banner-q" class="sr-only">{{ __('Search keywords, authors, DOI') }}</label>
                        <input id="tf-journal-banner-q"
                               type="text"
                               name="q"
                               value="{{ request('q') }}"
                               placeholder="{{ __('Enter keywords, authors, DOI, etc') }}"
                               class="tf-search-input bg-white text-[#222222]">
                        <label for="tf-journal-banner-scope" class="sr-only">{{ __('Search scope') }}</label>
                        <select id="tf-journal-banner-scope"
                                x-model="scope"
                                class="tf-search-select bg-white text-[#222222]">
                            <option value="journal">{{ __('This Journal') }}</option>
                            <option value="portal">{{ __('All Journals') }}</option>
                        </select>
                        <button type="submit"
                                class="tf-search-submit"
                                aria-label="{{ __('Search') }}">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                            </svg>
                        </button>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                        <a href="{{ route('journal.public.search', $journal->slug) }}"
                           class="{{ $showImageInHeader ? 'text-white/90 hover:text-white underline' : 'tf-link font-semibold' }}">
                            {{ __('Advanced search') }}
                        </a>
                        <span class="{{ $showImageInHeader ? 'text-white/50' : 'text-[#999999]' }}">&middot;</span>
                        <a href="{{ route('journal.public.archives', $journal->slug) }}"
                           class="{{ $showImageInHeader ? 'text-white/90 hover:text-white underline' : 'tf-link font-semibold' }}">
                            {{ __('Browse archives') }}
                        </a>
                    </div>
                </form>
            </div>

            {{-- Column 3: Share Popover, Publisher, e-ISSN / p-ISSN, Journal Information --}}
            <div class="lg:col-span-3 flex flex-col lg:items-end text-left lg:text-right gap-2.5">
                {{-- Share Button + Popover --}}
                <div x-data="{ open: false, copied: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative">
                    <button type="button"
                            @click="open = !open"
                            :aria-expanded="open"
                            class="tf-share-btn">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/>
                            <path d="m8.59 13.51 6.83 3.98M15.41 6.51l-6.82 3.98"/>
                        </svg>
                        <span>{{ __('Share') }}</span>
                    </button>

                    <div x-show="open" x-cloak
                         x-transition:enter="transition ease-out duration-120"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         class="tf-share-popover">
                        <button type="button"
                                @click="navigator.clipboard?.writeText('{{ $currentUrl }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                class="tf-dropdown-item font-semibold">
                            <svg class="w-4 h-4 text-[#555555] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>
                            </svg>
                            <span x-text="copied ? '{{ __('Copied!') }}' : '{{ __('Copy link') }}'">{{ __('Copy link') }}</span>
                        </button>
                        <hr class="my-1 border-[#E5E5E5]">
                        <a href="https://twitter.com/intent/tweet?url={{ $encodedUrl }}&text={{ $encodedTitle }}"
                           target="_blank" rel="noopener noreferrer" class="tf-dropdown-item">
                            <span>X / Twitter</span>
                        </a>
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ $encodedUrl }}"
                           target="_blank" rel="noopener noreferrer" class="tf-dropdown-item">
                            <span>LinkedIn</span>
                        </a>
                        <a href="https://wa.me/?text={{ $encodedTitle }}%20{{ $encodedUrl }}"
                           target="_blank" rel="noopener noreferrer" class="tf-dropdown-item">
                            <span>WhatsApp</span>
                        </a>
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ $encodedUrl }}"
                           target="_blank" rel="noopener noreferrer" class="tf-dropdown-item">
                            <span>Facebook</span>
                        </a>
                    </div>
                </div>

                {{-- Publisher & ISSN Metadata --}}
                <div class="space-y-1 text-xs {{ $showImageInHeader ? 'text-white/90' : 'text-[#333333]' }}">
                    @if($journal->publisher)
                        <p>
                            {{ __('Published by') }}
                            <strong class="{{ $showImageInHeader ? 'text-white' : 'text-[#222222]' }}">{{ $journal->publisher }}</strong>
                        </p>
                    @endif

                    @if($journal->issn_online)
                        <p class="tabular-nums">
                            <strong class="{{ $showImageInHeader ? 'text-white' : 'text-[#222222]' }}">e-ISSN:</strong>
                            @if($journal->url_issn_online)
                                <a href="{{ $journal->url_issn_online }}"
                                   target="_blank" rel="noopener noreferrer"
                                   class="{{ $showImageInHeader ? 'text-white underline' : 'tf-link font-medium' }}">
                                    {{ $journal->issn_online }}
                                </a>
                            @else
                                <span>{{ $journal->issn_online }}</span>
                            @endif
                        </p>
                    @endif

                    @if($journal->issn_print)
                        <p class="tabular-nums">
                            <strong class="{{ $showImageInHeader ? 'text-white' : 'text-[#222222]' }}">p-ISSN:</strong>
                            @if($journal->url_issn_print)
                                <a href="{{ $journal->url_issn_print }}"
                                   target="_blank" rel="noopener noreferrer"
                                   class="{{ $showImageInHeader ? 'text-white underline' : 'tf-link font-medium' }}">
                                    {{ $journal->issn_print }}
                                </a>
                            @else
                                <span>{{ $journal->issn_print }}</span>
                            @endif
                        </p>
                    @endif
                </div>

                <a href="{{ route('journal.public.about', $journal->slug) }}"
                   class="inline-flex items-center gap-1.5 text-xs font-semibold {{ $showImageInHeader ? 'text-white hover:underline' : 'tf-link' }}">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>
                    </svg>
                    <span>{{ __('Journal information') }}</span>
                </a>
            </div>
        </div>
    </div>
</section>
