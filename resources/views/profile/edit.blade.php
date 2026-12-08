<x-app-layout>
    <x-slot name="title">Profil Akun</x-slot>
    <x-slot name="header">
        <div>
            <div class="nb-kicker">Pengaturan Akun Staf</div>
            <h1 class="nb-heading mt-1">Profil &amp; Keamanan</h1>
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="nb-panel p-6 sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="nb-panel p-6 sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="nb-panel p-6 sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
