@extends('install.layout', ['step' => 1])

@section('content')

<div class="space-y-6"
     x-data="installPreFlight(@js($requirements), @js(route('install.fix')), @js(route('install.step2')))">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Pre-Flight System Check</h2>
            <p class="text-gray-500 text-sm mt-1">Verifikasi lengkap semua dependensi, ekstensi, dan konfigurasi server sebelum memulai instalasi.</p>
        </div>

        {{-- Tombol Cepat Perbaiki Semua di Header jika ada item yang bisa disembuhkan --}}
        <template x-if="req.fixableCount > 0">
            <button type="button"
                    @click="runFix('all')"
                    :disabled="busyTarget !== null"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 disabled:cursor-wait shadow-sm transition whitespace-nowrap">
                <svg x-show="busyTarget === 'all'" class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <svg x-show="busyTarget !== 'all'" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
                <span x-text="busyTarget === 'all' ? 'Memperbaiki...' : 'Perbaiki Semua (' + req.fixableCount + ')'"></span>
            </button>
        </template>
    </div>

    {{-- Banner Feedback Hasil Aksi Self-Healing --}}
    <template x-if="feedback.message">
        <div class="p-3.5 rounded-lg border text-sm flex items-start justify-between gap-3"
             :class="feedback.type === 'success' ? 'bg-green-50 border-green-200 text-green-800' : (feedback.type === 'warning' ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-red-50 border-red-200 text-red-800')">
            <div class="flex items-start gap-2.5">
                <svg x-show="feedback.type === 'success'" class="h-5 w-5 text-green-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <svg x-show="feedback.type !== 'success'" class="h-5 w-5 flex-shrink-0 mt-0.5" :class="feedback.type === 'warning' ? 'text-amber-500' : 'text-red-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div>
                    <p class="font-medium" x-text="feedback.message"></p>
                    {{-- Jika ada item yang tetap terkunci oleh OS/root, tampilkan perintah salin 1-klik --}}
                    <template x-if="manualFixes.length > 0">
                        <div class="mt-2 space-y-2">
                            <template x-for="item in manualFixes" :key="item.key">
                                <div class="bg-white/80 border border-amber-200 rounded p-2.5 text-xs text-gray-700">
                                    <p class="font-medium text-gray-800" x-text="item.message"></p>
                                    <template x-if="item.manual_command">
                                        <div class="mt-1.5 flex items-center justify-between gap-2 bg-gray-900 text-gray-100 rounded px-2.5 py-1.5 font-mono">
                                            <code class="truncate" x-text="item.manual_command"></code>
                                            <button type="button"
                                                    @click="copyCommand(item.key, item.manual_command)"
                                                    class="px-2 py-0.5 text-[11px] font-sans font-semibold bg-indigo-500 hover:bg-indigo-400 text-white rounded flex-shrink-0 transition">
                                                <span x-text="copiedKey === item.key ? 'Tersalin!' : 'Salin'"></span>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
            <button type="button" @click="feedback.message = ''" class="text-gray-400 hover:text-gray-600 flex-shrink-0" title="Tutup">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </template>

    {{-- ═══════════════════════════════════════════════════════ --}}
    {{-- SECTION 1: PHP RUNTIME ENVIRONMENT                     --}}
    {{-- ═══════════════════════════════════════════════════════ --}}
    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <div class="px-4 py-3 bg-gray-50 border-b border-gray-200">
            <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wider flex items-center gap-2">
                <svg class="h-4 w-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                PHP Runtime Environment
            </h3>
        </div>
        <div class="p-4 space-y-5">

            {{-- PHP Version --}}
            <div class="flex items-center justify-between p-3 rounded-md {{ $requirements['php']['pass'] ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200' }}">
                <div>
                    <span class="font-medium text-gray-700">PHP Version</span>
                    <span class="text-xs text-gray-500 block">Minimum: {{ $requirements['php']['required'] }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-sm font-mono border px-2 py-1 bg-white rounded">{{ $requirements['php']['current'] }}</span>
                    @if($requirements['php']['pass'])
                        <svg class="h-5 w-5 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    @else
                        <svg class="h-5 w-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    @endif
                </div>
            </div>

            {{-- Required Extensions --}}
            <div>
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Ekstensi Wajib</p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                    @foreach($requirements['extensions'] as $ext => $info)
                    <div class="flex items-center justify-between bg-white border border-gray-100 p-2.5 rounded-md shadow-sm">
                        <div>
                            <span class="text-gray-700 font-mono text-sm">{{ $ext }}</span>
                            <span class="text-xs text-gray-400 block">{{ $info['purpose'] }}</span>
                        </div>
                        @if($info['loaded'])
                            <span class="inline-flex items-center gap-1 text-xs font-medium text-green-700 bg-green-50 px-2 py-0.5 rounded">
                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                OK
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 text-xs font-medium text-red-700 bg-red-50 px-2 py-0.5 rounded">
                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                Missing
                            </span>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- Image Processing Driver --}}
            <div>
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Driver Pemrosesan Gambar <span class="text-gray-400 normal-case font-normal">(minimal 1 aktif)</span></p>
                <div class="grid grid-cols-2 gap-2">
                    @foreach(['gd' => 'GD Library', 'imagick' => 'ImageMagick'] as $driver => $label)
                    <div class="flex items-center justify-between bg-white border border-gray-100 p-2.5 rounded-md shadow-sm">
                        <span class="text-gray-700 font-mono text-sm">{{ $label }}</span>
                        @if($requirements['imageDriver'][$driver])
                            <span class="text-xs font-medium text-green-700 bg-green-50 px-2 py-0.5 rounded">Tersedia</span>
                        @else
                            <span class="text-xs font-medium text-gray-400 bg-gray-100 px-2 py-0.5 rounded">Tidak Ada</span>
                        @endif
                    </div>
                    @endforeach
                </div>
                @if(!$requirements['imageDriver']['pass'])
                    <p class="text-xs text-red-600 mt-1.5 flex items-center gap-1">
                        <svg class="h-3.5 w-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Minimal satu driver gambar (GD atau Imagick) harus aktif untuk upload & resize gambar.
                    </p>
                @endif
            </div>

            {{-- Database Drivers --}}
            <div>
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Driver Database <span class="text-gray-400 normal-case font-normal">(minimal 1 aktif)</span></p>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
                    @foreach($requirements['databaseDrivers'] as $driver => $info)
                    <div class="flex items-center justify-between bg-white border border-gray-100 p-2.5 rounded-md shadow-sm">
                        <div>
                            <span class="text-gray-700 font-mono text-sm">{{ $driver }}</span>
                            <span class="text-xs text-gray-400 block">{{ $info['label'] }}</span>
                        </div>
                        @if($info['loaded'])
                            <span class="text-xs font-medium text-green-700 bg-green-50 px-2 py-0.5 rounded">Tersedia</span>
                        @else
                            <span class="text-xs font-medium text-gray-400 bg-gray-100 px-2 py-0.5 rounded">Tidak Ada</span>
                        @endif
                    </div>
                    @endforeach
                </div>
                @if(!$requirements['anyDatabaseDriver'])
                    <p class="text-xs text-red-600 mt-1.5 flex items-center gap-1">
                        <svg class="h-3.5 w-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Minimal satu driver database harus aktif. Install ekstensi <code class="bg-red-100 px-1 rounded">pdo_pgsql</code>, <code class="bg-red-100 px-1 rounded">pdo_mysql</code>, atau <code class="bg-red-100 px-1 rounded">pdo_sqlite</code>.
                    </p>
                @endif
            </div>

        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════ --}}
    {{-- SECTION 2: FILE & DIRECTORY PERMISSIONS                --}}
    {{-- ═══════════════════════════════════════════════════════ --}}
    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <div class="px-4 py-3 bg-gray-50 border-b border-gray-200 flex items-center justify-between gap-2">
            <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wider flex items-center gap-2">
                <svg class="h-4 w-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/></svg>
                File & Directory Permissions
            </h3>
            <template x-if="hasUnwritablePermissions()">
                <button type="button"
                        @click="runFix('all')"
                        :disabled="busyTarget !== null"
                        class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 bg-indigo-50 hover:bg-indigo-100 px-2.5 py-1 rounded-md transition disabled:opacity-50">
                    Perbaiki Semua Izin
                </button>
            </template>
        </div>
        <div class="p-4">
            <div class="space-y-1.5">
                @foreach($requirements['permissions'] as $path => $writable)
                <div class="flex items-center justify-between gap-2 bg-white border border-gray-100 p-2.5 rounded-md shadow-sm">
                    <span class="text-gray-700 font-mono text-sm truncate">{{ $path }}</span>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <template x-if="req.permissions[@js($path)]">
                            <span class="text-xs font-medium text-green-700 bg-green-50 px-2 py-0.5 rounded border border-green-200">Writable</span>
                        </template>
                        <template x-if="!req.permissions[@js($path)]">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-medium text-red-700 bg-red-50 px-2 py-0.5 rounded border border-red-200">Not Writable</span>
                                <button type="button"
                                        @click="runFix('permission:' + @js($path))"
                                        :disabled="busyTarget !== null"
                                        class="inline-flex items-center gap-1 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 px-2.5 py-1 rounded transition">
                                    <svg x-show="busyTarget === 'permission:' + @js($path)" class="animate-spin h-3 w-3 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                    </svg>
                                    <span x-text="busyTarget === 'permission:' + @js($path) ? 'Proses...' : 'Perbaiki'"></span>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
                @endforeach
            </div>
            <p class="text-xs text-gray-500 mt-3">
                Klik tombol <strong>Perbaiki</strong> di atas untuk mengatur izin secara otomatis tanpa terminal. Jika server mengunci izin, jalankan:
                <code class="bg-gray-100 px-1.5 py-0.5 rounded text-gray-600">chmod -R 775 storage bootstrap/cache</code>
            </p>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════ --}}
    {{-- SECTION 3: APPLICATION FOUNDATION                      --}}
    {{-- ═══════════════════════════════════════════════════════ --}}
    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <div class="px-4 py-3 bg-gray-50 border-b border-gray-200">
            <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wider flex items-center gap-2">
                <svg class="h-4 w-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Application Foundation
            </h3>
        </div>
        <div class="p-4 space-y-1.5">

            {{-- Composer Vendor --}}
            <div class="flex items-center justify-between bg-white border border-gray-100 p-2.5 rounded-md shadow-sm">
                <div>
                    <span class="text-gray-700 text-sm font-medium">Composer Dependencies</span>
                    <span class="text-xs text-gray-400 block">vendor/ & autoload.php</span>
                </div>
                <template x-if="req.foundation.vendor_exists">
                    <span class="text-xs font-medium text-green-700 bg-green-50 px-2 py-0.5 rounded">Terinstall</span>
                </template>
                <template x-if="!req.foundation.vendor_exists">
                    <span class="text-xs font-medium text-red-700 bg-red-50 px-2 py-0.5 rounded">Tidak Ditemukan</span>
                </template>
            </div>

            {{-- .env File --}}
            <div class="flex items-center justify-between gap-2 bg-white border border-gray-100 p-2.5 rounded-md shadow-sm">
                <div>
                    <span class="text-gray-700 text-sm font-medium">Environment File (.env)</span>
                    <span class="text-xs text-gray-400 block">Konfigurasi aplikasi</span>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <template x-if="req.foundation.env_exists">
                        <span class="text-xs font-medium text-green-700 bg-green-50 px-2 py-0.5 rounded">Ada</span>
                    </template>
                    <template x-if="!req.foundation.env_exists">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-medium text-red-700 bg-red-50 px-2 py-0.5 rounded">Tidak Ada</span>
                            <template x-if="req.foundation.env_example_exists">
                                <button type="button"
                                        @click="runFix('env')"
                                        :disabled="busyTarget !== null"
                                        class="inline-flex items-center gap-1 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 px-2.5 py-1 rounded transition">
                                    <span x-text="busyTarget === 'env' ? 'Proses...' : 'Buat .env'"></span>
                                </button>
                            </template>
                        </div>
                    </template>
                </div>
            </div>

            {{-- APP_KEY --}}
            <div class="flex items-center justify-between gap-2 bg-white border border-gray-100 p-2.5 rounded-md shadow-sm">
                <div>
                    <span class="text-gray-700 text-sm font-medium">Encryption Key (APP_KEY)</span>
                    <span class="text-xs text-gray-400 block">Enkripsi session, cookie, & CSRF token</span>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <template x-if="req.foundation.app_key_set">
                        <span class="text-xs font-medium text-green-700 bg-green-50 px-2 py-0.5 rounded">Terkonfigurasi</span>
                    </template>
                    <template x-if="!req.foundation.app_key_set">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-medium text-red-700 bg-red-50 px-2 py-0.5 rounded">Belum Di-set</span>
                            <button type="button"
                                    @click="runFix('app_key')"
                                    :disabled="busyTarget !== null"
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 px-2.5 py-1 rounded transition">
                                <span x-text="busyTarget === 'app_key' ? 'Proses...' : 'Generate Key'"></span>
                            </button>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Storage Symlink (Multi-tier: Symlink / Route Fallback / Belum Aktif) --}}
            <div class="flex items-center justify-between gap-2 bg-white border border-gray-100 p-2.5 rounded-md shadow-sm">
                <div>
                    <span class="text-gray-700 text-sm font-medium">Storage Symlink</span>
                    <span class="text-xs text-gray-400 block" x-show="req.foundation.storage_link_mode !== 'fallback'">public/storage &rarr; storage/app/public</span>
                    <span class="text-xs text-emerald-600 block" x-show="req.foundation.storage_link_mode === 'fallback'">Mode Fallback Aktif &mdash; file publik dilayani aman melalui rute aplikasi tanpa perlu symlink server.</span>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <template x-if="req.foundation.storage_link_mode === 'symlink'">
                        <span class="text-xs font-medium text-green-700 bg-green-50 px-2 py-0.5 rounded">Aktif (Symlink)</span>
                    </template>
                    <template x-if="req.foundation.storage_link_mode === 'fallback'">
                        <span class="text-xs font-medium text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">Aktif (Mode Fallback)</span>
                    </template>
                    <template x-if="req.foundation.storage_link_mode === 'none'">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-medium text-amber-700 bg-amber-50 px-2 py-0.5 rounded">Belum Dibuat</span>
                            <button type="button"
                                    @click="runFix('storage_link')"
                                    :disabled="busyTarget !== null"
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 px-2.5 py-1 rounded transition">
                                <svg x-show="busyTarget === 'storage_link'" class="animate-spin h-3 w-3 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <span x-text="busyTarget === 'storage_link' ? 'Proses...' : 'Aktifkan'"></span>
                            </button>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Contextual Help Messages --}}
            <template x-if="!req.foundation.vendor_exists">
                <div class="mt-3 p-3 bg-red-50 border border-red-200 rounded-md">
                    <p class="text-xs text-red-700">
                        <strong>Composer belum diinstall.</strong> Jalankan perintah berikut di root direktori aplikasi:
                        <code class="block mt-1 bg-red-100 px-2 py-1 rounded">composer install --no-dev --optimize-autoloader</code>
                    </p>
                </div>
            </template>

            <template x-if="!req.foundation.env_exists">
                <div class="mt-3 p-3 bg-red-50 border border-red-200 rounded-md">
                    <p class="text-xs text-red-700">
                        <strong>File .env tidak ditemukan.</strong> Klik tombol <strong>Buat .env</strong> di atas atau salin manual:
                        <code class="block mt-1 bg-red-100 px-2 py-1 rounded">cp .env.example .env && php artisan key:generate</code>
                    </p>
                </div>
            </template>

            <template x-if="req.foundation.env_exists && !req.foundation.app_key_set">
                <div class="mt-3 p-3 bg-red-50 border border-red-200 rounded-md">
                    <p class="text-xs text-red-700">
                        <strong>APP_KEY belum di-generate.</strong> Klik tombol <strong>Generate Key</strong> di atas atau jalankan:
                        <code class="block mt-1 bg-red-100 px-2 py-1 rounded">php artisan key:generate</code>
                    </p>
                </div>
            </template>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════ --}}
    {{-- SECTION 4: FRONTEND BUILD ASSETS (NON-BLOCKING)        --}}
    {{-- ═══════════════════════════════════════════════════════ --}}
    @php $frontendReady = $requirements['frontend']['build_exists'] && $requirements['frontend']['manifest_exists']; @endphp
    <div class="bg-white rounded-lg border {{ $frontendReady ? 'border-gray-200' : 'border-amber-300' }} overflow-hidden">
        <div class="px-4 py-3 {{ $frontendReady ? 'bg-gray-50 border-b border-gray-200' : 'bg-amber-50 border-b border-amber-200' }}">
            <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wider flex items-center gap-2">
                <svg class="h-4 w-4 {{ $frontendReady ? 'text-indigo-500' : 'text-amber-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                Frontend Build Assets
                <span class="text-xs font-normal text-gray-400 normal-case ml-1">(tidak memblokir instalasi)</span>
            </h3>
        </div>
        <div class="p-4 space-y-1.5">
            <div class="flex items-center justify-between bg-white border border-gray-100 p-2.5 rounded-md shadow-sm">
                <div>
                    <span class="text-gray-700 text-sm font-medium">Build Directory</span>
                    <span class="text-xs text-gray-400 block">public/build/</span>
                </div>
                @if($requirements['frontend']['build_exists'])
                    <span class="text-xs font-medium text-green-700 bg-green-50 px-2 py-0.5 rounded">Ada</span>
                @else
                    <span class="text-xs font-medium text-amber-700 bg-amber-50 px-2 py-0.5 rounded">Belum Ada</span>
                @endif
            </div>

            <div class="flex items-center justify-between bg-white border border-gray-100 p-2.5 rounded-md shadow-sm">
                <div>
                    <span class="text-gray-700 text-sm font-medium">Vite Manifest</span>
                    <span class="text-xs text-gray-400 block">manifest.json</span>
                </div>
                @if($requirements['frontend']['manifest_exists'])
                    <span class="text-xs font-medium text-green-700 bg-green-50 px-2 py-0.5 rounded">Ada</span>
                @else
                    <span class="text-xs font-medium text-amber-700 bg-amber-50 px-2 py-0.5 rounded">Belum Ada</span>
                @endif
            </div>

            @if(!$frontendReady)
                <div class="mt-3 p-3 bg-amber-50 border border-amber-200 rounded-md">
                    <p class="text-xs text-amber-800">
                        <strong>Aset frontend belum di-compile.</strong> Halaman utama aplikasi tidak akan tampil dengan benar tanpa build assets.
                        <code class="block mt-1 bg-amber-100 px-2 py-1 rounded text-amber-900">npm install && npm run build</code>
                    </p>
                </div>
            @endif
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════ --}}
    {{-- SECTION 5: OPTIONAL FEATURES (COLLAPSIBLE BY DEFAULT)  --}}
    {{-- ═══════════════════════════════════════════════════════ --}}
    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden" x-data="{ open: false }">
        <button type="button"
                @click="open = !open"
                class="w-full px-4 py-3 bg-gray-50 hover:bg-gray-100/70 transition flex items-center justify-between gap-2 text-left"
                :class="open ? 'border-b border-gray-200' : ''">
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 text-indigo-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                <span class="text-sm font-semibold text-gray-700 uppercase tracking-wider">Fitur Opsional</span>
                <span class="text-xs font-normal text-gray-500 bg-gray-200/70 px-2 py-0.5 rounded-full">Tidak memblokir instalasi</span>
            </div>
            <div class="flex items-center gap-1.5 text-xs text-gray-500">
                <span x-text="open ? 'Sembunyikan' : 'Lihat Detail'"></span>
                <svg class="h-4 w-4 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </div>
        </button>

        <div x-show="open" x-transition class="p-4 space-y-4">

            {{-- System Binaries --}}
            <div>
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Binary Sistem Eksternal</p>
                <div class="space-y-1.5">
                    @foreach($requirements['optionalBinaries'] as $binary => $info)
                    <div class="flex items-center justify-between bg-white border border-gray-100 p-2.5 rounded-md shadow-sm">
                        <div>
                            <span class="text-gray-700 font-mono text-sm">{{ $binary }}</span>
                            <span class="text-xs text-gray-400 block">{{ $info['purpose'] }}</span>
                        </div>
                        @if($info['available'] === null)
                            <span class="text-xs font-medium text-gray-400 bg-gray-100 px-2 py-0.5 rounded" title="exec() disabled, tidak dapat memeriksa">Tidak Dapat Dicek</span>
                        @elseif($info['available'])
                            <span class="text-xs font-medium text-green-700 bg-green-50 px-2 py-0.5 rounded">Tersedia</span>
                        @else
                            <span class="text-xs font-medium text-amber-700 bg-amber-50 px-2 py-0.5 rounded">Tidak Tersedia</span>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- Critical PHP Functions --}}
            <div>
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Fungsi PHP Kritis</p>
                <div class="space-y-1.5">
                    @foreach($requirements['criticalFunctions'] as $func => $info)
                    <div class="flex items-center justify-between bg-white border border-gray-100 p-2.5 rounded-md shadow-sm">
                        <div>
                            <span class="text-gray-700 font-mono text-sm">{{ $func }}()</span>
                            <span class="text-xs text-gray-400 block">{{ $info['purpose'] }}</span>
                        </div>
                        @if(!$info['disabled'])
                            <span class="text-xs font-medium text-green-700 bg-green-50 px-2 py-0.5 rounded">Aktif</span>
                        @else
                            <span class="text-xs font-medium text-amber-700 bg-amber-50 px-2 py-0.5 rounded">Disabled</span>
                        @endif
                    </div>
                    @endforeach
                </div>
                @if(collect($requirements['criticalFunctions'])->where('disabled', true)->isNotEmpty())
                    <p class="text-xs text-amber-700 mt-2 italic">
                        Beberapa fungsi PHP dinonaktifkan. Ini umum pada shared hosting (aaPanel/cPanel) dan IAMJOS sudah menyiapkan mekanisme fallback otomatis.
                    </p>
                @endif
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════ --}}
    {{-- STATUS BANNER & ACTION BUTTONS                         --}}
    {{-- ═══════════════════════════════════════════════════════ --}}
    <div class="pt-4 border-t border-gray-200">
        <template x-if="!req.allPass">
            <div class="mb-4 p-3.5 bg-red-50 border border-red-200 rounded-lg flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-start gap-2.5">
                    <svg class="h-5 w-5 text-red-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div>
                        <p class="text-sm text-red-800 font-semibold">Persyaratan Belum Terpenuhi</p>
                        <p class="text-xs text-red-600 mt-0.5">Klik <strong>Perbaiki Semua</strong> atau tombol <strong>Perbaiki</strong> di masing-masing item merah untuk menyelesaikan otomatis tanpa terminal.</p>
                    </div>
                </div>
                <template x-if="req.fixableCount > 0">
                    <button type="button"
                            @click="runFix('all')"
                            :disabled="busyTarget !== null"
                            class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-md text-xs font-semibold text-white bg-red-600 hover:bg-red-700 disabled:opacity-60 transition whitespace-nowrap flex-shrink-0">
                        <span x-text="busyTarget === 'all' ? 'Memperbaiki...' : 'Perbaiki Otomatis'"></span>
                    </button>
                </template>
            </div>
        </template>

        <template x-if="req.allPass">
            <div class="mb-4 p-3.5 bg-green-50 border border-green-200 rounded-lg flex items-start gap-2.5">
                <svg class="h-5 w-5 text-green-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div>
                    <p class="text-sm text-green-800 font-semibold">Semua Persyaratan Wajib Terpenuhi!</p>
                    <p class="text-xs text-green-600 mt-0.5">Server Anda siap. Anda dapat melanjutkan ke tahap konfigurasi database.</p>
                </div>
            </div>
        </template>

        <div class="flex justify-end gap-3">
            <a href="{{ route('install.index') }}" class="px-5 py-2.5 border border-gray-300 text-gray-700 rounded-md hover:bg-gray-50 transition text-sm font-medium">
                Re-Check
            </a>

            <a :href="req.allPass ? step2Url : '#'"
               class="px-5 py-2.5 rounded-md text-sm font-medium transition"
               :class="req.allPass ? 'bg-indigo-600 text-white hover:bg-indigo-700 shadow-sm' : 'bg-indigo-300 text-white cursor-not-allowed'"
               @click="if (!req.allPass) { $event.preventDefault(); alert('Selesaikan semua persyaratan wajib (bertanda merah) sebelum melanjutkan ke tahap berikutnya.'); }">
                Next Step &rarr;
            </a>
        </div>
    </div>
