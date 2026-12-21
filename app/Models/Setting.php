<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $table = 'settings';

    protected $fillable = [
        'key',
        'value',
    ];

    public const KEY_QRIS_IMAGE_PATH = 'qris_image_path';
    public const KEY_QRIS_MERCHANT_NAME = 'qris_merchant_name';

    /**
     * Ambil nilai setting berdasarkan key.
     */
    public static function getValue(string $key, ?string $default = null): ?string
    {
        $setting = static::query()->where('key', $key)->first();

        return $setting !== null ? $setting->value : $default;
    }

    /**
     * Simpan atau perbarui nilai setting berdasarkan key.
     */
    public static function setValue(string $key, ?string $value): self
    {
        return static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }
}
