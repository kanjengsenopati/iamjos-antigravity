@props(['journal', 'block'])

<div class="-mx-3.5 -my-3.5">
    <a href="{{ route('journal.public.about', $journal->slug) }}"
        class="tf-sidebar-item {{ request()->routeIs('journal.public.about') ? 'is-active' : '' }}">
        <span>{{ __('For Readers') }}</span>
        <i class="fa-solid fa-chevron-right text-[10px] text-[#777777]"></i>
    </a>
    <a href="{{ route('journal.public.author-guidelines', $journal->slug) }}"
        class="tf-sidebar-item {{ request()->routeIs('journal.public.author-guidelines') ? 'is-active' : '' }}">
        <span>{{ __('For Authors') }}</span>
        <i class="fa-solid fa-chevron-right text-[10px] text-[#777777]"></i>
    </a>
    <a href="{{ route('journal.public.editorial-team', $journal->slug) }}"
        class="tf-sidebar-item {{ request()->routeIs('journal.public.editorial-team') ? 'is-active' : '' }}">
        <span>{{ __('For Librarians') }}</span>
        <i class="fa-solid fa-chevron-right text-[10px] text-[#777777]"></i>
    </a>
</div>
