{{-- Stats Counter Block - Editorial Crisp Platform Metrics Strip --}}
@props(['block', 'data' => []])

@php
    $config = $block->config ?? [];
    $showAnimation = $config['show_animation'] ?? true;
    $configStats = $config['stats'] ?? [];

    $stats = [
        [
            'label' => collect($configStats)->firstWhere('count_type', 'journals')['label'] ?? 'Journals',
            'value' => (int) ($data['total_journals'] ?? 0),
            'icon'  => collect($configStats)->firstWhere('count_type', 'journals')['icon'] ?? 'fa-book',
        ],
        [
            'label' => collect($configStats)->firstWhere('count_type', 'articles')['label'] ?? 'Articles',
            'value' => (int) ($data['total_articles'] ?? 0),
            'icon'  => collect($configStats)->firstWhere('count_type', 'articles')['icon'] ?? 'fa-file-lines',
        ],
        [
            'label' => collect($configStats)->firstWhere('count_type', 'authors')['label'] ?? 'Authors',
            'value' => (int) ($data['total_authors'] ?? 0),
            'icon'  => collect($configStats)->firstWhere('count_type', 'authors')['icon'] ?? 'fa-users',
        ],
        [
            'label' => collect($configStats)->firstWhere('count_type', 'downloads')['label'] ?? 'Downloads',
            'value' => (int) ($data['total_downloads'] ?? 0),
            'icon'  => collect($configStats)->firstWhere('count_type', 'downloads')['icon'] ?? 'fa-download',
        ],
    ];
@endphp

<section class="py-8 bg-white border-b border-[#DCDCDC]" x-data="statsCounter()">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            @foreach($stats as $stat)
                <div class="border border-[#DCDCDC] bg-[#FAFAFA] rounded-[3px] px-4 py-4 flex items-center gap-3.5"
                     x-intersect.once="animateCounter($el, {{ $stat['value'] }})">
                    <div class="w-10 h-10 rounded-[3px] border border-[#DCDCDC] bg-white flex items-center justify-center shrink-0"
                         style="color: var(--tf-primary, #10147E);">
                        <i class="fa-solid {{ $stat['icon'] }} text-base"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xl md:text-2xl font-bold text-[#222222] leading-tight tabular-nums"
                             data-target="{{ $stat['value'] }}">
                            @if($showAnimation)
                                0
                            @else
                                {{ number_format($stat['value']) }}
                            @endif
                        </div>
                        <div class="text-xs text-[#555555] font-semibold uppercase truncate" title="{{ __($stat['label']) }}">
                            {{ __($stat['label']) }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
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
