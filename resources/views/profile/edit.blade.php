<x-app-layout>
    <x-slot name="title">Profil Akun</x-slot>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/Nadi bayang.png') }}" alt="Nadi Bayang" class="h-16 w-16 sm:h-20 sm:w-20 object-contain shrink-0">
                <div>
                    <div class="nb-kicker">Pengaturan Akun Staf</div>
                    <h1 class="nb-heading mt-1">Profil &amp; Keamanan</h1>
                </div>
            </div>
        </div>
    </x-slot>

    <div x-data="{ photoModalOpen: false }">

        <div class="space-y-6">

        {{-- Profile Photo Section --}}
        <div class="nb-panel p-6 sm:p-8">
            <div class="max-w-xl">
                <header class="mb-6">
                    <h2 class="font-display text-2xl uppercase tracking-wide text-slate-900 dark:text-nadi-bone">
                        Foto Profil
                    </h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-nadi-fog">
                        Perbarui foto profil akun staf Anda.
                    </p>
                </header>

                <div class="flex flex-col sm:flex-row sm:items-center gap-6">
                    <div class="relative inline-block">
                        <button
                            type="button"
                            @click="photoModalOpen = true"
                            class="group relative"
                        >
                            <img
                                src="{{ $user->profilePhotoUrl() }}"
                                alt="Foto Profil"
                                class="h-32 w-32 rounded-full object-cover border-4 border-nadi-acid/20 dark:border-nadi-acid/40 group-hover:border-nadi-acid transition-colors"
                            >
                            <div class="absolute bottom-0 right-0">
                                <button
                                    type="button"
                                    @click="photoModalOpen = true"
                                    class="nb-icon-btn h-10 w-10 mb-1 group-hover:bg-nadi-acid group-hover:text-nadi-ink"
                                    aria-label="Lihat foto profil"
                                >
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><path d="M12 3v1M12 21v1M3 12h1M21 12h1M5.64 5.64l1.41 1.41M17.66 17.66l1.41 1.41M5.64 17.66l-1.41 1.41M17.66 5.64l-1.41-1.41"/>
                                    </svg>
                                </button>
                            </div>
                        </button>

                        {{-- Upload Form --}}
                        <form method="POST" action="{{ route('profile.photo') }}" enctype="multipart/form-data" class="mt-4">
                            @csrf
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input
                                    type="file"
                                    name="profile_photo"
                                    id="profile-photo-file"
                                    accept="image/*"
                                    class="sr-only"
                                    onchange="this.form.requestSubmit()"
                                >
                                <x-primary-button type="button" onclick="document.getElementById('profile-photo-file').click()">
                                    Pilih Foto
                                </x-primary-button>
                            </div>
                            <p class="mt-2 text-xs text-slate-500 dark:text-nadi-fog/70">
                                Maksimal 2MB (JPG, PNG, WEBP)
                            </p>
                            @if (session('status') === 'profile-photo-updated')
                                <p class="mt-2 text-sm text-emerald-600 dark:text-nadi-acid">Foto profil berhasil diperbarui.</p>
                            @endif
                            @if (session('status') === 'profile-photo-deleted')
                                <p class="mt-2 text-sm text-rose-600 dark:text-rose-400">Foto profil berhasil dihapus.</p>
                            @endif
                        </form>

                        {{-- Delete Form --}}
                        <form method="POST" action="{{ route('profile.photo.delete') }}" class="inline">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                onclick="return confirm('Yakin ingin menghapus foto profil?')"
                                class="text-xs text-rose-500 hover:text-rose-600 dark:text-rose-400 dark:hover:text-rose-300 mt-1"
                            >
                                Hapus foto
                            </button>
                        </form>
                    </div>

                    <div class="flex-1">
                        @if ($user->profile_photo_path)
                            <div class="mb-4">
                                <span class="nb-label">File saat ini</span>
                                <p class="text-sm text-slate-700 dark:text-nadi-fog">{{ basename($user->profile_photo_path) }}</p>
                            </div>
                        @else
                            <p class="text-sm text-slate-500 dark:text-nadi-fog">
                                Belum ada foto profil. Gunakan logo Nadi Bayang sebagai default.
                            </p>
                        @endif

                        <div class="pt-4 border-t border-slate-900/10 dark:border-white/10">
                            <x-primary-button type="button" onclick="document.getElementById('profile-photo-file').click()">
                                Unggah Foto Profil
                            </x-primary-button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Existing Profile Information Form --}}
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

    {{-- Photo View Modal --}}
    <div
        x-show="photoModalOpen"
        x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center px-4 sm:px-0"
    >
        <div
            @click="photoModalOpen = false"
            class="absolute inset-0 bg-black/60 backdrop-blur-sm"
        ></div>

        <div class="relative w-full max-w-md max-h-[80vh] flex flex-col">
            <div class="flex items-center justify-between p-4 border-b border-slate-900/10 dark:border-white/10 bg-nadi-bone/80 dark:bg-nadi-panel rounded-t-xl">
                <h3 class="text-lg font-semibold text-slate-900 dark:text-nadi-bone">Foto Profil</h3>
                <button @click="photoModalOpen = false" class="text-slate-500 hover:text-slate-900 dark:text-nadi-fog dark:hover:text-nadi-bone">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18 6 6 18M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="flex-1 flex items-center justify-center p-6 bg-nadi-bone/60 dark:bg-white/[0.03] rounded-b-xl">
                <img
                    src="{{ $user->profilePhotoUrl() }}"
                    alt="Foto Profil"
                    class="max-w-full max-h-[60vh] rounded-xl object-contain shadow-panel border border-slate-900/10 dark:border-white/10"
                >
            </div>

            <div class="p-4 border-t border-slate-900/10 dark:border-white/10 bg-nadi-bone/50 dark:bg-white/[0.02]">
                <button
                    @click="photoModalOpen = false"
                    class="w-full nb-btn nb-btn--ghost"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>

    </div>

</x-app-layout>
