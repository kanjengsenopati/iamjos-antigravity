@php $title = $issue->display_title; @endphp

<x-layouts.public :journal="$journal" :settings="$settings" :title="$title">
    <div class="grid lg:grid-cols-4 gap-7">
        <!-- Issue Cover & Full Issue Galleys -->
        <div class="lg:col-span-1 lg:sticky lg:top-20 self-start">
            @if ($issue->cover_path)
                <img src="{{ Storage::disk('public')->url($issue->cover_path) }}" alt="Issue Cover"
                    class="w-full h-auto rounded-[2px] border border-[#DCDCDC]">
            @else
                <div class="aspect-[3/4] rounded-[2px] border border-[#CCCCCC] flex items-center justify-center w-full text-white"
                     style="background-color: var(--tf-primary);">
                    <div class="text-center p-5">
                        <p class="text-sm font-bold uppercase opacity-85">Vol. {{ $issue->volume }}</p>
                        <p class="text-3xl font-bold mt-1">No. {{ $issue->number }}</p>
                        <p class="text-sm mt-2 opacity-90">{{ $issue->year }}</p>
                    </div>
                </div>
            @endif

            <!-- Issue Galleys (Full Issue) -->
            @if ($issue->issueGalleys && $issue->issueGalleys->isNotEmpty())
                <div class="mt-5">
                    <h3 class="text-xs font-bold uppercase tracking-tight text-[#222222] pb-2 border-b border-[#DCDCDC] mb-3">
                        {{ app()->getLocale() === 'id' ? 'Terbitan Lengkap' : 'Full Issue' }}
                    </h3>
                    <div class="flex flex-col gap-2">
                        @foreach ($issue->issueGalleys->sortBy('sort_order') as $galley)
                            <a href="{{ Storage::disk('public')->url($galley->file_path) }}" target="_blank"
                                class="tf-btn-primary w-full justify-center text-xs uppercase">
                                <i class="fa-regular fa-file-pdf"></i>
                                <span>{{ strtoupper($galley->label) }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Issue Info & Table of Contents -->
        <div class="lg:col-span-3 space-y-6 min-w-0">
            <div>
                <nav class="text-xs text-[#555555] mb-3 flex items-center gap-1.5">
                    <a href="{{ route('journal.public.home', ['journal' => $journal->slug]) }}"
                        class="tf-link">{{ __('Home') }}</a>
                    <span>/</span>
                    <a href="{{ route('journal.public.archives', ['journal' => $journal->slug]) }}"
                        class="tf-link">{{ __('Archives') }}</a>
                    <span>/</span>
                    <span class="text-[#222222] font-medium truncate">{{ $issue->display_title }}</span>
                </nav>

                {{-- PREVIEW MODE BANNER (OJS STYLE) --}}
                @if (request()->has('preview') || request()->boolean('preview') || !empty($isPreview) || !$issue->is_published)
                    <div class="p-3.5 rounded-[3px] bg-[#FDF8EC] border border-[#E8D39E] border-l-[3px] border-l-[#D94E1F] text-[#222222] flex items-start gap-3 mb-5">
                        <i class="fa-solid fa-eye text-[#D94E1F] mt-0.5 shrink-0"></i>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="tf-badge-oa">
                                    {{ app()->getLocale() === 'id' ? 'MODE PRATINJAU' : 'PREVIEW MODE' }}
                                </span>
                                <span class="text-xs font-bold text-[#222222]">
                                    {{ app()->getLocale() === 'id' ? 'Terbitan Belum Diterbitkan' : 'Unpublished Issue' }}
                                </span>
                            </div>
                            <p class="text-xs text-[#555555] mt-1 leading-normal">
                                {{ app()->getLocale() === 'id'
                                    ? 'Ini adalah tampilan pratinjau (preview) terbitan yang belum diterbitkan secara resmi. Akses ini hanya tersedia untuk kebutuhan peninjauan editorial.'
                                    : 'This is a preview display of an issue that has not been officially published. Access is restricted for editorial review purposes.' }}
                            </p>
                        </div>
                    </div>
                @endif

                <h1 class="tf-h1 mb-2.5">
                    {{ $issue->display_title }}
                </h1>

                @if ($issue->description)
                    <div class="prose prose-sm max-w-none text-[#333333] mb-4">
                        {!! clean($issue->description) !!}
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-3 text-xs text-[#555555] pb-4 border-b border-[#DCDCDC]">
                    <span><strong class="text-[#222222]">{{ __('Published') }}:</strong> {{ $issue->published_at?->format('Y-m-d') }}</span>
                    <span class="text-[#CCCCCC]">|</span>
                    <span><strong class="text-[#222222]">{{ $articles->count() }}</strong> {{ __('Articles') }}</span>
                </div>
            </div>

            <!-- Table of Contents -->
            <div class="space-y-7">
                @if (isset($articlesBySection) && $articlesBySection->isNotEmpty())
                    @foreach ($articlesBySection as $sectionName => $sectionArticles)
                        <div>
                            <div class="tf-section-header">
                                <h2 class="tf-h2">{{ $sectionName }}</h2>
                                <span class="text-xs text-[#555555]">{{ $sectionArticles->count() }}</span>
                            </div>
                            <div>
                                @foreach ($sectionArticles as $article)
                                    <x-public.article-row :article="$article" :journal="$journal" />
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="text-center py-10 bg-[#F4F4F4] border border-[#DCDCDC] rounded-[3px] p-6">
                        <i class="fa-regular fa-file-lines text-3xl text-[#999999] mb-2"></i>
                        <h2 class="text-base font-bold text-[#222222] mb-1">{{ __('No articles in this issue') }}</h2>
                        <p class="text-sm text-[#555555]">{{ __('Articles will be added soon.') }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.public>
