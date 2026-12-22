<?php

namespace App\Http\Controllers;

use App\Models\Distribusi;
use App\Models\Penerima;
use App\Models\Penyaluran;
use App\Models\StokBantuan;
use App\Models\StokMutasi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class LaporanController extends Controller
{
    private const ALLOWED_TABS = ['penerima', 'stok', 'distribusi', 'semua'];

    /**
     * Menampilkan halaman Laporan Bantuan Pangan (F-11):
     * - PBI-031: Rekapitulasi data penerima (aktif/nonaktif) per kecamatan
     * - PBI-032: Posisi saldo stok komoditas barang gudang siap cetak
     * - PBI-033: Laporan distribusi dan penyaluran dengan filter rentang tanggal
     */
    public function index(Request $request): View
    {
        if (! $request->user()?->canManage()) {
            abort(403, 'Halaman laporan hanya dapat diakses oleh Pimpinan dan Admin.');
        }

        $activeTab = (string) $request->input('tab', 'penerima');
        if (! in_array($activeTab, self::ALLOWED_TABS, true)) {
            $activeTab = 'penerima';
        }

        $penerimaData = $this->buildPenerimaReport($request);
        $stokData = $this->buildStokReport($request);
        $distribusiData = $this->buildDistribusiReport($request);

        return view('laporan.index', array_merge(
            ['activeTab' => $activeTab],
            $penerimaData,
            $stokData,
            $distribusiData
        ));
    }

    /**
     * PBI-031: Agregasi dan daftar penerima (KPM) dikelompokkan per kecamatan.
     */
    private function buildPenerimaReport(Request $request): array
    {
        $selectedKecamatan = trim((string) $request->input('kecamatan', ''));
        $selectedStatus = trim((string) $request->input('status', ''));
        $search = trim((string) $request->input('search', ''));

        $totalPenerima = Penerima::count();
        $totalAktif = Penerima::where('status', 'aktif')->count();
        $totalNonaktif = Penerima::where('status', 'nonaktif')->count();

        $daftarKecamatan = Penerima::query()
            ->select('kecamatan')
            ->distinct()
            ->orderBy('kecamatan')
            ->pluck('kecamatan');

        $totalKecamatan = $daftarKecamatan->count();

        $rekapQuery = Penerima::query()
            ->selectRaw(
                "kecamatan,
                 COUNT(*) as total,
                 SUM(CASE WHEN status = 'aktif' THEN 1 ELSE 0 END) as total_aktif,
                 SUM(CASE WHEN status = 'nonaktif' THEN 1 ELSE 0 END) as total_nonaktif"
            )
            ->groupBy('kecamatan')
            ->orderBy('kecamatan');

        if ($selectedKecamatan !== '') {
            $rekapQuery->where('kecamatan', $selectedKecamatan);
        }

        $rekapPerKecamatan = $rekapQuery->get();

        $penerimaQuery = Penerima::query()
            ->orderBy('kecamatan')
            ->orderBy('kelurahan')
            ->orderBy('nama');

        if ($selectedKecamatan !== '') {
            $penerimaQuery->where('kecamatan', $selectedKecamatan);
        }

        if (in_array($selectedStatus, ['aktif', 'nonaktif'], true)) {
            $penerimaQuery->where('status', $selectedStatus);
        }

        if ($search !== '') {
            $penerimaQuery->where(function ($query) use ($search) {
                $query->where('nik', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%")
                    ->orWhere('kelurahan', 'like', "%{$search}%");
            });
        }

        $penerimaList = $penerimaQuery->get();
        $penerimaPerKecamatan = $penerimaList->groupBy('kecamatan');

        return compact(
            'totalPenerima',
            'totalAktif',
            'totalNonaktif',
            'totalKecamatan',
            'daftarKecamatan',
            'rekapPerKecamatan',
            'penerimaPerKecamatan',
            'penerimaList',
            'selectedKecamatan',
            'selectedStatus',
            'search'
        );
    }

    /**
     * PBI-032: Laporan posisi saldo stok barang gudang beserta mutasi dan status pengadaan.
     */
    private function buildStokReport(Request $request): array
    {
        $stokSearch = trim((string) $request->input('stok_search', ''));
        $stokKondisi = trim((string) $request->input('stok_kondisi', ''));

        $totalJenisBarang = StokBantuan::count();
        $totalSaldoStok = (int) StokBantuan::sum('jumlah');
        $jumlahStokHabis = StokBantuan::where('jumlah', '<=', 0)->count();
        $jumlahStokMenipis = StokBantuan::where('jumlah', '>', 0)->where('jumlah', '<=', 10)->count();
        $jumlahStokAman = StokBantuan::where('jumlah', '>', 10)->count();

        $totalMutasiMasuk = (int) StokMutasi::where('tipe', 'masuk')->sum('jumlah');
        $totalMutasiKeluar = (int) StokMutasi::where('tipe', 'keluar')->sum('jumlah');

        $stokQuery = StokBantuan::query()
            ->withSum(['mutasi as total_masuk' => fn ($q) => $q->where('tipe', 'masuk')], 'jumlah')
            ->withSum(['mutasi as total_keluar' => fn ($q) => $q->where('tipe', 'keluar')], 'jumlah')
            ->orderBy('jumlah')
            ->orderBy('nama_barang');

        if ($stokSearch !== '') {
            $stokQuery->where(function ($query) use ($stokSearch) {
                $query->where('nama_barang', 'like', "%{$stokSearch}%")
                    ->orWhere('satuan', 'like', "%{$stokSearch}%");
            });
        }

        if ($stokKondisi === 'habis') {
            $stokQuery->where('jumlah', '<=', 0);
        } elseif ($stokKondisi === 'menipis') {
            $stokQuery->where('jumlah', '>', 0)->where('jumlah', '<=', 10);
        } elseif ($stokKondisi === 'aman') {
            $stokQuery->where('jumlah', '>', 10);
        }

        $stokList = $stokQuery->get();

        return compact(
            'stokList',
            'stokSearch',
            'stokKondisi',
            'totalJenisBarang',
            'totalSaldoStok',
            'jumlahStokHabis',
            'jumlahStokMenipis',
            'jumlahStokAman',
            'totalMutasiMasuk',
            'totalMutasiKeluar'
        );
    }

    /**
     * PBI-033: Laporan distribusi dan realisasi penyaluran berdasarkan rentang tanggal.
     */
    private function buildDistribusiReport(Request $request): array
    {
        $tanggalAwal = $this->normalizeDateInput((string) $request->input('tanggal_awal', ''));
        $tanggalAkhir = $this->normalizeDateInput((string) $request->input('tanggal_akhir', ''));
        $distribusiWilayah = trim((string) $request->input('wilayah', ''));
        $distribusiStatus = trim((string) $request->input('distribusi_status', ''));

        // Pastikan urutan tanggal valid jika kedua batas diisi terbalik
        if ($tanggalAwal !== '' && $tanggalAkhir !== '' && $tanggalAwal > $tanggalAkhir) {
            [$tanggalAwal, $tanggalAkhir] = [$tanggalAkhir, $tanggalAwal];
        }

        $daftarWilayahDistribusi = Distribusi::query()
            ->select('wilayah')
            ->distinct()
            ->orderBy('wilayah')
            ->pluck('wilayah');

        $distribusiQuery = Distribusi::query()
            ->with(['paketBantuan', 'pembuat', 'penyetuju', 'penyaluran.user'])
            ->latest('updated_at');

        if ($distribusiWilayah !== '') {
            $distribusiQuery->where('wilayah', $distribusiWilayah);
        }

        if (in_array($distribusiStatus, ['draft', 'diajukan', 'disetujui', 'ditolak', 'disalurkan'], true)) {
            $distribusiQuery->where('status', $distribusiStatus);
        }

        if ($tanggalAwal !== '' || $tanggalAkhir !== '') {
            $distribusiQuery->where(function ($query) use ($tanggalAwal, $tanggalAkhir) {
                // Cocokkan berdasarkan tanggal_penyaluran jika sudah ada catatan penyaluran
                $query->whereHas('penyaluran', function ($pq) use ($tanggalAwal, $tanggalAkhir) {
                    if ($tanggalAwal !== '') {
                        $pq->whereDate('tanggal_penyaluran', '>=', $tanggalAwal);
                    }
                    if ($tanggalAkhir !== '') {
                        $pq->whereDate('tanggal_penyaluran', '<=', $tanggalAkhir);
                    }
                })
                // Atau fallback ke tanggal persetujuan / pengajuan / pembuatan jika belum ada catatan penyaluran
                ->orWhere(function ($fallbackQuery) use ($tanggalAwal, $tanggalAkhir) {
                    $fallbackQuery->whereDoesntHave('penyaluran');
                    if ($tanggalAwal !== '') {
                        $fallbackQuery->whereRaw(
                            'DATE(COALESCE(tanggal_persetujuan, tanggal_pengajuan, created_at)) >= ?',
                            [$tanggalAwal]
                        );
                    }
                    if ($tanggalAkhir !== '') {
                        $fallbackQuery->whereRaw(
                            'DATE(COALESCE(tanggal_persetujuan, tanggal_pengajuan, created_at)) <= ?',
                            [$tanggalAkhir]
                        );
                    }
                });
            });
        }

        $distribusiList = $distribusiQuery->get();

        // Hitung jumlah berhasil disalurkan per baris secara akurat sesuai filter tanggal
        $distribusiList->each(function (Distribusi $distribusi) use ($tanggalAwal, $tanggalAkhir) {
            $matchingPenyaluran = $this->filterPenyaluranByDate($distribusi->penyaluran, $tanggalAwal, $tanggalAkhir);

            if ($distribusi->penyaluran->isNotEmpty()) {
                $disalurkan = (int) $matchingPenyaluran->sum('jumlah_disalurkan');
                $tanggalReferensi = $matchingPenyaluran->sortByDesc('tanggal_penyaluran')->first()?->tanggal_penyaluran;
            } else {
                $disalurkan = $distribusi->status === 'disalurkan' ? (int) $distribusi->jumlah_penerima : 0;
                $tanggalReferensi = $distribusi->tanggal_persetujuan
                    ?? $distribusi->tanggal_pengajuan
                    ?? $distribusi->created_at;
            }

            $distribusi->setAttribute('total_disalurkan_periode', $disalurkan);
            $distribusi->setAttribute('tanggal_referensi_laporan', $tanggalReferensi);
        });

        // Query rincian realisasi penyaluran langsung untuk tabel audit serah terima lapangan
        $penyaluranQuery = Penyaluran::query()
            ->with(['distribusi.paketBantuan', 'user'])
            ->latest('tanggal_penyaluran')
            ->latest('id');

        if ($tanggalAwal !== '') {
            $penyaluranQuery->whereDate('tanggal_penyaluran', '>=', $tanggalAwal);
        }
        if ($tanggalAkhir !== '') {
            $penyaluranQuery->whereDate('tanggal_penyaluran', '<=', $tanggalAkhir);
        }
        if ($distribusiWilayah !== '') {
            $penyaluranQuery->whereHas('distribusi', fn ($dq) => $dq->where('wilayah', $distribusiWilayah));
        }
        if (in_array($distribusiStatus, ['draft', 'diajukan', 'disetujui', 'ditolak', 'disalurkan'], true)) {
            $penyaluranQuery->whereHas('distribusi', fn ($dq) => $dq->where('status', $distribusiStatus));
        }

        $penyaluranList = $penyaluranQuery->get();

        $totalRencanaDistribusi = $distribusiList->count();
        $totalTargetPenerimaDistribusi = (int) $distribusiList->sum('jumlah_penerima');
        $totalDistribusiSelesai = $distribusiList->where('status', 'disalurkan')->count();
        $totalBantuanDisalurkan = (int) $distribusiList->sum('total_disalurkan_periode');

        return compact(
            'tanggalAwal',
            'tanggalAkhir',
            'distribusiWilayah',
            'distribusiStatus',
            'daftarWilayahDistribusi',
            'distribusiList',
            'penyaluranList',
            'totalRencanaDistribusi',
            'totalTargetPenerimaDistribusi',
            'totalDistribusiSelesai',
            'totalBantuanDisalurkan'
        );
    }

    private function normalizeDateInput(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return '';
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $trimmed)->format('Y-m-d');
        } catch (\Throwable) {
            return '';
        }
    }

    private function filterPenyaluranByDate(Collection $penyaluranItems, string $tanggalAwal, string $tanggalAkhir): Collection
    {
        return $penyaluranItems->filter(function (Penyaluran $item) use ($tanggalAwal, $tanggalAkhir) {
            $tgl = $item->tanggal_penyaluran?->format('Y-m-d');
            if ($tgl === null) {
                return false;
            }
            if ($tanggalAwal !== '' && $tgl < $tanggalAwal) {
                return false;
            }
            if ($tanggalAkhir !== '' && $tgl > $tanggalAkhir) {
                return false;
            }

            return true;
        });
    }
}
