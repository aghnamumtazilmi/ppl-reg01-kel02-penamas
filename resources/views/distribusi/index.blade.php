@extends('layouts.app')

@section('page-title', 'Rencana Distribusi')
@section('page-subtitle', 'Kelola alokasi, sasaran penerima, pengajuan, dan persetujuan distribusi bantuan pangan')

@section('page-actions')
    @if(auth()->user()?->isAdmin())
        <a href="{{ route('penamas.distribusi.create') }}" class="btn btn-primary" style="border-radius: 8px;">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span>Buat Rencana Distribusi</span>
        </a>
    @endif
@endsection

@section('content')
<!-- 4 Kartu Ringkasan Status Distribusi -->
<div class="grid grid-4 mb-4">
    <div class="stat-card">
        <div class="stat-label">
            <span>Total Rencana</span>
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
        </div>
        <div class="stat-val">{{ $stats['total'] ?? 0 }}</div>
        <div class="stat-footer">
            <span>Semua jadwal distribusi</span>
            <span class="stat-chip stat-chip-blue">Total</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-label">
            <span>Draf (Belum Diajukan)</span>
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
        </div>
        <div class="stat-val">{{ $stats['draft'] ?? 0 }}</div>
        <div class="stat-footer">
            <span>Siap diajukan Admin</span>
            <span class="stat-chip">Draft</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-label">
            <span>Menunggu Persetujuan</span>
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div class="stat-val" style="color: var(--tag-amber-fg);">{{ $stats['diajukan'] ?? 0 }}</div>
        <div class="stat-footer">
            <span>Menunggu tinjauan Pimpinan</span>
            <span class="stat-chip stat-chip-amber">Diajukan</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-label">
            <span>Disetujui</span>
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div class="stat-val" style="color: var(--tag-green-fg);">{{ $stats['disetujui'] ?? 0 }}</div>
        <div class="stat-footer">
            <span>Ditolak: {{ $stats['ditolak'] ?? 0 }}</span>
            <span class="stat-chip stat-chip-green">Disetujui</span>
        </div>
    </div>
</div>

<!-- Card Daftar Rencana Distribusi -->
<div class="card">
    <div class="card-header" style="flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; padding: 14px 18px;">
        <div>
            <span class="card-title" style="font-size: 13.5px; font-weight: 700;">Daftar Rencana Distribusi Bantuan</span>
            <div style="font-size: 11.5px; color: var(--text-3); margin-top: 2px;">
                Menampilkan {{ $distribusiList->count() }} dari {{ $distribusiList->total() }} rencana distribusi
            </div>
        </div>

        <form method="GET" action="{{ route('penamas.distribusi.index') }}" class="flex items-center gap-2" style="margin: 0; flex-wrap: wrap;">
            <div style="width: 220px;">
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari kode, wilayah, periode..."
                       class="form-input"
                       style="padding: 6px 10px; font-size: 12px;">
            </div>
            <div style="width: 175px;">
                <select name="status" class="form-select" style="padding: 6px 10px; font-size: 12px;">
                    <option value="">Semua Status</option>
                    <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="diajukan" {{ request('status') === 'diajukan' ? 'selected' : '' }}>Diajukan</option>
                    <option value="disetujui" {{ request('status') === 'disetujui' ? 'selected' : '' }}>Disetujui</option>
                    <option value="ditolak" {{ request('status') === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                    <option value="disalurkan" {{ request('status') === 'disalurkan' ? 'selected' : '' }}>Disalurkan</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm" style="padding: 6px 12px;">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 13px; height: 13px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <span>Filter</span>
            </button>
            @if(request()->filled('search') || request()->filled('status'))
                <a href="{{ route('penamas.distribusi.index') }}" class="btn btn-secondary btn-sm" style="padding: 6px 10px;">
                    <span>Reset</span>
                </a>
            @endif
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode & Periode</th>
                    <th>Wilayah Sasaran</th>
                    <th>Paket & Kuota KPM</th>
                    <th>Status</th>
                    <th>Tanggal Pengajuan</th>
                    <th style="text-align: right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($distribusiList as $item)
                <tr>
                    <td>
                        <div style="font-family: monospace; font-weight: 700; color: var(--text-1); font-size: 12.5px;">{{ $item->kode }}</div>
                        <div style="font-size: 11px; color: var(--text-3); margin-top: 2px;">{{ $item->periode }}</div>
                    </td>
                    <td>
                        <div style="font-weight: 600; color: var(--text-1);">Kec. {{ $item->wilayah }}</div>
                        <div style="font-size: 11px; color: var(--text-3);">Dibuat: {{ $item->pembuat->name ?? 'Admin' }}</div>
                    </td>
                    <td>
                        <div style="font-weight: 600; color: var(--text-1);">{{ $item->paketBantuan->nama ?? '-' }}</div>
                        <div style="font-size: 11px; color: var(--text-3);">Kuota: {{ number_format($item->jumlah_penerima, 0, ',', '.') }} KPM</div>
                    </td>
                    <td>
                        @if($item->status === 'disalurkan')
                            <span class="badge badge-disalurkan">Disalurkan</span>
                        @elseif($item->status === 'disetujui')
                            <span class="badge badge-disetujui">Disetujui</span>
                        @elseif($item->status === 'diajukan')
                            <span class="badge badge-diajukan">Diajukan</span>
                        @elseif($item->status === 'ditolak')
                            <span class="badge badge-ditolak">Ditolak</span>
                        @else
                            <span class="badge badge-draft">Draft</span>
                        @endif
                    </td>
                    <td style="font-size: 12px; color: var(--text-2);">
                        {{ $item->tanggal_pengajuan ? $item->tanggal_pengajuan->format('d M Y, H:i') : '-' }}
                    </td>
                    <td style="text-align: right;">
                        <div class="flex items-center gap-2" style="justify-content: flex-end;">
                            <a href="{{ route('penamas.distribusi.show', $item) }}" class="btn btn-secondary btn-xs">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <span>Detail</span>
                            </a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6">
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            </div>
                            <h3>Belum Ada Rencana Distribusi</h3>
                            <p>Data rencana distribusi tidak ditemukan sesuai filter atau belum dibuat.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($distribusiList->hasPages())
    <div class="p-4" style="border-top: 1px solid var(--border);">
        {{ $distribusiList->links() }}
    </div>
    @endif
</div>
@endsection
