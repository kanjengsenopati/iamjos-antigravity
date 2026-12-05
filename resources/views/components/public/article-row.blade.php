@props(['article', 'journal'])

@php
    $publication = $article->currentPublication ?? $article;
    $authors = $publication->authors ?? collect();
    $doi = $publication->doi;
    $pages = $publication->pages;
    $galleys = $article->galleys ?? collect();
    $views = $article->views_count ?? 0;
    $downloads = $article->downloads_count ?? 0;
    $sectionTitle = $article->section?->title ?? __('Research Article');
@endphp

<article {{ $attributes->merge(['class' => 'tf-article-row']) }}>
    {{-- Top Meta Strip: Article Type + Open Access Badge + Pages --}}
    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
        <div class="flex items-center gap-2 text-xs">
            <span class="font-bold uppercase tracking-tight text-[#555555]">{{ $sectionTitle }}</span>
            <span class="tf-badge-oa">Open Access</span>
        </div>
        @if($pages)
            <span class="text-xs text-[#555555] font-medium">
                {{ __('Pages') }} {{ $pages }}
            </span>
        @endif
    </div>

    {{-- Article Title (Merriweather / Serif Academic Link) --}}
    <h3 class="text-[16px] sm:text-[17px] font-semibold leading-snug mb-1.5">
        <a href="{{ route('journal.public.article', ['journal' => $journal->slug, 'article' => $article->seq_id]) }}"
           class="tf-link tf-serif">
            {{ $publication->title }}
        </a>
    </h3>

    {{-- Authors Line --}}
    @if($authors->isNotEmpty())
        <p class="text-[13px] text-[#555555] leading-relaxed mb-2">
            @foreach($authors as $author)
                <span class="text-[#333333] font-medium">{{ $author->first_name }} {{ $author->last_name }}</span>@if(!$loop->last)<span>, </span>@endif
            @endforeach
        </p>
    @endif

    {{-- DOI Line --}}
    @if($doi)
        <p class="text-xs text-[#555555] mb-3">
            <span class="font-semibold text-[#333333]">DOI:</span>
            <a href="https://doi.org/{{ $doi }}" target="_blank" class="tf-link break-all">
                https://doi.org/{{ $doi }}
            </a>
        </p>
    @endif

    {{-- Bottom Action & Metrics Strip --}}
    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
        {{-- Utility Actions (Abstract + Galleys) --}}
        <div class="flex flex-wrap items-center gap-1.5">
            <a href="{{ route('journal.public.article', ['journal' => $journal->slug, 'article' => $article->seq_id]) }}"
               class="tf-btn-utility">
                {{ __('Abstract') }}
            </a>
            @foreach($galleys as $galley)
                <a href="{{ route('journal.article.download', ['journal' => $journal->slug, 'article' => $article->slug ?? $article->id, 'galley' => $galley->id]) }}"
                   class="tf-btn-utility">
                    <i class="fa-regular fa-file-pdf text-[#D94E1F]"></i>
                    {{ strtoupper($galley->label ?? 'PDF') }}
                </a>
            @endforeach
        </div>

        {{-- Metrics --}}
        <div class="flex items-center gap-3 text-xs text-[#555555]">
            <span title="{{ __('Abstract Views') }}" class="inline-flex items-center gap-1">
                <i class="fa-regular fa-eye text-[#777777]"></i>
                <strong class="text-[#333333]">{{ $views }}</strong> {{ __('views') }}
            </span>
            <span class="text-[#DCDCDC]">|</span>
            <span title="{{ __('File Downloads') }}" class="inline-flex items-center gap-1">
                <i class="fa-solid fa-download text-[#777777]"></i>
                <strong class="text-[#333333]">{{ $downloads }}</strong> {{ __('downloads') }}
            </span>
        </div>
    </div>
</article>
