<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpreadsheetExporter
{
    /**
     * Menghasilkan unduhan file Excel (.xlsx) dengan header perusahaan dan format tabel rapi.
     *
     * @param array<string,array{array<string>,array<array>}> $sections
     */
    public static function download(string $filename, string $period, array $sections): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        foreach ($sections as $title => [$headers, $rows]) {
            $sheet = $title === array_key_first($sections) ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $sheet->freezePane('A5');
        $sheet->setTitle(mb_substr(preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', '', $title) ?: 'Laporan', 0, 31));

        $lastCol = Coordinate::stringFromColumnIndex(max(1, count($headers)));

        $sheet->setCellValue('A1', 'CV PAPERBAG ABADI — ISCP');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->setCellValue('A2', $title.' · '.$period.' · '.now()->format('d/m/Y H:i').' WIB');
        $sheet->getStyle('A2')->getFont()->setSize(10);

        $headerRow = 4;
        foreach ($headers as $index => $header) {
            $col = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValue("{$col}{$headerRow}", $header);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '333E5B'],
            ],
        ]);

        $rowIndex = $headerRow + 1;
        foreach ($rows as $row) {
            foreach (array_values($row) as $colIdx => $value) {
                $col = Coordinate::stringFromColumnIndex($colIdx + 1);
                if (is_string($value)) {
                    $sheet->setCellValueExplicit("{$col}{$rowIndex}", $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue("{$col}{$rowIndex}", $value);
                }
            }
            $rowIndex++;
        }
        }
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
