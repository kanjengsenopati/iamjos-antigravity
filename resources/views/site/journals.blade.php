@extends('layouts.portal')

@section('title', __('Browse Journals') . ' - ' . \App\Facades\Settings::site('site_title', 'IAMJOS'))

@php
    $brandColor = $settings['primary_color'] ?? '#10147E';
@endphp

@section('content')
<div x-data="{ mobileFiltersOpen: false }" class="pb-14">

    {{-- ============================================ --}}
    {{-- T&F BANNER HEADER BAND --}}
    {{-- ============================================ --}}
    <div class="bg-[#F4F4F4] border-b border-[#DCDCDC]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-7">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-5">
                <div class="max-w-2xl">
                    <h1 class="tf-h1 tf-serif mb-2">{{ __('Browse Journals') }}</h1>
                    <p class="text-sm sm:text-base text-[#555555] leading-relaxed">
                        {{ __('Explore our collection of peer-reviewed academic journals across diverse scholarly disciplines.') }}
                    </p>
                </div>

                {{-- Quick Sort / Mobile Filter Toggle --}}
                <div class="flex items-center gap-3 shrink-0">
                    <button @click="mobileFiltersOpen = true"
                            type="button"
                            class="lg:hidden tf-btn-outline text-xs py-2 px-3.5">
                        <i class="fa-solid fa-sliders"></i>
                        <span>{{ __('Filters') }}</span>
                    </button>

                    <div class="flex items-center gap-2 bg-white border border-[#CCCCCC] rounded-[3px] px-3 py-1.5">
                        <label for="portal-journals-sort" class="text-xs font-semibold text-[#555555] whitespace-nowrap">
                            {{ __('Sort By') }}:
                        </label>
                        <select id="portal-journals-sort"
                                onchange="window.location.href=this.value"
                                class="bg-transparent border-none text-xs font-semibold text-[#222222] focus:ring-0 cursor-pointer py-0 pl-1 pr-6">
                            <option value="{{ route('portal.journals', array_merge(request()->query(), ['sort' => 'name'])) }}"
                                    {{ $sort == 'name' ? 'selected' : '' }}>{{ __('Name (A-Z)') }}</option>
                            <option value="{{ route('portal.journals', array_merge(request()->query(), ['sort' => 'newest'])) }}"
                                    {{ $sort == 'newest' ? 'selected' : '' }}>{{ __('Recently Added') }}</option>
                            <option value="{{ route('portal.journals', array_merge(request()->query(), ['sort' => 'articles'])) }}"
                                    {{ $sort == 'articles' ? 'selected' : '' }}>{{ __('Most Popular') }}</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ============================================ --}}
    {{-- MAIN GRID CONTAINER --}}
    {{-- ============================================ --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-7">

            {{-- SIDEBAR: DESKTOP --}}
            <aside class="hidden lg:block lg:col-span-3">
                <div class="sticky top-20">
                    <x-site.journal-sidebar
                        :search="$search"
                        :sort="$sort"
                        :alpha="$alpha"
                        :alphabet="$alphabet"
                        :subject-categories="$subjectCategories"
                        :accreditations="$accreditations"
                        :brand-color="$brandColor"
                    />
                </div>
            </aside>

            {{-- MOBILE DRAWER: FILTERS --}}
            <template x-teleport="body">
                <div x-show="mobileFiltersOpen"
                     x-cloak
                     class="fixed inset-0 z-[100] lg:hidden tf-public">

                    {{-- Backdrop --}}
                    <div x-show="mobileFiltersOpen"
                         x-transition:enter="ease-out duration-200"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-transition:leave="ease-in duration-150"
                         @click="mobileFiltersOpen = false"
                         class="fixed inset-0 bg-black/50">
                    </div>

                    {{-- Drawer Panel --}}
                    <div x-show="mobileFiltersOpen"
                         x-transition:enter="transform transition ease-out duration-200"
                         x-transition:enter-start="translate-x-full"
                         x-transition:enter-end="translate-x-0"
                         x-transition:leave="transform transition ease-in duration-150"
                         class="fixed right-0 top-0 bottom-0 w-full max-w-sm bg-white border-l border-[#DCDCDC] flex flex-col">

                        {{-- Header --}}
                        <div class="flex items-center justify-between px-5 py-4 bg-[#F4F4F4] border-b border-[#DCDCDC]">
                            <h3 class="tf-h2">{{ __('Filters') }}</h3>
                            <button @click="mobileFiltersOpen = false"
                                    type="button"
                                    class="tf-btn-utility px-2.5 py-1.5"
                                    aria-label="{{ __('Close filters') }}">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>

                        {{-- Body --}}
                        <div class="flex-1 overflow-y-auto p-5 custom-scrollbar">
                            <x-site.journal-sidebar
                                :search="$search"
                                :sort="$sort"
                                :alpha="$alpha"
                                :alphabet="$alphabet"
                                :subject-categories="$subjectCategories"
                                :accreditations="$accreditations"
                                :brand-color="$brandColor"
                            />
                        </div>

                        {{-- Footer --}}
                        <div class="p-4 border-t border-[#DCDCDC] bg-[#F4F4F4]">
                            <button @click="mobileFiltersOpen = false"
                                    type="button"
                                    class="tf-btn-primary w-full justify-center">
                                {{ __('Close') }}
                            </button>
                        </div>
                    </div>
                </div>
            </template>

            {{-- CONTENT AREA --}}
            <main class="lg:col-span-9 min-w-0">

                {{-- Status Bar --}}
                <div class="tf-section-header flex-wrap">
                    <p class="text-sm text-[#555555]">
                        {{ __('Showing') }}
                        <strong class="text-[#222222]">{{ $journals->firstItem() ?? 0 }}–{{ $journals->lastItem() ?? 0 }}</strong>
                        {{ __('of') }}
                        <strong class="text-[#222222]">{{ $totalJournals }}</strong>
                        {{ __('journals') }}
                    </p>

                    {{-- Quick Filter Indicator --}}
                    @if($search || ($alpha && $alpha !== 'all'))
                        <div class="flex flex-wrap items-center gap-2">
                            @if($search)
                                <span class="tf-badge-neutral gap-1.5">
                                    <span>{{ __('Search') }}: "{{ Str::limit($search, 18) }}"</span>
                                    <a href="{{ route('portal.journals', array_merge(request()->except('search'))) }}"
                                       class="text-[#555555] hover:text-[#222222]" aria-label="{{ __('Clear search') }}">
                                        <i class="fa-solid fa-xmark text-[10px]"></i>
                                    </a>
                                </span>
                            @endif
                            @if($alpha && $alpha !== 'all')
                                <span class="tf-badge-neutral gap-1.5">
                                    <span>{{ __('Index') }}: {{ strtoupper($alpha) }}</span>
                                    <a href="{{ route('portal.journals', array_merge(request()->except('alpha'))) }}"
                                       class="text-[#555555] hover:text-[#222222]" aria-label="{{ __('Clear index') }}">
                                        <i class="fa-solid fa-xmark text-[10px]"></i>
                                    </a>
                                </span>
                            @endif
                            <a href="{{ route('portal.journals') }}" class="tf-link text-xs font-semibold">
                                {{ __('Clear all') }}
                            </a>
                        </div>
                    @endif
                </div>

                {{-- Journal Cards Grid --}}
                @if($journals->count() > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                        @foreach($journals as $journal)
                            <x-site.journal-card :journal="$journal" :brand-color="$brandColor" />
                        @endforeach
                    </div>

                    {{-- Pagination --}}
                    @if($journals->hasPages())
                        <div class="mt-10 pt-4 border-t border-[#DCDCDC]">
                            {{ $journals->links() }}
                        </div>
                    @endif
                @else
                    {{-- Editorial Empty State --}}
                    <div class="bg-[#F4F4F4] border border-[#DCDCDC] rounded-[3px] p-12 text-center">
                        <i class="fa-solid fa-book-open text-3xl text-[#777777] mb-3"></i>
                        <h2 class="tf-h2 mb-2">{{ __('No Journals Found') }}</h2>
                        <p class="text-sm text-[#555555] max-w-md mx-auto mb-6 leading-relaxed">
                            {{ __('We could not find any journals matching your current criteria. Try broadening your search or clearing active filters.') }}
                        </p>
                        <a href="{{ route('portal.journals') }}" class="tf-btn-primary">
                            <i class="fa-solid fa-arrow-rotate-left text-xs"></i>
                            <span>{{ __('View All Journals') }}</span>
                        </a>
                    </div>
                @endif

            </main>
        </div>
    </div>
</div>

<style>
    .custom-scrollbar::-webkit-scrollbar { width: 5px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: #DCDCDC; border-radius: 2px; }
</style>
@endsection
