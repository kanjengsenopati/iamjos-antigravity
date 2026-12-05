{{-- Journal Landing Page (OJS 3.3 Modern Style) --}}
@php
    $primaryColor = $settings['primary_color'] ?? '#10147E';
    $secondaryColor = $settings['secondary_color'] ?? '#005596';

    // OJS 3.3 Logic: Show homepage image in body only if NOT used as header background
    $showHomepageImageInBody = $journal->homepage_image_path && !$journal->show_homepage_image_in_header;
@endphp

<x-layouts.public :journal="$journal" :settings="$settings" :title="$journal->name . ' - Home'">
    {{-- Announcement Banner (if any urgent announcements) --}}
    @if ($announcements->where('is_urgent', true)->isNotEmpty())
        @php $urgentAnnouncement = $announcements->where('is_urgent', true)->first(); @endphp
        <div class="bg-[#FDF8EC] border border-[#E8D39E] border-l-[3px] border-l-[#D94E1F] p-4 mb-6 rounded-[3px]">
            <div class="flex items-start gap-3">
                <i class="fa-solid fa-bullhorn text-[#D94E1F] text-sm mt-0.5 shrink-0"></i>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-bold text-[#222222]">{{ $urgentAnnouncement->title }}</p>
                    <p class="text-[13px] text-[#555555] mt-0.5">
                        {{ Str::limit($urgentAnnouncement->excerpt ?? $urgentAnnouncement->content, 150) }}</p>
                </div>
                <a href="#announcements" class="tf-link text-xs font-semibold shrink-0">{{ __('View all') }}</a>
            </div>
        </div>
    @endif

    {{-- Homepage Image (OJS 3.3: Show in body when NOT used as header background) --}}
    @if ($showHomepageImageInBody)
        <div class="mb-7">
            <img src="{{ Storage::disk('public')->url($journal->homepage_image_path) }}" alt="{{ $journal->name }}"
                class="w-full h-auto rounded-[3px] border border-[#DCDCDC]">
        </div>
    @endif

    {{-- MAIN CONTENT --}}
    <div>
        <div class="w-full">

            {{-- Journal Summary Section --}}
            @if ($journal->show_summary && !empty($journal->summary))
                <section class="mb-8">
                    <div class="tf-section-header">
                        <h2 class="tf-h2">{{ __('About this journal') }}</h2>
                        <a href="{{ route('journal.public.about', $journal->slug) }}" class="tf-link text-xs font-semibold">
                            {{ __('Aims & scope') }} &rarr;
                        </a>
                    </div>
                    <div class="prose prose-sm max-w-none text-[#333333] leading-relaxed">
                        {!! clean($journal->summary) !!}
                    </div>
                </section>
            @endif

            {{-- Current Issue Section (T&F Editorial Crisp) --}}
            @if ($currentIssue)
                <section class="mb-9">
                    <div class="tf-section-header">
                        <h2 class="tf-h2">{{ __('Current Issue') }}</h2>
                        <a href="{{ route('journal.public.archives', $journal->slug) }}" class="tf-link text-[13px] font-semibold">
                            {{ __('View all issues') }} &rarr;
                        </a>
                    </div>

                    {{-- Issue Info Block (Cover + Description) --}}
                    <div class="flex flex-col md:flex-row gap-6 mb-8 bg-[#F4F4F4] border border-[#DCDCDC] rounded-[3px] p-5">
                        {{-- Cover Image --}}
                        <div class="flex-shrink-0">
                            @if ($currentIssue->cover_path)
                                <a href="{{ route('journal.public.current', $journal->slug) }}">
                                    <img src="{{ Storage::disk('public')->url($currentIssue->cover_path) }}"
                                        alt="Cover Vol {{ $currentIssue->volume }}"
                                        class="w-36 h-auto rounded-[2px] border border-[#CCCCCC] hover:opacity-95 transition-opacity mx-auto md:mx-0">
                                </a>
                            @else
                                <div class="w-36 h-48 bg-white flex items-center justify-center text-[#999999] rounded-[2px] border border-[#DCDCDC] mx-auto md:mx-0">
                                    <i class="fa-regular fa-image text-3xl"></i>
                                </div>
                            @endif
                        </div>

                        {{-- Issue Details --}}
                        <div class="flex-1 min-w-0">
                            <h3 class="text-xl font-bold text-[#222222] mb-2 leading-tight">
                                Vol. {{ $currentIssue->volume }} No. {{ $currentIssue->number }}
                                ({{ $currentIssue->year }})@if ($currentIssue->title)
                                    : {{ $currentIssue->title }}
                                @endif
                            </h3>

                            {{-- Description --}}
                            @if ($currentIssue->description)
                                <div class="prose prose-sm max-w-none text-[#333333] mb-3">
                                    {!! clean($currentIssue->description) !!}
                                </div>
                            @endif

                            {{-- Metadata --}}
                            <div class="space-y-1 text-[13px] text-[#555555] mt-3">
                                @if ($currentIssue->published_at)
                                    <p>
                                        <strong class="text-[#222222]">{{ __('Published') }}:</strong>
                                        {{ $currentIssue->published_at->format('d-M-Y') }}
                                    </p>
                                @endif

                                @if ($currentIssue->metadata['doi'] ?? false)
                                    <p>
                                        <strong class="text-[#222222]">DOI:</strong>
                                        <a href="https://doi.org/{{ $currentIssue->metadata['doi'] }}"
                                            class="tf-link break-all" target="_blank">
                                            https://doi.org/{{ $currentIssue->metadata['doi'] }}
                                        </a>
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Articles List (Table of Contents) --}}
                    @php
                        $issueArticles = $currentIssue
                            ->submissions()
                            ->where('status', 'published')
                            ->with(['authors', 'galleys', 'currentPublication', 'section'])
                            ->get()
                            ->sort(function ($a, $b) {
                                $secA = $a->section?->sort_order ?? 0;
                                $secB = $b->section?->sort_order ?? 0;
                                if ($secA !== $secB) {
                                    return $secA <=> $secB;
                                }
                                $sortA = $a->sort_order ?? 0;
                                $sortB = $b->sort_order ?? 0;
                                if ($sortA !== $sortB) {
                                    return $sortA <=> $sortB;
                                }
                                $timeA = $a->created_at?->timestamp ?? 0;
                                $timeB = $b->created_at?->timestamp ?? 0;
                                return $timeA <=> $timeB;
                            });
                    @endphp

                    @if ($issueArticles->isNotEmpty())
                        <div>
                            <div class="tf-section-header">
                                <h3 class="tf-h2">{{ __('Articles') }}</h3>
                                <span class="text-xs text-[#555555]">{{ $issueArticles->count() }} {{ __('articles') }}</span>
                            </div>

                            <div>
                                @foreach ($issueArticles as $article)
                                    <x-public.article-row :article="$article" :journal="$journal" />
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="bg-[#F4F4F4] border border-[#DCDCDC] rounded-[3px] p-8 text-center">
                            <i class="fa-regular fa-folder-open text-3xl text-[#999999] mb-2"></i>
                            <p class="text-sm text-[#555555]">{{ __('No articles published in this issue yet.') }}</p>
                        </div>
                    @endif
                </section>
            @else
                {{-- No Current Issue --}}
                <section class="mb-8">
                    <div class="tf-card p-6">
                        <h2 class="tf-h2 mb-3">
                            {{ __('Welcome to') }} {{ $journal->name }}
                        </h2>
                        <p class="text-sm text-[#333333] mb-5 leading-relaxed">
                            {{ $journal->description ?? 'A peer-reviewed scholarly journal dedicated to advancing knowledge and research.' }}
                        </p>

                        <div class="flex flex-wrap gap-2.5">
                            <a href="{{ route('journal.submissions.create', $journal->slug) }}"
                                class="tf-btn-primary">
                                {{ __('Submit an article') }}
                            </a>
                            <a href="{{ route('journal.public.about', $journal->slug) }}"
                                class="tf-btn-outline">
                                {{ __('Aims & scope') }}
                            </a>
                        </div>
                    </div>
                </section>

                {{-- Latest Articles (Alternative when no issue) --}}
                @if ($latestArticles->isNotEmpty())
                    <section class="mb-8">
                        <div class="tf-section-header">
                            <h2 class="tf-h2">{{ __('Latest articles') }}</h2>
                            <a href="{{ route('journal.public.archives', $journal->slug) }}" class="tf-link text-[13px] font-semibold">
                                {{ __('View all archives') }} &rarr;
                            </a>
                        </div>

                        <div>
                            @foreach ($latestArticles as $article)
                                <x-public.article-row :article="$article" :journal="$journal" />
                            @endforeach
                        </div>
                    </section>
                @endif
            @endif

            {{-- Announcements Section --}}
            @if ($announcements->isNotEmpty())
                <section id="announcements" class="mb-8">
                    <div class="tf-section-header">
                        <h2 class="tf-h2">{{ __('Announcements') }}</h2>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        @foreach ($announcements as $announcement)
                            <div class="tf-card p-4 {{ $announcement->is_urgent ? 'border-l-[3px] border-l-[#D94E1F] bg-[#FDF8EC]/40' : '' }} card-hover">
                                @if ($announcement->is_urgent)
                                    <span class="tf-badge-oa mb-2">{{ __('Important') }}</span>
                                @endif
                                <p class="text-xs text-[#555555] mb-1.5">
                                    {{ \Carbon\Carbon::parse($announcement->published_at ?? $announcement->created_at)->format('d-M-Y') }}
                                </p>
                                <h3 class="text-base font-semibold text-[#222222] mb-2 line-clamp-2">
                                    <a href="{{ route('journal.announcement.show', ['journal' => $journal->slug, 'id' => $announcement->id]) }}" class="tf-link">
                                        {{ $announcement->title }}
                                    </a>
                                </h3>
                                <p class="text-sm text-[#555555] line-clamp-3">
                                    {{ Str::limit($announcement->excerpt ?? strip_tags($announcement->content ?? ''), 120) }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

        </div> {{-- End Main Content --}}

    </div> {{-- End Content Container --}}


    {{-- ADDITIONAL CONTENT (Indexed By, Sponsors, Partners) --}}
    @if (!empty($journal->additional_content))
        <section class="mt-12 pt-8 border-t border-slate-200">
            <div class="prose prose-slate max-w-none text-slate-600 text-center">
                {!! clean($journal->additional_content) !!}
            </div>
        </section>
    @endif
</x-layouts.public>
