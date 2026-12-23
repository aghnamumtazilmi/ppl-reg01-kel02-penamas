<?php

namespace Tests\Feature;

use App\Models\Distribusi;
use App\Models\KomponenBantuan;
use App\Models\PaketBantuan;
use App\Models\Penyaluran;
use App\Models\StokBantuan;
use App\Models\StokMutasi;
use App\Models\User;
use App\Services\SinkronisasiStokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SinkronisasiStokTest extends TestCase
{
    use RefreshDatabase;

    private function seedScenario(int $stokBeras = 100, int $stokMinyak = 50): array
    {
        $admin = User::create([
            'name' => 'Admin Bansos',
            'email' => 'admin@penamas.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $petugas = User::create([
            'name' => 'Budi Petugas',
            'email' => 'petugas@penamas.test',
            'password' => bcrypt('password'),
            'role' => 'petugas',
        ]);

        $paket = PaketBantuan::create([
            'nama' => 'Paket Sembako Reguler',
            'deskripsi' => 'Beras 5 kg & Minyak Goreng 2 liter',
        ]);

        KomponenBantuan::create([
            'paket_bantuan_id' => $paket->id,
            'nama_barang' => 'Beras',
            'satuan' => 'kg',
            'jumlah' => 5,
        ]);

        KomponenBantuan::create([
            'paket_bantuan_id' => $paket->id,
            'nama_barang' => 'Minyak Goreng',
            'satuan' => 'liter',
            'jumlah' => 2,
        ]);

        $stok1 = StokBantuan::create([
            'nama_barang' => 'Beras',
            'satuan' => 'kg',
            'jumlah' => $stokBeras,
        ]);

        $stok2 = StokBantuan::create([
            'nama_barang' => 'Minyak Goreng',
            'satuan' => 'liter',
            'jumlah' => $stokMinyak,
        ]);

        $distribusi = Distribusi::create([
            'kode' => 'DIST-20261223-0001',
            'periode' => 'Desember 2026',
            'wilayah' => 'Sokaraja',
            'paket_bantuan_id' => $paket->id,
            'jumlah_penerima' => 10,
            'status' => 'disetujui',
            'dibuat_oleh' => $admin->id,
            'disetujui_oleh' => $admin->id,
        ]);

        $distribusi->petugas()->attach($petugas->id);

        return compact('admin', 'petugas', 'paket', 'stok1', 'stok2', 'distribusi');
    }

    public function test_pbi_028_kalkulasi_kebutuhan_komoditas_paket_akurat(): void
    {
        $data = $this->seedScenario(100, 50);

        $service = app(SinkronisasiStokService::class);
        $kebutuhan = $service->hitungKebutuhan($data['distribusi'], 10);

        $beras = $kebutuhan->firstWhere('nama_barang', 'Beras');
        $minyak = $kebutuhan->firstWhere('nama_barang', 'Minyak Goreng');

        $this->assertSame(50, $beras['jumlah_keluar']);
        $this->assertSame('kg', $beras['satuan']);
        $this->assertSame(50, $beras['sisa_setelah_salur']);
        $this->assertTrue($beras['cukup']);

        $this->assertSame(20, $minyak['jumlah_keluar']);
        $this->assertSame('liter', $minyak['satuan']);
        $this->assertSame(30, $minyak['sisa_setelah_salur']);
        $this->assertTrue($minyak['cukup']);

        $response = $this->actingAs($data['petugas'])
            ->get(route('penamas.penyaluran.show', $data['distribusi']));

        $response->assertStatus(200);
        $response->assertSee('50 kg');
        $response->assertSee('20 liter');
        $response->assertSee('Stok Gudang Mencukupi');
    }

    public function test_pbi_029_dan_pbi_030_simpan_penyaluran_memotong_stok_dan_mencatat_mutasi_keluar(): void
    {
        $data = $this->seedScenario(100, 50);

        $response = $this->actingAs($data['petugas'])
            ->post(route('penamas.penyaluran.store', $data['distribusi']), [
                'tanggal_penyaluran' => '2026-12-23',
                'jumlah_disalurkan' => 10,
                'keterangan' => 'Tersalurkan lancar ke seluruh KPM',
            ]);

        $response->assertRedirect(route('penamas.penyaluran.show', $data['distribusi']));
        $response->assertSessionHas('success');

        // PBI-029: Status berubah & saldo stok gudang terpotong otomatis
        $this->assertDatabaseHas('distribusi', [
            'id' => $data['distribusi']->id,
            'status' => 'disalurkan',
        ]);
        $this->assertDatabaseHas('stok_bantuan', [
            'id' => $data['stok1']->id,
            'jumlah' => 50,
        ]);
        $this->assertDatabaseHas('stok_bantuan', [
            'id' => $data['stok2']->id,
            'jumlah' => 30,
        ]);

        // PBI-030: Riwayat mutasi keluar otomatis berlabel kode distribusi dan petugas
        $mutasiBeras = StokMutasi::where('stok_bantuan_id', $data['stok1']->id)->first();
        $this->assertNotNull($mutasiBeras);
        $this->assertSame('keluar', $mutasiBeras->tipe);
        $this->assertSame(50, $mutasiBeras->jumlah);
        $this->assertSame($data['petugas']->id, $mutasiBeras->user_id);
        $this->assertStringContainsString('DIST-20261223-0001', $mutasiBeras->keterangan);
        $this->assertStringContainsString('Budi Petugas', $mutasiBeras->keterangan);

        $mutasiMinyak = StokMutasi::where('stok_bantuan_id', $data['stok2']->id)->first();
        $this->assertNotNull($mutasiMinyak);
        $this->assertSame('keluar', $mutasiMinyak->tipe);
        $this->assertSame(20, $mutasiMinyak->jumlah);
    }

    public function test_pbi_029_rollback_transaksi_jika_salah_satu_stok_komoditas_kurang(): void
    {
        // Beras cukup (100 >= 50), tapi Minyak Goreng kurang (10 < 20)
        $data = $this->seedScenario(100, 10);

        $response = $this->actingAs($data['petugas'])
            ->post(route('penamas.penyaluran.store', $data['distribusi']), [
                'tanggal_penyaluran' => '2026-12-23',
                'jumlah_disalurkan' => 10,
                'keterangan' => 'Percobaan penyaluran saat minyak kurang',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');

        // Pastikan semua perubahan di-rollback: status tetap disetujui, stok beras TIDAK terpotong, mutasi 0
        $this->assertDatabaseHas('distribusi', [
            'id' => $data['distribusi']->id,
            'status' => 'disetujui',
        ]);
        $this->assertSame(0, Penyaluran::count());
        $this->assertDatabaseHas('stok_bantuan', [
            'id' => $data['stok1']->id,
            'jumlah' => 100,
        ]);
        $this->assertDatabaseHas('stok_bantuan', [
            'id' => $data['stok2']->id,
            'jumlah' => 10,
        ]);
        $this->assertSame(0, StokMutasi::count());
    }

    public function test_petugas_yang_tidak_ditugaskan_ditolak_mengakses_penyaluran(): void
    {
        $data = $this->seedScenario();

        $petugasLain = User::create([
            'name' => 'Petugas Lain',
            'email' => 'petugaslain@penamas.test',
            'password' => bcrypt('password'),
            'role' => 'petugas',
        ]);

        $this->actingAs($petugasLain)
            ->get(route('penamas.penyaluran.show', $data['distribusi']))
            ->assertStatus(403);
    }
}
