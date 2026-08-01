<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Editorial content types managed through the dashboard (SRS F-01.7).
 */
enum ContentType: string
{
    case News = 'news';
    case Product = 'product';
    case Tourism = 'tourism';

    public function label(): string
    {
        return match ($this) {
            self::News => 'Berita & pengumuman',
            self::Product => 'Produk & keunikan desa',
            self::Tourism => 'Destinasi wisata',
        };
    }
}
