<?php

namespace App\Services\Hotspot;

use App\Models\HotspotAccount;
use App\Services\Hotspot\Contracts\HotspotGateway;

/**
 * Placeholder driver untuk integrasi API MikroTik RouterOS.
 *
 * [BAGIAN INTEGRASI API — AKAN DIISI SENDIRI]
 * Implementasikan HTTP/RouterOS client di kelas ini dengan membaca konfigurasi
 * dari config('hotspot.mikrotik') (environment server, tanpa hardcode kredensial).
 */
class MikrotikHotspotGateway implements HotspotGateway
{
    public function driverName(): string
    {
        return 'mikrotik';
    }

    public function isMock(): bool
    {
        return false;
    }

    public function isConfigured(): bool
    {
        return filled(config('hotspot.mikrotik.base_url'))
            && filled(config('hotspot.mikrotik.username'))
            && filled(config('hotspot.mikrotik.password'));
    }

    public function getDashboardSummary(): array
    {
        $accounts = HotspotAccount::query()->get();
        $activeAccounts = $accounts->filter(fn (HotspotAccount $a): bool => $a->statusKey() === 'active')->count();
        $expiringAccounts = $accounts->filter(fn (HotspotAccount $a): bool => $a->statusKey() === 'expiring')->count();
        $expiredAccounts = $accounts->filter(fn (HotspotAccount $a): bool => $a->statusKey() === 'expired')->count();
        $disabledAccounts = $accounts->filter(fn (HotspotAccount $a): bool => $a->statusKey() === 'disabled')->count();

        // TODO: Integrasi MikroTik API — ambil /ip/hotspot/active & trafik interface dari router.
        return [
            'driver' => $this->driverName(),
            'is_mock' => false,
            'is_configured' => $this->isConfigured(),
            'gateway_status' => $this->isConfigured() ? 'pending_api' : 'unconfigured',
            'gateway_message' => $this->isConfigured()
                ? 'Kredensial server terdeteksi, menunggu implementasi pemanggilan API MikroTik di MikrotikHotspotGateway.'
                : 'Driver MikroTik aktif namun HOTSPOT_BASE_URL / kredensial belum diisi pada environment server.',
            'active_sessions_count' => 0,
            'total_accounts_count' => $accounts->count(),
            'active_accounts_count' => $activeAccounts,
            'expiring_accounts_count' => $expiringAccounts,
            'expired_accounts_count' => $expiredAccounts,
            'disabled_accounts_count' => $disabledAccounts,
            'rx_bytes_total' => 0,
            'tx_bytes_total' => 0,
            'rx_rate_bps' => 0,
            'tx_rate_bps' => 0,
            'synced_at' => now()->toIso8601String(),
        ];
    }

    public function getActiveSessions(): array
    {
        // TODO: Integrasi MikroTik API — query endpoint active hotspot sessions & map ke struktur standar.
        return [];
    }

    public function kickSession(string $sessionId, ?string $username = null): array
    {
        // TODO: Integrasi MikroTik API — panggil endpoint remove /ip/hotspot/active berdasarkan sessionId.
        return [
            'success' => false,
            'message' => 'Integrasi API MikroTik belum dihubungkan pada MikrotikHotspotGateway::kickSession().',
        ];
    }

    public function authenticatePortalUser(
        string $username,
        string $password,
        ?string $ipAddress = null,
        ?string $macAddress = null,
    ): array {
        // TODO: Integrasi MikroTik API / Captive Portal login handler (atau link-login-only MikroTik).
        return [
            'success' => false,
            'message' => 'Driver MikroTik aktif, namun modul integrasi API Captive Portal belum dihubungkan.',
            'session' => null,
        ];
    }

    public function getPortalSessionStatus(string $sessionId, string $username): ?array
    {
        // TODO: Integrasi MikroTik API — ambil status sesi aktif pengguna tertentu.
        return null;
    }

    public function disconnectPortalSession(string $sessionId): array
    {
        return $this->kickSession($sessionId);
    }

    public function syncAccount(HotspotAccount $account, string $action): array
    {
        // TODO: Integrasi MikroTik API — sinkronisasi /ip/hotspot/user (add/set/remove/disable).
        return [
            'synced' => false,
            'message' => "Akun disimpan secara lokal; sinkronisasi MikroTik ({$action}) menunggu integrasi API.",
        ];
    }
}
