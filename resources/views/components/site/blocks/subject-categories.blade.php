{{-- Subject Categories Block - Editorial Crisp Discipline Tiles --}}
@props(['block', 'data' => []])

@php
    $config = $block->config ?? [];
    $title = trim((string) ($config['title'] ?? '')) ?: __('Browse by Subject');
    $subtitle = trim((string) ($config['subtitle'] ?? '')) ?: __('Find journals and articles in your research discipline');
    $columns = (int) ($config['columns'] ?? 4);
    $showCount = $config['show_count'] ?? true;

    $gridColsMap = [
        2 => 'lg:grid-cols-2',
        3 => 'lg:grid-cols-3',
        4 => 'lg:grid-cols-4',
        6 => 'lg:grid-cols-6',
    ];
    $gridColsClass = $gridColsMap[$columns] ?? 'lg:grid-cols-4';

    $categories = $data['categories'] ?? collect([]);
@endphp

@if($categories->isNotEmpty())
<section class="py-12 bg-[#FAFAFA] border-b border-[#E5E5E5]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {{-- Section Header --}}
        <div class="tf-section-header">
            <div class="min-w-0">
                <h2 class="tf-h2">{{ __($title) }}</h2>
                @if($subtitle)
                    <p class="text-xs text-[#555555] mt-0.5">{{ __($subtitle) }}</p>
                @endif
            </div>
            <a href="{{ route('portal.search') }}" class="tf-link text-[13px] font-semibold shrink-0">
                {{ __('Explore all subjects') }} &rarr;
            </a>
        </div>

        {{-- Discipline Grid --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 {{ $gridColsClass }} gap-3.5">
            @foreach($categories as $category)
                @php
                    $slug = $category['slug'] ?? \Illuminate\Support\Str::slug($category['name']);
                    $count = (int) ($category['journal_count'] ?? 0);
                @endphp

                <a href="{{ route('portal.search', ['q' => $category['name'], 'subject' => $slug]) }}"
                   class="tf-subject-tile group flex items-center gap-3 p-3.5 bg-white border border-[#DCDCDC] hover:border-[var(--tf-link,#005596)] hover:bg-[#EEF4FA] rounded-[3px] transition-colors">
                    <div class="w-9 h-9 rounded-[2px] border border-[#E5E5E5] bg-[#F4F4F4] group-hover:bg-white flex items-center justify-center shrink-0 text-[#10147E]">
                        <i class="fa-solid {{ $category['icon'] ?? 'fa-folder' }} text-sm"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-[13px] font-bold text-[#222222] group-hover:text-[var(--tf-link,#005596)] truncate"
                            title="{{ $category['name'] }}">
                            {{ $category['name'] }}
                        </h3>
                        @if($showCount && $count > 0)
                            <span class="text-[11px] text-[#555555] tabular-nums">
                                {{ number_format($count) }} {{ __('Journals') }}
                            </span>
                        @elseif(!empty($category['description']))
                            <span class="text-[11px] text-[#555555] block truncate">
                                {{ Str::limit(strip_tags($category['description']), 45) }}
                            </span>
                        @endif
                    </div>
                    <svg class="w-3.5 h-3.5 text-[#777777] group-hover:text-[var(--tf-link,#005596)] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif
