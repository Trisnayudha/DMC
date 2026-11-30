<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Template for the one-off "data tampung" member migration
 * (php artisan members:import-tampung).
 */
class MemberImportTampungTemplate implements FromArray, WithHeadings, WithStyles, WithColumnWidths
{
    const HEADINGS = [
        'Date Register', 'Name', 'Email', 'Country Code', 'Phone',
        'Company Name', 'Job Title', 'Category Company', 'Mailchimp Status',
    ];

    const NOTES = [
        'A' => 'Required. Format: DD, Month YYYY HH:MM (e.g. 24, November 2022 09:00). Used as the member verification date and member ID date.',
        'B' => 'Required. Full name.',
        'C' => 'Required. One email per cell. Used to check whether the person already exists.',
        'D' => 'Optional, digits only (62, 65, 86 ...). Empty = 62 (Indonesia).',
        'E' => 'Strongly recommended. This column is formatted as Text - keep it that way so the leading 0 is not lost. One number per cell (e.g. 081234567890 or +6281234567890).',
        'F' => 'Required. If the name is identical to an already-verified company, the verified company details are copied automatically - so use the exact company name.',
        'G' => 'Optional.',
        'H' => 'Optional. Use the exact Company Database category name (e.g. Distributor & Channel Partner) so it is preselected when the company is verified. Other text is only kept as a hint. Ignored when the company matches a verified company.',
        'I' => 'Optional, for reference only. Every imported email is subscribed to Mailchimp unless the contact has unsubscribed.',
    ];

    const TEXT_ROWS = 5000;

    public function headings(): array
    {
        return self::HEADINGS;
    }

    public function array(): array
    {
        return [
            ['24, November 2022 09:00', 'John Doe', 'john.doe@example.com', '62', '081234567890', 'Example Mining Indonesia', 'Procurement Manager', 'Coal Mining', 'Subscribed'],
        ];
    }

    public function columnWidths(): array
    {
        return ['A' => 20, 'B' => 28, 'C' => 32, 'D' => 14, 'E' => 18, 'F' => 34, 'G' => 30, 'H' => 34, 'I' => 18];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:I1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'CC0000']],
        ]);
        $sheet->getStyle('D1:E1')->getFill()->getStartColor()->setRGB('1F6FB2');

        // Text format on the date and phone columns so Excel keeps what is typed.
        foreach (['A', 'D', 'E'] as $col) {
            $sheet->getStyle($col . '2:' . $col . self::TEXT_ROWS)
                ->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        }

        foreach (self::NOTES as $col => $note) {
            $comment = $sheet->getComment($col . '1');
            $comment->setWidth('260pt')->setHeight('90pt');
            $comment->getText()->createTextRun($note);
        }

        $sheet->freezePane('A2');

        return [];
    }
}
