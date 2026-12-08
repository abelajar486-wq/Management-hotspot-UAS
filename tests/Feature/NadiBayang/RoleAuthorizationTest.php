<?php

use App\Livewire\Admin\AccessControl;
use App\Livewire\Admin\ActiveSessions;
use App\Livewire\Admin\HotspotAccounts;
use App\Models\HotspotAccount;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('guests are redirected to login when accessing admin routes', function () {
    $this->get('/dashboard')->assertRedirect('/login');
    $this->get('/admin/sessions')->assertRedirect('/login');
    $this->get('/admin/accounts')->assertRedirect('/login');
    $this->get('/admin/access')->assertRedirect('/login');
});

test('users without a spatie role receive 403 on admin routes', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/dashboard')->assertForbidden();
    $this->actingAs($user)->get('/admin/sessions')->assertForbidden();
    $this->actingAs($user)->get('/admin/accounts')->assertForbidden();
    $this->actingAs($user)->get('/admin/access')->assertForbidden();
});

test('new registered users receive auditor role instead of administrator', function () {
    $response = $this->post('/register', [
        'name' => 'Staf Baru',
        'email' => 'stafbaru@nadibayang.test',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::query()->where('email', 'stafbaru@nadibayang.test')->firstOrFail();
    expect($user->hasRole('auditor'))->toBeTrue();
    expect($user->hasRole('administrator'))->toBeFalse();
});

test('auditor can view dashboard and tables but cannot mutate accounts or kick sessions', function () {
    $auditor = User::factory()->create();
    $auditor->assignRole('auditor');

    $account = HotspotAccount::factory()->create();

    $this->actingAs($auditor)->get('/dashboard')->assertOk();
    $this->actingAs($auditor)->get('/admin/sessions')->assertOk();
    $this->actingAs($auditor)->get('/admin/accounts')->assertOk();
    $this->actingAs($auditor)->get('/admin/access')->assertForbidden();

    Livewire::actingAs($auditor)
        ->test(HotspotAccounts::class)
        ->call('openCreate')
        ->assertForbidden();

    Livewire::actingAs($auditor)
        ->test(HotspotAccounts::class)
        ->call('promptDelete', $account->id)
        ->assertForbidden();

    Livewire::actingAs($auditor)
        ->test(ActiveSessions::class)
        ->call('promptKick', 'mock-sess-1', $account->username, '10.50.10.14')
        ->assertForbidden();
});

test('operator can manage accounts and sessions but cannot manage spatie roles', function () {
    $operator = User::factory()->create();
    $operator->assignRole('operator');

    $this->actingAs($operator)->get('/dashboard')->assertOk();
    $this->actingAs($operator)->get('/admin/sessions')->assertOk();
    $this->actingAs($operator)->get('/admin/accounts')->assertOk();
    $this->actingAs($operator)->get('/admin/access')->assertForbidden();
});

test('administrator can access role management and promote another user', function () {
    $admin = User::factory()->create();
    $admin->assignRole('administrator');

    $target = User::factory()->create();
    $target->assignRole('auditor');

    $this->actingAs($admin)->get('/admin/access')->assertOk();

    Livewire::actingAs($admin)
        ->test(AccessControl::class)
        ->call('updateUserRole', $target->id, 'operator')
        ->assertHasNoErrors();

    expect($target->fresh()->hasRole('operator'))->toBeTrue();

    Livewire::actingAs($admin)
        ->test(AccessControl::class)
        ->call('updateUserRole', $admin->id, 'auditor')
        ->assertSee('tidak dapat menurunkan role Administrator');

    expect($admin->fresh()->hasRole('administrator'))->toBeTrue();
});
