@extends('layouts.app')

@section('page-title', 'Rencana Distribusi')
@section('page-subtitle', 'Kelola alokasi, sasaran penerima, dan penugasan penyaluran bantuan pangan')

@section('page-actions')
    <a href="{{ route('penamas.distribusi.create') }}" class="btn btn-primary" style="border-radius: 8px;">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        <span>Buat Rencana Distribusi</span>
    </a>
@endsection

@section('content')
<style>
    .badge-no-dot::before {
        display: none !important;
    }
</style>
<!-- 4 Kartu KPI Ringkasan Rencana Distribusi -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
    <div class="stat-card" style="border-radius: 14px;">
        <div class="stat-label">
            <span>Total Rencana</span>
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
        </div>
        <div class="stat-val">{{ $totalRencana }}</div>
        <div class="stat-footer">
            <span>{{ $totalRencana }} rencana tercatat</span>
        </div>
    </div>

    <div class="stat-card" style="border-radius: 14px;">
        <div class="stat-label">
            <span>Status Draft</span>
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
        </div>
        <div class="stat-val">{{ $totalDraft }}</div>
        <div class="stat-footer">
            <span>Siap diajukan</span>
            <span class="stat-chip" style="border-radius: 6px; background: var(--surface-2); color: var(--text-2); border: 1px solid var(--border);">Draft</span>
        </div>
    </div>

    <div class="stat-card" style="border-radius: 14px;">
        <div class="stat-label">
            <span>Menunggu Persetujuan</span>
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div class="stat-val" style="color: var(--tag-amber-fg);">{{ $totalDiajukan }}</div>
        <div class="stat-footer">
            <span>Review pimpinan</span>
            <span class="stat-chip stat-chip-amber" style="border-radius: 6px;">Diajukan</span>
        </div>
    </div>

    <div class="stat-card" style="border-radius: 14px;">
        <div class="stat-label">
            <span>Disetujui &amp; Disalurkan</span>
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div class="stat-val" style="color: var(--tag-green-fg);">{{ $totalDisetujui }}</div>
        <div class="stat-footer">
            <span>Terotorisasi</span>
            <span class="stat-chip stat-chip-green" style="border-radius: 6px;">Aktif</span>
        </div>
    </div>
</div>

