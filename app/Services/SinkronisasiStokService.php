<?php

namespace App\Services;

use App\Models\Distribusi;
use App\Models\Penyaluran;
use App\Models\StokBantuan;
use App\Models\StokMutasi;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SinkronisasiStokService
{
    /**
     * PBI-028: Menghitung kebutuhan barang keluar secara otomatis
     * berdasarkan rincian komponen paket dikalikan jumlah paket yang disalurkan.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function hitungKebutuhan(Distribusi $distribusi, int $jumlahDisalurkan): Collection
    {
        if ($jumlahDisalurkan <= 0) {
            return collect();
        }

        $distribusi->loadMissing('paketBantuan.komponen');
        $komponenList = $distribusi->paketBantuan?->komponen ?? collect();

        if ($komponenList->isEmpty()) {
            return collect();
        }

        // Gabungkan apabila ada komponen dengan nama barang yang sama dalam satu paket
        $groupedKebutuhan = [];
        foreach ($komponenList as $komponen) {
            $namaNormalized = mb_strtolower(trim($komponen->nama_barang));
            $takaranPerPaket = (float) $komponen->jumlah;
            $rawKebutuhan = round($takaranPerPaket * $jumlahDisalurkan, 4);
            $jumlahKeluar = $this->bulatkanKebutuhanStok($rawKebutuhan);

            if (! isset($groupedKebutuhan[$namaNormalized])) {
                $groupedKebutuhan[$namaNormalized] = [
                    'nama_barang' => trim($komponen->nama_barang),
                    'satuan' => trim($komponen->satuan),
                    'takaran_per_paket' => $takaranPerPaket,
                    'jumlah_disalurkan' => $jumlahDisalurkan,
                    'jumlah_keluar_raw' => round($takaranPerPaket * $jumlahDisalurkan, 2),
                    'jumlah_keluar' => $jumlahKeluar,
                ];
            } else {
                $groupedKebutuhan[$namaNormalized]['takaran_per_paket'] += $takaranPerPaket;
                $groupedKebutuhan[$namaNormalized]['jumlah_keluar_raw'] = round(
                    $groupedKebutuhan[$namaNormalized]['jumlah_keluar_raw'] + ($takaranPerPaket * $jumlahDisalurkan),
                    2
                );
                $groupedKebutuhan[$namaNormalized]['jumlah_keluar'] = $this->bulatkanKebutuhanStok(
                    $groupedKebutuhan[$namaNormalized]['jumlah_keluar_raw']
                );
            }
        }

        $stokAll = StokBantuan::query()->get()->keyBy(fn (StokBantuan $item) => mb_strtolower(trim($item->nama_barang)));

        return collect($groupedKebutuhan)->map(function (array $item, string $key) use ($stokAll) {
            /** @var StokBantuan|null $stok */
            $stok = $stokAll->get($key);
            $stokTersedia = $stok ? (int) $stok->jumlah : 0;
            $kebutuhan = (int) $item['jumlah_keluar'];
            $terdaftar = $stok !== null;
            $cukup = $terdaftar && $stokTersedia >= $kebutuhan;

            return array_merge($item, [
                'stok_bantuan_id' => $stok?->id,
                'stok_terdaftar' => $terdaftar,
                'stok_tersedia' => $stokTersedia,
                'satuan_gudang' => $stok?->satuan ?? $item['satuan'],
                'cukup' => $cukup,
                'kekurangan' => $cukup ? 0 : max(0, $kebutuhan - $stokTersedia),
                'sisa_setelah_salur' => max(0, $stokTersedia - $kebutuhan),
            ]);
        })->values();
    }

    /**
     * PBI-029 & PBI-030: Menyimpan realisasi penyaluran, memotong saldo stok gudang,
     * dan mencatat riwayat mutasi keluar dalam satu database transaction yang atomik.
     *
     * @param  array{tanggal_penyaluran: string, jumlah_disalurkan: int, keterangan?: string|null, foto_bukti?: string|null}  $dataPenyaluran
     * @return array{penyaluran: Penyaluran, ringkasan_stok: Collection<int, array<string, mixed>>}
     */
    public function prosesPenyaluranDanPotongStok(Distribusi $distribusi, array $dataPenyaluran, User $petugas): array
    {
        return DB::transaction(function () use ($distribusi, $dataPenyaluran, $petugas) {
            // Lock baris distribusi agar tidak terjadi pemotongan ganda secara bersamaan
            /** @var Distribusi $lockedDistribusi */
            $lockedDistribusi = Distribusi::query()
                ->with('paketBantuan.komponen')
                ->whereKey($distribusi->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedDistribusi->status === 'disalurkan') {
                throw new RuntimeException("Distribusi {$lockedDistribusi->kode} sudah tercatat disalurkan sebelumnya.");
            }

            if ($lockedDistribusi->status !== 'disetujui') {
                throw new RuntimeException("Penyaluran hanya dapat dicatat untuk rencana distribusi berstatus disetujui.");
            }

            $jumlahDisalurkan = (int) $dataPenyaluran['jumlah_disalurkan'];
            if ($jumlahDisalurkan <= 0) {
                throw new RuntimeException('Jumlah bantuan yang disalurkan harus lebih dari 0.');
            }

            if ($lockedDistribusi->jumlah_penerima > 0 && $jumlahDisalurkan > $lockedDistribusi->jumlah_penerima) {
                throw new RuntimeException(
                    "Jumlah disalurkan ({$jumlahDisalurkan}) melebihi target kuota KPM ({$lockedDistribusi->jumlah_penerima})."
                );
            }

            $kebutuhanBarang = $this->hitungKebutuhan($lockedDistribusi, $jumlahDisalurkan);
            $ringkasanPotongan = collect();

            foreach ($kebutuhanBarang as $item) {
                /** @var StokBantuan|null $stok */
                $stok = StokBantuan::query()
                    ->whereRaw('LOWER(TRIM(nama_barang)) = ?', [mb_strtolower(trim($item['nama_barang']))])
                    ->lockForUpdate()
                    ->first();

                if ($stok === null) {
                    throw new RuntimeException(
                        "Komoditas '{$item['nama_barang']}' belum terdaftar di stok gudang. Transaksi dibatalkan agar data tetap konsisten."
                    );
                }

                $qtyKeluar = (int) $item['jumlah_keluar'];
                if ($stok->jumlah < $qtyKeluar) {
                    throw new RuntimeException(
                        "Stok '{$stok->nama_barang}' di gudang tidak mencukupi (butuh {$qtyKeluar} {$stok->satuan}, tersedia {$stok->jumlah} {$stok->satuan}). Penyaluran dibatalkan."
                    );
                }

                $stokSebelum = (int) $stok->jumlah;
                $stok->decrement('jumlah', $qtyKeluar);
                $stok->refresh();

                $namaPaket = $lockedDistribusi->paketBantuan?->nama ?? 'Paket Bantuan';
                $mutasi = StokMutasi::create([
                    'stok_bantuan_id' => $stok->id,
                    'tipe' => 'keluar',
                    'jumlah' => $qtyKeluar,
                    'keterangan' => "Penyaluran otomatis [{$lockedDistribusi->kode}] ({$namaPaket}, {$jumlahDisalurkan} paket) oleh Petugas {$petugas->name}",
                    'user_id' => $petugas->id,
                ]);

                $ringkasanPotongan->push([
                    'stok_bantuan_id' => $stok->id,
                    'mutasi_id' => $mutasi->id,
                    'nama_barang' => $stok->nama_barang,
                    'satuan' => $stok->satuan,
                    'stok_sebelum' => $stokSebelum,
                    'jumlah_terpotong' => $qtyKeluar,
                    'sisa_stok' => (int) $stok->jumlah,
                ]);
            }

            $penyaluran = Penyaluran::create([
                'distribusi_id' => $lockedDistribusi->id,
                'tanggal_penyaluran' => $dataPenyaluran['tanggal_penyaluran'],
                'jumlah_disalurkan' => $jumlahDisalurkan,
                'keterangan' => $dataPenyaluran['keterangan'] ?? null,
                'foto_bukti' => $dataPenyaluran['foto_bukti'] ?? null,
                'user_id' => $petugas->id,
            ]);

            $lockedDistribusi->update([
                'status' => 'disalurkan',
            ]);

            return [
                'penyaluran' => $penyaluran,
                'ringkasan_stok' => $ringkasanPotongan,
            ];
        });
    }

    /**
     * Mengambil riwayat mutasi keluar yang tercatat otomatis untuk kode distribusi tertentu.
     *
     * @return Collection<int, StokMutasi>
     */
    public function riwayatMutasiDistribusi(Distribusi $distribusi): Collection
    {
        return StokMutasi::query()
            ->with(['stokBantuan', 'user'])
            ->where('tipe', 'keluar')
            ->where('keterangan', 'like', "%[{$distribusi->kode}]%")
            ->latest('id')
            ->get();
    }

    private function bulatkanKebutuhanStok(float $rawKebutuhan): int
    {
        $rounded = round($rawKebutuhan, 4);
        if (abs($rounded - round($rounded)) < 0.0001) {
            return (int) round($rounded);
        }

        return (int) ceil($rounded);
    }
}
