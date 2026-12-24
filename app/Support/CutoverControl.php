<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CutoverControl
{
    public const KEY_MAINTENANCE_MODE = 'maintenance_mode';
    public const KEY_MAINTENANCE_MESSAGE = 'maintenance_message';
    public const KEY_SYNC_FROZEN = 'sync_frozen';
    public const KEY_REDIRECT_ENABLED = 'redirect_enabled';
    public const KEY_REDIRECT_URL = 'redirect_url';
    public const KEY_JOB_RUNNING_OWNER = 'job_running_owner';
    public const KEY_JOB_RUNNING_UNTIL = 'job_running_until';

    public const DEFAULT_MAINTENANCE_MESSAGE = 'Aplikasi sedang dalam tahap maintenance / migrasi ke HARENT Portal. Hanya Administrator yang dapat login saat ini.';

    private static ?array $cache = null;

    public static function storagePath(): string
    {
        return storage_path('app/cutover_control.json');
    }

    public static function clearCache(): void
    {
        self::$cache = null;
    }

    /**
     * @return array<string, string>
     */
    private static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $path = self::storagePath();
        if (!is_file($path)) {
            self::$cache = [];
            return self::$cache;
        }

        try {
            $raw = @file_get_contents($path);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                self::$cache = array_map(static fn ($v) => (string) ($v ?? ''), $decoded);
                return self::$cache;
            }
        } catch (\Throwable $e) {
            // Fall through to defaults
        }

        self::$cache = [];
        return self::$cache;
    }

    public static function isMaintenanceMode(): bool
    {
        return (self::all()[self::KEY_MAINTENANCE_MODE] ?? '0') === '1';
    }

    public static function maintenanceMessage(): string
    {
        $msg = trim((string) (self::all()[self::KEY_MAINTENANCE_MESSAGE] ?? ''));
        return $msg !== '' ? $msg : self::DEFAULT_MAINTENANCE_MESSAGE;
    }

    public static function isSyncFrozen(): bool
    {
        return (self::all()[self::KEY_SYNC_FROZEN] ?? '0') === '1';
    }

    public static function isRedirectEnabled(): bool
    {
        return (self::all()[self::KEY_REDIRECT_ENABLED] ?? '0') === '1'
            && self::isValidRedirectUrl(self::redirectUrl());
    }

    public static function isRedirectToggleRawOn(): bool
    {
        return (self::all()[self::KEY_REDIRECT_ENABLED] ?? '0') === '1';
    }

    public static function redirectUrl(): string
    {
        return trim((string) (self::all()[self::KEY_REDIRECT_URL] ?? ''));
    }

    public static function isValidRedirectUrl(?string $url): bool
    {
        $url = trim((string) $url);
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true);
    }

    public static function isBlockingNonAdminLogin(): bool
    {
        return self::isMaintenanceMode() || self::isRedirectEnabled();
    }

    public static function hasAnyActive(): bool
    {
        return self::isMaintenanceMode() || self::isSyncFrozen() || self::isRedirectEnabled();
    }

    public static function markJobRunning(string $owner, int $ttlMinutes = 10): void
    {
        try {
            self::setMany([
                self::KEY_JOB_RUNNING_OWNER => $owner,
                self::KEY_JOB_RUNNING_UNTIL => now()->addMinutes($ttlMinutes)->toDateTimeString(),
            ]);
        } catch (\Throwable $e) {
            // Best effort
        }
    }

    public static function clearJobRunning(): void
    {
        try {
            self::setMany([
                self::KEY_JOB_RUNNING_OWNER => '',
                self::KEY_JOB_RUNNING_UNTIL => '',
            ]);
        } catch (\Throwable $e) {
            // Best effort
        }
    }

    /**
     * Check active scheduled backup/sync markers AND any active reserved queue worker jobs.
     *
     * @return array{running: bool, owner: ?string, until: ?string, remaining_seconds: int, safe_to_backup: bool}
     */
    public static function jobLockInfo(): array
    {
        self::clearCache();
        $all = self::all();
        $running = false;
        $owner = null;
        $until = null;
        $remaining = 0;

        $untilRaw = trim((string) ($all[self::KEY_JOB_RUNNING_UNTIL] ?? ''));
        if ($untilRaw !== '') {
            try {
                $untilDt = Carbon::parse($untilRaw);
                if ($untilDt->isFuture()) {
                    $running = true;
                    $owner = trim((string) ($all[self::KEY_JOB_RUNNING_OWNER] ?? 'background-job')) ?: 'background-job';
                    $until = $untilDt->format('H:i:s');
                    $remaining = max(0, (int) now()->diffInSeconds($untilDt, false));
                }
            } catch (\Throwable $e) {
                // Ignore invalid timestamp
            }
        }

        if (!$running) {
            try {
                if (Schema::hasTable('jobs')) {
                    $activeQueueCount = DB::table('jobs')
                        ->whereNotNull('reserved_at')
                        ->where('reserved_at', '>', now()->subMinutes(10)->timestamp)
                        ->count();

                    if ($activeQueueCount > 0) {
                        $running = true;
                        $owner = "queue worker ({$activeQueueCount} job)";
                        $until = now()->addMinutes(5)->format('H:i:s');
                        $remaining = 300;
                    }
                }
            } catch (\Throwable $e) {
                // Best effort
            }
        }

        return [
            'running' => $running,
            'owner' => $owner,
            'until' => $until,
            'remaining_seconds' => $remaining,
            'safe_to_backup' => !$running && self::isSyncFrozen(),
        ];
    }

    public static function set(string $key, string $value): void
    {
        self::setMany([$key => $value]);
    }

    /**
     * Atomically persist one or more keys to storage/app/cutover_control.json (zero DB migrations).
     *
     * @param array<string, string> $updates
     */
    public static function setMany(array $updates): void
    {
        self::clearCache();
        $data = self::all();
        foreach ($updates as $k => $v) {
            $data[$k] = (string) $v;
        }

        $path = self::storagePath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $payload = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $tmp = $path . '.tmp.' . getmypid() . '.' . bin2hex(random_bytes(4));

        if (@file_put_contents($tmp, $payload, LOCK_EX) !== false) {
            @rename($tmp, $path);
        } else {
            @file_put_contents($path, $payload, LOCK_EX);
        }

        self::$cache = $data;
    }
}
