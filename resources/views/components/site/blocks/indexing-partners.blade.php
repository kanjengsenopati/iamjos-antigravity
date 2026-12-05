{{--
    Indexing Partners Block - Editorial Crisp Partners Strip
--}}
@props(['block', 'data' => []])

@php
    $config = $block->config ?? [];
    $title = trim((string) ($config['title'] ?? '')) ?: __('Indexed & Abstracted In');
    $layout = $config['layout'] ?? 'auto';
    $logos = collect($config['logos'] ?? [])->filter()->unique()->values()->toArray();

    $logoCount = count($logos);
    $marqueeThreshold = 6;
    $enableMarquee = ($layout === 'marquee') || ($layout === 'auto' && $logoCount > $marqueeThreshold);
@endphp

@if($logoCount > 0)
<section class="py-10 bg-white border-y border-[#E5E5E5]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {{-- Section Title (High Contrast #555555) --}}
        <h2 class="text-center text-xs font-bold text-[#555555] uppercase tracking-normal mb-7">
            {{ __($title) }}
        </h2>

        @if($enableMarquee && $logoCount > 1)
            <div class="w-full inline-flex flex-nowrap overflow-hidden relative group"
                 style="mask-image: linear-gradient(to right, transparent 0, black 96px, black calc(100% - 96px), transparent 100%); -webkit-mask-image: linear-gradient(to right, transparent 0, black 96px, black calc(100% - 96px), transparent 100%);">

                <ul class="flex items-center justify-start animate-marquee-scroll shrink-0">
                    @foreach($logos as $logo)
                        <li class="mx-6 md:mx-9 flex items-center justify-center">
                            <img src="{{ Storage::disk('public')->url($logo) }}"
                                 alt="{{ __('Indexing Partner') }}"
                                 class="h-10 md:h-11 w-auto max-w-[120px] object-contain grayscale opacity-75 hover:grayscale-0 hover:opacity-100 transition-all duration-200">
                        </li>
                    @endforeach
                </ul>

                <ul class="flex items-center justify-start animate-marquee-scroll shrink-0" aria-hidden="true">
                    @foreach($logos as $logo)
                        <li class="mx-6 md:mx-9 flex items-center justify-center">
                            <img src="{{ Storage::disk('public')->url($logo) }}"
                                 alt=""
                                 class="h-10 md:h-11 w-auto max-w-[120px] object-contain grayscale opacity-75 hover:grayscale-0 hover:opacity-100 transition-all duration-200">
                        </li>
                    @endforeach
                </ul>
            </div>
        @else
            <div class="flex flex-wrap justify-center items-center gap-8 md:gap-12">
                @foreach($logos as $logo)
                    <div class="flex items-center justify-center px-3 py-2 border border-[#E5E5E5] rounded-[3px] bg-[#FAFAFA]">
                        <img src="{{ Storage::disk('public')->url($logo) }}"
                             alt="{{ __('Indexing Partner') }}"
                             class="h-9 md:h-10 w-auto max-w-[130px] object-contain grayscale opacity-80 hover:grayscale-0 hover:opacity-100 transition-all duration-200">
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>

<style>
    @keyframes marquee-scroll {
        0% { transform: translateX(0); }
        100% { transform: translateX(-100%); }
    }
    .animate-marquee-scroll {
        animation: marquee-scroll 40s linear infinite;
        will-change: transform;
    }
    .animate-marquee-scroll:hover {
        animation-play-state: paused;
    }
</style>
@elseif(config('app.debug'))
    <section class="py-8 bg-[#F4F4F4] border-y border-[#E5E5E5]">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <div class="inline-flex items-center gap-3 text-[#555555]">
                <i class="fa-solid fa-images text-xl"></i>
                <div class="text-left text-xs">
                    <p class="font-semibold text-[#222222]">{{ __('Indexing Partners Block') }}</p>
                    <p>
                        {{ __('No logos uploaded.') }}
                        <a href="{{ route('admin.site.appearance.edit', $block) }}" class="tf-link font-semibold">{{ __('Configure') }}</a>
                    </p>
                </div>
            </div>
        </div>
    </section>
@endif
