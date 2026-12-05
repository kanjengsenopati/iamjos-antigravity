@props(['search', 'sort', 'alpha', 'alphabet', 'subjectCategories' => collect(), 'accreditations' => collect(), 'brandColor' => '#10147E'])

@php
    $accreditationColorMap = [
        'blue' => 'bg-blue-100 text-blue-700 border-blue-200',
        'indigo' => 'bg-indigo-100 text-indigo-700 border-indigo-200',
        'emerald' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
        'green' => 'bg-green-100 text-green-700 border-green-200',
        'teal' => 'bg-teal-100 text-teal-700 border-teal-200',
        'amber' => 'bg-amber-100 text-amber-700 border-amber-200',
        'yellow' => 'bg-yellow-100 text-yellow-700 border-yellow-200',
        'orange' => 'bg-orange-100 text-orange-700 border-orange-200',
        'red' => 'bg-red-100 text-red-700 border-red-200',
        'purple' => 'bg-purple-100 text-purple-700 border-purple-200',
        'slate' => 'bg-slate-100 text-slate-700 border-slate-200',
        'gray' => 'bg-gray-100 text-gray-700 border-gray-200',
    ];
@endphp

<div class="space-y-5">
    {{-- SEARCH SECTION --}}
    <div class="tf-card overflow-hidden">
        <div class="tf-card-header flex items-center gap-2">
            <i class="fa-solid fa-magnifying-glass text-[var(--tf-primary)] text-xs"></i>
            <h3 class="tf-card-title">{{ __('Search Journals') }}</h3>
        </div>
        <div class="p-4">
            <form action="{{ route('portal.journals') }}" method="GET" class="space-y-2.5">
                <div>
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           placeholder="{{ __('Find by title or key...') }}"
                           class="tf-input w-full">
                </div>

                {{-- Preserve existing query params --}}
                @if($sort) <input type="hidden" name="sort" value="{{ $sort }}"> @endif
                @if($alpha && $alpha !== 'all') <input type="hidden" name="alpha" value="{{ $alpha }}"> @endif

                <button type="submit" class="tf-btn-primary w-full justify-center text-xs py-2">
                    <i class="fa-solid fa-magnifying-glass text-[11px]"></i>
                    <span>{{ __('Search') }}</span>
                </button>
            </form>
        </div>
    </div>

    {{-- ALPHABETICAL FILTER --}}
    <div class="tf-card overflow-hidden">
        <div class="tf-card-header flex items-center justify-between">
            <h3 class="tf-card-title flex items-center gap-2">
                <i class="fa-solid fa-font text-[var(--tf-primary)] text-xs"></i>
                <span>{{ __('A–Z Index') }}</span>
            </h3>
            @if($alpha && $alpha !== 'all')
                <a href="{{ route('portal.journals', array_merge(request()->except('alpha'))) }}"
                   class="text-[11px] font-semibold tf-link">
                    {{ __('Clear') }}
                </a>
            @endif
        </div>

        <div class="p-4">
            <div class="grid grid-cols-6 gap-1.5">
                {{-- 'All' Button --}}
                <a href="{{ route('portal.journals', array_merge(request()->except('alpha'))) }}"
                   class="col-span-2 h-8 flex items-center justify-center rounded-[2px] text-xs font-bold border uppercase transition-colors {{ (empty($alpha) || $alpha === 'all') ? 'bg-[#10147E] text-white border-[#10147E]' : 'bg-[#F4F4F4] text-[#333333] border-[#DCDCDC] hover:border-[var(--tf-link)] hover:text-[var(--tf-link)]' }}">
                    {{ __('All') }}
                </a>

                {{-- Letter Buttons --}}
                @foreach($alphabet as $letter)
                    @if($letter !== 'all')
                        <a href="{{ route('portal.journals', array_merge(request()->query(), ['alpha' => $letter])) }}"
                           class="h-8 flex items-center justify-center rounded-[2px] text-xs font-bold border uppercase transition-colors {{ $alpha === $letter ? 'bg-[#10147E] text-white border-[#10147E]' : 'bg-[#F4F4F4] text-[#333333] border-[#DCDCDC] hover:border-[var(--tf-link)] hover:text-[var(--tf-link)]' }}">
                            {{ $letter }}
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
    </div>

    {{-- SUBJECT FIELDS (Active Discovery Links) --}}
    @if($subjectCategories->isNotEmpty())
        <div class="tf-card overflow-hidden">
            <div class="tf-card-header flex items-center gap-2">
                <i class="fa-solid fa-layer-group text-[var(--tf-primary)] text-xs"></i>
                <h3 class="tf-card-title">{{ __('Subject Fields') }}</h3>
            </div>
            <div class="divide-y divide-[#E5E5E5] max-h-60 overflow-y-auto custom-sidebar-scroll">
                @foreach($subjectCategories as $category)
                    <a href="{{ route('portal.search', ['q' => $category->name, 'subject' => $category->slug]) }}"
                       class="tf-sidebar-item">
                        <span class="truncate">{{ $category->name }}</span>
                        <i class="fa-solid fa-chevron-right text-[10px] text-[#777777] shrink-0"></i>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ACCREDITATIONS --}}
    @if($accreditations->isNotEmpty())
        <div class="tf-card overflow-hidden">
            <div class="tf-card-header flex items-center gap-2">
                <i class="fa-solid fa-award text-[var(--tf-primary)] text-xs"></i>
                <h3 class="tf-card-title">{{ __('Accreditations') }}</h3>
            </div>
            <div class="p-3 space-y-2">
                @foreach($accreditations as $accreditation)
                    @php
                        $colorKey = strtolower((string) ($accreditation->color ?? 'slate'));
                        $badgeClasses = $accreditationColorMap[$colorKey] ?? $accreditationColorMap['slate'];
                    @endphp
                    <div class="flex items-center gap-2.5 px-2 py-1.5 rounded-[2px] border border-[#E5E5E5] bg-[#FAFAFA]">
                        <span class="w-6 h-6 shrink-0 flex items-center justify-center rounded-[2px] border text-[10px] font-bold {{ $badgeClasses }}">
                            {{ $accreditation->level }}
                        </span>
                        <span class="text-xs font-medium text-[#333333] truncate">{{ $accreditation->name }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

<style>
    .custom-sidebar-scroll::-webkit-scrollbar { width: 4px; }
    .custom-sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
    .custom-sidebar-scroll::-webkit-scrollbar-thumb { background: #DCDCDC; border-radius: 2px; }
</style>
