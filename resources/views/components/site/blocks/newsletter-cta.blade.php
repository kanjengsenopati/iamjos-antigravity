{{-- Publish / Author Services Band (Deep Navy #10147E) --}}
@props(['block', 'data' => []])

@php
    $config = $block->config ?? [];
    $headline = trim((string) ($config['headline'] ?? '')) ?: __('Publish Your Research With Us');
    $subheadline = trim((string) ($config['subheadline'] ?? '')) ?: __('Explore our peer-reviewed open access journals, author guidelines, and transparent editorial workflow.');
    $primaryCtaText = trim((string) ($config['button_text'] ?? '')) ?: __('Browse Journals to Submit');
@endphp

<section class="py-12 bg-[#10147E] text-white border-t border-black/15">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
            <div class="max-w-2xl">
                <span class="inline-block text-[11px] font-bold uppercase text-white/80 mb-1.5">
                    {{ __('For Authors & Researchers') }}
                </span>
                <h2 class="tf-serif text-xl sm:text-2xl font-bold text-white leading-snug mb-2">
                    {{ __($headline) }}
                </h2>
                <p class="text-[14px] text-white/85 leading-relaxed">
                    {{ __($subheadline) }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <a href="{{ route('portal.journals') }}"
                   class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-white text-[#10147E] hover:bg-[#F4F4F4] text-[13px] font-bold rounded-[3px] transition-colors">
                    <span>{{ __($primaryCtaText) }}</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
                @guest
                    <a href="{{ route('register') }}"
                       class="inline-flex items-center justify-center px-5 py-2.5 border border-white/60 text-white hover:bg-white/10 text-[13px] font-semibold rounded-[3px] transition-colors">
                        {{ __('Register as Author') }}
                    </a>
                @else
                    <a href="{{ route('portal.about') }}"
                       class="inline-flex items-center justify-center px-5 py-2.5 border border-white/60 text-white hover:bg-white/10 text-[13px] font-semibold rounded-[3px] transition-colors">
                        {{ __('About Platform') }}
                    </a>
                @endguest
            </div>
        </div>
    </div>
</section>
