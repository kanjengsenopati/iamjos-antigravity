<x-layouts.public :journal="$journal" :settings="$settings" :title="$announcement->title">
    <div>
        <article class="tf-card overflow-hidden">
            <div class="p-6 sm:p-8">
                <div class="mb-6 pb-5 border-b border-[#DCDCDC]">
                    @php
                        $announcementDate = $announcement->published_at ?? $announcement->created_at;
                    @endphp
                    <div class="flex flex-wrap items-center gap-2 text-xs text-[#555555] mb-3">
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

                    <h1 class="tf-h1 tf-serif">{{ $announcement->title }}</h1>
                </div>

                <div class="prose prose-sm sm:prose-base max-w-none text-[#333333] leading-relaxed">
                    {!! clean($announcement->content) !!}
                </div>
            </div>
        </article>

        <div class="mt-6">
            <a href="{{ route('journal.announcement.index', $journal->slug) }}" class="tf-btn-outline">
                <i class="fa-solid fa-arrow-left text-xs"></i>
                {{ __('Back to Announcements') }}
            </a>
        </div>
    </div>
</x-layouts.public>
