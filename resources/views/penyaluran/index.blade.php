@extends('layouts.app')

@section('page-title', auth()->user()?->isPetugas() ? 'Tugas Penyaluran' : 'Penyaluran Bantuan')
@section('page-subtitle', 'Pencatatan realisasi serah terima bantuan dengan pemotongan saldo stok gudang otomatis')

@section('content')
<div style="display: flex; flex-direction: column; gap: 20px;">

    <!-- Ringkasan Status Penyaluran -->
    <div class="grid grid-3">
        <div class="stat-card">
            <div class="stat-label">
                <span>Siap Disalurkan</span>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--tag-green-fg);"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="stat-val" style="color: var(--tag-green-fg);">{{ number_format($jumlahSiapSalur, 0, ',', '.') }}</div>
            <div class="stat-footer">
                <span class="stat-chip stat-chip-green">Disetujui</span>
                <span>Menunggu Realisasi</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-label">
                <span>Telah Disalurkan</span>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--tag-blue-fg);"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            </div>
            <div class="stat-val" style="color: var(--tag-blue-fg);">{{ number_format($jumlahDisalurkan, 0, ',', '.') }}</div>
            <div class="stat-footer">
                <span class="stat-chip stat-chip-blue">Selesai</span>
                <span>Stok Tersinkron</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-label">
                <span>Sinkronisasi Gudang</span>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            </div>
            <div class="stat-val" style="font-size: 16px; color: var(--tag-green-fg); padding-top: 4px;">Otomatis &amp; Atomik</div>
            <div class="stat-footer">
                <span class="stat-chip stat-chip-green">Auto-Decrement</span>
                <span>Potong stok &amp; mutasi</span>
            </div>
        </div>
    </div>

    <!-- Filter Tab Status -->
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <a href="{{ route('penamas.penyaluran.index', ['status' => 'disetujui']) }}"
           class="btn {{ $tabStatus === 'disetujui' ? 'btn-primary' : 'btn-secondary' }} btn-sm">
            Siap Disalurkan ({{ $jumlahSiapSalur }})
        </a>
        <a href="{{ route('penamas.penyaluran.index', ['status' => 'disalurkan']) }}"
           class="btn {{ $tabStatus === 'disalurkan' ? 'btn-primary' : 'btn-secondary' }} btn-sm">
            Riwayat Tersalurkan ({{ $jumlahDisalurkan }})
        </a>
    </div>

    <!-- Daftar Jadwal Penyaluran -->
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">
                    {{ $tabStatus === 'disetujui' ? 'Daftar Distribusi Siap Disalurkan' : 'Riwayat Distribusi Telah Disalurkan' }}
                </div>
                <div class="card-sub">
                    Pilih jadwal distribusi untuk melihat rincian kalkulasi kebutuhan barang dan mencatat penyerahan bantuan
                </div>
            </div>
        </div>

        @if($daftarTugas->isEmpty())
            <div class="empty-state">
                <div class="empty-state-icon">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:24px;height:24px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                </div>
                <h3>Belum Ada Jadwal {{ $tabStatus === 'disetujui' ? 'Siap Disalurkan' : 'Tersalurkan' }}</h3>
                <p>
                    {{ $tabStatus === 'disetujui' ? 'Tidak ada rencana distribusi berstatus disetujui yang menunggu pencatatan realisasi.' : 'Belum ada distribusi yang selesai disalurkan.' }}
                </p>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Kode &amp; Periode</th>
                            <th>Wilayah Sasaran</th>
                            <th>Paket &amp; Komponen</th>
                            <th style="text-align: center;">Kuota (KPM)</th>
                            <th style="text-align: center;">Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($daftarTugas as $tugas)
                            <tr>
                                <td>
                                    <div style="font-family: monospace; font-weight: 700;">{{ $tugas->kode }}</div>
                                    <div style="font-size: 11px; color: var(--text-3);">{{ $tugas->periode }}</div>
                                </td>
                                <td><strong>Kec. {{ $tugas->wilayah }}</strong></td>
                                <td>
                                    <div style="font-weight: 600;">{{ $tugas->paketBantuan->nama ?? '-' }}</div>
                                    @if($tugas->paketBantuan && $tugas->paketBantuan->komponen->isNotEmpty())
                                        <div style="display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px;">
                                            @foreach($tugas->paketBantuan->komponen as $k)
                                                <span class="stat-chip stat-chip-blue" style="font-size: 10.5px;">
                                                    {{ $k->nama_barang }}: {{ rtrim(rtrim(number_format($k->jumlah, 2, ',', '.'), '0'), ',') }} {{ $k->satuan }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td style="text-align: center; font-weight: 700;">
                                    {{ number_format($tugas->jumlah_penerima ?: $tugas->penerima_count, 0, ',', '.') }}
                                </td>
                                <td style="text-align: center;">
                                    @if($tugas->status === 'disalurkan')
                                        <span class="badge badge-disalurkan">Disalurkan</span>
                                    @else
                                        <span class="badge badge-disetujui">Disetujui</span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <a href="{{ route('penamas.penyaluran.show', $tugas) }}" class="btn btn-primary btn-xs">
                                        {{ $tugas->status === 'disetujui' ? 'Catat Penyaluran' : 'Lihat Detail & Mutasi' }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($daftarTugas->hasPages())
                <div style="padding: 12px 16px; border-top: 1px solid var(--border);">
                    {{ $daftarTugas->links() }}
                </div>
            @endif
        @endif
    </div>

</div>
@endsection
