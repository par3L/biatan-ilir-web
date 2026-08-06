<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * editorial content types managed through the dashboard (srs f-01.7).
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
            self::Product => 'Produk & keunikan kampung',
            self::Tourism => 'Destinasi wisata',
        };
    }
}
