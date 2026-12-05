<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | {{ $journal->name ?? \App\Facades\Settings::site('site_title', config('app.name', 'IAMJOS')) }}</title>
    <meta name="description"
        content="{{ $journal ? $journal->name . ' - Login' : \App\Facades\Settings::site('site_intro', 'Indonesian Academic Journal System') . ' - Login' }}">
    <meta name="robots" content="noindex, nofollow">

    @php
        $publicTheme = \App\Support\PublicThemeConfig::resolve();
    @endphp

    <!-- Dynamic Fonts from Site Settings -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="{{ $publicTheme['font_url'] }}" rel="stylesheet" />

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />

    <!-- Tailwind CSS via CDN (for standalone auth pages) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: [@json($publicTheme['font_sans_name']), 'system-ui', 'sans-serif'],
                        serif: [@json($publicTheme['font_serif_name']), 'Georgia', 'serif'],
                    },
                }
            }
        }
    </script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    @if (($journal ?? false) && ($journal->is_recaptcha_enabled ?? false) && ($recaptchaSiteKey ?? false))
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endif

    <style>
        :root {
            --tf-primary: {{ $publicTheme['primary_color'] }};
            --tf-accent: {{ $publicTheme['accent_color'] }};
        }
        [x-cloak] {
            display: none !important;
        }
        .academic-overlay {
            background: linear-gradient(135deg, color-mix(in srgb, var(--tf-primary) 94%, black) 0%, color-mix(in srgb, var(--tf-primary) 82%, black) 50%, color-mix(in srgb, var(--tf-primary) 96%, black) 100%);
            backdrop-filter: blur(2px);
        }
        .paper-texture {
            background-image: radial-gradient(rgba(255, 255, 255, 0.1) 1px, transparent 1px);
            background-size: 22px 22px;
        }
        .auth-theme-scope button[type="submit"] {
            background-color: var(--tf-primary) !important;
        }
        .auth-theme-scope button[type="submit"]:hover {
            filter: brightness(0.9);
        }
        .auth-theme-scope a.text-indigo-600,
        .auth-theme-scope a.text-blue-600 {
            color: var(--tf-primary) !important;
        }
    </style>
</head>

