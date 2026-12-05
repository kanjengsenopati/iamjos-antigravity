@php $title = __('Author Guidelines'); @endphp

<x-layouts.public :journal="$journal" :settings="$settings" :title="$title">
    <div>
        <div class="tf-section-header">
            <h1 class="tf-h1">{{ __('Author Guidelines') }}</h1>
        </div>

        <div class="tf-card p-6 sm:p-8">
            <div class="prose prose-sm sm:prose-base max-w-none text-[#333333] leading-relaxed">
                <h2>{{ __('Submission Requirements') }}</h2>
                <ul>
                    <li>{{ __('Manuscripts must be original and not under consideration elsewhere') }}</li>
                    <li>{{ __('File format: Microsoft Word (.doc, .docx) or PDF') }}</li>
                    <li>{{ __('Maximum file size: 20MB') }}</li>
                    <li>{{ __('Language: English or Indonesian') }}</li>
                </ul>

                <h2>{{ __('Manuscript Structure') }}</h2>
                <ol>
                    <li><strong>{{ __('Title') }}:</strong> {{ __('Clear and concise') }}</li>
                    <li><strong>{{ __('Abstract') }}:</strong> {{ __('150-300 words') }}</li>
                    <li><strong>{{ __('Keywords') }}:</strong> {{ __('3-5 keywords') }}</li>
                    <li><strong>{{ __('Introduction') }}</strong></li>
                    <li><strong>{{ __('Methods') }}</strong></li>
                    <li><strong>{{ __('Results') }}</strong></li>
                    <li><strong>{{ __('Discussion') }}</strong></li>
                    <li><strong>{{ __('Conclusion') }}</strong></li>
                    <li><strong>{{ __('References') }}</strong></li>
                </ol>

                <h2>{{ __('References Style') }}</h2>
                <p>{{ __('Use APA 7th edition citation style.') }}</p>
            </div>

            <div class="mt-8 pt-6 border-t border-[#DCDCDC] flex flex-wrap gap-3">
                <a href="{{ route('journal.submissions.create', $journal->slug) }}" class="tf-btn-primary">
                    <i class="fa-solid fa-paper-plane text-xs"></i>
                    {{ __('Submit Manuscript') }}
                </a>
                <a href="{{ route('journal.info.authors', $journal->slug) }}" class="tf-btn-outline">
                    {{ __('Information for Authors') }}
                </a>
            </div>
        </div>
    </div>
</x-layouts.public>
