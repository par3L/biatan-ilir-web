<?php

declare(strict_types=1);

namespace App\Support;

/**
 * what an attempted register import produced.
 *
 * the import loads what it can. every row that passes validation is written;
 * every row that does not is set aside and reported against the row number the
 * operator sees in Excel, so they can correct those few and upload just them.
 * one mistyped birth date does not cost an office the other four hundred rows
 * it spent the morning preparing.
 *
 * the one thing that still stops the whole file is a *missing required column*
 * — that is not a bad row, it is the wrong file or the wrong header, and
 * importing a fraction of it would quietly create residents with no rt.
 */
final readonly class ResidentImportResult
{
    /**
     * @param  int  $imported  rows written to the register
     * @param  int  $read  data rows found in the file, blanks excluded
     * @param  list<array{row: int, messages: list<string>}>  $errors  rows that were skipped, keyed by spreadsheet row number
     * @param  list<string>  $missingColumns  required columns the header did not contain; nothing is imported when this is set
     * @param  list<string>  $unknownColumns  headers we did not recognise; informational only
     */
    public function __construct(
        public int $imported,
        public int $read,
        public array $errors,
        public array $missingColumns = [],
        public array $unknownColumns = [],
    ) {}

    /** every row in the file made it into the register. */
    public function ok(): bool
    {
        return $this->errors === [] && $this->missingColumns === [];
    }

    /** some rows loaded and some were set aside. */
    public function partial(): bool
    {
        return $this->imported > 0 && $this->errors !== [];
    }

    /** the header was usable but not one row survived validation. */
    public function nothingUsable(): bool
    {
        return $this->imported === 0 && $this->missingColumns === [];
    }

    public function skipped(): int
    {
        return count($this->errors);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'imported' => $this->imported,
            'read' => $this->read,
            'skipped' => $this->skipped(),
            'errors' => $this->errors,
            'missing_columns' => $this->missingColumns,
            'unknown_columns' => $this->unknownColumns,
        ];
    }
}
