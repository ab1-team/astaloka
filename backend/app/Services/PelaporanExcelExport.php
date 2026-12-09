<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Mengubah payload `POST /api/pelaporan/preview` menjadi berkas Excel.
 *
 * Payload tiap laporan tidak seragam: ada yang berupa daftar datar
 * (`items`), ada yang bertingkat (`neraca`: level 1 -> 2 -> 3), ada yang
 * berkelompok (`laba_rugi`: `groups`), dan ada yang sekadar teks
 * (cover/surat pengantar). Karena itu ekspor memakai penelusuran rekursif:
 *
 * - nilai skalar pada satu objek menjadi satu baris (dengan kolom `level`);
 * - daftar objek ditelusuri sebagai baris-baris pada level berikutnya;
 * - daftar skalar / objek config disimpan sebagai teks JSON.
 *
 * Hasilnya bukan replika tata letak cetak, melainkan data laporan yang
 * lengkap dan bisa diolah lagi di Excel. Halaman "Info" memuat identitas
 * lembaga, judul, periode, dan total yang ada di akar payload.
 */
class PelaporanExcelExport
{
    /** Kunci payload yang bukan data tabel (sudah tampil di sheet Info). */
    private const META_KEYS = [
        'config',
        'lembaga',
        'signature',
        'calk_config',
        'point_a',
        'periode',
    ];

    public function build(array $body): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('ASTALOKA')
            ->setTitle((string) ($body['title'] ?? 'Laporan'));

        $this->writeInfoSheet($spreadsheet->getActiveSheet(), $body);

        $dataSheet = $spreadsheet->createSheet();
        $dataSheet->setTitle('Data');

        $rows = $this->flattenPayload($body['payload'] ?? []);
        $this->writeTable($dataSheet, $rows);

