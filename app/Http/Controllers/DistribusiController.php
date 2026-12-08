<?php

namespace App\Http\Controllers;

use App\Models\Distribusi;
use App\Models\PaketBantuan;
use App\Models\Penerima;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DistribusiController extends Controller
{
    /**
     * Menampilkan daftar rencana distribusi bantuan pangan.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');

        $query = Distribusi::with(['paketBantuan', 'pembuat', 'petugas']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('kode', 'like', '%' . $search . '%')
                  ->orWhere('periode', 'like', '%' . $search . '%')
                  ->orWhere('wilayah', 'like', '%' . $search . '%');
            });
        }

        if ($status) {
            $query->where('status', $status);
        }

        $distribusiList = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        $totalRencana     = Distribusi::count();
        $totalDraft       = Distribusi::where('status', 'draft')->count();
        $totalDiajukan    = Distribusi::where('status', 'diajukan')->count();
        $totalDisetujui   = Distribusi::whereIn('status', ['disetujui', 'disalurkan'])->count();

        return view('distribusi.index', compact(
            'distribusiList',
            'search',
            'status',
            'totalRencana',
            'totalDraft',
            'totalDiajukan',
            'totalDisetujui'
        ));
    }

    /**
     * PBI-019, PBI-020, PBI-021: Menampilkan formulir pembuatan rencana distribusi baru beserta KPM & petugas.
     */
    public function create()
    {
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
     * PBI-019, PBI-020, PBI-021: Menyimpan rencana distribusi, KPM sasaran, dan petugas lapangan.
     */
    public function store(Request $request)
    {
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
        if (!empty($validated['periode_bulan'])) {
            [$tahun, $bulan] = explode('-', $validated['periode_bulan']);
            $namaBulan = [
                '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
                '04' => 'April',   '05' => 'Mei',      '06' => 'Juni',
                '07' => 'Juli',    '08' => 'Agustus',  '09' => 'September',
                '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
            ][$bulan] ?? $bulan;

            $periodeFormatted = $namaBulan . ' ' . $tahun;
            if (!empty(trim((string) ($validated['periode_tahap'] ?? '')))) {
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
            ->with('success', "Rencana distribusi {$distribusi->kode} ({$distribusi->jumlah_penerima} KPM, " . count($validPetugasIds) . " petugas) berhasil dibuat dengan status Draft.");
    }

    /**
     * Menampilkan detail rencana distribusi.
     */
    public function show(Distribusi $distribusi)
    {
        $distribusi->load(['paketBantuan.komponen', 'pembuat', 'penyetuju', 'penerima', 'petugas']);

        return view('distribusi.show', compact('distribusi'));
    }
}