<body class="font-sans antialiased bg-[#f6f8fb] auth-theme-scope" data-typography-preset="{{ $publicTheme['typography_preset'] }}">
    <x-language-switcher />
    <div class="min-h-screen flex" x-data="{ showPassword: false }">
        <!-- Left Side - Brand Panel (Dynamic based on Journal Context) -->
        <div class="hidden lg:flex lg:w-1/2 relative overflow-hidden bg-slate-900"
            style="background-image: url('{{ ($journal && ($branding['cover_url'] ?? null)) ? $branding['cover_url'] : asset('assets/images/academic-bg.png') }}'); background-size: cover; background-position: center;">
            
            <!-- Background Gradient Overlay -->
            <div class="absolute inset-0 academic-overlay"></div>
            
            <!-- Paper Texture Overlay -->
            <div class="absolute inset-0 paper-texture"></div>

            <!-- Legacy Borders -->
            <div class="absolute inset-12 border border-white/10 pointer-events-none"></div>
            <div class="absolute inset-14 border border-white/5 pointer-events-none"></div>

            <!-- Content -->
            <div class="relative z-10 flex flex-col justify-center px-16 xl:px-24 w-full">
                <!-- Logo -->
                <div class="mb-12">
                    <div class="flex items-center gap-4">
                        @if ($journal && ($branding['logo_url'] ?? null))
                            <div class="p-2 bg-white/5 rounded-lg backdrop-blur-md border border-white/10">
                                <img src="{{ $branding['logo_url'] }}" alt="{{ $journal->name }}"
                                    class="h-14 w-auto object-contain">
                            </div>
                        @else
                            <div
                                class="w-14 h-14 bg-white/10 rounded-xl flex items-center justify-center backdrop-blur-md border border-white/20">
                                <i class="fas fa-book-open text-2xl text-white"></i>
                            </div>
                        @endif
                        <div class="flex flex-col">
                            <span class="text-2xl font-bold text-white tracking-widest uppercase">
                                {{ $branding['acronym'] ?? \App\Facades\Settings::site('site_title', config('app.name', 'IAMJOS')) }}
                            </span>
                            <span class="text-[10px] text-indigo-300 font-bold tracking-[0.3em] uppercase">Academic Publishing</span>
                        </div>
                    </div>
                </div>

                <!-- Heading -->
                <h1 class="text-4xl xl:text-6xl font-serif font-bold text-white leading-[1.1] mb-8">
                    @if ($journal)
                        {{ $branding['headline'] }}
                    @else
                        Advance Your<br>
                        <span class="text-indigo-300 italic">Academic Research</span>
                    @endif
                </h1>

                <!-- Tagline -->
                <div class="relative mb-12">
                    <div class="absolute -left-6 top-0 bottom-0 w-1 bg-indigo-500/50"></div>
                    <p class="text-xl font-medium text-gray-300 leading-relaxed max-w-md italic font-serif opacity-90">
                        "{{ Str::limit(strip_tags($branding['tagline'] ?? $branding['description']), 160) }}"
                    </p>
                </div>

                <!-- Features (show different content based on context) -->
                @if ($journal)
                    <!-- Journal-specific info -->
                    <div class="space-y-4">
                        @if ($journal->issn_print || $journal->issn_online)
                            <div class="flex items-center gap-4 text-gray-100">
                                <div class="w-10 h-10 bg-white/10 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-barcode text-sm"></i>
                                </div>
                                <span class="text-sm">
                                    @if ($journal->issn_print)
                                        ISSN Print: {{ $journal->issn_print }}
                                    @endif
                                    @if ($journal->issn_print && $journal->issn_online)
                                        |
                                    @endif
                                    @if ($journal->issn_online)
                                        ISSN Online: {{ $journal->issn_online }}
                                    @endif
                                </span>
                            </div>
                        @endif
                        <div class="flex items-center gap-4 text-gray-100">
                            <div class="w-10 h-10 bg-white/10 rounded-lg flex items-center justify-center">
                                <i class="fas fa-paper-plane text-sm"></i>
                            </div>
                            <span class="text-sm">Submit Your Manuscript</span>
                        </div>
                        <div class="flex items-center gap-4 text-gray-100">
                            <div class="w-10 h-10 bg-white/10 rounded-lg flex items-center justify-center">
                                <i class="fas fa-tasks text-sm"></i>
                            </div>
                            <span class="text-sm">Track Submission Progress</span>
                        </div>
                    </div>
                @else
                    <!-- Portal features -->
                    <div class="space-y-4">
                        <div class="flex items-center gap-4 text-indigo-100">
                            <div class="w-10 h-10 bg-white/10 rounded-lg flex items-center justify-center">
                                <i class="fas fa-paper-plane text-sm"></i>
                            </div>
                            <span class="text-sm">Streamlined Submission Process</span>
                        </div>
                        <div class="flex items-center gap-4 text-indigo-100">
                            <div class="w-10 h-10 bg-white/10 rounded-lg flex items-center justify-center">
                                <i class="fas fa-users text-sm"></i>
                            </div>
                            <span class="text-sm">Collaborative Peer Review</span>
                        </div>
                        <div class="flex items-center gap-4 text-indigo-100">
                            <div class="w-10 h-10 bg-white/10 rounded-lg flex items-center justify-center">
                                <i class="fas fa-chart-line text-sm"></i>
                            </div>
                            <span class="text-sm">Editorial Workflow Management</span>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Right Side - Login Form -->
        <div class="w-full lg:w-1/2 flex items-center justify-center p-8 lg:p-12">
            <div class="w-full max-w-md">
                <!-- Mobile Logo -->
                <div class="lg:hidden mb-10 text-center">
                    <div class="inline-flex items-center gap-3">
                        @if ($journal && ($branding['logo_url'] ?? null))
                            <img src="{{ $branding['logo_url'] }}" alt="{{ $journal->name }}"
                                class="h-10 w-auto object-contain">
                        @else
                            <div class="w-10 h-10 bg-indigo-600 rounded-xl flex items-center justify-center">
                                <i class="fas fa-book-open text-xl text-white"></i>
                            </div>
                        @endif
                        <span class="text-xl font-bold text-gray-900">
                            {{ $branding['acronym'] ?? \App\Facades\Settings::site('site_title', config('app.name', 'IAMJOS')) }}
                        </span>
                    </div>
                </div>

                <!-- Header -->
                <div class="mb-8">
                    <h2 class="text-2xl lg:text-3xl font-bold text-gray-900 mb-2">{{ __('Welcome back') }}</h2>
                    <p class="text-gray-500">
                        {{ __('Login to') }} {{ $branding['acronym'] ?? \App\Facades\Settings::site('site_title', config('app.name', 'IAMJOS')) }}
                    </p>
                </div>

                <!-- Alert Messages -->
                @if (session('warning'))
                    <div class="mb-6 p-4 bg-amber-50 border border-amber-200 rounded-lg flex items-start gap-3">
                        <i class="fas fa-exclamation-triangle text-amber-500 mt-0.5"></i>
                        <p class="text-sm text-amber-700">{{ session('warning') }}</p>
                    </div>
                @endif

                @if (session('success'))
                    <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 rounded-lg flex items-start gap-3">
                        <i class="fas fa-check-circle text-emerald-500 mt-0.5"></i>
                        <p class="text-sm text-emerald-700">{{ __(session('success')) }}</p>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg flex items-start gap-3">
                        <i class="fas fa-times-circle text-red-500 mt-0.5"></i>
                        <p class="text-sm text-red-700">{{ session('error') }}</p>
                    </div>
                @endif

                <!-- Login Form (Dynamic Action based on Context) -->
                <form action="{{ $journal ? route('journal.authenticate', $journal->slug) : route('authenticate') }}"
                    method="POST" class="space-y-5">
                    @csrf

                    <!-- Email Field -->
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1.5">
                            {{ __('Email or Username') }}
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-envelope text-gray-400 text-sm"></i>
                            </div>
                            <input type="text" id="email" name="email" value="{{ old('email') }}"
                                placeholder="{{ __('Enter your email or username') }}"
                                class="block w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors"
                                required autofocus>
                        </div>
                        @error('email')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Password Field -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-sm font-medium text-gray-700">
                                {{ __('Password') }}
                            </label>
                            <a href="{{ route('forgot-password') }}"
                                class="text-sm font-medium text-indigo-600 hover:text-indigo-500 transition-colors">
                                {{ __('Forgot password?') }}
                            </a>
                        </div>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-lock text-gray-400 text-sm"></i>
                            </div>
                            <input :type="showPassword ? 'text' : 'password'" id="password" name="password"
                                placeholder="{{ __('Enter your password') }}"
                                class="block w-full pl-10 pr-12 py-2.5 border border-gray-300 rounded-lg text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors"
                                required>
                            <button type="button" @click="showPassword = !showPassword"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 transition-colors">
                                <i class="fas" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center">
                        <input type="checkbox" id="remember" name="remember" value="1"
                            class="w-4 h-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        <label for="remember" class="ml-2 text-sm text-gray-600">
                            {{ __('Remember me') }}
                        </label>
                    </div>

                    <!-- reCAPTCHA Widget -->
                    @if (($journal ?? false) && ($journal->is_recaptcha_enabled ?? false) && ($recaptchaSiteKey ?? false))
                        <div class="g-recaptcha" data-sitekey="{{ $recaptchaSiteKey }}"></div>
                        @error('g-recaptcha-response')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    @endif

                    <!-- Submit Button -->
                    <button type="submit"
                        class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 rounded-lg shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                        {{ __('Login') }}
                    </button>
                </form>

                <!-- Register Link -->
                <div class="mt-8 text-center">
                    <p class="text-sm text-gray-500 mb-3">
                        {{ __("Don't have an account?") }}
                    </p>
                    <a href="{{ $journal ? route('journal.register', $journal->slug) : route('register') }}"
                        class="inline-block w-full bg-slate-800 hover:bg-slate-900 text-white font-bold py-2.5 rounded-lg shadow-sm transition-colors text-center focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-slate-500">
                        {{ __('Register') }}
                    </a>
                </div>

                <!-- Back to Journal/Portal Link -->
                @if ($journal)
                    <p class="mt-4 text-center text-sm text-gray-500">
                        <a href="{{ route('journal.public.home', $journal->slug) }}"
                            class="text-gray-600 hover:text-indigo-600 transition-colors">
                            <i class="fas fa-arrow-left mr-1"></i> {{ __('Back to') }}
                            {{ $journal->abbreviation ?? $journal->name }}
                        </a>
                    </p>
                @else
                    <p class="mt-4 text-center text-sm text-gray-500">
                        <a href="{{ route('portal.home') }}"
                            class="text-gray-600 hover:text-indigo-600 transition-colors">
                            <i class="fas fa-arrow-left mr-1"></i> {{ __('Back to Home') }}
                        </a>
                    </p>
                @endif

                <!-- Footer -->
                <div class="mt-12 pt-8 border-t border-gray-200">
                    <p class="text-center text-xs text-gray-400">
                        © {{ date('Y') }} {{ $journal ? $journal->name : \App\Facades\Settings::site('site_title', config('app.name', 'IAMJOS')) }}.
                        @unless ($journal)
                            All rights reserved.
                        @endunless
                    </p>
                </div>
            </div>
        </div>
    </div>
</body>

</html>
