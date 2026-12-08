@php
    use App\Support\Format;
@endphp

<div class="space-y-6">
    <x-slot name="header">
        <div>
            <div class="nb-kicker">Manajemen Kredensial &amp; Masa Berlaku</div>
            <h1 class="nb-heading mt-1">Akun &amp; Durasi Hotspot</h1>
        </div>
    </x-slot>

    @if($flashMessage)
        <div class="nb-alert nb-alert--{{ $flashVariant }} items-center justify-between">
            <span class="text-xs sm:text-sm">{{ $flashMessage }}</span>
            <button type="button" wire:click="$set('flashMessage', null)" class="font-mono text-xs underline">Tutup</button>
        </div>
    @endif

    {{-- Toolbar Pencarian, Filter & Tambah Akun --}}
    <div class="nb-panel p-4 sm:p-5">
        <div class="grid gap-3 md:grid-cols-12 md:items-end">
            <div class="md:col-span-5">
                <label for="account-search" class="nb-label">Cari Akun</label>
                <input
                    id="account-search"
                    type="search"
                    wire:model.live.debounce.250ms="search"
                    placeholder="Cari username, profil, atau catatan..."
                    class="nb-input"
                >
            </div>

            <div class="md:col-span-2">
                <label for="account-status-filter" class="nb-label">Status Akses</label>
                <select id="account-status-filter" wire:model.live="statusFilter" class="nb-select">
                    <option value="all">Semua</option>
                    <option value="active">Aktif</option>
                    <option value="expiring">Segera Habis</option>
                    <option value="expired">Kedaluwarsa</option>
                    <option value="disabled">Nonaktif</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="account-profile-filter" class="nb-label">Profil</label>
                <select id="account-profile-filter" wire:model.live="profileFilter" class="nb-select">
                    <option value="all">Semua Profil</option>
                    @foreach($profiles as $prof)
                        <option value="{{ $prof }}">{{ $prof }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-3 flex md:justify-end">
                @can('hotspot.accounts.create')
                    <button type="button" wire:click="openCreate" class="nb-btn nb-btn--primary w-full md:w-auto">
                        + Tambah Akun Hotspot
                    </button>
                @endcan
            </div>
        </div>
    </div>

    {{-- Tabel Akun Hotspot --}}
    <div class="nb-panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="nb-table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Profil</th>
                        <th>Batas Durasi (Uptime)</th>
                        <th>Masa Berlaku</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($accounts as $account)
                        <tr wire:key="hotspot-account-{{ $account->id }}">
                            <td>
                                <div class="font-semibold text-slate-900 dark:text-nadi-bone">{{ $account->username }}</div>
                                @if($account->comment)
                                    <div class="text-xs text-slate-500 dark:text-nadi-fog">{{ $account->comment }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="nb-tag">{{ $account->profile }}</span>
                            </td>
                            <td class="font-mono text-xs">
                                <div>Limit: {{ Format::timeLimit($account->time_limit_minutes) }}</div>
                                <div class="text-slate-500 dark:text-nadi-fog">
                                    Terpakai: {{ Format::uptime($account->used_uptime_seconds) }}
                                    @if($account->remainingUptimeSeconds() !== null)
                                        · Sisa {{ Format::uptime($account->remainingUptimeSeconds()) }}
                                    @endif
                                </div>
                            </td>
                            <td class="font-mono text-xs">
                                <div>{{ Format::dateTime($account->expires_at) }}</div>
                                @if($account->data_limit_mb)
                                    <div class="text-slate-400">Kuota: {{ number_format($account->data_limit_mb) }} MB</div>
                                @endif
                            </td>
                            <td>
                                <span class="nb-badge nb-badge--{{ $account->statusBadgeVariant() }}">
                                    {{ $account->statusLabel() }}
                                </span>
                            </td>
                            <td class="text-right">
                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                    <button type="button" wire:click="openView({{ $account->id }})" class="nb-btn nb-btn--ghost nb-btn--sm">
                                        Detail
                                    </button>

                                    @can('hotspot.accounts.update')
                                        <button type="button" wire:click="openEdit({{ $account->id }})" class="nb-btn nb-btn--soft nb-btn--sm">
                                            Ubah
                                        </button>
                                        <button type="button" wire:click="toggleActive({{ $account->id }})" class="nb-btn nb-btn--soft nb-btn--sm">
                                            {{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    @endcan

                                    @can('hotspot.accounts.delete')
                                        <button type="button" wire:click="promptDelete({{ $account->id }})" class="nb-btn nb-btn--danger nb-btn--sm">
                                            Hapus
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-sm text-slate-500 dark:text-nadi-fog">
                                Belum ada akun hotspot yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Form Tambah / Ubah Akun --}}
    @if($showFormModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true">
            <div wire:click="closeModals" class="nb-modal-backdrop"></div>
            <div class="nb-modal max-w-xl p-6 my-8">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="nb-kicker">{{ $editingId ? 'Perbarui Akun' : 'Akun Baru' }}</span>
                        <h2 class="font-display text-2xl uppercase tracking-wide text-slate-900 dark:text-nadi-bone mt-1">
                            {{ $editingId ? 'Ubah Akun Hotspot' : 'Tambah Akun Hotspot' }}
                        </h2>
                    </div>
                    <button type="button" wire:click="closeModals" class="nb-icon-btn" aria-label="Tutup modal">✕</button>
                </div>

                <form wire:submit="save" class="mt-5 space-y-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="form-username" class="nb-label">Username Hotspot</label>
                            <input id="form-username" type="text" wire:model="username" class="nb-input" placeholder="misal: bayang-rpl02" required>
                            @error('username') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="form-password" class="nb-label">
                                Kata Sandi {{ $editingId ? '(kosongkan jika tetap)' : '' }}
                            </label>
                            <input id="form-password" type="text" wire:model="password" class="nb-input" placeholder="min. 4 karakter" @if(!$editingId) required @endif>
                            @error('password') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="form-profile" class="nb-label">Profil Bandwidth / Grup</label>
                            <input id="form-profile" type="text" wire:model="profile" list="hotspot-profile-presets" class="nb-input" required>
                            <datalist id="hotspot-profile-presets">
                                <option value="default">
                                <option value="siswa-tkj">
                                <option value="lab-rpl">
                                <option value="tamu-2jam">
                            </datalist>
                            @error('profile') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="form-data-limit" class="nb-label">Batas Kuota (MB, opsional)</label>
                            <input id="form-data-limit" type="number" min="1" wire:model="data_limit_mb" class="nb-input" placeholder="Kosong = tanpa batas">
                            @error('data_limit_mb') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="form-time-limit" class="nb-label">Batas Durasi Akses / Limit-Uptime (Menit)</label>
                        <input id="form-time-limit" type="number" min="1" wire:model="time_limit_minutes" class="nb-input" placeholder="Kosong = tanpa batas durasi">
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            <button type="button" wire:click="applyDurationPreset(60)" class="nb-btn nb-btn--soft nb-btn--sm">1 Jam</button>
                            <button type="button" wire:click="applyDurationPreset(120)" class="nb-btn nb-btn--soft nb-btn--sm">2 Jam</button>
                            <button type="button" wire:click="applyDurationPreset(480)" class="nb-btn nb-btn--soft nb-btn--sm">8 Jam</button>
                            <button type="button" wire:click="applyDurationPreset(1440)" class="nb-btn nb-btn--soft nb-btn--sm">24 Jam</button>
                            <button type="button" wire:click="applyDurationPreset(null)" class="nb-btn nb-btn--soft nb-btn--sm">Tanpa Batas</button>
                        </div>
                        @error('time_limit_minutes') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 sm:items-center">
                        <div>
                            <label for="form-expires-at" class="nb-label">Tanggal &amp; Jam Kedaluwarsa</label>
                            <input id="form-expires-at" type="datetime-local" wire:model="expires_at" class="nb-input">
                            @error('expires_at') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>

                        <div class="pt-4">
                            <label class="inline-flex items-center gap-2.5 cursor-pointer">
                                <input type="checkbox" wire:model="is_active" class="rounded border-slate-900/20 text-nadi-ink focus:ring-nadi-acid dark:border-white/20 dark:bg-nadi-ink dark:text-nadi-acid">
                                <span class="text-sm font-medium text-slate-800 dark:text-nadi-bone">Akun Aktif (diizinkan login)</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label for="form-comment" class="nb-label">Catatan (opsional)</label>
                        <input id="form-comment" type="text" wire:model="comment" class="nb-input" placeholder="Keterangan lab, kelas, atau keperluan voucher">
                        @error('comment') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-900/10 dark:border-white/10">
                        <button type="button" wire:click="closeModals" class="nb-btn nb-btn--ghost">Batal</button>
                        <button type="submit" class="nb-btn nb-btn--primary">
                            <span wire:loading.remove wire:target="save">{{ $editingId ? 'Simpan Perubahan' : 'Buat Akun' }}</span>
                            <span wire:loading wire:target="save">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Lihat Detail & Perpanjang Durasi --}}
    @if($showViewModal && $viewingAccount)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div wire:click="closeModals" class="nb-modal-backdrop"></div>
            <div class="nb-modal p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="nb-badge nb-badge--{{ $viewingAccount->statusBadgeVariant() }}">
                            {{ $viewingAccount->statusLabel() }}
                        </span>
                        <h2 class="font-display text-3xl uppercase tracking-wide text-slate-900 dark:text-nadi-bone mt-2">
                            {{ $viewingAccount->username }}
                        </h2>
                    </div>
                    <button type="button" wire:click="closeModals" class="nb-icon-btn" aria-label="Tutup">✕</button>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-3 rounded-xl border border-slate-900/10 bg-white/60 p-4 text-xs dark:border-white/10 dark:bg-black/25">
                    <div>
                        <dt class="nb-label">Profil</dt>
                        <dd class="font-mono text-slate-900 dark:text-nadi-bone">{{ $viewingAccount->profile }}</dd>
                    </div>
                    <div>
                        <dt class="nb-label">Kata Sandi</dt>
                        <dd class="font-mono flex items-center gap-2 text-slate-900 dark:text-nadi-bone">
                            <span>{{ $revealPassword ? $viewingAccount->password : '••••••••' }}</span>
                            <button type="button" wire:click="$toggle('revealPassword')" class="nb-link text-[11px]">
                                {{ $revealPassword ? 'Sembunyikan' : 'Lihat' }}
                            </button>
                        </dd>
                    </div>
                    <div>
                        <dt class="nb-label">Batas Durasi</dt>
                        <dd class="font-mono text-slate-900 dark:text-nadi-bone">{{ Format::timeLimit($viewingAccount->time_limit_minutes) }}</dd>
                    </div>
                    <div>
                        <dt class="nb-label">Uptime Terpakai</dt>
                        <dd class="font-mono text-slate-900 dark:text-nadi-bone">{{ Format::uptime($viewingAccount->used_uptime_seconds) }}</dd>
                    </div>
                    <div>
                        <dt class="nb-label">Kedaluwarsa</dt>
                        <dd class="font-mono text-slate-900 dark:text-nadi-bone">{{ Format::dateTime($viewingAccount->expires_at) }}</dd>
                    </div>
                    <div>
                        <dt class="nb-label">Dibuat Oleh</dt>
                        <dd class="text-slate-900 dark:text-nadi-bone">{{ $viewingAccount->creator?->name ?? 'Sistem / Seeder' }}</dd>
                    </div>
                </dl>

                @can('hotspot.accounts.update')
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
                        <span class="nb-label !mb-0">Perpanjang Cepat:</span>
                        <div class="flex gap-2">
                            <button type="button" wire:click="extendExpiry({{ $viewingAccount->id }}, 1)" class="nb-btn nb-btn--soft nb-btn--sm">+1 Jam</button>
                            <button type="button" wire:click="extendExpiry({{ $viewingAccount->id }}, 24)" class="nb-btn nb-btn--soft nb-btn--sm">+24 Jam</button>
                        </div>
                    </div>
                @endcan

                <div class="mt-6 flex justify-end">
                    <button type="button" wire:click="closeModals" class="nb-btn nb-btn--ghost">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Konfirmasi Hapus --}}
    @if($showDeleteModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div wire:click="closeModals" class="nb-modal-backdrop"></div>
            <div class="nb-modal p-6">
                <span class="nb-badge nb-badge--spark">Hapus Akun</span>
                <h2 class="font-display text-2xl uppercase tracking-wide text-slate-900 dark:text-nadi-bone mt-3">
                    Hapus {{ $deletingUsername }}?
                </h2>
                <p class="mt-2 text-sm text-slate-600 dark:text-nadi-fog">
                    Akun hotspot ini akan dihapus permanen dari daftar pengelola dan tidak lagi bisa digunakan untuk login Captive Portal.
                </p>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" wire:click="closeModals" class="nb-btn nb-btn--ghost">Batal</button>
                    <button type="button" wire:click="confirmDelete" class="nb-btn nb-btn--danger">Ya, Hapus Akun</button>
                </div>
            </div>
        </div>
    @endif
</div>
