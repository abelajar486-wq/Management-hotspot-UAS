<?php

namespace App\Services\Hotspot;

use App\Models\HotspotAccount;
use App\Services\Hotspot\Contracts\HotspotGateway;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Driver simulasi/placeholder untuk pengembangan UI tanpa router MikroTik fisik.
 * Seluruh data sesi ditandai eksplisit sebagai state pratinjau (is_mock = true).
 */
class MockHotspotGateway implements HotspotGateway
{
    private const CACHE_KEY = 'nadi_bayang.mock_active_sessions';

    public function driverName(): string
    {
        return 'mock';
    }

    public function isMock(): bool
    {
        return true;
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function getDashboardSummary(): array
    {
        $sessions = $this->getActiveSessions();
        $accounts = HotspotAccount::query()->get();

        $activeAccounts = 0;
        $expiringAccounts = 0;
        $expiredAccounts = 0;
        $disabledAccounts = 0;

        foreach ($accounts as $account) {
            match ($account->statusKey()) {
                'disabled' => $disabledAccounts++,
                'expired' => $expiredAccounts++,
                'expiring' => $expiringAccounts++,
                default => $activeAccounts++,
            };
        }

        $rxBytesTotal = array_sum(array_column($sessions, 'rx_bytes'));
        $txBytesTotal = array_sum(array_column($sessions, 'tx_bytes'));
        $rxRateBps = array_sum(array_column($sessions, 'rx_rate_bps'));
        $txRateBps = array_sum(array_column($sessions, 'tx_rate_bps'));

        return [
            'driver' => $this->driverName(),
            'is_mock' => true,
            'is_configured' => true,
            'gateway_status' => 'preview',
            'gateway_message' => 'Mode Pratinjau UI (Mock State) — belum terhubung ke router MikroTik asli.',
            'active_sessions_count' => count($sessions),
            'total_accounts_count' => $accounts->count(),
            'active_accounts_count' => $activeAccounts,
            'expiring_accounts_count' => $expiringAccounts,
            'expired_accounts_count' => $expiredAccounts,
            'disabled_accounts_count' => $disabledAccounts,
            'rx_bytes_total' => $rxBytesTotal,
            'tx_bytes_total' => $txBytesTotal,
            'rx_rate_bps' => $rxRateBps,
            'tx_rate_bps' => $txRateBps,
            'synced_at' => now()->toIso8601String(),
        ];
    }

    public function getActiveSessions(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addHours(6), function (): array {
            return $this->seedDefaultMockSessions();
        });
    }

    public function kickSession(string $sessionId, ?string $username = null): array
    {
        $sessions = $this->getActiveSessions();
        $found = false;

        $remaining = array_values(array_filter($sessions, function (array $session) use ($sessionId, $username, &$found): bool {
            $matches = $session['session_id'] === $sessionId
                || ($username !== null && $session['username'] === $username && $sessionId === '');

            if ($matches) {
                $found = true;

                return false;
            }

            return true;
        }));

        if (! $found) {
            return [
                'success' => false,
                'message' => 'Sesi tidak ditemukan atau sudah terputus sebelumnya.',
            ];
        }

        Cache::put(self::CACHE_KEY, $remaining, now()->addHours(6));

        return [
            'success' => true,
            'message' => 'Sesi simulasi berhasil diputus (mode pratinjau).',
        ];
    }

    public function authenticatePortalUser(
        string $username,
        string $password,
        ?string $ipAddress = null,
        ?string $macAddress = null,
    ): array {
        $account = HotspotAccount::query()->where('username', trim($username))->first();

        if ($account === null || ! hash_equals((string) $account->password, $password)) {
            return [
                'success' => false,
                'message' => 'Username atau kata sandi hotspot tidak cocok.',
                'session' => null,
            ];
        }

        if (! $account->is_active) {
            return [
                'success' => false,
                'message' => 'Akun hotspot sedang dinonaktifkan oleh administrator.',
                'session' => null,
            ];
        }

        if ($account->isExpired()) {
            return [
                'success' => false,
                'message' => 'Masa akses akun hotspot Anda sudah kedaluwarsa atau batas durasi telah habis.',
                'session' => null,
            ];
        }

        $sessions = $this->getActiveSessions();
        $sessionId = 'mock-'.Str::lower(Str::random(10));

        // Hapus sesi simulasi lama untuk username yang sama agar tetap konsisten.
        $sessions = array_values(array_filter(
            $sessions,
            fn (array $item): bool => $item['username'] !== $account->username
        ));

        $newSession = [
            'session_id' => $sessionId,
            'username' => $account->username,
            'ip_address' => $ipAddress ?: '10.50.10.'.random_int(20, 220),
            'mac_address' => $macAddress ?: '02:NB:'.strtoupper(Str::random(2)).':'.strtoupper(Str::random(2)).':'.strtoupper(Str::random(2)).':'.strtoupper(Str::random(2)),
            'profile' => $account->profile,
            'login_at' => now()->toIso8601String(),
            'uptime_seconds' => max(12, (int) $account->used_uptime_seconds),
            'remaining_seconds' => $account->remainingUptimeSeconds(),
            'expires_at' => $account->expires_at?->toIso8601String(),
            'rx_bytes' => 1_840_000,
            'tx_bytes' => 420_000,
            'rx_rate_bps' => 145_000,
            'tx_rate_bps' => 38_000,
            'status' => 'online',
            'source' => 'mock',
        ];

        array_unshift($sessions, $newSession);
        Cache::put(self::CACHE_KEY, $sessions, now()->addHours(6));

        return [
            'success' => true,
            'message' => 'Autentikasi simulasi berhasil. Sesi captive portal aktif.',
            'session' => $newSession,
        ];
    }

