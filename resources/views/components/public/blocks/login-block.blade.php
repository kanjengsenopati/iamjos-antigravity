@props(['journal', 'block'])

<div class="text-[13px] text-[#333333]">
    @auth
        <p class="mb-3">{{ __('You are logged in as') }} <strong>{{ auth()->user()->name }}</strong>.</p>
        <a href="{{ route('journal.submissions.create', $journal->slug) }}"
             class="tf-btn-primary w-full text-center">
            {{ __('Submission') }}
        </a>
        <form method="POST" action="{{ route('journal.logout', $journal->slug) }}" class="mt-2">
            @csrf
            <button type="submit" class="tf-btn-outline w-full text-center">
                {{ __('Logout') }}
            </button>
        </form>
    @else
        <form action="{{ route('journal.login', $journal->slug) }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label for="block-login-email" class="sr-only">{{ __('Email') }}</label>
                <input type="email" name="email" id="block-login-email" required placeholder="{{ __('Email') }}" class="tf-input w-full text-[13px]">
            </div>
            <div>
                <label for="block-login-password" class="sr-only">{{ __('Password') }}</label>
                <input type="password" name="password" id="block-login-password" required placeholder="{{ __('Password') }}" class="tf-input w-full text-[13px]">
            </div>
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <input id="block-login-remember" name="remember" type="checkbox" class="h-4 w-4 text-[var(--tf-primary)] focus:ring-[var(--tf-link)] border-[#CCCCCC] rounded-[2px]">
                    <label for="block-login-remember" class="ml-2 block text-xs text-[#333333]">
                        {{ __('Remember me') }}
                    </label>
                </div>
            </div>
            <button type="submit" class="tf-btn-primary w-full text-center">
                {{ __('Login') }}
            </button>
        </form>
        <div class="mt-3 text-xs text-center flex items-center justify-center">
            <a href="{{ route('journal.register', $journal->slug) }}" class="tf-link">{{ __('Register') }}</a>
            <span class="mx-2 text-[#DCDCDC]">|</span>
            <a href="{{ route('forgot-password') }}" class="tf-link">{{ __('Forgot Password') }}</a>
        </div>
    @endauth
</div>
