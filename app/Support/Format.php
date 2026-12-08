<?php

namespace App\Support;

use Carbon\CarbonInterface;

final class Format
{
    public static function bytes(?int $bytes, int $precision = 1): string
    {
        if ($bytes === null) {
            return '—';
        }

        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = min((int) floor(log($bytes, 1024)), count($units) - 1);
        $value = $bytes / (1024 ** $power);

        return number_format($value, $power === 0 ? 0 : $precision, ',', '.').' '.$units[$power];
    }

    public static function rate(?int $bytesPerSecond): string
    {
        if ($bytesPerSecond === null) {
            return '—';
        }

        return self::bytes($bytesPerSecond).'/s';
    }

    public static function uptime(?int $seconds): string
    {
        if ($seconds === null) {
            return '—';
        }

        if ($seconds < 60) {
            return $seconds.' dtk';
        }

        $days = intdiv($seconds, 86400);
        $seconds %= 86400;
        $hours = intdiv($seconds, 3600);
        $seconds %= 3600;
        $minutes = intdiv($seconds, 60);

        $parts = [];
        if ($days > 0) {
            $parts[] = $days.'h';
        }
        if ($hours > 0 || $days > 0) {
            $parts[] = str_pad((string) $hours, 2, '0', STR_PAD_LEFT).'j';
        }
        $parts[] = str_pad((string) $minutes, 2, '0', STR_PAD_LEFT).'m';

        return implode(' ', $parts);
    }

    public static function timeLimit(?int $minutes): string
    {
        if ($minutes === null || $minutes <= 0) {
            return 'Tanpa batas';
        }

        if ($minutes < 60) {
            return $minutes.' menit';
        }

        if ($minutes % 1440 === 0) {
            return intdiv($minutes, 1440).' hari';
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return $hours.' jam'.($rest > 0 ? ' '.$rest.' menit' : '');
    }

    public static function relative(?CarbonInterface $date): string
    {
        if ($date === null) {
            return '—';
        }

        return $date->diffForHumans();
    }

    public static function dateTime(?CarbonInterface $date): string
    {
        if ($date === null) {
            return '—';
        }

        return $date->translatedFormat('d M Y · H:i');
    }
}
