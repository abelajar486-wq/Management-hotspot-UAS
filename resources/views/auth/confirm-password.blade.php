<x-guest-layout>
    <x-slot name="title">Konfirmasi Sandi</x-slot>
    <x-slot name="heading">Area Terproteksi</x-slot>
    <x-slot name="subheading">Konfirmasi kata sandi Anda sebelum melanjutkan aksi sensitif ini.</x-slot>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="password" :value="__('Kata Sandi')" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between gap-3 pt-1">
            <a href="{{ route('dashboard') }}" class="nb-btn nb-btn--ghost nb-btn--sm">
                ← Kembali ke Dashboard
            </a>
            <x-primary-button>
                {{ __('Konfirmasi') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
