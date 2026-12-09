<?php

namespace App\Services\Hotspot;

use App\Models\HotspotAccount;
use App\Services\Hotspot\Contracts\HotspotGateway;
use Illuminate\Support\Facades\Log;

class MikrotikHotspotGateway implements HotspotGateway
{
    private array $config;
    private $socket = null;
    private bool $connected = false;
    private ?string $lastError = null;
    private int $tagCounter = 0;

    public function __construct()
    {
        $this->config = config('hotspot.mikrotik');
    }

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
        return filled($this->config['base_url'] ?? null)
            && filled($this->config['username'] ?? null)
            && filled($this->config['password'] ?? null);
    }

    public function getDashboardSummary(): array
    {
        if (!$this->isConfigured()) {
            return [
                'driver' => $this->driverName(),
                'is_mock' => false,
                'is_configured' => false,
                'gateway_status' => 'unconfigured',
                'gateway_message' => 'Driver MikroTik aktif namun HOTSPOT_BASE_URL / kredensial belum diisi pada environment server.',
                'active_sessions_count' => 0,
                'total_accounts_count' => HotspotAccount::query()->count(),
                'active_accounts_count' => 0,
                'expiring_accounts_count' => 0,
                'expired_accounts_count' => 0,
                'disabled_accounts_count' => 0,
                'rx_bytes_total' => 0,
                'tx_bytes_total' => 0,
                'rx_rate_bps' => 0,
                'tx_rate_bps' => 0,
                'synced_at' => now()->toIso8601String(),
            ];
        }

        if (!$this->connect()) {
            $message = $this->lastError ?: 'Gagal terhubung ke router MikroTik.';
            Log::warning("MikroTik gateway connection failed: {$message}");

            return [
                'driver' => $this->driverName(),
                'is_mock' => false,
                'is_configured' => true,
                'gateway_status' => 'error',
                'gateway_message' => $message,
                'active_sessions_count' => 0,
                'total_accounts_count' => HotspotAccount::query()->count(),
                'active_accounts_count' => 0,
                'expiring_accounts_count' => 0,
                'expired_accounts_count' => 0,
                'disabled_accounts_count' => 0,
                'rx_bytes_total' => 0,
                'tx_bytes_total' => 0,
                'rx_rate_bps' => 0,
                'tx_rate_bps' => 0,
                'synced_at' => now()->toIso8601String(),
            ];
        }

        $sessions = $this->getActiveSessions();

        $accounts = HotspotAccount::query()->get();
        $activeAccounts = $accounts->filter(fn (HotspotAccount $a): bool => $a->statusKey() === 'active')->count();
        $expiringAccounts = $accounts->filter(fn (HotspotAccount $a): bool => $a->statusKey() === 'expiring')->count();
        $expiredAccounts = $accounts->filter(fn (HotspotAccount $a): bool => $a->statusKey() === 'expired')->count();
        $disabledAccounts = $accounts->filter(fn (HotspotAccount $a): bool => $a->statusKey() === 'disabled')->count();

        $rxBytesTotal = array_sum(array_column($sessions, 'rx_bytes'));
        $txBytesTotal = array_sum(array_column($sessions, 'tx_bytes'));
        $rxRateBps = array_sum(array_column($sessions, 'rx_rate_bps'));
        $txRateBps = array_sum(array_column($sessions, 'tx_rate_bps'));

        $this->disconnect();

        return [
            'driver' => $this->driverName(),
            'is_mock' => false,
            'is_configured' => true,
            'gateway_status' => 'connected',
            'gateway_message' => 'Terhubung ke router MikroTik.',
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
        if (!$this->connect()) {
            return [];
        }

        $result = $this->sendCommand('/ip/hotspot/active/print');

        $this->disconnect();

        if ($result === false || !isset($result['data'])) {
            return [];
        }

        $sessions = [];
        foreach ($result['data'] as $record) {
            $sessions[] = [
                'session_id' => $record['.id'] ?? $record['id'] ?? '',
                'username' => $record['user'] ?? '',
                'ip_address' => $record['address'] ?? '',
                'mac_address' => $record['mac-address'] ?? '',
                'profile' => $record['profile'] ?? '',
                'login_at' => isset($record['login-time']) ? $this->parseRouterOSDateTime($record['login-time']) : now()->toIso8601String(),
                'uptime_seconds' => $this->parseUptime($record['uptime'] ?? '0s'),
                'remaining_seconds' => $record['bytes-in'] !== null && isset($record['bytes-out']) ? null : $this->parseRemaining($record['uptime'] ?? '0s', $record['time-left'] ?? ''),
                'rx_bytes' => $this->parseBytes($record['bytes-in'] ?? '0'),
                'tx_bytes' => $this->parseBytes($record['bytes-out'] ?? '0'),
                'rx_rate_bps' => $this->parseRate($record['rate-in'] ?? '0bps'),
                'tx_rate_bps' => $this->parseRate($record['rate-out'] ?? '0bps'),
                'status' => 'online',
                'source' => 'mikrotik',
            ];
        }

        return $sessions;
    }

    public function kickSession(string $sessionId, ?string $username = null): array
    {
        if (!$this->connect()) {
            return [
                'success' => false,
                'message' => $this->lastError ?: 'Gagal terhubung ke router MikroTik.',
            ];
        }

        $params = [];
        if ($sessionId !== '') {
            $params['.id'] = $sessionId;
        } elseif ($username !== null) {
            $params['?user'] = $username;
        } else {
            $this->disconnect();
            return [
                'success' => false,
                'message' => 'Session ID atau username diperlukan untuk memutus sesi.',
            ];
        }

        $result = $this->sendCommand('/ip/hotspot/active/remove', $params);

        $this->disconnect();

        if ($result === false) {
            return [
                'success' => false,
                'message' => $this->lastError ?: 'Gagal memutus sesi pada router.',
            ];
        }

        return [
            'success' => true,
            'message' => 'Sesi berhasil diputus dari router MikroTik.',
        ];
    }

    public function authenticatePortalUser(
        string $username,
        string $password,
        ?string $ipAddress = null,
        ?string $macAddress = null,
    ): array {
        $account = HotspotAccount::query()->where('username', trim($username))->first();

        if ($account === null) {
            return [
                'success' => false,
                'message' => 'Username atau kata sandi hotspot tidak cocok.',
                'session' => null,
            ];
        }

        if (! hash_equals((string) $account->password, $password)) {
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

        if (!$this->connect()) {
            return [
                'success' => false,
                'message' => $this->lastError ?: 'Gagal terhubung ke router MikroTik untuk verifikasi sesi.',
                'session' => null,
            ];
        }

        $this->disconnect();

        $sessionId = 'mt-'.strtolower(\Illuminate\Support\Str::random(10));

        return [
            'success' => true,
            'message' => 'Autentikasi berhasil. Sesi captive portal aktif.',
            'session' => [
                'session_id' => $sessionId,
                'username' => $account->username,
                'ip_address' => $ipAddress ?? null,
                'mac_address' => $macAddress ?? null,
                'profile' => $account->profile,
                'login_at' => now()->toIso8601String(),
                'uptime_seconds' => max(12, (int) $account->used_uptime_seconds),
                'remaining_seconds' => $account->remainingUptimeSeconds(),
                'expires_at' => $account->expires_at?->toIso8601String(),
                'rx_bytes' => 0,
                'tx_bytes' => 0,
                'rx_rate_bps' => 0,
                'tx_rate_bps' => 0,
                'status' => 'online',
                'source' => 'mikrotik',
            ],
        ];
    }

    public function getPortalSessionStatus(string $sessionId, string $username): ?array
    {
        if (!$this->connect()) {
            return null;
        }

        $result = $this->sendCommand('/ip/hotspot/active/print', ['?user' => $username]);

        $this->disconnect();

        if ($result === false || !isset($result['data'])) {
            return null;
        }

        foreach ($result['data'] as $record) {
            if (($record['.id'] ?? '') === $sessionId || ($record['user'] ?? '') === $username) {
                $account = HotspotAccount::query()->where('username', $username)->first();

                if ($account === null || !$account->is_active || $account->isExpired()) {
                    $this->kickSession($sessionId);
                    return null;
                }

                return [
                    'session_id' => $record['.id'] ?? $sessionId,
                    'username' => $record['user'] ?? $username,
                    'ip_address' => $record['address'] ?? '',
                    'mac_address' => $record['mac-address'] ?? '',
                    'profile' => $record['profile'] ?? $account->profile,
                    'login_at' => isset($record['login-time']) ? $this->parseRouterOSDateTime($record['login-time']) : now()->toIso8601String(),
                    'uptime_seconds' => $this->parseUptime($record['uptime'] ?? '0s'),
                    'remaining_seconds' => $account->remainingUptimeSeconds(),
                    'expires_at' => $account->expires_at?->toIso8601String(),
                    'rx_bytes' => $this->parseBytes($record['bytes-in'] ?? '0'),
                    'tx_bytes' => $this->parseBytes($record['bytes-out'] ?? '0'),
                    'rx_rate_bps' => $this->parseRate($record['rate-in'] ?? '0bps'),
                    'tx_rate_bps' => $this->parseRate($record['rate-out'] ?? '0bps'),
                    'status' => 'online',
                    'source' => 'mikrotik',
                ];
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
        if (!$this->isConfigured()) {
            return [
                'synced' => false,
                'message' => 'Driver MikroTik belum dikonfigurasi pada environment server.',
            ];
        }

        if (!$this->connect()) {
            return [
                'synced' => false,
                'message' => $this->lastError ?: 'Gagal terhubung ke router MikroTik.',
            ];
        }

        $profile = $account->profile;
        if (!in_array($profile, $this->config['profiles'] ?? ['default'], true)) {
            $profile = $this->config['hotspot_profile_default'] ?? 'default';
        }

        $result = match ($action) {
            'created', 'updated' => $this->syncAccountUpsert($account, $profile),
            'disabled' => $this->sendCommand('/ip/hotspot/user/disable', ['?name' => $account->username]),
            'deleted' => $this->sendCommand('/ip/hotspot/user/remove', ['?name' => $account->username]),
            default => false,
        };

        $this->disconnect();

        if ($result === false) {
            return [
                'synced' => false,
                'message' => $this->lastError ?: "Gagal sinkronisasi akun ({$action}) ke router MikroTik.",
            ];
        }

        return [
            'synced' => true,
            'message' => "Akun {$account->username} berhasil disinkronkan ke router MikroTik ({$action}).",
        ];
    }

    private function connect(): bool
    {
        if ($this->connected && $this->socket !== null) {
            return true;
        }

        $url = $this->config['base_url'] ?? '';
        $host = parse_url($url, PHP_URL_HOST) ?: '127.0.0.1';
        $port = $this->config['port'] ?? 8728;
        $timeout = $this->config['timeout'] ?? 10;

        $this->socket = @stream_socket_client(
            "tcp://{$host}:{$port}",
            $errno,
            $errstr,
            $timeout,
            STREAM_CLIENT_CONNECT
        );

        if (!$this->socket) {
            $this->lastError = $errstr ?: "Tidak dapat terhubung ke {$host}:{$port}";
            $this->connected = false;
            return false;
        }

        stream_set_timeout($this->socket, $timeout);
        stream_set_blocking($this->socket, true);

        $loginResult = $this->sendRawSentence('/login', [
            '=name' => $this->config['username'] ?? '',
            '=password' => $this->config['password'] ?? '',
        ]);

        if ($loginResult === false || !isset($loginResult['type']) || $loginResult['type'] !== '!done') {
            $this->lastError = $loginResult !== false && isset($loginResult['message'])
                ? $loginResult['message']
                : 'Autentikasi ke router gagal. Periksa username dan password.';
            @fclose($this->socket);
            $this->socket = null;
            $this->connected = false;
            return false;
        }

        $this->connected = true;
        return true;
    }

    private function disconnect(): void
    {
        if ($this->socket !== null) {
            @fclose($this->socket);
            $this->socket = null;
        }
        $this->connected = false;
    }

    private function sendCommand(string $path, array $params = []): bool|array
    {
        $result = $this->sendRawSentence($path, $params);

        if ($result === false) {
            return false;
        }

        if ($result['type'] === '!trap') {
            $this->lastError = $result['message'] ?? 'RouterOS API error';
            return false;
        }

        if ($result['type'] === '!fatal') {
            $this->lastError = $result['message'] ?? 'RouterOS fatal error';
            return false;
        }

        return $result;
    }

    private function sendRawSentence(string $commandPath, array $params = []): bool|array
    {
        if ($this->socket === null) {
            return false;
        }

        $tag = $this->nextTag();

        $words = [];
        $words[] = $this->encodeWord($commandPath);
        $words[] = $this->encodeWord(".tag={$tag}");

        foreach ($params as $key => $value) {
            $prefix = str_starts_with($key, '?') ? '?' : '=';
            $words[] = $this->encodeWord("{$prefix}{$key}={$value}");
        }

        $words[] = $this->encodeWord('');

        $sentence = implode('', $words);

        if (@fwrite($this->socket, $sentence) === false) {
            $this->lastError = 'Gagal mengirim perintah ke router.';
            return false;
        }

        return $this->readResponse($tag);
    }

    private function nextTag(): string
    {
        return 'mt-'.(++$this->tagCounter);
    }

    private function encodeWord(string $word): string
    {
        $length = strlen($word);

        if ($length <= 0x7F) {
            return chr($length).$word;
        }

        if ($length <= 0x3FFF) {
            return chr(0x80 | ($length >> 8)).chr($length & 0xFF).$word;
        }

        if ($length <= 0x1FFFFF) {
            return chr(0xC0 | ($length >> 16)).chr(0x80 | (($length >> 8) & 0xFF)).chr($length & 0xFF).$word;
        }

        if ($length <= 0xFFFFFFF) {
            return chr(0xE0 | ($length >> 24)).chr(0x80 | (($length >> 16) & 0xFF)).chr(0x80 | (($length >> 8) & 0xFF)).chr($length & 0xFF).$word;
        }

        return chr(0xF0).chr(($length >> 28) & 0xFF).chr(($length >> 24) & 0xFF).chr(($length >> 16) & 0xFF).chr(($length >> 8) & 0xFF).chr($length & 0xFF).$word;
    }

    private function readResponse(string $expectedTag): bool|array
    {
        $data = [];
        $currentType = null;
        $currentMessage = null;

        while (true) {
            $word = $this->readWord();

            if ($word === false) {
                $this->lastError = 'Koneksi ke router terputus saat membaca respons.';
                return false;
            }

            if ($word === '') {
                break;
            }

            if (str_starts_with($word, '!')) {
                $currentType = $word;
            } elseif (str_starts_with($word, '=')) {
                $parts = explode('=', $word, 2);
                $key = $parts[1] ?? '';
                $value = $parts[2] ?? '';

                if ($key === 'ret') {
                    $data['ret'] = $value;
                } elseif ($key === 'message') {
                    $currentMessage = $value;
                } else {
                    $data['data'][$key][] = $value;
                }
            } elseif (str_starts_with($word, '.tag=')) {
                $tag = substr($word, 5);
                if ($tag !== $expectedTag) {
                    continue;
                }
            }
        }

        if ($currentType === '!done') {
            $records = [];
            if (isset($data['data'])) {
                $keys = array_keys($data['data']);
                $count = count($data['data'][$keys[0] ?? '']);

                for ($i = 0; $i < $count; $i++) {
                    $record = [];
                    foreach ($keys as $key) {
                        $record[$key] = $data['data'][$key][$i] ?? null;
                    }
                    $records[] = $record;
                }
            }

            return [
                'type' => $currentType,
                'message' => $currentMessage,
                'data' => $records,
            ];
        }

        return [
            'type' => $currentType,
            'message' => $currentMessage,
            'data' => [],
        ];
    }

    private function readWord(): string|false
    {
        if ($this->socket === null || feof($this->socket)) {
            return false;
        }

        $firstByte = @fread($this->socket, 1);

        if ($firstByte === false || $firstByte === '') {
            return false;
        }

        $ord = ord($firstByte);

        if (($ord & 0x80) === 0x00) {
            $length = $ord;
        } elseif (($ord & 0xC0) === 0x80) {
            $secondByte = @fread($this->socket, 1);
            if ($secondByte === false || $secondByte === '') {
                return false;
            }
            $length = (($ord & 0x3F) << 8) | ord($secondByte);
        } elseif (($ord & 0xE0) === 0xC0) {
            $bytes = @fread($this->socket, 2);
            if ($bytes === false || strlen($bytes) < 2) {
                return false;
            }
            $length = (($ord & 0x1F) << 16) | (ord($bytes[0]) << 8) | ord($bytes[1]);
        } elseif (($ord & 0xF0) === 0xE0) {
            $bytes = @fread($this->socket, 3);
            if ($bytes === false || strlen($bytes) < 3) {
                return false;
            }
            $length = (($ord & 0x0F) << 24) | (ord($bytes[0]) << 16) | (ord($bytes[1]) << 8) | ord($bytes[2]);
        } else {
            $this->lastError = 'Format kata RouterOS API tidak valid.';
            return false;
        }

        if ($length === 0) {
            return '';
        }

        $data = @fread($this->socket, $length);

        if ($data === false || strlen($data) < $length) {
            return false;
        }

        return $data;
    }

    private function parseRouterOSDateTime(string $value): string
    {
        try {
            return \Carbon\Carbon::parse($value)->toIso8601String();
        } catch (\Exception $e) {
            return now()->toIso8601String();
        }
    }

    private function parseUptime(string $value): int
    {
        $totalSeconds = 0;

        if (preg_match_all('/(\d+)(w|d|h|m|s)/', $value, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $amount = (int) $match[1];
                $unit = $match[2];

                match ($unit) {
                    'w' => $totalSeconds += $amount * 7 * 24 * 3600,
                    'd' => $totalSeconds += $amount * 24 * 3600,
                    'h' => $totalSeconds += $amount * 3600,
                    'm' => $totalSeconds += $amount * 60,
                    's' => $totalSeconds += $amount,
                };
            }
        }

        return $totalSeconds;
    }

    private function parseRemaining(string $uptime, string $timeLeft): ?int
    {
        if ($timeLeft === '' || $timeLeft === '0s') {
            return null;
        }

        return $this->parseUptime($timeLeft);
    }

    private function parseBytes(string $value): int
    {
        if ($value === '' || $value === '0') {
            return 0;
        }

        $value = strtolower(trim($value));
        $multiplier = 1;

        if (preg_match('/^([\d.]+)(b|k|m|g|t)(?:byte|bps)?$/i', $value, $m)) {
            $amount = (float) $m[1];
            $unit = strtolower($m[2]);

            match ($unit) {
                'k' => $multiplier = 1024,
                'm' => $multiplier = 1024 * 1024,
                'g' => $multiplier = 1024 * 1024 * 1024,
                't' => $multiplier = 1024 * 1024 * 1024 * 1024,
            };

            return (int) ($amount * $multiplier);
        }

        return (int) filter_var($value, FILTER_SANITIZE_NUMBER_INT);
    }

    private function parseRate(string $value): int
    {
        return $this->parseBytes($value);
    }
}
