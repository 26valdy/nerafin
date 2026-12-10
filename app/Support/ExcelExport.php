<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Builder terpusat untuk menghasilkan file Excel (.xlsx) berstandar korporat menggunakan PhpSpreadsheet.
class ExcelExport
{
    public const CURRENCY_FORMAT = '"Rp "#,##0;("Rp "#,##0);"-"';

    // Membuat instance Spreadsheet baru dengan metadata dokumen dan nama sheet awal.
    public static function createSpreadsheet(string $title, string $sheetTitle = 'Data'): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('NERAFIN')
            ->setTitle($title)
            ->setSubject($title);

        $spreadsheet->getDefaultStyle()->getFont()
            ->setName('Calibri')
            ->setSize(10);

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(self::sanitizeSheetTitle($sheetTitle));

        return $sheet->getParent();
    }

    // Menulis kop dokumen (judul, subjudul instansi, dan baris metadata) lalu mengembalikan nomor baris berikutnya.
    public static function writeDocumentHeader(
        Worksheet $sheet,
        string $title,
        array $metadata,
        int $columnCount
    ): int {
        $lastCol = Coordinate::stringFromColumnIndex(max(1, $columnCount));

        // Baris 1: Judul utama laporan
        $sheet->setCellValue('A1', strtoupper($title));
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '0B1F3A']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        // Baris 2: Identitas sistem
        $sheet->setCellValue('A2', 'NERAFIN — Sistem Pengelolaan Keuangan');
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->getStyle("A2:{$lastCol}2")->applyFromArray([
            'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '475569']],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(16);

        // Baris metadata (Periode, Pos Dana, Filter, Dicetak pada, dll.)
        $row = 4;
        foreach ($metadata as $label => $value) {
            $sheet->setCellValue("A{$row}", $label);
            $sheet->getStyle("A{$row}")->getFont()->setBold(true)->getColor()->setRGB('334155');

            $sheet->setCellValue("B{$row}", (string) $value);
            if ($columnCount > 2) {
                $sheet->mergeCells("B{$row}:{$lastCol}{$row}");
            }
            $sheet->getStyle("B{$row}")->getFont()->getColor()->setRGB('0F172A');
            $sheet->getRowDimension($row)->setRowHeight(18);
            $row++;
        }

        // Garis pemisah tipis di bawah metadata
        $sepRow = $row;
        $sheet->getStyle("A{$sepRow}:{$lastCol}{$sepRow}")->applyFromArray([
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '0F9188']],
            ],
        ]);

        return $sepRow + 1;
    }

    // Menulis tabel terformat lengkap (header Navy, zebra striping, format Rp numerik, auto-width, dan baris total).
    public static function writeTable(
        Worksheet $sheet,
        int $startRow,
        array $headers,
        array $rows,
        array $options = []
    ): int {
        $colCount = count($headers);
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $currencyCols = $options['currencyCols'] ?? [];
        $centerCols = $options['centerCols'] ?? [];
        $wrapCols = $options['wrapCols'] ?? [];
        $summaryRows = $options['summaryRows'] ?? [];
        $freezeHeader = $options['freezeHeader'] ?? true;
        $landscape = $options['landscape'] ?? true;
        $emptyMessage = $options['emptyMessage'] ?? 'Tidak ada data untuk ditampilkan.';

        // 1. Header tabel
        $headerRow = $startRow;
        foreach ($headers as $idx => $heading) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $heading);
        }
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0B1F3A']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0B1F3A']],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(24);

        if ($freezeHeader) {
            $freezeRow = $headerRow + 1;
            $sheet->freezePane("A{$freezeRow}");
        }

        // 2. Baris data
        $currentRow = $headerRow + 1;
        if (count($rows) === 0) {
            $sheet->setCellValue("A{$currentRow}", $emptyMessage);
            $sheet->mergeCells("A{$currentRow}:{$lastCol}{$currentRow}");
            $sheet->getStyle("A{$currentRow}:{$lastCol}{$currentRow}")->applyFromArray([
                'font' => ['italic' => true, 'color' => ['rgb' => '64748B']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
            ]);
            $sheet->getRowDimension($currentRow)->setRowHeight(22);
            $currentRow++;
        } else {
            foreach ($rows as $rowIdx => $rowValues) {
                foreach ($rowValues as $colIdx => $val) {
                    $colNum = $colIdx + 1;
                    $colLetter = Coordinate::stringFromColumnIndex($colNum);
                    $cellCoord = "{$colLetter}{$currentRow}";
                    $sheet->setCellValue($cellCoord, $val);

                    $cellStyle = $sheet->getStyle($cellCoord);
                    $cellStyle->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

                    if (in_array($colNum, $currencyCols, true) && (is_int($val) || is_float($val))) {
                        $cellStyle->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
                        $cellStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    } elseif (in_array($colNum, $centerCols, true)) {
                        $cellStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }

                    if (in_array($colNum, $wrapCols, true)) {
                        $cellStyle->getAlignment()->setWrapText(true);
                    }
                }

                $rowStyle = [
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                    ],
                ];
                if ($rowIdx % 2 === 1) {
                    $rowStyle['fill'] = ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']];
                }
                $sheet->getStyle("A{$currentRow}:{$lastCol}{$currentRow}")->applyFromArray($rowStyle);
                $sheet->getRowDimension($currentRow)->setRowHeight(-1);
                $currentRow++;
            }
        }

        // 3. Baris ringkasan / total di bagian bawah tabel
        foreach ($summaryRows as $summaryRow) {
            foreach ($summaryRow as $colIdx => $val) {
                $colNum = $colIdx + 1;
                $colLetter = Coordinate::stringFromColumnIndex($colNum);
                $cellCoord = "{$colLetter}{$currentRow}";
                $sheet->setCellValue($cellCoord, $val);

                if (in_array($colNum, $currencyCols, true) && (is_int($val) || is_float($val))) {
                    $sheet->getStyle($cellCoord)->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
                    $sheet->getStyle($cellCoord)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }
            }

            $sheet->getStyle("A{$currentRow}:{$lastCol}{$currentRow}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0B1F3A']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8F7F5']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0F9188']],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '0B1F3A']],
                    'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                    'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                ],
            ]);
            $sheet->getRowDimension($currentRow)->setRowHeight(21);
            $currentRow++;
        }

        // 4. Hitung lebar kolom otomatis agar tidak terpotong (###) atau terlalu lebar
        self::autoSizeColumns($sheet, $headers, $rows, $summaryRows, $wrapCols);

        // 5. Pengaturan cetak A4 (fit 1 halaman lebar)
        $sheet->getPageSetup()
            ->setOrientation($landscape ? PageSetup::ORIENTATION_LANDSCAPE : PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $sheet->setShowGridlines(true);

        return $currentRow;
    }

    // Mengirimkan file .xlsx sebagai StreamedResponse yang siap diunduh.
    public static function stream(Spreadsheet $spreadsheet, string $fileName): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = static function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        };

        return response()->stream($callback, 200, $headers);
    }

    // Merapikan teks agar bebas dari baris baru/spasi berlebih.
    public static function cleanText(?string $value, string $fallback = '-'): string
    {
        if ($value === null) {
            return $fallback;
        }

        $cleaned = trim((string) preg_replace('/\s+/', ' ', $value));

        return $cleaned !== '' ? $cleaned : $fallback;
    }

    // Membersihkan nama sheet dari karakter terlarang Excel (maksimal 31 karakter).
    public static function sanitizeSheetTitle(string $title): string
    {
        $sanitized = str_replace(['\\', '/', '?', '*', ':', '[', ']'], '', $title);

        return mb_substr(trim($sanitized), 0, 31) ?: 'Sheet1';
    }

    // Mengatur lebar kolom secara proporsional berdasarkan panjang header dan isi data.
    private static function autoSizeColumns(
        Worksheet $sheet,
        array $headers,
        array $rows,
        array $summaryRows,
        array $wrapCols
    ): void {
        $colCount = count($headers);

        for ($colNum = 1; $colNum <= $colCount; $colNum++) {
            $colIdx = $colNum - 1;
            $maxLen = mb_strlen((string) ($headers[$colIdx] ?? ''));

            foreach ($rows as $row) {
                $val = $row[$colIdx] ?? '';
                $displayLen = (is_int($val) || is_float($val))
                    ? mb_strlen('Rp ' . number_format((float) $val, 0, ',', '.'))
                    : mb_strlen((string) $val);
                if ($displayLen > $maxLen) {
                    $maxLen = $displayLen;
                }
            }

            foreach ($summaryRows as $row) {
                $val = $row[$colIdx] ?? '';
                $displayLen = (is_int($val) || is_float($val))
                    ? mb_strlen('Rp ' . number_format((float) $val, 0, ',', '.'))
                    : mb_strlen((string) $val);
                if ($displayLen > $maxLen) {
                    $maxLen = $displayLen;
                }
            }

            $maxCap = in_array($colNum, $wrapCols, true) ? 44 : 34;
            $width = min($maxCap, max(8, $maxLen + 4));
            $colLetter = Coordinate::stringFromColumnIndex($colNum);
            $sheet->getColumnDimension($colLetter)->setWidth($width);
        }
    }
}
