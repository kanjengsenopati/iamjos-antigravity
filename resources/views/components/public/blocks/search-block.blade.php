{{-- Search Block - System Component (T&F Crisp Style) --}}
@props(['journal', 'block'])

<form action="{{ route('journal.public.search', $journal->slug) }}" method="GET">
    <div class="flex items-stretch">
        <input type="text" name="q" 
            placeholder="{{ __('Search articles...') }}"
            class="tf-input flex-1 min-w-0 rounded-r-none border-r-0 text-[13px]">
        <button type="submit" 
            class="tf-btn-primary rounded-l-none px-3 text-[13px]"
            aria-label="{{ __('Search') }}">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
        </button>
    </div>
</form>
