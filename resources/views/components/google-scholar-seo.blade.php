@props(['analysis'])
@php
    $isId = app()->getLocale() === 'id';
@endphp
<div x-data="{ get currentAnalysis() { return (typeof seoAnalysis !== 'undefined' && seoAnalysis) ? seoAnalysis : @js($analysis); } }"
    class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden h-full">
    {{-- Header --}}
    <div class="px-6 py-4 border-b border-gray-200 bg-gray-50 flex justify-between items-center">
        <h3 class="font-bold text-gray-900 flex items-center gap-2">
            <i class="fa-brands fa-google-scholar text-blue-500 text-lg"></i>
            {{ $isId ? 'Peramal Google Scholar' : 'Google Scholar Forecaster' }}
        </h3>

        <span class="px-3 py-1 rounded-full text-xs font-bold border"
            :class="{
                'text-green-600 bg-green-50 border-green-200': currentAnalysis.status === 'good',
                'text-amber-600 bg-amber-50 border-amber-200': currentAnalysis.status === 'warning',
                'text-red-600 bg-red-50 border-red-200': currentAnalysis.status === 'bad',
                'text-gray-600 bg-gray-50 border-gray-200': !['good', 'warning', 'bad'].includes(currentAnalysis.status)
            }"
            x-text="currentAnalysis.status ? (currentAnalysis.status.charAt(0).toUpperCase() + currentAnalysis.status.slice(1)) : 'Unknown'">
            {{ ucfirst($analysis['status']) }}
        </span>
    </div>

    <div class="p-6">
        {{-- Score Section --}}
        <div class="flex flex-col items-center justify-center mb-10">
            <div class="relative w-32 h-32">
                <svg class="w-full h-full transform -rotate-90" viewBox="0 0 100 100">
                    <circle class="text-gray-100" stroke-width="8" stroke="currentColor" fill="transparent" r="40"
                        cx="50" cy="50" />
                    <circle class="transition-all duration-1000 ease-out"
                        :class="{
                            'text-green-500': currentAnalysis.status === 'good',
                            'text-amber-500': currentAnalysis.status === 'warning',
                            'text-red-500': currentAnalysis.status === 'bad',
                            'text-gray-500': !['good', 'warning', 'bad'].includes(currentAnalysis.status)
                        }"
                        stroke-width="8"
                        stroke-linecap="round" stroke="currentColor" fill="transparent" r="40" cx="50"
                        cy="50" stroke-dasharray="251.2"
                        :stroke-dashoffset="251.2 - (251.2 * (currentAnalysis.score || 0)) / 100" />
                </svg>
                <div class="absolute inset-0 flex items-center justify-center">
                    <span class="text-4xl font-extrabold"
                        :class="{
                            'text-green-500': currentAnalysis.status === 'good',
                            'text-amber-500': currentAnalysis.status === 'warning',
                            'text-red-500': currentAnalysis.status === 'bad',
                            'text-gray-500': !['good', 'warning', 'bad'].includes(currentAnalysis.status)
                        }"
                        x-text="currentAnalysis.score ?? 0">{{ $analysis['score'] }}</span>
                </div>
            </div>
            <div class="mt-2 text-center">
                <span class="text-xs text-slate-600 uppercase font-bold tracking-[-0.015em]">
                    {{ $isId ? 'Skor Persyaratan Pengindeksan' : 'Indexing Requirement Score' }}
                </span>
            </div>
        </div>

        {{-- Checklist --}}
        <div class="space-y-4">
            <template x-for="(check, index) in (currentAnalysis.checks || [])" :key="index">
                <div
                    class="flex items-start gap-3 p-3 rounded-lg hover:bg-gray-50 transition-colors border border-transparent hover:border-gray-100">
                    <div class="flex-shrink-0 mt-0.5">
                        <template x-if="check.status === true">
                            <div class="w-5 h-5 rounded-full bg-green-100 flex items-center justify-center">
                                <i class="fa-solid fa-check text-green-600 text-xs"></i>
                            </div>
                        </template>
                        <template x-if="check.status === 'warning'">
                            <div class="w-5 h-5 rounded-full bg-amber-100 flex items-center justify-center">
                                <i class="fa-solid fa-exclamation text-amber-600 text-xs"></i>
                            </div>
                        </template>
                        <template x-if="check.status !== true && check.status !== 'warning'">
                            <div class="w-5 h-5 rounded-full bg-red-100 flex items-center justify-center">
                                <i class="fa-solid fa-xmark text-red-600 text-xs"></i>
                            </div>
                        </template>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-gray-900" x-text="check.label"></p>
                        <p class="text-xs text-slate-600 mt-0.5" x-text="check.message"></p>
                    </div>
                </div>
            </template>
        </div>

        <div class="mt-6 pt-4 border-t border-gray-100">
            <p class="text-xs text-center text-slate-600">
                <i class="fa-solid fa-circle-info mr-1"></i>
                {{ $isId ? 'Berdasarkan Panduan Pengindeksan Google Scholar' : 'Based on Google Scholar Indexing Guidelines' }}
            </p>
        </div>
    </div>
</div>
