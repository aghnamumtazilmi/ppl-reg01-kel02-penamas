@extends('layouts.app')

@section('page-title', 'Penyaluran Bantuan')
@section('page-subtitle', 'Daftar tugas pembagian bantuan berstatus disetujui dan riwayat realisasi penyaluran')

@push('styles')
<style>
    .tab-bar {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }
    .tab-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        border: 1px solid var(--border);
        background: var(--surface);
        color: var(--text-2);
        transition: all .15s ease;
    }
    .tab-link:hover {
        background: var(--active-bg);
        color: var(--text-1);
    }
    .tab-link.active {
        background: var(--text-1);
        color: var(--accent-fg);
        border-color: var(--text-1);
    }
    .tab-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
    }
    .kpm-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 9px;
        border-radius: 6px;
        font-size: 11.5px;
        font-weight: 500;
        background: var(--surface-2);
        color: var(--text-2);
        border: 1px solid var(--border);
    }
    .kpm-pill strong {
        color: var(--text-1);
        font-weight: 700;
    }
    /* Pagination compatibility */
    nav[role="navigation"] {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        font-size: 12px;
        color: var(--text-2);
        flex-wrap: wrap;
        gap: 10px;
    }
    nav[role="navigation"] svg { width: 14px; height: 14px; }
    nav[role="navigation"] a, nav[role="navigation"] span {
        display: inline-flex;
        align-items: center;
        padding: 5px 10px;
        border-radius: 6px;
        border: 1px solid var(--border);
        background: var(--surface);
        color: var(--text-1);
        text-decoration: none;
        font-size: 12px;
    }
    nav[role="navigation"] span[aria-current="page"] {
        background: var(--text-1);
        color: var(--accent-fg);
        border-color: var(--text-1);
        font-weight: 700;
    }
</style>
@endpush

@section('content')
<!-- Daftar Tugas Pembagian Bantuan -->
<div class="card">
    <div class="card-header" style="flex-wrap: wrap; gap: 12px;">
        <div>
            <h3 class="card-title">Daftar Tugas Penyaluran</h3>
            <p class="card-sub">
                @if($authUser && $authUser->isPetugas())
                    @if($tabStatus === 'disetujui')
                        Menampilkan rencana distribusi berstatus <strong>Disetujui</strong> yang menugaskan Anda sebagai petugas lapangan.
                    @else
                        Menampilkan riwayat distribusi yang telah Anda selesaikan dan berstatus <strong>Disalurkan</strong>.
                    @endif
                @else
                    @if($tabStatus === 'disetujui')
                        Menampilkan seluruh rencana distribusi berstatus <strong>Disetujui</strong> yang siap disalurkan oleh petugas lapangan.
                    @else
                        Menampilkan seluruh riwayat distribusi yang telah selesai dicatat dan berstatus <strong>Disalurkan</strong>.
                    @endif
                @endif
            </p>
        </div>

        <!-- Tab Filter Status Tugas (PBI-025 & PBI-026) -->
        <div class="tab-bar">
            <a href="{{ route('penamas.penyaluran.index', ['status' => 'disetujui']) }}"
               class="tab-link {{ $tabStatus === 'disetujui' ? 'active' : '' }}">
                <span class="tab-dot" style="background: #22c55e;"></span>
                <span>Tugas Aktif (Disetujui)</span>
            </a>
            <a href="{{ route('penamas.penyaluran.index', ['status' => 'disalurkan']) }}"
               class="tab-link {{ $tabStatus === 'disalurkan' ? 'active' : '' }}">
                <span class="tab-dot" style="background: #3b82f6;"></span>
                <span>Riwayat Disalurkan</span>
            </a>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode Distribusi</th>
                    <th>Wilayah Tugas</th>
                    <th>Periode</th>
                    <th>Paket Bantuan</th>
                    <th>Petugas</th>
                    <th style="text-align: center;">Jumlah KPM</th>
                    <th style="text-align: center;">Status</th>
                    <th style="text-align: center; width: 165px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftarTugas as $tugas)
                    <tr>
                        <td style="font-family: monospace; font-weight: 700; color: var(--text-1); font-size: 12.5px;">
                            {{ $tugas->kode }}
                        </td>
                        <td>
                            <div style="font-weight: 600; color: var(--text-1);">{{ $tugas->wilayah }}</div>
                            <div style="font-size: 11px; color: var(--text-3);">Kabupaten Banyumas</div>
                        </td>
                        <td style="font-size: 12px; color: var(--text-2); font-weight: 500;">
                            {{ $tugas->periode }}
                        </td>
                        <td>
                            <div style="font-weight: 600; color: var(--text-1); font-size: 12.5px;">{{ $tugas->paketBantuan->nama ?? 'Paket Bantuan Pangan' }}</div>
                            <div style="font-size: 11px; color: var(--text-3);">{{ $tugas->paketBantuan->deskripsi ?? 'Bantuan Pangan Rutin' }}</div>
                        </td>
                        <td style="font-size: 12px; color: var(--text-2);">
                            {{ $tugas->petugas->pluck('name')->join(', ') ?: '-' }}
                        </td>
                        <td style="text-align: center;">
                            <span class="kpm-pill">
                                <strong>{{ $tugas->penerima_count ?? $tugas->jumlah_penerima }}</strong> Warga
                            </span>
                        </td>
                        <td style="text-align: center;">
                            @if($tugas->status === 'disalurkan')
                                <span class="badge badge-disalurkan">Disalurkan</span>
                            @else
                                <span class="badge badge-disetujui">Disetujui</span>
                            @endif
                        </td>
                        <td style="text-align: center;">
                            <a href="{{ route('penyaluran.show', $tugas->id) }}" class="btn btn-primary btn-xs" style="padding: 5px 10px;">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 13px; height: 13px;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                <span>Buka Rincian Tugas</span>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <div class="empty-state-icon">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 22px; height: 22px;">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                    </svg>
                                </div>
                                <h3>Tidak Ada Tugas Penyaluran</h3>
                                <p>
                                    @if($tabStatus === 'disetujui')
                                        Saat ini belum ada rencana distribusi berstatus "Disetujui" yang ditugaskan kepada akun Anda.
                                    @else
                                        Belum ada riwayat penyaluran bantuan yang berstatus "Disalurkan".
                                    @endif
                                </p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($daftarTugas->hasPages())
        <div style="padding: 12px 18px; border-top: 1px solid var(--border);">
            {{ $daftarTugas->links() }}
        </div>
    @endif
</div>
@endsection
