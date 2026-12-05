@extends('layouts.portal')

@section('title', __('About Us') . ' - ' . \App\Facades\Settings::site('site_title', 'IAMJOS'))

@php
    $settings = $settings ?? [];
    $siteSettings = $siteSettings ?? null;
@endphp

@section('content')
    {{-- T&F Page Header Band --}}
    <section class="bg-[#F4F4F4] border-b border-[#DCDCDC]">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-7">
            <h1 class="tf-h1 tf-serif">{{ __('About Us') }}</h1>
            <p class="mt-1.5 text-sm text-[#555555]">
                {{ \App\Facades\Settings::site('site_title', 'IAMJOS') }}
            </p>
        </div>
    </section>

    {{-- Main Content --}}
    <section class="py-8 lg:py-10">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="tf-card p-6 md:p-8">
                <article class="prose prose-sm sm:prose-base max-w-none text-[#333333] leading-relaxed
                                prose-headings:text-[#222222] prose-a:text-[#005596] prose-a:no-underline hover:prose-a:underline">
                    @if($siteSettings && !empty($siteSettings->about_content))
                        {!! clean($siteSettings->about_content) !!}
                    @else
                        <div class="not-prose text-center py-10">
                            <div class="w-14 h-14 mx-auto mb-4 flex items-center justify-center rounded-[3px] bg-[#F4F4F4] border border-[#DCDCDC]">
                                <i class="fas fa-info-circle text-[#555555] text-xl"></i>
                            </div>
                            <h2 class="tf-h2 mb-2">
                                {{ __('Content Coming Soon') }}
                            </h2>
                            <p class="text-sm text-[#555555]">
                                Halaman ini sedang dalam proses penyusunan konten.
                            </p>
                        </div>
                    @endif
                </article>
            </div>
        </div>
    </section>
@endsection
