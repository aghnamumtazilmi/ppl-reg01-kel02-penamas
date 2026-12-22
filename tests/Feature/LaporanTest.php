<?php

namespace Tests\Feature;

use App\Models\Distribusi;
use App\Models\PaketBantuan;
use App\Models\Penerima;
use App\Models\Penyaluran;
use App\Models\StokBantuan;
use App\Models\StokMutasi;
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
            'tab' => 'penerima',
            'kecamatan' => 'Sokaraja',
            'status' => 'aktif',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Warga Aktif Sokaraja');
        $response->assertDontSee('Warga Nonaktif Banyumas');
    }

    public function test_pbi_032_menampilkan_laporan_posisi_stok_gudang_dan_filter_kondisi(): void
    {
        $pimpinan = $this->createUser('pimpinan', 'pimpinan4@penamas.test');

        $beras = StokBantuan::create([
            'nama_barang' => 'Beras Medium',
            'satuan' => 'kg',
            'jumlah' => 250,
        ]);
        $garam = StokBantuan::create([
            'nama_barang' => 'Garam Beryodium',
            'satuan' => 'bungkus',
            'jumlah' => 5,
        ]);
        StokBantuan::create([
            'nama_barang' => 'Minyak Goreng',
            'satuan' => 'liter',
            'jumlah' => 0,
        ]);

        StokMutasi::create([
            'stok_bantuan_id' => $beras->id,
            'tipe' => 'masuk',
            'jumlah' => 300,
            'keterangan' => 'Pengadaan Dinsos',
            'user_id' => $pimpinan->id,
        ]);
        StokMutasi::create([
            'stok_bantuan_id' => $beras->id,
            'tipe' => 'keluar',
            'jumlah' => 50,
            'keterangan' => 'Penyaluran tahap 1',
            'user_id' => $pimpinan->id,
        ]);
        StokMutasi::create([
            'stok_bantuan_id' => $garam->id,
            'tipe' => 'masuk',
            'jumlah' => 5,
            'keterangan' => 'Stok awal',
            'user_id' => $pimpinan->id,
        ]);

        $response = $this->actingAs($pimpinan)->get(route('penamas.laporan.index', ['tab' => 'stok']));

        $response->assertStatus(200);
        $response->assertSee('Laporan Posisi Saldo Stok Barang Gudang');
        $response->assertSee('Beras Medium');
        $response->assertSee('Garam Beryodium');
        $response->assertSee('Minyak Goreng');
        $response->assertSee('Tersedia');
        $response->assertSee('Menipis');
        $response->assertSee('Stok Habis');
        $response->assertSee('Cetak Posisi Stok');

        // Filter kondisi menipis hanya menampilkan Garam Beryodium
        $filtered = $this->actingAs($pimpinan)->get(route('penamas.laporan.index', [
            'tab' => 'stok',
            'stok_kondisi' => 'menipis',
        ]));

        $filtered->assertStatus(200);
        $filtered->assertSee('Garam Beryodium');
        $filtered->assertDontSee('Beras Medium');
        $filtered->assertDontSee('Minyak Goreng');
    }

    public function test_pbi_033_menyaring_laporan_distribusi_dan_penyaluran_berdasarkan_tanggal(): void
    {
        $pimpinan = $this->createUser('pimpinan', 'pimpinan5@penamas.test');
        $petugas = $this->createUser('petugas', 'petugas5@penamas.test');

        $paket = PaketBantuan::create([
            'nama' => 'Paket Sembako A',
            'deskripsi' => 'Beras & Minyak',
        ]);

        $distDesember = Distribusi::create([
            'kode' => 'DIST-20261215-0001',
            'periode' => 'Desember 2026',
            'wilayah' => 'Sokaraja',
            'paket_bantuan_id' => $paket->id,
            'jumlah_penerima' => 40,
            'status' => 'disalurkan',
            'dibuat_oleh' => $pimpinan->id,
            'disetujui_oleh' => $pimpinan->id,
            'tanggal_pengajuan' => '2026-12-10 09:00:00',
            'tanggal_persetujuan' => '2026-12-11 10:00:00',
        ]);

        Penyaluran::create([
            'distribusi_id' => $distDesember->id,
            'tanggal_penyaluran' => '2026-12-15',
            'jumlah_disalurkan' => 38,
            'keterangan' => 'Penyaluran selesai sesuai jadwal',
            'user_id' => $petugas->id,
        ]);

        $distNovember = Distribusi::create([
            'kode' => 'DIST-20261110-0002',
            'periode' => 'November 2026',
            'wilayah' => 'Banyumas',
            'paket_bantuan_id' => $paket->id,
            'jumlah_penerima' => 25,
            'status' => 'disalurkan',
            'dibuat_oleh' => $pimpinan->id,
            'disetujui_oleh' => $pimpinan->id,
            'tanggal_pengajuan' => '2026-11-05 09:00:00',
            'tanggal_persetujuan' => '2026-11-06 10:00:00',
        ]);

        Penyaluran::create([
            'distribusi_id' => $distNovember->id,
            'tanggal_penyaluran' => '2026-11-10',
            'jumlah_disalurkan' => 25,
            'keterangan' => 'Penyaluran bulan lalu',
            'user_id' => $petugas->id,
        ]);

        $response = $this->actingAs($pimpinan)->get(route('penamas.laporan.index', [
            'tab' => 'distribusi',
            'tanggal_awal' => '2026-12-01',
            'tanggal_akhir' => '2026-12-31',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Laporan Distribusi & Realisasi Penyaluran');
        $response->assertSee('DIST-20261215-0001');
        $response->assertSee('Total Berhasil Disalurkan: 38 Bantuan');
        $response->assertSee('38 Disalurkan');
        $response->assertDontSee('DIST-20261110-0002');
    }
}
