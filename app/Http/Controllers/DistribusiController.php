<?php

namespace App\Http\Controllers;

use App\Models\Distribusi;
use App\Models\PaketBantuan;
use App\Models\Penerima;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Class DistribusiController
 *
 * Menangani modul Rencana Distribusi & Alur Pengajuan/Persetujuan (F-08 - Sprint 2)
 * PIC: Riyan Saefuloh
 */
class DistribusiController extends Controller
{
    /**
     * Pastikan hanya Admin atau Pimpinan yang dapat mengakses modul rencana distribusi.
     */
    private function ensureCanManage(): void
    {
        if (auth()->check() && ! auth()->user()->canManage()) {
            abort(403, 'Hanya Admin dan Pimpinan yang memiliki akses ke rencana distribusi.');
        }
    }

    /**
     * Menampilkan daftar rencana distribusi beserta filter status dan pencarian.
     */
    public function index(Request $request): View
    {
        $this->ensureCanManage();

        $query = Distribusi::with(['paketBantuan', 'pembuat', 'penyetuju']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('kode', 'like', "%{$search}%")
                  ->orWhere('wilayah', 'like', "%{$search}%")
                  ->orWhere('periode', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $distribusiList = $query->latest()->paginate(10)->withQueryString();

        $stats = [
            'total' => Distribusi::count(),
            'draft' => Distribusi::where('status', 'draft')->count(),
            'diajukan' => Distribusi::where('status', 'diajukan')->count(),
            'disetujui' => Distribusi::where('status', 'disetujui')->count(),
            'ditolak' => Distribusi::where('status', 'ditolak')->count(),
        ];

        return view('distribusi.index', compact('distribusiList', 'stats'));
    }

    /**
     * Menampilkan halaman detail rencana distribusi.
     */
    public function show(Distribusi $distribusi): View
    {
        $this->ensureCanManage();

        $distribusi->load([
            'paketBantuan.komponen',
            'pembuat',
            'penyetuju',
            'penerima',
            'petugas',
        ]);

        $daftarPaket = collect();
        $daftarPenerima = collect();
        $daftarPetugas = collect();

        if ($distribusi->status === 'ditolak' && auth()->user()?->isAdmin()) {
            $daftarPaket = PaketBantuan::orderBy('nama')->get();
            $daftarPenerima = Penerima::where('status', 'aktif')
                ->where('kecamatan', $distribusi->wilayah)
                ->orderBy('nama')
                ->get();
            $daftarPetugas = User::where('role', 'petugas')
                ->orderBy('name')
                ->get();
        }

        return view('distribusi.show', compact(
            'distribusi',
            'daftarPaket',
            'daftarPenerima',
            'daftarPetugas'
        ));
    }

    /**
     * PBI-022: Mengajukan rencana distribusi berstatus Draf ke Pimpinan.
     *
     * Web Route: POST /distribusi/{distribusi}/ajukan
     */
    public function ajukan(Request $request, Distribusi $distribusi): RedirectResponse
    {
        $this->ensureCanManage();

        // Hanya Admin yang berhak mengajukan rencana distribusi
        if (! auth()->user()->isAdmin()) {
            return redirect()->route('penamas.distribusi.index')
                ->with('error', 'Hanya Admin yang dapat mengajukan rencana distribusi ke Pimpinan.');
        }

        // Validasi status harus masih Draf
        if ($distribusi->status !== 'draft') {
            return redirect()->route('penamas.distribusi.index')
                ->with('error', "Rencana distribusi {$distribusi->kode} tidak dapat diajukan karena berstatus '{$distribusi->status}'.");
        }

        $distribusi->update([
            'status' => 'diajukan',
            'tanggal_pengajuan' => now(),
        ]);

        return redirect()->route('penamas.distribusi.index')
            ->with('success', "Rencana distribusi {$distribusi->kode} berhasil diajukan ke Pimpinan untuk persetujuan.");
    }

    /**
     * Validasi akses Pimpinan dan status pengajuan sebelum review (PBI-023).
     */
    private function validatePimpinanReview(Distribusi $distribusi): ?RedirectResponse
    {
        if (! auth()->user()->isPimpinan()) {
            return redirect()->route('penamas.distribusi.index')
                ->with('error', 'Hanya Pimpinan yang berhak menyetujui atau menolak pengajuan distribusi.');
        }

        if ($distribusi->status !== 'diajukan') {
            return redirect()->route('penamas.distribusi.index')
                ->with('error', "Rencana distribusi {$distribusi->kode} tidak dalam status menunggu persetujuan.");
        }

        return null;
    }

    /**
     * PBI-023: Pimpinan menyetujui pengajuan rencana distribusi.
     *
     * Web Route: POST /distribusi/{distribusi}/setujui
     */
    public function setujui(Request $request, Distribusi $distribusi): RedirectResponse
    {
        $this->ensureCanManage();

        if ($redirect = $this->validatePimpinanReview($distribusi)) {
            return $redirect;
        }

        $validated = $request->validate([
            'catatan_persetujuan' => ['nullable', 'string', 'max:1000'],
        ]);

        $distribusi->update([
            'status' => 'disetujui',
            'catatan_persetujuan' => $validated['catatan_persetujuan'] ?: 'Disetujui oleh Pimpinan.',
            'disetujui_oleh' => auth()->id(),
            'tanggal_persetujuan' => now(),
        ]);

        return redirect()->route('penamas.distribusi.index')
            ->with('success', "Rencana distribusi {$distribusi->kode} telah disetujui dan siap disalurkan.");
    }

    /**
     * PBI-023: Pimpinan menolak pengajuan rencana distribusi (wajib alasan).
     *
     * Web Route: POST /distribusi/{distribusi}/tolak
     */
    public function tolak(Request $request, Distribusi $distribusi): RedirectResponse
    {
        $this->ensureCanManage();

        if ($redirect = $this->validatePimpinanReview($distribusi)) {
            return $redirect;
        }

        $validated = $request->validate([
            'catatan_persetujuan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'catatan_persetujuan.required' => 'Alasan penolakan wajib diisi oleh Pimpinan.',
            'catatan_persetujuan.min' => 'Alasan penolakan minimal terdiri dari 5 karakter.',
        ]);

        $distribusi->update([
            'status' => 'ditolak',
            'catatan_persetujuan' => $validated['catatan_persetujuan'],
            'disetujui_oleh' => auth()->id(),
            'tanggal_persetujuan' => now(),
        ]);

        return redirect()->route('penamas.distribusi.index')
            ->with('success', "Pengajuan distribusi {$distribusi->kode} telah ditolak beserta catatan evaluasi.");
    }

    /**
     * PBI-024: Admin merevisi rencana distribusi yang ditolak Pimpinan dan mengajukan kembali.
     *
     * Web Route: POST /distribusi/{distribusi}/ajukan-kembali
     */
    public function ajukanKembali(Request $request, Distribusi $distribusi): RedirectResponse
    {
        $this->ensureCanManage();

        if (! auth()->user()->isAdmin()) {
            return redirect()->route('penamas.distribusi.index')
                ->with('error', 'Hanya Admin yang dapat merevisi dan mengajukan kembali rencana distribusi.');
        }

        if ($distribusi->status !== 'ditolak') {
            return redirect()->route('penamas.distribusi.index')
                ->with('error', "Hanya rencana berstatus 'ditolak' yang dapat direvisi dan diajukan kembali.");
        }

        $validated = $request->validate([
            'periode' => ['required', 'string', 'max:50'],
            'paket_bantuan_id' => ['required', 'exists:paket_bantuan,id'],
            'jumlah_penerima' => ['nullable', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'penerima_ids' => ['nullable', 'array'],
            'penerima_ids.*' => ['exists:penerima,id'],
            'petugas_ids' => ['nullable', 'array'],
            'petugas_ids.*' => ['exists:users,id'],
        ], [
            'periode.required' => 'Periode distribusi wajib diisi.',
            'paket_bantuan_id.required' => 'Paket bantuan wajib dipilih.',
            'jumlah_penerima.min' => 'Kuota penerima minimal 1 KPM.',
        ]);

        DB::transaction(function () use ($request, $distribusi, $validated) {
            $penerimaIds = $request->input('penerima_ids', []);
            if ($request->has('has_penerima_input')) {
                $distribusi->penerima()->sync($penerimaIds);
            }

            if ($request->has('has_petugas_input')) {
                $distribusi->petugas()->sync($request->input('petugas_ids', []));
            }

            $jumlahPenerima = count($penerimaIds) > 0
                ? count($penerimaIds)
                : (int) ($validated['jumlah_penerima'] ?? $distribusi->jumlah_penerima);

            $distribusi->update([
                'periode' => $validated['periode'],
                'paket_bantuan_id' => $validated['paket_bantuan_id'],
                'jumlah_penerima' => $jumlahPenerima,
                'catatan' => $validated['catatan'] ?? $distribusi->catatan,
                'status' => 'diajukan',
                'catatan_persetujuan' => null,
                'disetujui_oleh' => null,
                'tanggal_pengajuan' => now(),
                'tanggal_persetujuan' => null,
            ]);
        });

        return redirect()->route('penamas.distribusi.index')
            ->with('success', "Rencana distribusi {$distribusi->kode} berhasil direvisi dan diajukan kembali ke Pimpinan.");
    }
}
