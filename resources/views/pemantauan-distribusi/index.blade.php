@extends('layouts.app')

@section('page-title', 'Pemantauan Status Distribusi')
@section('page-subtitle', 'Pantau tahapan perjalanan distribusi bantuan pangan dengan label warna secara sekilas')

@section('page-actions')
    <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
        @if($selectedStatus || $search)
            <a href="{{ route('penamas.pemantauan-distribusi.index') }}" class="btn btn-secondary" style="border-radius:8px;">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Tampilkan Semua</span>
            </a>
        @endif
    </div>
@endsection

@section('content')
<div style="display:flex; flex-direction:column; gap:20px;">

    <!-- ── 5 KARTU RINGKASAN STATUS BERLABEL WARNA (KLIK UNTUK FILTER CEPAT) ── -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:14px;">
        @foreach($statusMeta as $key => $meta)
            @php
                $isActive = $selectedStatus === $key;
                $count = $statusCounts[$key] ?? 0;
            @endphp
            <a href="{{ route('penamas.pemantauan-distribusi.index', array_filter(['status' => $isActive ? null : $key, 'search' => $search ?: null])) }}"
               class="stat-card"
               style="text-decoration:none; border-radius:14px; transition:all .15s ease; {{ $isActive ? 'border-color:' . $meta['dot_color'] . '; box-shadow:0 0 0 2px ' . $meta['dot_color'] . '33;' : '' }}">
                <div class="stat-label">
                    <span style="display:inline-flex; align-items:center; gap:6px;">
                        <span style="width:8px; height:8px; border-radius:50%; background:{{ $meta['dot_color'] }}; display:inline-block;"></span>
                        <span>{{ $meta['label'] }}</span>
                    </span>
                    <span class="badge {{ $meta['badge_class'] }}">{{ $meta['label'] }}</span>
                </div>
                <div class="stat-val">{{ number_format($count) }}</div>
                <div class="stat-footer">
                    <span>{{ $isActive ? 'Sedang difilter (klik batal)' : 'Klik untuk filter status' }}</span>
                </div>
            </a>
        @endforeach
    </div>

    <!-- ── BARIS PENCARIAN & FILTER STATUS ── -->
    <div class="card" style="border-radius:10px; padding:14px 18px;">
        <form action="{{ route('penamas.pemantauan-distribusi.index') }}" method="GET" style="display:flex; flex-wrap:wrap; gap:12px; align-items:center;">

            <!-- Input Cari Kode / Wilayah / Periode / Paket -->
            <div style="flex:1; min-width:250px;">
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Cari kode distribusi, wilayah sasaran, periode, atau paket..."
                       class="form-input"
                       style="width:100%; padding:9px 14px; font-size:12.5px; border-radius:8px;">
            </div>

            <!-- Dropdown Filter Status (AC 2) -->
            <div style="min-width:210px;">
                <select name="status" id="filterStatus" class="form-select"
                        style="width:100%; padding:9px 14px; font-size:12.5px; border-radius:8px; cursor:pointer;"
                        onchange="this.form.submit()">
                    <option value="">Semua Status ({{ number_format($totalSemua) }})</option>
                    @foreach($statusMeta as $key => $meta)
                        <option value="{{ $key }}" {{ $selectedStatus === $key ? 'selected' : '' }}>
                            {{ $meta['label'] }} ({{ number_format($statusCounts[$key] ?? 0) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Tombol Filter -->
            <div style="display:flex; gap:8px;">
                <button type="submit" class="btn btn-primary" style="border-radius:8px; padding:9px 18px;">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:13px; height:13px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span>Filter</span>
                </button>

                @if($selectedStatus || $search)
                    <a href="{{ route('penamas.pemantauan-distribusi.index') }}" class="btn btn-secondary" style="border-radius:8px; padding:9px 14px;">
                        &times; Reset
                    </a>
                @endif
            </div>

        </form>

        <!-- Chip Filter Cepat Status + Legenda Warna -->
        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin-top:12px; padding-top:12px; border-top:1px solid var(--border);">
            <span style="font-size:11.5px; font-weight:600; color:var(--text-3); margin-right:4px;">Filter Cepat Status:</span>

            <a href="{{ route('penamas.pemantauan-distribusi.index', array_filter(['search' => $search ?: null])) }}"
               style="display:inline-flex; align-items:center; gap:6px; padding:4px 11px; border-radius:9999px; font-size:11.5px; font-weight:600; text-decoration:none; {{ !$selectedStatus ? 'background:var(--text-1); color:var(--accent-fg); border:1px solid var(--text-1);' : 'background:var(--surface-2); color:var(--text-2); border:1px solid var(--border);' }}">
                <span>Semua</span>
                <span style="opacity:0.8;">({{ $totalSemua }})</span>
            </a>

            @foreach($statusMeta as $key => $meta)
                @php $activeChip = $selectedStatus === $key; @endphp
                <a href="{{ route('penamas.pemantauan-distribusi.index', array_filter(['status' => $key, 'search' => $search ?: null])) }}"
                   style="display:inline-flex; align-items:center; gap:6px; padding:4px 11px; border-radius:9999px; font-size:11.5px; font-weight:600; text-decoration:none; {{ $meta['chip_style'] }} {{ $activeChip ? 'box-shadow:0 0 0 2px ' . $meta['dot_color'] . ';' : 'opacity:0.9;' }}">
                    <span style="width:6px; height:6px; border-radius:50%; background:{{ $meta['dot_color'] }};"></span>
                    <span>{{ $meta['label'] }}</span>
                    <span>({{ $statusCounts[$key] ?? 0 }})</span>
                </a>
            @endforeach
        </div>
    </div>

    <!-- ── TABEL DAFTAR PEMANTAUAN STATUS DISTRIBUSI ── -->
    <div class="card" style="border-radius:12px; padding:0; overflow:hidden;">
        <div style="padding:16px 22px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; border-bottom:1px solid var(--border);">
            <div>
                <div class="card-title">Daftar Perjalanan Distribusi Bantuan</div>
                <div class="card-sub">
                    @if($selectedStatus && isset($statusMeta[$selectedStatus]))
                        Menampilkan status <strong style="color:var(--text-1);">{{ $statusMeta[$selectedStatus]['label'] }}</strong>
                    @else
                        Menampilkan seluruh tahapan status distribusi (Draf, Diajukan, Disetujui, Ditolak, Disalurkan)
                    @endif
                </div>
            </div>
            <div class="card-sub">
                Menampilkan {{ $distribusiList->count() }} dari {{ $distribusiList->total() }} jadwal
            </div>
        </div>

        <div class="table-wrap" style="border:none; border-radius:0;">
            <table>
                <thead>
                    <tr>
                        <th>KODE &amp; PERIODE</th>
                        <th>WILAYAH SASARAN</th>
                        <th>PAKET &amp; KUOTA KPM</th>
                        <th style="text-align:center;">STATUS DISTRIBUSI</th>
                        <th>PROGRES TAHAPAN</th>
                        <th>DIPERBARUI OLEH</th>
                        <th style="text-align:right;">RINCIAN</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($distribusiList as $item)
                        @php
                            $meta = $statusMeta[$item->status] ?? $statusMeta['draft'];
                            $isRejected = $item->status === 'ditolak';
                            $currentStep = $meta['step'];
                        @endphp
                        <tr>
                            <!-- Kode & Periode -->
                            <td style="white-space:nowrap;">
                                <div style="font-family:monospace; font-weight:700; color:var(--text-1); font-size:12.5px;">
                                    {{ $item->kode }}
                                </div>
                                <div style="font-size:11px; color:var(--text-3); margin-top:2px;">
                                    Periode: {{ $item->periode }}
                                </div>
                            </td>

                            <!-- Wilayah Sasaran -->
                            <td>
                                <div style="font-weight:700; color:var(--text-1); font-size:13px;">
                                    Kec. {{ $item->wilayah }}
                                </div>
                                @if($item->catatan)
                                    <div style="font-size:11.5px; color:var(--text-3); margin-top:2px; max-width:240px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="{{ $item->catatan }}">
                                        {{ $item->catatan }}
                                    </div>
                                @endif
                            </td>

                            <!-- Paket & Kuota KPM -->
                            <td>
                                <div style="font-weight:600; color:var(--text-1); font-size:12.5px;">
                                    {{ $item->paketBantuan?->nama ?? '-' }}
                                </div>
                                <div style="font-size:11.5px; color:var(--text-3); margin-top:2px;">
                                    {{ number_format($item->jumlah_penerima) }} KPM penerima
                                </div>
                            </td>

                            <!-- Status Berlabel Warna (AC 1) -->
                            <td style="text-align:center; white-space:nowrap;">
                                <span style="display:inline-flex; align-items:center; gap:6px; {{ $meta['chip_style'] }} border-radius:9999px; padding:4px 12px; font-size:11.5px; font-weight:700;">
                                    <span style="width:7px; height:7px; border-radius:50%; background:{{ $meta['dot_color'] }};"></span>
                                    <span>{{ $meta['label'] }}</span>
                                </span>
                            </td>

                            <!-- Mini Visual Progres Tahapan -->
                            <td style="min-width:170px;">
                                <div style="display:flex; align-items:center; gap:4px; margin-bottom:4px;">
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
                                        <span style="flex:1; height:5px; border-radius:999px; background:{{ $barColor }};"></span>
                                    @endfor
                                </div>
                                <div style="font-size:11px; color:var(--text-3); line-height:1.3;">
                                    @if($isRejected && $item->catatan_persetujuan)
                                        <span style="color:var(--tag-red-fg); font-weight:600;">Alasan:</span> {{ \Illuminate\Support\Str::limit($item->catatan_persetujuan, 40) }}
                                    @else
                                        {{ $meta['description'] }}
                                    @endif
                                </div>
                            </td>

                            <!-- Pembuat / Waktu Pembaruan -->
                            <td style="white-space:nowrap;">
                                <div style="font-weight:600; color:var(--text-1); font-size:12px;">
                                    {{ $item->penyetuju?->name ?? ($item->pembuat?->name ?? 'Admin Bansos') }}
                                </div>
                                <div style="font-size:11px; color:var(--text-3); margin-top:2px;">
                                    {{ $item->updated_at ? $item->updated_at->format('d M Y, H:i') : '-' }}
                                </div>
                            </td>

                            <!-- Tombol Lihat Detail Terpadu & Hapus Draf (F-12) -->
                            <td style="text-align:right; white-space:nowrap;">
                                <div style="display:inline-flex; align-items:center; gap:6px;">
                                    @if($item->penyaluran->whereNotNull('foto_bukti')->isNotEmpty())
                                        <span title="Tersedia foto bukti serah terima" style="font-size:10.5px; font-weight:600; padding:3px 7px; border-radius:6px; background:var(--tag-blue-bg); color:var(--tag-blue-fg); border:1px solid var(--tag-blue-border);">
                                            {{ $item->penyaluran->whereNotNull('foto_bukti')->count() }} Foto
                                        </span>
                                    @endif
                                    <a href="{{ route('penamas.pemantauan-distribusi.show', $item->id) }}"
                                       class="btn btn-secondary btn-sm"
                                       style="border-radius:8px;">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Detail</span>
                                    </a>
                                    @if($item->status === 'draft' && auth()->user()?->isAdmin())
                                        <button type="button"
                                                onclick="konfirmasiHapusDraft('{{ route('penamas.pemantauan-distribusi.destroy', $item->id) }}', '{{ addslashes($item->kode) }}', '{{ addslashes($item->wilayah) }}')"
                                                class="btn btn-danger btn-sm"
                                                style="border-radius:8px;"
                                                title="Hapus rencana distribusi berstatus Draf">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span>Hapus Draf</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center; padding:54px 20px;">
                                <div class="empty-state">
                                    <div class="empty-state-icon">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:24px; height:24px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                    </div>
                                    <h3>Tidak Ada Data Distribusi</h3>
                                    <p>
                                        @if($selectedStatus && isset($statusMeta[$selectedStatus]))
                                            Belum ada rencana distribusi dengan status <strong>{{ $statusMeta[$selectedStatus]['label'] }}</strong>.
                                        @else
                                            Data jadwal distribusi akan muncul otomatis di sini saat rencana distribusi dibuat.
                                        @endif
                                    </p>
                                    @if($selectedStatus || $search)
                                        <a href="{{ route('penamas.pemantauan-distribusi.index') }}" class="btn btn-primary" style="border-radius:8px; margin-top:12px;">
                                            Tampilkan Semua Status
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($distribusiList->hasPages())
            <div style="padding:16px 22px; border-top:1px solid var(--border);">
                {{ $distribusiList->links() }}
            </div>
        @endif
    </div>

</div>

@if(auth()->user()?->isAdmin())
    @include('pemantauan-distribusi.partials.delete-draft-modal')
@endif
@endsection
