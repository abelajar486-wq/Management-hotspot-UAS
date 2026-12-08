<?php

use App\Livewire\Admin\ActiveSessions;
use App\Livewire\Admin\DashboardOverview;
use App\Livewire\Admin\HotspotAccounts;
use App\Models\HotspotAccount;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    Cache::flush();

    $this->admin = User::factory()->create();
    $this->admin->assignRole('administrator');
});

test('dashboard displays mock preview banner when driver is mock', function () {
    config()->set('hotspot.driver', 'mock');

    HotspotAccount::factory()->create([
        'username' => 'bayang-uji01',
        'is_active' => true,
        'expires_at' => now()->addDays(2),
    ]);

    Livewire::actingAs($this->admin)
        ->test(DashboardOverview::class)
        ->assertSee('Mode Pratinjau UI (Mock State)')
        ->assertSee('bayang-uji01');
});

test('non-dashboard admin and auth pages render back navigation links', function () {
    $this->actingAs($this->admin)->get('/admin/sessions')->assertOk()->assertSee('Kembali ke Dashboard');
    $this->actingAs($this->admin)->get('/admin/accounts')->assertOk()->assertSee('Kembali ke Dashboard');
    $this->actingAs($this->admin)->get('/admin/access')->assertOk()->assertSee('Kembali ke Dashboard');
    $this->actingAs($this->admin)->get('/profile')->assertOk()->assertSee('Kembali ke Dashboard');

    $this->post('/logout');
    $this->get('/login')->assertOk()->assertSee('Beranda');
});

test('dashboard displays unconfigured mikrotik state without faking mock sessions', function () {
    config()->set('hotspot.driver', 'mikrotik');
    config()->set('hotspot.mikrotik.base_url', null);

    Livewire::actingAs($this->admin)
        ->test(DashboardOverview::class)
        ->assertSee('Driver MikroTik Aktif (Menunggu Integrasi API)')
        ->assertDontSee('Mode Pratinjau UI (Mock State)');
});

test('admin can search active sessions and kick user after confirmation', function () {
    config()->set('hotspot.driver', 'mock');

    HotspotAccount::factory()->create([
        'username' => 'siswa-alpha',
        'profile' => 'siswa-tkj',
        'is_active' => true,
        'expires_at' => now()->addDay(),
    ]);
    HotspotAccount::factory()->create([
        'username' => 'tamu-beta',
        'profile' => 'tamu-2jam',
        'is_active' => true,
        'expires_at' => now()->addDay(),
    ]);

    Livewire::actingAs($this->admin)
        ->test(ActiveSessions::class)
        ->assertSee('siswa-alpha')
        ->assertSee('tamu-beta')
        ->set('search', 'alpha')
        ->assertSee('siswa-alpha')
        ->assertDontSee('tamu-beta')
        ->set('search', '')
        ->call('promptKick', 'mock-sess-1', 'siswa-alpha', '10.50.10.14')
        ->assertSet('confirmingUsername', 'siswa-alpha')
        ->call('confirmKick')
        ->assertSet('confirmingSessionId', null)
        ->assertDontSee('siswa-alpha');
});

test('admin can create, edit, extend duration, toggle, and delete hotspot account', function () {
    $component = Livewire::actingAs($this->admin)
        ->test(HotspotAccounts::class)
        ->call('openCreate')
        ->set('username', 'lab-rpl99')
        ->set('password', 'rahasia99')
        ->set('profile', 'lab-rpl')
        ->call('applyDurationPreset', 120)
        ->set('comment', 'Akun uji praktikum')
        ->call('save')
        ->assertHasNoErrors();

    $account = HotspotAccount::query()->where('username', 'lab-rpl99')->firstOrFail();
    expect($account->time_limit_minutes)->toBe(120);
    expect($account->profile)->toBe('lab-rpl');
    expect($account->is_active)->toBeTrue();

    $component
        ->call('openEdit', $account->id)
        ->set('profile', 'siswa-tkj')
        ->call('save')
        ->assertHasNoErrors();

    expect($account->fresh()->profile)->toBe('siswa-tkj');

    $previousExpiry = $account->fresh()->expires_at;
    $component->call('extendExpiry', $account->id, 24);
    expect($account->fresh()->expires_at->greaterThan($previousExpiry))->toBeTrue();

    $component->call('toggleActive', $account->id);
    expect($account->fresh()->is_active)->toBeFalse();

    $component
        ->call('promptDelete', $account->id)
        ->call('confirmDelete');

    expect(HotspotAccount::query()->find($account->id))->toBeNull();
});
