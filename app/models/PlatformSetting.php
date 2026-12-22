<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use Throwable;

/**
 * Pengaturan platform berbentuk key-value (tabel platform_settings).
 */
final class PlatformSetting extends Model
{
    protected static string $table = 'platform_settings';

    /** @var array<string, string> */
    private const DEFAULTS = [
        'site_name' => 'NGUMPULCILEGON',
        'tagline' => 'Ada Apa di Cilegon Hari Ini? Yuk Ngumpul!',
        'contact_email' => '',
        'contact_phone' => '',
        'event_instruction' => 'Pastikan event berada di wilayah Kota Cilegon, jadwal benar, dan informasi penyelenggara jelas.',
    ];

    /**
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        return self::DEFAULTS;
    }

    /**
     * @return array<string, string>
     */
    public static function values(): array
    {
        $values = self::DEFAULTS;

        try {
            $rows = Database::select('SELECT setting_key, setting_value FROM platform_settings');
        } catch (Throwable) {
            return $values;
        }

        foreach ($rows as $row) {
            $key = (string) ($row['setting_key'] ?? '');

            if ($key !== '' && array_key_exists($key, $values)) {
                $values[$key] = (string) ($row['setting_value'] ?? '');
            }
        }

        return $values;
    }

    public static function get(string $key, string $default = ''): string
    {
        $values = self::values();

        return array_key_exists($key, $values) ? $values[$key] : $default;
    }

    /**
     * @param array<string, string> $values
     */
    public static function setMany(array $values, ?int $adminId = null): void
    {
        $allowed = array_keys(self::DEFAULTS);

        Database::transaction(static function () use ($values, $allowed, $adminId): void {
            foreach ($values as $key => $value) {
                if (!in_array($key, $allowed, true)) {
                    continue;
                }

                Database::execute(
                    'INSERT INTO platform_settings (setting_key, setting_value, updated_by)
                     VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)',
                    [$key, (string) $value, $adminId],
                );
            }
        });
    }
}
