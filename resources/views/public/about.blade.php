@php $title = __('About the Journal'); @endphp

<x-layouts.public :journal="$journal" :settings="$settings" :title="$title">
    <div>
        <div class="tf-section-header">
            <h1 class="tf-h1">{{ __('About the Journal') }}</h1>
        </div>

        {{-- About Content (HTML from Settings) --}}
        @php
            $aboutContent = $about ?? $journal->settings['masthead']['about'] ?? '';
        @endphp

        @if(!empty($aboutContent))
            <div class="tf-card p-6 sm:p-8">
                <div class="prose prose-sm sm:prose-base max-w-none text-[#333333] leading-relaxed">
                    {!! clean($aboutContent) !!}
                </div>
            </div>
        @else
            <div class="bg-[#F4F4F4] border border-[#DCDCDC] rounded-[3px] p-8 text-center">
                <i class="fa-solid fa-circle-info text-3xl text-[#777777] mb-3"></i>
                <p class="text-sm text-[#555555]">{{ __('About content has not been configured yet.') }}</p>
            </div>
        @endif
    </div>
</x-layouts.public>
