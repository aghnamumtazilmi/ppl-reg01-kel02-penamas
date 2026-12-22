<?php

namespace App\Http\Controllers;

use App\Models\Distribusi;
use App\Models\Penyaluran;
use App\Models\StokBantuan;
use App\Models\StokMutasi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PenyaluranController extends Controller
{
    /**
     * [PBI-025] AC 1: Melihat daftar tugas pembagian bantuan berstatus 'disetujui'
     * yang menugaskan petugas terkait.
     */
    public function index(Request $request)
    {
        // Dapatkan data petugas lapangan
        $daftarPetugas = User::where('role', 'petugas')->get();
        $authUser = auth()->user();

        // Jika login sebagai Petugas Lapangan, kunci ke akunnya sendiri (cegah manipulasi query ?petugas_id=)
        if ($authUser && $authUser->isPetugas()) {
            $currentPetugas = $authUser;
        } else {
            // Admin / Pimpinan dapat mensimulasikan tampilan per petugas melalui dropdown
            $petugasId = $request->get('petugas_id', optional($daftarPetugas->first())->id);
            $currentPetugas = $daftarPetugas->firstWhere('id', $petugasId) ?? $daftarPetugas->first();
        }

        // [PBI-025] Kriteria 1: Hanya melihat rencana distribusi berstatus 'disetujui' atau 'disalurkan'
        $tabStatus = in_array($request->get('status'), ['disetujui', 'disalurkan'], true)
            ? $request->get('status')
            : 'disetujui';

        $query = Distribusi::with(['paketBantuan', 'petugas'])
            ->withCount('penerima')
            ->where('status', $tabStatus);

        if ($currentPetugas) {
            $query->whereHas('petugas', function ($q) use ($currentPetugas) {
                $q->where('users.id', $currentPetugas->id);
            });
        }

        $daftarTugas = $query->latest('updated_at')->paginate(10)->withQueryString();

        return view('penyaluran.index', compact('daftarTugas', 'daftarPetugas', 'currentPetugas', 'tabStatus'));
    }

    /**
     * [PBI-025] AC 2: Melihat rincian tugas dan daftar nama warga (KPM)
     * yang wajib menerima bantuan pada rencana distribusi tersebut.
     */
    public function show($id)
    {
        $distribusi = Distribusi::with(['paketBantuan', 'petugas', 'pembuat', 'penyetuju', 'realisasi.user'])
            ->findOrFail($id);

        $this->authorizePenyaluranAccess($distribusi);

        // [PBI-025] Kriteria 2: Ambil daftar nama warga (KPM) yang wajib menerima bantuan
        $daftarPenerima = $distribusi->penerima()->paginate(15);

        return view('penyaluran.show', compact('distribusi', 'daftarPenerima'));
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

        // Dapatkan ID petugas yang mencatat
        $userId = $this->resolveActorUserId($distribusi);

        try {
            $ringkasanStok = DB::transaction(function () use ($distribusi, $validated, $fotoPath, $userId): array {
                // [PBI-026 & PBI-027] Simpan rekaman realisasi penyerahan beserta path foto bukti
                Penyaluran::create([
                    'distribusi_id'      => $distribusi->id,
                    'tanggal_penyaluran' => $validated['tanggal_penyaluran'],
                    'jumlah_disalurkan'  => $validated['jumlah_disalurkan'],
                    'keterangan'         => $validated['keterangan'] ?? null,
                    'foto_bukti'         => $fotoPath,
                    'user_id'            => $userId,
                ]);

                // [PBI-026] Kriteria 2: Status rencana distribusi otomatis berubah menjadi 'disalurkan'
                $distribusi->update([
                    'status' => 'disalurkan',
                ]);

                // Pengurangan stok & mutasi keluar otomatis tercatat setelah disalurkan dan bukti foto dikirim
                if ($fotoPath) {
                    return $this->sinkronkanStokPenyaluran(
                        $distribusi,
                        (int) $validated['jumlah_disalurkan'],
                        (int) $userId
                    );
                }

                return [];
            });
        } catch (RuntimeException $e) {
            if ($fotoPath && file_exists(public_path($fotoPath))) {
                @unlink(public_path($fotoPath));
            }

            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        if ($fotoPath) {
            $infoMutasi = $ringkasanStok !== []
                ? ' Stok gudang & mutasi keluar otomatis diperbarui: ' . implode(', ', $ringkasanStok) . '.'
                : '';

            return redirect()->route('penyaluran.show', $distribusi->id)
                ->with('success', 'Realisasi penyerahan bantuan dan foto dokumentasi berhasil dicatat! Status distribusi resmi berubah menjadi Disalurkan.' . $infoMutasi);
        }

        return redirect()->route('penyaluran.show', $distribusi->id)
            ->with('success', 'Realisasi penyerahan berhasil dicatat (Status: Disalurkan). Silakan unggah foto bukti serah terima agar pengurangan stok dan mutasi keluar tercatat otomatis.');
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
        $userId = $this->resolveActorUserId($distribusi);

        try {
            $ringkasanStok = DB::transaction(function () use ($distribusi, $fotoPath, $userId): array {
                if ($distribusi->realisasi) {
                    $distribusi->realisasi->update(['foto_bukti' => $fotoPath]);
                    $jumlahPaket = (int) $distribusi->realisasi->jumlah_disalurkan;
                } else {
                    $jumlahPaket = (int) ($distribusi->penerima()->count() ?: 1);
                    Penyaluran::create([
                        'distribusi_id'      => $distribusi->id,
                        'tanggal_penyaluran' => now()->toDateString(),
                        'jumlah_disalurkan'  => $jumlahPaket,
                        'foto_bukti'         => $fotoPath,
                        'user_id'            => $userId,
                    ]);
                    $distribusi->update(['status' => 'disalurkan']);
                }

                return $this->sinkronkanStokPenyaluran($distribusi, $jumlahPaket, (int) $userId);
            });
        } catch (RuntimeException $e) {
            if (file_exists(public_path($fotoPath))) {
                @unlink(public_path($fotoPath));
            }

            return back()->with('error', $e->getMessage());
        }

        // Hapus file lama hanya setelah transaksi DB berhasil commit
        if ($oldFotoPath && $oldFotoPath !== public_path($fotoPath) && file_exists($oldFotoPath)) {
            @unlink($oldFotoPath);
        }

        $infoMutasi = $ringkasanStok !== []
            ? ' Pengurangan stok & catatan mutasi keluar otomatis tercatat: ' . implode(', ', $ringkasanStok) . '.'
            : '';

        return redirect()->route('penyaluran.show', $distribusi->id)
            ->with('success', 'Foto dokumentasi bukti serah terima berhasil diunggah dan tersimpan aman!' . $infoMutasi);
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
     * Menentukan ID pengguna pencatat realisasi dan mutasi stok.
     */
    private function resolveActorUserId(Distribusi $distribusi): int
    {
        return (int) (
            auth()->id()
            ?? optional(User::where('role', 'petugas')->first())->id
            ?? $distribusi->dibuat_oleh
            ?? User::value('id')
        );
    }

    /**
     * Memotong stok gudang dan mencatat mutasi keluar otomatis saat penyaluran selesai
     * serta foto bukti telah dikirim (idempoten per distribusi agar tidak dobel potong).
     */
    private function sinkronkanStokPenyaluran(Distribusi $distribusi, int $jumlahPaket, int $userId): array
    {
        $prefixTag = "[Penyaluran {$distribusi->kode}]";
        $sudahTercatat = StokMutasi::where('tipe', 'keluar')
            ->where('keterangan', 'like', $prefixTag . '%')
            ->exists();

        if ($sudahTercatat) {
            return [];
        }

        $distribusi->loadMissing('paketBantuan.komponen');
        $paket = $distribusi->paketBantuan;
        if (! $paket || $paket->komponen->isEmpty()) {
            return [];
        }

        $ringkasan = [];
        $komponenUrut = $paket->komponen->sortBy(fn ($item) => mb_strtolower(trim($item->nama_barang)));

        foreach ($komponenUrut as $komponen) {
            $kebutuhan = (int) ceil(round((float) $komponen->jumlah * $jumlahPaket, 4));
            if ($kebutuhan <= 0) {
                continue;
            }

            $stok = StokBantuan::whereRaw('LOWER(TRIM(nama_barang)) = ?', [mb_strtolower(trim($komponen->nama_barang))])
                ->lockForUpdate()
                ->first();

            if (! $stok) {
                throw new RuntimeException(
                    "Komoditas \"{$komponen->nama_barang}\" tidak ditemukan pada stok gudang. Pastikan nama barang pada paket bantuan sesuai data stok gudang."
                );
            }

            if ($stok->jumlah < $kebutuhan) {
                throw new RuntimeException(
                    "Stok gudang \"{$stok->nama_barang}\" tidak mencukupi (tersedia {$stok->jumlah} {$stok->satuan}, dibutuhkan {$kebutuhan} {$stok->satuan} untuk {$jumlahPaket} paket). Penyaluran dibatalkan agar stok tetap akurat."
                );
            }

            $stok->decrement('jumlah', $kebutuhan);
            $stok->refresh();

            StokMutasi::create([
                'stok_bantuan_id' => $stok->id,
                'tipe'            => 'keluar',
                'jumlah'          => $kebutuhan,
                'keterangan'      => "{$prefixTag} Pengeluaran otomatis {$jumlahPaket} paket ({$paket->nama}) ke {$distribusi->wilayah}",
                'user_id'         => $userId,
            ]);

            $ringkasan[] = "{$stok->nama_barang} -{$kebutuhan} {$stok->satuan} (sisa {$stok->jumlah} {$stok->satuan})";
        }

        return $ringkasan;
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
