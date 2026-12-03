<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SopLogoTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Logo',
            'email' => 'admin-logo@pdam.test',
            'password' => Hash::make('rahasia123'),
            'role' => 'admin',
        ]);
    }

    #[Test]
    public function nama_file_logo_disaring_sebelum_disimpan(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->admin(), ['*']);

        $response = $this->postJson('/api/settings/sop/logo', [
            'logo' => UploadedFile::fake()->image('logo asli (1).png'),
        ])->assertOk();

        $fileName = $response->json('data.logo');

        $this->assertMatchesRegularExpression(
            '/^\d+_logo_asli__1\.png$/',
            $fileName,
            'Nama file logo masih membawa spasi/tanda kurung dari browser.'
        );
        Storage::disk('public')->assertExists('sop/logo/'.$fileName);
    }

    #[Test]
    public function logo_lama_dihapus_setelah_logo_baru_tersimpan(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->admin(), ['*']);

        Storage::disk('public')->put('sop/logo/logo-lama.png', 'old');
        Setting::create(['key' => 'sop', 'logo' => 'logo-lama.png']);

        $response = $this->postJson('/api/settings/sop/logo', [
            'logo' => UploadedFile::fake()->image('logo-baru.png'),
        ])->assertOk();

        Storage::disk('public')->assertMissing('sop/logo/logo-lama.png');
        Storage::disk('public')->assertExists('sop/logo/'.$response->json('data.logo'));
    }
}
