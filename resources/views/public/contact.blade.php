@php $title = __('Contact'); @endphp

<x-layouts.public :journal="$journal" :settings="$settings" :title="$title">
    <div>
        <div class="tf-section-header">
            <h1 class="tf-h1">{{ __('Contact the Journal') }}</h1>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Left Column: Principal Contact --}}
            <div class="tf-card overflow-hidden">
                <div class="tf-card-header flex items-center gap-2">
                    <i class="fa-solid fa-user-tie text-[var(--tf-primary)] text-xs"></i>
                    <h2 class="tf-card-title">{{ __('Principal Contact') }}</h2>
                </div>
                <div class="p-5">
                    @php
                        $principal = $contactSettings['principal'] ?? [];
                    @endphp

                    @if(!empty($principal['name']))
                        <dl class="space-y-3 text-sm text-[#333333]">
                            <div>
                                <dt class="text-[11px] font-bold uppercase text-[#555555]">{{ __('Name') }}</dt>
                                <dd class="text-[#222222] font-semibold mt-0.5">{{ $principal['name'] }}</dd>
                            </div>

                            @if(!empty($principal['affiliation']))
                                <div>
                                    <dt class="text-[11px] font-bold uppercase text-[#555555]">{{ __('Affiliation') }}</dt>
                                    <dd class="mt-0.5">{{ $principal['affiliation'] }}</dd>
                                </div>
                            @endif

                            @if(!empty($principal['email']))
                                <div>
                                    <dt class="text-[11px] font-bold uppercase text-[#555555]">{{ __('Email') }}</dt>
                                    <dd class="mt-0.5">
                                        <a href="mailto:{{ $principal['email'] }}" class="tf-link font-medium break-all">
                                            {{ $principal['email'] }}
                                        </a>
                                    </dd>
                                </div>
                            @endif

                            @if(!empty($principal['phone']))
                                <div>
                                    <dt class="text-[11px] font-bold uppercase text-[#555555]">{{ __('Phone') }}</dt>
                                    <dd class="mt-0.5">{{ $principal['phone'] }}</dd>
                                </div>
                            @endif
                        </dl>
                    @else
                        <p class="text-sm text-[#555555]">{{ __('No principal contact configured.') }}</p>
                    @endif
                </div>
            </div>

            {{-- Right Column: Support Contact --}}
            <div class="tf-card overflow-hidden">
                <div class="tf-card-header flex items-center gap-2">
                    <i class="fa-solid fa-headset text-[var(--tf-primary)] text-xs"></i>
                    <h2 class="tf-card-title">{{ __('Support Contact') }}</h2>
                </div>
                <div class="p-5">
                    @php
                        $support = $contactSettings['support'] ?? [];
                    @endphp

                    @if(!empty($support['name']))
                        <dl class="space-y-3 text-sm text-[#333333]">
                            <div>
                                <dt class="text-[11px] font-bold uppercase text-[#555555]">{{ __('Name') }}</dt>
                                <dd class="text-[#222222] font-semibold mt-0.5">{{ $support['name'] }}</dd>
                            </div>

                            @if(!empty($support['email']))
                                <div>
                                    <dt class="text-[11px] font-bold uppercase text-[#555555]">{{ __('Email') }}</dt>
                                    <dd class="mt-0.5">
                                        <a href="mailto:{{ $support['email'] }}" class="tf-link font-medium break-all">
                                            {{ $support['email'] }}
                                        </a>
                                    </dd>
                                </div>
                            @endif

                            @if(!empty($support['phone']))
                                <div>
                                    <dt class="text-[11px] font-bold uppercase text-[#555555]">{{ __('Phone') }}</dt>
                                    <dd class="mt-0.5">{{ $support['phone'] }}</dd>
                                </div>
                            @endif
                        </dl>
                    @else
                        <p class="text-sm text-[#555555]">{{ __('No support contact configured.') }}</p>
                    @endif
                </div>
            </div>

            {{-- Full Width: Mailing Address --}}
            @if(!empty($contactSettings['mailing_address']))
                <div class="col-span-1 md:col-span-2 tf-card overflow-hidden">
                    <div class="tf-card-header flex items-center gap-2">
                        <i class="fa-solid fa-envelope text-[var(--tf-primary)] text-xs"></i>
                        <h2 class="tf-card-title">{{ __('Mailing Address') }}</h2>
                    </div>
                    <div class="p-5 prose prose-sm max-w-none text-[#333333]">
                        {!! nl2br(e($contactSettings['mailing_address'])) !!}
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-layouts.public>
