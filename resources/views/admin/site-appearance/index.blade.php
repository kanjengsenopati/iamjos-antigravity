@extends('layouts.admin')

@section('title', $isId ? 'Tampilan Situs - Pembuat Halaman' : 'Site Appearance - Page Builder')

@section('content')
@php
    $inputClass = 'w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 placeholder:text-slate-400 shadow-2xs transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none';
    $selectClass = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-2xs transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none';
@endphp
<div class="min-h-screen bg-gray-50" x-data="pageBuilder()">
    {{-- Header --}}
    <div class="bg-white border-b border-gray-200 sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">{{ $isId ? 'Pembuat Halaman' : 'Page Builder' }}</h1>
                    <p class="text-sm text-gray-500">{{ $isId ? 'Sesuaikan halaman arahan portal Anda' : 'Customize your portal landing page' }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('admin.site.settings.form') }}?tab=theme"
                       class="inline-flex items-center px-4 py-2 border border-indigo-200 text-sm font-medium rounded-lg text-indigo-700 bg-indigo-50 hover:bg-indigo-100 cursor-pointer">
                        <i class="fa-solid fa-palette mr-2"></i>
                        {{ $isId ? 'Tema & Tipografi' : 'Theme & Typography' }}
                    </a>
                    <a href="{{ route('portal.home') }}" target="_blank"
                       class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50 cursor-pointer">
                        <i class="fa-solid fa-external-link-alt mr-2"></i>
                        {{ $isId ? 'Pratinjau Portal' : 'Preview Portal' }}
                    </a>
                    <button @click="saveOrder()"
                            class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg text-white bg-indigo-600 hover:bg-indigo-700 cursor-pointer"
                            :disabled="!hasChanges">
                        <i class="fa-solid fa-save mr-2"></i>
                        {{ $isId ? 'Simpan Perubahan' : 'Save Changes' }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Content --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {{-- Success Message --}}
        @if(session('success'))
            <div class="mb-6 bg-green-50 border border-green-200 rounded-lg p-4">
                <div class="flex items-center">
                    <i class="fa-solid fa-check-circle text-green-500 mr-3"></i>
                    <span class="text-green-800">{{ __(session('success')) }}</span>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            {{-- Left Column: Block Manager (2/3) --}}
            <div class="lg:col-span-2 space-y-6">
                {{-- Active Blocks --}}
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center justify-between mb-6">
                        <div>
                            <h2 class="text-lg font-bold text-gray-900">{{ $isId ? 'Bagian Aktif' : 'Active Sections' }}</h2>
                            <p class="text-sm text-gray-500">{{ $isId ? 'Geser untuk mengurutkan • Klik sakelar untuk menonaktifkan' : 'Drag to reorder • Click toggle to disable' }}</p>
                        </div>
                        <span class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded-full">
                            <span x-text="activeBlocks.length"></span> {{ $isId ? 'Aktif' : 'Active' }}
                        </span>
                    </div>

                    {{-- Sortable List --}}
                    <div id="active-blocks" class="space-y-3">
                        @foreach($blocks->where('is_active', true) as $block)
                            <div class="block-item bg-gray-50 rounded-lg p-4 border-2 border-transparent hover:border-indigo-200 cursor-move transition-all"
                                 data-id="{{ $block->id }}"
                                 data-key="{{ $block->key }}">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-4">
                                        {{-- Drag Handle --}}
                                        <div class="drag-handle text-gray-400 hover:text-gray-600">
                                            <i class="fa-solid fa-grip-vertical text-lg"></i>
                                        </div>
                                        
                                        {{-- Block Icon --}}
                                        <div class="w-10 h-10 rounded-lg bg-indigo-100 flex items-center justify-center">
                                            <i class="{{ $block->icon ?? 'fa-solid fa-cube' }} text-indigo-600"></i>
                                        </div>
                                        
                                        {{-- Block Info --}}
                                        <div>
                                            <h3 class="font-semibold text-gray-900">{{ $block->title }}</h3>
                                            <p class="text-sm text-gray-500">{{ $block->description }}</p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-3">
                                        {{-- Edit Button - Wide Modal for main blocks, full page for indexing_partners/custom_html --}}
                                        @if(in_array($block->key, ['indexing_partners', 'custom_html']))
                                            <a href="{{ route('admin.site.appearance.edit', $block) }}"
                                               class="p-2 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors cursor-pointer"
                                               title="{{ $isId ? 'Konfigurasi' : 'Configure' }}">
                                                <i class="fa-solid fa-cog"></i>
                                            </a>
                                        @else
                                            <button type="button" @click="editBlock({{ $block->id }})"
                                                    class="p-2 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors cursor-pointer"
                                                    title="{{ $isId ? 'Konfigurasi' : 'Configure' }}">
                                                <i class="fa-solid fa-cog"></i>
                                            </button>
                                        @endif

                                        {{-- Toggle Switch --}}
                                        <button @click="toggleBlock({{ $block->id }})"
                                                class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none bg-indigo-600"
                                                title="{{ $isId ? 'Alihkan Status Aktif' : 'Toggle Active' }}">
                                            <span class="translate-x-5 pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"></span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Inactive Blocks --}}
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center justify-between mb-6">
                        <div>
                            <h2 class="text-lg font-bold text-gray-900">{{ $isId ? 'Bagian yang Tersedia' : 'Available Sections' }}</h2>
                            <p class="text-sm text-gray-500">{{ $isId ? 'Aktifkan bagian-bagian ini untuk menambahkannya ke portal Anda' : 'Enable these sections to add them to your portal' }}</p>
                        </div>
                        <span class="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded-full">
                            {{ $blocks->where('is_active', false)->count() }} {{ $isId ? 'Dinonaktifkan' : 'Disabled' }}
                        </span>
                    </div>

                    <div id="inactive-blocks" class="space-y-3">
                        @foreach($blocks->where('is_active', false) as $block)
                            <div class="block-item bg-gray-50 rounded-lg p-4 border border-gray-200 opacity-60 hover:opacity-100 transition-all"
                                 data-id="{{ $block->id }}"
                                 data-key="{{ $block->key }}">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-4">
                                        {{-- Block Icon --}}
                                        <div class="w-10 h-10 rounded-lg bg-gray-200 flex items-center justify-center">
                                            <i class="{{ $block->icon ?? 'fa-solid fa-cube' }} text-gray-500"></i>
                                        </div>
                                        
                                        {{-- Block Info --}}
                                        <div>
                                            <h3 class="font-semibold text-gray-700">{{ $block->title }}</h3>
                                            <p class="text-sm text-gray-500">{{ $block->description }}</p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-3">
                                        {{-- Edit Button - Wide Modal for main blocks, full page for indexing_partners/custom_html --}}
                                        @if(in_array($block->key, ['indexing_partners', 'custom_html']))
                                            <a href="{{ route('admin.site.appearance.edit', $block) }}"
                                               class="p-2 text-gray-400 hover:text-gray-600 rounded-lg cursor-pointer">
                                                <i class="fa-solid fa-cog"></i>
                                            </a>
                                        @else
                                            <button type="button" @click="editBlock({{ $block->id }})"
                                                    class="p-2 text-gray-400 hover:text-gray-600 rounded-lg cursor-pointer">
                                                <i class="fa-solid fa-cog"></i>
                                            </button>
                                        @endif

                                        {{-- Enable Button --}}
                                        <button @click="toggleBlock({{ $block->id }})"
                                                class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out bg-gray-200"
                                                title="{{ $isId ? 'Aktifkan' : 'Enable' }}">
                                            <span class="translate-x-0 pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"></span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Right Column: Preview / Help (1/3) --}}
            <div class="space-y-6">
                {{-- Quick Preview --}}
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">
                        <i class="fa-solid fa-eye mr-2 text-indigo-500"></i>
                        {{ $isId ? 'Tata Letak Saat Ini' : 'Current Layout' }}
                    </h3>
                    <div class="space-y-2" id="preview-list">
                        @foreach($blocks->where('is_active', true)->sortBy('sort_order') as $index => $block)
                            <div class="flex items-center gap-3 p-2 bg-gray-50 rounded-lg text-sm">
                                <span class="w-6 h-6 rounded bg-indigo-100 text-indigo-600 flex items-center justify-center text-xs font-bold">
                                    {{ $index + 1 }}
                                </span>
                                <i class="{{ $block->icon }} text-gray-400"></i>
                                <span class="text-gray-700">{{ $block->title }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Help Card --}}
                <div class="bg-gradient-to-br from-indigo-50 to-purple-600 rounded-xl p-6 text-white" style="background: linear-gradient(to right, #4f46e5, #9333ea); color: white;">
                    <h3 class="font-bold mb-3">
                        <i class="fa-solid fa-lightbulb mr-2"></i>
                        Tips
                    </h3>
                    <ul class="space-y-2 text-sm text-indigo-100">
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-check mt-1"></i>
                            <span>{{ $isId ? 'Geser blok untuk menyusun ulang di portal Anda' : 'Drag blocks to reorder them on your portal' }}</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-check mt-1"></i>
                            <span>{{ $isId ? 'Klik ikon roda gigi untuk menyesuaikan setiap blok' : 'Click the gear icon to customize each block' }}</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-check mt-1"></i>
                            <span>{{ $isId ? 'Alihkan sakelar untuk menampilkan/menyembunyikan bagian' : 'Toggle switches to show/hide sections' }}</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-check mt-1"></i>
                            <span>{{ $isId ? 'Perubahan disimpan secara otomatis' : 'Changes are saved automatically' }}</span>
                        </li>
                    </ul>
                </div>

                {{-- Block Categories --}}
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wider mb-4">{{ $isId ? 'Kategori' : 'Categories' }}</h3>
                    <div class="space-y-2">
                        @foreach($blocksByCategory as $category => $categoryBlocks)
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-600 capitalize">{{ $category }}</span>
                                <span class="text-xs bg-gray-100 text-gray-500 px-2 py-0.5 rounded-full">
                                    {{ $categoryBlocks->count() }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Block Configuration Modal (Wide 2-Column Mode for Main Blocks) --}}
    <div x-show="showConfigModal" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         @keydown.escape.window="closeModal()">
        <div class="flex items-center justify-center min-h-screen px-4 py-4 sm:py-6">
            {{-- Backdrop --}}
            <div class="fixed inset-0 bg-slate-900/55 backdrop-blur-[2px] transition-opacity" @click="closeModal()"></div>

            {{-- Modal Box (Wide 6xl for 4 main blocks, 4xl for others) --}}
            <div class="relative bg-white rounded-2xl shadow-2xl border border-slate-200 w-full mx-auto overflow-hidden transition-all"
                 :class="isWideModal() ? 'max-w-6xl' : 'max-w-4xl'">
                {{-- Header --}}
                <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-b border-slate-200 bg-slate-50/80">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-indigo-50 border border-indigo-100 text-indigo-600 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-sliders"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-base font-bold text-slate-900 truncate" x-text="currentBlock?.title || '{{ $isId ? 'Konfigurasi Blok' : 'Block Configuration' }}'"></h3>
                            <p class="text-xs text-slate-500 truncate" x-text="currentBlock?.description"></p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        {{-- Inline Save Success Toast (stays inside Wide Modal) --}}
                        <div x-show="modalSavedMessage" x-transition
                             class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold">
                            <i class="fa-solid fa-circle-check"></i>
                            <span x-text="modalSavedMessage"></span>
                        </div>
                        {{-- Inline Save Error Toast --}}
                        <div x-show="modalErrorMessage" x-transition
                             class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs font-semibold">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <span x-text="modalErrorMessage"></span>
                        </div>
                        {{-- Active Toggle in Modal Header --}}
                        <template x-if="currentBlock">
                            <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700 cursor-pointer">
                                <input type="checkbox" x-model="currentBlock.is_active"
                                       class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span>{{ $isId ? 'Aktif di Portal' : 'Active on Portal' }}</span>
                            </label>
                        </template>
                        <button type="button" @click="closeModal()"
                                class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-500 hover:text-slate-700 hover:bg-slate-50 flex items-center justify-center cursor-pointer"
                                title="{{ $isId ? 'Tutup' : 'Close' }}">
                            <i class="fa-solid fa-times"></i>
                        </button>
                    </div>
                </div>

                {{-- Body --}}
                <div class="p-5 sm:p-6 max-h-[78vh] overflow-y-auto">
                    <div x-show="loadingConfig" class="text-center py-12">
                        <i class="fa-solid fa-spinner fa-spin text-2xl text-indigo-500"></i>
                        <p class="text-sm text-slate-500 mt-2">{{ $isId ? 'Memuat konfigurasi...' : 'Loading configuration...' }}</p>
                    </div>

                    <div x-show="!loadingConfig && currentBlock">
                        {{-- ================================================================= --}}
                        {{-- 1. HERO SEARCH BLOCK — WIDE 2-COLUMN LAYOUT WITH LIVE PREVIEWS    --}}
                        {{-- ================================================================= --}}
                        <template x-if="currentBlock?.key === 'hero_search'">
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
                                {{-- LEFT COLUMN: Visual Settings & Mini Previews Beneath Each Control --}}
                                <div class="space-y-4">
                                    <div class="text-xs font-bold uppercase tracking-tight text-indigo-700 flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                                        {{ $isId ? 'Pengaturan Visual & Preview Langsung' : 'Visual Settings & Live Previews' }}
                                    </div>

                                    {{-- Hero Background Theme + Mini Preview Beneath --}}
                                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2.5">
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $isId ? 'Theme Latar Hero (4 Opsi Default)' : 'Hero Background Theme (4 Default Options)' }}</label>
                                            <select x-model="currentBlock.config.hero_style" class="{{ $selectClass }}">
                                                @foreach (\App\Support\PublicThemeConfig::heroBackgroundThemes() as $bgKey => $bgLabel)
                                                    <option value="{{ $bgKey }}">{{ $bgLabel }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <div class="flex items-center justify-between text-[11px] font-medium text-slate-500 mb-1">
                                                <span>{{ $isId ? 'Preview Latar Hero' : 'Hero Background Preview' }}</span>
                                                <span class="text-indigo-700 font-semibold" x-text="heroBgLabel()"></span>
                                            </div>
                                            <div class="relative h-20 rounded-lg overflow-hidden border border-slate-200 flex items-center px-4 transition-all"
                                                 :class="isHeroLightPreview() ? 'text-slate-900 border-slate-300' : 'text-white'"
                                                 :style="heroBgPreviewStyle()">
                                                {{-- Custom Image Layer --}}
                                                <template x-if="activeHeroBgPreviewUrl()">
                                                    <div class="absolute inset-0 bg-cover bg-center pointer-events-none"
                                                         :style="`background-image: url('${activeHeroBgPreviewUrl()}')`"></div>
                                                </template>
                                                <template x-if="activeHeroBgPreviewUrl()">
                                                    <div class="absolute inset-0 pointer-events-none"
                                                         :style="`background: rgba(12, 27, 48, ${(Number(currentBlock.config.hero_overlay_opacity || 65) / 100).toFixed(2)})`"></div>
                                                </template>
                                                {{-- Pattern Texture when using dark default themes --}}
                                                <template x-if="!activeHeroBgPreviewUrl() && !isHeroLightPreview()">
                                                    <div class="absolute inset-0 pointer-events-none opacity-35"
                                                         :style="currentBlock.config.hero_style === 'academic-gradient'
                                                            ? 'background-image: linear-gradient(to right, rgba(255,255,255,0.22) 1px, transparent 1px), linear-gradient(to bottom, rgba(255,255,255,0.22) 1px, transparent 1px); background-size: 20px 20px;'
                                                            : 'background-image: radial-gradient(rgba(255,255,255,0.35) 1px, transparent 1px); background-size: 14px 14px;'"></div>
                                                </template>
                                                <div class="relative z-10 flex items-center justify-between w-full gap-3">
                                                    <div class="min-w-0">
                                                        <div class="text-[10px] font-bold uppercase tracking-wider truncate"
                                                             :class="isHeroLightPreview() ? 'text-[#12355b]' : 'text-amber-300'"
                                                             x-text="currentBlock.config.eyebrow || currentBlock.site_title || 'PORTAL'"></div>
                                                        <div class="text-sm font-bold leading-tight truncate"
                                                             x-text="currentBlock.config.headline || currentBlock.site_title || 'Open Access Scientific Portal'"></div>
                                                    </div>
                                                    <span class="px-2.5 py-1 rounded-md text-[11px] font-bold shrink-0"
                                                          :class="isHeroLightPreview() ? 'bg-[#12355b] text-white' : 'bg-amber-500 text-slate-950'"
                                                          x-text="currentBlock.config.cta_label || 'Search'"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Hero Content Alignment + Mini Preview Beneath --}}
                                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2.5">
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $isId ? 'Alignment Konten Hero (Judul, Pencarian, Tautan)' : 'Hero Content Alignment (Title, Search, Links)' }}</label>
                                            <select x-model="currentBlock.config.hero_alignment" class="{{ $selectClass }}">
                                                @foreach (\App\Support\PublicThemeConfig::heroAlignments() as $alignKey => $alignLabel)
                                                    <option value="{{ $alignKey }}">{{ $alignLabel }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <div class="flex items-center justify-between text-[11px] font-medium text-slate-500 mb-1">
                                                <span>{{ $isId ? 'Preview Alignment Konten' : 'Content Alignment Preview' }}</span>
                                                <span class="text-indigo-700 font-semibold" x-text="currentBlock.config.hero_alignment === 'center' ? 'Center Aligned' : 'Left Aligned'"></span>
                                            </div>
                                            <div class="rounded-lg border border-slate-200 bg-[#12355b] p-3 text-white flex flex-col transition-all"
                                                 :class="currentBlock.config.hero_alignment === 'center' ? 'items-center text-center' : 'items-start text-left'">
                                                <div class="w-16 h-1.5 rounded bg-amber-400/85 mb-1.5"></div>
                                                <div class="w-44 h-2.5 rounded bg-white/95 mb-1"></div>
                                                <div class="w-32 h-1.5 rounded bg-white/60 mb-2"></div>
                                                <div class="w-full max-w-[230px] h-6 rounded-md bg-white p-0.5 flex items-center justify-between">
                                                    <span class="text-[10px] text-slate-400 pl-2 truncate">Search articles, DOI...</span>
                                                    <span class="px-2 h-full rounded bg-amber-500 text-slate-950 text-[10px] font-bold flex items-center">Search</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Custom Hero Background Image Upload + Overlay Darkness --}}
                                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2.5">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-start">
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $isId ? 'Gambar Latar Custom (Opsional)' : 'Custom Background Image (Optional)' }}</label>
                                                <input type="file" x-ref="heroBgFileInput" accept="image/jpeg,image/png,image/webp"
                                                       @change="onHeroBgFileChange($event)"
                                                       class="block w-full text-xs text-slate-600 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
                                                <p class="mt-1 text-[11px] text-slate-500 leading-snug">
                                                    <strong>1920 × 600 px</strong> (16:5, min 1440 px). WebP/JPG/PNG, maks 2 MB.
                                                </p>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                                    {{ $isId ? 'Kegelapan Overlay' : 'Overlay Darkness' }}
                                                    (<span x-text="currentBlock.config.hero_overlay_opacity || 65"></span>%)
                                                </label>
                                                <input type="range" min="40" max="85" step="5"
                                                       x-model.number="currentBlock.config.hero_overlay_opacity"
                                                       class="w-full accent-indigo-600 mt-1">
                                                <p class="mt-1 text-[11px] text-slate-500">{{ $isId ? 'Kontras teks putih di atas foto (40%–85%).' : 'White text contrast over photo (40%–85%).' }}</p>
                                            </div>
                                        </div>
                                        <template x-if="currentBlock.background_image_url || localBgPreviewUrl">
                                            <div class="flex items-center justify-between gap-3 pt-2 border-t border-slate-200/80">
                                                <div class="flex items-center gap-2.5 min-w-0">
                                                    <img :src="localBgPreviewUrl || currentBlock.background_image_url" alt="Preview"
                                                         class="h-10 w-24 object-cover rounded border border-slate-200 shrink-0">
                                                    <span class="text-[11px] text-slate-600 truncate" x-text="backgroundFile ? backgroundFile.name : '{{ $isId ? 'Gambar latar aktif tersimpan' : 'Active saved background image' }}'"></span>
                                                </div>
                                                <label class="inline-flex items-center gap-1.5 text-xs text-red-600 font-semibold cursor-pointer shrink-0">
                                                    <input type="checkbox" x-model="removeBackgroundImage" @change="if(removeBackgroundImage){ localBgPreviewUrl = null; backgroundFile = null; if($refs.heroBgFileInput) $refs.heroBgFileInput.value = ''; }"
                                                           class="rounded border-red-300 text-red-600">
                                                    <span>{{ $isId ? 'Hapus Gambar' : 'Remove Image' }}</span>
                                                </label>
                                            </div>
                                        </template>
                                    </div>

                                    {{-- Hero Stat Cards (ON/OFF + 4 Academic Styles + Alignment + Mini Preview Beneath) --}}
                                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <label class="text-xs font-semibold text-slate-700">{{ $isId ? 'Kartu Stat Hero Section' : 'Hero Section Stat Cards' }}</label>
                                            <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-800 cursor-pointer">
                                                <input type="checkbox" x-model="currentBlock.config.show_hero_stats"
                                                       class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                                <span>{{ $isId ? 'Aktifkan (ON)' : 'Enable (ON)' }}</span>
                                            </label>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            <div>
                                                <label class="block text-[11px] font-medium text-slate-500 mb-1">{{ $isId ? 'Gaya Kartu Stat' : 'Stat Card Style' }}</label>
                                                <select x-model="currentBlock.config.hero_stat_style" class="{{ $selectClass }}">
                                                    @foreach (\App\Support\PublicThemeConfig::heroStatCardStyles() as $styleKey => $styleLabel)
                                                        <option value="{{ $styleKey }}">{{ $styleLabel }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-medium text-slate-500 mb-1">{{ $isId ? 'Alignment Kartu Stat' : 'Stat Card Alignment' }}</label>
                                                <select x-model="currentBlock.config.hero_stat_alignment" class="{{ $selectClass }}">
                                                    @foreach (\App\Support\PublicThemeConfig::heroStatAlignments() as $sAlignKey => $sAlignLabel)
                                                        <option value="{{ $sAlignKey }}">{{ $sAlignLabel }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        {{-- Live Mini Preview for Stat Card Style + Alignment --}}
                                        <template x-if="!currentBlock.config.show_hero_stats">
                                            <div class="rounded-lg border border-dashed border-slate-300 bg-white py-2 text-center text-xs text-slate-400">
                                                {{ $isId ? 'Kartu Stat Hero dinonaktifkan (OFF)' : 'Hero Stat Cards disabled (OFF)' }}
                                            </div>
                                        </template>
                                        <template x-if="currentBlock.config.show_hero_stats && currentBlock.config.hero_stat_style === 'overlapping_strip'">
                                            <div class="grid grid-cols-4 divide-x divide-slate-200 bg-white border border-slate-200 rounded-lg overflow-hidden">
                                                <template x-for="item in [['14','Journals'],['842','Articles'],['1.2k','Authors'],['48k','Downloads']]">
                                                    <div class="py-1.5 px-2" :class="currentBlock.config.hero_stat_alignment === 'left' ? 'text-left' : 'text-center'">
                                                        <div class="text-xs font-bold text-[#12355b]" x-text="item[0]"></div>
                                                        <div class="text-[10px] text-slate-500" x-text="item[1]"></div>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                        <template x-if="currentBlock.config.show_hero_stats && currentBlock.config.hero_stat_style === 'editorial_top_accent'">
                                            <div class="grid grid-cols-4 gap-1.5">
                                                <template x-for="item in [['14','Journals'],['842','Articles'],['1.2k','Authors'],['48k','Downloads']]">
                                                    <div class="bg-white border border-slate-200 border-t-2 border-t-[#12355b] rounded p-1.5"
                                                         :class="currentBlock.config.hero_stat_alignment === 'center' ? 'text-center' : 'text-left'">
                                                        <div class="text-[9px] font-bold uppercase text-slate-500" x-text="item[1]"></div>
                                                        <div class="text-xs font-bold text-slate-900" x-text="item[0]"></div>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                        <template x-if="currentBlock.config.show_hero_stats && currentBlock.config.hero_stat_style === 'scholarly_ledger'">
                                            <div class="grid grid-cols-4 gap-1.5">
                                                <template x-for="(item, idx) in [['14','Journals'],['842','Articles'],['1.2k','Authors'],['48k','Downloads']]">
                                                    <div class="bg-white border border-slate-200 border-l-2 rounded-xs p-1.5"
                                                         :class="[idx % 2 === 0 ? 'border-l-[#12355b]' : 'border-l-amber-500', currentBlock.config.hero_stat_alignment === 'center' ? 'text-center' : 'text-left']">
                                                        <div class="text-[9px] font-bold uppercase text-slate-500" x-text="item[1]"></div>
                                                        <div class="text-xs font-bold text-slate-900" x-text="item[0]"></div>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                        <template x-if="currentBlock.config.show_hero_stats && currentBlock.config.hero_stat_style === 'minimal_framed_bar'">
                                            <div class="grid grid-cols-4 gap-1.5">
                                                <template x-for="item in [['14','Journals'],['842','Articles'],['1.2k','Authors'],['48k','Downloads']]">
                                                    <div class="bg-white border border-slate-200 rounded-lg p-1.5 flex items-center gap-1.5"
                                                         :class="currentBlock.config.hero_stat_alignment === 'center' ? 'justify-center text-center' : 'justify-start text-left'">
                                                        <span class="w-4 h-4 rounded-full bg-slate-100 border border-slate-200 text-[8px] flex items-center justify-center text-amber-600 shrink-0">●</span>
                                                        <div class="min-w-0">
                                                            <div class="text-xs font-bold text-[#12355b] leading-none" x-text="item[0]"></div>
                                                            <div class="text-[9px] text-slate-500 truncate" x-text="item[1]"></div>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                {{-- RIGHT COLUMN: Text Content (Proper Borders & Placeholders), Search & Social Proof --}}
                                <div class="space-y-4">
                                    <div class="text-xs font-bold uppercase tracking-tight text-indigo-700 flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                                        {{ $isId ? 'Konten Teks, Pencarian & Opsi' : 'Text Content, Search & Options' }}
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $isId ? 'Judul Bagian (Internal)' : 'Section Title (Internal)' }}</label>
                                            <input type="text" x-model="currentBlock.title"
                                                   placeholder="{{ $isId ? 'Contoh: Hero Search' : 'e.g., Hero Search' }}"
                                                   class="{{ $inputClass }}">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $isId ? 'Teks Eyebrow (Opsional)' : 'Eyebrow Text (Optional)' }}</label>
                                            <input type="text" x-model="currentBlock.config.eyebrow"
                                                   :placeholder="currentBlock.site_title || 'APTIKOM Publishing'"
                                                   class="{{ $inputClass }}">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Headline</label>
                                        <input type="text" x-model="currentBlock.config.headline"
                                               placeholder="{{ $isId ? 'Contoh: Discover Peer-Reviewed Scientific Research' : 'e.g., Discover Peer-Reviewed Scientific Research' }}"
                                               class="{{ $inputClass }}">
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Subheadline</label>
                                        <input type="text" x-model="currentBlock.config.subheadline"
                                               placeholder="{{ $isId ? 'Contoh: Jelajahi jurnal ilmiah open-access, artikel, dan prosiding lintas disiplin.' : 'e.g., Explore open-access journals, articles, and proceedings across disciplines.' }}"
                                               class="{{ $inputClass }}">
                                    </div>

                                    {{-- Search Bar & Button Style Config + Mini Button Preview --}}
                                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 space-y-3">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $isId ? 'Placeholder Pencarian' : 'Search Placeholder' }}</label>
                                                <input type="text" x-model="currentBlock.config.search_placeholder"
                                                       placeholder="Enter keywords, authors, DOI, or journal titles..."
                                                       class="{{ $inputClass }}">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $isId ? 'Label Tombol Cari (CTA)' : 'Search Button Label (CTA)' }}</label>
                                                <input type="text" x-model="currentBlock.config.cta_label"
                                                       placeholder="Search"
                                                       class="{{ $inputClass }}">
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $isId ? 'Style Tombol Aksi Cari' : 'Search Action Button Style' }}</label>
                                                <select x-model="currentBlock.config.search_button_style" class="{{ $selectClass }}">
                                                    @foreach (\App\Support\PublicThemeConfig::heroSearchButtonStyles() as $btnKey => $btnLabel)
                                                        <option value="{{ $btnKey }}">{{ $btnLabel }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="flex items-center justify-between bg-white border border-slate-200 rounded-lg px-3 h-[38px]">
                                                <span class="text-[11px] font-medium text-slate-500">{{ $isId ? 'Preview Tombol:' : 'Button Preview:' }}</span>
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md text-xs font-bold"
                                                      :class="isHeroLightPreview() ? 'bg-[#12355b] text-white' : 'bg-amber-500 text-slate-950'">
                                                    <i class="fa-solid fa-magnifying-glass text-[11px]" x-show="currentBlock.config.search_button_style !== 'text_only'"></i>
                                                    <span x-show="currentBlock.config.search_button_style !== 'icon_only'" x-text="currentBlock.config.cta_label || 'Search'"></span>
                                                </span>
                                            </div>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-4 pt-2 border-t border-slate-200/80 text-xs text-slate-700">
                                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                                <input type="checkbox" x-model="currentBlock.config.show_search_bar" class="rounded border-slate-300 text-indigo-600">
                                                <span>{{ $isId ? 'Tampilkan Kotak Pencarian' : 'Show Search Bar' }}</span>
                                            </label>
                                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                                <input type="checkbox" x-model="currentBlock.config.show_quick_links" class="rounded border-slate-300 text-indigo-600">
                                                <span>{{ $isId ? 'Tampilkan Tautan Cepat' : 'Show Quick Links' }}</span>
                                            </label>
                                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                                <input type="checkbox" x-model="currentBlock.config.show_popular_topics" class="rounded border-slate-300 text-indigo-600">
                                                <span>{{ $isId ? 'Tampilkan Topik Populer' : 'Show Popular Topics' }}</span>
                                            </label>
                                        </div>
                                    </div>

                                    {{-- Compact Social Proof Settings --}}
                                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2.5">
                                        <div class="flex items-center justify-between gap-3">
                                            <div>
                                                <div class="text-xs font-semibold text-slate-800">{{ $isId ? 'Bukti Sosial & Logo Institusi' : 'Social Proof & Institution Logos' }}</div>
                                                <div class="text-[11px] text-slate-500">{{ $isId ? 'Tampilkan badge jumlah jurnal & hingga 4 logo institusi di eyebrow.' : 'Show journal count badge & up to 4 institution logos in eyebrow.' }}</div>
                                            </div>
                                            <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 cursor-pointer shrink-0">
                                                <input type="checkbox" x-model="currentBlock.config.show_social_proof" class="rounded border-slate-300 text-indigo-600">
                                                <span>{{ $isId ? 'Tampilkan' : 'Show' }}</span>
                                            </label>
                                        </div>
                                        <div class="flex items-center justify-between text-[11px] text-slate-500 pt-1 border-t border-slate-200/70">
                                            <span x-text="`${(currentBlock.config.logos || []).length} {{ $isId ? 'logo institusi terpasang' : 'institution logos attached' }}`"></span>
                                            <a :href="`{{ url('admin/site-appearance') }}/${currentBlock.id}/edit`" class="text-indigo-600 hover:text-indigo-700 font-semibold">
                                                {{ $isId ? 'Kelola Logo Institusi →' : 'Manage Institution Logos →' }}
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        {{-- ================================================================= --}}
                        {{-- 2. FEATURED JOURNALS & JOURNAL DIRECTORY — WIDE 2-COLUMN LAYOUT   --}}
                        {{-- ================================================================= --}}
                        <template x-if="currentBlock?.key === 'featured_journals' || currentBlock?.key === 'journal_directory'">
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
                                {{-- Left Column: Headings + View Mode + Live Mini Preview --}}
                                <div class="space-y-4">
                                    <div class="text-xs font-bold uppercase tracking-tight text-indigo-700 flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                                        {{ $isId ? 'Judul & Mode Tampilan' : 'Headings & View Mode' }}
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $isId ? 'Judul Bagian' : 'Section Title' }}</label>
                                            <input type="text" x-model="currentBlock.config.title"
                                                   placeholder="{{ $isId ? 'Contoh: Featured Journals' : 'e.g., Featured Journals' }}"
                                                   class="{{ $inputClass }}">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $isId ? 'Label Tautan CTA' : 'CTA Link Label' }}</label>
                                            <input type="text" x-model="currentBlock.config.cta_label"
                                                   placeholder="View all journals"
                                                   class="{{ $inputClass }}">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $isId ? 'Subjudul (Opsional)' : 'Subtitle (Optional)' }}</label>
                                        <input type="text" x-model="currentBlock.config.subtitle"
                                               placeholder="{{ $isId ? 'Contoh: Jelajahi jurnal peer-reviewed unggulan kami' : 'e.g., Explore our top-rated peer-reviewed journals' }}"
                                               class="{{ $inputClass }}">
                                    </div>

                                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2.5">
                                        <div class="grid grid-cols-3 gap-3">
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $isId ? 'Mode Default' : 'Default Mode' }}</label>
                                                <select x-model="currentBlock.config.default_view_mode" class="{{ $selectClass }}">
                                                    <option value="grid">{{ $isId ? 'Grid (Kartu)' : 'Grid (Cards)' }}</option>
                                                    <option value="tabular">{{ $isId ? 'Tabular (Tabel)' : 'Tabular (Table)' }}</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $isId ? 'Kolom Grid' : 'Grid Columns' }}</label>
                                                <select x-model.number="currentBlock.config.columns" class="{{ $selectClass }}">
                                                    <option value="2">2 {{ $isId ? 'Kolom' : 'Columns' }}</option>
                                                    <option value="3">3 {{ $isId ? 'Kolom' : 'Columns' }}</option>
                                                    <option value="4">4 {{ $isId ? 'Kolom' : 'Columns' }}</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $isId ? 'Maks Jurnal' : 'Max Journals' }}</label>
                                                <input type="number" x-model.number="currentBlock.config.limit" min="1" max="50" class="{{ $inputClass }}">
                                            </div>
                                        </div>

                                        {{-- Mini Preview Grid vs Tabular --}}
                                        <div>
                                            <div class="text-[11px] font-medium text-slate-500 mb-1">{{ $isId ? 'Preview Mode Tampilan' : 'View Mode Preview' }}</div>
                                            <div class="rounded-lg border border-slate-200 bg-white p-2.5">
                                                <template x-if="currentBlock.config.default_view_mode === 'tabular'">
                                                    <div class="space-y-1 text-[10px]">
                                                        <div class="grid grid-cols-3 font-bold text-slate-500 border-b border-slate-200 pb-1">
                                                            <span>{{ $isId ? 'Nama Jurnal' : 'Journal Title' }}</span><span>ISSN</span><span class="text-right">Status</span>
                                                        </div>
                                                        <div class="grid grid-cols-3 text-slate-700 py-0.5">
                                                            <span class="truncate">Journal of Informatics</span><span>2541-1234</span><span class="text-right text-emerald-600 font-semibold">Open Access</span>
                                                        </div>
                                                        <div class="grid grid-cols-3 text-slate-700 py-0.5">
                                                            <span class="truncate">Journal of Data Science</span><span>2620-5678</span><span class="text-right text-emerald-600 font-semibold">Open Access</span>
                                                        </div>
                                                    </div>
                                                </template>
                                                <template x-if="currentBlock.config.default_view_mode !== 'tabular'">
                                                    <div class="grid gap-2" :class="Number(currentBlock.config.columns) === 2 ? 'grid-cols-2' : (Number(currentBlock.config.columns) === 4 ? 'grid-cols-4' : 'grid-cols-3')">
                                                        <template x-for="n in Number(currentBlock.config.columns || 3)">
                                                            <div class="p-2 rounded border border-slate-200 bg-slate-50">
                                                                <div class="h-2 w-12 bg-[#12355b] rounded mb-1.5"></div>
                                                                <div class="h-1.5 w-full bg-slate-300 rounded mb-1"></div>
                                                                <div class="h-1.5 w-2/3 bg-slate-200 rounded"></div>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Right Column: Display Toggles + Featured Journal Selector --}}
                                <div class="space-y-4">
                                    <div class="text-xs font-bold uppercase tracking-tight text-indigo-700 flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                                        {{ $isId ? 'Elemen Kartu & Pemilihan Jurnal' : 'Card Elements & Journal Selection' }}
                                    </div>

                                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 grid grid-cols-2 gap-3 text-xs text-slate-700">
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" x-model="currentBlock.config.allow_view_toggle" class="rounded border-slate-300 text-indigo-600">
                                            <span>{{ $isId ? 'Toggle Grid/Tabular' : 'Allow Grid/Tabular Toggle' }}</span>
                                        </label>
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" x-model="currentBlock.config.show_oa_badge" class="rounded border-slate-300 text-indigo-600">
                                            <span>{{ $isId ? 'Badge Open Access' : 'Open Access Badge' }}</span>
                                        </label>
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" x-model="currentBlock.config.show_description" class="rounded border-slate-300 text-indigo-600">
                                            <span>{{ $isId ? 'Deskripsi Singkat' : 'Short Description' }}</span>
                                        </label>
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" x-model="currentBlock.config.show_issn" class="rounded border-slate-300 text-indigo-600">
                                            <span>ISSN</span>
                                        </label>
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" x-model="currentBlock.config.show_stats" class="rounded border-slate-300 text-indigo-600">
                                            <span>{{ $isId ? 'Statistik Issue/Artikel' : 'Issues/Articles Stats' }}</span>
                                        </label>
                                    </div>

                                    {{-- Journal Selection (Only for featured_journals) --}}
                                    <template x-if="currentBlock?.key === 'featured_journals'">
                                        <div class="p-3.5 rounded-xl border border-slate-200 bg-white space-y-2.5">
                                            <div class="flex items-center justify-between text-xs">
                                                <span class="font-semibold text-slate-800">{{ $isId ? 'Pilih Jurnal Unggulan' : 'Select Featured Journals' }}</span>
                                                <div class="flex items-center gap-3">
                                                    <span class="text-slate-500">
                                                        <span x-text="(currentBlock.config.featured_ids || []).length"></span> {{ $isId ? 'terpilih' : 'selected' }}
                                                    </span>
                                                    <button type="button" @click="currentBlock.config.featured_ids = []"
                                                            class="text-red-600 hover:text-red-700 font-semibold cursor-pointer">
                                                        {{ $isId ? 'Bersihkan' : 'Clear' }}
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-56 overflow-y-auto pr-1">
                                                <template x-for="journal in currentBlock.journals" :key="journal.id">
                                                    <label class="relative cursor-pointer">
                                                        <input type="checkbox" :value="journal.id"
                                                               :checked="isJournalSelected(journal.id)"
                                                               @change="toggleJournalSelection(journal.id)"
                                                               class="sr-only peer">
                                                        <div class="flex items-center gap-2.5 p-2 rounded-lg border-2 transition-all
                                                                    peer-checked:border-indigo-500 peer-checked:bg-indigo-50
                                                                    border-slate-200 hover:border-slate-300">
                                                            <div class="min-w-0 flex-1">
                                                                <p class="font-medium text-slate-900 text-xs truncate" x-text="journal.name"></p>
                                                                <p class="text-[11px] text-slate-500 truncate" x-text="journal.abbreviation || journal.slug"></p>
                                                            </div>
                                                            <div class="w-4 h-4 rounded-full border flex items-center justify-center shrink-0"
                                                                 :class="isJournalSelected(journal.id) ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-300'">
                                                                <i class="fa-solid fa-check text-[9px]" x-show="isJournalSelected(journal.id)"></i>
                                                            </div>
                                                        </div>
                                                    </label>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        {{-- ================================================================= --}}
                        {{-- 3. LATEST ARTICLES BLOCK — WIDE 2-COLUMN LAYOUT                   --}}
                        {{-- ================================================================= --}}
                        <template x-if="currentBlock?.key === 'latest_articles'">
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
                                {{-- Left Column: Headings + View Mode + Live Mini Preview --}}
                                <div class="space-y-4">
                                    <div class="text-xs font-bold uppercase tracking-tight text-indigo-700 flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                                        {{ $isId ? 'Judul & Mode Tampilan Artikel' : 'Article Headings & View Mode' }}
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $isId ? 'Judul Bagian' : 'Section Title' }}</label>
                                            <input type="text" x-model="currentBlock.config.title"
                                                   placeholder="Latest Publications"
                                                   class="{{ $inputClass }}">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $isId ? 'Label Tautan CTA' : 'CTA Link Label' }}</label>
                                            <input type="text" x-model="currentBlock.config.cta_label"
                                                   placeholder="View all articles"
                                                   class="{{ $inputClass }}">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $isId ? 'Subjudul (Opsional)' : 'Subtitle (Optional)' }}</label>
                                        <input type="text" x-model="currentBlock.config.subtitle"
                                               placeholder="{{ $isId ? 'Contoh: Publikasi peer-reviewed terbaru lintas jurnal' : 'e.g., Recently published peer-reviewed articles across journals' }}"
                                               class="{{ $inputClass }}">
                                    </div>

                                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2.5">
                                        <div class="grid grid-cols-3 gap-3">
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $isId ? 'Mode Default' : 'Default Mode' }}</label>
                                                <select x-model="currentBlock.config.default_view_mode" class="{{ $selectClass }}">
                                                    <option value="grid">{{ $isId ? 'Grid (Kartu)' : 'Grid (Cards)' }}</option>
                                                    <option value="tabular">{{ $isId ? 'Tabular (Tabel)' : 'Tabular (Table)' }}</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $isId ? 'Kolom Grid' : 'Grid Columns' }}</label>
                                                <select x-model.number="currentBlock.config.columns" class="{{ $selectClass }}">
                                                    <option value="2">2 {{ $isId ? 'Kolom' : 'Columns' }}</option>
                                                    <option value="3">3 {{ $isId ? 'Kolom' : 'Columns' }}</option>
                                                    <option value="4">4 {{ $isId ? 'Kolom' : 'Columns' }}</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $isId ? 'Maks Artikel' : 'Max Articles' }}</label>
                                                <input type="number" x-model.number="currentBlock.config.limit" min="1" max="30" class="{{ $inputClass }}">
                                            </div>
                                        </div>

                                        <div>
                                            <div class="text-[11px] font-medium text-slate-500 mb-1">{{ $isId ? 'Preview Mode Tampilan' : 'View Mode Preview' }}</div>
                                            <div class="rounded-lg border border-slate-200 bg-white p-2.5">
                                                <template x-if="currentBlock.config.default_view_mode === 'tabular'">
                                                    <div class="space-y-1 text-[10px]">
                                                        <div class="grid grid-cols-3 font-bold text-slate-500 border-b border-slate-200 pb-1">
                                                            <span>{{ $isId ? 'Judul Artikel' : 'Article Title' }}</span><span>{{ $isId ? 'Penulis' : 'Authors' }}</span><span class="text-right">{{ $isId ? 'Tanggal' : 'Date' }}</span>
                                                        </div>
                                                        <div class="grid grid-cols-3 text-slate-700 py-0.5">
                                                            <span class="truncate">Machine Learning in Health...</span><span class="truncate">A. Pratama et al.</span><span class="text-right">14-Nov-2026</span>
                                                        </div>
                                                        <div class="grid grid-cols-3 text-slate-700 py-0.5">
                                                            <span class="truncate">Zero-Trust Cloud Security...</span><span class="truncate">R. Wijaya et al.</span><span class="text-right">02-Nov-2026</span>
                                                        </div>
                                                    </div>
                                                </template>
                                                <template x-if="currentBlock.config.default_view_mode !== 'tabular'">
                                                    <div class="grid gap-2" :class="Number(currentBlock.config.columns) === 2 ? 'grid-cols-2' : (Number(currentBlock.config.columns) === 4 ? 'grid-cols-4' : 'grid-cols-3')">
                                                        <template x-for="n in Number(currentBlock.config.columns || 3)">
                                                            <div class="p-2 rounded border border-slate-200 bg-slate-50">
                                                                <div class="h-1.5 w-10 bg-emerald-500/70 rounded mb-1.5"></div>
                                                                <div class="h-2 w-full bg-[#12355b] rounded mb-1"></div>
                                                                <div class="h-1.5 w-3/4 bg-slate-300 rounded"></div>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Right Column: Article Metadata Toggles --}}
                                <div class="space-y-4">
                                    <div class="text-xs font-bold uppercase tracking-tight text-indigo-700 flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                                        {{ $isId ? 'Metadata & Elemen Artikel' : 'Article Metadata & Elements' }}
                                    </div>
                                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 grid grid-cols-2 gap-3.5 text-xs text-slate-700">
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" x-model="currentBlock.config.allow_view_toggle" class="rounded border-slate-300 text-indigo-600">
                                            <span>{{ $isId ? 'Izinkan Toggle Grid/Tabular' : 'Allow Grid/Tabular Toggle' }}</span>
                                        </label>
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" x-model="currentBlock.config.show_oa_badge" class="rounded border-slate-300 text-indigo-600">
                                            <span>{{ $isId ? 'Badge Open Access' : 'Open Access Badge' }}</span>
                                        </label>
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" x-model="currentBlock.config.show_abstract" class="rounded border-slate-300 text-indigo-600">
                                            <span>{{ $isId ? 'Tampilkan Abstrak' : 'Show Abstract' }}</span>
                                        </label>
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" x-model="currentBlock.config.show_authors" class="rounded border-slate-300 text-indigo-600">
                                            <span>{{ $isId ? 'Tampilkan Penulis' : 'Show Authors' }}</span>
                                        </label>
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" x-model="currentBlock.config.show_journal" class="rounded border-slate-300 text-indigo-600">
                                            <span>{{ $isId ? 'Tampilkan Jurnal' : 'Show Journal' }}</span>
                                        </label>
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" x-model="currentBlock.config.show_doi" class="rounded border-slate-300 text-indigo-600">
                                            <span>DOI</span>
                                        </label>
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" x-model="currentBlock.config.show_date" class="rounded border-slate-300 text-indigo-600">
                                            <span>{{ $isId ? 'Tanggal Publikasi' : 'Published Date' }}</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </template>

                        {{-- ================================================================= --}}
                        {{-- 4. EXISTING BLOCKS (stats_counter, subject_categories, generic)   --}}
                        {{-- ================================================================= --}}
                        <template x-if="!['hero_search', 'featured_journals', 'journal_directory', 'latest_articles'].includes(currentBlock?.key)">
                            <div class="space-y-6">
                                {{-- Block Title --}}
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-2">{{ $isId ? 'Judul Bagian' : 'Section Title' }}</label>
                                    <input type="text" x-model="currentBlock.title" class="{{ $inputClass }}">
                                </div>

                                {{-- Statistics Counter Block - Special UI --}}
                                <template x-if="currentBlock?.key === 'stats_counter'">
                                    <div class="space-y-6">
                                        <div>
                                            <label class="block text-sm font-medium text-slate-700 mb-2">{{ $isId ? 'Subjudul' : 'Subtitle' }}</label>
                                            <input type="text" x-model="currentBlock.config.subtitle"
                                                   placeholder="e.g., Growing academic community"
                                                   class="{{ $inputClass }}">
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-slate-700 mb-3">{{ $isId ? 'Statistik Saat Ini' : 'Current Statistics' }}</label>
                                            <div class="bg-slate-50 border border-slate-200 rounded-lg p-4">
                                                <template x-if="currentBlock.stats">
                                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                                        <div class="text-center">
                                                            <div class="text-2xl font-bold text-blue-600" x-text="formatNumber(currentBlock.stats.journals || 0)"></div>
                                                            <div class="text-sm text-slate-600">{{ $isId ? 'Jurnal Aktif' : 'Active Journals' }}</div>
                                                        </div>
                                                        <div class="text-center">
                                                            <div class="text-2xl font-bold text-green-600" x-text="formatNumber(currentBlock.stats.submissions || 0)"></div>
                                                            <div class="text-sm text-slate-600">{{ $isId ? 'Total Pengajuan' : 'Total Submissions' }}</div>
                                                        </div>
                                                        <div class="text-center">
                                                            <div class="text-2xl font-bold text-purple-600" x-text="formatNumber(currentBlock.stats.users || 0)"></div>
                                                            <div class="text-sm text-slate-600">{{ $isId ? 'Pengguna Terdaftar' : 'Registered Users' }}</div>
                                                        </div>
                                                    </div>
                                                </template>
                                                <template x-if="!currentBlock.stats">
                                                    <p class="text-sm text-slate-500">{{ $isId ? 'Memuat statistik...' : 'Loading statistics...' }}</p>
                                                </template>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-sm font-medium text-slate-700 mb-2">{{ $isId ? 'Durasi Animasi (ms)' : 'Animation Duration (ms)' }}</label>
                                                <input type="number" x-model.number="currentBlock.config.animation_duration" min="500" max="5000" class="{{ $inputClass }}">
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-slate-700 mb-2">{{ $isId ? 'Jeda Animasi (ms)' : 'Animation Delay (ms)' }}</label>
                                                <input type="number" x-model.number="currentBlock.config.animation_delay" min="0" max="1000" class="{{ $inputClass }}">
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-6">
                                            <label class="flex items-center gap-2">
                                                <input type="checkbox" x-model="currentBlock.config.show_icons" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                                <span class="text-sm text-slate-700">{{ $isId ? 'Tampilkan Ikon' : 'Show Icons' }}</span>
                                            </label>
                                            <label class="flex items-center gap-2">
                                                <input type="checkbox" x-model="currentBlock.config.animate_on_scroll" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                                <span class="text-sm text-slate-700">{{ $isId ? 'Animasikan saat Gulir' : 'Animate on Scroll' }}</span>
                                            </label>
                                        </div>
                                    </div>
                                </template>

                                {{-- Subject Categories Block - Special UI --}}
                                <template x-if="currentBlock?.key === 'subject_categories'">
                                    <div class="space-y-6">
                                        <div>
                                            <label class="block text-sm font-medium text-slate-700 mb-2">{{ $isId ? 'Subjudul' : 'Subtitle' }}</label>
                                            <input type="text" x-model="currentBlock.config.subtitle"
                                                   placeholder="e.g., Find journals in your research area"
                                                   class="{{ $inputClass }}">
                                        </div>

                                        <div class="grid grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-sm font-medium text-slate-700 mb-2">{{ $isId ? 'Gaya Tata Letak' : 'Layout Style' }}</label>
                                                <select x-model="currentBlock.config.layout" class="{{ $selectClass }}">
                                                    <option value="icon-grid">Icon Grid</option>
                                                    <option value="list">List</option>
                                                    <option value="dropdown">Dropdown</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-slate-700 mb-2">{{ $isId ? 'Kolom' : 'Columns' }}</label>
                                                <input type="number" x-model.number="currentBlock.config.columns" min="2" max="8" class="{{ $inputClass }}">
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-6">
                                            <label class="flex items-center gap-2">
                                                <input type="checkbox" x-model="currentBlock.config.show_count" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                                <span class="text-sm text-slate-700">{{ $isId ? 'Tampilkan Jumlah Jurnal' : 'Show Journal Count' }}</span>
                                            </label>
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-slate-700 mb-3">{{ $isId ? 'Kategori Subjek' : 'Subject Categories' }}</label>
                                            <div class="space-y-3">
                                                <template x-for="(category, index) in currentBlock.config.categories" :key="index">
                                                    <div class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-200 rounded-lg">
                                                        <div class="flex-shrink-0">
                                                            <i :class="category.icon" class="text-lg text-slate-600"></i>
                                                        </div>
                                                        <div class="flex-1">
                                                            <input type="text" x-model="category.name"
                                                                   class="w-full text-sm font-medium bg-white border border-slate-300 rounded px-2.5 py-1 focus:border-indigo-500 focus:outline-none"
                                                                   placeholder="{{ $isId ? 'Nama kategori' : 'Category name' }}">
                                                        </div>
                                                        <div class="flex-shrink-0">
                                                            <input type="text" x-model="category.icon"
                                                                   class="w-24 text-xs bg-white border border-slate-300 rounded px-2 py-1"
                                                                   placeholder="fa-icon">
                                                        </div>
                                                        <div class="flex-shrink-0">
                                                            <select x-model="category.color" class="text-xs bg-white border border-slate-300 rounded px-2 py-1">
                                                                <option value="blue">Blue</option>
                                                                <option value="red">Red</option>
                                                                <option value="green">Green</option>
                                                                <option value="purple">Purple</option>
                                                                <option value="amber">Amber</option>
                                                                <option value="indigo">Indigo</option>
                                                                <option value="pink">Pink</option>
                                                                <option value="gray">Gray</option>
                                                            </select>
                                                        </div>
                                                        <div class="flex-shrink-0">
                                                            <button type="button" @click="removeCategory(index)"
                                                                    class="p-1 text-red-500 hover:text-red-700 hover:bg-red-50 rounded cursor-pointer">
                                                                <i class="fa-solid fa-trash text-sm"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                            <button type="button" @click="addCategory()"
                                                    class="mt-3 inline-flex items-center px-3 py-2 border border-slate-300 shadow-2xs text-sm font-medium rounded-lg text-slate-700 bg-white hover:bg-slate-50 cursor-pointer">
                                                <i class="fa-solid fa-plus mr-2"></i>
                                                {{ $isId ? 'Tambah Kategori' : 'Add Category' }}
                                            </button>
                                        </div>
                                    </div>
                                </template>

                                {{-- Generic Config Fields for other blocks --}}
                                <template x-if="currentBlock?.key !== 'stats_counter' && currentBlock?.key !== 'subject_categories'">
                                    <div class="space-y-4">
                                        <template x-if="currentBlock?.config">
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                <template x-for="(value, key) in currentBlock.config" :key="key">
                                                    <div :class="{'md:col-span-2': typeof value === 'string' && value.length > 50}">
                                                        <label class="block text-sm font-medium text-slate-700 mb-2 capitalize"
                                                               x-text="key.replace(/_/g, ' ')"></label>
                                                        <template x-if="typeof value === 'string' && value.length > 50">
                                                            <textarea x-model="currentBlock.config[key]" rows="3" class="{{ $inputClass }}"></textarea>
                                                        </template>
                                                        <template x-if="typeof value === 'string' && value.length <= 50">
                                                            <input type="text" x-model="currentBlock.config[key]" class="{{ $inputClass }}">
                                                        </template>
                                                        <template x-if="typeof value === 'boolean'">
                                                            <label class="flex items-center gap-2">
                                                                <input type="checkbox" x-model="currentBlock.config[key]" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                                                <span class="text-sm text-slate-600">{{ $isId ? 'Diaktifkan' : 'Enabled' }}</span>
                                                            </label>
                                                        </template>
                                                        <template x-if="typeof value === 'number'">
                                                            <input type="number" x-model.number="currentBlock.config[key]" class="{{ $inputClass }}">
                                                        </template>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Footer --}}
                <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-3.5 border-t border-slate-200 bg-slate-50 rounded-b-2xl">
                    <span class="text-xs text-slate-500">
                        {{ $isId ? 'Setelah klik Simpan Perubahan, posisi tetap di modal agar Anda dapat langsung melanjutkan penyesuaian.' : 'After clicking Save Changes, you will remain inside this modal to continue editing.' }}
                    </span>
                    <div class="flex items-center gap-2.5">
                        <button type="button" @click="closeModal()"
                                class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 cursor-pointer">
                            {{ $isId ? 'Tutup' : 'Close' }}
                        </button>
                        <button type="button" @click="saveConfig()" :disabled="savingConfig"
                                class="inline-flex items-center px-4 py-2 text-xs font-semibold text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 disabled:opacity-60 cursor-pointer shadow-2xs">
                            <i class="fa-solid mr-2" :class="savingConfig ? 'fa-spinner fa-spin' : 'fa-save'"></i>
                            <span x-text="savingConfig ? '{{ $isId ? 'Menyimpan...' : 'Saving...' }}' : '{{ $isId ? 'Simpan Perubahan' : 'Save Changes' }}'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
