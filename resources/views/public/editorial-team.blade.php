@php $title = __('Editorial Team'); @endphp

<x-layouts.public :journal="$journal" :settings="$settings" :title="$title">
    <div>
        <div class="tf-section-header">
            <h1 class="tf-h1">{{ __('Editorial Team') }}</h1>
        </div>

        {{-- Editorial Team Description (HTML from Settings) --}}
        @php
            $editorialTeamContent = $journal?->settings['masthead']['editorial_team'] ?? null;
        @endphp

        @if(!empty($editorialTeamContent))
            <div class="tf-card p-6 sm:p-8">
                <div class="prose prose-sm sm:prose-base max-w-none text-[#333333] leading-relaxed">
                    {!! clean($editorialTeamContent) !!}
                </div>
            </div>
        @else
            <div class="bg-[#F4F4F4] border border-[#DCDCDC] rounded-[3px] p-8 text-center">
                <i class="fa-solid fa-users text-3xl text-[#777777] mb-3"></i>
                <p class="text-sm text-[#555555]">{{ __('Editorial team content has not been configured yet.') }}</p>
            </div>
        @endif
    </div>
</x-layouts.public>
