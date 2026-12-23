@extends('layouts.app')

@section('page-title', 'Buat Rencana Distribusi')
@section('page-subtitle', 'Susun jadwal pembagian bantuan pangan, wilayah sasaran, penerima KPM, dan petugas lapangan')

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
    .month-cell {
        padding: 7px 6px;
        border-radius: 7px;
        font-size: 12px;
        font-weight: 500;
        text-align: center;
        cursor: pointer;
        border: 1px solid transparent;
        background: transparent;
        color: var(--text-1);
        transition: background 0.12s, color 0.12s;
    }
    .month-cell:hover {
        background: var(--active-bg);
    }
    .month-cell.active {
        background: var(--accent);
        color: var(--accent-fg);
        font-weight: 600;
    }
</style>

<div style="width: 100%;">
    <form action="{{ route('penamas.distribusi.store') }}" method="POST">
        @csrf

        <!-- Baris Atas (2 Kolom): Kiri = Informasi Rencana Distribusi, Kanan = Penugasan Petugas Lapangan -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 16px; align-items: stretch; margin-bottom: 16px;">
            <!-- Kolom Kiri: Informasi Dasar Rencana Distribusi (PBI-019) -->
            <div class="card" style="border-radius: 14px; padding: 24px; margin-bottom: 0; height: 100%;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 10px; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid var(--border);">
                    <div>
                        <div class="card-title" style="font-size: 14px; font-weight: 600; color: var(--text-1);">Informasi Rencana Distribusi</div>
                        <div class="card-sub" style="margin-top: 2px;">Tentukan periode penyaluran, kecamatan sasaran, dan paket bantuan</div>
                    </div>
                    <span class="badge badge-draft badge-no-dot" style="border-radius: 6px; font-family: monospace; font-size: 11.5px; padding: 5px 10px;">
                        Kode: {{ $kodePreview }}
                    </span>
                </div>

                @php
                    $defaultBulan = old('periode_bulan', date('Y-m'));
                    $namaBulanList = [
                        '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
                        '04' => 'April',   '05' => 'Mei',      '06' => 'Juni',
                        '07' => 'Juli',    '08' => 'Agustus',  '09' => 'September',
                        '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
                    ];
                    [$initYear, $initMonth] = array_pad(explode('-', $defaultBulan), 2, '');
                    $initBulanLabel = ($namaBulanList[$initMonth] ?? 'Pilih Bulan') . ($initYear ? ' ' . $initYear : '');
                @endphp

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px;">
                    <!-- Bulan & Tahun Periode (Custom Month-Year Picker) -->
                    <div class="form-group" style="margin-bottom: 0; position: relative;">
                        <label for="periode_bulan_trigger" class="form-label">
                            Bulan &amp; Tahun <span style="color: #ef4444;">*</span>
                        </label>
                        <input type="hidden" name="periode_bulan" id="periode_bulan_input" value="{{ $defaultBulan }}" required>

                        <button
                            type="button"
                            id="periode_bulan_trigger"
                            class="form-input"
                            style="width: 100%; border-radius: 8px; padding: 9px 12px; text-align: left; display: flex; align-items: center; justify-content: space-between; cursor: pointer; background: var(--surface); color: var(--text-1);"
                            onclick="toggleCustomMenu('periode_bulan')"
                            aria-haspopup="dialog"
                            aria-expanded="false"
                        >
                            <span style="display: flex; align-items: center; gap: 8px;">
                                <svg style="width: 14px; height: 14px; color: var(--text-3); flex-shrink: 0;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span id="periode_bulan_label" style="font-size: 12.5px; font-weight: 500; color: var(--text-1);">{{ $initBulanLabel }}</span>
                            </span>
                            <svg id="periode_bulan_arrow" style="width: 14px; height: 14px; color: var(--text-3); transition: transform 0.2s;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <!-- Popover Pemilih Bulan & Tahun -->
                        <div
                            id="periode_bulan_menu"
                            class="custom-dropdown-menu"
                            style="display: none; position: absolute; left: 0; min-width: 250px; width: 100%; top: calc(100% + 6px); z-index: 50; background: var(--surface); border: 1px solid var(--border); border-radius: 12px; box-shadow: 0 12px 28px -6px rgba(0, 0, 0, 0.15), 0 6px 12px -4px rgba(0, 0, 0, 0.08); padding: 12px;"
                        >
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid var(--border);">
                                <button type="button" class="btn btn-ghost btn-xs" style="border-radius: 6px; padding: 4px 8px;" onclick="changePickerYear(-1)" aria-label="Tahun sebelumnya">
                                    <svg style="width: 13px; height: 13px;" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                </button>
                                <span id="picker_year_display" style="font-size: 13px; font-weight: 700; color: var(--text-1);">{{ $initYear ?: date('Y') }}</span>
                                <button type="button" class="btn btn-ghost btn-xs" style="border-radius: 6px; padding: 4px 8px;" onclick="changePickerYear(1)" aria-label="Tahun berikutnya">
                                    <svg style="width: 13px; height: 13px;" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </button>
                            </div>
                            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 4px;">
                                @foreach(['01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr', '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu', '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des'] as $mCode => $mShort)
                                    <button
                                        type="button"
                                        class="month-cell"
                                        data-month="{{ $mCode }}"
                                        onclick="selectPickerMonth('{{ $mCode }}')"
                                    >{{ $mShort }}</button>
                                @endforeach
                            </div>
                        </div>

                        @error('periode_bulan')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Tahap (Opsional) -->
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="periode_tahap" class="form-label">
                            Tahap <span style="color: var(--text-3); font-weight: 400;">(Opsional)</span>
                        </label>
                        <input
                            type="text"
                            id="periode_tahap"
                            name="periode_tahap"
                            value="{{ old('periode_tahap') }}"
                            placeholder="Contoh: Tahap IV"
                            class="form-input"
                            style="width: 100%; border-radius: 8px;"
                        >
                        @error('periode_tahap')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Wilayah / Kecamatan Target (Custom Dropdown) -->
                <div class="form-group" style="margin-top: 16px; margin-bottom: 0; position: relative;">
                    <label for="wilayah_trigger" class="form-label">
                        Wilayah / Kecamatan Target <span style="color: #ef4444;">*</span>
                    </label>
                    <input type="hidden" name="wilayah" id="wilayah_input" value="{{ old('wilayah') }}" required>

                    <button
                        type="button"
                        id="wilayah_trigger"
                        class="form-input"
                        style="width: 100%; border-radius: 8px; padding: 9px 14px; text-align: left; display: flex; align-items: center; justify-content: space-between; cursor: pointer; background: var(--surface); color: var(--text-1);"
                        onclick="toggleCustomMenu('wilayah')"
                        aria-haspopup="listbox"
                        aria-expanded="false"
                    >
                        <span id="wilayah_label" style="font-size: 12.5px; color: {{ old('wilayah') ? 'var(--text-1)' : 'var(--text-3)' }}; font-weight: 500;">
                            {{ old('wilayah') ?: '-- Pilih Kecamatan Sasaran --' }}
                        </span>
                        <svg id="wilayah_arrow" style="width: 14px; height: 14px; color: var(--text-3); transition: transform 0.2s;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div
                        id="wilayah_menu"
                        class="custom-dropdown-menu"
                        style="display: none; position: absolute; left: 0; right: 0; top: calc(100% + 6px); z-index: 50; background: var(--surface); border: 1px solid var(--border); border-radius: 12px; box-shadow: 0 12px 28px -6px rgba(0, 0, 0, 0.15), 0 6px 12px -4px rgba(0, 0, 0, 0.08); padding: 6px; max-height: 220px; overflow-y: auto;"
                        role="listbox"
                    >
                        @foreach($wilayahList as $kecamatan)
                            <div
                                style="padding: 8px 12px; border-radius: 7px; font-size: 12.5px; cursor: pointer; display: flex; align-items: center; justify-content: space-between; transition: background 0.12s; color: var(--text-1);"
                                onmouseover="this.style.background='var(--active-bg)'"
                                onmouseout="this.style.background='transparent'"
                                onclick="selectWilayahOption('{{ addslashes($kecamatan) }}')"
                            >
                                <span style="font-weight: 500;">{{ $kecamatan }}</span>
                                <span class="badge badge-draft badge-no-dot" style="border-radius: 5px; font-size: 10.5px;">Kecamatan</span>
                            </div>
                        @endforeach
                    </div>

                    @error('wilayah')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Paket Bantuan (Custom Dropdown) -->
                @php
                    $selectedPaket = $paketList->firstWhere('id', (int) old('paket_bantuan_id'));
                @endphp
                <div class="form-group" style="margin-top: 16px; position: relative;">
                    <label for="paket_trigger" class="form-label">
                        Paket Bantuan <span style="color: #ef4444;">*</span>
                    </label>
                    <input type="hidden" name="paket_bantuan_id" id="paket_input" value="{{ old('paket_bantuan_id') }}" required>

                    <button
                        type="button"
                        id="paket_trigger"
                        class="form-input"
                        style="width: 100%; border-radius: 8px; padding: 9px 14px; text-align: left; display: flex; align-items: center; justify-content: space-between; cursor: pointer; background: var(--surface); color: var(--text-1);"
                        onclick="toggleCustomMenu('paket')"
                        aria-haspopup="listbox"
                        aria-expanded="false"
                    >
                        <span id="paket_label" style="font-size: 12.5px; color: {{ $selectedPaket ? 'var(--text-1)' : 'var(--text-3)' }}; font-weight: 500;">
                            {{ $selectedPaket ? $selectedPaket->nama : '-- Pilih Paket Bantuan --' }}
                        </span>
                        <svg id="paket_arrow" style="width: 14px; height: 14px; color: var(--text-3); transition: transform 0.2s;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div
                        id="paket_menu"
                        class="custom-dropdown-menu"
                        style="display: none; position: absolute; left: 0; right: 0; top: calc(100% + 6px); z-index: 50; background: var(--surface); border: 1px solid var(--border); border-radius: 12px; box-shadow: 0 12px 28px -6px rgba(0, 0, 0, 0.15), 0 6px 12px -4px rgba(0, 0, 0, 0.08); padding: 6px; max-height: 220px; overflow-y: auto;"
                        role="listbox"
                    >
                        @foreach($paketList as $paket)
                            @php
                                $komponenStr = $paket->komponen->map(fn($k) => $k->nama_barang . ' (' . $k->jumlah . ' ' . $k->satuan . ')')->implode(', ');
                            @endphp
                            <div
                                style="padding: 8px 12px; border-radius: 7px; font-size: 12.5px; cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: 10px; transition: background 0.12s; color: var(--text-1);"
                                onmouseover="this.style.background='var(--active-bg)'"
                                onmouseout="this.style.background='transparent'"
                                onclick="selectPaketOption('{{ $paket->id }}', '{{ addslashes($paket->nama) }}', '{{ addslashes($komponenStr) }}')"
                            >
                                <span style="font-weight: 500;">{{ $paket->nama }}</span>
                                <span class="badge badge-draft badge-no-dot" style="border-radius: 5px; font-size: 10.5px;">{{ $paket->komponen->count() }} item</span>
                            </div>
                        @endforeach
                    </div>

                    <div id="paket_preview_box" style="display: none; margin-top: 8px; padding: 10px 12px; border-radius: 8px; background: var(--surface-2); border: 1px solid var(--border); font-size: 12px; color: var(--text-2);">
                        <strong>Komponen Paket:</strong> <span id="paket_preview_text"></span>
                    </div>
                    @error('paket_bantuan_id')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Catatan -->
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="catatan" class="form-label">Catatan Rencana (Opsional)</label>
                    <textarea
                        id="catatan"
                        name="catatan"
                        rows="3"
                        placeholder="Contoh: Penyaluran dilakukan di Balai Desa mulai pukul 08.00 WIB..."
                        class="form-input"
                        style="width: 100%; border-radius: 8px; resize: vertical;"
                    >{{ old('catatan') }}</textarea>
                    @error('catatan')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Kolom Kanan: Penugasan Petugas Lapangan (PBI-021) -->
            <div class="card" style="border-radius: 14px; padding: 24px; margin-bottom: 0; height: 100%; display: flex; flex-direction: column;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 10px; margin-bottom: 16px; padding-bottom: 14px; border-bottom: 1px solid var(--border);">
                    <div>
                        <div class="card-title" style="font-size: 14px; font-weight: 600; color: var(--text-1);">
                            Penugasan Petugas Lapangan <span style="color: #ef4444;">*</span>
                        </div>
                        <div class="card-sub" style="margin-top: 2px;">Pilih satu atau lebih petugas lapangan yang bertanggung jawab menyalurkan bantuan</div>
                    </div>
                    <span class="badge badge-diajukan badge-no-dot" style="border-radius: 6px; padding: 5px 10px; font-size: 12px;">
                        Terpilih: <strong id="petugas_count" style="margin-left: 3px;">0</strong>&nbsp;Petugas
                    </span>
                </div>

                @php $oldPetugas = collect(old('petugas_ids', []))->map(fn($id) => (int) $id)->all(); @endphp
                @if($petugasList->count() > 0)
                    <div style="display: grid; grid-template-columns: 1fr; gap: 10px; max-height: 310px; overflow-y: auto; padding-right: 2px;">
                        @foreach($petugasList as $petugas)
                            <label
                                style="display: flex; align-items: center; gap: 10px; padding: 11px 14px; border: 1px solid var(--border); border-radius: 10px; cursor: pointer; background: var(--surface); transition: background 0.12s, border-color 0.12s;"
                                onmouseover="this.style.background='var(--surface-2)'"
                                onmouseout="this.style.background='var(--surface)'"
                            >
                                <input
                                    type="checkbox"
                                    name="petugas_ids[]"
                                    value="{{ $petugas->id }}"
                                    class="petugas-checkbox"
                                    style="width: 16px; height: 16px; accent-color: var(--accent); cursor: pointer; flex-shrink: 0;"
                                    {{ in_array($petugas->id, $oldPetugas, true) ? 'checked' : '' }}
                                    onchange="updatePetugasCount()"
                                >
                                <div style="min-width: 0;">
                                    <div style="font-size: 13px; font-weight: 600; color: var(--text-1);">{{ $petugas->name }}</div>
                                    <div style="font-size: 11.5px; color: var(--text-3); overflow: hidden; text-overflow: ellipsis;">{{ $petugas->email }}</div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                @else
                    <div style="padding: 20px; text-align: center; background: var(--surface-2); border: 1px dashed var(--border); border-radius: 10px; color: var(--text-3); font-size: 12.5px;">
                        Belum ada akun pengguna dengan peran Petugas Lapangan.
                    </div>
                @endif

                @error('petugas_ids')
                    <p class="form-error" style="margin-top: 8px;">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Baris Bawah (Full Width): Pemilihan Daftar Warga Penerima Sasaran / KPM (PBI-020) -->
        <div class="card" style="border-radius: 14px; padding: 24px; margin-bottom: 16px;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px; padding-bottom: 14px; border-bottom: 1px solid var(--border);">
                <div>
                    <div class="card-title" style="font-size: 14px; font-weight: 600; color: var(--text-1);">
                        Daftar Penerima Sasaran (KPM) <span style="color: #ef4444;">*</span>
                    </div>
                    <div class="card-sub" style="margin-top: 2px;">Centang warga aktif di kecamatan target yang akan menerima bantuan</div>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span class="badge badge-disetujui badge-no-dot" style="border-radius: 6px; padding: 5px 10px; font-size: 12px;">
                        Terpilih: <strong id="kpm_count" style="margin-left: 3px;">0</strong>&nbsp;KPM
                    </span>
                </div>
            </div>

            <!-- Toolbar Filter KPM -->
            <div id="kpm_toolbar" style="display: none; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 12px;">
                <input
                    type="text"
                    id="kpm_search"
                    placeholder="Cari nama, NIK, atau kelurahan KPM..."
                    class="form-input"
                    style="padding: 6px 12px; font-size: 12px; width: 260px; border-radius: 8px;"
                    oninput="filterKpmByWilayah(false)"
                >
                <div style="display: flex; gap: 6px;">
                    <button type="button" class="btn btn-secondary btn-xs" style="border-radius: 6px;" onclick="toggleAllVisibleKpm(true)">Pilih Semua</button>
                    <button type="button" class="btn btn-ghost btn-xs" style="border-radius: 6px;" onclick="toggleAllVisibleKpm(false)">Batal Pilih</button>
                </div>
            </div>

            <!-- Placeholder sebelum wilayah dipilih -->
            <div id="kpm_empty_wilayah" style="padding: 28px 16px; text-align: center; background: var(--surface-2); border: 1px dashed var(--border); border-radius: 10px; color: var(--text-3); font-size: 12.5px;">
                Pilih <strong>Wilayah / Kecamatan Target</strong> terlebih dahulu untuk menampilkan daftar warga KPM aktif.
            </div>

            <!-- Daftar Checkbox KPM -->
            <div id="kpm_list_container" style="display: none; max-height: 290px; overflow-y: auto; border: 1px solid var(--border); border-radius: 10px;">
                @php $oldPenerima = collect(old('penerima_ids', []))->map(fn($id) => (int) $id)->all(); @endphp
                @foreach($penerimaList as $warga)
                    <label
                        class="kpm-row"
                        data-kecamatan="{{ $warga->kecamatan }}"
                        data-search="{{ strtolower($warga->nama . ' ' . $warga->nik . ' ' . $warga->kelurahan) }}"
                        style="display: none; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 14px; border-bottom: 1px solid var(--border); cursor: pointer; transition: background 0.12s;"
                        onmouseover="this.style.background='var(--surface-2)'"
                        onmouseout="this.style.background='transparent'"
                    >
                        <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                            <input
                                type="checkbox"
                                name="penerima_ids[]"
                                value="{{ $warga->id }}"
                                class="kpm-checkbox"
                                style="width: 16px; height: 16px; accent-color: var(--accent); cursor: pointer; flex-shrink: 0;"
                                {{ in_array($warga->id, $oldPenerima, true) ? 'checked' : '' }}
                                onchange="updateKpmCount()"
                            >
                            <div style="min-width: 0;">
                                <div style="font-size: 13px; font-weight: 600; color: var(--text-1);">{{ $warga->nama }}</div>
                                <div style="font-size: 11.5px; color: var(--text-3);">
                                    NIK: <span style="font-family: monospace;">{{ $warga->nik }}</span> &bull; {{ $warga->alamat }}
                                </div>
                            </div>
                        </div>
                        <span class="badge badge-draft badge-no-dot" style="border-radius: 6px; flex-shrink: 0;">{{ $warga->kelurahan }}</span>
                    </label>
                @endforeach
                <div id="kpm_no_match" style="display: none; padding: 24px 16px; text-align: center; color: var(--text-3); font-size: 12.5px;">
                    Tidak ada warga KPM aktif yang cocok dengan pencarian/kecamatan ini.
                </div>
            </div>

            @error('penerima_ids')
                <p class="form-error" style="margin-top: 8px;">{{ $message }}</p>
            @enderror
        </div>

        <!-- Tombol Aksi -->
        <div style="display: flex; justify-content: flex-end; gap: 8px;">
            <a href="{{ route('penamas.distribusi.index') }}" class="btn btn-secondary" style="border-radius: 8px; padding: 8px 16px;">Batal</a>
            <button type="submit" class="btn btn-primary" style="border-radius: 8px; padding: 8px 18px;">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 14px; height: 14px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>Simpan Rencana (Draft)</span>
            </button>
        </div>
    </form>
