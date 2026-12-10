@php
    use App\Models\User;
@endphp

<div class="space-y-6">
    <x-slot name="header">
        <div>
            <div class="nb-kicker">Manajemen Pengguna &amp; Hak Akses</div>
            <h1 class="nb-heading mt-1">Admin &amp; Operator Staf</h1>
        </div>
    </x-slot>

    @if($flashMessage)
        <div class="nb-alert nb-alert--{{ $flashVariant }} items-center justify-between">
            <span class="text-xs sm:text-sm">{{ $flashMessage }}</span>
            <button type="button" wire:click="$set('flashMessage', null)" class="font-mono text-xs underline">Tutup</button>
        </div>
    @endif

    {{-- Toolbar Pencarian, Filter & Tambah Pengguna --}}
    <div class="nb-panel p-4 sm:p-5">
        <div class="grid gap-3 md:grid-cols-12 md:items-end">
            <div class="md:col-span-5">
                <label for="user-search" class="nb-label">Cari Pengguna</label>
                <input
                    id="user-search"
                    type="search"
                    wire:model.live.debounce.250ms="search"
                    placeholder="Cari nama atau email..."
                    class="nb-input"
                >
            </div>

            <div class="md:col-span-3">
                <label for="user-role-filter" class="nb-label">Role</label>
                <select id="user-role-filter" wire:model.live="roleFilter" class="nb-select">
                    <option value="all">Semua Role</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->name }}">{{ ucfirst($role->name) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-4 flex md:justify-end">
                @can('hotspot.access.manage')
                    <button type="button" wire:click="openCreate" class="nb-btn nb-btn--primary w-full md:w-auto">
                        + Tambah Pengguna
                    </button>
                @endcan
            </div>
        </div>
    </div>

    {{-- Tabel Pengguna --}}
    <div class="nb-panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="nb-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr wire:key="user-{{ $user->id }}">
                            <td>
                                <div class="font-semibold text-slate-900 dark:text-nadi-bone">{{ $user->name }}</div>
                                <div class="text-xs text-slate-500 dark:text-nadi-fog">{{ $user->email }}</div>
                            </td>
                            <td>
                                <span class="nb-tag">
                                    {{ ucfirst($user->getRoleNames()->first() ?? 'auditor') }}
                                </span>
                            </td>
                            <td>
                                <span class="nb-badge nb-badge--{{ $user->is_active ? 'acid' : 'muted' }}">
                                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="text-right">
                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                    <button type="button" wire:click="openEdit({{ $user->id }})" class="nb-btn nb-btn--soft nb-btn--sm">
                                        Ubah
                                    </button>

                                    @can('hotspot.access.manage')
                                        <button type="button" wire:click="openDelete({{ $user->id }})" class="nb-btn nb-btn--danger nb-btn--sm">
                                            Hapus
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-sm text-slate-500 dark:text-nadi-fog">
                                Belum ada pengguna yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $users->links() }}
    </div>

    {{-- Modal Form Tambah / Ubah Pengguna --}}
    @if($showFormModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true">
            <div wire:click="closeModals" class="nb-modal-backdrop"></div>
            <div class="nb-modal max-w-md p-6 my-8">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="nb-kicker">{{ $editingId ? 'Perbarui Pengguna' : 'Pengguna Baru' }}</span>
                        <h2 class="font-display text-2xl uppercase tracking-wide text-slate-900 dark:text-nadi-bone mt-1">
                            {{ $editingId ? 'Ubah Pengguna Admin' : 'Tambah Pengguna Admin' }}
                        </h2>
                    </div>
                    <button type="button" wire:click="closeModals" class="nb-icon-btn" aria-label="Tutup modal">✕</button>
                </div>

                <form wire:submit="save" class="mt-5 space-y-4">
                    <div>
                        <label for="form-name" class="nb-label">Nama Lengkap</label>
                        <input id="form-name" type="text" wire:model="name" class="nb-input" placeholder="Nama lengkap pengguna" required>
                        @error('name') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="form-email" class="nb-label">Email</label>
                        <input id="form-email" type="email" wire:model="email" class="nb-input" placeholder="admin@nadibayang.test" required>
                        @error('email') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="form-password" class="nb-label">
                                Kata Sandi {{ $editingId ? '(kosongkan jika tidak diubah)' : '' }}
                            </label>
                            <input id="form-password" type="password" wire:model="password" class="nb-input" placeholder="Minimal 8 karakter" @if(!$editingId) required @endif>
                            @error('password') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="form-password-confirmation" class="nb-label">Konfirmasi Kata Sandi</label>
                            <input id="form-password-confirmation" type="password" wire:model="password_confirmation" class="nb-input" placeholder="Masukkan ulang kata sandi" @if(!$editingId) required @endif>
                            @error('password_confirmation') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="form-role" class="nb-label">Role / Hak Akses</label>
                            <select id="form-role" wire:model="role" class="nb-select" required>
                                <option value="administrator">Administrator (Akses Penuh)</option>
                                <option value="operator">Operator (Kelola Akun &amp; Sesi)</option>
                                <option value="auditor">Auditor (Baca Saja)</option>
                            </select>
                            @error('role') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>

                        <div class="pt-4">
                            <label class="inline-flex items-center gap-2.5 cursor-pointer">
                                <input type="checkbox" wire:model="is_active" class="rounded border-slate-900/20 text-nadi-ink focus:ring-nadi-acid dark:border-white/20 dark:bg-nadi-ink dark:text-nadi-acid">
                                <span class="text-sm font-medium text-slate-800 dark:text-nadi-bone">Akun Aktif</span>
                            </label>
                        </div>
                    </div>

                    @if($editingId === Auth::id())
                        <div class="mb-2 p-3 rounded-lg border border-amber-200 bg-amber-50 text-amber-800 text-sm">
                            Anda sedang mengedit akun Anda sendiri. Perubahan role tidak akan berlaku pada sesi saat ini.
                        </div>
                    @endif

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-900/10 dark:border-white/10">
                        <button type="button" wire:click="closeModals" class="nb-btn nb-btn--ghost">Batal</button>
                        <button type="submit" class="nb-btn nb-btn--primary">
                            <span wire:loading.remove wire:target="save">{{ $editingId ? 'Simpan Perubahan' : 'Buat Pengguna' }}</span>
                            <span wire:loading wire:target="save">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Konfirmasi Hapus --}}
    @if($showDeleteModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div wire:click="closeModals" class="nb-modal-backdrop"></div>
            <div class="nb-modal p-6">
                <span class="nb-badge nb-badge--spark">Hapus Pengguna</span>
                <h2 class="font-display text-2xl uppercase tracking-wide text-slate-900 dark:text-nadi-bone mt-3">
                    Hapus {{ $deletingName }}?
                </h2>
                <p class="mt-2 text-sm text-slate-600 dark:text-nadi-fog">
                    Pengguna ini akan dihapus permanen dan tidak dapat lagi login ke panel administrator. Hal ini tidak menghapus data profil atau foto pengguna.
                </p>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" wire:click="closeModals" class="nb-btn nb-btn--ghost">Batal</button>
                    <button type="button" wire:click="confirmDelete" class="nb-btn nb-btn--danger">
                        <span wire:loading.remove wire:target="confirmDelete">Ya, Hapus Pengguna</span>
                        <span wire:loading wire:target="confirmDelete">Menghapus...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
