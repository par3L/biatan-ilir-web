<?php

declare(strict_types=1);

namespace App\Enums;

use App\Models\LetterType;

/**
 * the signing offices a letter can be routed to (srs §3.3, f-08.3).
 *
 * each {@see LetterType} names the office expected to sign it, and
 * only an official ({@see Role::Official}) who holds that office may sign — this
 * is what "diteruskan ke pejabat terkait (sekdes, kepdes)" means in practice.
 *
 * a village has two signing offices: the village head (kepala kampung) signs most
 * letters, and the secretary (sekretaris kampung) signs routine letters delegated
 * to them. add a case here to introduce a new signing office — the routing and
 * queues pick it up automatically.
 */
enum OfficialPosition: string
{
    case VillageHead = 'kepala_desa';
    case VillageSecretary = 'sekretaris_desa';

    public function label(): string
    {
        return match ($this) {
            self::VillageHead => 'Kepala Kampung',
            self::VillageSecretary => 'Sekretaris Kampung',
        };
    }

    /**
     * title printed beneath the signature block on an issued letter, e.g.
     * "kepala kampung biatan ilir".
     */
    public function signatureTitle(string $villageName): string
    {
        return trim($this->label().' '.$villageName);
    }

    /**
     * plain array for building select inputs on the client.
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