        return $spreadsheet;
    }

    private function writeInfoSheet(Worksheet $sheet, array $body): void
    {
        $payload = $body['payload'] ?? [];
        $lembaga = $payload['lembaga'] ?? [];
        $meta = $body['meta'] ?? $payload['meta'] ?? [];

        $sheet->setTitle('Info');

        $row = 1;
        $sheet->setCellValue("A{$row}", $lembaga['nama'] ?? 'ASTALOKA');
        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(14);
        $row++;

        foreach (['alamat', 'telepon', 'email'] as $key) {
            if (! empty($lembaga[$key])) {
                $sheet->setCellValue("A{$row}", $lembaga[$key]);
                $sheet->mergeCells("A{$row}:D{$row}");
                $row++;
            }
        }

        if (! empty($lembaga['sk_kemenkumham'])) {
            $sheet->setCellValue("A{$row}", 'SK Kemenkumham: '.$lembaga['sk_kemenkumham']);
            $sheet->mergeCells("A{$row}:D{$row}");
            $row++;
        }

        $row++;
        $sheet->setCellValue("A{$row}", (string) ($body['title'] ?? 'Laporan'));
        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(12);
        $row += 2;

        $sheet->setCellValue("A{$row}", 'Periode');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true);
        $sheet->setCellValue("B{$row}", $this->periodeText($meta));
        $row++;

        foreach ([
            'tahun' => 'Tahun',
            'bulan' => 'Bulan',
            'tanggal' => 'Tanggal',
            'jenis_laporan' => 'Jenis Laporan',
            'sub_laporan' => 'Sub Laporan',
            'tgl_kondisi' => 'Tanggal Kondisi',
        ] as $key => $label) {
            if (isset($meta[$key]) && $meta[$key] !== '' && $meta[$key] !== null) {
                $sheet->setCellValue("A{$row}", $label);
                $sheet->getStyle("A{$row}")->getFont()->setBold(true);
                $sheet->setCellValue("B{$row}", (string) $meta[$key]);
                $row++;
            }
        }

        $totals = $this->rootTotals($payload);
        if ($totals !== []) {
            $row++;
            $sheet->setCellValue("A{$row}", 'Ringkasan');
            $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(12);
            $row++;

            foreach ($totals as $label => $value) {
                $sheet->setCellValue("A{$row}", $label);
                if (is_numeric($value)) {
                    $sheet->setCellValueExplicit("B{$row}", (float) $value, DataType::TYPE_NUMERIC);
                    $sheet->getStyle("B{$row}")->getNumberFormat()->setFormatCode('#,##0.00');
                } else {
                    $sheet->setCellValueExplicit("B{$row}", (string) $value, DataType::TYPE_STRING);
                }
                $row++;
            }
        }

        $sheet->getColumnDimension('A')->setWidth(28);
        $sheet->getColumnDimension('B')->setWidth(24);
        $sheet->getColumnDimension('C')->setWidth(24);
        $sheet->getColumnDimension('D')->setWidth(24);
    }

    private function periodeText(array $meta): string
    {
        $tahun = $meta['tahun'] ?? '';
        $bulan = $meta['bulan'] ?? '';
        $tanggal = $meta['tanggal'] ?? '';

        if ($tahun === '' || $tahun === null) {
            return '-';
        }

        if ($bulan !== '' && $bulan !== null) {
            return $tahun.'-'.$bulan;
        }

        if ($tanggal !== '' && $tanggal !== null) {
            return $tahun.'-'.$tanggal;
        }

        return (string) $tahun;
    }

    /**
     * Ambil nilai skalar di akar payload (mis. total_aset) sebagai ringkasan.
     *
     * @return array<string,mixed>
     */
    private function rootTotals(array $payload): array
    {
        $totals = [];

        foreach ($payload as $key => $value) {
            if (in_array($key, self::META_KEYS, true)) {
                continue;
            }

            if (is_scalar($value) || $value === null) {
                $totals[$this->humanize($key)] = $value;
            }
        }

        return $totals;
    }

    /**
     * @return list<array<string,mixed>>
     */
    private function flattenPayload(array $payload): array
    {
        $rows = [];
        $this->walk($payload, 0, $rows, true);

        return $rows;
    }

    private function walk(mixed $node, int $level, array &$rows, bool $isRoot = false): void
    {
        if (! is_array($node)) {
            return;
        }

        if ($this->isList($node)) {
            if ($this->listIsScalar($node)) {
                if ($node !== []) {
                    $rows[] = ['level' => $level, 'nilai' => $this->stringify($node)];
                }

                return;
            }

            foreach ($node as $child) {
                $this->walk($child, $level, $rows);
            }

            return;
        }

        $scalars = [];
        $children = [];

        foreach ($node as $key => $value) {
            if ($isRoot && in_array($key, self::META_KEYS, true)) {
                continue;
            }

            if (is_array($value)) {
                $children[$key] = $value;
            } elseif (is_object($value)) {
                $children[$key] = (array) $value;
            } else {
                $scalars[$key] = $value;
            }
        }

        if ($scalars !== []) {
            $rows[] = array_merge(['level' => $level], $scalars);
        }

        foreach ($children as $child) {
            if ($this->isList($child)) {
                if ($this->listIsScalar($child)) {
                    if ($child !== []) {
                        $rows[] = ['level' => $level, 'nilai' => $this->stringify($child)];
                    }
                } else {
                    foreach ($child as $item) {
                        $this->walk($item, $level + ($isRoot ? 0 : 1), $rows);
                    }
                }

                continue;
            }

            if ($child === []) {
                continue;
            }

            $this->walk($child, $level + 1, $rows);
        }
    }

    /**
     * @param  list<array<string,mixed>>  $rows
     */
    private function writeTable(Worksheet $sheet, array $rows): void
    {
        if ($rows === []) {
            $sheet->setCellValue('A1', 'Tidak ada data untuk laporan ini.');
            $sheet->getStyle('A1')->getFont()->setItalic(true);

            return;
        }

        $keys = [];
        foreach ($rows as $row) {
            foreach (array_keys($row) as $key) {
                $keys[$key] = true;
            }
        }

        $keys = array_keys($keys);
        usort($keys, function (string $a, string $b): int {
            if ($a === 'level') {
                return -1;
            }
            if ($b === 'level') {
                return 1;
            }

            return strcmp($a, $b);
        });

        $headers = array_map(fn (string $key) => $this->humanize($key), $keys);
        $sheet->fromArray($headers, null, 'A1');

        $headerRange = 'A1:'.Coordinate::stringFromColumnIndex(count($keys)).'1';
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE5E7EB');
        $sheet->getStyle($headerRange)->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle($headerRange)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);

        $numericColumns = array_fill_keys($keys, true);
        $maxLength = array_fill_keys($keys, 0);
        $rowNumber = 2;

        foreach ($rows as $row) {
            $column = 1;

            foreach ($keys as $key) {
                $value = $row[$key] ?? null;
                $coordinate = Coordinate::stringFromColumnIndex($column).$rowNumber;

                if ($key === 'level') {
                    $sheet->setCellValueExplicit($coordinate, (string) $value, DataType::TYPE_STRING);
                } elseif (is_int($value) || is_float($value)) {
                    $sheet->setCellValueExplicit($coordinate, $value, DataType::TYPE_NUMERIC);
                } elseif (is_bool($value)) {
                    $sheet->setCellValueExplicit($coordinate, $value ? 'Ya' : 'Tidak', DataType::TYPE_STRING);
                } elseif ($value === null) {
                    $sheet->setCellValue($coordinate, '');
                } else {
                    $sheet->setCellValueExplicit($coordinate, (string) $value, DataType::TYPE_STRING);
                }

                if (! is_int($value) && ! is_float($value)) {
                    $numericColumns[$key] = false;
                }

                $maxLength[$key] = max($maxLength[$key], mb_strlen((string) $value));
                $column++;
            }

            $rowNumber++;
        }

        $lastColumn = Coordinate::stringFromColumnIndex(count($keys));
        $lastRow = max(1, $rowNumber - 1);

        $sheet->getStyle("A1:{$lastColumn}{$lastRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);

        foreach ($keys as $index => $key) {
            $letter = Coordinate::stringFromColumnIndex($index + 1);

            if ($numericColumns[$key] && $key !== 'level') {
                $sheet->getStyle("{$letter}2:{$letter}{$lastRow}")
                    ->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle("{$letter}2:{$letter}{$lastRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }

            $width = $key === 'level'
                ? 8
                : min(max(12, ($maxLength[$key] ?? 0) + 2), 45);

            $sheet->getColumnDimension($letter)->setWidth($width);
        }

        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:{$lastColumn}{$lastRow}");
    }

    private function isList(array $value): bool
    {
        return array_keys($value) === range(0, count($value) - 1);
    }

    private function listIsScalar(array $list): bool
    {
        foreach ($list as $item) {
            if (is_array($item) || is_object($item)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<mixed>  $value
     */
    private function stringify(array $value): string
    {
        $parts = array_map(function ($item) {
            if (is_bool($item)) {
                return $item ? 'Ya' : 'Tidak';
            }

            return (string) $item;
        }, $value);

        return implode(', ', $parts);
    }

    private function humanize(string $key): string
    {
        return ucwords(str_replace(['_', '.'], ' ', $key));
    }
}
