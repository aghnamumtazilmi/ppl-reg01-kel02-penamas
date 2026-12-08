@extends('layouts.app')

@section('page-title', 'Detail Tugas & Realisasi Penyaluran')
@section('page-subtitle', 'Rincian daftar KPM wajib terima, pencatatan realisasi, dan foto dokumentasi serah terima')

@section('page-actions')
    <a href="{{ route('penamas.penyaluran.index') }}" class="btn btn-secondary">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        <span>Kembali ke Daftar Tugas</span>
    </a>
@endsection

@push('styles')
<style>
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
    .file-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .file-name-box {
        flex: 1;
        min-width: 200px;
        padding: 8px 12px;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 6px;
        font-size: 12px;
        color: var(--text-2);
        display: flex;
        align-items: center;
        gap: 8px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .photo-frame {
        background: var(--surface-2);
        border: 1px solid var(--border);
        border-radius: 8px;
        padding: 12px;
        text-align: center;
    }
    .photo-frame img {
        max-width: 100%;
        max-height: 520px;
        object-fit: contain;
        border-radius: 6px;
        margin: 0 auto;
        display: block;
    }
    .preview-mini {
        display: none;
        margin-top: 12px;
        padding: 12px;
        background: var(--surface-2);
        border: 1px solid var(--border);
        border-radius: 8px;
        align-items: center;
        gap: 12px;
    }
    .preview-mini.show {
        display: flex;
    }
    .preview-mini img {
        width: 56px;
        height: 56px;
        object-fit: cover;
        border-radius: 6px;
        border: 1px solid var(--border);
        flex-shrink: 0;
    }
    .upload-dropzone {
        background: var(--surface-2);
        border: 2px dashed var(--border);
        border-radius: 10px;
        padding: 28px 20px;
        text-align: center;
        max-width: 680px;
        margin: 0 auto;
    }
    .hidden-el { display: none !important; }
    .btn[disabled] {
        opacity: 0.45;
        cursor: not-allowed;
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
<div style="display: flex; flex-direction: column; gap: 18px;">

    <!-- Notifikasi Validasi Error -->
    @if (isset($errors) && $errors->any())
        <div class="alert alert-error" style="align-items: flex-start;">
            <svg style="width: 16px; height: 16px; flex-shrink: 0; margin-top: 2px;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>
                <strong style="display: block; margin-bottom: 4px;">Gagal Menyimpan Data:</strong>
                <ul style="margin: 0; padding-left: 18px; font-size: 12px; line-height: 1.5;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <!-- 1. Ringkasan Informasi Tugas Distribusi -->
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Informasi Tugas Distribusi</h3>
                <p class="card-sub">Detail jadwal, wilayah, dan paket bantuan yang ditugaskan</p>
            </div>
            @if($distribusi->status === 'disalurkan')
                <span class="badge badge-disalurkan">Disalurkan</span>
            @else
                <span class="badge badge-disetujui">Disetujui</span>
            @endif
        </div>

        <div class="card-body">
            <div class="grid grid-4">
                <div class="info-box">
                    <span class="info-label">Kode Distribusi</span>
                    <span class="info-value" style="font-family: monospace;">{{ $distribusi->kode }}</span>
                </div>
                <div class="info-box">
                    <span class="info-label">Wilayah Penyaluran</span>
                    <span class="info-value">{{ $distribusi->wilayah }}</span>
                </div>
                <div class="info-box">
                    <span class="info-label">Periode Penyaluran</span>
                    <span class="info-value">{{ $distribusi->periode }}</span>
                </div>
                <div class="info-box">
                    <span class="info-label">Paket Bantuan</span>
                    <span class="info-value">{{ $distribusi->paketBantuan->nama ?? '-' }}</span>
                </div>
            </div>

            <div style="margin-top: 14px; padding-top: 14px; border-top: 1px solid var(--border); display: flex; flex-wrap: wrap; gap: 20px; font-size: 12px;">
                <div>
                    <span style="color: var(--text-3);">Petugas Ditugaskan:</span>
                    <strong style="color: var(--text-1); margin-left: 4px;">
                        {{ $distribusi->petugas->pluck('name')->join(', ') ?: 'Petugas Lapangan' }}
                    </strong>
                </div>
                <div>
                    <span style="color: var(--text-3);">Total Wajib Terima:</span>
                    <strong style="color: var(--text-1); margin-left: 4px;">{{ $distribusi->penerima->count() }} Warga KPM</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Daftar Warga (KPM) Wajib Terima Bantuan (PBI-025 AC 2) -->
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Daftar Warga (KPM) Wajib Terima Bantuan</h3>
                <p class="card-sub">Daftar keluarga penerima manfaat yang berhak menerima penyerahan paket bantuan pada penugasan ini</p>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">No</th>
                        <th>NIK (16 Digit)</th>
                        <th>Nama Warga Penerima</th>
                        <th>Alamat Lengkap</th>
                        <th>Wilayah</th>
                        <th style="text-align: center;">Status Warga</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftarPenerima as $index => $warga)
                        <tr>
                            <td style="text-align: center; color: var(--text-3); font-size: 12px;">
                                {{ $daftarPenerima->firstItem() + $index }}
                            </td>
                            <td style="font-family: monospace; font-weight: 600; font-size: 12.5px;">
                                {{ $warga->nik }}
                            </td>
                            <td style="font-weight: 600; color: var(--text-1);">
                                {{ $warga->nama }}
                            </td>
                            <td style="font-size: 12px; color: var(--text-2);">
                                {{ $warga->alamat }}
                            </td>
                            <td style="font-size: 12px; color: var(--text-2);">
                                Kec. {{ $warga->kecamatan }} &bull; Kel. {{ $warga->kelurahan }}
                            </td>
                            <td style="text-align: center;">
                                @if($warga->status === 'aktif')
                                    <span class="badge badge-aktif">Aktif</span>
                                @else
                                    <span class="badge badge-nonaktif">{{ ucfirst($warga->status) }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 32px; color: var(--text-3);">
                                Belum ada data warga yang terdaftar pada rencana distribusi ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($daftarPenerima->hasPages())
            <div style="padding: 12px 18px; border-top: 1px solid var(--border);">
                {{ $daftarPenerima->links() }}
            </div>
        @endif
    </div>

    <!-- 3. [PBI-026 & PBI-027] Realisasi Penyerahan & Foto Dokumentasi -->
    @if($distribusi->status === 'disalurkan' && $distribusi->realisasi)
        <!-- Kondisi 1: Bantuan Sudah Disalurkan -->
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Catatan Resmi Realisasi Penyerahan Bantuan</h3>
                    <p class="card-sub">Penyaluran ini telah dicatat dan diverifikasi di sistem</p>
                </div>
                <span class="badge badge-disalurkan">Status: Disalurkan</span>
            </div>

            <div class="card-body">
                <!-- Ringkasan Data Serah Terima -->
                <div class="grid grid-3 mb-4">
                    <div class="info-box">
                        <span class="info-label">Tanggal Serah Terima</span>
                        <span class="info-value">
                            {{ \Carbon\Carbon::parse($distribusi->realisasi->tanggal_penyaluran)->isoFormat('D MMMM Y') }}
                        </span>
                    </div>
                    <div class="info-box">
                        <span class="info-label">Jumlah Paket Diserahkan</span>
                        <span class="info-value" style="color: var(--tag-green-fg);">
                            {{ $distribusi->realisasi->jumlah_disalurkan }} Paket Sembako
                        </span>
                    </div>
                    <div class="info-box">
                        <span class="info-label">Petugas Pencatat</span>
                        <span class="info-value">
                            {{ $distribusi->realisasi->user->name ?? 'Petugas Lapangan' }}
                        </span>
                    </div>
                </div>

                @if($distribusi->realisasi->keterangan)
                    <div class="info-box mb-6">
                        <span class="info-label">Catatan / Keterangan Penyerahan di Lapangan</span>
                        <p style="font-size: 12.5px; color: var(--text-2); line-height: 1.5; margin: 0;">
                            {{ $distribusi->realisasi->keterangan }}
                        </p>
                    </div>
                @endif

                <!-- [PBI-027] Foto Dokumentasi Serah Terima -->
                <div style="padding-top: 18px; border-top: 1px solid var(--border);">
                    <div style="margin-bottom: 14px;">
                        <h4 style="font-size: 13.5px; font-weight: 700; color: var(--text-1); margin-bottom: 2px;">
                            Foto Dokumentasi Serah Terima (Bukti Fisik)
                        </h4>
                        <p style="font-size: 12px; color: var(--text-3);">
                            Bukti visual penyerahan bantuan secara nyata kepada warga penerima manfaat di lapangan.
                        </p>
                    </div>

                    @if($distribusi->realisasi->foto_bukti)
                        <!-- Foto Sudah Terunggah -->
                        <div style="background: var(--tag-green-bg); border: 1px solid var(--tag-green-border); border-radius: 8px; padding: 12px 16px; margin-bottom: 14px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--tag-green-fg); color: var(--tag-green-bg); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                    <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </div>
                                <div>
                                    <div style="font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--tag-green-fg);">Status Dokumentasi</div>
                                    <div style="font-size: 12.5px; font-weight: 700; color: var(--tag-green-fg);">Foto Bukti Fisik Berhasil Terunggah &amp; Tersimpan</div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 flex-wrap">
                                <a href="{{ asset($distribusi->realisasi->foto_bukti) }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                    </svg>
                                    <span>Buka Ukuran Penuh</span>
                                </a>

                                <button type="button" onclick="bukaModalHapusFoto()" class="btn btn-danger btn-sm">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                    <span>Hapus Foto</span>
                                </button>
                            </div>
                        </div>

                        <div class="photo-frame">
                            <a href="{{ asset($distribusi->realisasi->foto_bukti) }}" target="_blank" rel="noopener noreferrer" title="Klik foto untuk melihat resolusi penuh di tab baru">
                                <img src="{{ asset($distribusi->realisasi->foto_bukti) }}" alt="Foto Bukti Penyaluran">
                            </a>
                        </div>

                        <!-- Ganti Foto Dokumentasi -->
                        <div style="margin-top: 14px; padding-top: 14px; border-top: 1px solid var(--border); text-align: center;">
                            <button type="button" onclick="toggleFormGantiFoto()" class="btn btn-ghost btn-sm">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                </svg>
                                <span>Ubah / Ganti Foto Dokumentasi</span>
                            </button>

                            <div id="form-ganti-foto-wrap" class="hidden-el info-box" style="margin-top: 12px; text-align: left;">
                                <div class="flex items-center justify-between mb-2">
                                    <span style="font-size: 12px; font-weight: 700; color: var(--text-1);">Pilih Berkas Foto Baru:</span>
                                    <button type="button" onclick="toggleFormGantiFoto()" class="btn btn-ghost btn-xs">&times; Batal</button>
                                </div>

                                <form action="{{ route('penyaluran.foto.upload', $distribusi->id) }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    <div class="file-row">
                                        <label for="foto_ganti" class="btn btn-secondary">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            <span>Pilih Berkas</span>
                                        </label>
                                        <input type="file" id="foto_ganti" name="foto_bukti" accept="image/*" style="display: none;" required onchange="handleGantiFotoSelect(this)">

                                        <div class="file-name-box">
                                            <span id="label-foto-ganti">Tidak ada berkas baru dipilih</span>
                                        </div>

                                        <button type="submit" id="btn-unggah-ganti" disabled class="btn btn-primary">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span>Simpan Perubahan</span>
                                        </button>
                                    </div>

                                    <div id="preview-ganti-container" class="preview-mini">
                                        <img id="preview-ganti-img" src="#" alt="Pratinjau Baru">
                                        <div style="font-size: 12px;">
                                            <strong style="color: var(--text-1); display: block;">Foto Pengganti Terpilih Siap Disimpan</strong>
                                            <span style="color: var(--text-3);">Klik tombol <strong>Simpan Perubahan</strong> untuk memperbarui foto.</span>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @else
                        <!-- Belum Ada Foto: Widget Upload Proporsional -->
                        <div class="upload-dropzone">
                            <div class="empty-state-icon" style="margin-bottom: 10px;">
                                <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </div>
                            <h4 style="font-size: 14px; font-weight: 700; color: var(--text-1); margin-bottom: 4px;">
                                Unggah Foto Dokumentasi Serah Terima
                            </h4>
                            <p style="font-size: 12px; color: var(--text-3); margin-bottom: 18px;">
                                Pilih berkas foto serah terima dari komputer Anda (Format: JPG, JPEG, atau PNG, Maksimal 5MB).
                            </p>

                            <form action="{{ route('penyaluran.foto.upload', $distribusi->id) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="file-row" style="text-align: left;">
                                    <label for="foto_upload_langsung" class="btn btn-secondary">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        <span>Pilih File</span>
                                    </label>
                                    <input type="file" id="foto_upload_langsung" name="foto_bukti" accept="image/*" style="display: none;" required onchange="handleDirectUploadSelect(this)">

                                    <div class="file-name-box">
                                        <span id="label-foto-langsung">Tidak ada berkas yang dipilih</span>
                                    </div>

                                    <button type="submit" id="btn-submit-langsung" disabled class="btn btn-primary">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                                        </svg>
                                        <span>Unggah Foto</span>
                                    </button>
                                </div>

                                <div id="preview-langsung-container" class="preview-mini" style="text-align: left;">
                                    <img id="preview-langsung-img" src="#" alt="Pratinjau">
                                    <div style="font-size: 12px;">
                                        <span class="badge badge-aktif" style="margin-bottom: 4px;">Siap Diunggah</span>
                                        <div id="preview-langsung-filename" style="font-weight: 700; color: var(--text-1);"></div>
                                        <span style="color: var(--text-3);">Klik tombol <strong>Unggah Foto</strong> untuk menyimpan.</span>
                                    </div>
                                </div>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @else
        <!-- Kondisi 2: Bantuan Berstatus Disetujui (Form Realisasi & Upload Foto) -->
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Form Pencatatan Realisasi Penyerahan Bantuan</h3>
                    <p class="card-sub">Isi data serah terima dan unggah foto dokumentasi fisik. Status distribusi otomatis berubah menjadi <strong>Disalurkan</strong> setelah disimpan.</p>
                </div>
            </div>

            <div class="card-body">
                <form action="{{ route('penyaluran.realisasi.store', $distribusi->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="grid grid-2">
                        <div class="form-group">
                            <label for="tanggal_penyaluran" class="form-label">
                                Tanggal Penyerahan Bantuan <span style="color: #ef4444;">*</span>
                            </label>
                            <input type="date" name="tanggal_penyaluran" id="tanggal_penyaluran"
                                value="{{ old('tanggal_penyaluran', date('Y-m-d')) }}"
                                class="form-input">
                            @error('tanggal_penyaluran')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="jumlah_disalurkan" class="form-label">
                                Jumlah Bantuan yang Diserahkan (Paket) <span style="color: #ef4444;">*</span>
                            </label>
                            <div style="position: relative;">
                                <input type="number" name="jumlah_disalurkan" id="jumlah_disalurkan" min="1"
                                    value="{{ old('jumlah_disalurkan', $distribusi->penerima->count() ?: 1) }}"
                                    class="form-input" style="padding-right: 60px;">
                                <span style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); font-size: 11.5px; font-weight: 600; color: var(--text-3); pointer-events: none;">
                                    Paket
                                </span>
                            </div>
                            @error('jumlah_disalurkan')
                                <div class="form-error">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="keterangan" class="form-label">
                            Keterangan / Catatan Serah Terima (Opsional)
                        </label>
                        <textarea name="keterangan" id="keterangan" rows="3"
                            placeholder="Contoh: Paket bantuan pangan telah diserahkan langsung kepada seluruh warga KPM di Balai Desa dengan tertib dan lancar."
                            class="form-textarea">{{ old('keterangan') }}</textarea>
                        @error('keterangan')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- [PBI-027] Upload Foto Bukti Dokumentasi Fisik Proporsional -->
                    <div class="info-box mb-6">
                        <label class="form-label" style="margin-bottom: 2px;">
                            Foto Dokumentasi Serah Terima (Bukti Fisik)
                        </label>
                        <p style="font-size: 11.5px; color: var(--text-3); margin-bottom: 10px;">
                            Unggah foto saat bantuan pangan diserahkan kepada warga (Format: JPG, PNG, JPEG. Maksimal 5MB).
                        </p>

                        <div class="file-row">
                            <label for="foto_bukti_form" class="btn btn-secondary">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span>Pilih File</span>
                            </label>
                            <input type="file" name="foto_bukti" id="foto_bukti_form" accept="image/*" style="display: none;" onchange="previewFormImage(this)">

                            <div class="file-name-box">
                                <span id="label-foto-form">Tidak ada berkas yang dipilih</span>
                            </div>
                        </div>

                        <div id="preview-form-container" class="preview-mini">
                            <img id="image-form-preview" src="#" alt="Pratinjau Foto">
                            <div style="font-size: 12px;">
                                <span class="badge badge-aktif" style="margin-bottom: 4px;">Foto Terpilih</span>
                                <div id="file-form-name" style="font-weight: 700; color: var(--text-1);"></div>
                                <span style="color: var(--text-3);">Foto dokumentasi fisik ini akan tersimpan saat formulir dikirim.</span>
                            </div>
                        </div>

                        @error('foto_bukti')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div style="display: flex; align-items: center; justify-content: space-between; padding-top: 16px; border-top: 1px solid var(--border); gap: 10px; flex-wrap: wrap;">
                        <a href="{{ route('penamas.penyaluran.index') }}" class="btn btn-secondary">
                            <span>&larr; Kembali ke Daftar Tugas</span>
                        </a>
                        <button type="submit" class="btn btn-primary" style="padding: 9px 18px;">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>Simpan Realisasi &amp; Foto Bukti</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

</div>

<!-- Modal Konfirmasi Hapus Foto Dokumentasi -->
@if($distribusi->status === 'disalurkan' && $distribusi->realisasi && $distribusi->realisasi->foto_bukti)
<div id="modalHapusFoto" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(0, 0, 0, 0.7); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 16px;">
    <div class="card" style="max-width: 420px; width: 100%; border-radius: 12px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5); overflow: hidden;">
        <div style="padding: 24px 24px 20px; text-align: center;">
            <div style="width: 48px; height: 48px; border-radius: 50%; background: var(--tag-red-bg); color: var(--tag-red-fg); border: 1px solid var(--tag-red-border); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 14px;">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 24px; height: 24px;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </div>
            <h3 style="font-size: 15px; font-weight: 700; color: var(--text-1); margin: 0 0 8px;">Konfirmasi Hapus Foto</h3>
            <p style="font-size: 12.5px; color: var(--text-2); margin: 0; line-height: 1.5;">
                Apakah Anda yakin ingin menghapus foto dokumentasi serah terima ini? Berkas foto fisik akan dihapus dari sistem.
            </p>
        </div>
        <div style="background: var(--surface-2); padding: 14px 20px; display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--border);">
            <button type="button" onclick="tutupModalHapusFoto()" class="btn btn-secondary" style="padding: 7px 16px;">
                Batal
            </button>
            <form action="{{ route('penyaluran.foto.delete', $distribusi->id) }}" method="POST" style="margin: 0;">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger" style="padding: 7px 16px;">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 14px; height: 14px;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span>Hapus Foto</span>
                </button>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    function previewFormImage(input) {
        const previewContainer = document.getElementById('preview-form-container');
        const preview = document.getElementById('image-form-preview');
        const nameLabel = document.getElementById('file-form-name');
        const btnLabel = document.getElementById('label-foto-form');
        if (input.files && input.files[0]) {
            const file = input.files[0];
            btnLabel.textContent = file.name;
            nameLabel.textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                previewContainer.classList.add('show');
            };
            reader.readAsDataURL(file);
        }
    }

    function handleDirectUploadSelect(input) {
        const label = document.getElementById('label-foto-langsung');
        const filenameText = document.getElementById('preview-langsung-filename');
        const submitBtn = document.getElementById('btn-submit-langsung');
        const previewContainer = document.getElementById('preview-langsung-container');
        const previewImg = document.getElementById('preview-langsung-img');

        if (input.files && input.files[0]) {
            const file = input.files[0];
            label.textContent = file.name;
            filenameText.textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
            submitBtn.removeAttribute('disabled');

            const reader = new FileReader();
            reader.onload = function(e) {
                previewImg.src = e.target.result;
                previewContainer.classList.add('show');
            };
            reader.readAsDataURL(file);
        }
    }

    function toggleFormGantiFoto() {
        const wrap = document.getElementById('form-ganti-foto-wrap');
        if (wrap) wrap.classList.toggle('hidden-el');
    }

    function handleGantiFotoSelect(input) {
        const label = document.getElementById('label-foto-ganti');
        const submitBtn = document.getElementById('btn-unggah-ganti');
        const previewContainer = document.getElementById('preview-ganti-container');
        const previewImg = document.getElementById('preview-ganti-img');

        if (input.files && input.files[0]) {
            const file = input.files[0];
            label.textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
            submitBtn.removeAttribute('disabled');

            const reader = new FileReader();
            reader.onload = function(e) {
                previewImg.src = e.target.result;
                previewContainer.classList.add('show');
            };
            reader.readAsDataURL(file);
        }
    }

    function bukaModalHapusFoto() {
        const modal = document.getElementById('modalHapusFoto');
        if (modal) modal.style.display = 'flex';
    }

    function tutupModalHapusFoto() {
        const modal = document.getElementById('modalHapusFoto');
        if (modal) modal.style.display = 'none';
    }

    document.getElementById('modalHapusFoto')?.addEventListener('click', function(e) {
        if (e.target === this) tutupModalHapusFoto();
    });
</script>
@endpush
