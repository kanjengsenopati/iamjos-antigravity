{{-- Dynamic Public Sidebar Component (OJS 3.3 Style) --}}
@props(['journal', 'sidebarBlocks' => collect()])

@php
    $primaryColor = $journal->getWebsiteSettings()['primary_color'] ?? '#10147E';
@endphp

<div class="space-y-5">
    {{-- Taylor & Francis Style Structured Journal Menu (Always accessible on Right Rail) --}}
    <div class="tf-sidebar-menu" x-data="{ openAuthors: {{ request()->routeIs('journal.public.author-guidelines') || request()->routeIs('journal.submissions.*') || request()->routeIs('journal.info.authors') ? 'true' : 'false' }}, openEditorial: {{ request()->routeIs('journal.public.editorial-team') || request()->routeIs('journal.public.about') || request()->routeIs('journal.public.contact') ? 'true' : 'false' }} }">
        <div class="tf-card-header">
            <h3 class="tf-card-title">{{ __('Journal Menu') }}</h3>
        </div>
        <nav aria-label="{{ __('Journal navigation') }}">
            <a href="{{ route('journal.public.home', $journal->slug) }}"
                class="tf-sidebar-item {{ request()->routeIs('journal.public.home') ? 'is-active' : '' }}">
                <span>{{ __('Journal homepage') }}</span>
            </a>
            <a href="{{ route('journal.public.current', $journal->slug) }}"
                class="tf-sidebar-item {{ request()->routeIs('journal.public.current') ? 'is-active' : '' }}">
                <span>{{ __('Current issue') }}</span>
            </a>
            <a href="{{ route('journal.public.archives', $journal->slug) }}"
                class="tf-sidebar-item {{ request()->routeIs('journal.public.archives') ? 'is-active' : '' }}">
                <span>{{ __('List of issues') }}</span>
            </a>

            {{-- Collapsible Group: For Authors --}}
            <div>
                <button type="button" @click="openAuthors = !openAuthors"
                    :aria-expanded="openAuthors.toString()"
                    class="tf-sidebar-item font-semibold bg-[#FAFAFA]">
                    <span>{{ __('For authors') }}</span>
                    <svg x-show="!openAuthors" xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0 text-[#555555]">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <svg x-show="openAuthors" x-cloak xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0 text-[#555555]">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                </button>
                <div x-show="openAuthors" x-collapse x-cloak class="bg-white border-b border-[#E5E5E5]">
                    <a href="{{ route('journal.public.author-guidelines', $journal->slug) }}"
                        class="tf-sidebar-item tf-sidebar-subitem {{ request()->routeIs('journal.public.author-guidelines') ? 'is-active' : '' }}">
                        <span>{{ __('Instructions for authors') }}</span>
                    </a>
                    <a href="{{ route('journal.submissions.create', $journal->slug) }}"
                        class="tf-sidebar-item tf-sidebar-subitem border-b-0 {{ request()->routeIs('journal.submissions.create') ? 'is-active' : '' }}">
                        <span>{{ __('Submit an article') }}</span>
                    </a>
                </div>
            </div>

            {{-- Collapsible Group: Journal Information --}}
            <div>
                <button type="button" @click="openEditorial = !openEditorial"
                    :aria-expanded="openEditorial.toString()"
                    class="tf-sidebar-item font-semibold bg-[#FAFAFA]">
                    <span>{{ __('Journal information') }}</span>
                    <svg x-show="!openEditorial" xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0 text-[#555555]">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <svg x-show="openEditorial" x-cloak xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0 text-[#555555]">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                </button>
                <div x-show="openEditorial" x-collapse x-cloak class="bg-white border-b border-[#E5E5E5]">
                    <a href="{{ route('journal.public.about', $journal->slug) }}"
                        class="tf-sidebar-item tf-sidebar-subitem {{ request()->routeIs('journal.public.about') ? 'is-active' : '' }}">
                        <span>{{ __('Aims & scope') }}</span>
                    </a>
                    <a href="{{ route('journal.public.editorial-team', $journal->slug) }}"
                        class="tf-sidebar-item tf-sidebar-subitem {{ request()->routeIs('journal.public.editorial-team') ? 'is-active' : '' }}">
                        <span>{{ __('Editorial board') }}</span>
                    </a>
                    <a href="{{ route('journal.public.contact', $journal->slug) }}"
                        class="tf-sidebar-item tf-sidebar-subitem border-b-0 {{ request()->routeIs('journal.public.contact') ? 'is-active' : '' }}">
                        <span>{{ __('Contact journal') }}</span>
                    </a>
                </div>
            </div>

            @if ($journal->enable_announcements)
                <a href="{{ route('journal.announcement.index', $journal->slug) }}"
                    class="tf-sidebar-item {{ request()->routeIs('journal.announcement.*') ? 'is-active' : '' }}">
                    <span>{{ __('Announcements') }}</span>
                </a>
            @endif
        </nav>
    </div>

    @forelse($sidebarBlocks as $block)
        @php
            // Normalize type: 'custom' is treated as 'block'
            $type = $block->type ?? 'block';
            if ($type === 'custom') {
                $type = 'block';
            }
        @endphp

        @if ($type === 'page' && $block->slug)
            {{-- CASE 3: Custom Page Link + Teaser Content (T&F Crisp Panel) --}}
            @php
                $isActivePage = request()->fullUrlIs(route('journal.custom-page', ['journal' => $journal->slug, 'path' => $block->slug]));
            @endphp
            <a href="{{ route('journal.custom-page', ['journal' => $journal->slug, 'path' => $block->slug]) }}"
                class="block custom-page-{{ $block->id }} tf-card hover:border-[var(--tf-link)] transition-colors group overflow-hidden {{ $isActivePage ? 'border-l-[3px] border-l-[var(--tf-primary)]' : '' }}">

                @if ($block->show_title)
                    <div class="tf-card-header group-hover:bg-[#EEF4FA] transition-colors">
                        <h3 class="tf-card-title group-hover:text-[var(--tf-link)] transition-colors">
                            {{ __($block->title) }}
                        </h3>
                    </div>
                @endif

                @php
                    $teaserContent = \App\Support\SidebarContentEnhancer::enhance(
                        $block->parsed_sidebar_content ?? '',
                        $journal,
                        'page'
                    );
                @endphp

                {{-- Render Sidebar Content (Teaser) --}}
                <div class="p-3.5 prose prose-sm max-w-none tf-sidebar-prose text-[#333333]">
                    {!! $teaserContent !!}
                </div>
            </a>
        @elseif ($type === 'block')
            {{-- CASE 1: Custom HTML Block (T&F Crisp Framed Panel) --}}
            <div class="custom-block-{{ $block->id }} tf-card overflow-hidden">
                @if ($block->show_title)
                    <div class="tf-card-header">
                        <h3 class="tf-card-title">{{ __($block->title) }}</h3>
                    </div>
                @endif

                @php
                    $blockContent = \App\Support\SidebarContentEnhancer::enhance(
                        $block->parsed_content ?? '',
                        $journal,
                        'block'
                    );
                @endphp

                {{-- Render Content --}}
                <div class="p-3.5 prose prose-sm max-w-none tf-sidebar-prose text-[#333333]">
                    {!! $blockContent !!}
                </div>
            </div>
        @elseif ($type === 'system')
            {{-- CASE 2: System Block (T&F Crisp Panel) --}}
            <div class="tf-card overflow-hidden">
                {{-- Block Header --}}
                <div class="tf-card-header">
                    <h3 class="tf-card-title flex items-center gap-2">
                        @if ($block->icon ?? false)
                            <i class="{{ $block->icon }} text-xs" style="color: {{ $primaryColor }};"></i>
                        @endif
                        {{ __($block->title) }}
                    </h3>
                </div>

                {{-- Block Content --}}
                <div class="p-3.5">
                    @if ($block->component_name ?? false)
                        {{-- Render System Component Dynamically --}}
                        @if (view()->exists('components.' . $block->component_name) ||
                                view()->exists('components.' . str_replace('.', '/', $block->component_name)))
                            <x-dynamic-component :component="$block->component_name" :journal="$journal" :block="$block" />
                        @else
                            <p class="text-sm text-slate-500 italic">Component not available</p>
                        @endif
                    @endif
                </div>
            </div>
        @endif
    @empty
        {{-- Default Sidebar Blocks when none configured --}}



    @endforelse
</div>