function pageBuilder() {
    return {
        hasChanges: false,
        showConfigModal: false,
        loadingConfig: false,
        savingConfig: false,
        modalSavedMessage: '',
        modalErrorMessage: '',
        modalToastTimer: null,
        currentBlock: null,
        backgroundFile: null,
        localBgPreviewUrl: null,
        removeBackgroundImage: false,
        activeBlocks: @json($blocks->where('is_active', true)->values()),
        journals: @json($journals),

        init() {
            this.initSortable();
        },

        isWideModal() {
            return ['hero_search', 'featured_journals', 'latest_articles', 'journal_directory'].includes(this.currentBlock?.key);
        },

        closeModal() {
            this.showConfigModal = false;
            this.modalSavedMessage = '';
            this.modalErrorMessage = '';
        },

        activeHeroBgPreviewUrl() {
            if (this.removeBackgroundImage) return null;
            return this.localBgPreviewUrl || this.currentBlock?.background_image_url || null;
        },

        isHeroLightPreview() {
            return !this.activeHeroBgPreviewUrl() && this.currentBlock?.config?.hero_style === 'editorial-light';
        },

        heroBgLabel() {
            if (this.activeHeroBgPreviewUrl()) {
                return `Custom Image + Overlay ${this.currentBlock?.config?.hero_overlay_opacity || 65}%`;
            }
            const map = {
                'navy-grid': 'Dark Navy Dot-Grid',
                'editorial-light': 'Editorial Crisp Light',
                'academic-gradient': 'Royal Academic Gradient',
                'scientific-emerald': 'Scientific Emerald Slate',
            };
            return map[this.currentBlock?.config?.hero_style] || 'Dark Navy Dot-Grid';
        },

        heroBgPreviewStyle() {
            if (this.activeHeroBgPreviewUrl()) {
                return 'background-color: #0c1b30;';
            }
            const style = this.currentBlock?.config?.hero_style || 'navy-grid';
            if (style === 'editorial-light') return 'background-color: #F4F4F4;';
            if (style === 'academic-gradient') return 'background: linear-gradient(135deg, #0c2340 0%, #163b66 55%, #1e4b7a 100%);';
            if (style === 'scientific-emerald') return 'background: linear-gradient(135deg, #0d3336 0%, #134e4a 60%, #1a5d57 100%);';
            return 'background-color: #12355b;';
        },

        onHeroBgFileChange(event) {
            const file = event.target.files?.[0] || null;
            this.backgroundFile = file;
            if (file) {
                this.removeBackgroundImage = false;
                const reader = new FileReader();
                reader.onload = (e) => {
                    this.localBgPreviewUrl = e.target.result;
                };
                reader.readAsDataURL(file);
            } else {
                this.localBgPreviewUrl = null;
            }
        },

        initSortable() {
            const el = document.getElementById('active-blocks');
            if (el) {
                new Sortable(el, {
                    animation: 150,
                    handle: '.drag-handle',
                    ghostClass: 'bg-indigo-50',
                    onEnd: () => {
                        this.hasChanges = true;
                    }
                });
            }
        },

        async saveOrder() {
            const items = document.querySelectorAll('#active-blocks .block-item');
            const blocks = Array.from(items).map((item, index) => ({
                id: parseInt(item.dataset.id),
                sort_order: index + 1
            }));

            try {
                const response = await fetch('{{ route("admin.site.appearance.reorder") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ blocks })
                });

                const data = await response.json();
                if (data.success) {
                    this.hasChanges = false;
                    this.showNotification('{{ $isId ? 'Urutan berhasil disimpan' : 'Order saved successfully' }}', 'success');
                }
            } catch (error) {
                this.showNotification('{{ $isId ? 'Gagal menyimpan urutan' : 'Failed to save order' }}', 'error');
            }
        },

        async toggleBlock(blockId) {
            try {
                const response = await fetch(`{{ url('admin/site-appearance') }}/${blockId}/toggle`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });

                const data = await response.json();
                if (data.success) {
                    location.reload();
                }
            } catch (error) {
                this.showNotification('{{ $isId ? 'Gagal mengalihkan blok' : 'Failed to toggle block' }}', 'error');
            }
        },

        async editBlock(blockId) {
            this.loadingConfig = true;
            this.showConfigModal = true;
            this.modalSavedMessage = '';
            this.modalErrorMessage = '';
            this.backgroundFile = null;
            this.localBgPreviewUrl = null;
            this.removeBackgroundImage = false;

            try {
                const response = await fetch(`{{ url('admin/site-appearance') }}/${blockId}/config`);
                const data = await response.json();

                if (!data.config) {
                    data.config = {};
                }

                if (data.key === 'hero_search') {
                    data.config.hero_style = data.config.hero_style || '{{ \App\Support\PublicThemeConfig::DEFAULT_HERO_STYLE }}';
                    data.config.hero_alignment = data.config.hero_alignment || '{{ \App\Support\PublicThemeConfig::DEFAULT_HERO_ALIGNMENT }}';
                    data.config.hero_overlay_opacity = Number(data.config.hero_overlay_opacity || 65);
                    data.config.eyebrow = data.config.eyebrow || '';
                    data.config.headline = data.config.headline || '';
                    data.config.subheadline = data.config.subheadline || '';
                    data.config.search_placeholder = data.config.search_placeholder || 'Enter keywords, authors, DOI, or journal titles...';
                    data.config.cta_label = data.config.cta_label || 'Search';
                    data.config.search_button_style = data.config.search_button_style || '{{ \App\Support\PublicThemeConfig::DEFAULT_HERO_BUTTON_STYLE }}';
                    data.config.show_search_bar = data.config.show_search_bar !== undefined ? Boolean(data.config.show_search_bar) : true;
                    data.config.show_quick_links = data.config.show_quick_links !== undefined ? Boolean(data.config.show_quick_links) : true;
                    data.config.show_popular_topics = data.config.show_popular_topics !== undefined ? Boolean(data.config.show_popular_topics) : true;
                    data.config.show_hero_stats = data.config.show_hero_stats !== undefined ? Boolean(data.config.show_hero_stats) : true;
                    data.config.hero_stat_style = data.config.hero_stat_style || '{{ \App\Support\PublicThemeConfig::DEFAULT_HERO_STAT_STYLE }}';
                    data.config.hero_stat_alignment = data.config.hero_stat_alignment || '{{ \App\Support\PublicThemeConfig::DEFAULT_HERO_STAT_ALIGNMENT }}';
                    data.config.show_social_proof = data.config.show_social_proof !== undefined ? Boolean(data.config.show_social_proof) : false;
                }

                if (data.key === 'featured_journals' || data.key === 'journal_directory') {
                    data.config.title = data.config.title || (data.key === 'journal_directory' ? 'Journal Directory' : 'Featured Journals');
                    data.config.cta_label = data.config.cta_label || 'View all journals';
                    data.config.subtitle = data.config.subtitle || '';
                    data.config.default_view_mode = data.config.default_view_mode || 'grid';
                    data.config.columns = Number(data.config.columns || 4);
                    data.config.limit = Number(data.config.limit || data.config.display_count || 8);
                    data.config.allow_view_toggle = data.config.allow_view_toggle !== undefined ? Boolean(data.config.allow_view_toggle) : true;
                    data.config.show_oa_badge = data.config.show_oa_badge !== undefined ? Boolean(data.config.show_oa_badge) : true;
                    data.config.show_description = data.config.show_description !== undefined ? Boolean(data.config.show_description) : true;
                    data.config.show_issn = data.config.show_issn !== undefined ? Boolean(data.config.show_issn) : true;
                    data.config.show_stats = data.config.show_stats !== undefined ? Boolean(data.config.show_stats) : true;
                    if (data.key === 'featured_journals') {
                        data.config.featured_ids = data.config.featured_ids || [];
                        data.journals = data.journals || this.journals;
                    }
                }

                if (data.key === 'latest_articles') {
                    data.config.title = data.config.title || 'Latest Publications';
                    data.config.cta_label = data.config.cta_label || 'View all articles';
                    data.config.subtitle = data.config.subtitle || '';
                    data.config.default_view_mode = data.config.default_view_mode || 'grid';
                    data.config.columns = Number(data.config.columns || 3);
                    data.config.limit = Number(data.config.limit || 6);
                    data.config.allow_view_toggle = data.config.allow_view_toggle !== undefined ? Boolean(data.config.allow_view_toggle) : true;
                    data.config.show_oa_badge = data.config.show_oa_badge !== undefined ? Boolean(data.config.show_oa_badge) : true;
                    data.config.show_abstract = data.config.show_abstract !== undefined ? Boolean(data.config.show_abstract) : true;
                    data.config.show_authors = data.config.show_authors !== undefined ? Boolean(data.config.show_authors) : true;
                    data.config.show_journal = data.config.show_journal !== undefined ? Boolean(data.config.show_journal) : true;
                    data.config.show_doi = data.config.show_doi !== undefined ? Boolean(data.config.show_doi) : true;
                    data.config.show_date = data.config.show_date !== undefined ? Boolean(data.config.show_date) : true;
                }

                if (data.key === 'stats_counter') {
                    data.config.subtitle = data.config.subtitle || '';
                    data.config.animation_duration = data.config.animation_duration || 2000;
                    data.config.animation_delay = data.config.animation_delay || 200;
                    data.config.show_icons = data.config.show_icons !== undefined ? data.config.show_icons : true;
                    data.config.animate_on_scroll = data.config.animate_on_scroll !== undefined ? data.config.animate_on_scroll : true;
                }

                if (data.key === 'subject_categories') {
                    data.config.subtitle = data.config.subtitle || '';
                    data.config.layout = data.config.layout || 'icon-grid';
                    data.config.columns = data.config.columns || 6;
                    data.config.show_count = data.config.show_count !== undefined ? data.config.show_count : true;
                    data.config.categories = data.config.categories || [];
                }

                this.currentBlock = data;
            } catch (error) {
                this.modalErrorMessage = '{{ $isId ? 'Gagal memuat konfigurasi' : 'Failed to load configuration' }}';
            } finally {
                this.loadingConfig = false;
            }
        },

        isJournalSelected(journalId) {
            if (!this.currentBlock?.config?.featured_ids) return false;
            return this.currentBlock.config.featured_ids.includes(journalId);
        },

        toggleJournalSelection(journalId) {
            if (!this.currentBlock.config.featured_ids) {
                this.currentBlock.config.featured_ids = [];
            }

            const index = this.currentBlock.config.featured_ids.indexOf(journalId);
            if (index > -1) {
                this.currentBlock.config.featured_ids.splice(index, 1);
            } else {
                this.currentBlock.config.featured_ids.push(journalId);
            }
        },

        addCategory() {
            if (!this.currentBlock.config.categories) {
                this.currentBlock.config.categories = [];
            }
            this.currentBlock.config.categories.push({
                name: 'New Category',
                icon: 'fa-circle',
                color: 'blue'
            });
        },

        removeCategory(index) {
            if (this.currentBlock.config.categories && confirm('{{ $isId ? 'Apakah Anda yakin ingin menghapus kategori ini?' : 'Are you sure you want to remove this category?' }}')) {
                this.currentBlock.config.categories.splice(index, 1);
            }
        },

        formatNumber(num) {
            return new Intl.NumberFormat().format(num);
        },

        flashModalMessage(msg, isError = false) {
            clearTimeout(this.modalToastTimer);
            if (isError) {
                this.modalSavedMessage = '';
                this.modalErrorMessage = msg;
            } else {
                this.modalErrorMessage = '';
                this.modalSavedMessage = msg;
            }
            this.modalToastTimer = setTimeout(() => {
                this.modalSavedMessage = '';
                this.modalErrorMessage = '';
            }, 4000);
        },

        async saveConfig() {
            if (!this.currentBlock || this.savingConfig) return;
            this.savingConfig = true;
            this.modalErrorMessage = '';

            try {
                let response;
                if (this.currentBlock.key === 'hero_search') {
                    const formData = new FormData();
                    formData.append('_method', 'PUT');
                    formData.append('title', this.currentBlock.title || '');
                    formData.append('is_active_submitted', '1');
                    formData.append('is_active', this.currentBlock.is_active ? '1' : '0');

                    Object.entries(this.currentBlock.config || {}).forEach(([k, v]) => {
                        if (k === 'background_image' || k === 'logos') return;
                        if (typeof v === 'boolean') {
                            formData.append(`config[${k}]`, v ? '1' : '0');
                        } else if (v !== null && v !== undefined) {
                            formData.append(`config[${k}]`, String(v));
                        }
                    });

                    if (this.removeBackgroundImage) {
                        formData.append('remove_background_image', '1');
                    }
                    if (this.backgroundFile) {
                        formData.append('background_image', this.backgroundFile);
                    }

                    response = await fetch(`{{ url('admin/site-appearance') }}/${this.currentBlock.id}`, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: formData
                    });
                } else {
                    response = await fetch(`{{ url('admin/site-appearance') }}/${this.currentBlock.id}/config`, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            title: this.currentBlock.title,
                            is_active: this.currentBlock.is_active ? 1 : 0,
                            config: this.currentBlock.config
                        })
                    });
                }

                const data = await response.json();
                if (!response.ok || !data.success) {
                    throw new Error(data.message || '{{ $isId ? 'Gagal menyimpan konfigurasi' : 'Failed to save configuration' }}');
                }

                // Stay inside Wide Modal & refresh local state from server response
                if (data.block) {
                    if (data.block.background_image_url !== undefined) {
                        this.currentBlock.background_image_url = data.block.background_image_url;
                    }
                    if (data.block.config?.background_image !== undefined) {
                        this.currentBlock.config.background_image = data.block.config.background_image;
                    }
                }
                this.backgroundFile = null;
                this.localBgPreviewUrl = null;
                this.removeBackgroundImage = false;
                if (this.$refs.heroBgFileInput) {
                    this.$refs.heroBgFileInput.value = '';
                }

                // Sync card title in Page Builder background list
                const cardTitle = document.querySelector(`.block-item[data-id="${this.currentBlock.id}"] h3`);
                if (cardTitle && this.currentBlock.title) {
                    cardTitle.textContent = this.currentBlock.title;
                }

                this.flashModalMessage('{{ $isId ? 'Perubahan berhasil disimpan' : 'Changes saved successfully' }}', false);
            } catch (error) {
                this.flashModalMessage(error.message || '{{ $isId ? 'Gagal menyimpan konfigurasi' : 'Failed to save configuration' }}', true);
            } finally {
                this.savingConfig = false;
            }
        },

        showNotification(message, type) {
            alert(message);
        }
    }
}
</script>
@endpush
