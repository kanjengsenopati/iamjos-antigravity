<x-layouts.public :journal="$journal" :title="$page->title . ' - ' . $journal->name">
    <div>
        {{-- Page Header --}}
        @if ($page->show_title ?? true)
            <div class="tf-section-header">
                <h1 class="tf-h1 flex items-center gap-2.5">
                    @if ($page->icon)
                        <i class="{{ $page->icon }} text-[var(--tf-primary)] text-xl"></i>
                    @endif
                    <span>{{ $page->title }}</span>
                </h1>
            </div>
        @endif

        {{-- Page Content --}}
        <div class="tf-card p-6 sm:p-8">
            <div class="prose prose-sm sm:prose-base max-w-none text-[#333333] leading-relaxed">
                {!! clean($page->content) !!}
            </div>
        </div>

        {{-- Back Button --}}
        <div class="mt-6">
            <a href="{{ route('journal.public.home', $journal->slug) }}" class="tf-btn-outline">
                <i class="fa-solid fa-arrow-left text-xs"></i>
                {{ __('Back to Home') }}
            </a>
        </div>
    </div>
</x-layouts.public>
