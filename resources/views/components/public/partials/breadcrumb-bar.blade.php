@php
    $trail = [
        ['label' => __('Home'), 'url' => route('portal.home')],
        ['label' => __('All Journals'), 'url' => route('portal.journals')],
        ['label' => $journal->name, 'url' => route('journal.public.home', $journal->slug)],
    ];

    if (request()->routeIs('journal.public.current')) {
        $trail[] = ['label' => __('Current issue'), 'url' => null];
    } elseif (request()->routeIs('journal.public.archives')) {
        $trail[] = ['label' => __('Archives'), 'url' => null];
    } elseif (request()->routeIs('journal.public.issue', 'journal.public.issue.legacy')) {
        $trail[] = ['label' => __('Archives'), 'url' => route('journal.public.archives', $journal->slug)];
        $trail[] = ['label' => __('Issue'), 'url' => null];
    } elseif (request()->routeIs('journal.public.article', 'journal.public.article.legacy', 'journal.article.view', 'journal.public.article.reader')) {
        $trail[] = ['label' => __('Archives'), 'url' => route('journal.public.archives', $journal->slug)];
        $trail[] = ['label' => __('Article'), 'url' => null];
    } elseif (request()->routeIs('journal.public.about')) {
        $trail[] = ['label' => __('About this journal'), 'url' => null];
    } elseif (request()->routeIs('journal.public.author-guidelines')) {
        $trail[] = ['label' => __('Instructions for authors'), 'url' => null];
    } elseif (request()->routeIs('journal.public.editorial-team')) {
        $trail[] = ['label' => __('Editorial board'), 'url' => null];
    } elseif (request()->routeIs('journal.public.contact')) {
        $trail[] = ['label' => __('Contact'), 'url' => null];
    } elseif (request()->routeIs('journal.public.search')) {
        $trail[] = ['label' => __('Search'), 'url' => null];
    } elseif (request()->routeIs('journal.announcement.index')) {
        $trail[] = ['label' => __('Announcements'), 'url' => null];
    } elseif (request()->routeIs('journal.announcement.show')) {
        $trail[] = ['label' => __('Announcements'), 'url' => route('journal.announcement.index', $journal->slug)];
        $trail[] = ['label' => __('Announcement'), 'url' => null];
    } elseif (request()->routeIs('journal.info.readers')) {
        $trail[] = ['label' => __('Information for readers'), 'url' => null];
    } elseif (request()->routeIs('journal.info.authors')) {
        $trail[] = ['label' => __('Information for authors'), 'url' => null];
    } elseif (request()->routeIs('journal.info.librarians')) {
        $trail[] = ['label' => __('Information for librarians'), 'url' => null];
    } elseif (request()->routeIs('journal.custom-page', 'journal.custom-page-direct')) {
        $pageLabel = !empty($title) ? \Illuminate\Support\Str::limit(trim(explode(' - ', (string) $title)[0]), 50) : __('Page');
        $trail[] = ['label' => $pageLabel, 'url' => null];
    } elseif (request()->routeIs('journal.login')) {
        $trail[] = ['label' => __('Login'), 'url' => null];
    } elseif (request()->routeIs('journal.register')) {
        $trail[] = ['label' => __('Register'), 'url' => null];
    } elseif (request()->routeIs('journal.submissions.*')) {
        $trail[] = ['label' => __('Submit an article'), 'url' => null];
    }
@endphp

{{-- Layer 2: Breadcrumb Bar (Deep Navy #10147E) --}}
<nav aria-label="{{ __('Breadcrumb') }}" class="tf-breadcrumb-bar bg-[#10147E] text-white text-xs min-h-[38px] flex items-center">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full py-1.5">
        <ol class="flex flex-wrap items-center gap-1.5">
            @foreach($trail as $index => $crumb)
                @if($index > 0)
                    <li aria-hidden="true" class="flex items-center">
                        <svg class="w-2.5 h-2.5 text-white/75 shrink-0" viewBox="0 0 12 12" fill="currentColor">
                            <path d="M4 2.5 8.5 6 4 9.5V2.5Z"/>
                        </svg>
                    </li>
                @endif
                <li class="min-w-0 flex items-center">
                    @if($crumb['url'] && $index < count($trail) - 1)
                        <a href="{{ $crumb['url'] }}" class="tf-breadcrumb-link truncate max-w-[200px] sm:max-w-xs">
                            {{ $crumb['label'] }}
                        </a>
                    @else
                        <span class="text-white font-semibold truncate max-w-[240px] sm:max-w-md" @if($index === count($trail) - 1) aria-current="page" @endif>
                            {{ $crumb['label'] }}
                        </span>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</nav>
