<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PelaporanExportExcelTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@export-excel.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        Sanctum::actingAs($admin, ['*'], 'sanctum');

        return $admin;
    }

    #[Test]
    public function export_excel_menghasilkan_berkas_xlsx_yang_valid(): void
    {
        $this->admin();

        $response = $this->post('/api/pelaporan/excel', [
            'tahun' => 2026,
            'bulan' => '12',
            'nama_laporan' => 'daftar_pelanggan',
        ]);

        $response->assertOk();
        $response->assertHeader(
            'content-type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );

        $this->assertStringContainsString(
            'laporan-daftar-pelanggan-2026-12.xlsx',
            (string) $response->headers->get('content-disposition')
        );

        $isi = $response->streamedContent();

        $this->assertNotSame('', $isi, 'Berkas Excel tidak boleh kosong.');
        $this->assertStringStartsWith('PK', $isi, 'XLSX adalah arsip ZIP; magic bytes harus PK.');
    }

    #[Test]
    public function export_excel_menolak_permintaan_tanpa_jenis_laporan(): void
    {
        $this->admin();

        $this->postJson('/api/pelaporan/excel', [
            'tahun' => 2026,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['nama_laporan']);
    }
}
