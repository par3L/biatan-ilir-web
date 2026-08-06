<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * key/value store for village profile copy, office contact and office hours —
 * the parts of the portal an operator edits without touching code.
 *
 * @property string $key
 * @property array<string, mixed> $value
 */
#[Table('settings')]
#[Fillable(['key', 'value'])]
#[WithoutIncrementing]
class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    private const CACHE_PREFIX = 'setting:';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    /**
     * @param  array<string, mixed>  $default
     * @return array<string, mixed>
     */
    public static function get(string $key, array $default = []): array
    {
        /** @var array<string, mixed> $value */
        $value = Cache::rememberForever(
            self::CACHE_PREFIX.$key,
            function () use ($key, $default): array {
                $row = self::query()->where('key', $key)->first();

                return $row === null ? $default : $row->value;
            },
        );

        return $value;
    }

    /**
     * @param  array<string, mixed>  $value
     */
    public static function set(string $key, array $value): void
    {
        self::updateOrCreate(['key' => $key], ['value' => $value]);

        Cache::forget(self::CACHE_PREFIX.$key);
    }

    protected static function booted(): void
    {
        static::saved(fn (self $model) => Cache::forget(self::CACHE_PREFIX.$model->key));
        static::deleted(fn (self $model) => Cache::forget(self::CACHE_PREFIX.$model->key));
    }
}
