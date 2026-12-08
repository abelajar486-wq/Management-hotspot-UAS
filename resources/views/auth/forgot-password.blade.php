<x-guest-layout>
    <x-slot name="title">Lupa Kata Sandi</x-slot>
    <x-slot name="heading">Pulihkan Akses</x-slot>
    <x-slot name="subheading">Masukkan email terdaftar untuk menerima tautan pengaturan ulang kata sandi.</x-slot>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between gap-3 pt-2">
            <a href="{{ route('login') }}" class="text-xs nb-link">Kembali ke login</a>
            <x-primary-button>
                {{ __('Kirim Tautan Reset') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
