<?php

namespace Tests\Feature;

use App\Models\Distribusi;
use App\Models\PaketBantuan;
use App\Models\Penerima;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DistribusiPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_distribution_plan_with_kpm_and_petugas(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $petugas1 = User::factory()->create(['role' => 'petugas', 'name' => 'Petugas Satu']);
        $petugas2 = User::factory()->create(['role' => 'petugas', 'name' => 'Petugas Dua']);

        $paket = PaketBantuan::create([
            'nama' => 'Paket Sembako Test',
            'deskripsi' => 'Deskripsi paket',
        ]);

        $kpm1 = Penerima::create([
            'nik' => '3302010101010001',
            'nama' => 'Warga Satu',
            'alamat' => 'Jl. Mawar 1',
            'kelurahan' => 'Berkoh',
            'kecamatan' => 'Purwokerto Selatan',
            'kabupaten' => 'Banyumas',
            'status' => 'aktif',
        ]);

        $kpm2 = Penerima::create([
            'nik' => '3302010101010002',
            'nama' => 'Warga Dua',
            'alamat' => 'Jl. Mawar 2',
            'kelurahan' => 'Karangklesem',
            'kecamatan' => 'Purwokerto Selatan',
            'kabupaten' => 'Banyumas',
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($admin)->post(route('penamas.distribusi.store'), [
            'periode_bulan' => '2026-12',
            'periode_tahap' => 'Tahap IV',
            'wilayah' => 'Purwokerto Selatan',
            'paket_bantuan_id' => $paket->id,
            'catatan' => 'Penyaluran tahap awal',
            'penerima_ids' => [$kpm1->id, $kpm2->id],
            'petugas_ids' => [$petugas1->id, $petugas2->id],
        ]);

        $response->assertRedirect(route('penamas.distribusi.index'));

        $distribusi = Distribusi::first();
        $this->assertNotNull($distribusi);
        $this->assertSame('Desember 2026 / Tahap IV', $distribusi->periode);
        $this->assertMatchesRegularExpression('/^DIST-\d{8}-0001$/', $distribusi->kode);
        $this->assertSame('draft', $distribusi->status);
        $this->assertSame(2, $distribusi->jumlah_penerima);
        $this->assertCount(2, $distribusi->penerima);
        $this->assertCount(2, $distribusi->petugas);

        $this->actingAs($admin)
            ->get(route('penamas.distribusi.show', $distribusi))
            ->assertOk()
            ->assertSee($distribusi->kode)
            ->assertSee('Warga Satu')
            ->assertSee('Petugas Satu');
    }

    public function test_store_rejects_kpm_from_different_wilayah_or_non_petugas(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $paket = PaketBantuan::create(['nama' => 'Paket Uji', 'deskripsi' => null]);

        $kpmLuar = Penerima::create([
            'nik' => '3302010101010099',
            'nama' => 'Warga Luar',
            'alamat' => 'Jl. Melati',
            'kelurahan' => 'Kranji',
            'kecamatan' => 'Purwokerto Timur',
            'kabupaten' => 'Banyumas',
            'status' => 'aktif',
        ]);

        $petugas = User::factory()->create(['role' => 'petugas']);

        $response = $this->actingAs($admin)->post(route('penamas.distribusi.store'), [
            'periode' => 'Desember 2026',
            'wilayah' => 'Purwokerto Selatan',
            'paket_bantuan_id' => $paket->id,
            'penerima_ids' => [$kpmLuar->id],
            'petugas_ids' => [$petugas->id],
        ]);

        $response->assertSessionHasErrors('penerima_ids');
        $this->assertDatabaseCount('distribusi', 0);
    }
}
