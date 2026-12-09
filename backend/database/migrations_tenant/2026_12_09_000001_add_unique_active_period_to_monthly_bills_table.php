<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Satu pelanggan hanya boleh punya SATU tagihan aktif per periode per
     * segmen meter.
     *
     * Kenapa memakai functional unique index, bukan unique biasa?
     *
     * Tabel ini memakai soft delete. MySQL menganggap NULL berbeda satu sama
     * lain, jadi unique index yang menyertakan `deleted_at` tidak akan
     * menahan baris aktif (deleted_at = NULL). Ekspresi di bawah menghasilkan
     * NULL untuk baris yang sudah dihapus, sehingga:
     *   - baris aktif punya kunci unik yang sama -> duplikat ditolak;
     *   - baris terhapus punya kunci NULL -> boleh banyak (histori aman).
     *
     * Segmen `normal`, `lama`, dan `baru` tetap boleh berdampingan karena
     * reset meter memang menghasilkan dua tagihan untuk periode yang sama.
     *
     * CATATAN: MySQL 8.0 menolak generated column yang membaca `customer_id`
     * (kolom dengan foreign key ON DELETE CASCADE) lewat `ALTER TABLE ...
     * ADD ... AS (...)`. Functional index dengan ekspresi yang sama justru
     * diterima, jadi dipakai cara ini. Diuji di MySQL 8.0.30.
     */
    public function up(): void
    {
        $duplikat = DB::table('monthly_bills')
            ->selectRaw('customer_id, billing_period_year, billing_period_month, meter_segment, COUNT(*) as jumlah')
            ->whereNull('deleted_at')
            ->groupBy('customer_id', 'billing_period_year', 'billing_period_month', 'meter_segment')
            ->havingRaw('COUNT(*) > 1')
            ->limit(5)
            ->get();

        if ($duplikat->isNotEmpty()) {
            $daftar = $duplikat
                ->map(fn ($row) => "customer={$row->customer_id} periode={$row->billing_period_year}-{$row->billing_period_month} segmen={$row->meter_segment} ({$row->jumlah} baris)")
                ->implode('; ');

            throw new RuntimeException(
                'Tidak bisa memasang unique index tagihan: masih ada tagihan aktif ganda. '
                .'Bersihkan duplikat berikut lalu jalankan ulang migrasi. '.$daftar
            );
        }

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX monthly_bills_active_period_unique
            ON monthly_bills ((
                IF(
                    deleted_at IS NULL,
                    CONCAT(customer_id, ':', billing_period_year, ':', billing_period_month, ':', meter_segment),
                    NULL
                )
            ))
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP INDEX monthly_bills_active_period_unique ON monthly_bills');
    }
};