<!-- Card Daftar Rencana Distribusi -->
<div class="card" style="border-radius: 14px; padding: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
        <div>
            <div class="card-title">Daftar Rencana Pembagian Bantuan</div>
            <div class="card-sub">Menampilkan {{ $distribusiList->total() }} rencana distribusi bantuan pangan</div>
        </div>
        <form id="filterForm" action="{{ route('penamas.distribusi.index') }}" method="GET" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap; margin: 0;">
            <!-- Search Input dengan Ikon Cari -->
            <div style="position: relative; display: flex; align-items: center;">
                <svg style="position: absolute; left: 10px; width: 14px; height: 14px; color: var(--text-3); pointer-events: none;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari kode, periode, atau wilayah..."
                    class="form-input"
                    style="padding: 6px 12px 6px 32px; font-size: 12px; width: 230px; border-radius: 8px;"
                >
            </div>

            <!-- Custom Dropdown Filter Status (Auto-Submit) -->
            @php
                $statusOptions = [
                    ''           => 'Semua Status',
                    'draft'      => 'Draft',
                    'diajukan'   => 'Diajukan',
                    'disetujui'  => 'Disetujui',
                    'ditolak'    => 'Ditolak',
                    'disalurkan' => 'Disalurkan',
                ];
                $currentStatusLabel = $statusOptions[$status ?? ''] ?? 'Semua Status';
            @endphp
            <div style="position: relative;">
                <input type="hidden" name="status" id="status_input" value="{{ $status }}">
                <button
                    type="button"
                    id="status_trigger"
                    class="form-input"
                    style="padding: 6px 12px; font-size: 12px; border-radius: 8px; min-width: 150px; display: flex; align-items: center; justify-content: space-between; gap: 10px; cursor: pointer; background: var(--surface); color: var(--text-1);"
                    onclick="toggleStatusDropdown()"
                    aria-haspopup="listbox"
                    aria-expanded="false"
                >
                    <span style="font-weight: 500;">{{ $currentStatusLabel }}</span>
                    <svg id="status_arrow" style="width: 13px; height: 13px; color: var(--text-3); transition: transform 0.2s;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div
                    id="status_menu"
                    style="display: none; position: absolute; right: 0; top: calc(100% + 6px); z-index: 50; min-width: 170px; background: var(--surface); border: 1px solid var(--border); border-radius: 12px; box-shadow: 0 12px 28px -6px rgba(0, 0, 0, 0.15), 0 6px 12px -4px rgba(0, 0, 0, 0.08); padding: 6px;"
                    role="listbox"
                >
                    @foreach($statusOptions as $val => $label)
                        <div
                            style="padding: 7px 11px; border-radius: 7px; font-size: 12px; cursor: pointer; display: flex; align-items: center; justify-content: space-between; transition: background 0.12s; color: var(--text-1); font-weight: {{ ($status ?? '') === $val ? '600' : '500' }}; background: {{ ($status ?? '') === $val ? 'var(--active-bg)' : 'transparent' }};"
                            onmouseover="this.style.background='var(--active-bg)'"
                            onmouseout="this.style.background='{{ ($status ?? '') === $val ? 'var(--active-bg)' : 'transparent' }}'"
                            onclick="selectStatusFilter('{{ $val }}')"
                        >
                            <span>{{ $label }}</span>
                            @if(($status ?? '') === $val)
                                <svg style="width: 13px; height: 13px; color: var(--accent);" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                </svg>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </form>
    </div>

    <div class="table-wrap" style="border: 1px solid var(--border); border-radius: 10px; overflow: hidden;">
        <table>
            <thead>
                <tr>
                    <th style="width: 48px; text-align: center;">No</th>
                    <th>Kode Rencana</th>
                    <th>Periode</th>
                    <th>Wilayah Sasaran</th>
                    <th>Paket Bantuan</th>
                    <th style="text-align: center;">KPM</th>
                    <th>Petugas</th>
                    <th style="text-align: center;">Status</th>
                    <th style="text-align: center; width: 90px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($distribusiList as $index => $item)
                    <tr>
                        <td style="text-align: center; color: var(--text-3); font-size: 11px;">
                            {{ $distribusiList->firstItem() + $index }}
                        </td>
                        <td style="font-weight: 700; color: var(--text-1); font-family: monospace; font-size: 12px;">
                            {{ $item->kode }}
                        </td>
                        <td style="color: var(--text-1);">{{ $item->periode }}</td>
                        <td>
                            <span class="badge badge-draft badge-no-dot" style="border-radius: 6px;">{{ $item->wilayah }}</span>
                        </td>
                        <td style="color: var(--text-2);">{{ $item->paketBantuan->nama ?? '-' }}</td>
                        <td style="text-align: center; font-weight: 700; color: var(--text-1);">
                            {{ $item->jumlah_penerima }}
                        </td>
                        <td style="font-size: 12px; color: var(--text-2);">
                            {{ $item->petugas->count() > 0 ? $item->petugas->pluck('name')->implode(', ') : '-' }}
                        </td>
                        <td style="text-align: center;">
                            @php
                                $badgeClass = match($item->status) {
                                    'disetujui', 'disalurkan' => 'badge-disetujui',
                                    'diajukan' => 'badge-diajukan',
                                    'ditolak' => 'badge-ditolak',
                                    default => 'badge-draft',
                                };
                            @endphp
                            <span class="badge {{ $badgeClass }} badge-no-dot" style="border-radius: 6px; text-transform: capitalize;">
                                {{ $item->status }}
                            </span>
                        </td>
                        <td style="text-align: center;">
                            <a
                                href="{{ route('penamas.distribusi.show', $item) }}"
                                class="btn btn-secondary btn-xs"
                                title="Lihat Detail Rencana"
                                aria-label="Lihat Detail Rencana"
                                style="padding: 5px 7px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center;"
                            >
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 14px; height: 14px;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 48px 16px;">
                            <div class="empty-state">
                                <p style="font-weight: 600; color: var(--text-2); margin-bottom: 4px;">Belum Ada Rencana Distribusi</p>
                                <p style="font-size: 12px; color: var(--text-3);">
                                    @if($search || $status)
                                        Tidak ditemukan rencana distribusi yang sesuai dengan filter.
                                    @else
                                        Klik tombol "Buat Rencana Distribusi" untuk menyusun jadwal penyaluran baru.
                                    @endif
                                </p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($distribusiList->hasPages())
        <div style="margin-top: 16px; padding-top: 12px; border-top: 1px solid var(--border);">
            {{ $distribusiList->links() }}
        </div>
    @endif
</div>

<script>
    function toggleStatusDropdown() {
        const menu = document.getElementById('status_menu');
        const arrow = document.getElementById('status_arrow');
        const trigger = document.getElementById('status_trigger');
        const isOpen = menu.style.display === 'block';

        menu.style.display = isOpen ? 'none' : 'block';
        arrow.style.transform = isOpen ? 'rotate(0deg)' : 'rotate(180deg)';
        trigger.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
    }

    function selectStatusFilter(value) {
        document.getElementById('status_input').value = value;
        document.getElementById('filterForm').submit();
    }

    document.addEventListener('click', function (event) {
        const trigger = document.getElementById('status_trigger');
        const menu = document.getElementById('status_menu');
        if (trigger && menu && !trigger.contains(event.target) && !menu.contains(event.target)) {
            menu.style.display = 'none';
            document.getElementById('status_arrow').style.transform = 'rotate(0deg)';
            trigger.setAttribute('aria-expanded', 'false');
        }
    });
</script>
@endsection
