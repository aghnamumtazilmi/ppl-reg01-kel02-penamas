@extends('layouts.app')

@section('page-title', 'Detail Rencana Distribusi')
@section('page-subtitle', 'Rincian jadwal pembagian, paket bantuan, daftar penerima KPM, dan petugas lapangan')

@section('page-actions')
    <a href="{{ route('penamas.distribusi.index') }}" class="btn btn-secondary" style="border-radius: 8px;">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 13px; height: 13px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        <span>Kembali ke Daftar</span>
    </a>
@endsection

@section('content')
<style>
    .badge-no-dot::before {
        display: none !important;
    }
</style>
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px;">
    <!-- Informasi Utama Rencana -->
    <div class="card" style="border-radius: 14px; padding: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--border);">
            <div>
                <div class="card-title" style="font-family: monospace;">{{ $distribusi->kode }}</div>
                <div class="card-sub">Dibuat oleh {{ $distribusi->pembuat->name ?? '-' }}</div>
            </div>
            @php
                $badgeClass = match($distribusi->status) {
                    'disetujui', 'disalurkan' => 'badge-disetujui',
                    'diajukan' => 'badge-diajukan',
                    'ditolak' => 'badge-ditolak',
                    default => 'badge-draft',
                };
            @endphp
            <span class="badge {{ $badgeClass }} badge-no-dot" style="border-radius: 6px; text-transform: capitalize;">
                {{ $distribusi->status }}
            </span>
        </div>

        <div style="display: grid; gap: 10px; font-size: 13px;">
            <div style="display: flex; justify-content: space-between;">
                <span style="color: var(--text-3);">Periode</span>
                <span style="font-weight: 600; color: var(--text-1);">{{ $distribusi->periode }}</span>
            </div>
            <div style="display: flex; justify-content: space-between;">
                <span style="color: var(--text-3);">Wilayah Sasaran</span>
                <span style="font-weight: 600; color: var(--text-1);">{{ $distribusi->wilayah }}</span>
            </div>
            <div style="display: flex; justify-content: space-between;">
                <span style="color: var(--text-3);">Paket Bantuan</span>
                <span style="font-weight: 600; color: var(--text-1);">{{ $distribusi->paketBantuan->nama ?? '-' }}</span>
            </div>
            <div style="display: flex; justify-content: space-between;">
                <span style="color: var(--text-3);">Jumlah Penerima (KPM)</span>
                <span style="font-weight: 700; color: var(--text-1);">{{ $distribusi->jumlah_penerima }} KPM</span>
            </div>
            <div style="padding-top: 8px; border-top: 1px solid var(--border);">
                <div style="color: var(--text-3); margin-bottom: 4px;">Catatan</div>
                <div style="color: var(--text-2);">{{ $distribusi->catatan ?: '-' }}</div>
            </div>
        </div>
    </div>

    <!-- Komponen Paket & Petugas -->
    <div class="card" style="border-radius: 14px; padding: 20px;">
        <div class="card-title" style="margin-bottom: 12px;">Komponen Paket &amp; Petugas Lapangan</div>

        <div style="margin-bottom: 16px;">
            <div style="font-size: 11.5px; font-weight: 600; color: var(--text-3); text-transform: uppercase; margin-bottom: 8px;">Isi Paket Bantuan</div>
            @if($distribusi->paketBantuan && $distribusi->paketBantuan->komponen->count() > 0)
                <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                    @foreach($distribusi->paketBantuan->komponen as $komp)
                        <span class="badge badge-draft badge-no-dot" style="border-radius: 6px;">
                            {{ $komp->nama_barang }}: {{ $komp->jumlah }} {{ $komp->satuan }}
                        </span>
                    @endforeach
                </div>
            @else
                <p style="font-size: 12px; color: var(--text-3);">Belum ada komponen paket.</p>
            @endif
        </div>

        <div style="padding-top: 12px; border-top: 1px solid var(--border);">
            <div style="font-size: 11.5px; font-weight: 600; color: var(--text-3); text-transform: uppercase; margin-bottom: 8px;">Petugas Lapangan Ditugaskan</div>
            @if($distribusi->petugas->count() > 0)
                <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                    @foreach($distribusi->petugas as $petugas)
                        <span class="badge badge-disetujui badge-no-dot" style="border-radius: 6px;">{{ $petugas->name }}</span>
                    @endforeach
                </div>
            @else
                <p style="font-size: 12px; color: var(--text-3);">Belum ada petugas lapangan yang ditugaskan.</p>
            @endif
        </div>
    </div>
</div>

<!-- Daftar Penerima KPM -->
<div class="card" style="border-radius: 14px; padding: 20px;">
    <div style="margin-bottom: 12px;">
        <div class="card-title">Daftar Penerima Sasaran (KPM)</div>
        <div class="card-sub">Total {{ $distribusi->penerima->count() }} keluarga penerima manfaat terdaftar pada rencana ini</div>
    </div>

    <div class="table-wrap" style="border: 1px solid var(--border); border-radius: 10px; overflow: hidden;">
        <table>
            <thead>
                <tr>
                    <th style="width: 48px; text-align: center;">No</th>
                    <th>NIK</th>
                    <th>Nama Lengkap</th>
                    <th>Kelurahan / Desa</th>
                    <th>Alamat</th>
                </tr>
            </thead>
            <tbody>
                @forelse($distribusi->penerima as $idx => $warga)
                    <tr>
                        <td style="text-align: center; color: var(--text-3); font-size: 11px;">{{ $idx + 1 }}</td>
                        <td style="font-family: monospace; font-size: 12px;">{{ $warga->nik }}</td>
                        <td style="font-weight: 600; color: var(--text-1);">{{ $warga->nama }}</td>
                        <td>{{ $warga->kelurahan }}</td>
                        <td style="color: var(--text-2);">{{ $warga->alamat }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 32px 16px; color: var(--text-3); font-size: 12.5px;">
                            Belum ada penerima KPM yang dipilih pada rencana distribusi ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
