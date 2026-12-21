@extends('layouts.app')

@section('page-title', 'Laporan Bantuan Pangan')
@section('page-subtitle', 'Rekapitulasi penerima manfaat, posisi saldo stok gudang, dan capaian distribusi Kabupaten Banyumas')

@push('styles')
<style>
    .report-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        padding: 6px;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 8px;
    }
    .report-tab {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 12px;
        border-radius: 6px;
        font-size: 12.5px;
        font-weight: 600;
        color: var(--text-2);
        text-decoration: none;
        border: 1px solid transparent;
        transition: all .15s ease;
    }
    .report-tab:hover {
        background: var(--active-bg);
        color: var(--text-1);
    }
    .report-tab.active {
        background: var(--text-1);
        color: var(--accent-fg);
    }
    .report-tab svg {
        width: 14px;
        height: 14px;
    }
    .progress-track {
        width: 100%;
        height: 6px;
        background: var(--border);
        border-radius: 999px;
        overflow: hidden;
    }
    .progress-fill {
        height: 100%;
        background: var(--tag-green-fg);
        border-radius: 999px;
    }
    .filter-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: flex-end;
    }
    .filter-field {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 165px;
    }
    .filter-field-grow {
        flex: 1;
        min-width: 210px;
    }
    .kecamatan-group-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 8px;
        overflow: hidden;
    }
    .kecamatan-group-header {
        padding: 12px 16px;
        background: var(--surface-2);
        border-bottom: 1px solid var(--border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
    }
    .kecamatan-group-title {
        font-size: 13.5px;
        font-weight: 700;
        color: var(--text-1);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .kecamatan-group-stats {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }
    .print-header {
        display: none;
    }
    @media print {
        .sidebar, .topbar, .no-print, .report-tabs {
            display: none !important;
        }
        .main {
            margin-left: 0 !important;
        }
        .content {
            padding: 0 !important;
            background: #ffffff !important;
        }
        .print-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            padding-bottom: 12px;
            margin-bottom: 16px;
            border-bottom: 2px solid #18181b;
        }
        .card, .stat-card, .kecamatan-group-card {
            break-inside: avoid;
            border-color: #d4d4d8 !important;
        }
    }
</style>
@endpush

@section('page-actions')
    <div class="no-print" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
        <a href="{{ route('penamas.laporan.index', ['tab' => 'semua']) }}" class="btn btn-secondary btn-sm">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            Tampilkan Semua
        </a>
        <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            Cetak Laporan
        </button>
    </div>
@endsection

@section('content')
<div style="display: flex; flex-direction: column; gap: 20px;">

    <!-- Header Khusus Saat Dicetak -->
    <div class="print-header">
        <div>
            <div style="font-size: 11px; text-transform: uppercase; letter-spacing: .06em; color: #52525b; font-weight: 700;">
                Dinas Sosial Pemberdayaan Masyarakat dan Desa Kab. Banyumas
            </div>
            <div style="font-size: 18px; font-weight: 800; color: #18181b; margin-top: 2px;">
                Laporan Sistem Informasi Bantuan Pangan (PENAMAS)
            </div>
        </div>
        <div style="text-align: right; font-size: 11.5px; color: #52525b;">
            <div>Dicetak oleh: {{ auth()->user()->name ?? 'Pimpinan' }}</div>
            <div>Tanggal Cetak: {{ now()->translatedFormat('d F Y, H:i') }} WIB</div>
        </div>
    </div>

    <!-- Menu Pilihan Jenis Laporan (F-11) -->
    <nav class="report-tabs no-print" aria-label="Pilihan Jenis Laporan">
        <a href="{{ route('penamas.laporan.index', ['tab' => 'penerima']) }}"
           class="report-tab {{ $activeTab === 'penerima' ? 'active' : '' }}">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            <span>Rekap Penerima</span>
        </a>

        <a href="{{ route('penamas.laporan.index', ['tab' => 'stok']) }}"
           class="report-tab {{ $activeTab === 'stok' ? 'active' : '' }}">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            <span>Posisi Stok Gudang</span>
        </a>

        <a href="{{ route('penamas.laporan.index', ['tab' => 'distribusi']) }}"
           class="report-tab {{ $activeTab === 'distribusi' ? 'active' : '' }}">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            <span>Distribusi & Penyaluran</span>
        </a>

        <a href="{{ route('penamas.laporan.index', ['tab' => 'semua']) }}"
           class="report-tab {{ $activeTab === 'semua' ? 'active' : '' }}">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <span>Semua Laporan</span>
        </a>
    </nav>

    @if($activeTab === 'penerima' || $activeTab === 'semua')
        @include('laporan.partials._penerima')
    @endif

    @if($activeTab === 'stok' || $activeTab === 'semua')
        @include('laporan.partials._stok')
    @endif

    @if($activeTab === 'distribusi' || $activeTab === 'semua')
        @include('laporan.partials._distribusi')
    @endif

</div>
@endsection
