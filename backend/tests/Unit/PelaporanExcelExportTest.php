<?php

namespace Tests\Unit;

use App\Services\PelaporanExcelExport;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PelaporanExcelExportTest extends TestCase
{
    #[Test]
    public function payload_bertingkat_ditulis_sebagai_baris_berlevel(): void
    {
        $body = [
            'title' => 'Neraca',
            'meta' => ['tahun' => 2026, 'bulan' => '12', 'jenis_laporan' => 'neraca'],
            'payload' => [
                'lembaga' => ['nama' => 'BUMDes Test'],
                'items' => [
                    [
                        'lev1' => 1,
                        'nama_lev1' => 'ASET',
                        'total_saldo_lev1' => 1000,
                        'akunLevel2' => [
                            [
                                'lev2' => 1,
                                'nama_lev2' => 'Aset Lancar',
                                'akunLevel3' => [
                                    ['kode_akun' => '1.1.01.01', 'total_saldo' => 500],
                                ],
                            ],
                        ],
                    ],
                ],
                'total_aset' => 1000,
            ],
        ];

        $spreadsheet = (new PelaporanExcelExport)->build($body);
        $sheet = $spreadsheet->getSheetByName('Data');

        $this->assertNotNull($sheet);
        $this->assertSame('Level', $sheet->getCell('A1')->getValue());
        $this->assertGreaterThanOrEqual(4, $sheet->getHighestRow());

        $isi = [];
        for ($row = 2; $row <= $sheet->getHighestRow(); $row++) {
            $isi[] = $sheet->getCell('A'.$row)->getValue();
        }

        $this->assertContains('0', $isi, 'Baris level 1 harus ada.');
        $this->assertContains('1', $isi, 'Baris level 2 harus ada.');
        $this->assertContains('2', $isi, 'Baris level 3 harus ada.');

        $this->assertNotNull($spreadsheet->getSheetByName('Info'));
    }

    #[Test]
    public function nilai_teks_yang_mirip_formula_tetap_disimpan_sebagai_teks(): void
    {
        $body = [
            'title' => 'Daftar Pelanggan',
            'meta' => ['tahun' => 2026, 'jenis_laporan' => 'daftar_pelanggan'],
            'payload' => [
                'items' => [
                    ['nama' => '=1+1', 'nilai' => 10],
                ],
            ],
        ];

        $spreadsheet = (new PelaporanExcelExport)->build($body);
        $sheet = $spreadsheet->getSheetByName('Data');

        $kolomNama = null;
        $kolomTerakhir = Coordinate::columnIndexFromString($sheet->getHighestColumn());
        for ($column = 1; $column <= $kolomTerakhir; $column++) {
            $letter = Coordinate::stringFromColumnIndex($column);
            if ($sheet->getCell($letter.'1')->getValue() === 'Nama') {
                $kolomNama = $letter;
                break;
            }
        }

        $this->assertNotNull($kolomNama, 'Kolom Nama harus ada.');
        $cell = $sheet->getCell($kolomNama.'2');
        $this->assertSame(DataType::TYPE_STRING, $cell->getDataType());
        $this->assertSame('=1+1', $cell->getValue());
    }
}