</div>

<script>
    const MONTH_NAMES = {
        '01': 'Januari', '02': 'Februari', '03': 'Maret',
        '04': 'April',   '05': 'Mei',      '06': 'Juni',
        '07': 'Juli',    '08': 'Agustus',  '09': 'September',
        '10': 'Oktober', '11': 'November', '12': 'Desember'
    };

    let pickerYear = parseInt(('{{ $initYear }}' || new Date().getFullYear()), 10);

    function closeAllCustomMenus(exceptKey = null) {
        ['periode_bulan', 'wilayah', 'paket'].forEach(key => {
            if (key === exceptKey) return;
            const menu = document.getElementById(key + '_menu');
            const arrow = document.getElementById(key + '_arrow');
            const trigger = document.getElementById(key + '_trigger');
            if (menu) menu.style.display = 'none';
            if (arrow) arrow.style.transform = 'rotate(0deg)';
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
        });
    }

    function toggleCustomMenu(key) {
        const menu = document.getElementById(key + '_menu');
        const arrow = document.getElementById(key + '_arrow');
        const trigger = document.getElementById(key + '_trigger');
        const isOpen = menu.style.display === 'block';

        closeAllCustomMenus(isOpen ? null : key);
        menu.style.display = isOpen ? 'none' : 'block';
        arrow.style.transform = isOpen ? 'rotate(0deg)' : 'rotate(180deg)';
        trigger.setAttribute('aria-expanded', isOpen ? 'false' : 'true');

        if (!isOpen && key === 'periode_bulan') {
            renderMonthPickerState();
        }
    }

    function renderMonthPickerState() {
        const currentVal = document.getElementById('periode_bulan_input').value || '';
        const [selYear, selMonth] = currentVal.split('-');
        document.getElementById('picker_year_display').textContent = pickerYear;

        document.querySelectorAll('.month-cell').forEach(btn => {
            const m = btn.getAttribute('data-month');
            if (String(pickerYear) === selYear && m === selMonth) {
                btn.classList.add('active');
            } else {
                btn.classList.remove('active');
            }
        });
    }

    function changePickerYear(delta) {
        pickerYear += delta;
        renderMonthPickerState();
    }

    function selectPickerMonth(monthCode) {
        const val = pickerYear + '-' + monthCode;
        document.getElementById('periode_bulan_input').value = val;
        document.getElementById('periode_bulan_label').textContent = (MONTH_NAMES[monthCode] || monthCode) + ' ' + pickerYear;
        renderMonthPickerState();
        closeAllCustomMenus();
    }

    function selectWilayahOption(kecamatan) {
        document.getElementById('wilayah_input').value = kecamatan;
        const label = document.getElementById('wilayah_label');
        label.textContent = kecamatan;
        label.style.color = 'var(--text-1)';
        closeAllCustomMenus();
        filterKpmByWilayah(true);
    }

    function selectPaketOption(id, nama, komponen) {
        document.getElementById('paket_input').value = id;
        const label = document.getElementById('paket_label');
        label.textContent = nama;
        label.style.color = 'var(--text-1)';
        closeAllCustomMenus();
        showPaketPreview(komponen);
    }

    function showPaketPreview(komponen) {
        const box = document.getElementById('paket_preview_box');
        const text = document.getElementById('paket_preview_text');
        if (komponen) {
            text.textContent = komponen;
            box.style.display = 'block';
        } else {
            box.style.display = 'none';
        }
    }

    document.addEventListener('click', function (event) {
        const insideAny = ['periode_bulan', 'wilayah', 'paket'].some(key => {
            const trigger = document.getElementById(key + '_trigger');
            const menu = document.getElementById(key + '_menu');
            return (trigger && trigger.contains(event.target)) || (menu && menu.contains(event.target));
        });
        if (!insideAny) {
            closeAllCustomMenus();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        renderMonthPickerState();
        @if($selectedPaket)
            showPaketPreview('{{ addslashes($selectedPaket->komponen->map(fn($k) => $k->nama_barang . " (" . $k->jumlah . " " . $k->satuan . ")")->implode(", ")) }}');
        @endif
        filterKpmByWilayah(false);
        updateKpmCount();
        updatePetugasCount();
    });

    function filterKpmByWilayah(clearUnmatched) {
        const wilayah = document.getElementById('wilayah_input').value;
        const keyword = (document.getElementById('kpm_search')?.value || '').trim().toLowerCase();
        const emptyBox = document.getElementById('kpm_empty_wilayah');
        const listBox = document.getElementById('kpm_list_container');
        const toolbar = document.getElementById('kpm_toolbar');
        const noMatch = document.getElementById('kpm_no_match');
        const rows = document.querySelectorAll('.kpm-row');

        if (!wilayah) {
            emptyBox.style.display = 'block';
            listBox.style.display = 'none';
            toolbar.style.display = 'none';
            if (clearUnmatched) {
                document.querySelectorAll('.kpm-checkbox').forEach(cb => cb.checked = false);
                updateKpmCount();
            }
            return;
        }

        emptyBox.style.display = 'none';
        listBox.style.display = 'block';
        toolbar.style.display = 'flex';

        let visibleCount = 0;
        rows.forEach(row => {
            const matchWilayah = row.getAttribute('data-kecamatan') === wilayah;
            const matchSearch = !keyword || row.getAttribute('data-search').includes(keyword);
            const checkbox = row.querySelector('.kpm-checkbox');

            if (clearUnmatched && !matchWilayah && checkbox) {
                checkbox.checked = false;
            }

            if (matchWilayah && matchSearch) {
                row.style.display = 'flex';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        noMatch.style.display = visibleCount === 0 ? 'block' : 'none';
        if (clearUnmatched) {
            updateKpmCount();
        }
    }

    function toggleAllVisibleKpm(checked) {
        document.querySelectorAll('.kpm-row').forEach(row => {
            if (row.style.display !== 'none') {
                const cb = row.querySelector('.kpm-checkbox');
                if (cb) cb.checked = checked;
            }
        });
        updateKpmCount();
    }

    function updateKpmCount() {
        const count = document.querySelectorAll('.kpm-checkbox:checked').length;
        const badge = document.getElementById('kpm_count');
        if (badge) badge.textContent = count;
    }

    function updatePetugasCount() {
        const count = document.querySelectorAll('.petugas-checkbox:checked').length;
        const badge = document.getElementById('petugas_count');
        if (badge) badge.textContent = count;
    }
</script>
@endsection
