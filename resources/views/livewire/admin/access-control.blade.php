<div class="space-y-6">
    <x-slot name="header">
        <div>
            <div class="nb-kicker">Spatie Laravel Permission</div>
            <h1 class="nb-heading mt-1">Role &amp; Hak Akses Staf</h1>
        </div>
    </x-slot>

    @if($flashMessage)
        <div class="nb-alert nb-alert--{{ $flashVariant }} items-center justify-between">
            <span class="text-xs sm:text-sm">{{ $flashMessage }}</span>
            <button type="button" wire:click="$set('flashMessage', null)" class="font-mono text-xs underline">Tutup</button>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-12">
        <div class="nb-panel overflow-hidden lg:col-span-7">
            <div class="border-b border-slate-900/10 px-5 py-4 dark:border-white/10">
                <h2 class="font-display text-2xl uppercase tracking-wide text-slate-900 dark:text-nadi-bone">
                    Daftar Pengguna Panel
                </h2>
                <p class="text-xs text-slate-500 dark:text-nadi-fog">
                    Pisahkan hak akses antara Administrator, Operator piket TKJ/RPL, dan Auditor.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="nb-table">
                    <thead>
                        <tr>
                            <th>Nama &amp; Email</th>
                            <th>Role Saat Ini</th>
                            <th class="text-right">Ubah Role</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $user)
                            @php
                                $currentRole = $user->getRoleNames()->first() ?? 'none';
                            @endphp
                            <tr wire:key="access-user-{{ $user->id }}">
                                <td>
                                    <div class="font-semibold text-slate-900 dark:text-nadi-bone">{{ $user->name }}</div>
                                    <div class="font-mono text-xs text-slate-500 dark:text-nadi-fog">{{ $user->email }}</div>
                                </td>
                                <td>
                                    <span class="nb-badge {{ $currentRole === 'administrator' ? 'nb-badge--acid' : ($currentRole === 'operator' ? 'nb-badge--sky' : 'nb-badge--muted') }}">
                                        {{ strtoupper($currentRole) }}
                                    </span>
                                </td>
                                <td class="text-right">
                                    <select
                                        aria-label="Ubah role untuk {{ $user->name }}"
                                        wire:change="updateUserRole({{ $user->id }}, $event.target.value)"
                                        class="nb-select !w-44 text-xs"
                                    >
                                        @foreach($roles as $role)
                                            <option value="{{ $role->name }}" @selected($currentRole === $role->name)>
                                                {{ ucfirst($role->name) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="nb-panel p-5 sm:p-6 lg:col-span-5">
            <div class="nb-kicker">Matriks Permission</div>
            <h2 class="font-display text-2xl uppercase tracking-wide text-slate-900 dark:text-nadi-bone mt-1">
                Definisi Role Spatie
            </h2>

            <div class="mt-4 space-y-4">
                @foreach($roles as $role)
                    <div wire:key="role-matrix-{{ $role->id }}" class="rounded-xl border border-slate-900/10 bg-white/60 p-4 dark:border-white/10 dark:bg-white/[0.03]">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-xs font-semibold uppercase tracking-wider text-slate-900 dark:text-nadi-bone">
                                {{ $role->name }}
                            </span>
                            <span class="nb-tag">{{ $role->permissions->count() }} izin</span>
                        </div>
                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                            @foreach($role->permissions as $permission)
                                <span class="nb-badge nb-badge--muted !text-[10px]">
                                    {{ $permission->name }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
