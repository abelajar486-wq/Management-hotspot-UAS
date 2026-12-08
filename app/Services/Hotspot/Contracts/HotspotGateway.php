<?php

namespace App\Services\Hotspot\Contracts;

use App\Models\HotspotAccount;

interface HotspotGateway
{
    /**
     * Nama driver aktif ("mock" atau "mikrotik").
     */
    public function driverName(): string;

    /**
     * Menandakan apakah data yang ditampilkan adalah state simulasi/mock UI.
     */
    public function isMock(): bool;

    /**
     * Menandakan apakah kredensial/konfigurasi gateway sudah siap digunakan.
     */
    public function isConfigured(): bool;

    /**
     * Ringkasan metrik dan status koneksi hotspot untuk dashboard administrator.
     *
     * @return array{
     *     driver: string,
     *     is_mock: bool,
     *     is_configured: bool,
     *     gateway_status: string,
     *     gateway_message: string,
     *     active_sessions_count: int,
     *     total_accounts_count: int,
     *     active_accounts_count: int,
     *     expiring_accounts_count: int,
     *     expired_accounts_count: int,
     *     disabled_accounts_count: int,
     *     rx_bytes_total: int,
     *     tx_bytes_total: int,
     *     rx_rate_bps: int,
     *     tx_rate_bps: int,
     *     synced_at: string
     * }
     */
    public function getDashboardSummary(): array;

    /**
     * Daftar sesi hotspot yang sedang aktif.
     * Hanya memuat field yang tersedia dari sistem/API tanpa mengarang model perangkat.
     *
     * @return array<int, array{
     *     session_id: string,
     *     username: string,
     *     ip_address: string,
     *     mac_address: string,
     *     profile: string,
     *     login_at: string,
     *     uptime_seconds: int,
     *     remaining_seconds: int|null,
     *     rx_bytes: int,
     *     tx_bytes: int,
     *     rx_rate_bps: int,
     *     tx_rate_bps: int,
     *     status: string,
     *     source: string
     * }>
     */
    public function getActiveSessions(): array;

    /**
     * Memutus sesi aktif pengguna hotspot (Kick User).
     *
     * @return array{success: bool, message: string}
     */
    public function kickSession(string $sessionId, ?string $username = null): array;

    /**
     * Autentikasi pengguna pada Captive Portal hotspot.
     *
     * @return array{
     *     success: bool,
     *     message: string,
     *     session: array<string, mixed>|null
     * }
     */
    public function authenticatePortalUser(
        string $username,
        string $password,
        ?string $ipAddress = null,
        ?string $macAddress = null,
    ): array;

    /**
     * Mengambil status sesi captive portal saat ini untuk pengguna hotspot.
     *
     * @return array<string, mixed>|null
     */
    public function getPortalSessionStatus(string $sessionId, string $username): ?array;

    /**
     * Memutus sesi captive portal dari sisi pengguna hotspot.
     *
     * @return array{success: bool, message: string}
     */
    public function disconnectPortalSession(string $sessionId): array;

    /**
     * Hook sinkronisasi perubahan akun hotspot ke router/API saat integrasi aktif.
     *
     * @return array{synced: bool, message: string}
     */
    public function syncAccount(HotspotAccount $account, string $action): array;
}
