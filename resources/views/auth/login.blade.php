<x-guest-layout>
    <x-slot name="title">Login Administrator</x-slot>
    <x-slot name="heading">Login Staf &amp; Admin</x-slot>
    <x-slot name="subheading">Masuk untuk mengelola sesi aktif, akun hotspot, dan kebijakan durasi.</x-slot>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email Staf')" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="admin@nadibayang.test" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Kata Sandi')" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between">
            <label for="remember_me" class="inline-flex items-center gap-2">
                <input id="remember_me" type="checkbox" class="rounded border-slate-900/20 bg-white text-nadi-ink focus:ring-nadi-acid dark:border-white/20 dark:bg-nadi-ink dark:text-nadi-acid" name="remember">
                <span class="text-xs text-slate-600 dark:text-nadi-fog">{{ __('Ingat sesi ini') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-xs nb-link" href="{{ route('password.request') }}">
                    {{ __('Lupa kata sandi?') }}
                </a>
            @endif
        </div>

        <div class="pt-2 space-y-3">
            <x-primary-button class="w-full justify-center">
                {{ __('Masuk ke Panel Admin') }}
            </x-primary-button>

            @if (Route::has('register'))
                <p class="text-center text-xs text-slate-500 dark:text-nadi-fog">
                    Belum punya akun staf?
                    <a href="{{ route('register') }}" class="nb-link">Daftar akun Auditor</a>
                </p>
            @endif
        </div>
    </form>
</x-guest-layout>
