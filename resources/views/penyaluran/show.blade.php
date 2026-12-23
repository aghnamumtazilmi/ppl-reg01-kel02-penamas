@extends('layouts.app')

@section('page-title', 'Detail Penyaluran & Sinkronisasi Stok')
@section('page-subtitle', 'Kalkulasi kebutuhan barang otomatis, pencatatan serah terima, dan riwayat mutasi keluar gudang')

@section('page-actions')
    <a href="{{ route('penamas.penyaluran.index') }}" class="btn btn-secondary btn-sm">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        Kembali ke Daftar
    </a>
@endsection

@push('styles')
<style>
    .info-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
    }
    @media (max-width: 900px) {
        .info-grid { grid-template-columns: repeat(2, 1fr); }
    }
    .info-box {
        background: var(--surface-2);
        border: 1px solid var(--border);
        border-radius: 8px;
        padding: 12px 14px;
    }
    .info-label {
        display: block;
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--text-3);
        margin-bottom: 4px;
    }
    .info-value {
        font-size: 13.5px;
        font-weight: 600;
        color: var(--text-1);
    }
    .sync-summary-list {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 8px;
    }
</style>
@endpush

@section('content')
<div style="display: flex; flex-direction: column; gap: 20px;">

    <!-- Notifikasi Rincian Pemotongan & Sisa Stok Setelah Disimpan -->
    @if(session('stok_sync_summary'))
        <div class="card" style="border-color: var(--tag-green-border); background: var(--tag-green-bg);">
            <div class="card-body">
                <div style="font-weight: 700; font-size: 13.5px; color: var(--tag-green-fg); margin-bottom: 4px;">
                    Ringkasan Pemotongan Saldo Stok Gudang Otomatis
                </div>
                <div style="font-size: 12px; color: var(--tag-green-fg);">
                    Saldo stok gudang telah dipotong dan dicatat ke riwayat mutasi keluar untuk distribusi <strong>{{ $distribusi->kode }}</strong>:
                </div>
                <div class="sync-summary-list">
                    @foreach(session('stok_sync_summary') as $ringkas)
                        <span class="stat-chip stat-chip-green" style="font-size: 11.5px; padding: 4px 10px;">
                            <strong>{{ $ringkas['nama_barang'] }}</strong>:
                            -{{ number_format($ringkas['jumlah_terpotong'], 0, ',', '.') }} {{ $ringkas['satuan'] }}
                            (Sisa: {{ number_format($ringkas['sisa_stok'], 0, ',', '.') }} {{ $ringkas['satuan'] }})
                        </span>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <!-- Informasi Utama Distribusi -->
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Informasi Rencana Distribusi {{ $distribusi->kode }}</div>
                <div class="card-sub">Periode {{ $distribusi->periode }} &bull; Wilayah Sasaran: Kec. {{ $distribusi->wilayah }}</div>
            </div>
            @if($distribusi->status === 'disalurkan')
                <span class="badge badge-disalurkan">Disalurkan</span>
            @elseif($distribusi->status === 'disetujui')
                <span class="badge badge-disetujui">Disetujui</span>
            @else
                <span class="badge badge-draft">{{ ucfirst($distribusi->status) }}</span>
            @endif
        </div>
        <div class="card-body">
            <div class="info-grid">
                <div class="info-box">
                    <span class="info-label">Paket Bantuan</span>
                    <div class="info-value">{{ $distribusi->paketBantuan->nama ?? '-' }}</div>
                </div>
                <div class="info-box">
                    <span class="info-label">Target Penerima</span>
                    <div class="info-value">{{ number_format($distribusi->jumlah_penerima, 0, ',', '.') }} KPM</div>
                </div>
                <div class="info-box">
                    <span class="info-label">Disetujui Oleh</span>
                    <div class="info-value">{{ $distribusi->penyetuju->name ?? '-' }}</div>
                </div>
                <div class="info-box">
                    <span class="info-label">Petugas Lapangan</span>
                    <div class="info-value">
                        {{ $distribusi->petugas->isNotEmpty() ? $distribusi->petugas->pluck('name')->implode(', ') : '-' }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Kalkulasi Otomatis Kebutuhan Komoditas Barang (Komponen Paket x Jumlah Disalurkan) -->
    <div class="card">
        <div class="card-header" style="flex-wrap: wrap; gap: 8px;">
            <div>
                <div class="card-title">Kalkulasi Otomatis Kebutuhan Barang Gudang</div>
                <div class="card-sub">
                    Sistem mengalikan takaran komponen paket dengan jumlah paket yang disalurkan untuk memvalidasi ketersediaan stok
                </div>
            </div>
            <span class="stat-chip {{ $semuaStokCukup ? 'stat-chip-green' : 'stat-chip-rose' }}" id="statusKecukupanBadge">
                {{ $semuaStokCukup ? 'Stok Gudang Mencukupi' : 'Ada Komoditas Tidak Mencukupi' }}
            </span>
        </div>

        @if($kalkulasiKebutuhan->isEmpty())
            <div class="empty-state">
                <h3>Belum Ada Komponen Barang pada Paket</h3>
                <p>Paket bantuan ini tidak memiliki rincian komponen barang untuk dikalkulasi.</p>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 48px; text-align: center;">No</th>
                            <th>Nama Komoditas Barang</th>
                            <th style="text-align: center;">Takaran / Paket</th>
                            <th style="text-align: center;">Jumlah Disalurkan</th>
                            <th style="text-align: center;">Total Kebutuhan Keluar</th>
                            <th style="text-align: center;">Stok Gudang Saat Ini</th>
                            <th style="text-align: center;">Estimasi Sisa Stok</th>
                            <th style="text-align: center;">Ketersediaan</th>
                        </tr>
                    </thead>
                    <tbody id="tabelKalkulasiBody">
                        @foreach($kalkulasiKebutuhan as $index => $item)
                            <tr class="baris-kalkulasi"
                                data-takaran="{{ $item['takaran_per_paket'] }}"
                                data-stok="{{ $item['stok_tersedia'] }}"
                                data-terdaftar="{{ $item['stok_terdaftar'] ? '1' : '0' }}"
                                data-satuan="{{ $item['satuan'] }}">
                                <td style="text-align: center; color: var(--text-3); font-weight: 600;">{{ $index + 1 }}</td>
                                <td><strong>{{ $item['nama_barang'] }}</strong></td>
                                <td style="text-align: center;">
                                    {{ rtrim(rtrim(number_format($item['takaran_per_paket'], 2, ',', '.'), '0'), ',') }} {{ $item['satuan'] }}
                                </td>
                                <td style="text-align: center; font-weight: 600;" class="kolom-qty-salur">
                                    {{ number_format($item['jumlah_disalurkan'], 0, ',', '.') }} paket
                                </td>
                                <td style="text-align: center; font-weight: 700; color: var(--tag-blue-fg);" class="kolom-total-keluar">
                                    {{ number_format($item['jumlah_keluar'], 0, ',', '.') }} {{ $item['satuan'] }}
                                </td>
                                <td style="text-align: center; font-weight: 600;">
                                    {{ $item['stok_terdaftar'] ? number_format($item['stok_tersedia'], 0, ',', '.') . ' ' . $item['satuan_gudang'] : 'Belum Terdaftar' }}
                                </td>
                                <td style="text-align: center; font-weight: 600;" class="kolom-sisa-stok">
                                    {{ $item['cukup'] ? number_format($item['sisa_setelah_salur'], 0, ',', '.') . ' ' . $item['satuan_gudang'] : '-' }}
                                </td>
                                <td style="text-align: center;" class="kolom-status-stok">
                                    @if(!$item['stok_terdaftar'])
                                        <span class="badge badge-ditolak">Belum Ada di Gudang</span>
                                    @elseif($item['cukup'])
                                        <span class="badge badge-aktif">Stok Cukup</span>
                                    @else
                                        <span class="badge badge-nonaktif">Kurang {{ number_format($item['kekurangan'], 0, ',', '.') }} {{ $item['satuan'] }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Form Pencatatan Realisasi (Aktif saat status disetujui) atau Detail Realisasi (Saat sudah disalurkan) -->
    @if($distribusi->status === 'disetujui')
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Formulir Pencatatan Realisasi Penyaluran</div>
                    <div class="card-sub">
                        Menyimpan formulir ini akan memotong saldo stok gudang secara otomatis dan mencatat riwayat mutasi keluar
                    </div>
                </div>
            </div>
            <div class="card-body">
                <form action="{{ route('penamas.penyaluran.store', $distribusi) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="grid grid-2">
                        <div class="form-group">
                            <label for="tanggal_penyaluran" class="form-label">Tanggal Penyaluran <span style="color: #ef4444;">*</span></label>
                            <input id="tanggal_penyaluran" type="date" name="tanggal_penyaluran"
                                   value="{{ old('tanggal_penyaluran', now()->toDateString()) }}"
                                   class="form-input" required>
                            @error('tanggal_penyaluran')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="jumlah_disalurkan" class="form-label">Jumlah Paket Disalurkan <span style="color: #ef4444;">*</span></label>
                            <input id="jumlah_disalurkan" type="number" name="jumlah_disalurkan"
                                   value="{{ $jumlahDefault }}" min="1"
                                   {{ $distribusi->jumlah_penerima > 0 ? 'max=' . $distribusi->jumlah_penerima : '' }}
                                   class="form-input" required>
                            @error('jumlah_disalurkan')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="foto_bukti" class="form-label">Foto Bukti Serah Terima (Opsional)</label>
                        <input id="foto_bukti" type="file" name="foto_bukti" accept="image/jpeg,image/png,image/jpg" class="form-input">
                        @error('foto_bukti')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="keterangan" class="form-label">Keterangan Lapangan</label>
                        <textarea id="keterangan" name="keterangan" class="form-textarea" placeholder="Catatan kondisi penyerahan bantuan di titik lokasi...">{{ old('keterangan') }}</textarea>
                        @error('keterangan')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 8px;">
                        <button type="submit" class="btn btn-primary">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            Simpan Penyaluran &amp; Potong Stok Otomatis
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @elseif($distribusi->realisasi)
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Bukti Realisasi Penyaluran Tercatat</div>
                    <div class="card-sub">
                        Dicatat pada {{ $distribusi->realisasi->tanggal_penyaluran?->translatedFormat('d M Y') }}
                        oleh {{ $distribusi->realisasi->user->name ?? 'Petugas' }}
                    </div>
                </div>
                <span class="stat-chip stat-chip-blue">{{ number_format($distribusi->realisasi->jumlah_disalurkan, 0, ',', '.') }} Paket Disalurkan</span>
            </div>
            <div class="card-body">
                <p style="font-size: 13px; color: var(--text-1);">
                    <strong>Keterangan:</strong> {{ $distribusi->realisasi->keterangan ?: 'Tidak ada catatan tambahan.' }}
                </p>
                @if($distribusi->realisasi->foto_bukti)
                    <div style="margin-top: 12px;">
                        <img src="{{ asset($distribusi->realisasi->foto_bukti) }}" alt="Foto Bukti Serah Terima" style="max-height: 360px; border-radius: 8px; border: 1px solid var(--border);">
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- Riwayat Log Audit Mutasi Keluar Otomatis -->
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Riwayat Mutasi Keluar Otomatis ({{ $distribusi->kode }})</div>
                <div class="card-sub">Catatan audit pengurangan stok gudang beserta identitas petugas pencatat penyaluran</div>
            </div>
            <span class="stat-chip stat-chip-blue">{{ $riwayatMutasi->count() }} Log Mutasi</span>
        </div>

        @if($riwayatMutasi->isEmpty())
            <div class="empty-state">
                <h3>Belum Ada Mutasi Keluar Tercatat</h3>
                <p>Riwayat mutasi keluar otomatis akan muncul setelah realisasi penyaluran bantuan disimpan.</p>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 48px; text-align: center;">No</th>
                            <th>Komoditas Barang</th>
                            <th style="text-align: center;">Tipe Mutasi</th>
                            <th style="text-align: center;">Jumlah Keluar</th>
                            <th>Petugas Pencatat</th>
                            <th>Keterangan Audit</th>
                            <th>Waktu Tercatat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($riwayatMutasi as $idx => $mutasi)
                            <tr>
                                <td style="text-align: center; color: var(--text-3); font-weight: 600;">{{ $idx + 1 }}</td>
                                <td><strong>{{ $mutasi->stokBantuan->nama_barang ?? '-' }}</strong></td>
                                <td style="text-align: center;"><span class="badge badge-keluar">Keluar</span></td>
                                <td style="text-align: center; font-weight: 700; color: var(--tag-red-fg);">
                                    -{{ number_format($mutasi->jumlah, 0, ',', '.') }} {{ $mutasi->stokBantuan->satuan ?? '' }}
                                </td>
                                <td style="font-weight: 600;">{{ $mutasi->user->name ?? '-' }}</td>
                                <td style="font-size: 12px; color: var(--text-2);">{{ $mutasi->keterangan }}</td>
                                <td style="font-size: 11.5px; color: var(--text-3);">
                                    {{ $mutasi->created_at?->translatedFormat('d M Y, H:i') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

</div>
@endsection

@push('scripts')
<script>
    (function() {
        const qtyInput = document.getElementById('jumlah_disalurkan');
        const rows = document.querySelectorAll('#tabelKalkulasiBody .baris-kalkulasi');
        const statusBadge = document.getElementById('statusKecukupanBadge');
        if (!qtyInput || rows.length === 0) return;

        function perbaruiKalkulasi() {
            const qty = Math.max(0, parseInt(qtyInput.value || '0', 10));
            let semuaCukup = true;

            rows.forEach((row) => {
                const takaran = parseFloat(row.dataset.takaran || '0');
                const stok = parseInt(row.dataset.stok || '0', 10);
                const terdaftar = row.dataset.terdaftar === '1';
                const satuan = row.dataset.satuan || '';

                const raw = Math.round(takaran * qty * 10000) / 10000;
                const keluar = Math.abs(raw - Math.round(raw)) < 0.0001 ? Math.round(raw) : Math.ceil(raw);

                row.querySelector('.kolom-qty-salur').textContent = qty.toLocaleString('id-ID') + ' paket';
                row.querySelector('.kolom-total-keluar').textContent = keluar.toLocaleString('id-ID') + ' ' + satuan;

                const sisaCell = row.querySelector('.kolom-sisa-stok');
                const statusCell = row.querySelector('.kolom-status-stok');

                if (!terdaftar) {
                    semuaCukup = false;
                    sisaCell.textContent = '-';
                    statusCell.innerHTML = '<span class="badge badge-ditolak">Belum Ada di Gudang</span>';
                } else if (stok >= keluar) {
                    sisaCell.textContent = (stok - keluar).toLocaleString('id-ID') + ' ' + satuan;
                    statusCell.innerHTML = '<span class="badge badge-aktif">Stok Cukup</span>';
                } else {
                    semuaCukup = false;
                    sisaCell.textContent = '-';
                    statusCell.innerHTML = '<span class="badge badge-nonaktif">Kurang ' + (keluar - stok).toLocaleString('id-ID') + ' ' + satuan + '</span>';
                }
            });

            if (statusBadge) {
                statusBadge.className = 'stat-chip ' + (semuaCukup ? 'stat-chip-green' : 'stat-chip-rose');
                statusBadge.textContent = semuaCukup ? 'Stok Gudang Mencukupi' : 'Ada Komoditas Tidak Mencukupi';
            }
        }

        qtyInput.addEventListener('input', perbaruiKalkulasi);
    })();
</script>
@endpush
