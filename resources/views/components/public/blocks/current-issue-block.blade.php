@props(['journal', 'block'])
@php
    $primaryColor = $journal->getWebsiteSettings()['primary_color'] ?? '#10147E';
    $currentIssue = $journal->issues()->where('is_published', true)->orderBy('published_at', 'desc')->first();
@endphp

@if($currentIssue)
<div>
    @if($currentIssue->cover_path)
        <a href="{{ route('journal.public.current', $journal->slug) }}" class="block mb-3">
            <img src="{{ Storage::disk('public')->url($currentIssue->cover_path) }}" 
                    alt="{{ $currentIssue->display_title }}"
                    class="w-full rounded-[2px] border border-[#DCDCDC] hover:opacity-95 transition-opacity">
        </a>
    @endif
    <div>
        <a href="{{ route('journal.public.current', $journal->slug) }}" 
            class="tf-link text-[13px] font-bold block leading-snug">
            {{ $currentIssue->display_title }}
        </a>
        @if($currentIssue->published_at)
            <p class="text-xs text-[#555555] mt-1">
                {{ __('Published') }}: {{ $currentIssue->published_at->format('Y-m-d') }}
            </p>
        @endif
    </div>
</div>
@else
<div>
    <p class="text-xs text-[#555555]">{{ __('No issues published yet.') }}</p>
</div>
@endif
