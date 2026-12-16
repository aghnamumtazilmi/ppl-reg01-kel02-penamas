<?php

namespace Tests\Feature;

use App\Models\Penerima;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role) . ' Test',
            'email' => $email,
            'password' => bcrypt('password'),
            'role' => $role,
        ]);
    }

    public function test_pimpinan_dan_admin_dapat_mengakses_halaman_laporan(): void
    {
        $pimpinan = $this->createUser('pimpinan', 'pimpinan@penamas.test');
        $admin = $this->createUser('admin', 'admin@penamas.test');

        $this->actingAs($pimpinan)
            ->get(route('penamas.laporan.index'))
            ->assertStatus(200)
            ->assertSee('Laporan Bantuan Pangan')
            ->assertSee('Rekapitulasi Jumlah Penerima per Kecamatan');

        $this->actingAs($admin)
            ->get(route('penamas.laporan.index'))
            ->assertStatus(200);
    }

    public function test_petugas_ditolak_mengakses_halaman_laporan(): void
    {
        $petugas = $this->createUser('petugas', 'petugas@penamas.test');

        $this->actingAs($petugas)
            ->get(route('penamas.laporan.index'))
            ->assertStatus(403);
    }

    public function test_pbi_031_menampilkan_rekap_dan_data_penerima_dikelompokkan_per_kecamatan(): void
    {
        $pimpinan = $this->createUser('pimpinan', 'pimpinan2@penamas.test');

        Penerima::create([
            'nik' => '3302010101010001',
            'nama' => 'Ahmad Suryadi',
            'alamat' => 'Jl. Merdeka No. 1',
            'kelurahan' => 'Berkoh',
            'kecamatan' => 'Purwokerto Selatan',
            'kabupaten' => 'Banyumas',
            'no_hp' => '081234567890',
            'status' => 'aktif',
        ]);
        Penerima::create([
            'nik' => '3302010101010002',
            'nama' => 'Budi Santoso',
            'alamat' => 'Jl. Veteran No. 2',
            'kelurahan' => 'Karangklesem',
            'kecamatan' => 'Purwokerto Selatan',
            'kabupaten' => 'Banyumas',
            'no_hp' => '081234567891',
            'status' => 'nonaktif',
        ]);
        Penerima::create([
            'nik' => '3302010101010003',
            'nama' => 'Siti Aminah',
            'alamat' => 'Jl. Suparjo No. 3',
            'kelurahan' => 'Sokaraja Kulon',
            'kecamatan' => 'Sokaraja',
            'kabupaten' => 'Banyumas',
            'no_hp' => '081234567892',
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($pimpinan)->get(route('penamas.laporan.index'));

        $response->assertStatus(200);
        $response->assertSee('Kecamatan Purwokerto Selatan');
        $response->assertSee('Kecamatan Sokaraja');
        $response->assertSee('Ahmad Suryadi');
        $response->assertSee('Budi Santoso');
        $response->assertSee('Siti Aminah');
        $response->assertSee('3302010101010001');
        $response->assertSee('3302010101010002');
        $response->assertSee('3302010101010003');
        $response->assertSee('1 Aktif');
        $response->assertSee('1 Nonaktif');
        $response->assertSee('Total: 2');
        $response->assertSee('Total: 1');
    }

    public function test_pbi_031_filter_kecamatan_dan_status_berfungsi(): void
    {
        $pimpinan = $this->createUser('pimpinan', 'pimpinan3@penamas.test');

        Penerima::create([
            'nik' => '3302010101010011',
            'nama' => 'Warga Aktif Sokaraja',
            'alamat' => 'Jl. A',
            'kelurahan' => 'Sokaraja Tengah',
            'kecamatan' => 'Sokaraja',
            'kabupaten' => 'Banyumas',
            'status' => 'aktif',
        ]);
        Penerima::create([
            'nik' => '3302010101010012',
            'nama' => 'Warga Nonaktif Banyumas',
            'alamat' => 'Jl. B',
            'kelurahan' => 'Kejawar',
            'kecamatan' => 'Banyumas',
            'kabupaten' => 'Banyumas',
            'status' => 'nonaktif',
        ]);

        $response = $this->actingAs($pimpinan)->get(route('penamas.laporan.index', [
            'kecamatan' => 'Sokaraja',
            'status' => 'aktif',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Warga Aktif Sokaraja');
        $response->assertDontSee('Warga Nonaktif Banyumas');
    }
}
