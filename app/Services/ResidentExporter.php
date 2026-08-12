<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Resident;
use App\Support\ResidentSheet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

/**
 * writes the population register out as a spreadsheet (srs f-06.8, br-07).
 *
 * the export uses the same column contract as the import, so a file taken out
 * of the register can be corrected in Excel and loaded straight back in. that
 * round trip is the whole point: an office that can only ever export has a
 * report, an office that can export and import has a working copy.
 *
 * the file carries unmasked identifiers, which is why the controller will not
 * reach this class without a stated purpose and an audit entry (br-07).
 */
final class ResidentExporter
{
    /**
     * rows are pulled from the database in chunks and handed to the writer one
     * at a time, so a register of any size costs roughly one chunk of memory
     * rather than one of the whole result set.
     */
    private const CHUNK = 500;

    /**
     * write the given register query to a temporary xlsx file.
     *
     * @param  Builder<Resident>  $query
     * @return string the absolute path of the written file
     */
    public function write(Builder $query): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'sid-warga-');

        $writer = new Writer(new Options);
        $writer->openToFile($path);

        $header = (new Style)->withFontBold(true);

        $writer->addRow(Row::fromValuesWithStyle(ResidentSheet::labels(), $header));

        $query->with('family:id,family_card_no')
            ->orderBy('rt')
            ->orderBy('name')
            ->chunkById(self::CHUNK, function (Collection $residents) use ($writer): void {
                foreach ($residents as $resident) {
                    $writer->addRow(Row::fromValues($this->cells($resident)));
                }
            });

        $writer->close();

        return $path;
    }

    /**
     * one register row, in the documented column order.
     *
     * identifiers are written as strings rather than numbers on purpose: excel
     * stores only 15 significant digits, so a 16-digit nik written as a number
     * would come back from the operator's machine with its last digit replaced
     * by a zero.
     *
     * @return list<string>
     */
    private function cells(Resident $resident): array
    {
        return [
            $resident->nik,
            $resident->name,
            (string) $resident->gender,
            (string) $resident->birth_place,
            $resident->birth_date?->toDateString() ?? '',
            (string) $resident->religion,
            (string) $resident->education,
            (string) $resident->occupation,
            (string) $resident->marital_status,
            $resident->nationality,
            (string) $resident->address,
            (string) $resident->rt,
            $resident->residency_status,
            (string) $resident->family?->family_card_no,
        ];
    }

    /**
     * the empty file an operator starts from, with the header row and one
     * filled-in example so the expected shape of a value is visible rather than
     * only described.
     *
     * @return string the absolute path of the written file
     */
    public function template(): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'sid-template-');

        $writer = new Writer(new Options);
        $writer->openToFile($path);

        $header = (new Style)->withFontBold(true);

        $writer->addRow(Row::fromValuesWithStyle(ResidentSheet::labels(), $header));
        $writer->addRow(Row::fromValues([
            '6405012501900001',
            'Ahmad Ridwan',
            'L',
            'Biatan Ilir',
            '1990-01-25',
            'Islam',
            'SMA/SMK',
            'Petani/Perkebunan',
            'Kawin',
            'WNI',
            'Jalan Poros Biatan Ilir No. 12',
            'RT 002',
            'tetap',
            '6405010203040009',
        ]));

        $writer->close();

        return $path;
    }
}
