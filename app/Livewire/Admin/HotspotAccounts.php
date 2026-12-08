<?php

namespace App\Livewire\Admin;

use App\Models\HotspotAccount;
use App\Services\Hotspot\Contracts\HotspotGateway;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Manajemen Akun Hotspot')]
class HotspotAccounts extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public string $profileFilter = 'all';

    public bool $showFormModal = false;

    public bool $showViewModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $viewingId = null;

    public ?int $deletingId = null;

    public ?string $deletingUsername = null;

    public string $username = '';

    public string $password = '';

    public string $profile = 'default';

    public ?int $time_limit_minutes = 1440;

    public ?int $data_limit_mb = null;

    public ?string $expires_at = null;

    public bool $is_active = true;

    public string $comment = '';

    public bool $revealPassword = false;

    public ?string $flashMessage = null;

    public string $flashVariant = 'success';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingProfileFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        abort_unless(Auth::user()?->can('hotspot.accounts.create'), 403);

        $this->resetForm();
        $this->profile = (string) config('hotspot.defaults.profile', 'default');
        $this->time_limit_minutes = (int) config('hotspot.defaults.time_limit_minutes', 1440);
        $this->expires_at = now()->addDays(7)->format('Y-m-d\TH:i');
        $this->showFormModal = true;
    }

    public function openEdit(int $accountId): void
    {
        abort_unless(Auth::user()?->can('hotspot.accounts.update'), 403);

        $account = HotspotAccount::query()->findOrFail($accountId);

        $this->resetErrorBag();
        $this->editingId = $account->id;
        $this->username = $account->username;
        $this->password = '';
        $this->profile = $account->profile;
        $this->time_limit_minutes = $account->time_limit_minutes;
        $this->data_limit_mb = $account->data_limit_mb;
        $this->expires_at = $account->expires_at?->format('Y-m-d\TH:i');
        $this->is_active = $account->is_active;
        $this->comment = (string) ($account->comment ?? '');
        $this->showFormModal = true;
    }

    public function openView(int $accountId): void
    {
        $this->viewingId = $accountId;
        $this->revealPassword = false;
        $this->showViewModal = true;
    }

    public function closeModals(): void
    {
        $this->showFormModal = false;
        $this->showViewModal = false;
        $this->showDeleteModal = false;
        $this->viewingId = null;
        $this->deletingId = null;
        $this->deletingUsername = null;
        $this->revealPassword = false;
    }

    public function applyDurationPreset(?int $minutes): void
    {
        $this->time_limit_minutes = $minutes;
    }

    public function save(HotspotGateway $gateway): void
    {
        if ($this->editingId === null) {
            abort_unless(Auth::user()?->can('hotspot.accounts.create'), 403);
        } else {
            abort_unless(Auth::user()?->can('hotspot.accounts.update'), 403);
        }

        $this->username = trim($this->username);
        $this->profile = trim($this->profile) ?: 'default';

        $validated = $this->validate([
            'username' => [
                'required',
                'string',
                'min:3',
                'max:64',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('hotspot_accounts', 'username')->ignore($this->editingId),
            ],
            'password' => [
                $this->editingId === null ? 'required' : 'nullable',
                'string',
                'min:4',
                'max:64',
            ],
            'profile' => ['required', 'string', 'max:50'],
            'time_limit_minutes' => ['nullable', 'integer', 'min:1', 'max:525600'],
            'data_limit_mb' => ['nullable', 'integer', 'min:1', 'max:1048576'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['boolean'],
            'comment' => ['nullable', 'string', 'max:255'],
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, strip, atau garis bawah.',
        ]);

        $payload = [
            'username' => $validated['username'],
            'profile' => $validated['profile'],
            'time_limit_minutes' => $validated['time_limit_minutes'] ?: null,
            'data_limit_mb' => $validated['data_limit_mb'] ?: null,
            'expires_at' => filled($validated['expires_at']) ? Carbon::parse($validated['expires_at']) : null,
            'is_active' => (bool) $validated['is_active'],
            'comment' => $validated['comment'] ?: null,
        ];

        if ($this->editingId === null) {
            $payload['password'] = $validated['password'];
            $payload['created_by'] = Auth::id();
            $account = HotspotAccount::query()->create($payload);
            $sync = $gateway->syncAccount($account, 'created');
            $this->flashMessage = "Akun {$account->username} berhasil ditambahkan. {$sync['message']}";
        } else {
            $account = HotspotAccount::query()->findOrFail($this->editingId);
            if (filled($validated['password'])) {
                $payload['password'] = $validated['password'];
            }
            $account->update($payload);
            $sync = $gateway->syncAccount($account, $account->is_active ? 'updated' : 'disabled');
            $this->flashMessage = "Akun {$account->username} berhasil diperbarui. {$sync['message']}";
        }

        $this->flashVariant = 'success';
        $this->closeModals();
        $this->resetForm();
    }

    public function toggleActive(int $accountId, HotspotGateway $gateway): void
    {
        abort_unless(Auth::user()?->can('hotspot.accounts.update'), 403);

        $account = HotspotAccount::query()->findOrFail($accountId);
        $account->update(['is_active' => ! $account->is_active]);

        $action = $account->is_active ? 'enabled' : 'disabled';
        $sync = $gateway->syncAccount($account, $action);

        $this->flashVariant = 'info';
        $this->flashMessage = "Status {$account->username} diubah menjadi ".($account->is_active ? 'Aktif' : 'Nonaktif').". {$sync['message']}";
    }

    public function extendExpiry(int $accountId, int $hours, HotspotGateway $gateway): void
    {
        abort_unless(Auth::user()?->can('hotspot.accounts.update'), 403);

        $account = HotspotAccount::query()->findOrFail($accountId);
        $base = ($account->expires_at !== null && $account->expires_at->isFuture())
            ? $account->expires_at
            : now();

        $account->update([
            'expires_at' => $base->copy()->addHours($hours),
            'is_active' => true,
        ]);

        $gateway->syncAccount($account, 'extended');
        $this->flashVariant = 'success';
        $this->flashMessage = "Masa berlaku {$account->username} diperpanjang +{$hours} jam.";
    }

    public function promptDelete(int $accountId): void
    {
        abort_unless(Auth::user()?->can('hotspot.accounts.delete'), 403);

        $account = HotspotAccount::query()->findOrFail($accountId);
        $this->deletingId = $account->id;
        $this->deletingUsername = $account->username;
        $this->showDeleteModal = true;
    }

    public function confirmDelete(HotspotGateway $gateway): void
    {
        abort_unless(Auth::user()?->can('hotspot.accounts.delete'), 403);

        if ($this->deletingId === null) {
            return;
        }

        $account = HotspotAccount::query()->findOrFail($this->deletingId);
        $name = $account->username;
        $gateway->syncAccount($account, 'deleted');
        $account->delete();

        $this->flashVariant = 'success';
        $this->flashMessage = "Akun {$name} telah dihapus.";
        $this->closeModals();
    }

    public function render(): View
    {
        $query = HotspotAccount::query()
            ->with('creator')
            ->search($this->search)
            ->orderByDesc('id');

        if ($this->profileFilter !== 'all') {
            $query->where('profile', $this->profileFilter);
        }

        if ($this->statusFilter === 'disabled') {
            $query->where('is_active', false);
        } elseif ($this->statusFilter === 'active') {
            $query->where('is_active', true);
        }

        $accounts = $query->get();

        if ($this->statusFilter !== 'all') {
            $accounts = $accounts->filter(
                fn (HotspotAccount $account): bool => $account->statusKey() === $this->statusFilter
            )->values();
        }

        $viewingAccount = $this->viewingId !== null
            ? HotspotAccount::query()->with('creator')->find($this->viewingId)
            : null;

        $profiles = HotspotAccount::query()
            ->select('profile')
            ->distinct()
            ->orderBy('profile')
            ->pluck('profile')
            ->all();

        return view('livewire.admin.hotspot-accounts', [
            'accounts' => $accounts,
            'viewingAccount' => $viewingAccount,
            'profiles' => $profiles,
        ]);
    }

    private function resetForm(): void
    {
        $this->resetErrorBag();
        $this->editingId = null;
        $this->username = '';
        $this->password = '';
        $this->profile = 'default';
        $this->time_limit_minutes = 1440;
        $this->data_limit_mb = null;
        $this->expires_at = null;
        $this->is_active = true;
        $this->comment = '';
    }
}