    public function getPortalSessionStatus(string $sessionId, string $username): ?array
    {
        $sessions = $this->getActiveSessions();

        foreach ($sessions as $session) {
            if ($session['session_id'] === $sessionId && $session['username'] === $username) {
                $account = HotspotAccount::query()->where('username', $username)->first();

                if ($account === null || ! $account->is_active || $account->isExpired()) {
                    $this->kickSession($sessionId);

                    return null;
                }

                $session['profile'] = $account->profile;
                $session['remaining_seconds'] = $account->remainingUptimeSeconds();
                $session['expires_at'] = $account->expires_at?->toIso8601String();

                return $session;
            }
        }

        return null;
    }

    public function disconnectPortalSession(string $sessionId): array
    {
        return $this->kickSession($sessionId);
    }

    public function syncAccount(HotspotAccount $account, string $action): array
    {
        // Jika akun dinonaktifkan atau dihapus, putuskan juga sesi mock terkait.
        if (in_array($action, ['deleted', 'disabled'], true)) {
            $sessions = array_values(array_filter(
                $this->getActiveSessions(),
                fn (array $session): bool => $session['username'] !== $account->username
            ));
            Cache::put(self::CACHE_KEY, $sessions, now()->addHours(6));
        }

        return [
            'synced' => true,
            'message' => "Perubahan akun ({$action}) disimpan di database lokal (mode pratinjau).",
        ];
    }

    public function resetMockSessions(): array
    {
        $fresh = $this->seedDefaultMockSessions();
        Cache::put(self::CACHE_KEY, $fresh, now()->addHours(6));

        return $fresh;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function seedDefaultMockSessions(): array
    {
        $activeAccounts = HotspotAccount::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->filter(fn (HotspotAccount $account): bool => ! $account->isExpired())
            ->values();

        if ($activeAccounts->isEmpty()) {
            return [
                [
                    'session_id' => 'mock-demo-01',
                    'username' => 'tamu-pratinjau',
                    'ip_address' => '10.50.10.24',
                    'mac_address' => '02:1A:2B:3C:4D:01',
                    'profile' => 'default',
                    'login_at' => now()->subMinutes(18)->toIso8601String(),
                    'uptime_seconds' => 1080,
                    'remaining_seconds' => 6120,
                    'expires_at' => now()->addHours(6)->toIso8601String(),
                    'rx_bytes' => 48_520_000,
                    'tx_bytes' => 9_140_000,
                    'rx_rate_bps' => 420_000,
                    'tx_rate_bps' => 96_000,
                    'status' => 'online',
                    'source' => 'mock',
                ],
            ];
        }

        $presets = [
            ['ip' => '10.50.10.14', 'mac' => '02:7E:9A:11:44:01', 'rx' => 142_800_000, 'tx' => 24_600_000, 'rx_rate' => 780_000, 'tx_rate' => 165_000, 'status' => 'online'],
            ['ip' => '10.50.10.27', 'mac' => '02:7E:9A:11:44:08', 'rx' => 89_310_000, 'tx' => 15_920_000, 'rx_rate' => 310_000, 'tx_rate' => 74_000, 'status' => 'online'],
            ['ip' => '10.50.10.33', 'mac' => '02:7E:9A:11:44:19', 'rx' => 36_440_000, 'tx' => 6_110_000, 'rx_rate' => 42_000, 'tx_rate' => 12_500, 'status' => 'idle'],
            ['ip' => '10.50.10.45', 'mac' => '02:7E:9A:11:44:2C', 'rx' => 214_900_000, 'tx' => 39_400_000, 'rx_rate' => 940_000, 'tx_rate' => 210_000, 'status' => 'online'],
        ];

        return $activeAccounts->take(4)->map(function (HotspotAccount $account, int $index) use ($presets): array {
            $preset = $presets[$index % count($presets)];
            $uptime = max(180, (int) $account->used_uptime_seconds);

            return [
                'session_id' => 'mock-sess-'.($index + 1),
                'username' => $account->username,
                'ip_address' => $preset['ip'],
                'mac_address' => $preset['mac'],
                'profile' => $account->profile,
                'login_at' => now()->subSeconds(min($uptime, 7200))->toIso8601String(),
                'uptime_seconds' => $uptime,
                'remaining_seconds' => $account->remainingUptimeSeconds(),
                'expires_at' => $account->expires_at?->toIso8601String(),
                'rx_bytes' => $preset['rx'],
                'tx_bytes' => $preset['tx'],
                'rx_rate_bps' => $preset['rx_rate'],
                'tx_rate_bps' => $preset['tx_rate'],
                'status' => $preset['status'],
                'source' => 'mock',
            ];
        })->all();
    }
}
