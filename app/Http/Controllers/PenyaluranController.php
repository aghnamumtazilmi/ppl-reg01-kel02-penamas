<?php

namespace App\Http\Controllers;

use App\Models\Distribusi;
use App\Models\User;
use App\Services\SinkronisasiStokService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Throwable;

class PenyaluranController extends Controller
{
    public function __construct(private readonly SinkronisasiStokService $sinkronisasiStokService)
    {
    }
    /**
     * [PBI-025] AC 1: Melihat daftar tugas pembagian bantuan berstatus 'disetujui'
     * yang menugaskan petugas terkait.
     */
    public function index(Request $request)
    {
        $authUser = auth()->user();

        // [PBI-025] Kriteria 1: Hanya melihat rencana distribusi berstatus 'disetujui' atau 'disalurkan'
        $tabStatus = in_array($request->get('status'), ['disetujui', 'disalurkan'], true)
            ? $request->get('status')
            : 'disetujui';

        $query = Distribusi::with(['paketBantuan', 'petugas'])
            ->withCount('penerima')
            ->where('status', $tabStatus);

        // Petugas Lapangan hanya melihat tugas yang menugaskan dirinya sendiri;
        // Admin & Pimpinan melihat seluruh tugas penyaluran dari semua petugas.
        if ($authUser && $authUser->isPetugas()) {
            $query->whereHas('petugas', function ($q) use ($authUser) {
                $q->where('users.id', $authUser->id);
            });
        }

        $daftarTugas = $query->latest('updated_at')->paginate(10)->withQueryString();

        return view('penyaluran.index', compact('daftarTugas', 'tabStatus', 'authUser'));
    }

    /**
     * [PBI-025] AC 2: Melihat rincian tugas dan daftar nama warga (KPM)
     * yang wajib menerima bantuan pada rencana distribusi tersebut.
     */
    public function show($id)
    {
        $distribusi = Distribusi::with([
            'paketBantuan.komponen',
            'petugas',
            'pembuat',
            'penyetuju',
            'realisasi.user',
        ])->findOrFail($id);

        $this->authorizePenyaluranAccess($distribusi);

        // [PBI-025] Kriteria 2: Ambil daftar nama warga (KPM) yang wajib menerima bantuan
        $daftarPenerima = $distribusi->penerima()->paginate(15);

        // [F-10 / PBI-028 & PBI-030] Hitung kebutuhan komoditas & muat riwayat mutasi keluar otomatis
        $jumlahDefault = (int) old(
            'jumlah_disalurkan',
            $distribusi->penerima->count() ?: ($distribusi->jumlah_penerima ?: 1)
        );
        $kalkulasiKebutuhan = $this->sinkronisasiStokService->hitungKebutuhan($distribusi, $jumlahDefault);
        $semuaStokCukup = $kalkulasiKebutuhan->every(fn (array $item) => $item['cukup'] === true);
        $riwayatMutasi = $this->sinkronisasiStokService->riwayatMutasiDistribusi($distribusi);

        return view('penyaluran.show', compact(
            'distribusi',
            'daftarPenerima',
            'jumlahDefault',
            'kalkulasiKebutuhan',
            'semuaStokCukup',
            'riwayatMutasi'
        ));
    }