</div>

<script>
function installPreFlight(initialRequirements, fixUrl, step2Url) {
    return {
        req: initialRequirements,
        fixUrl: fixUrl,
        step2Url: step2Url,
        busyTarget: null,
        feedback: { type: 'success', message: '' },
        manualFixes: [],
        copiedKey: null,

        hasUnwritablePermissions() {
            return Object.values(this.req.permissions || {}).some(v => !v);
        },

        async runFix(target) {
            if (this.busyTarget !== null) return;

            this.busyTarget = target;
            this.feedback = { type: 'success', message: '' };
            this.manualFixes = [];

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            try {
                const response = await fetch(this.fixUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ target: target }),
                });

                const data = await response.json();

                if (data.requirements) {
                    this.req = data.requirements;
                }

                this.manualFixes = Array.isArray(data.failedItems) ? data.failedItems : [];
                this.feedback = {
                    type: data.success ? 'success' : (this.manualFixes.length > 0 ? 'warning' : 'error'),
                    message: data.message || (data.success ? 'Perbaikan berhasil dijalankan.' : 'Sebagian perbaikan gagal dijalankan.'),
                };
            } catch (err) {
                this.feedback = {
                    type: 'error',
                    message: 'Terjadi kesalahan koneksi saat menjalankan perbaikan otomatis. Silakan coba lagi atau klik Re-Check.',
                };
            } finally {
                this.busyTarget = null;
            }
        },

        async copyCommand(key, command) {
            try {
                await navigator.clipboard.writeText(command);
                this.copiedKey = key;
                setTimeout(() => {
                    if (this.copiedKey === key) this.copiedKey = null;
                }, 2000);
            } catch (e) {
                // Fallback jika clipboard API tidak tersedia di HTTP non-HTTPS
                const el = document.createElement('textarea');
                el.value = command;
                document.body.appendChild(el);
                el.select();
                document.execCommand('copy');
                document.body.removeChild(el);
                this.copiedKey = key;
                setTimeout(() => {
                    if (this.copiedKey === key) this.copiedKey = null;
                }, 2000);
            }
        }
    };
}
</script>

@endsection
