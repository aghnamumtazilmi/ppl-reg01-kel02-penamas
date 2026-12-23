<?php

namespace App\Http\Controllers;

use App\Models\Distribusi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PemantauanDistribusiController extends Controller
{
    /**
     * Definisi metadata warna dan label untuk setiap tahapan status distribusi (PBI-034).
     */
    public const STATUS_META = [
        'draft' => [
            'label' => 'Draf',
            'badge_class' => 'badge-draft',
            'chip_style' => 'background: var(--tag-gray-bg); color: var(--tag-gray-fg); border: 1px solid var(--tag-gray-border);',
            'dot_color' => '#71717a',
            'step' => 1,
            'description' => 'Rencana masih disusun oleh admin dan belum diajukan.',
        ],
        'diajukan' => [
            'label' => 'Diajukan',
            'badge_class' => 'badge-diajukan',
            'chip_style' => 'background: var(--tag-amber-bg); color: var(--tag-amber-fg); border: 1px solid var(--tag-amber-border);',
            'dot_color' => '#d97706',
            'step' => 2,
            'description' => 'Menunggu peninjauan dan persetujuan dari Pimpinan.',
        ],
        'disetujui' => [
            'label' => 'Disetujui',
            'badge_class' => 'badge-disetujui',
            'chip_style' => 'background: var(--tag-green-bg); color: var(--tag-green-fg); border: 1px solid var(--tag-green-border);',
            'dot_color' => '#16a34a',
            'step' => 3,
            'description' => 'Disetujui Pimpinan dan siap disalurkan petugas lapangan.',
        ],
        'ditolak' => [
            'label' => 'Ditolak',
            'badge_class' => 'badge-ditolak',
            'chip_style' => 'background: var(--tag-red-bg); color: var(--tag-red-fg); border: 1px solid var(--tag-red-border);',
            'dot_color' => '#dc2626',
            'step' => 3,
            'description' => 'Pengajuan ditolak Pimpinan dan perlu revisi rencana.',
        ],
        'disalurkan' => [
            'label' => 'Disalurkan',
            'badge_class' => 'badge-disalurkan',
            'chip_style' => 'background: var(--tag-blue-bg); color: var(--tag-blue-fg); border: 1px solid var(--tag-blue-border);',
            'dot_color' => '#2563eb',
            'step' => 4,
            'description' => 'Bantuan telah selesai disalurkan kepada penerima manfaat.',
        ],
    ];

    /**
     * [F-12 / PBI-034] Menampilkan daftar pemantauan status perjalanan distribusi berlabel warna
     * beserta filter berdasarkan status yang diinginkan Pimpinan.
     */
    public function index(Request $request): View
    {
        $selectedStatus = $request->input('status');
        $search = trim((string) $request->input('search', ''));

        $allowedStatuses = array_keys(self::STATUS_META);
        if ($selectedStatus && ! in_array($selectedStatus, $allowedStatuses, true)) {
            $selectedStatus = null;
        }

        $query = Distribusi::with(['paketBantuan', 'pembuat', 'penyetuju', 'realisasi', 'penyaluran'])
            ->withCount(['penerima', 'petugas'])
            ->latest('updated_at');

        if ($selectedStatus) {
            $query->where('status', $selectedStatus);
        }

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

        $distribusiList = $query->paginate(10)->withQueryString();

        // Hitung ringkasan jumlah per status untuk kartu KPI & chip filter
        $rawCounts = Distribusi::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [];
        foreach ($allowedStatuses as $key) {
            $statusCounts[$key] = (int) ($rawCounts[$key] ?? 0);
        }
        $totalSemua = array_sum($statusCounts);

        $statusMeta = self::STATUS_META;

        return view('pemantauan-distribusi.index', compact(
            'distribusiList',
            'statusMeta',
            'statusCounts',
            'totalSemua',
            'selectedStatus',
            'search'
        ));
    }

    /**
     * [F-12 / PBI-035 & PBI-036] Menampilkan halaman detail rencana distribusi terpadu
     * (info paket, daftar warga alokasi, tim petugas, jejak persetujuan) dan galeri foto bukti serah terima.
     */
    public function show(int $id): View
    {
        $distribusi = Distribusi::with([
            'paketBantuan.komponen',
            'penerima' => fn ($q) => $q->orderBy('nama'),
            'petugas' => fn ($q) => $q->orderBy('name'),
            'pembuat',
            'penyetuju',
            'penyaluran' => fn ($q) => $q->with('user')->latest('tanggal_penyaluran')->latest('created_at'),
        ])->findOrFail($id);

        $statusMeta = self::STATUS_META;
        $currentMeta = $statusMeta[$distribusi->status] ?? $statusMeta['draft'];
        $galeriFoto = self::buildGaleriFoto($distribusi);
        $timeline = self::buildApprovalTimeline($distribusi);

        return view('pemantauan-distribusi.show', compact(
            'distribusi',
            'currentMeta',
            'statusMeta',
            'galeriFoto',
            'timeline'
        ));
    }

    /**
     * Menyusun koleksi foto bukti serah terima penyaluran untuk tampilan galeri.
     */
    public static function buildGaleriFoto(Distribusi $distribusi): Collection
    {
        $distribusi->loadMissing('penyaluran.user');

        return $distribusi->penyaluran
            ->filter(fn ($item) => ! empty($item->foto_bukti))
            ->values()
            ->map(function ($item) {
                $path = ltrim($item->foto_bukti, '/');
                if (Str::startsWith($path, ['http://', 'https://', 'data:'])) {
                    $url = $item->foto_bukti;
                } elseif (file_exists(public_path($path))) {
                    $url = asset($path);
                } elseif (file_exists(public_path('storage/' . $path))) {
                    $url = asset('storage/' . $path);
                } else {
                    $url = asset($path);
                }

                return [
                    'id' => $item->id,
                    'url' => $url,
                    'tanggal_penyaluran' => $item->tanggal_penyaluran
                        ? $item->tanggal_penyaluran->translatedFormat('d F Y')
                        : ($item->created_at?->translatedFormat('d F Y') ?? '-'),
                    'waktu_catat' => $item->created_at
                        ? $item->created_at->format('d M Y, H:i') . ' WIB'
                        : '-',
                    'jumlah_disalurkan' => $item->jumlah_disalurkan,
                    'petugas' => $item->user?->name ?? 'Petugas Lapangan',
                    'keterangan' => $item->keterangan ?: 'Dokumentasi penyerahan bantuan di lokasi sasaran.',
                ];
            });
    }

    /**
     * Menyusun riwayat jejak proses dan persetujuan secara kronologis.
     */
    public static function buildApprovalTimeline(Distribusi $distribusi): array
    {
        $status = $distribusi->status;
        $isSubmitted = in_array($status, ['diajukan', 'disetujui', 'ditolak', 'disalurkan'], true);
        $isDecided = in_array($status, ['disetujui', 'ditolak', 'disalurkan'], true);
        $isDelivered = $status === 'disalurkan';
        $latestRealisasi = $distribusi->penyaluran->first();

        $steps = [
            [
                'title' => 'Penyusunan Rencana (Draf)',
                'actor' => $distribusi->pembuat?->name ?? 'Admin Bansos',
                'role' => ucfirst($distribusi->pembuat?->role ?? 'Admin'),
                'timestamp' => $distribusi->created_at?->format('d M Y, H:i') . ' WIB',
                'note' => $distribusi->catatan ?: 'Rencana alokasi bantuan dan target KPM dibuat.',
                'state' => 'done',
                'color' => '#71717a',
            ],
            [
                'title' => 'Pengajuan Persetujuan',
                'actor' => $isSubmitted ? ($distribusi->pembuat?->name ?? 'Admin Bansos') : 'Belum diajukan',
                'role' => $isSubmitted ? ucfirst($distribusi->pembuat?->role ?? 'Admin') : '-',
                'timestamp' => $distribusi->tanggal_pengajuan
                    ? $distribusi->tanggal_pengajuan->format('d M Y, H:i') . ' WIB'
                    : ($isSubmitted ? ($distribusi->updated_at?->format('d M Y, H:i') . ' WIB') : 'Menunggu pengajuan'),
                'note' => $isSubmitted
                    ? 'Rencana distribusi resmi diajukan untuk ditinjau Pimpinan.'
                    : 'Menunggu admin menyelesaikan draf dan mengajukan rencana.',
                'state' => $isSubmitted ? 'done' : 'pending',
                'color' => '#d97706',
            ],
        ];

        if ($status === 'ditolak') {
            $steps[] = [
                'title' => 'Keputusan Pimpinan: Ditolak',
                'actor' => $distribusi->penyetuju?->name ?? 'Pimpinan PENAMAS',
                'role' => ucfirst($distribusi->penyetuju?->role ?? 'Pimpinan'),
                'timestamp' => $distribusi->tanggal_persetujuan
                    ? $distribusi->tanggal_persetujuan->format('d M Y, H:i') . ' WIB'
                    : ($distribusi->updated_at?->format('d M Y, H:i') . ' WIB'),
                'note' => $distribusi->catatan_persetujuan ?: 'Pengajuan ditolak oleh Pimpinan untuk direvisi.',
                'state' => 'rejected',
                'color' => '#dc2626',
            ];
        } else {
            $steps[] = [
                'title' => $isDecided ? 'Keputusan Pimpinan: Disetujui' : 'Menunggu Persetujuan Pimpinan',
                'actor' => $isDecided ? ($distribusi->penyetuju?->name ?? 'Pimpinan PENAMAS') : 'Belum diputuskan',
                'role' => $isDecided ? ucfirst($distribusi->penyetuju?->role ?? 'Pimpinan') : '-',
                'timestamp' => $distribusi->tanggal_persetujuan
                    ? $distribusi->tanggal_persetujuan->format('d M Y, H:i') . ' WIB'
                    : ($isDecided ? ($distribusi->updated_at?->format('d M Y, H:i') . ' WIB') : 'Menunggu verifikasi'),
                'note' => $isDecided
                    ? ($distribusi->catatan_persetujuan ?: 'Rencana disetujui Pimpinan untuk segera disalurkan.')
                    : 'Pimpinan belum memberikan persetujuan terhadap rencana distribusi ini.',
                'state' => $isDecided ? 'done' : ($status === 'diajukan' ? 'current' : 'pending'),
                'color' => '#16a34a',
            ];

            $steps[] = [
                'title' => $isDelivered ? 'Realisasi Penyaluran Selesai' : 'Pelaksanaan Penyaluran Lapangan',
                'actor' => $isDelivered
                    ? ($latestRealisasi?->user?->name ?? 'Tim Petugas Lapangan')
                    : ($distribusi->petugas->isNotEmpty() ? $distribusi->petugas->pluck('name')->implode(', ') : 'Belum direalisasikan'),
                'role' => $isDelivered ? 'Petugas Lapangan' : '-',
                'timestamp' => $latestRealisasi?->tanggal_penyaluran
                    ? $latestRealisasi->tanggal_penyaluran->format('d M Y') . ($latestRealisasi->created_at ? ', ' . $latestRealisasi->created_at->format('H:i') . ' WIB' : '')
                    : ($isDelivered ? ($distribusi->updated_at?->format('d M Y, H:i') . ' WIB') : 'Menunggu penyaluran'),
                'note' => $isDelivered
                    ? ($latestRealisasi?->keterangan ?: 'Bantuan pangan telah diserahkan kepada warga KPM dan terdokumentasi.')
                    : 'Menunggu tim petugas lapangan menyalurkan bantuan ke penerima manfaat.',
                'state' => $isDelivered ? 'done' : ($status === 'disetujui' ? 'current' : 'pending'),
                'color' => '#2563eb',
            ];
        }

        return $steps;
    }

    /**
     * [F-12] Menghapus rencana distribusi yang masih berstatus Draf.
     * Hanya aktor Admin yang berhak dan status selain Draf ditolak (Pimpinan hanya memantau).
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Hanya Admin yang berhak menghapus draf rencana distribusi.');
        }

        $distribusi = Distribusi::findOrFail($id);

        if ($distribusi->status !== 'draft') {
            return redirect()
                ->route('penamas.pemantauan-distribusi.index')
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
            ->route('penamas.pemantauan-distribusi.index')
            ->with('success', "Draf rencana distribusi {$kode} (Kec. {$wilayah}) berhasil dihapus.");
    }
}

