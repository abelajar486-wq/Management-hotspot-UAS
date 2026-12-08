<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Role;

#[Layout('layouts.app')]
#[Title('Role & Hak Akses')]
class AccessControl extends Component
{
    public ?string $flashMessage = null;

    public string $flashVariant = 'success';

    public function updateUserRole(int $userId, string $roleName): void
    {
        abort_unless(Auth::user()?->can('hotspot.access.manage'), 403);

        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $targetUser = User::query()->findOrFail($userId);

        if ($targetUser->id === Auth::id() && $roleName !== 'administrator') {
            $this->flashVariant = 'error';
            $this->flashMessage = 'Anda tidak dapat menurunkan role Administrator milik akun yang sedang aktif.';

            return;
        }

        $targetUser->syncRoles([$role->name]);

        $this->flashVariant = 'success';
        $this->flashMessage = "Role {$targetUser->name} diperbarui ke {$role->name}.";
    }

    public function render(): View
    {
        $users = User::query()->with('roles')->orderBy('id')->get();
        $roles = Role::query()->with('permissions')->orderBy('id')->get();

        return view('livewire.admin.access-control', [
            'users' => $users,
            'roles' => $roles,
        ]);
    }
}
