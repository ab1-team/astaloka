<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Kontak Teknikal Support hanya untuk pengguna terdaftar.
 *
 * Nomor support tidak boleh bisa dibaca orang tanpa akun: endpoint-nya
 * berada di balik `auth:sanctum`, dan nomornya sengaja tidak ditulis di
 * bundle frontend. Test ini mengunci dua sisi itu -- tamu ditolak, user
 * terdaftar menerima nomornya.
 */
class SupportContactTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::create([
            'name' => 'Admin Support',
            'email' => 'support-'.substr(uniqid('', true), -6).'@pdam.test',
            'password' => Hash::make('rahasia123'),
            'role' => 'admin',
        ]);
    }

    #[Test]
    public function tamu_tidak_bisa_membaca_kontak_support(): void
    {
        $this->getJson('/api/support/contact')->assertUnauthorized();
    }

    #[Test]
    public function user_terdaftar_menerima_kontak_support(): void
    {
        config([
            'services.support.phone' => '628111222333',
            'services.support.phone_display' => '+62 811-1222-333',
        ]);

        Sanctum::actingAs($this->user(), ['*'], 'sanctum');

        $this->getJson('/api/support/contact')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.phone', '628111222333')
            ->assertJsonPath('data.phone_display', '+62 811-1222-333')
            ->assertJsonPath('data.whatsapp_url', 'https://wa.me/628111222333')
            ->assertJsonPath('data.tel_url', 'tel:+628111222333');
    }
}
