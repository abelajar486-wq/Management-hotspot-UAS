<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

#[Layout('layouts.app')]
#[Title('Manajemen Pengguna & Hak Akses')]
class UserManagement extends Component
{
    use WithPagination;

    public string $search = '';

    public string $roleFilter = 'all';

    public bool $showFormModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public ?string $deletingName = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $role = 'auditor';

    public bool $is_active = true;

    public ?string $flashMessage = null;

    public string $flashVariant = 'success';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingRoleFilter(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        abort_unless(Auth::user()?->can('hotspot.access.manage'), 403);

        $this->resetForm();
        $this->role = 'auditor';
        $this->showFormModal = true;
    }

    public function openEdit(int $userId): void
    {
        abort_unless(Auth::user()?->can('hotspot.access.manage'), 403);

        $user = User::query()->findOrFail($userId);

        if ($user->id === Auth::id()) {
            abort(403, 'Tidak dapat mengedit role diri sendiri melalui halaman ini.');
        }

        $this->resetErrorBag();
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->password = '';
        $this->password_confirmation = '';
        $this->role = $user->getRoleNames()->first() ?? 'auditor';
        $this->is_active = $user->is_active;
        $this->showFormModal = true;
    }

    public function openDelete(int $userId): void
    {
        abort_unless(Auth::user()?->can('hotspot.access.manage'), 403);

        $user = User::query()->findOrFail($userId);

        if ($user->id === Auth::id()) {
            $this->flashVariant = 'error';
            $this->flashMessage = 'Tidak dapat menghapus akun Anda sendiri.';

            return;
        }

        $this->deletingId = $user->id;
        $this->deletingName = $user->name;
        $this->showDeleteModal = true;
    }

    public function closeModals(): void
    {
        $this->showFormModal = false;
        $this->showDeleteModal = false;
        $this->editingId = null;
        $this->deletingId = null;
        $this->deletingName = null;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        abort_unless(Auth::user()?->can('hotspot.access.manage'), 403);

        $this->name = trim($this->name);
        $this->email = trim($this->email);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->editingId),
            ],
            'role' => ['required', 'string', Rule::in(['administrator', 'operator', 'auditor'])],
            'is_active' => ['boolean'],
        ];

        if ($this->editingId === null) {
            $rules['password'] = ['required', 'string', 'min:8', 'confirmed'];
        } elseif (filled($this->password)) {
            $rules['password'] = ['string', 'min:8', 'confirmed'];
        }

        $validated = $this->validate($rules);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'is_active' => (bool) $validated['is_active'],
        ];

        if (filled($validated['password'] ?? null)) {
            $payload['password'] = Hash::make($validated['password']);
        }

        if ($this->editingId === null) {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            $user->assignRole($validated['role']);

            $this->flashVariant = 'success';
            $this->flashMessage = "Pengguna {$user->name} berhasil ditambahkan dengan role {$validated['role']}.";
        } else {
            $user = User::query()->findOrFail($this->editingId);
            $user->update($payload);

            $currentRoles = $user->getRoleNames();
            foreach ($currentRoles as $role) {
                $user->removeRole($role);
            }
            $user->assignRole($validated['role']);

            $this->flashVariant = 'success';
            $this->flashMessage = "Pengguna {$user->name} berhasil diperbarui. Role diubah menjadi {$validated['role']}.";
        }

        $this->closeModals();
        $this->resetForm();
    }

    public function confirmDelete(): void
    {
        abort_unless(Auth::user()?->can('hotspot.access.manage'), 403);

        if ($this->deletingId === null) {
            return;
        }

        if ($this->deletingId === Auth::id()) {
            $this->flashVariant = 'error';
            $this->flashMessage = 'Tidak dapat menghapus akun Anda sendiri.';
            $this->closeModals();

            return;
        }

        $user = User::query()->findOrFail($this->deletingId);
        $name = $user->name;
        $user->delete();

        $this->flashVariant = 'success';
        $this->flashMessage = "Pengguna {$name} telah dihapus.";
        $this->closeModals();
    }

    public function render(): View
    {
        $query = User::query()->orderByDesc('id');

        if ($this->search !== '') {
            $term = trim($this->search);
            $query->where(function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");
            });
        }

        if ($this->roleFilter !== 'all') {
            $query->whereHas('roles', function ($q) use ($roleFilter): void {
                $q->where('name', $roleFilter);
            });
        }

        $users = $query->paginate(15);

        $roles = Role::query()->orderBy('name')->get();

        return view('livewire.admin.user-management', [
            'users' => $users,
            'roles' => $roles,
        ]);
    }

    private function resetForm(): void
    {
        $this->resetErrorBag();
        $this->editingId = null;
        $this->name = '';
        $this->email = '';
        $this->password = '';
        $this->password_confirmation = '';
        $this->role = 'auditor';
        $this->is_active = true;
    }
}
