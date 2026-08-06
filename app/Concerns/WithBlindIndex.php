<?php

declare(strict_types=1);

namespace App\Concerns;

/**
 * a model that keeps encrypted identifiers searchable through a blind index.
 *
 * @see HasBlindIndex for the implementation that fulfils this contract.
 */
interface WithBlindIndex
{
    /**
     * plaintext column => blind-index column.
     *
     * @return array<string, string>
     */
    public function blindIndexMap(): array;
}
