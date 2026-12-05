@extends('layouts.admin')

@section('title', $isId ? 'Pengaturan Situs' : 'Site Settings')

@section('content')
    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">{{ $isId ? 'Pengaturan Situs' : 'Site Settings' }}</h1>
            <p class="mt-1 text-gray-500">{{ $isId ? 'Konfigurasi pengaturan global, tipografi, dan tema header/footer untuk instalasi IAMJOS Anda.' : 'Configure global settings, typography, and header/footer theme styles for your IAMJOS installation.' }}</p>
        </div>
        <a href="{{ route('admin.site.appearance.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-xl text-sm font-medium hover:bg-gray-50 transition-colors shrink-0">
            <i class="fa-solid fa-layer-group text-indigo-600"></i>
            {{ $isId ? 'Kelola Seksi Portal (Site Appearance)' : 'Manage Portal Sections (Site Appearance)' }}
        </a>
    </div>

    <div class="max-w-7xl mx-auto">
        <!-- Settings Form -->
        <div x-data="{ activeTab: new URLSearchParams(window.location.search).get('tab') || 'general' }">
            <!-- Tabs Navigation -->
            <div class="mb-6 flex flex-wrap gap-2 border-b border-gray-200">
                <button type="button" @click="activeTab = 'general'"
                    :class="{ 'border-indigo-500 text-indigo-600': activeTab === 'general', 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300': activeTab !== 'general' }"
                    class="whitespace-nowrap py-4 px-2 border-b-2 font-medium text-sm transition-colors cursor-pointer">
                    {{ $isId ? 'Pengaturan Umum' : 'General Settings' }}
                </button>
                <button type="button" @click="activeTab = 'theme'"
                    :class="{ 'border-indigo-500 text-indigo-600': activeTab === 'theme', 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300': activeTab !== 'theme' }"
                    class="whitespace-nowrap py-4 px-2 border-b-2 font-medium text-sm transition-colors cursor-pointer inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-palette text-xs"></i>
                    {{ $isId ? 'Tema & Tipografi' : 'Theme & Typography' }}
                </button>
                <button type="button" @click="activeTab = 'whatsapp'"
                    :class="{ 'border-indigo-500 text-indigo-600': activeTab === 'whatsapp', 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300': activeTab !== 'whatsapp' }"
                    class="whitespace-nowrap py-4 px-2 border-b-2 font-medium text-sm transition-colors cursor-pointer">
                    WhatsApp Gateway
                </button>
                <button type="button" @click="activeTab = 'recaptcha'"
                    :class="{ 'border-indigo-500 text-indigo-600': activeTab === 'recaptcha', 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300': activeTab !== 'recaptcha' }"
                    class="whitespace-nowrap py-4 px-2 border-b-2 font-medium text-sm transition-colors cursor-pointer">
                    Google reCAPTCHA
                </button>
            </div>

            <form action="{{ route('admin.site.settings.update') }}" method="POST"
                class="bg-white rounded-2xl border border-gray-200 overflow-hidden shadow-sm">
                @csrf
                <input type="hidden" name="theme_settings_submitted" value="1">

                 <!-- General Tab -->
                <div x-show="activeTab === 'general'" class="animate-fade-in">
                    <div class="p-6 border-b border-gray-100">
                        <h2 class="text-lg font-bold text-gray-900 mb-6">{{ $isId ? 'Konfigurasi Umum' : 'General Configuration' }}</h2>

                        <div class="space-y-6">
                            <!-- Site Title -->
                            <div>
                                <label for="site_title" class="block text-sm font-medium text-gray-700 mb-2">
                                    {{ $isId ? 'Judul Situs' : 'Site Title' }}
                                </label>
                                <input type="text" id="site_title" name="site_title"
                                    value="{{ old('site_title', Settings::site('site_title', '')) }}"
                                    class="w-full px-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                <p class="mt-1 text-xs text-gray-500">{{ $isId ? 'Judul utama yang ditampilkan pada tab browser dan meta tag.' : 'The main title displayed on the browser tab and meta tags.' }}</p>
                            </div>

                            <!-- Site Intro -->
                            <div>
                                <label for="site_intro" class="block text-sm font-medium text-gray-700 mb-2">
                                    {{ $isId ? 'Pengenalan Situs' : 'Site Introduction' }}
                                </label>
                                <textarea id="site_intro" name="site_intro" rows="3"
                                    class="w-full px-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">{{ old('site_intro', Settings::site('site_intro', '')) }}</textarea>
                                <p class="mt-1 text-xs text-gray-500">{{ $isId ? 'Deskripsi singkat yang ditampilkan di halaman beranda portal.' : 'A brief description displayed on the portal homepage.' }}</p>
                            </div>

                            <!-- About Content -->
                            <div>
                                <label for="about_content" class="block text-sm font-medium text-gray-700 mb-2">
                                    {{ $isId ? 'Tentang Situs' : 'About the Site' }}
                                </label>
                                <textarea id="about_content" name="about_content" rows="8"
                                    class="w-full px-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 tinymce-editor">{{ old('about_content', Settings::site('about_content', '')) }}</textarea>
                                <p class="mt-1 text-xs text-gray-500">{{ $isId ? 'Konten HTML kustom untuk halaman tentang portal. Mendukung pemformatan teks kaya.' : 'Custom HTML content for the portal about page. Supports rich text formatting.' }}</p>
                            </div>

                            <!-- Footer Content -->
                            <div>
                                <label for="footer_content" class="block text-sm font-medium text-gray-700 mb-2">
                                    {{ $isId ? 'Konten Footer' : 'Footer Content' }}
                                </label>
                                <textarea id="footer_content" name="footer_content" rows="8"
                                    class="w-full px-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 tinymce-editor">{{ old('footer_content', Settings::site('footer_content', '')) }}</textarea>
                                <p class="mt-1 text-xs text-gray-500">{{ $isId ? 'Konten HTML kustom untuk footer portal. Mendukung pemformatan teks kaya.' : 'Custom HTML content for the portal footer. Supports rich text formatting.' }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-6 border-b border-gray-100">
                        <h2 class="text-lg font-bold text-gray-900 mb-6">{{ $isId ? 'Keamanan & Rute' : 'Security & Routing' }}</h2>

                        <div class="space-y-6">
                            <!-- Min Password Length -->
                            <div>
                                <label for="min_password_length" class="block text-sm font-medium text-gray-700 mb-2">
                                    {{ $isId ? 'Panjang Kata Sandi Minimal' : 'Minimum Password Length' }}
                                </label>
                                <input type="number" id="min_password_length" name="min_password_length" min="6"
                                    max="32"
                                    value="{{ old('min_password_length', Settings::site('min_password_length', 8)) }}"
                                    class="w-full sm:w-1/2 px-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                            </div>

                             <!-- Redirect to Journal -->
                            <div class="flex items-start gap-3 p-4 bg-gray-50 rounded-xl">
                                <input type="checkbox" id="redirect_to_journal" name="redirect_to_journal" value="1"
                                    {{ old('redirect_to_journal', Settings::site('redirect_to_journal', false)) ? 'checked' : '' }}
                                    class="mt-1 w-5 h-5 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                                <label for="redirect_to_journal" class="cursor-pointer">
                                    <span class="block text-sm font-medium text-gray-900">{{ $isId ? 'Alihkan ke Jurnal Tunggal' : 'Redirect to Single Journal' }}</span>
                                    <span class="block text-xs text-gray-500 mt-1">
                                        {{ $isId ? 'Jika diaktifkan dan hanya satu jurnal aktif yang tersedia, pengunjung ke halaman depan portal akan otomatis dialihkan ke jurnal tersebut.' : 'If enabled and only one active journal exists, visitors to the portal home will be automatically redirected to that journal.' }}
                                    </span>
                                </label>
                            </div>

                            <!-- OJS URL Compatibility Mode -->
                            <div class="flex items-start gap-3 p-4 bg-gray-50 rounded-xl border border-gray-200">
                                <input type="checkbox" id="use_ojs_url_format" name="use_ojs_url_format" value="1"
                                    {{ old('use_ojs_url_format', Settings::site('use_ojs_url_format', false)) ? 'checked' : '' }}
                                    class="mt-1 w-5 h-5 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                                <label for="use_ojs_url_format" class="cursor-pointer">
                                    <span class="block text-sm font-medium text-gray-900">{{ $isId ? 'Mode Kompatibilitas URL OJS' : 'OJS URL Compatibility Mode' }}</span>
                                    <span class="block text-xs text-gray-500 mt-1">
                                        {{ $isId ? 'Jika diaktifkan, URL publik akan menggunakan prefix \'index.php\' untuk menjaga kompatibilitas dengan tautan OJS lama yang sudah terdaftar di ISSN/OAI.' : "Jika diaktifkan, URL publik akan menggunakan prefix 'index.php' untuk menjaga kompatibilitas dengan link OJS lama yang sudah terdaftar di ISSN/OAI." }}
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Theme & Typography Tab -->
                <div x-show="activeTab === 'theme'" class="p-6 space-y-8 animate-fade-in-up" style="display: none;">
                    @php
                        $themePresets = $typographyPresets ?? \App\Support\PublicThemeConfig::typographyPresets();
                        $hdrThemes = $headerThemes ?? \App\Support\PublicThemeConfig::headerThemes();
                        $ftrThemes = $footerThemes ?? \App\Support\PublicThemeConfig::footerThemes();
                        $currentTheme = \App\Support\PublicThemeConfig::resolve();
                    @endphp

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 bg-indigo-50/70 border border-indigo-100 rounded-xl">
                        <div>
                            <h2 class="text-sm font-bold text-indigo-900">{{ $isId ? 'Tema Global Portal, Jurnal Publik, & Halaman Auth' : 'Global Theme for Portal, Public Journals & Auth Pages' }}</h2>
                            <p class="text-xs text-indigo-700 mt-0.5">{{ $isId ? 'Berlaku konsisten pada Portal Utama, Halaman Publik Jurnal, serta Form Login, Register, dan Lupa Password.' : 'Applied consistently across Portal Home, Public Journal layouts, and Login, Register & Forgot Password pages.' }}</p>
                        </div>
                        <a href="{{ route('admin.site.appearance.index') }}" class="text-xs font-semibold text-indigo-700 hover:text-indigo-900 underline shrink-0">
                            {{ $isId ? 'Atur Hero, Jurnal & Latest Publications →' : 'Configure Hero, Journals & Latest Publications →' }}
                        </a>
                    </div>

                    {{-- Typography Preset --}}
                    <div>
                        <label for="public_typography_preset" class="block text-sm font-semibold text-gray-800 mb-2">
                            {{ $isId ? 'Preset Tipografi Publik' : 'Public Typography Preset' }}
                        </label>
                        <select id="public_typography_preset" name="public_typography_preset"
                            class="w-full md:w-2/3 px-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                            @foreach($themePresets as $key => $preset)
                                <option value="{{ $key }}" {{ old('public_typography_preset', $currentTheme['typography_preset']) === $key ? 'selected' : '' }}>
                                    {{ $preset['label'] }} — {{ $preset['description'] }}
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1.5 text-xs text-gray-500">{{ $isId ? 'Mengatur pasangan font Sans-Serif (UI/body) dan Serif (heading/editorial) di seluruh halaman publik & auth.' : 'Controls the Sans-Serif (UI/body) and Serif (headings/editorial) font pairing across public & auth pages.' }}</p>
                    </div>

                    {{-- Header & Footer Theme Style + Live Mini Previews (Synced with Brand Colors & Visibility) --}}
                    @php
                        $initHeaderTheme = old('public_header_theme', $currentTheme['header_theme']);
                        $initFooterTheme = old('public_footer_theme', $currentTheme['footer_theme']);
                        $initJournalCoverStyle = old('public_journal_cover_style', $currentTheme['journal_cover_style']);
                        $journalCoverStyles = \App\Support\PublicThemeConfig::journalCoverStyles();
                        $initPrimaryColor = old('public_primary_color', $currentTheme['primary_color']);
                        $initAccentColor = old('public_accent_color', $currentTheme['accent_color']);
                        $initShowBreadcrumb = (bool) old('public_show_header_breadcrumb', $currentTheme['show_header_breadcrumb']);
                        $initShowLang = (bool) old('public_show_header_language', $currentTheme['show_header_language']);
                        $initShowFooterCols = (bool) old('public_show_footer_columns', $currentTheme['show_footer_columns']);
                        $previewPortalName = \App\Facades\Settings::site('site_title', config('app.name'));
                        $previewPortalInitials = strtoupper(substr($previewPortalName ?: 'AP', 0, 2));
                    @endphp
                    <div class="space-y-6"
                         x-data="{
                             headerTheme: @js($initHeaderTheme),
                             footerTheme: @js($initFooterTheme),
                             journalCoverStyle: @js($initJournalCoverStyle),
                             primaryColor: @js($initPrimaryColor),
                             accentColor: @js($initAccentColor),
                             showBreadcrumb: @js($initShowBreadcrumb),
                             showLang: @js($initShowLang),
                             showFooterCols: @js($initShowFooterCols),
                             journalCoverBadgeText() {
                                 const map = {
                                     classic_academic_spine: 'Classic Academic Spine',
                                     modern_stm_editorial: 'Modern STM Editorial',
                                     geometric_scientific_mesh: 'Geometric Scientific Mesh',
                                     minimalist_scholarly_frame: 'Minimalist Scholarly Frame',
                                 };
                                 return map[this.journalCoverStyle] || 'Classic Academic Spine';
                             },
                             safeColor(val, fallback) {
                                 return /^#[0-9A-Fa-f]{6}$/.test((val || '').trim()) ? val.trim() : fallback;
                             },
                             headerTopStyle() {
                                 const p = this.safeColor(this.primaryColor, '#12355b');
                                 if (this.headerTheme === 'light') return 'background-color:#FFFFFF;color:#222222;border-color:#DCDCDC;';
                                 if (this.headerTheme === 'navy') return 'background-color:#12355b;color:#FFFFFF;border-color:#0f2d4d;';
                                 if (this.headerTheme === 'dark') return 'background-color:#1E1E1E;color:#FFFFFF;border-color:#333333;';
                                 return `background-color:${p};color:#FFFFFF;border-color:rgba(0,0,0,0.18);`;
                             },
                             headerBadgeText() {
                                 const p = this.safeColor(this.primaryColor, '#12355b');
                                 if (this.headerTheme === 'light') return 'Light (White)';
                                 if (this.headerTheme === 'navy') return 'Deep Academic Navy';
                                 if (this.headerTheme === 'dark') return 'Dark Charcoal';
                                 return `Brand Primary (${p})`;
                             },
                             footerBoxStyle() {
                                 const p = this.safeColor(this.primaryColor, '#12355b');
                                 if (this.footerTheme === 'light') return 'background-color:#F4F4F4;color:#222222;border-color:#DCDCDC;';
                                 if (this.footerTheme === 'navy') return 'background-color:#12355b;color:#F8FAFC;border-color:#0f2d4d;';
                                 if (this.footerTheme === 'accent') return `background-color:${p};color:#FFFFFF;border-color:rgba(0,0,0,0.18);`;
                                 return 'background-color:#1E1E1E;color:#E5E5E5;border-color:#333333;';
                             },
                             footerBadgeText() {
                                 const p = this.safeColor(this.primaryColor, '#12355b');
                                 if (this.footerTheme === 'light') return 'Crisp Gray Light';
                                 if (this.footerTheme === 'navy') return 'Deep Academic Navy';
                                 if (this.footerTheme === 'accent') return `Brand Primary (${p})`;
                                 return 'Dark Charcoal';
                             }
                         }">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            {{-- Header Theme Style + Live Mini Preview --}}
                            <div class="space-y-3">
                                <div>
                                    <label for="public_header_theme" class="block text-sm font-semibold text-gray-800 mb-2">
                                        {{ $isId ? 'Header Theme Style' : 'Header Theme Style' }}
                                    </label>
                                    <select id="public_header_theme" name="public_header_theme" x-model="headerTheme"
                                        class="w-full px-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                                        @foreach($hdrThemes as $key => $label)
                                            <option value="{{ $key }}" {{ $initHeaderTheme === $key ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Live Mini Preview: Header --}}
                                <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5" data-preview="header-theme">
                                    <div class="flex items-center justify-between text-[11px] text-slate-500">
                                        <span class="font-medium">{{ $isId ? 'Preview Header Portal' : 'Portal Header Preview' }}</span>
                                        <span class="font-semibold text-indigo-700" x-text="headerBadgeText()"></span>
                                    </div>
                                    <div class="rounded-lg border border-slate-200 overflow-hidden shadow-2xs bg-white">
                                        <div class="h-10 px-3 flex items-center justify-between gap-2 border-b transition-colors" :style="headerTopStyle()">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="w-5 h-5 rounded-[2px] text-[9px] font-bold flex items-center justify-center shrink-0 text-white"
                                                      :style="`background-color: ${headerTheme === 'light' ? safeColor(primaryColor, '#12355b') : 'rgba(255,255,255,0.2)'}`">
                                                    {{ $previewPortalInitials }}
                                                </span>
                                                <span class="text-[11px] font-bold truncate">{{ $previewPortalName }}</span>
                                                <div class="hidden sm:flex items-center gap-2 text-[10px] font-semibold ml-1">
                                                    <span class="underline underline-offset-4 decoration-2">Home</span>
                                                    <span class="opacity-75">Journals</span>
                                                    <span class="opacity-75">Search</span>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <span x-show="showLang" class="inline-flex rounded-[2px] overflow-hidden border border-black/15 text-[9px] font-bold">
                                                    <span class="px-1 py-0.5 text-white" :style="`background-color: ${safeColor(primaryColor, '#12355b')}`">EN</span>
                                                    <span class="px-1 py-0.5 bg-white text-slate-700">ID</span>
                                                </span>
                                                <span class="text-[10px] font-semibold">Login</span>
                                            </div>
                                        </div>
                                        <div x-show="showBreadcrumb"
                                             class="px-3 py-1.5 text-[10px] text-white/90 font-medium flex items-center gap-1 transition-all"
                                             :style="`background-color: ${safeColor(primaryColor, '#12355b')}`">
                                            <span>Home</span>
                                            <span class="opacity-60">&rsaquo;</span>
                                            <span class="font-semibold text-white">All Journals</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Footer Theme Style + Live Mini Preview --}}
                            <div class="space-y-3">
                                <div>
                                    <label for="public_footer_theme" class="block text-sm font-semibold text-gray-800 mb-2">
                                        {{ $isId ? 'Footer Theme Style' : 'Footer Theme Style' }}
                                    </label>
                                    <select id="public_footer_theme" name="public_footer_theme" x-model="footerTheme"
                                        class="w-full px-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                                        @foreach($ftrThemes as $key => $label)
                                            <option value="{{ $key }}" {{ $initFooterTheme === $key ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Live Mini Preview: Footer --}}
                                <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5" data-preview="footer-theme">
                                    <div class="flex items-center justify-between text-[11px] text-slate-500">
                                        <span class="font-medium">{{ $isId ? 'Preview Footer Portal' : 'Portal Footer Preview' }}</span>
                                        <span class="font-semibold text-indigo-700" x-text="footerBadgeText()"></span>
                                    </div>
                                    <div class="rounded-lg border overflow-hidden shadow-2xs p-3 transition-colors" :style="footerBoxStyle()">
                                        <div x-show="showFooterCols" class="grid grid-cols-3 gap-2 pb-2 mb-2 border-b text-[10px]"
                                             :style="footerTheme === 'light' ? 'border-color:#DCDCDC;' : 'border-color:rgba(255,255,255,0.16);'">
                                            <div class="min-w-0">
                                                <div class="font-bold truncate">{{ $previewPortalName }}</div>
                                                <div class="opacity-70 text-[9px] leading-snug mt-0.5">Open Access Portal</div>
                                            </div>
                                            <div>
                                                <div class="font-bold text-[9px] uppercase opacity-80 mb-0.5">Explore</div>
                                                <div class="opacity-75 text-[9px] space-y-0.5">
                                                    <div>Journals</div>
                                                    <div>Articles</div>
                                                </div>
                                            </div>
                                            <div>
                                                <div class="font-bold text-[9px] uppercase opacity-80 mb-0.5">Resources</div>
                                                <div class="opacity-75 text-[9px] space-y-0.5">
                                                    <div>For Authors</div>
                                                    <div>Policies</div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex items-center justify-between text-[9px] opacity-85">
                                            <span class="truncate">&copy; {{ date('Y') }} {{ $previewPortalName }}</span>
                                            <span class="px-1.5 py-0.5 rounded-[2px] font-bold text-slate-950 shrink-0"
                                                  :style="`background-color: ${safeColor(accentColor, '#e8a317')}`">IamJOS</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Brand & Accent Colors --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="public_primary_color" class="block text-sm font-semibold text-gray-800 mb-2">
                                    {{ $isId ? 'Warna Utama Brand (Primary)' : 'Primary Brand Color' }}
                                </label>
                                <div class="flex items-center gap-3">
                                    <input type="color" id="public_primary_color_picker"
                                        :value="safeColor(primaryColor, '#12355b')"
                                        @input="primaryColor = $event.target.value"
                                        class="h-11 w-14 rounded-lg border border-gray-200 cursor-pointer p-1 bg-white">
                                    <input type="text" id="public_primary_color" name="public_primary_color"
                                        x-model="primaryColor"
                                        placeholder="#12355b"
                                        class="flex-1 px-4 py-2.5 border border-gray-200 rounded-xl font-mono text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                                <p class="mt-1 text-xs text-gray-500">{{ $isId ? 'Default: #12355b (Deep Academic Navy).' : 'Default: #12355b (Deep Academic Navy).' }}</p>
                            </div>

                            <div>
                                <label for="public_accent_color" class="block text-sm font-semibold text-gray-800 mb-2">
                                    {{ $isId ? 'Warna Aksen (Accent / CTA)' : 'Accent / CTA Color' }}
                                </label>
                                <div class="flex items-center gap-3">
                                    <input type="color" id="public_accent_color_picker"
                                        :value="safeColor(accentColor, '#e8a317')"
                                        @input="accentColor = $event.target.value"
                                        class="h-11 w-14 rounded-lg border border-gray-200 cursor-pointer p-1 bg-white">
                                    <input type="text" id="public_accent_color" name="public_accent_color"
                                        x-model="accentColor"
                                        placeholder="#e8a317"
                                        class="flex-1 px-4 py-2.5 border border-gray-200 rounded-xl font-mono text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                                <p class="mt-1 text-xs text-gray-500">{{ $isId ? 'Default: #e8a317 (Warm Academic Gold).' : 'Default: #e8a317 (Warm Academic Gold).' }}</p>
                            </div>
                        </div>

                        {{-- Default Premium Journal Cover Mock (4 Options + Live Preview) --}}
                        <div class="pt-4 border-t border-gray-100 space-y-3" data-preview="journal-cover-style">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <label for="public_journal_cover_style" class="block text-sm font-semibold text-gray-800">
                                        {{ $isId ? 'Default Premium Mock Cover Jurnal (4 Pilihan)' : 'Default Premium Journal Cover Mock (4 Options)' }}
                                    </label>
                                    <p class="text-xs text-gray-500 mt-0.5">
                                        {{ $isId ? 'Tampil otomatis sebagai sampul ilmiah premium pada jurnal yang belum mengunggah gambar thumbnail/cover.' : 'Automatically rendered as a scholarly cover on journals without an uploaded thumbnail image.' }}
                                    </p>
                                </div>
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-100 shrink-0"
                                      x-text="journalCoverBadgeText()"></span>
                            </div>

                            <select id="public_journal_cover_style" name="public_journal_cover_style" x-model="journalCoverStyle"
                                class="w-full md:w-2/3 px-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                                @foreach($journalCoverStyles as $coverKey => $coverLabel)
                                    <option value="{{ $coverKey }}" {{ $initJournalCoverStyle === $coverKey ? 'selected' : '' }}>
                                        {{ $coverLabel }}
                                    </option>
                                @endforeach
                            </select>

                            {{-- Live Preview Grid (3 Sample Journals) --}}
                            <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl">
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <template x-for="sample in [
                                        { abbr: 'IT-AIDSC', title: 'Indonesian Transactions on Artificial Intelligence & Data Science', issn: 'e-ISSN 2987-1120' },
                                        { abbr: 'IT-CNCC', title: 'Indonesian Transactions on Computer Networks & Cloud Computing', issn: 'e-ISSN 2987-1139' },
                                        { abbr: 'IT-CSE', title: 'Indonesian Transactions on Computer Science & Engineering', issn: 'e-ISSN 2987-1147' }
                                    ]" :key="sample.abbr">
                                        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden flex flex-col">
                                            <div class="bg-[#F4F4F4] border-b border-slate-200 p-3 flex items-center justify-center">
                                                {{-- 1. Classic Academic Spine --}}
                                                <template x-if="journalCoverStyle === 'classic_academic_spine'">
                                                    <div class="w-24 aspect-[3/4] rounded-[3px] shadow-xs overflow-hidden flex text-white text-left relative border border-black/15"
                                                         :style="`background-color: ${safeColor(primaryColor, '#12355b')}`">
                                                        <div class="w-1.5 shrink-0" :style="`background-color: ${safeColor(accentColor, '#e8a317')}`"></div>
                                                        <div class="flex-1 p-2 flex flex-col justify-between min-w-0">
                                                            <div class="text-[7px] font-bold uppercase tracking-wider text-white/80">OPEN ACCESS</div>
                                                            <div class="my-auto">
                                                                <div class="text-[11px] font-serif font-bold leading-tight truncate" x-text="sample.abbr"></div>
                                                                <div class="text-[7.5px] text-white/85 leading-snug mt-0.5 line-clamp-3" x-text="sample.title"></div>
                                                            </div>
                                                            <div class="pt-1 border-t border-white/20 text-[6.5px] font-mono text-white/75 truncate" x-text="sample.issn"></div>
                                                        </div>
                                                    </div>
                                                </template>

                                                {{-- 2. Modern STM Editorial --}}
                                                <template x-if="journalCoverStyle === 'modern_stm_editorial'">
                                                    <div class="w-24 aspect-[3/4] rounded-[3px] bg-white border border-slate-300 shadow-xs overflow-hidden flex flex-col text-left">
                                                        <div class="px-2 py-1.5 text-white" :style="`background-color: ${safeColor(primaryColor, '#12355b')}`">
                                                            <div class="text-[6.5px] font-bold uppercase tracking-wider opacity-85">OPEN ACCESS</div>
                                                            <div class="text-[10px] font-extrabold leading-none mt-0.5 truncate" x-text="sample.abbr"></div>
                                                        </div>
                                                        <div class="h-[2.5px] w-full" :style="`background-color: ${safeColor(accentColor, '#e8a317')}`"></div>
                                                        <div class="p-2 flex-1 flex flex-col justify-between bg-slate-50/40">
                                                            <div class="text-[8px] font-serif font-bold text-slate-800 leading-snug line-clamp-3" x-text="sample.title"></div>
                                                            <div class="pt-1 border-t border-slate-200 text-[6.5px] font-mono text-slate-500 truncate" x-text="sample.issn"></div>
                                                        </div>
                                                    </div>
                                                </template>

                                                {{-- 3. Geometric Scientific Mesh --}}
                                                <template x-if="journalCoverStyle === 'geometric_scientific_mesh'">
                                                    <div class="w-24 aspect-[3/4] rounded-[3px] shadow-xs overflow-hidden flex flex-col justify-between p-2 text-white text-left relative border border-black/15"
                                                         :style="`background: linear-gradient(145deg, #0b2239 0%, ${safeColor(primaryColor, '#12355b')} 65%, #164e63 100%)`">
                                                        <div class="absolute inset-0 pointer-events-none opacity-25"
                                                             style="background-image: linear-gradient(to right, rgba(255,255,255,0.35) 1px, transparent 1px), linear-gradient(to bottom, rgba(255,255,255,0.35) 1px, transparent 1px); background-size: 12px 12px;"></div>
                                                        <div class="relative z-10">
                                                            <span class="text-[6.5px] font-bold uppercase px-1 py-0.5 rounded-[2px] text-slate-950"
                                                                  :style="`background-color: ${safeColor(accentColor, '#e8a317')}`">JOURNAL</span>
                                                        </div>
                                                        <div class="relative z-10 my-auto">
                                                            <div class="text-xs font-extrabold leading-none mb-1 truncate" x-text="sample.abbr"></div>
                                                            <div class="w-6 h-[2px] mb-1" :style="`background-color: ${safeColor(accentColor, '#e8a317')}`"></div>
                                                            <div class="text-[7.5px] leading-snug text-white/90 line-clamp-3" x-text="sample.title"></div>
                                                        </div>
                                                        <div class="relative z-10 text-[6.5px] font-mono text-white/75 truncate" x-text="sample.issn"></div>
                                                    </div>
                                                </template>

                                                {{-- 4. Minimalist Scholarly Frame --}}
                                                <template x-if="journalCoverStyle === 'minimalist_scholarly_frame'">
                                                    <div class="w-24 aspect-[3/4] rounded-[3px] bg-[#FAF8F4] border border-[#D8D2C5] shadow-xs p-1 flex">
                                                        <div class="flex-1 border border-[#C6BEB0] p-1.5 flex flex-col justify-between text-center min-w-0">
                                                            <div class="space-y-1">
                                                                <div class="text-[6.5px] font-bold uppercase tracking-wider" :style="`color: ${safeColor(primaryColor, '#12355b')}`">PEER-REVIEWED</div>
                                                                <div class="w-6 h-[1.5px] mx-auto" :style="`background-color: ${safeColor(accentColor, '#e8a317')}`"></div>
                                                            </div>
                                                            <div class="my-auto">
                                                                <div class="text-[10px] font-serif font-bold truncate" :style="`color: ${safeColor(primaryColor, '#12355b')}`" x-text="sample.abbr"></div>
                                                                <div class="text-[7.5px] font-serif text-slate-700 leading-snug mt-0.5 line-clamp-3" x-text="sample.title"></div>
                                                            </div>
                                                            <div class="text-[6.5px] font-mono text-slate-500 border-t border-[#E2DDD3] pt-0.5 truncate" x-text="sample.issn"></div>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                            <div class="px-2.5 py-2 text-[11px] font-semibold text-slate-700 truncate" x-text="sample.title"></div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        {{-- Header & Footer Visibility Controls --}}
                        <div class="pt-4 border-t border-gray-100 space-y-3">
                            <h3 class="text-sm font-semibold text-gray-900">{{ $isId ? 'Kontrol Visibilitas Elemen Header & Footer' : 'Header & Footer Element Visibility' }}</h3>

                            <label class="flex items-start gap-3 p-3.5 bg-gray-50 rounded-xl cursor-pointer">
                                <input type="checkbox" name="public_show_header_breadcrumb" value="1"
                                    x-model="showBreadcrumb"
                                    {{ $initShowBreadcrumb ? 'checked' : '' }}
                                    class="mt-0.5 w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                                <span>
                                    <span class="block text-sm font-medium text-gray-900">{{ $isId ? 'Tampilkan Breadcrumb Bar pada Header Portal' : 'Show Breadcrumb Bar in Portal Header' }}</span>
                                    <span class="block text-xs text-gray-500">{{ $isId ? 'Menampilkan pita breadcrumb berwarna primer di bawah Main Top Bar.' : 'Displays the primary-colored breadcrumb bar beneath the Main Top Bar.' }}</span>
                                </span>
                            </label>

                            <label class="flex items-start gap-3 p-3.5 bg-gray-50 rounded-xl cursor-pointer">
                                <input type="checkbox" name="public_show_header_language" value="1"
                                    x-model="showLang"
                                    {{ $initShowLang ? 'checked' : '' }}
                                    class="mt-0.5 w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                                <span>
                                    <span class="block text-sm font-medium text-gray-900">{{ $isId ? 'Tampilkan Pengalih Bahasa (EN | ID) di Header' : 'Show Language Switcher (EN | ID) in Header' }}</span>
                                    <span class="block text-xs text-gray-500">{{ $isId ? 'Memungkinkan pengunjung mengganti bahasa antarmuka publik langsung dari navbar.' : 'Allows visitors to switch public UI language directly from the navbar.' }}</span>
                                </span>
                            </label>

                            <label class="flex items-start gap-3 p-3.5 bg-gray-50 rounded-xl cursor-pointer">
                                <input type="checkbox" name="public_show_footer_columns" value="1"
                                    x-model="showFooterCols"
                                    {{ $initShowFooterCols ? 'checked' : '' }}
                                    class="mt-0.5 w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                                <span>
                                    <span class="block text-sm font-medium text-gray-900">{{ $isId ? 'Tampilkan Kolom Navigasi Multi-Kolom di Footer' : 'Show Multi-Column Navigation Grid in Footer' }}</span>
                                    <span class="block text-xs text-gray-500">{{ $isId ? 'Nonaktifkan jika Anda hanya ingin menampilkan konten footer kustom dan baris hak cipta.' : 'Disable if you only want to show custom footer HTML and the copyright bar.' }}</span>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- WhatsApp Tab -->
                <div x-show="activeTab === 'whatsapp'" class="p-6 space-y-6 animate-fade-in-up" style="display: none;">

                    <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6">
                        <div class="flex">
                            <div class="ml-3">
                                <p class="text-sm text-blue-700">
                                    {{ $isId ? 'Konfigurasikan penyedia WhatsApp Gateway Anda di sini. Pengaturan ini akan digunakan untuk mengirimkan notifikasi otomatis (Tanda Terima Naskah, LoA, dll).' : 'Configure your WhatsApp Gateway provider here. These settings will be used to send automated notifications (Submission Ack, LoA, etc.).' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-6">
                        <div>
                            <label for="wa_api_url" class="block text-sm font-medium text-gray-700 mb-2">
                                {{ $isId ? 'Tautan API Gateway' : 'Gateway API Link' }}
                            </label>
                            <input id="wa_api_url" name="wa_api_url" type="url"
                                class="w-full px-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                                value="{{ old('wa_api_url', Settings::site('wa_api_url', '')) }}"
                                placeholder="https://api.wa-gateway.com/v1/send">
                            @error('wa_api_url')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="wa_sender_number" class="block text-sm font-medium text-gray-700 mb-2">
                                {{ $isId ? 'Nomor WhatsApp' : 'WhatsApp Number' }}
                            </label>
                            <input id="wa_sender_number" name="wa_sender_number" type="text"
                                class="w-full px-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                                value="{{ old('wa_sender_number', Settings::site('wa_sender_number', '')) }}"
                                placeholder="628123456789">
                            <p class="mt-1 text-xs text-gray-500">{{ $isId ? 'Format: 628xxx (termasuk kode negara).' : 'Format: 628xxx (Country code included).' }}</p>
                            @error('wa_sender_number')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="wa_device_id" class="block text-sm font-medium text-gray-700 mb-2">
                                {{ $isId ? 'ID Perangkat / Token API' : 'Device ID / API Token' }}
                            </label>
                            <input id="wa_device_id" name="wa_device_id" type="text"
                                class="w-full px-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 font-mono"
                                value="{{ old('wa_device_id', Settings::site('wa_device_id', '')) }}">
                            @error('wa_device_id')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- reCAPTCHA Tab -->
                <div x-show="activeTab === 'recaptcha'" class="p-6 space-y-6 animate-fade-in-up" style="display: none;">

                    <div class="bg-indigo-50 border-l-4 border-indigo-500 p-4 mb-6">
                        <div class="flex">
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-indigo-800">{{ $isId ? 'Konfigurasi Google reCAPTCHA Global' : 'Global Google reCAPTCHA Configuration' }}</h3>
                                <div class="mt-2 text-sm text-indigo-700">
                                    <p>{{ $isId ? 'Konfigurasikan kunci Google reCAPTCHA v2 di sini. Kunci-kunci ini akan digunakan secara global di semua jurnal. Setiap jurnal dapat mengaktifkan/menonaktifkan fitur ini, namun mereka tetap menggunakan kunci bersama ini.' : 'Configure Google reCAPTCHA v2 keys here. These keys will be used globally across all journals. Individual journals can enable/disable the feature, but they will use these shared keys.' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="recaptcha_site_key" class="block text-sm font-medium text-gray-700 mb-2">
                                {{ $isId ? 'Kunci Situs (Site Key)' : 'Site Key' }}
                            </label>
                            <input id="recaptcha_site_key" name="recaptcha_site_key" type="text"
                                class="w-full px-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 font-mono"
                                value="{{ old('recaptcha_site_key', Settings::site('recaptcha_site_key', '')) }}"
                                placeholder="6LeIxAcTAAAAAJcZZZZZZZZZZZZZZZZZZZZZZZZ">
                            <p class="mt-1 text-xs text-gray-500">{{ $isId ? 'Kunci publik yang digunakan dalam kode HTML.' : 'Public key used in the HTML code.' }}</p>
                            @error('recaptcha_site_key')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="recaptcha_secret_key" class="block text-sm font-medium text-gray-700 mb-2">
                                {{ $isId ? 'Kunci Rahasia (Secret Key)' : 'Secret Key' }}
                            </label>
                            <input id="recaptcha_secret_key" name="recaptcha_secret_key" type="text"
                                class="w-full px-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 font-mono"
                                value="{{ old('recaptcha_secret_key', Settings::site('recaptcha_secret_key', '')) }}"
                                placeholder="6LeIxAcTAAAAAGG-vFI1TnRWxXXXXXXXXXXXXXXX">
                            <p class="mt-1 text-xs text-gray-500">{{ $isId ? 'Kunci privat untuk validasi sisi server.' : 'Private key for server-side validation.' }}</p>
                            @error('recaptcha_secret_key')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="p-6 bg-gray-50 flex items-center justify-end">
                    <button type="submit"
                        class="inline-flex items-center gap-2 px-6 py-2.5 bg-indigo-600 text-white rounded-xl font-medium shadow-lg shadow-indigo-500/25 hover:bg-indigo-700 hover:shadow-indigo-500/40 transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        {{ $isId ? 'Simpan Pengaturan' : 'Save Settings' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/vendors/plugins/tinymce/tinymce.min.js') }}"></script>
    <script>
        // TinyMCE initialization
        tinymce.init({
            selector: '#footer_content, #about_content',
            height: 350,
            menubar: false,
            plugins: 'lists link image table code autoresize',
            toolbar: 'undo redo | styles | bold italic underline | alignleft aligncenter alignright | bullist numlist | table link image | code',
            branding: false,
            license_key: 'gpl',
            body_class: 'prose prose-slate max-w-none text-slate-700 leading-relaxed text-justify p-4',
            content_css: '{{ Vite::asset("resources/css/app.css") }}',
            images_upload_handler: (blobInfo, progress) => new Promise((resolve, reject) => {
                const xhr = new XMLHttpRequest();
                xhr.withCredentials = false;
                xhr.open('POST', '{{ route('profile.upload.image') }}');
                xhr.setRequestHeader('X-CSRF-TOKEN', '{{ csrf_token() }}');

                xhr.upload.onprogress = (e) => {
                    progress(e.loaded / e.total * 100);
                };

                xhr.onload = () => {
                    if (xhr.status === 403) {
                        reject({
                            message: 'HTTP Error: ' + xhr.status,
                            remove: true
                        });
                        return;
                    }

                    if (xhr.status < 200 || xhr.status >= 300) {
                        reject('HTTP Error: ' + xhr.status);
                        return;
                    }

                    const json = JSON.parse(xhr.responseText);

                    if (!json || typeof json.location != 'string') {
                        reject('Invalid JSON: ' + xhr.responseText);
                        return;
                    }

                    resolve(json.location);
                };

                xhr.onerror = () => {
                    reject('Image upload failed due to a XHR Transport error. Code: ' + xhr.status);
                };

                const formData = new FormData();
                formData.append('file', blobInfo.blob(), blobInfo.filename());

                xhr.send(formData);
            })
        });
    </script>
@endpush
