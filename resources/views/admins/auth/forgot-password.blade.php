<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Forgot Password') }} | {{ \App\Facades\Settings::site('site_title', config('app.name', 'IAMJOS')) }}</title>
    <meta name="description" content="{{ __('Reset password for your IAMJOS account') }}">
    <meta name="robots" content="noindex, nofollow">

    @php
        $publicTheme = \App\Support\PublicThemeConfig::resolve();
    @endphp

    <!-- Dynamic Fonts from Site Settings -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="{{ $publicTheme['font_url'] }}" rel="stylesheet" />

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />

    <!-- Tailwind CSS via CDN -->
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

    <style>
        :root {
            --tf-primary: {{ $publicTheme['primary_color'] }};
            --tf-accent: {{ $publicTheme['accent_color'] }};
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
    <div class="min-h-screen flex">
        <!-- Left Side - Brand Panel -->
        <div class="hidden lg:flex lg:w-1/2 relative overflow-hidden bg-slate-900"
            style="background-image: url('{{ asset('assets/images/academic-bg.png') }}'); background-size: cover; background-position: center;">
            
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
                        <div class="w-14 h-14 bg-white/10 rounded-xl flex items-center justify-center backdrop-blur-md border border-white/20">
                            <i class="fas fa-book-open text-2xl text-white"></i>
                        </div>
                        <div class="flex flex-col">
                            <span class="text-2xl font-bold text-white tracking-widest uppercase">
                                {{ $branding['acronym'] ?? 'IAMJOS' }}
                            </span>
                            <span class="text-[10px] text-indigo-300 font-bold tracking-[0.3em] uppercase">Academic Publishing</span>
                        </div>
                    </div>
                </div>

                <!-- Heading -->
                <h1 class="text-4xl xl:text-6xl font-serif font-bold text-white leading-[1.1] mb-8">
                    Advance Your<br>
                    <span class="text-indigo-300 italic">Academic Research</span>
                </h1>

                <!-- Tagline -->
                <div class="relative mb-12">
                    <div class="absolute -left-6 top-0 bottom-0 w-1 bg-indigo-500/50"></div>
                    <p class="text-xl font-medium text-gray-300 leading-relaxed max-w-md italic font-serif opacity-90">
                        "{{ $branding['tagline'] ?? 'A modern platform for managing academic journal submissions, peer reviews, and publications with streamlined workflows.' }}"
                    </p>
                </div>

                <!-- Features -->
                <div class="space-y-4">
                    <div class="flex items-center gap-4 text-indigo-100">
                        <div class="w-10 h-10 bg-white/10 rounded-lg flex items-center justify-center">
                            <i class="fas fa-paper-plane text-sm"></i>
                        </div>
                        <span class="text-sm">{{ __('Streamlined Submission Process') }}</span>
                    </div>
                    <div class="flex items-center gap-4 text-indigo-100">
                        <div class="w-10 h-10 bg-white/10 rounded-lg flex items-center justify-center">
                            <i class="fas fa-users text-sm"></i>
                        </div>
                        <span class="text-sm">{{ __('Collaborative Peer Review') }}</span>
                    </div>
                    <div class="flex items-center gap-4 text-indigo-100">
                        <div class="w-10 h-10 bg-white/10 rounded-lg flex items-center justify-center">
                            <i class="fas fa-chart-line text-sm"></i>
                        </div>
                        <span class="text-sm">{{ __('Editorial Workflow Management') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side - Form -->
        <div class="w-full lg:w-1/2 flex items-center justify-center p-8 lg:p-12 bg-white">
            <div class="w-full max-w-md">
                <!-- Mobile Logo -->
                <div class="lg:hidden mb-10 text-center">
                    <div class="inline-flex items-center gap-3 justify-center mb-2">
                        <div class="w-10 h-10 bg-slate-900 rounded-lg flex items-center justify-center">
                            <i class="fas fa-book-open text-white text-lg"></i>
                        </div>
                        <span class="text-xl font-bold tracking-wider text-slate-900 uppercase">IAMJOS</span>
                    </div>
                    <p class="text-xs text-slate-500 uppercase tracking-widest font-bold">Academic Publishing</p>
                </div>

                <div class="mb-8">
                    <h2 class="text-3xl font-serif font-bold text-slate-900 mb-2">{{ __('Forgot Password') }}</h2>
                    <p class="text-slate-600 text-sm">{{ __('Enter your registered email address to verify your account') }}</p>
                </div>

                <!-- Alert Messages -->
                @if ($errors->any())
                    <div class="mb-6 p-4 bg-red-50 border border-red-100 rounded-lg">
                        <div class="flex items-start gap-3">
                            <i class="fas fa-exclamation-circle text-red-500 mt-0.5"></i>
                            <div>
                                <ul class="list-disc list-inside text-sm text-red-600">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-6 p-4 bg-red-50 border border-red-100 rounded-lg flex gap-3 text-sm text-red-800">
                        <i class="fas fa-exclamation-circle mt-0.5 text-red-500"></i>
                        <p class="text-sm text-red-700">{{ session('error') }}</p>
                    </div>
                @endif

                <form action="{{ route('success-forgot-password') }}" method="POST" class="space-y-6">
                    @csrf
                    <input type="text" name="type" hidden value="{{ request()->type ?? 'ADMIN' }}" required>

                    <!-- Email Field -->
                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700 mb-1.5">
                            {{ __('Email Address') }}
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-envelope text-slate-400 text-sm"></i>
                            </div>
                            <input type="email" id="email" name="email" value="{{ old('email') }}"
                                placeholder="name@mail.com"
                                class="block w-full pl-10 pr-4 py-2.5 border border-slate-300 rounded-lg text-slate-900 placeholder-slate-400 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                required autofocus>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div>
                        <button type="submit"
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-lg shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 flex items-center justify-center gap-2">
                            {{ __('Send Link') }}
                        </button>
                    </div>

                    <div class="mt-6 text-center">
                        <a href="{{ route('login') }}"
                            class="font-semibold text-blue-600 hover:text-blue-500 text-sm flex items-center justify-center gap-2">
                            <i class="fas fa-arrow-left text-xs"></i> {{ __('Back to Login') }}
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>

</html>
