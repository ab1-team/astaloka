<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\MonthlyBill;
use App\Services\BillingCycleSettings;
use App\Services\BillingService;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function __construct(protected BillingService $billingService) {}

    public function show(MonthlyBill $monthlyBill)
    {
        return response()->json([
            'success' => true,
            'data' => $monthlyBill->load([
                'customer.ticket.package',
                'customer.user',
            ]),
        ]);
    }

    public function recap(Request $request)
    {
        $request->validate([
            'year' => 'sometimes|integer|min:2000',
            'month' => 'sometimes|integer|between:1,12',
            'status' => 'sometimes|string|in:unpaid,paid',
        ], [
            'year.integer' => 'Tahun harus berupa angka.',
            'month.between' => 'Bulan harus antara 1-12.',
            'status.in' => 'Status harus unpaid atau paid.',
        ]);

        $query = MonthlyBill::with(['customer.user'])
            ->orderBy('billing_period_year', 'desc')
            ->orderBy('billing_period_month', 'desc');

        if ($request->has('year')) {
            $query->where('billing_period_year', $request->year);
        }

        if ($request->has('month')) {
            $query->where('billing_period_month', $request->month);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $bills = $query->paginate(10);

        // Ringkasan
        $summary = [
            'total_tagihan' => $query->count(),
            'total_unpaid' => (clone $query)->where('status', 'unpaid')->count(),
            'total_paid' => (clone $query)->where('status', 'paid')->count(),
            'total_nominal' => (clone $query)->sum('total_amount'),
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => $summary,
                'bills' => $bills,
            ],
        ]);
    }

    public function generate(Request $request)
    {
        $request->validate([
            'year' => 'required|integer|min:2000',
            'month' => 'required|integer|between:1,12',
        ], [
            'year.required' => 'Tahun wajib diisi.',
            'year.integer' => 'Tahun harus berupa angka.',
            'month.required' => 'Bulan wajib diisi.',
            'month.between' => 'Bulan harus antara 1-12.',
        ]);

        $year = $request->year;
        $month = $request->month;

        // Cek apakah tagihan bulan ini sudah digenerate. Tagihan segmen
        // `lama` (penutup meter lama) tidak dihitung, supaya periode yang
        // sudah direset tetap bisa digenerate tagihan `baru`-nya.
        $alreadyGenerated = MonthlyBill::where('billing_period_year', $year)
            ->where('billing_period_month', $month)
            ->where('meter_segment', '!=', 'lama')
            ->exists();

        if ($alreadyGenerated) {
            return response()->json([
                'success' => false,
                'data' => ['message' => 'Tagihan bulan ini sudah pernah digenerate.'],
            ], 422);
        }

        // Cek apakah semua pelanggan sudah dicatat meternya
        $unrecordedCount = Customer::whereDoesntHave('meterReadings', function ($q) use ($year, $month) {
            $q->where('reading_year', $year)
                ->where('reading_month', $month);
        })->count();

        if ($unrecordedCount > 0) {
            return response()->json([
                'success' => false,
                'data' => ['message' => "Masih ada {$unrecordedCount} pelanggan yang belum dicatat meternya."],
            ], 422);
        }

        // Generate tagihan untuk semua pelanggan
        if (BillingCycleSettings::dueDay() < 1) {
            return response()->json([
                'success' => false,
                'data' => ['message' => 'Tanggal Toleransi Menunggak belum diisi di SOP.'],
            ], 422);
        }

        $customers = Customer::with([
            'meterReadings',
            'meterResets',
            'ticket.package.waterTariffBlocks',
        ])->get();

        // Pelanggan yang periodenya sudah direset tetapi angka meter barunya
        // belum dicatat tidak boleh ikut digenerate. Baris meter yang ada
        // masih angka AKHIR METER LAMA (penutup), jadi membuat tagihan `baru`
        // sekarang akan menghitung pemakaian dari meter lama dan dobel besar.
        $pendingReset = $customers->filter(function ($customer) use ($year, $month) {
            $reset = $customer->meterResets->first(
                fn ($r) => (int) $r->period_year === (int) $year
                    && (int) $r->period_month === (int) $month
            );
            if (! $reset) {
                return false;
            }

            $reading = $customer->meterReadings->first(
                fn ($r) => (int) $r->reading_year === (int) $year
                    && (int) $r->reading_month === (int) $month
            );

            return $reading
                && abs((float) $reset->new_meter_start - (float) $reset->old_meter_final) >= 0.0001
                && abs((float) $reading->meter_value - (float) $reset->old_meter_final) < 0.0001;
        });

        if ($pendingReset->isNotEmpty()) {
            $names = $pendingReset
                ->take(3)
                ->map(fn ($c) => optional($c->user)->name ?? $c->ticket?->applicant_name ?? $c->customer_code)
                ->filter()
                ->implode(', ');

            $extra = $pendingReset->count() > 3 ? ' dan '.($pendingReset->count() - 3).' lainnya' : '';

            return response()->json([
                'success' => false,
                'data' => [
                    'message' => "Masih ada {$pendingReset->count()} pelanggan yang sudah reset meter tetapi angka meter barunya belum dicatat ({$names}{$extra}). Catat dulu meter baru sebelum generate tagihan.",
                ],
            ], 422);
        }

        $bills = [];
        foreach ($customers as $customer) {
            // Pelanggan tanpa tiket/paket tidak bisa ditagih. Tanpa guard ini
            // `generateForCustomer()` akan melempar error 500 saat mengakses
            // `$customer->ticket->package`.
            if (! $customer->ticket || ! $customer->ticket->package) {
                continue;
            }

            $bills[] = $this->billingService->generateForCustomer($customer, $year, $month);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'message' => 'Tagihan berhasil digenerate.',
                'total_bills' => count($bills),
                'bills' => $bills,
            ],
        ], 201);
    }
}
