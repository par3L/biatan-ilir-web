<?php

declare(strict_types=1);

namespace App\Support;

/**
 * what an attempted register import produced.
 *
 * the import is all-or-nothing: if any row is rejected, nothing is written and
 * `imported` stays zero. a half-loaded population register is worse than a
 * refused file — nobody can tell by looking which half arrived, and the
 * operator's only recovery would be to hunt down and delete rows by hand.
 * so the result carries every problem at once, keyed to the spreadsheet row
 * number the operator sees in Excel, and they fix the file and try again.
 */
final readonly class ResidentImportResult
{
    /**
     * @param  int  $imported  rows written to the register
     * @param  int  $read  data rows found in the file, blanks excluded
     * @param  list<array{row: int, messages: list<string>}>  $errors  keyed by spreadsheet row number
     * @param  list<string>  $missingColumns  required columns the header did not contain
     * @param  list<string>  $unknownColumns  headers we did not recognise; informational only
     */
    public function __construct(
        public int $imported,
        public int $read,
        public array $errors,
        public array $missingColumns = [],
        public array $unknownColumns = [],
    ) {}

    public function ok(): bool
    {
        return $this->errors === [] && $this->missingColumns === [];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'imported' => $this->imported,
            'read' => $this->read,
            'errors' => $this->errors,
            'missing_columns' => $this->missingColumns,
            'unknown_columns' => $this->unknownColumns,
        ];
    }
}
