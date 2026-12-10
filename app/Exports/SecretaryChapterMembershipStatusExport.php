<?php

namespace App\Exports;

use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SecretaryChapterMembershipStatusExport implements
    FromArray,
    WithColumnWidths,
    WithEvents,
    WithStyles,
    WithTitle
{
    protected array $chapterTitleRows = [];

    protected array $tableHeaderRows = [];

    protected array $chapterDataRanges = [];
    protected array $rows;

    public function __construct(
        protected array $chapters,
        protected string $reportMonth
    ) {
        $this->rows = $this->buildRows();
    }

    public function array(): array
    {
        return $this->rows;
    }

    protected function buildRows(): array
    {
        $rows = [
            ['Secretary’s Report — Chapter Membership Status'],
            ['Report month: '.Carbon::createFromFormat('Y-m', $this->reportMonth)->format('F Y')],
            array_fill(0, 10, null),
        ];

        $headings = [
            'Membership Type',
            'Membership Type Code',
            'Active - Delinquent',
            'Active - Good Standing',
            'Good Standing - DBF = 1',
            'Good Standing - DBF ≠ 1',
            'Retired',
            'Inactive',
            'Deceased',
            'Total Members',
        ];

        foreach ($this->chapters as $chapter) {
            $this->chapterTitleRows[] = count($rows) + 1;
            $rows[] = [$chapter['name'].' ('.$chapter['code'].')'];

            $this->tableHeaderRows[] = count($rows) + 1;
            $rows[] = $headings;

            $firstDataRow = count($rows) + 1;
            foreach ($chapter['membership_types'] as $membershipType) {
                $rows[] = [
                    $membershipType['name'],
                    $membershipType['code'],
                    $membershipType['active_delinquent'],
                    $membershipType['active_good_standing'],
                    $membershipType['active_good_standing_dbf'],
                    $membershipType['active_good_standing_non_dbf'],
                    $membershipType['retired'],
                    $membershipType['inactive'],
                    $membershipType['deceased'],
                    $membershipType['total'],
                ];
            }
            $this->chapterDataRanges[] = [$firstDataRow, count($rows)];
            $rows[] = array_fill(0, 10, null);
        }

        return $rows;
    }

    public function title(): string
    {
        return 'Chapter Status';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 28,
            'B' => 21,
            'C' => 21,
            'D' => 23,
            'E' => 23,
            'F' => 25,
            'G' => 15,
            'H' => 15,
            'I' => 15,
            'J' => 18,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $styles = [
            1 => [
                'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '17365D']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ],
            2 => [
                'font' => ['italic' => true, 'size' => 11, 'color' => ['rgb' => '526174']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ],
        ];

        foreach ($this->tableHeaderRows as $row) {
            $styles[$row] = [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '315B83']],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
            ];
        }

        return $styles;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();

                $sheet->mergeCells('A1:J1');
                $sheet->mergeCells('A2:J2');
                $sheet->getRowDimension(1)->setRowHeight(30);
                $sheet->getRowDimension(2)->setRowHeight(22);
                $sheet->freezePane('A4');

                foreach ($this->chapterTitleRows as $row) {
                    $sheet->mergeCells("A{$row}:J{$row}");
                    $sheet->getStyle("A{$row}:J{$row}")
                        ->getFont()
                        ->setBold(true)
                        ->getColor()
                        ->setRGB('17365D');
                    $sheet->getStyle("A{$row}:J{$row}")
                        ->getFill()
                        ->setFillType('solid')
                        ->getStartColor()
                        ->setRGB('DCE6F1');
                    $sheet->getRowDimension($row)->setRowHeight(23);
                }

                foreach ($this->tableHeaderRows as $row) {
                    $sheet->getRowDimension($row)->setRowHeight(36);
                }

                foreach ($this->chapterDataRanges as [$firstRow, $lastDataRow]) {
                    if ($lastDataRow < $firstRow) {
                        continue;
                    }

                    $sheet->getStyle("A{$firstRow}:J{$lastDataRow}")
                        ->getBorders()
                        ->getBottom()
                        ->setBorderStyle(Border::BORDER_HAIR)
                        ->getColor()
                        ->setRGB('D9E2F3');
                    $sheet->getStyle("C{$firstRow}:J{$lastDataRow}")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }

                for ($row = 1; $row <= $lastRow; $row++) {
                    if (
                        $row > 2
                        && $row % 2 === 0
                        && ! in_array($row, $this->chapterTitleRows, true)
                        && ! in_array($row, $this->tableHeaderRows, true)
                    ) {
                        $sheet->getStyle("A{$row}:J{$row}")
                            ->getFill()
                            ->setFillType('solid')
                            ->getStartColor()
                            ->setRGB('F3F6FA');
                    }
                }
            },
        ];
    }
}
