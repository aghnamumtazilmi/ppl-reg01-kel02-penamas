<?php

namespace App\Http\Controllers;

use App\Models\Distribusi;
use App\Services\SinkronisasiStokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class PenyaluranController extends Controller
{
    public function __construct(private readonly SinkronisasiStokService $sinkronisasiStokService)
    {
    }

    /**
     * Menampilkan daftar tugas penyaluran bantuan (siap disalurkan & riwayat tersalurkan).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $tabStatus = $request->input('status', 'disetujui');
        if (! in_array($tabStatus, ['disetujui', 'disalurkan'], true)) {
            $tabStatus = 'disetujui';
        }

        $query = Distribusi::query()
            ->with(['paketBantuan.komponen', 'petugas', 'realisasi.user'])
            ->withCount('penerima')
            ->where('status', $tabStatus);

        // Isolasi akses petugas: hanya lihat jadwal distribusi yang menugaskan dirinya
        if ($user->isPetugas()) {
            $query->whereHas('petugas', fn ($q) => $q->where('users.id', $user->id));
        }

        $daftarTugas = $query->latest('updated_at')->paginate(10)->withQueryString();

        $baseCountQuery = Distribusi::query();
        if ($user->isPetugas()) {
            $baseCountQuery->whereHas('petugas', fn ($q) => $q->where('users.id', $user->id));
        }

        $jumlahSiapSalur = (clone $baseCountQuery)->where('status', 'disetujui')->count();
        $jumlahDisalurkan = (clone $baseCountQuery)->where('status', 'disalurkan')->count();

        return view('penyaluran.index', compact(
            'daftarTugas',
            'tabStatus',
            'jumlahSiapSalur',
            'jumlahDisalurkan'
        ));
    }

    /**
     * Menampilkan detail tugas penyaluran, kalkulasi kebutuhan barang otomatis,
     * formulir serah terima, dan riwayat mutasi stok keluar otomatis.
     */
    public function show(Request $request, Distribusi $distribusi): View
    {
        $this->authorizeAccess($request, $distribusi);

        $distribusi->load(['paketBantuan.komponen', 'petugas', 'pembuat', 'penyetuju', 'realisasi.user']);

        $jumlahDefault = (int) old('jumlah_disalurkan', $distribusi->jumlah_penerima ?: max(1, $distribusi->penerima()->count()));
        $kalkulasiKebutuhan = $this->sinkronisasiStokService->hitungKebutuhan($distribusi, $jumlahDefault);
        $semuaStokCukup = $kalkulasiKebutuhan->every(fn (array $item) => $item['cukup'] === true);
        $daftarPenerima = $distribusi->penerima()->orderBy('nama')->paginate(15);
        $riwayatMutasi = $this->sinkronisasiStokService->riwayatMutasiDistribusi($distribusi);

        return view('penyaluran.show', compact(
            'distribusi',
            'jumlahDefault',
            'kalkulasiKebutuhan',
            'semuaStokCukup',
            'daftarPenerima',
            'riwayatMutasi'
        ));
    }

    /**
     * Menyimpan realisasi penyerahan bantuan sekaligus menjalankan sinkronisasi otomatis stok gudang.
     */
    public function store(Request $request, Distribusi $distribusi): RedirectResponse
    {
        $this->authorizeAccess($request, $distribusi);

        $validated = $request->validate([
            'tanggal_penyaluran' => ['required', 'date'],
            'jumlah_disalurkan' => ['required', 'integer', 'min:1'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'foto_bukti' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:5120'],
        ], [
            'tanggal_penyaluran.required' => 'Tanggal penyaluran wajib diisi.',
            'tanggal_penyaluran.date' => 'Format tanggal penyaluran tidak valid.',
            'jumlah_disalurkan.required' => 'Jumlah bantuan yang disalurkan wajib diisi.',
            'jumlah_disalurkan.integer' => 'Jumlah bantuan harus berupa bilangan bulat.',
            'jumlah_disalurkan.min' => 'Jumlah bantuan minimal 1 paket.',
            'foto_bukti.image' => 'Berkas foto bukti harus berupa gambar.',
            'foto_bukti.mimes' => 'Format foto harus JPG, JPEG, atau PNG.',
            'foto_bukti.max' => 'Ukuran foto bukti maksimal 5 MB.',
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto_bukti')) {
            $file = $request->file('foto_bukti');
            $fileName = 'bukti_' . $distribusi->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('uploads/penyaluran');
            if (! file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }
            $file->move($destinationPath, $fileName);
            $fotoPath = 'uploads/penyaluran/' . $fileName;
        }

        try {
            $hasil = $this->sinkronisasiStokService->prosesPenyaluranDanPotongStok(
                $distribusi,
                [
                    'tanggal_penyaluran' => $validated['tanggal_penyaluran'],
                    'jumlah_disalurkan' => (int) $validated['jumlah_disalurkan'],
                    'keterangan' => $validated['keterangan'] ?? null,
                    'foto_bukti' => $fotoPath,
                ],
                $request->user()
            );
        } catch (Throwable $e) {
            // Hapus berkas upload apabila transaksi basis data di-rollback
            if ($fotoPath && file_exists(public_path($fotoPath))) {
                @unlink(public_path($fotoPath));
            }

            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $ringkasan = $hasil['ringkasan_stok'];
        $detailPotongan = $ringkasan
            ->map(fn (array $item) => "{$item['nama_barang']} (-{$item['jumlah_terpotong']} {$item['satuan']}, sisa: {$item['sisa_stok']} {$item['satuan']})")
            ->implode('; ');

        $pesanSukses = $ringkasan->isNotEmpty()
            ? "Penyaluran berhasil dicatat dan stok gudang terpotong otomatis: {$detailPotongan}."
            : 'Realisasi penyaluran bantuan berhasil dicatat dan status berubah menjadi Disalurkan.';

        return redirect()
            ->route('penamas.penyaluran.show', $distribusi)
            ->with('success', $pesanSukses)
            ->with('stok_sync_summary', $ringkasan->all());
    }

    private function authorizeAccess(Request $request, Distribusi $distribusi): void
    {
        $user = $request->user();
        if ($user->canManage()) {
            return;
        }

        if ($user->isPetugas() && $distribusi->petugas()->where('users.id', $user->id)->exists()) {
            return;
        }

        abort(403, 'Anda tidak ditugaskan pada jadwal penyaluran bantuan ini.');
    }
}
