@extends('layouts.app')

@section('page-title', 'Detail Rencana Distribusi')
@section('page-subtitle', 'Informasi lengkap rencana distribusi bantuan pangan ' . $distribusi->kode)

@section('page-actions')
    <div class="flex items-center gap-2">
        <a href="{{ route('penamas.distribusi.index') }}" class="btn btn-secondary">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            <span>Kembali</span>
        </a>

        @if($distribusi->status === 'draft' && auth()->user()?->isAdmin())
            <button type="button"
                    onclick="konfirmasiHapusDraft('{{ route('penamas.distribusi.destroy', $distribusi) }}', '{{ addslashes($distribusi->kode) }}', '{{ addslashes($distribusi->wilayah) }}')"
                    class="btn btn-danger btn-sm"
                    title="Hapus Draf Rencana">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 12px; height: 12px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                <span>Hapus Draf</span>
            </button>
            <form id="formAjukanDetail" action="{{ route('penamas.distribusi.ajukan', $distribusi) }}" method="POST" style="margin: 0;">
                @csrf
                <button type="button"
                        onclick="bukaModalKonfirmasi('ajukan')"
                        class="btn btn-primary btn-sm"
                        title="Ajukan Persetujuan">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 12px; height: 12px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                    <span>Ajukan</span>
                </button>
            </form>
        @endif
    </div>
@endsection

