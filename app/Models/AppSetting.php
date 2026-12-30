<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AppSetting extends Model
{
    protected $table = 'app_settings';

    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, $default = null)
    {
        try {
            if (!Schema::hasTable('app_settings')) {
                return $default;
            }

            $setting = static::where('key', $key)->first();
            return $setting ? $setting->value : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    public static function setValue(string $key, $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => (string) $value]
        );
    }

    public static function isRamadhanActive(): bool
    {
        $val = static::getValue('ramadhan_active', '1');
        return in_array(strtolower((string) $val), ['1', 'true', 'aktif', 'on'], true);
    }
}
