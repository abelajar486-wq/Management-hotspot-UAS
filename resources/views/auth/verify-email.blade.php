<x-guest-layout>
    <x-slot name="title">Verifikasi Email</x-slot>
    <x-slot name="heading">Verifikasi Email</x-slot>
    <x-slot name="subheading">Silakan verifikasi alamat email Anda melalui tautan yang telah dikirim.</x-slot>

    @if (session('status') == 'verification-link-sent')
        <div class="nb-alert nb-alert--success mb-4 text-xs">
            {{ __('Tautan verifikasi baru telah dikirim ke email Anda.') }}
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>
                {{ __('Kirim Ulang Verifikasi') }}
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="nb-btn nb-btn--ghost nb-btn--sm">
                {{ __('Keluar') }}
            </button>
        </form>
    </div>
</x-guest-layout>
