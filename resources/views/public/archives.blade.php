@php $title = __('Archives'); @endphp

<x-layouts.public :journal="$journal" :settings="$settings" :title="$title">

    <div>
        {{-- BREADCRUMB --}}
        <nav class="text-xs text-[#555555] mb-3 flex items-center gap-1.5">
            <a href="{{ route('journal.public.home', $journal->slug) }}"
               class="tf-link">
                {{ __('Home') }}
            </a>
            <span>/</span>
            <span class="text-[#222222] font-medium">{{ __('Archives') }}</span>
        </nav>

        {{-- PAGE TITLE --}}
        <div class="tf-section-header">
            <h1 class="tf-h1">
                {{ __('List of issues') }}
            </h1>
        </div>

        {{-- ARCHIVE LIST --}}
        @if($issues->count())
            <div class="divide-y divide-[#E5E5E5]">

                @foreach($issues as $issue)
                    {{-- ISSUE ROW --}}
                    <article class="py-6 first:pt-2 grid grid-cols-1 sm:grid-cols-[120px_minmax(0,1fr)] gap-5 items-start">

                        {{-- COVER --}}
                        <div class="w-[120px] max-w-full">
                            <a href="{{ route('journal.public.issue', ['journal' => $journal->slug, 'issue' => $issue->seq_id]) }}"
                               class="block">
                                @if($issue->cover_path)
                                    <img
                                        src="{{ Storage::disk('public')->url($issue->cover_path) }}"
                                        alt="Cover Vol {{ $issue->volume }}"
                                        class="w-full h-auto border border-[#DCDCDC] rounded-[2px] hover:opacity-95 transition-opacity"
                                    >
                                @else
                                    <div class="w-full aspect-[3/4] bg-[#F4F4F4] border border-[#DCDCDC] flex items-center justify-center text-[#777777] text-[11px] font-bold uppercase rounded-[2px]">
                                        Vol. {{ $issue->volume }} ({{ $issue->number }})
                                    </div>
                                @endif
                            </a>
                        </div>

                        {{-- ISSUE INFO --}}
                        <div class="min-w-0">
                            {{-- TITLE --}}
                            <h2 class="text-lg font-bold leading-snug mb-1">
                                <a href="{{ route('journal.public.issue', ['journal' => $journal->slug, 'issue' => $issue->seq_id]) }}"
                                   class="tf-link">
                                    {{ $issue->display_title }}
                                </a>
                            </h2>

                            {{-- META --}}
                            <div class="text-xs text-[#555555] mb-3">
                                Vol. {{ $issue->volume }}, No. {{ $issue->number }} ({{ $issue->year }})
                                @if($issue->published_at)
                                    &middot; {{ __('Published') }}: {{ $issue->published_at->format('Y-m-d') }}
                                @endif
                            </div>

                            {{-- DESCRIPTION --}}
                            @if($issue->description)
                                <div class="prose prose-sm max-w-none text-[#333333] mb-3">
                                    {!! clean($issue->description) !!}
                                </div>
                            @endif

                            <a href="{{ route('journal.public.issue', ['journal' => $journal->slug, 'issue' => $issue->seq_id]) }}"
                               class="tf-btn-utility">
                                {{ __('Browse issue') }} &rarr;
                            </a>
                        </div>
                    </article>
                @endforeach

            </div>

            {{-- PAGINATION --}}
            <div class="mt-10 pt-4 border-t border-[#DCDCDC]">
                {{ $issues->links() }}
            </div>
        @else
            <div class="p-8 bg-[#F4F4F4] border border-[#DCDCDC] rounded-[3px] text-center">
                <p class="text-sm text-[#555555]">{{ __('No archives available.') }}</p>
            </div>
        @endif

    </div>
</x-layouts.public>
