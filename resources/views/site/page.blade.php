@extends('layouts.portal')

@section('title', $page->title . ' - ' . \App\Facades\Settings::site('site_title', 'IAMJOS'))

@section('content')
    {{-- T&F Page Header Band --}}
    <section class="bg-[#F4F4F4] border-b border-[#DCDCDC]">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-7">
            <h1 class="tf-h1 tf-serif">{{ $page->title }}</h1>
            @if($page->updated_at)
                <p class="mt-1.5 text-xs text-[#555555]">
                    {{ __('Last updated') }}: {{ $page->updated_at->format('d-M-Y') }}
                </p>
            @endif
        </div>
    </section>

    {{-- Page Content --}}
    <section class="py-8 lg:py-10">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <article class="tf-card p-6 md:p-8">
                <div class="prose prose-sm sm:prose-base max-w-none text-[#333333] leading-relaxed
                            prose-headings:text-[#222222] prose-a:text-[#005596] prose-a:no-underline hover:prose-a:underline">
                    {!! clean($page->content) !!}
                </div>
            </article>

            <div class="mt-6">
                <a href="{{ route('portal.home') }}" class="tf-btn-outline">
                    <i class="fa-solid fa-arrow-left text-xs"></i>
                    <span>{{ __('Back to Home') }}</span>
                </a>
            </div>
        </div>
    </section>
@endsection
