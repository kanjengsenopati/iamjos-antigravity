@props(['journal', 'block'])
@php
    $categories = \App\Models\Category::where('journal_id', $journal->id)->ordered()->get();
@endphp

<div class="text-[13px] text-[#333333]">
    @if($categories->count() > 0)
        <ul class="divide-y divide-[#E5E5E5]">
            @foreach($categories as $category)
                <li class="py-1.5 first:pt-0 last:pb-0">
                    <a href="{{ route('journal.public.search', ['journal' => $journal->slug, 'category' => $category->id]) }}"
                       class="tf-link flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0 text-[#555555]">
                            <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                            <line x1="7" y1="7" x2="7.01" y2="7"></line>
                        </svg>
                        <span>{{ $category->name }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    @else
        <p class="text-xs text-[#555555]">{{ __('No categories available.') }}</p>
    @endif
</div>
