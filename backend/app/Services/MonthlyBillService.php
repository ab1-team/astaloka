<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\InstallationPackage;
use App\Models\MeterReading;
use App\Models\MeterReset;
use App\Models\MonthlyBill;
use Carbon\Carbon;

class MonthlyBillService
{
    public function generate()
    {
        $now = now();
        $bulan = $now->month;
        $tahun = $now->year;

        // CEGAH GENERATE DOBEL. Tagihan segmen `lama` (penutup meter lama)
        // sengaja tidak dihitung: periode yang sudah direset tetap boleh
        // digenerate tagihan `baru`-nya.
        $exists = MonthlyBill::where('billing_period_month', $bulan)
            ->where('billing_period_year', $tahun)
            ->where('meter_segment', '!=', 'lama')
            ->exists();

        if ($exists) {
            return [
                'status' => false,
                'message' => 'Tagihan bulan ini sudah pernah digenerate',
            ];
        }

        // VALIDASI METER
        $totalCustomer = Customer::count();

        $totalReading = MeterReading::where('reading_month', $bulan)
            ->where('reading_year', $tahun)
            ->count();

        if ($totalReading < $totalCustomer) {
            return [
                'status' => false,
                'message' => 'Masih ada pelanggan yang belum dicatat meternya',
            ];
        }

        $readings = MeterReading::where('reading_month', $bulan)
            ->where('reading_year', $tahun)
            ->get();

        // Reset meter menutup meter lama pada periode ini dan menyisakan
        // angka penutup di `meter_readings`. Tagihan `baru` baru boleh
        // dibuat setelah angka meter baru dicatat. Tolak sebelum loop supaya
        // tidak ada tagihan yang terlanjur dibuat sebagian.
        $periodResets = MeterReset::where('period_year', $tahun)
            ->where('period_month', $bulan)
            ->get()
            ->keyBy('customer_id');

        foreach ($readings as $reading) {
            $reset = $periodResets->get($reading->customer_id);

            if ($reset
                && abs((float) $reset->new_meter_start - (float) $reset->old_meter_final) >= 0.0001
                && abs((float) $reading->meter_value - (float) $reset->old_meter_final) < 0.0001) {
                return [
                    'status' => false,
                    'message' => 'Masih ada pelanggan yang sudah reset meter tetapi angka meter barunya belum dicatat. Catat dulu meter baru sebelum generate tagihan.',
                ];
            }
        }

        $count = 0;
        $billing = app(BillingService::class);

        foreach ($readings as $reading) {
            $customer = Customer::with('ticket.package')->find($reading->customer_id);

            if (! $customer || ! $customer->ticket || ! $customer->ticket->package) {
                continue;
            }

            // Satu jalur dengan input pemakaian: menghormati reset meter,
            // menghitung meter awal dari bacaan terakhir yang diketahui, dan
            // idempoten per segmen (normal/baru).
            $billing->generateForCustomer($customer, $tahun, $bulan);

            $count++;
        }

        return [
            'status' => true,
            'message' => 'Tagihan berhasil digenerate',
            'total_generated' => $count,
        ];
    }

    /**
     * Hitung biaya pemakaian.
     *
     * RUMUSNYA FLAT: `pemakaian × harga paket per m³` -- sama dengan
     * aplikasi LAMA (dibuktikan dari 25.569 baris pemakaian yang dihitung
     * aplikasi di `pamsides_dump.usages`, di mana rumus flat cocok 25.540
     * baris (99,89%) sedangkan rumus progresif hanya 11.832 baris (46,27%)).
     *
     * Blok tarif dipakai untuk MEMILIH harga per m³, bukan untuk membagi
     * pemakaian jadi beberapa bagian dengan harga berbeda. Blok pertama
     * yang batas atasnya (inklusif) sudah >= pemakaian yang dipakai.
     *
     * CATATAN KONSISTENSI: rumus ini memanggil
     * `BillingService::calculateUsageCharge()` -- bukan menyalin logikanya.
     * Dulu logika ini ditulis ulang (disalin) di sini, dan dua salinan itu
     * bisa saja berbeda satu rupiah tanpa ada yang sadar. Sekarang ada
     * SATU tempat yang menentukan rumusnya, jadi "tagihan berbeda antar
     * lokasi" tidak mungkin terjadi karena salinan yang tidak sinkron.
     */
    private function calculateTariff($usage, InstallationPackage $package): float
    {
        return app(BillingService::class)->calculateUsageCharge($package, (float) $usage);
    }

    private function calculatePenalty($customer_id, $bulan, $tahun, $package)
    {
        $date = Carbon::create($tahun, $bulan, 1)->subMonths(1);

        $bill = MonthlyBill::where('customer_id', $customer_id)
            ->where('billing_period_month', $date->month)
            ->where('billing_period_year', $date->year)
            ->first();

        if ($bill && $bill->status == 'unpaid') {
            return $package->late_penalty;
        }

        return 0;
    }

    /**
     * Tanggal jatuh tempo untuk satu waktu pencatatan meter.
     *
     * Menuju ke `BillingCycleSettings` supaya rumusnya cuma ada di satu
     * tempat.
     */
    public function computeDueDate($recordedAt, ?int $dueDay = null): ?string
    {
        return BillingCycleSettings::dueDate($recordedAt, $dueDay);
    }
}
