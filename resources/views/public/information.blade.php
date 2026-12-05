<x-layouts.public :journal="$journal" :settings="$settings" :title="$title">
    <div class="lg:grid lg:grid-cols-12 lg:gap-7">
        {{-- Section Navigation --}}
        <aside class="mb-6 lg:mb-0 lg:col-span-4">
            <div class="tf-sidebar-menu">
                <div class="tf-card-header">
                    <h2 class="tf-card-title">{{ __('Information') }}</h2>
                </div>
                <nav aria-label="{{ __('Information Sections') }}">
                    <a href="{{ route('journal.info.readers', ['journal' => $journal->slug]) }}"
                       class="tf-sidebar-item {{ Route::is('journal.info.readers') ? 'is-active' : '' }}">
                        <span>{{ __('For Readers') }}</span>
                        <i class="fa-solid fa-chevron-right text-[10px] opacity-60"></i>
                    </a>

                    <a href="{{ route('journal.info.authors', ['journal' => $journal->slug]) }}"
                       class="tf-sidebar-item {{ Route::is('journal.info.authors') ? 'is-active' : '' }}">
                        <span>{{ __('For Authors') }}</span>
                        <i class="fa-solid fa-chevron-right text-[10px] opacity-60"></i>
                    </a>

                    <a href="{{ route('journal.info.librarians', ['journal' => $journal->slug]) }}"
                       class="tf-sidebar-item {{ Route::is('journal.info.librarians') ? 'is-active' : '' }}">
                        <span>{{ __('For Librarians') }}</span>
                        <i class="fa-solid fa-chevron-right text-[10px] opacity-60"></i>
                    </a>
                </nav>
            </div>
        </aside>

        {{-- Main Content --}}
        <div class="lg:col-span-8 min-w-0">
            <div class="tf-card overflow-hidden">
                <div class="tf-card-header px-6 py-4">
                    <h1 class="tf-h2">{{ $title }}</h1>
                </div>
                <div class="p-6">
                    @if($content)
                        <div class="prose prose-sm sm:prose-base max-w-none text-[#333333] leading-relaxed">
                            {!! clean($content) !!}
                        </div>
                    @else
                        <div class="bg-[#EEF4FA] border border-[#DCDCDC] border-l-[3px] border-l-[var(--tf-primary)] rounded-[3px] p-4">
                            <div class="flex items-start gap-3">
                                <i class="fa-solid fa-circle-info text-[var(--tf-primary)] mt-0.5 shrink-0"></i>
                                <p class="text-sm text-[#333333]">
                                    {{ __('No information available for this section.') }}
                                </p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.public>
