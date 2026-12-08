<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Kontak Teknikal Support.
 *
 * Nomor support tidak boleh tersedia untuk umum: yang boleh menghubungi
 * hanyalah pengguna yang benar-benar terdaftar di database lokasi. Karena
 * itu nomornya tidak ditulis di frontend, melainkan dikirim dari endpoint
 * ini yang berada di balik `auth:sanctum`.
 *
 * Middleware auth sudah memastikan token valid, tapi di sini user-nya
 * diperiksa ulang ke tabel `users`. Tujuannya bukan menggantikan auth --
 * melainkan menutup kasus token lama yang masih tersimpan di localStorage
 * sementara baris user-nya sudah tidak ada (akun dihapus). Tanpa
 * pemeriksaan ini, panel masih bisa dibuka dan tombol WhatsApp tetap
 * menghasilkan tautan wa.me.
 */
class SupportController extends Controller
{
    /**
     * GET /api/support/contact
     */
    public function contact(Request $request)
    {
        $user = $request->user();

        if (! $user || ! User::query()->whereKey($user->getKey())->exists()) {
            return response()->json([
                'success' => false,
                'code' => 'NOT_REGISTERED',
                'message' => 'Hanya pengguna yang terdaftar yang dapat menghubungi Teknikal Support.',
            ], 403);
        }

        $phone = preg_replace('/\D/', '', (string) config('services.support.phone')) ?? '';
        $display = (string) config('services.support.phone_display');

        if ($phone === '') {
            return response()->json([
                'success' => false,
                'code' => 'SUPPORT_PHONE_UNAVAILABLE',
                'message' => 'Nomor Teknikal Support belum tersedia.',
            ], 503);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'phone' => $phone,
                'phone_display' => $display !== '' ? $display : $phone,
                'whatsapp_url' => 'https://wa.me/'.$phone,
                'tel_url' => 'tel:+'.$phone,
                'message' => 'Halo Teknikal Support, saya sedang mengalami kendala saat menggunakan aplikasi ASTALOKA. Mohon bantuan.',
            ],
        ]);
    }
}