    /**
     * [PBI-026 & PBI-027] Mencatat Realisasi Penyerahan Bantuan & Unggah Foto Bukti
     * PBI-026 AC 1: Petugas mengisi tanggal penyerahan, jumlah bantuan yang diserahkan, dan keterangan.
     * PBI-026 AC 2: Status rencana distribusi otomatis berubah menjadi 'disalurkan'.
     * PBI-027 AC 1 & 2: Petugas dapat mengunggah berkas gambar foto serah terima bantuan & tersimpan aman.
     */
    public function storeRealisasi(Request $request, $id)
    {
        $distribusi = Distribusi::findOrFail($id);

        $this->authorizePenyaluranAccess($distribusi, requireDisetujui: true);

        // Validasi input realisasi dan foto berkas gambar
        $validated = $request->validate([
            'tanggal_penyaluran' => 'required|date',
            'jumlah_disalurkan'  => 'required|integer|min:1',
            'keterangan'         => 'nullable|string|max:1000',
            'foto_bukti'         => 'nullable|image|mimes:jpeg,png,jpg|max:5120', // PBI-027: maks 5MB
        ], [
            'tanggal_penyaluran.required' => 'Tanggal penyerahan wajib diisi.',
            'tanggal_penyaluran.date'     => 'Format tanggal penyerahan tidak valid.',
            'jumlah_disalurkan.required'  => 'Jumlah bantuan yang diserahkan wajib diisi.',
            'jumlah_disalurkan.integer'   => 'Jumlah bantuan harus berupa angka bulat.',
            'jumlah_disalurkan.min'       => 'Jumlah bantuan yang diserahkan minimal 1 paket.',
            'foto_bukti.image'            => 'Berkas foto bukti harus berupa file gambar.',
            'foto_bukti.mimes'            => 'Format foto harus berupa JPG, JPEG, atau PNG.',
            'foto_bukti.max'              => 'Ukuran foto maksimal adalah 5MB.',
        ]);

        // [PBI-027] Proses penyimpanan berkas gambar foto bukti secara aman di folder public/uploads/penyaluran
        $fotoPath = $request->hasFile('foto_bukti')
            ? $this->simpanFotoBukti($request->file('foto_bukti'), $distribusi->id)
            : null;

        // Dapatkan aktor pencatat realisasi & mutasi stok
        $actor = $this->resolveActorUser($distribusi);

        try {
            $hasil = $this->sinkronisasiStokService->prosesPenyaluranDanPotongStok(
                $distribusi,
                [
                    'tanggal_penyaluran' => $validated['tanggal_penyaluran'],
                    'jumlah_disalurkan'  => (int) $validated['jumlah_disalurkan'],
                    'keterangan'         => $validated['keterangan'] ?? null,
                    'foto_bukti'         => $fotoPath,
                ],
                $actor
            );
        } catch (Throwable $e) {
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
            ? "Realisasi penyerahan berhasil dicatat dan stok gudang terpotong otomatis: {$detailPotongan}."
            : 'Realisasi penyerahan bantuan berhasil dicatat dan status resmi berubah menjadi Disalurkan.';

        return redirect()->route('penyaluran.show', $distribusi->id)
            ->with('success', $pesanSukses)
            ->with('stok_sync_summary', $ringkasan->all());
    }

    /**
     * [PBI-027] Mengunggah atau memperbarui foto bukti dokumentasi serah terima
     * pada tugas yang sudah disalurkan.
     */
    public function uploadFoto(Request $request, $id)
    {
        $distribusi = Distribusi::with('realisasi')->findOrFail($id);

        $this->authorizePenyaluranAccess($distribusi);

        $request->validate([
            'foto_bukti' => 'required|image|mimes:jpeg,png,jpg|max:5120',
        ], [
            'foto_bukti.required' => 'Silakan pilih berkas foto bukti serah terima terlebih dahulu.',
            'foto_bukti.image'    => 'Berkas yang diunggah harus berupa file gambar.',
            'foto_bukti.mimes'    => 'Format foto harus berupa JPG, JPEG, atau PNG.',
            'foto_bukti.max'      => 'Ukuran foto maksimal adalah 5MB.',
        ]);

        // Proses penyimpanan berkas foto
        $fotoPath = $this->simpanFotoBukti($request->file('foto_bukti'), $distribusi->id);

        $oldFotoPath = $distribusi->realisasi?->foto_bukti ? public_path($distribusi->realisasi->foto_bukti) : null;
        $actor = $this->resolveActorUser($distribusi);
        $ringkasan = collect();

        try {
            if ($distribusi->realisasi) {
                $distribusi->realisasi->update(['foto_bukti' => $fotoPath]);
            } else {
                $jumlahPaket = (int) ($distribusi->penerima()->count() ?: ($distribusi->jumlah_penerima ?: 1));
                $hasil = $this->sinkronisasiStokService->prosesPenyaluranDanPotongStok(
                    $distribusi,
                    [
                        'tanggal_penyaluran' => now()->toDateString(),
                        'jumlah_disalurkan'  => $jumlahPaket,
                        'keterangan'         => null,
                        'foto_bukti'         => $fotoPath,
                    ],
                    $actor
                );
                $ringkasan = $hasil['ringkasan_stok'];
            }
        } catch (Throwable $e) {
            if (file_exists(public_path($fotoPath))) {
                @unlink(public_path($fotoPath));
            }

            return back()->with('error', $e->getMessage());
        }

        // Hapus file lama hanya setelah pembaruan berhasil
        if ($oldFotoPath && $oldFotoPath !== public_path($fotoPath) && file_exists($oldFotoPath)) {
            @unlink($oldFotoPath);
        }

        $detailPotongan = $ringkasan
            ->map(fn (array $item) => "{$item['nama_barang']} (-{$item['jumlah_terpotong']} {$item['satuan']}, sisa: {$item['sisa_stok']} {$item['satuan']})")
            ->implode('; ');

        $infoMutasi = $detailPotongan !== ''
            ? " Pengurangan stok & catatan mutasi keluar otomatis tercatat: {$detailPotongan}."
            : '';

        $redirect = redirect()->route('penyaluran.show', $distribusi->id)
            ->with('success', 'Foto dokumentasi bukti serah terima berhasil diunggah dan tersimpan aman!' . $infoMutasi);

        if ($ringkasan->isNotEmpty()) {
            $redirect->with('stok_sync_summary', $ringkasan->all());
        }

        return $redirect;
    }

    /**
     * Menyimpan file gambar foto bukti ke folder public/uploads/penyaluran dengan nama unik.
     */
    private function simpanFotoBukti(UploadedFile $file, int $distribusiId): string
    {
        $extension = $file->getClientOriginalExtension() ?: ($file->guessExtension() ?: 'jpg');
        $fileName = 'bukti_' . $distribusiId . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $extension;
        $destinationPath = public_path('uploads/penyaluran');
        if (!file_exists($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }
        $file->move($destinationPath, $fileName);

        return 'uploads/penyaluran/' . $fileName;
    }

    /**
     * Menentukan pengguna pencatat realisasi dan mutasi stok.
     */
    private function resolveActorUser(Distribusi $distribusi): User
    {
        return auth()->user()
            ?? User::where('role', 'petugas')->first()
            ?? User::find($distribusi->dibuat_oleh)
            ?? User::firstOrFail();
    }

    /**
     * [PBI-027] Menghapus berkas foto dokumentasi serah terima
     */
    public function deleteFoto($id)
    {
        $distribusi = Distribusi::with('realisasi')->findOrFail($id);

        $this->authorizePenyaluranAccess($distribusi);

        if ($distribusi->realisasi && $distribusi->realisasi->foto_bukti) {
            $filePath = public_path($distribusi->realisasi->foto_bukti);
            if (file_exists($filePath)) {
                @unlink($filePath);
            }
            $distribusi->realisasi->update(['foto_bukti' => null]);
        }

        return redirect()->route('penyaluran.show', $distribusi->id)
            ->with('success', 'Foto dokumentasi serah terima berhasil dihapus.');
    }

    /**
     * Memastikan status distribusi valid untuk modul Penyaluran dan petugas yang login
     * memang ditugaskan pada distribusi tersebut (kecuali Admin/Pimpinan).
     */
    private function authorizePenyaluranAccess(Distribusi $distribusi, bool $requireDisetujui = false): void
    {
        if ($requireDisetujui) {
            if ($distribusi->status !== 'disetujui') {
                abort(403, 'Aksi ditolak: Realisasi hanya dapat dicatat untuk tugas berstatus Disetujui.');
            }
        } elseif (!in_array($distribusi->status, ['disetujui', 'disalurkan'], true)) {
            abort(403, 'Akses ditolak: Rencana distribusi ini belum disetujui untuk penyaluran.');
        }

        $user = auth()->user();
        if (!$user) {
            return;
        }

        if ($user->isPetugas()) {
            $isAssigned = $distribusi->petugas()->where('users.id', $user->id)->exists();
            if (!$isAssigned) {
                abort(403, 'Akses ditolak: Anda tidak ditugaskan pada tugas penyaluran ini.');
            }
        } elseif (!$user->canManage()) {
            abort(403, 'Anda tidak memiliki hak akses ke modul penyaluran bantuan.');
        }
    }
}