@section('content')
<div style="display: flex; flex-direction: column; gap: 16px;">
    <!-- Kartu Ringkasan Informasi Utama -->
    <div class="card p-6">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; padding-bottom: 16px; margin-bottom: 16px; border-bottom: 1px solid var(--border);">
            <div>
                <div style="font-size: 11px; text-transform: uppercase; font-weight: 700; letter-spacing: .05em; color: var(--text-3);">Kode Rencana Distribusi</div>
                <div style="font-family: monospace; font-size: 18px; font-weight: 700; color: var(--text-1); margin-top: 2px;">{{ $distribusi->kode }}</div>
            </div>
            <div>
                <span style="display:inline-flex; align-items:center; gap:6px; {{ $currentMeta['chip_style'] }} border-radius:9999px; padding:5px 12px; font-size:12px; font-weight:700;">
                    <span style="width:7px; height:7px; border-radius:50%; background:{{ $currentMeta['dot_color'] }};"></span>
                    <span>{{ $currentMeta['label'] }}</span>
                </span>
            </div>
        </div>

        <div class="grid grid-3">
            <div>
                <div style="font-size: 11.5px; color: var(--text-3);">Periode</div>
                <div style="font-size: 13px; font-weight: 600; color: var(--text-1); margin-top: 2px;">{{ $distribusi->periode }}</div>
            </div>
            <div>
                <div style="font-size: 11.5px; color: var(--text-3);">Wilayah Sasaran</div>
                <div style="font-size: 13px; font-weight: 600; color: var(--text-1); margin-top: 2px;">Kec. {{ $distribusi->wilayah }}</div>
            </div>
            <div>
                <div style="font-size: 11.5px; color: var(--text-3);">Kuota Penerima</div>
                <div style="font-size: 13px; font-weight: 600; color: var(--text-1); margin-top: 2px;">{{ number_format($distribusi->jumlah_penerima, 0, ',', '.') }} KPM</div>
            </div>
            <div>
                <div style="font-size: 11.5px; color: var(--text-3);">Paket Bantuan</div>
                <div style="font-size: 13px; font-weight: 600; color: var(--text-1); margin-top: 2px;">{{ $distribusi->paketBantuan->nama ?? '-' }}</div>
            </div>
            <div>
                <div style="font-size: 11.5px; color: var(--text-3);">Dibuat Oleh</div>
                <div style="font-size: 13px; font-weight: 600; color: var(--text-1); margin-top: 2px;">{{ $distribusi->pembuat->name ?? '-' }}</div>
            </div>
            <div>
                <div style="font-size: 11.5px; color: var(--text-3);">Tanggal Pengajuan</div>
                <div style="font-size: 13px; font-weight: 600; color: var(--text-1); margin-top: 2px;">
                    {{ $distribusi->tanggal_pengajuan ? $distribusi->tanggal_pengajuan->format('d M Y, H:i') : 'Belum diajukan' }}
                </div>
            </div>
            @if($distribusi->disetujui_oleh || $distribusi->tanggal_persetujuan)
            <div>
                <div style="font-size: 11.5px; color: var(--text-3);">Ditinjau Oleh Pimpinan</div>
                <div style="font-size: 13px; font-weight: 600; color: var(--text-1); margin-top: 2px;">
                    {{ $distribusi->penyetuju->name ?? '-' }}
                    @if($distribusi->tanggal_persetujuan)
                        <span style="font-weight: 400; color: var(--text-3); font-size: 11.5px;">({{ $distribusi->tanggal_persetujuan->format('d M Y, H:i') }})</span>
                    @endif
                </div>
            </div>
            @endif
        </div>

        @if($distribusi->catatan)
        <div style="margin-top: 16px; padding: 12px 14px; border-radius: 8px; background: var(--surface-2); border: 1px solid var(--border);">
            <div style="font-size: 11px; font-weight: 700; color: var(--text-3); text-transform: uppercase;">Catatan Rencana (Admin)</div>
            <div style="font-size: 12.5px; color: var(--text-1); margin-top: 4px;">{{ $distribusi->catatan }}</div>
        </div>
        @endif

        @if($distribusi->catatan_persetujuan)
        <div style="margin-top: 12px; padding: 12px 14px; border-radius: 8px; background: {{ $distribusi->status === 'ditolak' ? 'var(--tag-red-bg)' : 'var(--surface-2)' }}; border: 1px solid {{ $distribusi->status === 'ditolak' ? 'var(--tag-red-border)' : 'var(--border)' }};">
            <div style="font-size: 11px; font-weight: 700; color: {{ $distribusi->status === 'ditolak' ? 'var(--tag-red-fg)' : 'var(--text-3)' }}; text-transform: uppercase;">
                Catatan Pimpinan ({{ $distribusi->penyetuju->name ?? 'Pimpinan' }})
            </div>
            <div style="font-size: 12.5px; color: var(--text-1); margin-top: 4px;">{{ $distribusi->catatan_persetujuan }}</div>
        </div>
        @endif
    </div>

    <!-- Panel Review & Persetujuan Pimpinan (PBI-023) -->
    @if($distribusi->status === 'diajukan' && auth()->user()?->isPimpinan())
    <div class="card p-6" style="border-color: var(--tag-amber-border);">
        <div style="margin-bottom: 14px;">
            <span class="badge badge-diajukan" style="margin-bottom: 6px;">Menunggu Persetujuan Anda</span>
            <h3 class="card-title" style="font-size: 14.5px; margin-top: 4px;">Keputusan & Catatan Evaluasi Pimpinan</h3>
            <p style="font-size: 12px; color: var(--text-3); margin-top: 2px;">
                Periksa rincian paket, komposisi barang, petugas lapangan, dan daftar KPM sebelum menyetujui atau menolak pengajuan ini.
            </p>
        </div>

        @if ($errors->any())
            <div class="alert alert-error" style="margin-bottom: 14px;">
                <svg style="width:16px;height:16px;flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form id="formReviewDetail" method="POST" style="margin: 0;">
            @csrf
            <div class="form-group">
                <label for="catatan_persetujuan" class="form-label">
                    Catatan Evaluasi / Alasan Penolakan <span style="color: var(--text-3); font-weight: 400;">(wajib diisi jika menolak)</span>
                </label>
                <textarea id="catatan_persetujuan"
                          name="catatan_persetujuan"
                          rows="3"
                          class="form-textarea"
                          placeholder="Tulis catatan persetujuan atau alasan perbaikan jika ditolak...">{{ old('catatan_persetujuan') }}</textarea>
                <div id="catatanErrorMsg" class="form-error" style="display: none;">
                    Alasan penolakan wajib diisi minimal 5 karakter sebelum menolak pengajuan.
                </div>
            </div>

            <div class="flex items-center gap-3" style="justify-content: flex-end; flex-wrap: wrap;">
                <button type="button"
                        onclick="bukaModalKonfirmasi('tolak')"
                        class="btn btn-danger">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>Tolak Pengajuan</span>
                </button>
                <button type="button"
                        onclick="bukaModalKonfirmasi('setujui')"
                        class="btn btn-primary">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Setujui Pengajuan</span>
                </button>
            </div>
        </form>
    </div>
    @endif

    <!-- Panel Revisi & Ajukan Kembali oleh Admin (PBI-024) -->
    @if($distribusi->status === 'ditolak' && auth()->user()?->isAdmin())
    <div class="card p-6" style="border-color: var(--tag-red-border);">
        <div style="margin-bottom: 16px;">
            <span class="badge badge-ditolak" style="margin-bottom: 6px;">Perlu Revisi Admin</span>
            <h3 class="card-title" style="font-size: 14.5px; margin-top: 4px;">Revisi & Ajukan Kembali Rencana Distribusi</h3>
            <p style="font-size: 12px; color: var(--text-3); margin-top: 2px;">
                Perbarui data rencana sesuai catatan penolakan Pimpinan di atas, lalu ajukan kembali tanpa membuat rencana baru dari awal.
            </p>
        </div>

        @if ($errors->any())
            <div class="alert alert-error" style="margin-bottom: 14px;">
                <svg style="width:16px;height:16px;flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form id="formRevisiDetail" action="{{ route('penamas.distribusi.ajukan-kembali', $distribusi) }}" method="POST" style="margin: 0;">
            @csrf
            <input type="hidden" name="has_penerima_input" value="1">
            <input type="hidden" name="has_petugas_input" value="1">

            <div class="grid grid-3">
                <div class="form-group">
                    <label for="revisi_periode" class="form-label">Periode Distribusi <span style="color: #ef4444;">*</span></label>
                    <input type="text"
                           id="revisi_periode"
                           name="periode"
                           value="{{ old('periode', $distribusi->periode) }}"
                           class="form-input"
                           required>
                </div>

                <div class="form-group">
                    <label for="revisi_paket" class="form-label">Paket Bantuan <span style="color: #ef4444;">*</span></label>
                    <select id="revisi_paket" name="paket_bantuan_id" class="form-select" required>
                        @foreach($daftarPaket as $paket)
                            <option value="{{ $paket->id }}" {{ old('paket_bantuan_id', $distribusi->paket_bantuan_id) == $paket->id ? 'selected' : '' }}>
                                {{ $paket->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="revisi_jumlah" class="form-label">Kuota Penerima (KPM)</label>
                    <input type="number"
                           id="revisi_jumlah"
                           name="jumlah_penerima"
                           min="1"
                           value="{{ old('jumlah_penerima', $distribusi->jumlah_penerima) }}"
                           class="form-input">
                    <div style="font-size: 11px; color: var(--text-3); margin-top: 4px;">
                        Otomatis mengikuti jumlah KPM yang dicentang di bawah jika dipilih.
                    </div>
                </div>
            </div>

            <div class="grid grid-2" style="margin-bottom: 16px;">
                <!-- Checkbox Penerima Sasaran -->
                <div style="border: 1px solid var(--border); border-radius: 8px; padding: 12px;">
                    <div style="font-size: 12px; font-weight: 700; color: var(--text-1); margin-bottom: 8px;">
                        Sasaran KPM Aktif (Kec. {{ $distribusi->wilayah }})
                    </div>
                    @php
                        $selectedPenerima = old('penerima_ids', $distribusi->penerima->pluck('id')->all());
                    @endphp
                    @if($daftarPenerima->isNotEmpty())
                        <div style="max-height: 170px; overflow-y: auto; display: flex; flex-direction: column; gap: 6px;">
                            @foreach($daftarPenerima as $warga)
                            <label style="display: flex; align-items: center; gap: 8px; font-size: 12px; color: var(--text-2); cursor: pointer;">
                                <input type="checkbox"
                                       name="penerima_ids[]"
                                       value="{{ $warga->id }}"
                                       {{ in_array($warga->id, $selectedPenerima) ? 'checked' : '' }}
                                       onchange="hitungKuotaRevisi()">
                                <span><strong>{{ $warga->nama }}</strong> <span style="color: var(--text-3); font-family: monospace; font-size: 11px;">({{ $warga->nik }})</span></span>
                            </label>
                            @endforeach
                        </div>
                    @else
                        <p style="font-size: 11.5px; color: var(--text-3); margin: 0;">Belum ada data KPM aktif di kecamatan ini.</p>
                    @endif
                </div>

                <!-- Checkbox Petugas Lapangan -->
                <div style="border: 1px solid var(--border); border-radius: 8px; padding: 12px;">
                    <div style="font-size: 12px; font-weight: 700; color: var(--text-1); margin-bottom: 8px;">
                        Petugas Lapangan Ditugaskan
                    </div>
                    @php
                        $selectedPetugas = old('petugas_ids', $distribusi->petugas->pluck('id')->all());
                    @endphp
                    @if($daftarPetugas->isNotEmpty())
                        <div style="max-height: 170px; overflow-y: auto; display: flex; flex-direction: column; gap: 6px;">
                            @foreach($daftarPetugas as $ptg)
                            <label style="display: flex; align-items: center; gap: 8px; font-size: 12px; color: var(--text-2); cursor: pointer;">
                                <input type="checkbox"
                                       name="petugas_ids[]"
                                       value="{{ $ptg->id }}"
                                       {{ in_array($ptg->id, $selectedPetugas) ? 'checked' : '' }}>
                                <span><strong>{{ $ptg->name }}</strong> <span style="color: var(--text-3); font-size: 11px;">({{ $ptg->email }})</span></span>
                            </label>
                            @endforeach
                        </div>
                    @else
                        <p style="font-size: 11.5px; color: var(--text-3); margin: 0;">Belum ada akun petugas lapangan terdaftar.</p>
                    @endif
                </div>
            </div>

            <div class="form-group">
                <label for="revisi_catatan" class="form-label">Catatan Perbaikan (Admin)</label>
                <textarea id="revisi_catatan"
                          name="catatan"
                          rows="2"
                          class="form-textarea"
                          placeholder="Tambahkan catatan perbaikan rencana untuk Pimpinan...">{{ old('catatan', $distribusi->catatan) }}</textarea>
            </div>

            <div class="flex items-center gap-3" style="justify-content: flex-end;">
                <button type="button"
                        onclick="bukaModalKonfirmasi('revisi')"
                        class="btn btn-primary">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Simpan Revisi & Ajukan Kembali</span>
                </button>
            </div>
        </form>
    </div>

    <script>
    function hitungKuotaRevisi() {
        const checked = document.querySelectorAll('#formRevisiDetail input[name="penerima_ids[]"]:checked').length;
        if (checked > 0) {
            document.getElementById('revisi_jumlah').value = checked;
        }
    }
    </script>
    @endif

    <!-- Komposisi Paket & Riwayat Jejak Persetujuan (F-12) -->
    <div class="grid grid-2" style="align-items: start;">
        <div class="card p-6">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-bottom: 12px;">
                <div>
                    <h3 class="card-title">Komposisi Paket Bantuan</h3>
                    <div style="font-size: 12px; color: var(--text-3); margin-top: 2px;">{{ $distribusi->paketBantuan->nama ?? '-' }}</div>
                </div>
                <span class="stat-chip stat-chip-blue">{{ $distribusi->paketBantuan?->komponen?->count() ?? 0 }} Komponen</span>
            </div>
            @if($distribusi->paketBantuan && $distribusi->paketBantuan->komponen->isNotEmpty())
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Komoditas</th>
                                <th style="text-align: right;">Takaran / Paket</th>
                                <th style="text-align: right;">Total Kebutuhan ({{ number_format($distribusi->jumlah_penerima, 0, ',', '.') }} KPM)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($distribusi->paketBantuan->komponen as $komp)
                            <tr>
                                <td style="font-weight: 600;">{{ $komp->nama_barang }}</td>
                                <td style="text-align: right; color: var(--text-2);">{{ rtrim(rtrim(number_format($komp->jumlah, 2, ',', '.'), '0'), ',') }} {{ $komp->satuan }}</td>
                                <td style="text-align: right; font-family: monospace; font-weight: 700;">{{ rtrim(rtrim(number_format($komp->jumlah * $distribusi->jumlah_penerima, 2, ',', '.'), '0'), ',') }} {{ $komp->satuan }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p style="font-size: 12.5px; color: var(--text-3);">Belum ada rincian komponen paket.</p>
            @endif
        </div>

        <div class="card p-6">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-bottom: 14px;">
                <div>
                    <h3 class="card-title">Riwayat Jejak Persetujuan</h3>
                    <div style="font-size: 12px; color: var(--text-3); margin-top: 2px;">Kronologis pengajuan, penyetuju/peninjau, dan tanggal</div>
                </div>
                <span class="badge {{ $currentMeta['badge_class'] }}">{{ $currentMeta['label'] }}</span>
            </div>

            <div style="display: flex; flex-direction: column; gap: 12px;">
                @foreach($timeline as $idx => $step)
                    @php
                        $isPending = $step['state'] === 'pending';
                        $isCurrent = $step['state'] === 'current';
                        $isRejectedStep = $step['state'] === 'rejected';
                    @endphp
                    <div style="display: flex; gap: 12px; align-items: flex-start;">
                        <div style="display: flex; flex-direction: column; align-items: center; flex-shrink: 0; padding-top: 2px;">
                            <div style="width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; {{ $isPending ? 'background: var(--surface-2); color: var(--text-3); border: 1px solid var(--border);' : 'background: ' . $step['color'] . '; color: #ffffff;' }}">
                                @if($isRejectedStep)
                                    &times;
                                @elseif($step['state'] === 'done')
                                    &#10003;
                                @else
                                    {{ $idx + 1 }}
                                @endif
                            </div>
                            @if(!$loop->last)
                                <div style="width: 2px; height: 24px; margin-top: 4px; background: var(--border);"></div>
                            @endif
                        </div>

                        <div style="flex: 1; background: var(--surface-2); border: 1px solid {{ $isCurrent ? $step['color'] : 'var(--border)' }}; border-radius: 10px; padding: 10px 12px; {{ $isPending ? 'opacity: 0.68;' : '' }}">
                            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 6px;">
                                <div style="font-size: 12.5px; font-weight: 700; color: var(--text-1);">{{ $step['title'] }}</div>
                                <div style="font-size: 11px; font-weight: 600; color: var(--text-3);">{{ $step['timestamp'] }}</div>
                            </div>
                            <div style="font-size: 11.5px; color: var(--text-2); margin-top: 3px;">
                                <strong style="color: var(--text-1);">{{ $step['actor'] }}</strong>
                                @if($step['role'] !== '-')
                                    <span style="color: var(--text-3);">({{ $step['role'] }})</span>
                                @endif
                            </div>
                            <div style="font-size: 11.5px; color: var(--text-2); margin-top: 4px; line-height: 1.45;">
                                {{ $step['note'] }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Tim Petugas & Daftar Warga Penerima Sasaran -->
    <div class="grid grid-2" style="align-items: start;">
        <div class="card p-6">
            <h3 class="card-title" style="margin-bottom: 12px;">Daftar Warga Penerima Sasaran ({{ $distribusi->penerima->count() }} Terdaftar)</h3>
            @if($distribusi->penerima->isNotEmpty())
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>NIK</th>
                                <th>Nama Lengkap</th>
                                <th>Kelurahan / Kec.</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($distribusi->penerima as $warga)
                            <tr>
                                <td style="font-family: monospace;">{{ $warga->nik }}</td>
                                <td style="font-weight: 600;">{{ $warga->nama }}</td>
                                <td>{{ $warga->kelurahan }}, {{ $warga->kecamatan }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p style="font-size: 12.5px; color: var(--text-3);">Daftar KPM sasaran belum dipilih secara rinci pada rencana ini.</p>
            @endif
        </div>

        <div class="card p-6">
            <h3 class="card-title" style="margin-bottom: 12px;">Petugas Lapangan Ditugaskan ({{ $distribusi->petugas->count() }})</h3>
            @if($distribusi->petugas->isNotEmpty())
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    @foreach($distribusi->petugas as $ptg)
                    <div style="display: flex; align-items: center; gap: 10px; padding: 8px 10px; border: 1px solid var(--border); border-radius: 8px;">
                        <div class="user-ava">{{ strtoupper(substr($ptg->name, 0, 1)) }}</div>
                        <div>
                            <div style="font-size: 12.5px; font-weight: 600; color: var(--text-1);">{{ $ptg->name }}</div>
                            <div style="font-size: 11px; color: var(--text-3);">{{ $ptg->email }}</div>
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                <p style="font-size: 12.5px; color: var(--text-3);">Belum ada petugas lapangan yang ditugaskan.</p>
            @endif
        </div>
    </div>

    <!-- Galeri Foto Bukti Serah Terima (F-12) -->
    <div class="card p-6">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--border);">
            <div>
                <h3 class="card-title">Galeri Foto Bukti Serah Terima</h3>
                <div style="font-size: 12px; color: var(--text-3); margin-top: 2px;">Dokumentasi lapangan penyerahan bantuan (klik foto untuk ukuran jelas)</div>
            </div>
            <span class="stat-chip stat-chip-blue">{{ $galeriFoto->count() }} Foto Terlampir</span>
        </div>

        @if($galeriFoto->isNotEmpty())
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 14px;">
                @foreach($galeriFoto as $foto)
                    <div style="background: var(--surface-2); border: 1px solid var(--border); border-radius: 12px; overflow: hidden; display: flex; flex-direction: column;">
                        <button type="button"
                                onclick='bukaLightbox(@json($foto))'
                                title="Klik untuk memperbesar foto bukti"
                                style="border: none; padding: 0; background: var(--surface); cursor: zoom-in; position: relative; display: block; width: 100%; height: 185px; overflow: hidden;">
                            <img src="{{ $foto['url'] }}"
                                 alt="Foto Bukti Serah Terima {{ $distribusi->kode }}"
                                 style="width: 100%; height: 100%; object-fit: cover; display: block;">
                            <span style="position: absolute; right: 10px; bottom: 10px; background: rgba(24,24,27,0.8); color: #ffffff; font-size: 11px; font-weight: 600; padding: 4px 9px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px;">
                                Perbesar
                            </span>
                        </button>

                        <div style="padding: 12px 14px; display: flex; flex-direction: column; gap: 6px; flex: 1; justify-content: space-between;">
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 4px;">
                                    <span style="font-size: 11px; font-weight: 700; color: var(--tag-blue-fg); background: var(--tag-blue-bg); border: 1px solid var(--tag-blue-border); border-radius: 6px; padding: 2px 8px;">
                                        {{ number_format($foto['jumlah_disalurkan']) }} KPM / Paket
                                    </span>
                                    <span style="font-size: 11px; color: var(--text-3);">{{ $foto['tanggal_penyaluran'] }}</span>
                                </div>
                                <div style="font-size: 12px; color: var(--text-2); line-height: 1.45;">
                                    {{ $foto['keterangan'] }}
                                </div>
                            </div>

                            <div style="padding-top: 8px; margin-top: 4px; border-top: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; font-size: 11px; color: var(--text-3);">
                                <span>Petugas: <strong style="color: var(--text-1);">{{ $foto['petugas'] }}</strong></span>
                                <span>{{ $foto['waktu_catat'] }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="empty-state" style="padding: 28px 16px;">
                <h3>Belum Ada Foto Bukti Serah Terima</h3>
                <p>Galeri foto bukti serah terima akan tampil di sini setelah petugas menyelesaikan penyaluran dan mengunggah dokumentasi.</p>
            </div>
        @endif
    </div>
</div>

<!-- Modal Lightbox Foto Bukti Serah Terima -->
<div id="modalLightboxFoto" style="display:none; position:fixed; inset:0; z-index:9998; background:rgba(0,0,0,0.78); align-items:center; justify-content:center; padding:20px;">
    <div class="card" style="width:100%; max-width:860px; border-radius:14px; overflow:hidden; box-shadow:0 24px 60px rgba(0,0,0,0.45);">
        <div style="padding:14px 20px; display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--border);">
            <div>
                <div style="font-size:14px; font-weight:700; color:var(--text-1);">Dokumentasi Bukti Serah Terima ({{ $distribusi->kode }})</div>
                <div style="font-size:11.5px; color:var(--text-3); margin-top:2px;" id="lightboxSubtitle">-</div>
            </div>
            <div style="display:flex; gap:8px; align-items:center;">
                <a id="lightboxNewTab" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm" style="border-radius:8px;">
                    Buka Tab Baru
                </a>
                <button type="button" class="btn btn-primary btn-sm" style="border-radius:8px;" onclick="tutupLightbox()">
                    Tutup
                </button>
            </div>
        </div>

        <div style="background:#09090b; padding:16px; text-align:center;">
            <img id="lightboxImg" src="" alt="Preview Foto Bukti" style="max-width:100%; max-height:66vh; object-fit:contain; border-radius:8px; margin:0 auto;">
        </div>

        <div style="padding:14px 20px; background:var(--surface); display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; border-top:1px solid var(--border); font-size:12.5px;">
            <div style="flex:1; min-width:220px;">
                <div style="font-weight:700; color:var(--text-1); margin-bottom:2px;">Keterangan Penyerahan</div>
                <div style="color:var(--text-2);" id="lightboxKeterangan">-</div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:11.5px; color:var(--text-3);">Waktu Penyerahan</div>
                <div style="font-weight:700; color:var(--text-1);" id="lightboxWaktu">-</div>
                <div style="font-size:11.5px; color:var(--text-2);" id="lightboxPetugas">-</div>
            </div>
        </div>
    </div>
</div>

@if($distribusi->status === 'draft' && auth()->user()?->isAdmin())
    @include('pemantauan-distribusi.partials.delete-draft-modal')
@endif

<!-- Modal Konfirmasi Kustom (Seragam dengan Halaman Lain) -->
<div id="modalKonfirmasiDetail" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(0, 0, 0, 0.7); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 16px;">
    <div class="card" style="max-width: 430px; width: 100%; border-radius: 12px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5); overflow: hidden;">
        <div style="padding: 24px 24px 20px; text-align: center;">
            <div id="detailModalIconWrap" style="width: 48px; height: 48px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 14px;">
                <svg id="detailModalIconSvg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 24px; height: 24px;"></svg>
            </div>
            <h3 id="detailModalTitle" style="font-size: 15px; font-weight: 700; color: var(--text-1); margin: 0 0 8px;"></h3>
            <p id="detailModalDesc" style="font-size: 12.5px; color: var(--text-2); margin: 0; line-height: 1.5;"></p>
        </div>
        <div style="background: var(--surface-2); padding: 14px 20px; display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--border);">
            <button type="button" onclick="tutupModalKonfirmasi()" class="btn btn-secondary" style="padding: 7px 16px;">
                Batal
            </button>
            <button type="button" id="detailModalConfirmBtn" onclick="eksekusiAksiDetail()" class="btn" style="padding: 7px 16px; display: inline-flex; align-items: center; gap: 6px;"></button>
        </div>
    </div>
</div>

<script>
let aksiDetailAktif = null;

function bukaModalKonfirmasi(aksi) {
    const errorEl = document.getElementById('catatanErrorMsg');
    const catatanEl = document.getElementById('catatan_persetujuan');
    if (errorEl) errorEl.style.display = 'none';

    if (aksi === 'tolak' && catatanEl && catatanEl.value.trim().length < 5) {
        if (errorEl) errorEl.style.display = 'block';
        catatanEl.focus();
        return;
    }

    aksiDetailAktif = aksi;
    const iconWrap = document.getElementById('detailModalIconWrap');
    const iconSvg = document.getElementById('detailModalIconSvg');
    const title = document.getElementById('detailModalTitle');
    const desc = document.getElementById('detailModalDesc');
    const confirmBtn = document.getElementById('detailModalConfirmBtn');
    const kode = '{{ addslashes($distribusi->kode) }}';

    if (aksi === 'ajukan') {
        iconWrap.style.background = 'var(--tag-amber-bg)';
        iconWrap.style.color = 'var(--tag-amber-fg)';
        iconWrap.style.border = '1px solid var(--tag-amber-border)';
        iconSvg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>';
        title.innerText = 'Ajukan Persetujuan Rencana?';
        desc.innerHTML = 'Rencana distribusi <strong style="color: var(--text-1); font-family: monospace;">' + kode + '</strong> akan dikirim ke Pimpinan untuk diperiksa. Status berubah menjadi <strong>Diajukan</strong>.';
        confirmBtn.className = 'btn btn-primary';
        confirmBtn.innerText = 'Ya, Ajukan Sekarang';
    } else if (aksi === 'setujui') {
        iconWrap.style.background = 'var(--tag-green-bg)';
        iconWrap.style.color = 'var(--tag-green-fg)';
        iconWrap.style.border = '1px solid var(--tag-green-border)';
        iconSvg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>';
        title.innerText = 'Setujui Pengajuan Distribusi?';
        desc.innerHTML = 'Rencana distribusi <strong style="color: var(--text-1); font-family: monospace;">' + kode + '</strong> akan disetujui dan siap disalurkan oleh Petugas Lapangan.';
        confirmBtn.className = 'btn btn-primary';
        confirmBtn.innerText = 'Ya, Setujui';
    } else if (aksi === 'tolak') {
        iconWrap.style.background = 'var(--tag-red-bg)';
        iconWrap.style.color = 'var(--tag-red-fg)';
        iconWrap.style.border = '1px solid var(--tag-red-border)';
        iconSvg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>';
        title.innerText = 'Tolak Pengajuan Distribusi?';
        desc.innerHTML = 'Rencana distribusi <strong style="color: var(--text-1); font-family: monospace;">' + kode + '</strong> akan dikembalikan ke Admin dengan catatan penolakan Anda.';
        confirmBtn.className = 'btn btn-danger';
        confirmBtn.innerText = 'Ya, Tolak Pengajuan';
    } else if (aksi === 'revisi') {
        iconWrap.style.background = 'var(--tag-amber-bg)';
        iconWrap.style.color = 'var(--tag-amber-fg)';
        iconWrap.style.border = '1px solid var(--tag-amber-border)';
        iconSvg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>';
        title.innerText = 'Simpan Revisi & Ajukan Kembali?';
        desc.innerHTML = 'Perubahan pada rencana <strong style="color: var(--text-1); font-family: monospace;">' + kode + '</strong> akan disimpan dan dikirim kembali ke Pimpinan dengan status <strong>Diajukan</strong>.';
        confirmBtn.className = 'btn btn-primary';
        confirmBtn.innerText = 'Ya, Ajukan Kembali';
    }

    document.getElementById('modalKonfirmasiDetail').style.display = 'flex';
}

function tutupModalKonfirmasi() {
    document.getElementById('modalKonfirmasiDetail').style.display = 'none';
    aksiDetailAktif = null;
}

function eksekusiAksiDetail() {
    if (aksiDetailAktif === 'ajukan') {
        document.getElementById('formAjukanDetail')?.submit();
    } else if (aksiDetailAktif === 'setujui') {
        const form = document.getElementById('formReviewDetail');
        form.action = '{{ route('penamas.distribusi.setujui', $distribusi) }}';
        form.submit();
    } else if (aksiDetailAktif === 'tolak') {
        const form = document.getElementById('formReviewDetail');
        form.action = '{{ route('penamas.distribusi.tolak', $distribusi) }}';
        form.submit();
    } else if (aksiDetailAktif === 'revisi') {
        document.getElementById('formRevisiDetail')?.submit();
    }
}

function bukaLightbox(foto) {
    document.getElementById('lightboxImg').src = foto.url;
    document.getElementById('lightboxNewTab').href = foto.url;
    document.getElementById('lightboxSubtitle').textContent =
        'Tanggal Penyaluran: ' + foto.tanggal_penyaluran + ' • Tercatat: ' + foto.waktu_catat;
    document.getElementById('lightboxKeterangan').textContent = foto.keterangan;
    document.getElementById('lightboxWaktu').textContent = foto.tanggal_penyaluran + ' (' + foto.waktu_catat + ')';
    document.getElementById('lightboxPetugas').textContent =
        'Oleh: ' + foto.petugas + ' (' + Number(foto.jumlah_disalurkan).toLocaleString('id-ID') + ' paket)';

    document.getElementById('modalLightboxFoto').style.display = 'flex';
}

function tutupLightbox() {
    const lightbox = document.getElementById('modalLightboxFoto');
    if (lightbox) lightbox.style.display = 'none';
}

document.getElementById('modalLightboxFoto')?.addEventListener('click', function (e) {
    if (e.target === this) tutupLightbox();
});

document.getElementById('modalKonfirmasiDetail')?.addEventListener('click', function(e) {
    if (e.target === this) tutupModalKonfirmasi();
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        tutupModalKonfirmasi();
        tutupLightbox();
    }
});
</script>
@endsection
