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

    #[Test]
    public function export_excel_mengembalikan_501_bukan_json_200(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@export-excel.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        Sanctum::actingAs($admin, ['*'], 'sanctum');

        $this->postJson('/api/pelaporan/excel', [
            'tahun' => 2026,
            'bulan' => '12',
            'nama_laporan' => 'neraca',
        ])
            ->assertStatus(501)
            ->assertJson([
                'success' => false,
                'message' => 'Ekspor Excel laporan belum tersedia. Gunakan Preview lalu simpan sebagai PDF.',
            ]);
    }
}
