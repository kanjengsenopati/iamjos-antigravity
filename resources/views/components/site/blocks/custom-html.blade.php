{{-- Custom HTML Block - Editorial Prose Wrapper --}}
@props(['block', 'data' => []])

@php
    $config = $block->config ?? [];
    $htmlContent = $config['html_content'] ?? '';
    $cssClasses = $config['css_classes'] ?? '';
@endphp

@if(!empty($htmlContent))
<section class="py-10 bg-white border-b border-[#E5E5E5] {{ $cssClasses }}">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="prose max-w-none text-[#333333] prose-headings:text-[#222222] prose-a:text-[#005596]">
            {!! $htmlContent !!}
        </div>
    </div>
</section>
@endif
