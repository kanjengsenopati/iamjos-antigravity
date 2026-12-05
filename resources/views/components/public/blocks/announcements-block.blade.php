@props(['journal', 'block'])
@php
    $announcements = \App\Models\Announcement::where('journal_id', $journal->id)
        ->where('is_active', true)
        ->latest()
        ->take(3)
        ->get();
@endphp

<div class="text-[13px] text-[#333333]">
    @if($announcements->count() > 0)
        <div class="divide-y divide-[#E5E5E5]">
            @foreach($announcements as $announcement)
                <div class="py-2.5 first:pt-0 last:pb-0">
                    <a href="{{ route('journal.announcement.show', ['journal' => $journal->slug, 'id' => $announcement->id]) }}"
                       class="tf-link font-semibold leading-snug block mb-1">
                        {{ $announcement->title }}
                    </a>
                    @if($announcement->created_at)
                        <div class="text-xs text-[#555555] flex items-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0 text-[#555555]">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                <line x1="3" y1="10" x2="21" y2="10"></line>
                            </svg>
                            <span>{{ $announcement->created_at->format('d-M-Y') }}</span>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="mt-3 pt-2.5 border-t border-[#E5E5E5] text-right">
            <a href="{{ route('journal.announcement.index', $journal->slug) }}"
               class="tf-link text-xs font-semibold inline-flex items-center gap-1">
                <span>{{ __('More Announcements') }}</span>
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0">
                    <polyline points="9 18 15 12 9 6"></polyline>
                </svg>
            </a>
        </div>
    @else
        <p class="text-xs text-[#555555]">{{ __('No recent announcements.') }}</p>
    @endif
</div>
