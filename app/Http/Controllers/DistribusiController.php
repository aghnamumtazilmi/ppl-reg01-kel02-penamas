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

        $statusMeta = PemantauanDistribusiController::STATUS_META;
        $allowedStatuses = array_keys($statusMeta);
        $selectedStatus = $request->input('status');
        $search = trim((string) $request->input('search', ''));

        if ($selectedStatus && ! in_array($selectedStatus, $allowedStatuses, true)) {
            $selectedStatus = null;
        }

        $query = Distribusi::with(['paketBantuan', 'pembuat', 'penyetuju', 'penyaluran'])
            ->withCount(['penerima', 'petugas'])
            ->latest('updated_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('kode', 'like', "%{$search}%")
                  ->orWhere('wilayah', 'like', "%{$search}%")
                  ->orWhere('periode', 'like', "%{$search}%")
                  ->orWhereHas('paketBantuan', function ($pq) use ($search) {
                      $pq->where('nama', 'like', "%{$search}%");
                  });
            });
        }

        if ($selectedStatus) {
            $query->where('status', $selectedStatus);
        }

        $distribusiList = $query->paginate(10)->withQueryString();

        $rawCounts = Distribusi::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [];
        foreach ($allowedStatuses as $key) {
            $statusCounts[$key] = (int) ($rawCounts[$key] ?? 0);
        }
        $totalSemua = array_sum($statusCounts);

        $stats = [
            'total' => $totalSemua,
            'draft' => $statusCounts['draft'] ?? 0,
            'diajukan' => $statusCounts['diajukan'] ?? 0,
            'disetujui' => $statusCounts['disetujui'] ?? 0,
            'ditolak' => $statusCounts['ditolak'] ?? 0,
            'disalurkan' => $statusCounts['disalurkan'] ?? 0,
        ];

        return view('distribusi.index', compact(
            'distribusiList',
            'stats',
            'statusMeta',
            'statusCounts',
            'totalSemua',
            'selectedStatus',
            'search'
        ));
    }

    /**
     * PBI-019, PBI-020, PBI-021 (F-07): Menampilkan formulir pembuatan rencana distribusi baru beserta KPM & petugas.
     */
    public function create(): View
    {
        $this->ensureCanManage();

        $kodePreview = Distribusi::generateKode();
        $paketList   = PaketBantuan::with('komponen')->orderBy('nama')->get();

        $penerimaList = Penerima::where('status', 'aktif')
            ->orderBy('nama')
            ->get(['id', 'nik', 'nama', 'kelurahan', 'kecamatan', 'alamat']);

        $wilayahList = $penerimaList->pluck('kecamatan')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $petugasList = User::where('role', 'petugas')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('distribusi.create', compact(
            'kodePreview',
            'paketList',
            'wilayahList',
            'penerimaList',
            'petugasList'
        ));
    }

    /**
     * PBI-019, PBI-020, PBI-021 (F-07): Menyimpan rencana distribusi, KPM sasaran, dan petugas lapangan.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->ensureCanManage();

        $validated = $request->validate([
            'periode'          => 'required_without:periode_bulan|nullable|string|max:100',
            'periode_bulan'    => 'required_without:periode|nullable|date_format:Y-m',
            'periode_tahap'    => 'nullable|string|max:50',
            'wilayah'          => 'required|string|max:100',
            'paket_bantuan_id' => 'required|exists:paket_bantuan,id',
            'catatan'          => 'nullable|string|max:1000',
            'penerima_ids'     => 'required|array|min:1',
            'penerima_ids.*'   => 'exists:penerima,id',
            'petugas_ids'      => 'required|array|min:1',
            'petugas_ids.*'    => 'exists:users,id',
        ], [
            'periode.required_without'       => 'Bulan & tahun periode distribusi wajib dipilih.',
            'periode_bulan.required_without' => 'Bulan & tahun periode distribusi wajib dipilih.',
            'periode_bulan.date_format'      => 'Format bulan & tahun periode tidak valid.',
            'wilayah.required'               => 'Wilayah / kecamatan target wajib dipilih.',
            'paket_bantuan_id.required'      => 'Paket bantuan wajib dipilih.',
            'paket_bantuan_id.exists'        => 'Paket bantuan yang dipilih tidak valid.',
            'penerima_ids.required'          => 'Minimal satu warga penerima (KPM) wajib dipilih.',
            'penerima_ids.min'               => 'Minimal satu warga penerima (KPM) wajib dipilih.',
            'petugas_ids.required'           => 'Minimal satu petugas lapangan wajib ditugaskan.',
            'petugas_ids.min'                => 'Minimal satu petugas lapangan wajib ditugaskan.',
        ]);

        // Gabungkan Bulan & Tahun + Tahap menjadi satu string periode
        $periodeFormatted = $validated['periode'] ?? null;
        if (! empty($validated['periode_bulan'])) {
            [$tahun, $bulan] = explode('-', $validated['periode_bulan']);
            $namaBulan = [
                '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
                '04' => 'April',   '05' => 'Mei',      '06' => 'Juni',
                '07' => 'Juli',    '08' => 'Agustus',  '09' => 'September',
                '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
            ][$bulan] ?? $bulan;

            $periodeFormatted = $namaBulan . ' ' . $tahun;
            if (! empty(trim((string) ($validated['periode_tahap'] ?? '')))) {
                $periodeFormatted .= ' / ' . trim($validated['periode_tahap']);
            }
        }
        $validated['periode'] = $periodeFormatted;

        // Pastikan seluruh KPM yang dipilih berstatus aktif dan berada di wilayah sasaran
        $validPenerimaIds = Penerima::whereIn('id', $validated['penerima_ids'])
            ->where('status', 'aktif')
            ->where('kecamatan', $validated['wilayah'])
            ->pluck('id')
            ->all();

        if (count($validPenerimaIds) !== count(array_unique($validated['penerima_ids']))) {
            return back()
                ->withInput()
                ->withErrors(['penerima_ids' => 'Terdapat penerima yang tidak aktif atau tidak sesuai dengan wilayah target.']);
        }

        // Pastikan seluruh pengguna yang ditugaskan memiliki peran petugas
        $validPetugasIds = User::whereIn('id', $validated['petugas_ids'])
            ->where('role', 'petugas')
            ->pluck('id')
            ->all();

        if (count($validPetugasIds) !== count(array_unique($validated['petugas_ids']))) {
            return back()
                ->withInput()
                ->withErrors(['petugas_ids' => 'Terdapat akun yang dipilih bukan berperan sebagai Petugas Lapangan.']);
        }

        $distribusi = DB::transaction(function () use ($validated, $validPenerimaIds, $validPetugasIds) {
            $distribusi = Distribusi::create([
                'kode'             => Distribusi::generateKode(),
                'periode'          => $validated['periode'],
                'wilayah'          => $validated['wilayah'],
                'paket_bantuan_id' => $validated['paket_bantuan_id'],
                'jumlah_penerima'  => count($validPenerimaIds),
                'status'           => 'draft',
                'catatan'          => $validated['catatan'] ?? null,
                'dibuat_oleh'      => auth()->id(),
            ]);

            $distribusi->penerima()->sync($validPenerimaIds);
            $distribusi->petugas()->sync($validPetugasIds);

            return $distribusi;
        });

        return redirect()
            ->route('penamas.distribusi.index')
            ->with('success', "Rencana distribusi {$distribusi->kode} ({$distribusi->jumlah_penerima} KPM, " . count($validPetugasIds) . ' petugas) berhasil dibuat dengan status Draft.');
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
            'penerima' => fn ($q) => $q->orderBy('nama'),
            'petugas' => fn ($q) => $q->orderBy('name'),
            'penyaluran' => fn ($q) => $q->with('user')->latest('tanggal_penyaluran')->latest('created_at'),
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

        $statusMeta = PemantauanDistribusiController::STATUS_META;
        $currentMeta = $statusMeta[$distribusi->status] ?? $statusMeta['draft'];
        $galeriFoto = PemantauanDistribusiController::buildGaleriFoto($distribusi);
        $timeline = PemantauanDistribusiController::buildApprovalTimeline($distribusi);

        return view('distribusi.show', compact(
            'distribusi',
            'daftarPaket',
            'daftarPenerima',
            'daftarPetugas',
            'currentMeta',
            'statusMeta',
            'galeriFoto',
            'timeline'
        ));
    }

    /**
     * F-12: Menghapus rencana distribusi yang masih berstatus Draf (khusus Admin).
     */
    public function destroy(Request $request, Distribusi $distribusi): RedirectResponse
    {
        $this->ensureCanManage();

        if (! $request->user()?->isAdmin()) {
            abort(403, 'Hanya Admin yang berhak menghapus draf rencana distribusi.');
        }

        if ($distribusi->status !== 'draft') {
            return redirect()
                ->route('penamas.distribusi.index')
                ->with('error', "Rencana distribusi {$distribusi->kode} tidak dapat dihapus karena sudah berstatus '{$distribusi->status}'. Hanya rencana berstatus Draf yang dapat dihapus.");
        }

        $kode = $distribusi->kode;
        $wilayah = $distribusi->wilayah;

        DB::transaction(function () use ($distribusi) {
            $distribusi->penerima()->detach();
            $distribusi->petugas()->detach();
            $distribusi->delete();
        });

        return redirect()
            ->route('penamas.distribusi.index')
            ->with('success', "Draf rencana distribusi {$kode} (Kec. {$wilayah}) berhasil dihapus.");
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
