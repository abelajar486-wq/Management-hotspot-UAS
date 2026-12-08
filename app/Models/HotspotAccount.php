<?php

namespace App\Models;

use Database\Factories\HotspotAccountFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotspotAccount extends Model
{
    /** @use HasFactory<HotspotAccountFactory> */
    use HasFactory;

    protected $fillable = [
        'username',
        'password',
        'profile',
        'time_limit_minutes',
        'data_limit_mb',
        'expires_at',
        'is_active',
        'used_uptime_seconds',
        'comment',
        'created_by',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
            'time_limit_minutes' => 'integer',
            'data_limit_mb' => 'integer',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
            'used_uptime_seconds' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $subQuery) use ($term): void {
            $subQuery
                ->where('username', 'like', "%{$term}%")
                ->orWhere('profile', 'like', "%{$term}%")
                ->orWhere('comment', 'like', "%{$term}%");
        });
    }

    public function isExpired(): bool
    {
        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return true;
        }

        if ($this->time_limit_minutes !== null && $this->time_limit_minutes > 0) {
            return $this->used_uptime_seconds >= ($this->time_limit_minutes * 60);
        }

        return false;
    }

    public function remainingUptimeSeconds(): ?int
    {
        if ($this->time_limit_minutes === null || $this->time_limit_minutes <= 0) {
            return null;
        }

        return max(0, ($this->time_limit_minutes * 60) - $this->used_uptime_seconds);
    }

    public function statusKey(): string
    {
        if (! $this->is_active) {
            return 'disabled';
        }

        if ($this->isExpired()) {
            return 'expired';
        }

        $remainingUptime = $this->remainingUptimeSeconds();
        $nearExpiryByDate = $this->expires_at !== null && $this->expires_at->lte(now()->addHours(2));
        $nearExpiryByUptime = $remainingUptime !== null && $remainingUptime <= 900;

        if ($nearExpiryByDate || $nearExpiryByUptime) {
            return 'expiring';
        }

        return 'active';
    }

    public function statusLabel(): string
    {
        return match ($this->statusKey()) {
            'disabled' => 'Nonaktif',
            'expired' => 'Kedaluwarsa',
            'expiring' => 'Segera Habis',
            default => 'Aktif',
        };
    }

    public function statusBadgeVariant(): string
    {
        return match ($this->statusKey()) {
            'disabled' => 'muted',
            'expired' => 'spark',
            'expiring' => 'amber',
            default => 'acid',
        };
    }
}
