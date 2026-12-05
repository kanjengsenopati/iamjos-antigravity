{{-- Stats Counter Block - Editorial Crisp Platform Metrics Strip --}}
@props(['block', 'data' => []])

@php
    $config = $block->config ?? [];
    $showAnimation = $config['show_animation'] ?? true;
    $configStats = $config['stats'] ?? [];

    $stats = [
        [
            'key'   => 'journals',
            'label' => collect($configStats)->firstWhere('count_type', 'journals')['label'] ?? 'Journals',
            'value' => (int) ($data['total_journals'] ?? 0),
        ],
        [
            'key'   => 'articles',
            'label' => collect($configStats)->firstWhere('count_type', 'articles')['label'] ?? 'Articles',
            'value' => (int) ($data['total_articles'] ?? 0),
        ],
        [
            'key'   => 'authors',
            'label' => collect($configStats)->firstWhere('count_type', 'authors')['label'] ?? 'Authors',
            'value' => (int) ($data['total_authors'] ?? 0),
        ],
        [
            'key'   => 'downloads',
            'label' => collect($configStats)->firstWhere('count_type', 'downloads')['label'] ?? 'Downloads',
            'value' => (int) ($data['total_downloads'] ?? 0),
        ],
    ];
@endphp

<section class="relative z-10 -mt-8 mb-6" x-data="statsCounter()">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <dl class="tf-stat-strip grid grid-cols-2 md:grid-cols-4 divide-y md:divide-y-0 md:divide-x divide-[#dde3ec] overflow-hidden">
            @foreach($stats as $stat)
                <div class="px-3 py-5 flex flex-col items-center text-center"
                     x-intersect.once="animateCounter($el, {{ $stat['value'] }})">
                    {{-- Bare Outline SVG Icon (20px, stroke 1.6, Warm Gold #cc8f14) --}}
                    <div class="mb-1.5 text-[#cc8f14]" aria-hidden="true">
                        @if($stat['key'] === 'journals')
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        @elseif($stat['key'] === 'articles')
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        @elseif($stat['key'] === 'authors')
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        @else
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3" />
                            </svg>
                        @endif
                    </div>
                    <dd class="tf-display text-2xl sm:text-3xl font-semibold text-[#12355b] leading-tight tabular-nums"
                        data-target="{{ $stat['value'] }}">
                        @if($showAnimation)
                            0
                        @else
                            {{ number_format($stat['value']) }}
                        @endif
                    </dd>
                    <dt class="mt-1 text-xs font-medium uppercase tracking-wider text-[#5b6878]">
                        {{ __($stat['label']) }}
                    </dt>
                </div>
            @endforeach
        </dl>
    </div>
</section>

@pushOnce('scripts')
<script>
function statsCounter() {
    return {
        animateCounter(el, target) {
            const counterEl = el.querySelector('[data-target]');
            if (!counterEl) return;

            const duration = 1200;
            const startTime = performance.now();

            const step = (currentTime) => {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                const easeOutQuart = 1 - Math.pow(1 - progress, 4);
                const current = Math.floor(target * easeOutQuart);

                counterEl.textContent = current.toLocaleString();

                if (progress < 1) {
                    requestAnimationFrame(step);
                } else {
                    counterEl.textContent = Number(target).toLocaleString();
                }
            };

            requestAnimationFrame(step);
        }
    }
}
</script>
@endPushOnce
