<?php

declare(strict_types=1);

namespace App\Enums;

use App\Models\LetterType;

/**
 * The signing offices a letter can be routed to (SRS §3.3, F-08.3).
 *
 * Each {@see LetterType} names the office expected to sign it, and
 * only an official ({@see Role::Official}) who holds that office may sign — this
 * is what "diteruskan ke pejabat terkait (Sekdes, Kepdes)" means in practice.
 *
 * A village has two signing offices: the village head (Kepala Desa) signs most
 * letters, and the secretary (Sekretaris Desa) signs routine letters delegated
 * to them. Add a case here to introduce a new signing office — the routing and
 * queues pick it up automatically.
 */
enum OfficialPosition: string
{
    case VillageHead = 'kepala_desa';
    case VillageSecretary = 'sekretaris_desa';

    public function label(): string
    {
        return match ($this) {
            self::VillageHead => 'Kepala Desa',
            self::VillageSecretary => 'Sekretaris Desa',
        };
    }

    /**
     * Title printed beneath the signature block on an issued letter, e.g.
     * "Kepala Desa Biatan Ilir".
     */
    public function signatureTitle(string $villageName): string
    {
        return trim($this->label().' '.$villageName);
    }

    /**
     * Plain array for building select inputs on the client.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $position): array => ['value' => $position->value, 'label' => $position->label()],
            self::cases(),
        );
    }
}
