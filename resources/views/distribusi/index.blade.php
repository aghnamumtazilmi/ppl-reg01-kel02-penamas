@extends('layouts.app')

@section('page-title', 'Rencana & Pemantauan Distribusi')
@section('page-subtitle', 'Kelola alokasi, sasaran penerima, pengajuan, persetujuan, dan pemantauan status distribusi bantuan pangan')

@section('page-actions')
    <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
        @if($selectedStatus || $search)
            <a href="{{ route('penamas.distribusi.index') }}" class="btn btn-secondary" style="border-radius: 8px;">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Tampilkan Semua</span>
            </a>
        @endif
        @if(auth()->user()?->isAdmin())
            <a href="{{ route('penamas.distribusi.create') }}" class="btn btn-primary" style="border-radius: 8px;">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Buat Rencana Distribusi</span>
            </a>
        @endif
    </div>
@endsection

@section('content')
<!-- 5 Kartu Ringkasan Status Berlabel Warna (Klik untuk Filter Cepat) -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(175px, 1fr)); gap:14px; margin-bottom:16px;">
    @foreach($statusMeta as $key => $meta)
        @php
            $isActive = $selectedStatus === $key;
            $count = $statusCounts[$key] ?? 0;
        @endphp
        <a href="{{ route('penamas.distribusi.index', array_filter(['status' => $isActive ? null : $key, 'search' => $search ?: null])) }}"
           class="stat-card"
           style="text-decoration:none; border-radius:12px; transition:all .15s ease; {{ $isActive ? 'border-color:' . $meta['dot_color'] . '; box-shadow:0 0 0 2px ' . $meta['dot_color'] . '33;' : '' }}">
            <div class="stat-label">
                <span style="display:inline-flex; align-items:center; gap:6px;">
                    <span style="width:8px; height:8px; border-radius:50%; background:{{ $meta['dot_color'] }}; display:inline-block;"></span>
                    <span>{{ $meta['label'] }}</span>
                </span>
            </div>
            <div class="stat-val">{{ number_format($count) }}</div>
            <div class="stat-footer">
                <span>{{ $isActive ? 'Sedang difilter (klik batal)' : 'Klik untuk filter status' }}</span>
            </div>
        </a>
    @endforeach
</div>

<!-- Card Daftar Rencana & Pemantauan Distribusi -->
<div class="card">
    <div class="card-header" style="flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; padding: 14px 18px;">
        <div>
            <span class="card-title" style="font-size: 13.5px; font-weight: 700;">Daftar Rencana Distribusi Bantuan</span>
            <div style="font-size: 11.5px; color: var(--text-3); margin-top: 2px;">
                Menampilkan {{ $distribusiList->count() }} dari {{ $distribusiList->total() }} rencana distribusi
            </div>
        </div>

        <form method="GET" action="{{ route('penamas.distribusi.index') }}" class="flex items-center gap-2" style="margin: 0; flex-wrap: wrap;">
            <div style="width: 230px;">
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Cari kode, wilayah, periode, paket..."
                       class="form-input"
                       style="padding: 6px 10px; font-size: 12px;">
            </div>
            <div style="width: 190px;">
                <select name="status" class="form-select" style="padding: 6px 10px; font-size: 12px;">
                    <option value="">Semua Status ({{ number_format($totalSemua) }})</option>
                    @foreach($statusMeta as $key => $meta)
                        <option value="{{ $key }}" {{ $selectedStatus === $key ? 'selected' : '' }}>
                            {{ $meta['label'] }} ({{ number_format($statusCounts[$key] ?? 0) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm" style="padding: 6px 12px;">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 13px; height: 13px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <span>Filter</span>
            </button>
            @if($selectedStatus || $search)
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
                    <th style="text-align: center;">Status</th>
                    <th>Progres Tahapan</th>
                    <th>Tanggal Pengajuan</th>
                    <th style="text-align: right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($distribusiList as $item)
                @php
                    $meta = $statusMeta[$item->status] ?? $statusMeta['draft'];
                    $isRejected = $item->status === 'ditolak';
                    $currentStep = $meta['step'];
                    $tooltipProgres = ($isRejected && $item->catatan_persetujuan)
                        ? 'Ditolak: ' . $item->catatan_persetujuan
                        : $meta['description'];
                @endphp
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
                    <td style="text-align: center; white-space: nowrap;">
                        <span style="display:inline-flex; align-items:center; gap:6px; {{ $meta['chip_style'] }} border-radius:9999px; padding:4px 12px; font-size:11.5px; font-weight:700;">
                            <span style="width:7px; height:7px; border-radius:50%; background:{{ $meta['dot_color'] }};"></span>
                            <span>{{ $meta['label'] }}</span>
                        </span>
                    </td>
                    <td style="min-width: 125px;">
                        <div title="{{ $tooltipProgres }}" style="display:flex; align-items:center; gap:4px; cursor:help;">
                            @for($step = 1; $step <= 4; $step++)
                                @php
                                    if ($isRejected) {
                                        $barColor = $step <= 3 ? '#dc2626' : 'var(--border)';
                                    } elseif ($step <= $currentStep) {
                                        $barColor = $meta['dot_color'];
                                    } else {
                                        $barColor = 'var(--border)';
                                    }
                                @endphp
                                <span style="flex:1; height:6px; border-radius:999px; background:{{ $barColor }};"></span>
                            @endfor
                        </div>
                    </td>
                    <td style="font-size: 12px; color: var(--text-2); white-space: nowrap;">
                        {{ $item->tanggal_pengajuan ? $item->tanggal_pengajuan->format('d M Y, H:i') : '-' }}
                    </td>
                    <td style="text-align: right; white-space: nowrap;">
                        <div class="flex items-center gap-2" style="justify-content: flex-end;">
                            @if($item->penyaluran->whereNotNull('foto_bukti')->isNotEmpty())
                                <span title="Tersedia foto bukti serah terima" style="font-size:10.5px; font-weight:600; padding:3px 7px; border-radius:6px; background:var(--tag-blue-bg); color:var(--tag-blue-fg); border:1px solid var(--tag-blue-border);">
                                    {{ $item->penyaluran->whereNotNull('foto_bukti')->count() }} Foto
                                </span>
                            @endif
                            <a href="{{ route('penamas.distribusi.show', $item) }}" class="btn btn-secondary btn-xs">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <span>Detail</span>
                            </a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7">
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
