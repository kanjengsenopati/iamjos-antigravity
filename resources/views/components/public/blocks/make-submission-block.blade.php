@props(['journal', 'block'])
@php
    $primaryColor = $journal->getWebsiteSettings()['primary_color'] ?? '#10147E';
@endphp

<div class="text-[13px] text-[#333333] leading-relaxed space-y-3">
    <p>
        {{ __('Interested in submitting to this journal? We recommend that you review the') }} 
        <a href="{{ route('journal.public.about', $journal->slug) }}" class="tf-link font-semibold">{{ __('About the Journal') }}</a> 
        {{ __('page for the journal\'s section policies, as well as the') }} 
        <a href="{{ route('journal.public.author-guidelines', $journal->slug) }}" class="tf-link font-semibold">{{ __('Author Guidelines') }}</a>.
    </p>

    <p>
        {{ __('Authors need to') }} 
        <a href="{{ route('register') }}" class="tf-link font-semibold">{{ __('register') }}</a> 
        {{ __('with the journal prior to submitting or, if already registered, can simply') }} 
        <a href="{{ route('login') }}" class="tf-link font-semibold">{{ __('log in') }}</a> 
        {{ __('and begin the five-step process.') }}
    </p>
    
    <a href="{{ route('journal.submissions.create', $journal->slug) }}" 
       class="tf-btn-primary w-full text-center mt-2">
        {{ __('Submit an article') }}
    </a>
</div>
