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
            <i class="fa-solid fa-search text-xs"></i>
        </button>
    </div>
</form>
