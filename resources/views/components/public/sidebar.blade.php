{{-- Dynamic Public Sidebar Component (OJS 3.3 Style) --}}
@props(['journal', 'sidebarBlocks' => collect()])

@php
    $primaryColor = $journal->getWebsiteSettings()['primary_color'] ?? '#10147E';
@endphp

<div class="space-y-5">
    {{-- Taylor & Francis Style Structured Journal Menu (Always accessible on Right Rail) --}}
    <div class="tf-sidebar-menu" x-data="{ openAuthors: {{ request()->routeIs('journal.public.author-guidelines') || request()->routeIs('journal.submissions.*') ? 'true' : 'false' }}, openEditorial: {{ request()->routeIs('journal.public.editorial-team') || request()->routeIs('journal.public.about') || request()->routeIs('journal.public.contact') ? 'true' : 'false' }} }">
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
                    class="tf-sidebar-item font-semibold bg-[#FAFAFA]">
                    <span>{{ __('For authors') }}</span>
                    <i class="fa-solid text-[10px] text-[#555555]" :class="openAuthors ? 'fa-minus' : 'fa-plus'"></i>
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
                    class="tf-sidebar-item font-semibold bg-[#FAFAFA]">
                    <span>{{ __('Journal information') }}</span>
                    <i class="fa-solid text-[10px] text-[#555555]" :class="openEditorial ? 'fa-minus' : 'fa-plus'"></i>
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
                    $teaserContent = $block->parsed_sidebar_content;
                    if (str_contains($teaserContent, 'KODE_STATCOUNTER')) {
                        $teaserContent = str_replace('KODE_STATCOUNTER', $journal->custom_headers ?? '', $teaserContent);
                    }
                    if (app()->getLocale() === 'id') {
                        $replacements = [
                            'About This Journal' => 'Tentang Jurnal Ini',
                            'About the Journal' => 'Tentang Jurnal Ini',
                            'History' => 'Sejarah',
                            'Focus & Scope' => 'Fokus & Ruang Lingkup',
                            'Peer Review Process' => 'Proses Mitra Bestari',
                            'Publication Ethics' => 'Etika Publikasi',
                            'Open Access Policy' => 'Kebijakan Akses Terbuka',
                            'Open Access Statement' => 'Pernyataan Akses Terbuka',
                            'Repository Policy' => 'Kebijakan Repositori',
                            'Indexing' => 'Indeksasi',
                            'Archive Policy' => 'Kebijakan Pengarsipan',
                            'Journal License' => 'Lisensi Jurnal',
                            'Policy of Plagiarism' => 'Kebijakan Plagiarisme',
                            'Article Processing Charge' => 'Biaya Pemrosesan Artikel',
                            'People' => 'Pengelola',
                            'Peer-Reviewers' => 'Mitra Bestari',
                            'Publisher' => 'Penerbit',
                            'Contact' => 'Kontak',
                            'For Author' => 'Untuk Penulis',
                            'Publication Frequency' => 'Frekuensi Publikasi',
                            'Template' => 'Templat',
                            'Contact Us' => 'Hubungi Kami',
                            'Visitors' => 'Pengunjung',
                            'Author Guidelines' => 'Panduan Penulis',
                            'Kontak Us' => 'Hubungi Kami',
                            'Stat Counter' => 'Statistik Pengunjung',
                        ];
                        $teaserContent = str_replace(array_keys($replacements), array_values($replacements), $teaserContent);
                    }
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
                    $blockContent = $block->parsed_content;
                    if (str_contains($blockContent, 'KODE_STATCOUNTER')) {
                        $blockContent = str_replace('KODE_STATCOUNTER', $journal->custom_headers ?? '', $blockContent);
                    }
                    if (app()->getLocale() === 'id') {
                        $replacements = [
                            'About This Journal' => 'Tentang Jurnal Ini',
                            'About the Journal' => 'Tentang Jurnal Ini',
                            'History' => 'Sejarah',
                            'Focus & Scope' => 'Fokus & Ruang Lingkup',
                            'Peer Review Process' => 'Proses Mitra Bestari',
                            'Publication Ethics' => 'Etika Publikasi',
                            'Open Access Policy' => 'Kebijakan Akses Terbuka',
                            'Open Access Statement' => 'Pernyataan Akses Terbuka',
                            'Repository Policy' => 'Kebijakan Repositori',
                            'Indexing' => 'Indeksasi',
                            'Archive Policy' => 'Kebijakan Pengarsipan',
                            'Journal License' => 'Lisensi Jurnal',
                            'Policy of Plagiarism' => 'Kebijakan Plagiarisme',
                            'Article Processing Charge' => 'Biaya Pemrosesan Artikel',
                            'People' => 'Pengelola',
                            'Peer-Reviewers' => 'Mitra Bestari',
                            'Publisher' => 'Penerbit',
                            'Contact' => 'Kontak',
                            'For Author' => 'Untuk Penulis',
                            'Publication Frequency' => 'Frekuensi Publikasi',
                            'Template' => 'Templat',
                            'Contact Us' => 'Hubungi Kami',
                            'Visitors' => 'Pengunjung',
                            'Author Guidelines' => 'Panduan Penulis',
                            'Kontak Us' => 'Hubungi Kami',
                            'Stat Counter' => 'Statistik Pengunjung',
                        ];
                        $blockContent = str_replace(array_keys($replacements), array_values($replacements), $blockContent);
                    }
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
