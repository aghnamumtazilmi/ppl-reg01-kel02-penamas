<?php

namespace App\Http\Controllers;

use App\Models\Penerima;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanController extends Controller
{
    /**
     * Menampilkan halaman Laporan Bantuan Pangan (F-11).
     * Saat ini mencakup PBI-031: Laporan Rekapitulasi Data Penerima per Kecamatan.
     */
    public function index(Request $request): View
    {
        if (! $request->user()?->canManage()) {
            abort(403, 'Halaman laporan hanya dapat diakses oleh Pimpinan dan Admin.');
        }

        $selectedKecamatan = trim((string) $request->input('kecamatan', ''));
        $selectedStatus = trim((string) $request->input('status', ''));
        $search = trim((string) $request->input('search', ''));

        // Ringkasan total keseluruhan penerima (aktif & nonaktif)
        $totalPenerima = Penerima::count();
        $totalAktif = Penerima::where('status', 'aktif')->count();
        $totalNonaktif = Penerima::where('status', 'nonaktif')->count();

        // Daftar kecamatan tersedia untuk opsi filter
        $daftarKecamatan = Penerima::query()
            ->select('kecamatan')
            ->distinct()
            ->orderBy('kecamatan')
            ->pluck('kecamatan');

        $totalKecamatan = $daftarKecamatan->count();

        // Query rekapitulasi agregat per kecamatan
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

        // Query data penerima lengkap dikelompokkan per kecamatan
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

        return view('laporan.index', compact(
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
        ));
    }
}
