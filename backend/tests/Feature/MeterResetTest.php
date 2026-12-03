<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\InstallationPackage;
use App\Models\InstallationTicket;
use App\Models\MeterReading;
use App\Models\MeterReset;
use App\Models\MonthlyBill;
use App\Models\Setting;
use App\Models\User;
use App\Models\WaterTariffBlock;
use App\Services\BillingService;
use App\Services\BillRecalculationService;
use App\Services\MeterResetService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Regresi fitur reset / ganti meteran + baseline meter awal.
 *
 * Fokus:
 *   - baseline `startMeterForPeriod()` (reset periode ini, reset lalu, normal),
 *   - idempotensi tagihan per segmen di BillingService,
 *   - konversi tagihan normal -> lama di MeterResetService,
 *   - bug gap: bulan terlewat tidak boleh membuat pemakaian membengkak.
 */
class MeterResetTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teknisi;

    private InstallationPackage $package;

    private InstallationTicket $ticket;

    private Customer $customer;

    private BillingService $billing;

    private MeterResetService $resets;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin-reset@pdam.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $this->teknisi = User::create([
            'name' => 'Teknisi Test',
            'email' => 'teknisi-reset@pdam.test',
            'password' => Hash::make('password'),
            'role' => 'teknisi',
        ]);

        Setting::create([
            'key' => 'sop',
            'toleransi_tunggakan' => 26,
            'batas_tagihan' => 3,
        ]);

        $this->package = InstallationPackage::create([
            'name' => 'Warga Test',
            'installation_fee' => 1_500_000,
            'monthly_abodemen' => 10_000,
            'late_penalty' => 10_000,
        ]);

        // Blok inklusif seperti data produksi: 1-10 @ 3.500, 11-.. @ 4.000.
        WaterTariffBlock::insert([
            ['package_id' => $this->package->id, 'usage_min_m3' => 1, 'usage_max_m3' => 10, 'price_per_m3' => 3_500, 'created_at' => now(), 'updated_at' => now()],
            ['package_id' => $this->package->id, 'usage_min_m3' => 11, 'usage_max_m3' => 100_000, 'price_per_m3' => 4_000, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->ticket = InstallationTicket::create([
            'package_id' => $this->package->id,
            'user_id' => $this->teknisi->id,
            'applicant_name' => 'Pelanggan Reset',
            'nik' => '3300000000000099',
            'address' => 'Jl. Test Reset',
            'lat' => -7.797068,
            'lng' => 110.370529,
            'status' => 'completed',
            'created_by' => $this->admin->id,
        ]);

        $this->customer = Customer::create([
            'ticket_id' => $this->ticket->id,
            'user_id' => $this->teknisi->id,
            'customer_code' => 'PDAM-TEST-RESET-01',
            'initial_meter_reading' => 0,
            'activated_at' => now(),
        ]);

        $this->billing = new BillingService;
        $this->resets = new MeterResetService($this->billing);
    }

    private function recordReading(int $year, int $month, float $value): MeterReading
    {
        return MeterReading::create([
            'customer_id' => $this->customer->id,
            'recorded_by' => $this->teknisi->id,
            'reading_year' => $year,
            'reading_month' => $month,
            'meter_value' => $value,
            'photo_url' => null,
            'recorded_at' => Carbon::create($year, $month, 3, 10, 0, 0),
        ]);
    }

    private function createBill(int $year, int $month, array $attributes = []): MonthlyBill
    {
        return MonthlyBill::create(array_merge([
            'customer_id' => $this->customer->id,
            'billing_period_year' => $year,
            'billing_period_month' => $month,
            'meter_segment' => 'normal',
            'meter_reading_start' => 0,
            'meter_reading_end' => 0,
            'usage_m3' => 0,
            'usage_charge' => 0,
            'abodemen' => 0,
            'penalty_amount' => 0,
            'total_amount' => 0,
            'status' => 'paid',
            'due_date' => '2026-01-27',
        ], $attributes));
    }

    private function createReset(int $year, int $month, float $previous, float $oldFinal, float $newStart): MeterReset
    {
        return MeterReset::create([
            'customer_id' => $this->customer->id,
            'period_year' => $year,
            'period_month' => $month,
            'previous_meter_value' => $previous,
            'old_meter_final' => $oldFinal,
            'new_meter_start' => $newStart,
            'reason' => 'Meter rusak',
            'created_by' => $this->admin->id,
        ]);
    }

    // ---------------------------------------------------------------------
    // startMeterForPeriod(): 3 cabang baseline
    // ---------------------------------------------------------------------

    #[Test]
    public function start_meter_memakai_new_meter_start_saat_reset_di_periode_yang_sama(): void
    {
        $this->createReset(2026, 10, previous: 100, oldFinal: 121, newStart: 5);

        $this->assertEqualsWithDelta(
            5.0,
            $this->resets->startMeterForPeriod($this->customer, 2026, 10),
            0.0001
        );
    }

    #[Test]
    public function start_meter_memakai_new_meter_start_saat_reset_periode_lalu_belum_ada_bacaan_baru(): void
    {
        // Reset September, bacaan September = angka akhir meter lama (belum
        // ada bacaan meter baru sesudahnya).
        $this->createReset(2026, 9, previous: 84, oldFinal: 100, newStart: 0);
        $this->recordReading(2026, 9, 100);

        $this->assertEqualsWithDelta(
            0.0,
            $this->resets->startMeterForPeriod($this->customer, 2026, 10),
            0.0001
        );
    }

    #[Test]
    public function start_meter_memakai_meter_terakhir_saat_tidak_ada_reset(): void
    {
        $this->createBill(2026, 9, [
            'meter_reading_start' => 84,
            'meter_reading_end' => 100,
            'usage_m3' => 16,
            'usage_charge' => 64_000,
            'abodemen' => 10_000,
            'total_amount' => 74_000,
        ]);
        $this->recordReading(2026, 9, 100);

        $this->assertEqualsWithDelta(
            100.0,
            $this->resets->startMeterForPeriod($this->customer, 2026, 10),
            0.0001
        );
    }

    #[Test]
    public function start_meter_memakai_bacaan_terakhir_saat_reset_periode_lalu_sudah_ada_bacaan_baru(): void
    {
        $this->createReset(2026, 8, previous: 84, oldFinal: 100, newStart: 0);
        $this->recordReading(2026, 8, 100); // penutup meter lama
        $this->recordReading(2026, 9, 15);  // bacaan meter baru

        $this->assertEqualsWithDelta(
            15.0,
            $this->resets->startMeterForPeriod($this->customer, 2026, 10),
            0.0001
        );
    }

    #[Test]
    public function start_meter_tetap_benar_walau_ada_bulan_yang_terlewat(): void
    {
        // Mei berakhir di 100, Juni tidak dicatat, Juli 130.
        // Baseline Juli harus 100 (bukan initial_meter_reading 0) sehingga
        // pemakaian 30, bukan 130.
        $this->createBill(2026, 5, [
            'meter_reading_start' => 84,
            'meter_reading_end' => 100,
            'usage_m3' => 16,
            'usage_charge' => 64_000,
            'abodemen' => 10_000,
            'total_amount' => 74_000,
        ]);
        $this->recordReading(2026, 5, 100);

        $this->assertEqualsWithDelta(
            100.0,
            $this->resets->startMeterForPeriod($this->customer, 2026, 7),
            0.0001
        );

        $this->recordReading(2026, 7, 130);
        $bill = $this->billing->generateForCustomer($this->customer, 2026, 7);

        $this->assertEqualsWithDelta(100.0, (float) $bill->meter_reading_start, 0.0001);
        $this->assertEqualsWithDelta(30.0, (float) $bill->usage_m3, 0.0001);
    }

    #[Test]
    public function daftar_input_meter_mengirim_meter_awal_dari_bulan_terakhir_yang_ada(): void
    {
        Sanctum::actingAs($this->admin, ['*']);

        // Mei berakhir di 100, Juni tidak dicatat.
        $this->createBill(2026, 5, [
            'meter_reading_start' => 84,
            'meter_reading_end' => 100,
            'usage_m3' => 16,
            'usage_charge' => 64_000,
            'abodemen' => 10_000,
            'total_amount' => 74_000,
        ]);
        $this->recordReading(2026, 5, 100);

        $res = $this->getJson('/api/meter-readings/pending?month=7&year=2026')
            ->assertOk();

        $row = collect($res->json('data'))->firstWhere('id', $this->customer->id);

        $this->assertNotNull($row, 'Pelanggan harus muncul karena Juli belum dicatat.');
        $this->assertEqualsWithDelta(100.0, (float) $row['meter_start_value'], 0.0001);
    }

    #[Test]
    public function daftar_input_meter_memakai_meter_baru_setelah_reset(): void
    {
        Sanctum::actingAs($this->admin, ['*']);

        // Reset September: meter lama ditutup di 121, meter baru mulai 0.
        $this->createReset(2026, 9, previous: 100, oldFinal: 121, newStart: 0);
        $this->recordReading(2026, 9, 121);

        $res = $this->getJson('/api/meter-readings/pending?month=9&year=2026')
            ->assertOk();

        $row = collect($res->json('data'))->firstWhere('id', $this->customer->id);

        $this->assertNotNull($row, 'Pelanggan yang sudah reset harus tetap muncul untuk input meter baru.');
        $this->assertEqualsWithDelta(0.0, (float) $row['meter_start_value'], 0.0001);
    }

    // ---------------------------------------------------------------------
    // performReset(): konversi tagihan normal -> lama
    // ---------------------------------------------------------------------

    #[Test]
    public function perform_reset_mengubah_tagihan_normal_menjadi_lama_tanpa_dobel(): void
    {
        // Meter Agustus berakhir di 100 (jadi baseline September = 100).
        $this->createBill(2026, 8, [
            'meter_reading_start' => 84,
            'meter_reading_end' => 100,
            'usage_m3' => 16,
            'usage_charge' => 64_000,
            'abodemen' => 10_000,
            'total_amount' => 74_000,
        ]);
        $this->recordReading(2026, 9, 121);

        // Tagihan normal September sudah terlanjur dibuat sebelum reset.
        $normal = $this->createBill(2026, 9, [
            'meter_reading_start' => 100,
            'meter_reading_end' => 121,
            'usage_m3' => 21,
            'usage_charge' => 84_000,
            'abodemen' => 10_000,
            'total_amount' => 94_000,
            'status' => 'unpaid',
            'due_date' => '2026-10-27',
        ]);

        $result = $this->resets->performReset(
            $this->customer,
            2026,
            9,
            null,
            0,
            'Meter rusak',
            $this->admin->id,
        );

        $reset = $result['reset'];
        $bill = $result['bill'];

        $this->assertEqualsWithDelta(100.0, (float) $reset->previous_meter_value, 0.0001);
        $this->assertEqualsWithDelta(121.0, (float) $reset->old_meter_final, 0.0001);
        $this->assertEqualsWithDelta(0.0, (float) $reset->new_meter_start, 0.0001);

        // Satu tagihan saja untuk periode ini: baris normal tadi DIKONVERSI.
        $bills = MonthlyBill::where('customer_id', $this->customer->id)
            ->where('billing_period_year', 2026)
            ->where('billing_period_month', 9)
            ->get();

        $this->assertCount(1, $bills);
        $this->assertSame($normal->id, $bill->id);

        $this->assertSame('lama', $bill->meter_segment);
        $this->assertSame($reset->id, $bill->meter_reset_id);
        $this->assertEqualsWithDelta(100.0, (float) $bill->meter_reading_start, 0.0001);
        $this->assertEqualsWithDelta(121.0, (float) $bill->meter_reading_end, 0.0001);
        $this->assertEqualsWithDelta(21.0, (float) $bill->usage_m3, 0.0001);
        $this->assertEqualsWithDelta(84_000.0, (float) $bill->usage_charge, 0.0001);
        $this->assertEqualsWithDelta(0.0, (float) $bill->abodemen, 0.0001);
        $this->assertEqualsWithDelta(0.0, (float) $bill->penalty_amount, 0.0001);
        $this->assertEqualsWithDelta(84_000.0, (float) $bill->total_amount, 0.0001);
    }

    #[Test]
    public function perform_reset_menolak_reset_kedua_pada_periode_yang_sama(): void
    {
        $this->recordReading(2026, 9, 121);
        $this->createReset(2026, 9, previous: 100, oldFinal: 121, newStart: 0);

        $this->expectException(\RuntimeException::class);

        $this->resets->performReset($this->customer, 2026, 9, null, 0, 'Rusak lagi', $this->admin->id);
    }

    #[Test]
    public function hitung_ulang_menolak_tagihan_baru_saat_angka_meter_baru_belum_dicatat(): void
    {
        $this->createReset(2026, 9, previous: 100, oldFinal: 121, newStart: 0);
        $this->recordReading(2026, 9, 121);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Angka meter baru untuk periode ini belum dicatat.');

        app(BillRecalculationService::class)
            ->recalculateForCustomer($this->customer, 2026, 9);
    }

    #[Test]
    public function generate_menolak_tagihan_baru_saat_angka_meter_baru_belum_dicatat(): void
    {
        // Reset menutup meter lama di 121, tetapi baris meter periode ini
        // masih berisi angka penutup (bukan angka meter baru).
        $this->createReset(2026, 9, previous: 100, oldFinal: 121, newStart: 0);
        $this->recordReading(2026, 9, 121);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Angka meter baru untuk periode ini belum dicatat.');

        $this->billing->generateForCustomer($this->customer, 2026, 9);
    }

    #[Test]
    public function generate_mengizinkan_meter_baru_nol_saat_meter_lama_juga_berakhir_nol(): void
    {
        // new_meter_start == old_meter_final == 0: bacaan 0 adalah meter baru
        // yang sah (pemakaian 0), bukan angka penutup meter lama.
        $this->createReset(2026, 9, previous: 0, oldFinal: 0, newStart: 0);
        $this->recordReading(2026, 9, 0);

        $bill = $this->billing->generateForCustomer($this->customer, 2026, 9);

        $this->assertSame('baru', $bill->meter_segment);
        $this->assertEqualsWithDelta(0.0, (float) $bill->usage_m3, 0.0001);
    }

    #[Test]
    public function generate_lewat_controller_menolak_saat_meter_baru_belum_dicatat(): void
    {
        Sanctum::actingAs($this->admin, ['*']);

        $this->createReset(2026, 9, previous: 100, oldFinal: 121, newStart: 0);
        $this->recordReading(2026, 9, 121);

        $response = $this->postJson('/api/bills/generate', ['month' => 9, 'year' => 2026])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertStringContainsString(
            'angka meter barunya belum dicatat',
            (string) $response->json('data.message')
        );
    }

    // ---------------------------------------------------------------------
    // Halaman Data Pemakaian (usage)
    // ---------------------------------------------------------------------

    #[Test]
    public function usage_periode_berikutnya_memakai_meter_baru_saat_bacaan_baru_belum_dicatat(): void
    {
        Sanctum::actingAs($this->admin, ['*']);

        // Reset September: meter lama ditutup di 121, meter baru mulai 0.
        $this->recordReading(2026, 9, 121);
        $this->resets->performReset(
            $this->customer,
            2026,
            9,
            null,
            0,
            'Meter rusak',
            $this->admin->id,
        );

        // Oktober belum dicatat. Meter awal yang ditampilkan HARUS 0
        // (meter baru), bukan 121 (angka akhir meter lama).
        $res = $this->getJson('/api/monthly-bills/usage?month=10&year=2026')
            ->assertOk();

        $row = collect($res->json('data'))->firstWhere('id', $this->customer->id);

        $this->assertNotNull($row);
        $this->assertEqualsWithDelta(0.0, (float) $row['meter_awal'], 0.0001);
        $this->assertNull($row['meter_akhir']);
    }

    #[Test]
    public function usage_periode_reset_mengirim_tagihan_lama_dan_baru_terpisah(): void
    {
        Sanctum::actingAs($this->admin, ['*']);

        // Agustus berakhir di 100 -> baseline meter lama September = 100.
        $this->createBill(2026, 8, [
            'meter_reading_start' => 84,
            'meter_reading_end' => 100,
            'usage_m3' => 16,
            'usage_charge' => 64_000,
            'abodemen' => 10_000,
            'total_amount' => 74_000,
        ]);
        $this->recordReading(2026, 8, 100);

        // Reset September: lama 100 -> 121, baru mulai 0.
        $this->recordReading(2026, 9, 121);
        $this->resets->performReset(
            $this->customer,
            2026,
            9,
            null,
            0,
            'Meter rusak',
            $this->admin->id,
        );

        // Meter baru bulan September dicatat 32 dan tagihan `baru` dibuat.
        MeterReading::where('customer_id', $this->customer->id)
            ->where('reading_year', 2026)
            ->where('reading_month', 9)
            ->update(['meter_value' => 32]);
        $this->billing->generateForCustomer($this->customer, 2026, 9);

        $res = $this->getJson('/api/monthly-bills/usage?month=9&year=2026')
            ->assertOk();

        $row = collect($res->json('data'))->firstWhere('id', $this->customer->id);

        $this->assertNotNull($row);
        $this->assertTrue($row['is_reset']);
        $this->assertSame('baru', $row['meter_segment']);

        // Baris utama = tagihan meter baru.
        $this->assertEqualsWithDelta(0.0, (float) $row['meter_awal'], 0.0001);
        $this->assertEqualsWithDelta(32.0, (float) $row['meter_akhir'], 0.0001);

        // Ringkasan meter lama & meter baru dikirim terpisah.
        $this->assertSame('lama', $row['lama_bill']['meter_segment']);
        $this->assertEqualsWithDelta(100.0, (float) $row['lama_bill']['meter_awal'], 0.0001);
        $this->assertEqualsWithDelta(121.0, (float) $row['lama_bill']['meter_akhir'], 0.0001);

        $this->assertSame('baru', $row['baru_bill']['meter_segment']);
        $this->assertEqualsWithDelta(0.0, (float) $row['baru_bill']['meter_awal'], 0.0001);
        $this->assertEqualsWithDelta(32.0, (float) $row['baru_bill']['meter_akhir'], 0.0001);

        // Nilai reset untuk catatan cetak.
        $this->assertEqualsWithDelta(100.0, (float) $row['reset_lama_start'], 0.0001);
        $this->assertEqualsWithDelta(121.0, (float) $row['reset_lama_end'], 0.0001);
        $this->assertEqualsWithDelta(0.0, (float) $row['reset_baru_start'], 0.0001);
        $this->assertEqualsWithDelta(32.0, (float) $row['reset_baru_end'], 0.0001);
    }

    // ---------------------------------------------------------------------
    // BillingService: idempotensi per segmen
    // ---------------------------------------------------------------------

    #[Test]
    public function generate_tagihan_idempoten_per_segmen_dan_tidak_dobel(): void
    {
        // Bulan sebelumnya lunas, jadi tidak ada denda.
        $this->createBill(2026, 8, [
            'meter_reading_start' => 84,
            'meter_reading_end' => 100,
            'usage_m3' => 16,
            'usage_charge' => 64_000,
            'abodemen' => 10_000,
            'total_amount' => 74_000,
        ]);
        $this->recordReading(2026, 9, 121);

        // Panggil dua kali: tetap satu tagihan `normal`, nilai sama.
        $first = $this->billing->generateForCustomer($this->customer, 2026, 9);
        $second = $this->billing->generateForCustomer($this->customer, 2026, 9);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, MonthlyBill::where('customer_id', $this->customer->id)
            ->where('billing_period_year', 2026)
            ->where('billing_period_month', 9)
            ->where('meter_segment', 'normal')
            ->count());

        $this->assertEqualsWithDelta(100.0, (float) $second->meter_reading_start, 0.0001);
        $this->assertEqualsWithDelta(121.0, (float) $second->meter_reading_end, 0.0001);
        $this->assertEqualsWithDelta(84_000.0, (float) $second->usage_charge, 0.0001);
        $this->assertEqualsWithDelta(94_000.0, (float) $second->total_amount, 0.0001);

        // Reset -> tagihan normal tadi menjadi `lama`.
        $resetResult = $this->resets->performReset(
            $this->customer,
            2026,
            9,
            null,
            0,
            'Meter rusak',
            $this->admin->id,
        );
        $lamaId = $resetResult['bill']->id;

        // Bacaan meter baru masuk, lalu generate tagihan `baru` dua kali.
        MeterReading::where('customer_id', $this->customer->id)
            ->where('reading_year', 2026)
            ->where('reading_month', 9)
            ->update(['meter_value' => 32]);

        $baru1 = $this->billing->generateForCustomer($this->customer, 2026, 9);
        $baru2 = $this->billing->generateForCustomer($this->customer, 2026, 9);

        $this->assertSame($baru1->id, $baru2->id);
        $this->assertSame('baru', $baru2->meter_segment);
        $this->assertEqualsWithDelta(0.0, (float) $baru2->meter_reading_start, 0.0001);
        $this->assertEqualsWithDelta(32.0, (float) $baru2->meter_reading_end, 0.0001);
        $this->assertEqualsWithDelta(128_000.0, (float) $baru2->usage_charge, 0.0001);
        $this->assertEqualsWithDelta(138_000.0, (float) $baru2->total_amount, 0.0001);
        $this->assertSame($resetResult['reset']->id, $baru2->meter_reset_id);

        // Periode yang sama: tepat dua tagihan (lama + baru), tidak dobel.
        $this->assertSame(1, MonthlyBill::where('customer_id', $this->customer->id)
            ->where('billing_period_year', 2026)
            ->where('billing_period_month', 9)
            ->where('meter_segment', 'lama')
            ->count());
        $this->assertSame(1, MonthlyBill::where('customer_id', $this->customer->id)
            ->where('billing_period_year', 2026)
            ->where('billing_period_month', 9)
            ->where('meter_segment', 'baru')
            ->count());

        // Tagihan meter lama tidak ikut berubah saat tagihan baru dibuat.
        $lama = MonthlyBill::find($lamaId);
        $this->assertSame('lama', $lama->meter_segment);
        $this->assertEqualsWithDelta(84_000.0, (float) $lama->total_amount, 0.0001);
    }
}
