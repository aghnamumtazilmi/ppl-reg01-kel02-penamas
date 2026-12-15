<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\PaketBantuan;
use App\Models\KomponenBantuan;
use App\Models\StokBantuan;
use App\Models\Penerima;
use App\Models\Distribusi;
use App\Models\Penyaluran;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // ─── Default Users (3 Roles) ───────────────────────────

        User::updateOrCreate(
            ['email' => 'pimpinan@penamas.test'],
            ['name' => 'Pimpinan PENAMAS', 'password' => Hash::make('password'), 'role' => 'pimpinan']
        );

        User::updateOrCreate(
            ['email' => 'admin@penamas.test'],
            ['name' => 'Admin PENAMAS', 'password' => Hash::make('password'), 'role' => 'admin']
        );

        User::updateOrCreate(
            ['email' => 'petugas@penamas.test'],
            ['name' => 'Petugas Utama (Budi)', 'password' => Hash::make('password'), 'role' => 'petugas']
        );

        User::updateOrCreate(
            ['email' => 'petugas2@penamas.test'],
            ['name' => 'Hendra Kurniawan', 'password' => Hash::make('password'), 'role' => 'petugas']
        );

        User::updateOrCreate(
            ['email' => 'petugas3@penamas.test'],
            ['name' => 'Nurul Hidayati', 'password' => Hash::make('password'), 'role' => 'petugas']
        );

        User::updateOrCreate(
            ['email' => 'petugas4@penamas.test'],
            ['name' => 'Fajar Prasetyo', 'password' => Hash::make('password'), 'role' => 'petugas']
        );

        User::updateOrCreate(
            ['email' => 'petugas5@penamas.test'],
            ['name' => 'Rini Anggraeni', 'password' => Hash::make('password'), 'role' => 'petugas']
        );

        // ─── Sample Penerima ───────────────────────────────────

        $penerimaData = [
            // Purwokerto Selatan
            ['nik' => '3302010101010001', 'nama' => 'Ahmad Suryadi', 'alamat' => 'Jl. Merdeka No. 10', 'kelurahan' => 'Purwokerto Kulon', 'kecamatan' => 'Purwokerto Selatan', 'no_hp' => '081234567890'],
            ['nik' => '3302010101010003', 'nama' => 'Budi Santoso', 'alamat' => 'Jl. Gatot Subroto No. 3', 'kelurahan' => 'Berkoh', 'kecamatan' => 'Purwokerto Selatan', 'no_hp' => '081234567891'],
            ['nik' => '3302010101010006', 'nama' => 'Sri Wahyuni', 'alamat' => 'Jl. Veteran No. 12', 'kelurahan' => 'Karangklesem', 'kecamatan' => 'Purwokerto Selatan', 'no_hp' => '081234567892'],

            // Purwokerto Timur
            ['nik' => '3302010101010002', 'nama' => 'Siti Aminah', 'alamat' => 'Jl. Pahlawan No. 5', 'kelurahan' => 'Purwokerto Wetan', 'kecamatan' => 'Purwokerto Timur', 'no_hp' => '081234567893'],
            ['nik' => '3302010101010004', 'nama' => 'Dewi Lestari', 'alamat' => 'Jl. Sudirman No. 15', 'kelurahan' => 'Sokanegara', 'kecamatan' => 'Purwokerto Timur', 'no_hp' => '081234567894'],
            ['nik' => '3302010101010005', 'nama' => 'Rahmat Hidayat', 'alamat' => 'Jl. Diponegoro No. 8', 'kelurahan' => 'Kranji', 'kecamatan' => 'Purwokerto Timur', 'no_hp' => '081234567895'],

            // Purwokerto Barat
            ['nik' => '3302010101010007', 'nama' => 'Bambang Supriyanto', 'alamat' => 'Jl. Pasirmuncang No. 4', 'kelurahan' => 'Pasirmuncang', 'kecamatan' => 'Purwokerto Barat', 'no_hp' => '081234567896'],
            ['nik' => '3302010101010008', 'nama' => 'Kusuma Wardani', 'alamat' => 'Jl. Bantarsoka No. 22', 'kelurahan' => 'Bantarsoka', 'kecamatan' => 'Purwokerto Barat', 'no_hp' => '081234567897'],

            // Sokaraja
            ['nik' => '3302010101010009', 'nama' => 'Slamet Riyadi', 'alamat' => 'Jl. Suparjo Rustam No. 7', 'kelurahan' => 'Sokaraja Kulon', 'kecamatan' => 'Sokaraja', 'no_hp' => '081234567898'],
            ['nik' => '3302010101010010', 'nama' => 'Tri Hastuti', 'alamat' => 'Jl. Jenderal Sudirman No. 34', 'kelurahan' => 'Sokaraja Tengah', 'kecamatan' => 'Sokaraja', 'no_hp' => '081234567899'],

            // Banyumas
            ['nik' => '3302010101010011', 'nama' => 'Hadi Purnomo', 'alamat' => 'Jl. Kejawar No. 11', 'kelurahan' => 'Kejawar', 'kecamatan' => 'Banyumas', 'no_hp' => '081234567810'],
            ['nik' => '3302010101010012', 'nama' => 'Endang Sulastri', 'alamat' => 'Jl. Alun-Alun Banyumas No. 2', 'kelurahan' => 'Sudagaran', 'kecamatan' => 'Banyumas', 'no_hp' => '081234567811'],
        ];

        foreach ($penerimaData as $data) {
            Penerima::updateOrCreate(
                ['nik' => $data['nik']],
                array_merge($data, ['kabupaten' => 'Banyumas', 'status' => 'aktif'])
            );
        }

        // ─── Sample Paket Bantuan ──────────────────────────────
        $paket1 = PaketBantuan::firstOrCreate(
            ['nama' => 'Paket Sembako A'],
            ['deskripsi' => 'Paket bantuan sembako dasar untuk keluarga']
        );
        KomponenBantuan::firstOrCreate(['paket_bantuan_id' => $paket1->id, 'nama_barang' => 'Beras'], ['satuan' => 'kg', 'jumlah' => 5]);
        KomponenBantuan::firstOrCreate(['paket_bantuan_id' => $paket1->id, 'nama_barang' => 'Minyak Goreng'], ['satuan' => 'liter', 'jumlah' => 2]);
        KomponenBantuan::firstOrCreate(['paket_bantuan_id' => $paket1->id, 'nama_barang' => 'Gula Pasir'], ['satuan' => 'kg', 'jumlah' => 1]);

        $paket2 = PaketBantuan::firstOrCreate(
            ['nama' => 'Paket Sembako B'],
            ['deskripsi' => 'Paket bantuan sembako lengkap untuk keluarga besar']
        );
        KomponenBantuan::firstOrCreate(['paket_bantuan_id' => $paket2->id, 'nama_barang' => 'Beras'], ['satuan' => 'kg', 'jumlah' => 10]);
        KomponenBantuan::firstOrCreate(['paket_bantuan_id' => $paket2->id, 'nama_barang' => 'Minyak Goreng'], ['satuan' => 'liter', 'jumlah' => 3]);
        KomponenBantuan::firstOrCreate(['paket_bantuan_id' => $paket2->id, 'nama_barang' => 'Gula Pasir'], ['satuan' => 'kg', 'jumlah' => 2]);
        KomponenBantuan::firstOrCreate(['paket_bantuan_id' => $paket2->id, 'nama_barang' => 'Tepung Terigu'], ['satuan' => 'kg', 'jumlah' => 1]);

        // ─── Sample Stok Bantuan ───────────────────────────────
        StokBantuan::firstOrCreate(['nama_barang' => 'Beras'], ['satuan' => 'kg', 'jumlah' => 500]);
        StokBantuan::firstOrCreate(['nama_barang' => 'Minyak Goreng'], ['satuan' => 'liter', 'jumlah' => 200]);
        StokBantuan::firstOrCreate(['nama_barang' => 'Gula Pasir'], ['satuan' => 'kg', 'jumlah' => 150]);
        StokBantuan::firstOrCreate(['nama_barang' => 'Tepung Terigu'], ['satuan' => 'kg', 'jumlah' => 100]);
        StokBantuan::firstOrCreate(['nama_barang' => 'Garam Beryodium'], ['satuan' => 'bungkus', 'jumlah' => 8]); // Contoh stok menipis (<=10)

        // ─── Sample Rencana Distribusi (Untuk Dashboard & Penyaluran) ───
        $admin = User::where('role', 'admin')->first();
        $pimpinan = User::where('role', 'pimpinan')->first();

        // 1. Rencana status Diajukan (PBI-014: Menunggu Persetujuan Pimpinan)
        $distDiajukan = Distribusi::firstOrCreate(
            ['kode' => 'DIST-20261124-0001'],
            [
                'periode' => 'November 2026',
                'wilayah' => 'Purwokerto Selatan',
                'paket_bantuan_id' => $paket1->id,
                'jumlah_penerima' => 35,
                'status' => 'diajukan',
                'catatan' => 'Bantuan sembako tahap awal wilayah Purwokerto Selatan',
                'dibuat_oleh' => $admin?->id,
                'tanggal_pengajuan' => now()->subHours(2),
            ]
        );

        // 2. Rencana status Disalurkan (PBI-015: Aktivitas Selesai)
        $distDisalurkan = Distribusi::firstOrCreate(
            ['kode' => 'DIST-20261120-0002'],
            [
                'periode' => 'November 2026',
                'wilayah' => 'Sokaraja',
                'paket_bantuan_id' => $paket1->id,
                'jumlah_penerima' => 50,
                'status' => 'disalurkan',
                'catatan' => 'Penyaluran sembako darurat Sokaraja',
                'catatan_persetujuan' => 'Disetujui penuh untuk percepatan penyaluran wilayah Sokaraja.',
                'dibuat_oleh' => $admin?->id,
                'disetujui_oleh' => $pimpinan?->id,
                'tanggal_pengajuan' => now()->subDays(4),
                'tanggal_persetujuan' => now()->subDays(3),
            ]
        );

        // 3. Rencana status Disetujui (PBI-015: Siap Disalurkan)
        $distDisetujui = Distribusi::firstOrCreate(
            ['kode' => 'DIST-20261122-0003'],
            [
                'periode' => 'November 2026',
                'wilayah' => 'Purwokerto Timur',
                'paket_bantuan_id' => $paket2->id,
                'jumlah_penerima' => 20,
                'status' => 'disetujui',
                'catatan' => 'Penyaluran paket B untuk lansia dan keluarga prasejahtera',
                'catatan_persetujuan' => 'Silakan tim petugas segera melakukan penyaluran ke KPM prioritas.',
                'dibuat_oleh' => $admin?->id,
                'disetujui_oleh' => $pimpinan?->id,
                'tanggal_pengajuan' => now()->subDays(2),
                'tanggal_persetujuan' => now()->subDays(1),
            ]
        );

        // 4. Rencana status Draft
        Distribusi::firstOrCreate(
            ['kode' => 'DIST-20261124-0004'],
            [
                'periode' => 'Desember 2026',
                'wilayah' => 'Banyumas',
                'paket_bantuan_id' => $paket1->id,
                'jumlah_penerima' => 45,
                'status' => 'draft',
                'catatan' => 'Draf alokasi bantuan akhir tahun',
                'dibuat_oleh' => $admin?->id,
            ]
        );

        // 5. Rencana status Ditolak (Untuk kelengkapan status F-12 / PBI-034)
        $distDitolak = Distribusi::firstOrCreate(
            ['kode' => 'DIST-20261121-0005'],
            [
                'periode' => 'November 2026',
                'wilayah' => 'Ajibarang',
                'paket_bantuan_id' => $paket2->id,
                'jumlah_penerima' => 60,
                'status' => 'ditolak',
                'catatan' => 'Usulan bantuan tambahan wilayah Ajibarang',
                'catatan_persetujuan' => 'Kuota melebihi batas stok Beras di gudang, mohon sesuaikan jumlah KPM.',
                'dibuat_oleh' => $admin?->id,
                'disetujui_oleh' => $pimpinan?->id,
                'tanggal_pengajuan' => now()->subDays(3),
                'tanggal_persetujuan' => now()->subDays(2),
            ]
        );

        // ─── Relasi Alokasi Warga (KPM), Tim Petugas, & Galeri Foto (F-12: PBI-035 & PBI-036) ───
        $petugas1 = User::where('email', 'petugas@penamas.test')->first();
        $petugas2 = User::where('email', 'petugas2@penamas.test')->first();
        $petugas3 = User::where('email', 'petugas3@penamas.test')->first();

        $penerimaSokaraja = Penerima::where('kecamatan', 'Sokaraja')->pluck('id')->all();
        $penerimaPwtTimur = Penerima::where('kecamatan', 'Purwokerto Timur')->pluck('id')->all();
        $penerimaPwtSelatan = Penerima::where('kecamatan', 'Purwokerto Selatan')->pluck('id')->all();

        if (! empty($penerimaPwtSelatan)) {
            $distDiajukan->penerima()->syncWithoutDetaching($penerimaPwtSelatan);
        }
        if (! empty($penerimaSokaraja)) {
            $distDisalurkan->penerima()->syncWithoutDetaching($penerimaSokaraja);
        }
        if (! empty($penerimaPwtTimur)) {
            $distDisetujui->penerima()->syncWithoutDetaching($penerimaPwtTimur);
        }

        $petugasIdsSokaraja = array_values(array_filter([$petugas1?->id, $petugas2?->id]));
        $petugasIdsTimur = array_values(array_filter([$petugas2?->id, $petugas3?->id]));
        if (! empty($petugasIdsSokaraja)) {
            $distDisalurkan->petugas()->syncWithoutDetaching($petugasIdsSokaraja);
            $distDiajukan->petugas()->syncWithoutDetaching([$petugasIdsSokaraja[0]]);
        }
        if (! empty($petugasIdsTimur)) {
            $distDisetujui->petugas()->syncWithoutDetaching($petugasIdsTimur);
        }

        if ($petugas1) {
            Penyaluran::firstOrCreate(
                [
                    'distribusi_id' => $distDisalurkan->id,
                    'foto_bukti' => 'uploads/penyaluran/sample_bukti_sokaraja_1.svg',
                ],
                [
                    'tanggal_penyaluran' => now()->subDays(2)->toDateString(),
                    'jumlah_disalurkan' => 25,
                    'keterangan' => 'Penyerahan bantuan tahap 1 di Balai Desa Sokaraja Tengah.',
                    'user_id' => $petugas1->id,
                ]
            );
        }

        if ($petugas2 ?? $petugas1) {
            Penyaluran::firstOrCreate(
                [
                    'distribusi_id' => $distDisalurkan->id,
                    'foto_bukti' => 'uploads/penyaluran/sample_bukti_sokaraja_2.svg',
                ],
                [
                    'tanggal_penyaluran' => now()->subDays(1)->toDateString(),
                    'jumlah_disalurkan' => 25,
                    'keterangan' => 'Penyerahan bantuan tahap 2 secara door-to-door untuk KPM lansia Desa Sokaraja Kulon.',
                    'user_id' => ($petugas2 ?? $petugas1)->id,
                ]
            );
        }

        // Seeder Tambahan Komoditas Lengkap Pangan Bansos (F-06 / PBI-016)
        if (class_exists(StokBantuanSeeder::class)) {
            $this->call(StokBantuanSeeder::class);
        }
    }
}
