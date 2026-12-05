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

                    {{-- Header & Footer Theme Style --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="public_header_theme" class="block text-sm font-semibold text-gray-800 mb-2">
                                {{ $isId ? 'Header Theme Style' : 'Header Theme Style' }}
                            </label>
                            <select id="public_header_theme" name="public_header_theme"
                                class="w-full px-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                @foreach($hdrThemes as $key => $label)
                                    <option value="{{ $key }}" {{ old('public_header_theme', $currentTheme['header_theme']) === $key ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="public_footer_theme" class="block text-sm font-semibold text-gray-800 mb-2">
                                {{ $isId ? 'Footer Theme Style' : 'Footer Theme Style' }}
                            </label>
                            <select id="public_footer_theme" name="public_footer_theme"
                                class="w-full px-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                @foreach($ftrThemes as $key => $label)
                                    <option value="{{ $key }}" {{ old('public_footer_theme', $currentTheme['footer_theme']) === $key ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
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
                                    value="{{ old('public_primary_color', $currentTheme['primary_color']) }}"
                                    oninput="document.getElementById('public_primary_color').value = this.value"
                                    class="h-11 w-14 rounded-lg border border-gray-200 cursor-pointer p-1 bg-white">
                                <input type="text" id="public_primary_color" name="public_primary_color"
                                    value="{{ old('public_primary_color', $currentTheme['primary_color']) }}"
                                    oninput="if(/^#[0-9A-Fa-f]{6}$/.test(this.value)) document.getElementById('public_primary_color_picker').value = this.value"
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
                                    value="{{ old('public_accent_color', $currentTheme['accent_color']) }}"
                                    oninput="document.getElementById('public_accent_color').value = this.value"
                                    class="h-11 w-14 rounded-lg border border-gray-200 cursor-pointer p-1 bg-white">
                                <input type="text" id="public_accent_color" name="public_accent_color"
                                    value="{{ old('public_accent_color', $currentTheme['accent_color']) }}"
                                    oninput="if(/^#[0-9A-Fa-f]{6}$/.test(this.value)) document.getElementById('public_accent_color_picker').value = this.value"
                                    placeholder="#e8a317"
                                    class="flex-1 px-4 py-2.5 border border-gray-200 rounded-xl font-mono text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                            </div>
                            <p class="mt-1 text-xs text-gray-500">{{ $isId ? 'Default: #e8a317 (Warm Academic Gold).' : 'Default: #e8a317 (Warm Academic Gold).' }}</p>
                        </div>
                    </div>

                    {{-- Header & Footer Visibility Controls --}}
                    <div class="pt-4 border-t border-gray-100 space-y-3">
                        <h3 class="text-sm font-semibold text-gray-900">{{ $isId ? 'Kontrol Visibilitas Elemen Header & Footer' : 'Header & Footer Element Visibility' }}</h3>

                        <label class="flex items-start gap-3 p-3.5 bg-gray-50 rounded-xl cursor-pointer">
                            <input type="checkbox" name="public_show_header_breadcrumb" value="1"
                                {{ old('public_show_header_breadcrumb', $currentTheme['show_header_breadcrumb']) ? 'checked' : '' }}
                                class="mt-0.5 w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                            <span>
                                <span class="block text-sm font-medium text-gray-900">{{ $isId ? 'Tampilkan Breadcrumb Bar pada Header Portal' : 'Show Breadcrumb Bar in Portal Header' }}</span>
                                <span class="block text-xs text-gray-500">{{ $isId ? 'Menampilkan pita breadcrumb berwarna primer di bawah Main Top Bar.' : 'Displays the primary-colored breadcrumb bar beneath the Main Top Bar.' }}</span>
                            </span>
                        </label>

                        <label class="flex items-start gap-3 p-3.5 bg-gray-50 rounded-xl cursor-pointer">
                            <input type="checkbox" name="public_show_header_language" value="1"
                                {{ old('public_show_header_language', $currentTheme['show_header_language']) ? 'checked' : '' }}
                                class="mt-0.5 w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                            <span>
                                <span class="block text-sm font-medium text-gray-900">{{ $isId ? 'Tampilkan Pengalih Bahasa (EN | ID) di Header' : 'Show Language Switcher (EN | ID) in Header' }}</span>
                                <span class="block text-xs text-gray-500">{{ $isId ? 'Memungkinkan pengunjung mengganti bahasa antarmuka publik langsung dari navbar.' : 'Allows visitors to switch public UI language directly from the navbar.' }}</span>
                            </span>
                        </label>

                        <label class="flex items-start gap-3 p-3.5 bg-gray-50 rounded-xl cursor-pointer">
                            <input type="checkbox" name="public_show_footer_columns" value="1"
                                {{ old('public_show_footer_columns', $currentTheme['show_footer_columns']) ? 'checked' : '' }}
                                class="mt-0.5 w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                            <span>
                                <span class="block text-sm font-medium text-gray-900">{{ $isId ? 'Tampilkan Kolom Navigasi Multi-Kolom di Footer' : 'Show Multi-Column Navigation Grid in Footer' }}</span>
                                <span class="block text-xs text-gray-500">{{ $isId ? 'Nonaktifkan jika Anda hanya ingin menampilkan konten footer kustom dan baris hak cipta.' : 'Disable if you only want to show custom footer HTML and the copyright bar.' }}</span>
                            </span>
                        </label>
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
