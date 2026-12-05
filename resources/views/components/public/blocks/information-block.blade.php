@props(['journal', 'block'])

<div class="-mx-3.5 -my-3.5">
    <a href="{{ route('journal.info.readers', $journal->slug) }}"
        class="tf-sidebar-item {{ request()->routeIs('journal.info.readers') ? 'is-active' : '' }}">
        <span>{{ __('For Readers') }}</span>
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0 text-[#777777]">
            <polyline points="9 18 15 12 9 6"></polyline>
        </svg>
    </a>
    <a href="{{ route('journal.info.authors', $journal->slug) }}"
        class="tf-sidebar-item {{ request()->routeIs('journal.info.authors') ? 'is-active' : '' }}">
        <span>{{ __('For Authors') }}</span>
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0 text-[#777777]">
            <polyline points="9 18 15 12 9 6"></polyline>
        </svg>
    </a>
    <a href="{{ route('journal.info.librarians', $journal->slug) }}"
        class="tf-sidebar-item {{ request()->routeIs('journal.info.librarians') ? 'is-active' : '' }}">
        <span>{{ __('For Librarians') }}</span>
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0 text-[#777777]">
            <polyline points="9 18 15 12 9 6"></polyline>
        </svg>
    </a>
</div>
