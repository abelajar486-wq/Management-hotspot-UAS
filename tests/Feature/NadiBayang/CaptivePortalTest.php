<?php

use App\Livewire\Admin\ActiveSessions;
use App\Livewire\Portal\CaptiveLogin;
use App\Livewire\Portal\HotspotStatus;
use App\Models\HotspotAccount;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

beforeEach(function () {
    config()->set('hotspot.driver', 'mock');
    Cache::flush();
});

test('captive portal login screen renders separately from admin auth', function () {
    $this->get('/portal')
        ->assertOk()
        ->assertSee('Login Hotspot')
        ->assertSee('Hubungkan ke Hotspot')
        ->assertSee('Kembali ke Dashboard');

    $this->assertGuest();
});

test('captive portal rejects invalid, disabled, and expired hotspot accounts', function () {
    HotspotAccount::factory()->create([
        'username' => 'aktif-01',
        'password' => 'pass1234',
        'is_active' => true,
        'expires_at' => now()->addDay(),
    ]);

    HotspotAccount::factory()->disabled()->create([
        'username' => 'nonaktif-01',
        'password' => 'pass1234',
    ]);

    HotspotAccount::factory()->expired()->create([
        'username' => 'kadaluarsa-01',
        'password' => 'pass1234',
    ]);

    Livewire::test(CaptiveLogin::class)
        ->set('username', 'aktif-01')
        ->set('password', 'salah')
        ->call('authenticate')
        ->assertSee('tidak cocok');

    Livewire::test(CaptiveLogin::class)
        ->set('username', 'nonaktif-01')
        ->set('password', 'pass1234')
        ->call('authenticate')
        ->assertSee('sedang dinonaktifkan');

    Livewire::test(CaptiveLogin::class)
        ->set('username', 'kadaluarsa-01')
        ->set('password', 'pass1234')
        ->call('authenticate')
        ->assertSee('sudah kedaluwarsa');
});

test('active hotspot user can authenticate via captive portal, view status, and disconnect', function () {
    HotspotAccount::factory()->create([
        'username' => 'bayang-portal',
        'password' => 'portal99',
        'profile' => 'lab-rpl',
        'time_limit_minutes' => 240,
        'used_uptime_seconds' => 600,
        'is_active' => true,
        'expires_at' => now()->addDays(2),
    ]);

    Livewire::test(CaptiveLogin::class)
        ->set('username', 'bayang-portal')
        ->set('password', 'portal99')
        ->call('authenticate')
        ->assertRedirect(route('portal.status'));

    // Autentikasi captive portal tidak login ke guard admin Breeze
    $this->assertGuest();

    $portalSession = session('nadi_portal_session');
    expect($portalSession)->toBeArray();
    expect($portalSession['username'])->toBe('bayang-portal');

    $this->get('/portal/status')
        ->assertOk()
        ->assertSee('bayang-portal')
        ->assertSee('lab-rpl')
        ->assertSee('Terhubung')
        ->assertSee('Kembali ke Dashboard');

    Livewire::test(HotspotStatus::class)
        ->call('disconnect')
        ->assertRedirect(route('portal.login'));

    expect(session('nadi_portal_session'))->toBeNull();
});

test('kicked hotspot session redirects user back to captive portal login', function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $admin = User::factory()->create();
    $admin->assignRole('administrator');

    HotspotAccount::factory()->create([
        'username' => 'bayang-kickme',
        'password' => 'kick1234',
        'is_active' => true,
        'expires_at' => now()->addDay(),
    ]);

    Livewire::test(CaptiveLogin::class)
        ->set('username', 'bayang-kickme')
        ->set('password', 'kick1234')
        ->call('authenticate')
        ->assertRedirect(route('portal.status'));

    $portalSession = session('nadi_portal_session');

    Livewire::actingAs($admin)
        ->test(ActiveSessions::class)
        ->call('promptKick', $portalSession['session_id'], 'bayang-kickme', '10.50.10.20')
        ->call('confirmKick');

    Livewire::withCookies([])
        ->test(HotspotStatus::class)
        ->assertRedirect(route('portal.login'));
});
