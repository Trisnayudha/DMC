<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Row-by-row report of members:import-tampung (dry run or commit).
 */
class MemberImportTampungReport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles
{
    /** @var array[] */
    private $lines;

    public function __construct(array $lines)
    {
        $this->lines = $lines;
    }

    public function headings(): array
    {
        return [
            'Row', 'Status', 'Result', 'Notes', 'Email', 'Name', 'Phone (file)', 'Phone (saved as)',
            'Company (file)', 'Company match', 'Verified company used', 'Job Title', 'Date Register',
            'User ID', 'Previous member status', 'Previous member ID', 'Mailchimp now', 'Mailchimp result',
        ];
    }

    public function array(): array
    {
        return $this->lines;
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:R1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '333333']],
        ]);
        $sheet->setAutoFilter('A1:R1');
        $sheet->freezePane('A2');

        return [];
    }
}
