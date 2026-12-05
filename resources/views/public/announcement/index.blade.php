@php $title = __('Announcements'); @endphp

<x-layouts.public :journal="$journal" :settings="$settings" :title="$title">
    <div>
        <div class="tf-section-header">
            <h1 class="tf-h1">{{ __('Announcements') }}</h1>
            <span class="text-xs text-[#555555]">{{ $announcements->total() }} {{ __('items') }}</span>
        </div>

        {{-- Journal Introduction --}}
        @if($journal->announcements_introduction)
            <div class="mb-6 prose prose-sm max-w-none text-[#333333] leading-relaxed">
                {!! clean($journal->announcements_introduction) !!}
            </div>
        @endif

        @if($announcements->isEmpty())
            <div class="bg-[#F4F4F4] border border-[#DCDCDC] border-l-[3px] border-l-[var(--tf-primary)] rounded-[3px] p-5">
                <div class="flex items-start gap-3">
                    <i class="fa-solid fa-circle-info text-[var(--tf-primary)] mt-0.5 shrink-0"></i>
                    <p class="text-sm text-[#333333]">
                        {{ __('No announcements have been published.') }}
                    </p>
                </div>
            </div>
        @else
            <div class="space-y-4">
                @foreach($announcements as $announcement)
                    @php
                        $announcementDate = $announcement->published_at ?? $announcement->created_at;
                    @endphp
                    <article class="tf-card p-5 {{ $announcement->is_urgent ? 'border-l-[3px] border-l-[#D94E1F] bg-[#FDF8EC]/40' : '' }}">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-[#555555] mb-2">
                            @if($announcement->is_urgent)
                                <span class="tf-badge-oa">{{ __('Important') }}</span>
                            @endif
                            <span class="inline-flex items-center gap-1.5">
                                <i class="fa-regular fa-calendar text-[#555555]"></i>
                                <time datetime="{{ $announcementDate?->toDateString() }}">
                                    {{ $announcementDate?->format('d-M-Y') }}
                                </time>
                            </span>
                        </div>

                        <h2 class="text-lg font-bold leading-snug mb-2">
                            <a href="{{ route('journal.announcement.show', ['journal' => $journal->slug, 'id' => $announcement->id]) }}"
                               class="tf-link tf-serif">
                                {{ $announcement->title }}
                            </a>
                        </h2>

                        <p class="text-sm text-[#333333] leading-relaxed line-clamp-3 mb-3">
                            {!! clean(strip_tags($announcement->excerpt ?? $announcement->content)) !!}
                        </p>

                        <div>
                            <a href="{{ route('journal.announcement.show', ['journal' => $journal->slug, 'id' => $announcement->id]) }}"
                               class="tf-btn-utility">
                                {{ __('Read more') }} &rarr;
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            @if($announcements->hasPages())
                <div class="mt-8 pt-4 border-t border-[#DCDCDC]">
                    {{ $announcements->links() }}
                </div>
            @endif
        @endif
    </div>
</x-layouts.public>
