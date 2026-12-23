@extends('layouts.app')

@section('page-title', 'Detail Rencana & Penyaluran')
@section('page-subtitle', 'Informasi terpadu paket bantuan, penerima alokasi, tim petugas, jejak persetujuan, dan galeri bukti serah terima')

@section('page-actions')
    <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
        <span style="display:inline-flex; align-items:center; gap:6px; {{ $currentMeta['chip_style'] }} border-radius:9999px; padding:6px 14px; font-size:12px; font-weight:700;">
            <span style="width:7px; height:7px; border-radius:50%; background:{{ $currentMeta['dot_color'] }};"></span>
            <span>Status: {{ $currentMeta['label'] }}</span>
        </span>
        @if($distribusi->status === 'draft' && auth()->user()?->isAdmin())
            <button type="button"
                    onclick="konfirmasiHapusDraft('{{ route('penamas.pemantauan-distribusi.destroy', $distribusi->id) }}', '{{ addslashes($distribusi->kode) }}', '{{ addslashes($distribusi->wilayah) }}')"
                    class="btn btn-danger"
                    style="border-radius:8px;">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                <span>Hapus Draf</span>
            </button>
        @endif
        <a href="{{ route('penamas.pemantauan-distribusi.index') }}" class="btn btn-secondary" style="border-radius:8px;">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            <span>Kembali ke Status Distribusi</span>
        </a>
    </div>
@endsection

@section('content')
<div style="display:flex; flex-direction:column; gap:20px;">

    <!-- ── RINGKASAN HEADER DISTRIBUSI ── -->
    <div class="card" style="padding:20px 24px; border-radius:12px;">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:16px; padding-bottom:16px; border-bottom:1px solid var(--border);">
            <div>
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <span style="font-family:monospace; font-size:13px; font-weight:700; padding:3px 10px; border-radius:6px; background:var(--surface-2); border:1px solid var(--border); color:var(--text-1);">
                        {{ $distribusi->kode }}
                    </span>
                    <span style="font-size:12px; color:var(--text-3);">Periode: <strong style="color:var(--text-1);">{{ $distribusi->periode }}</strong></span>
                </div>
                <h2 style="font-size:18px; font-weight:800; color:var(--text-1); margin-top:8px;">
                    Distribusi Wilayah Kec. {{ $distribusi->wilayah }}
                </h2>
                <p style="font-size:12.5px; color:var(--text-2); margin-top:4px;">
                    {{ $distribusi->catatan ?: 'Tidak ada catatan tambahan rencana distribusi.' }}
                </p>
            </div>

            <div style="display:flex; gap:12px; flex-wrap:wrap;">
                <div style="background:var(--surface-2); border:1px solid var(--border); border-radius:10px; padding:10px 16px; min-width:130px;">
                    <div style="font-size:11px; color:var(--text-3);">Target Kuota KPM</div>
                    <div style="font-size:20px; font-weight:800; color:var(--text-1); margin-top:2px;">{{ number_format($distribusi->jumlah_penerima) }}</div>
                    <div style="font-size:11px; color:var(--text-3);">Teralokasi: {{ $distribusi->penerima->count() }} KPM</div>
                </div>
                <div style="background:var(--surface-2); border:1px solid var(--border); border-radius:10px; padding:10px 16px; min-width:130px;">
                    <div style="font-size:11px; color:var(--text-3);">Petugas Lapangan</div>
                    <div style="font-size:20px; font-weight:800; color:var(--text-1); margin-top:2px;">{{ $distribusi->petugas->count() }}</div>
                    <div style="font-size:11px; color:var(--text-3);">Personel ditugaskan</div>
                </div>
                <div style="background:var(--surface-2); border:1px solid var(--border); border-radius:10px; padding:10px 16px; min-width:130px;">
                    <div style="font-size:11px; color:var(--text-3);">Bukti Serah Terima</div>
                    <div style="font-size:20px; font-weight:800; color:var(--text-1); margin-top:2px;">{{ $galeriFoto->count() }}</div>
                    <div style="font-size:11px; color:var(--text-3);">Foto dokumentasi</div>
                </div>
            </div>
        </div>

        @if($distribusi->catatan_persetujuan)
            <div style="margin-top:14px; padding:10px 14px; border-radius:8px; {{ $distribusi->status === 'ditolak' ? 'background:var(--tag-red-bg); color:var(--tag-red-fg); border:1px solid var(--tag-red-border);' : 'background:var(--tag-green-bg); color:var(--tag-green-fg); border:1px solid var(--tag-green-border);' }} font-size:12.5px;">
                <strong>Catatan Persetujuan Pimpinan:</strong> {{ $distribusi->catatan_persetujuan }}
            </div>
        @endif
    </div>

    <!-- ── GRID PBI-035: INFO PAKET + JEJAK PERSETUJUAN ── -->
    <div class="grid grid-2" style="align-items:start;">

        <!-- KARTU 1: INFORMASI PAKET BANTUAN & KOMPONEN (PBI-035 AC 1) -->
        <div class="card" style="padding:20px 22px; border-radius:12px;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px; margin-bottom:14px; padding-bottom:12px; border-bottom:1px solid var(--border);">
                <div>
                    <div class="card-title">Informasi Paket Bantuan</div>
                    <div class="card-sub">Standar komoditas &amp; estimasi kebutuhan per alokasi</div>
                </div>
                <span class="stat-chip stat-chip-blue">{{ $distribusi->paketBantuan?->komponen?->count() ?? 0 }} Komponen</span>
            </div>

            @if($distribusi->paketBantuan)
                <div style="background:var(--surface-2); border:1px solid var(--border); border-radius:10px; padding:12px 14px; margin-bottom:14px;">
                    <div style="font-size:14px; font-weight:700; color:var(--text-1);">{{ $distribusi->paketBantuan->nama }}</div>
                    <div style="font-size:12px; color:var(--text-2); margin-top:3px;">
                        {{ $distribusi->paketBantuan->deskripsi ?: 'Paket bantuan pangan terstandar PENAMAS.' }}
                    </div>
                </div>

                @if($distribusi->paketBantuan->komponen->isNotEmpty())
                    <div class="table-wrap" style="border-radius:8px;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Komoditas Barang</th>
                                    <th style="text-align:right;">Takaran / Paket</th>
                                    <th style="text-align:right;">Total Kebutuhan ({{ $distribusi->jumlah_penerima }} KPM)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($distribusi->paketBantuan->komponen as $komp)
                                    <tr>
                                        <td style="font-weight:600; color:var(--text-1);">{{ $komp->nama_barang }}</td>
                                        <td style="text-align:right; color:var(--text-2);">
                                            {{ number_format($komp->jumlah) }} {{ $komp->satuan }}
                                        </td>
                                        <td style="text-align:right; font-family:monospace; font-weight:700; color:var(--text-1);">
                                            {{ number_format($komp->jumlah * $distribusi->jumlah_penerima) }} {{ $komp->satuan }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="empty-state" style="padding:20px;">
                        <h3>Belum Ada Rincian Komponen</h3>
                        <p>Paket bantuan ini belum memiliki daftar barang komoditas.</p>
                    </div>
                @endif
            @else
                <div class="empty-state" style="padding:20px;">
                    <h3>Paket Bantuan Tidak Ditemukan</h3>
                    <p>Data paket bantuan belum tertaut ke rencana distribusi ini.</p>
                </div>
            @endif
        </div>

        <!-- KARTU 2: RIWAYAT JEJAK PERSETUJUAN LENGKAP (PBI-035 AC 2) -->
        <div class="card" style="padding:20px 22px; border-radius:12px;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px; margin-bottom:16px; padding-bottom:12px; border-bottom:1px solid var(--border);">
                <div>
                    <div class="card-title">Riwayat Jejak Persetujuan</div>
                    <div class="card-sub">Log kronologis pengajuan, peninjau/penyetuju, dan tanggal</div>
                </div>
                <span class="badge {{ $currentMeta['badge_class'] }}">{{ $currentMeta['label'] }}</span>
            </div>

            <div style="display:flex; flex-direction:column; gap:14px;">
                @foreach($timeline as $idx => $step)
                    @php
                        $isPending = $step['state'] === 'pending';
                        $isCurrent = $step['state'] === 'current';
                        $isRejected = $step['state'] === 'rejected';
                    @endphp
                    <div style="display:flex; gap:12px; align-items:flex-start;">
                        <!-- Bullet & Garis -->
                        <div style="display:flex; flex-direction:column; align-items:center; flex-shrink:0; padding-top:2px;">
                            <div style="width:24px; height:24px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:11px; font-weight:700; {{ $isPending ? 'background:var(--surface-2); color:var(--text-3); border:1px solid var(--border);' : 'background:' . $step['color'] . '; color:#ffffff;' }}">
                                @if($isRejected)
                                    &times;
                                @elseif($step['state'] === 'done')
                                    &#10003;
                                @else
                                    {{ $idx + 1 }}
                                @endif
                            </div>
                            @if(!$loop->last)
                                <div style="width:2px; height:28px; margin-top:4px; background:var(--border);"></div>
                            @endif
                        </div>

                        <!-- Konten Tahapan -->
                        <div style="flex:1; background:var(--surface-2); border:1px solid {{ $isCurrent ? $step['color'] : 'var(--border)' }}; border-radius:10px; padding:10px 14px; {{ $isPending ? 'opacity:0.68;' : '' }}">
                            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px;">
                                <div style="font-size:12.5px; font-weight:700; color:var(--text-1);">{{ $step['title'] }}</div>
                                <div style="font-size:11px; font-weight:600; color:var(--text-3);">{{ $step['timestamp'] }}</div>
                            </div>
                            <div style="font-size:11.5px; color:var(--text-2); margin-top:4px;">
                                <strong style="color:var(--text-1);">{{ $step['actor'] }}</strong>
                                @if($step['role'] !== '-')
                                    <span style="color:var(--text-3);">({{ $step['role'] }})</span>
                                @endif
                            </div>
                            <div style="font-size:11.5px; color:var(--text-2); margin-top:4px; line-height:1.45;">
                                {{ $step['note'] }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

    </div>

    <!-- ── GRID PBI-035: DAFTAR WARGA ALOKASI & TIM PETUGAS LAPANGAN ── -->
    <div class="grid grid-2" style="align-items:start;">

        <!-- KARTU 3: DAFTAR WARGA ALOKASI (KPM) -->
        <div class="card" style="padding:0; border-radius:12px; overflow:hidden;">
            <div style="padding:16px 20px; display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--border);">
                <div>
                    <div class="card-title">Daftar Warga Alokasi (KPM)</div>
                    <div class="card-sub">Penerima manfaat yang dialokasikan pada distribusi ini</div>
                </div>
                <span class="stat-chip stat-chip-green">{{ $distribusi->penerima->count() }} Warga</span>
            </div>

            <div class="table-wrap" style="border:none; border-radius:0;">
                <table>
                    <thead>
                        <tr>
                            <th style="width:42px; text-align:center;">No</th>
                            <th>NIK</th>
                            <th>Nama Warga</th>
                            <th>Kelurahan / Kec.</th>
                            <th style="text-align:center;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($distribusi->penerima as $index => $warga)
                            <tr>
                                <td style="text-align:center; color:var(--text-3);">{{ $index + 1 }}</td>
                                <td style="font-family:monospace; font-weight:600; font-size:12px;">{{ $warga->nik }}</td>
                                <td>
                                    <div style="font-weight:700; color:var(--text-1); font-size:12.5px;">{{ $warga->nama }}</div>
                                    @if($warga->no_hp)
                                        <div style="font-size:11px; color:var(--text-3);">{{ $warga->no_hp }}</div>
                                    @endif
                                </td>
                                <td style="font-size:12px; color:var(--text-2);">
                                    {{ $warga->kelurahan }}, {{ $warga->kecamatan }}
                                </td>
                                <td style="text-align:center;">
                                    <span class="badge {{ $warga->status === 'aktif' ? 'badge-aktif' : 'badge-nonaktif' }}">
                                        {{ ucfirst($warga->status ?? 'aktif') }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align:center; padding:32px 16px;">
                                    <div class="empty-state" style="padding:10px;">
                                        <h3>Daftar Warga Belum Ditautkan</h3>
                                        <p>Target alokasi rencana ini adalah <strong>{{ number_format($distribusi->jumlah_penerima) }} KPM</strong> di Kec. {{ $distribusi->wilayah }}.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- KARTU 4: TIM PETUGAS LAPANGAN -->
        <div class="card" style="padding:20px 22px; border-radius:12px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; padding-bottom:12px; border-bottom:1px solid var(--border);">
                <div>
                    <div class="card-title">Tim Petugas Lapangan</div>
                    <div class="card-sub">Personel yang ditugaskan menyalurkan bantuan di lokasi</div>
                </div>
                <span class="stat-chip stat-chip-amber">{{ $distribusi->petugas->count() }} Petugas</span>
            </div>

            @if($distribusi->petugas->isNotEmpty())
                <div style="display:flex; flex-direction:column; gap:10px;">
                    @foreach($distribusi->petugas as $petugas)
                        <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; padding:10px 12px; border-radius:10px; background:var(--surface-2); border:1px solid var(--border);">
                            <div style="display:flex; align-items:center; gap:10px;">
                                <div class="user-ava" style="width:32px; height:32px; font-size:12px;">
                                    {{ strtoupper(substr($petugas->name, 0, 1)) }}
                                </div>
                                <div>
                                    <div style="font-weight:700; color:var(--text-1); font-size:13px;">{{ $petugas->name }}</div>
                                    <div style="font-size:11.5px; color:var(--text-3);">{{ $petugas->email }}</div>
                                </div>
                            </div>
                            <span class="role-tag role-petugas">{{ ucfirst($petugas->role ?? 'Petugas') }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="empty-state" style="padding:24px 12px;">
                    <h3>Belum Ada Petugas Ditugaskan</h3>
                    <p>Penugasan tim petugas lapangan akan muncul di sini setelah ditentukan pada rencana distribusi.</p>
                </div>
            @endif
        </div>

    </div>

    <!-- ── PBI-036: GALERI FOTO BUKTI SERAH TERIMA ── -->
    <div class="card" style="padding:20px 22px; border-radius:12px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px; padding-bottom:12px; border-bottom:1px solid var(--border);">
            <div>
                <div class="card-title">Galeri Foto Bukti Serah Terima</div>
                <div class="card-sub">Pratinjau dokumentasi lapangan untuk pertanggungjawaban &amp; akuntabilitas penyaluran (klik foto untuk ukuran jelas)</div>
            </div>
            <span class="stat-chip stat-chip-blue">{{ $galeriFoto->count() }} Foto Terlampir</span>
        </div>

        @if($galeriFoto->isNotEmpty())
            <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(260px, 1fr)); gap:16px;">
                @foreach($galeriFoto as $foto)
                    <div style="background:var(--surface-2); border:1px solid var(--border); border-radius:12px; overflow:hidden; display:flex; flex-direction:column;">
                        <button type="button"
                                onclick='bukaLightbox(@json($foto))'
                                title="Klik untuk memperbesar foto bukti"
                                style="border:none; padding:0; background:var(--surface); cursor:zoom-in; position:relative; display:block; width:100%; height:190px; overflow:hidden;">
                            <img src="{{ $foto['url'] }}"
                                 alt="Foto Bukti Serah Terima {{ $distribusi->kode }}"
                                 style="width:100%; height:100%; object-fit:cover; display:block;">
                            <span style="position:absolute; right:10px; bottom:10px; background:rgba(24,24,27,0.8); color:#ffffff; font-size:11px; font-weight:600; padding:4px 9px; border-radius:6px; display:inline-flex; align-items:center; gap:4px;">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:12px; height:12px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m3-3H7"/></svg>
                                Perbesar
                            </span>
                        </button>

                        <div style="padding:12px 14px; display:flex; flex-direction:column; gap:6px; flex:1; justify-content:space-between;">
                            <div>
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:4px;">
                                    <span style="font-size:11px; font-weight:700; color:var(--tag-blue-fg); background:var(--tag-blue-bg); border:1px solid var(--tag-blue-border); border-radius:6px; padding:2px 8px;">
                                        {{ number_format($foto['jumlah_disalurkan']) }} Paket Diserahkan
                                    </span>
                                    <span style="font-size:11px; color:var(--text-3);">{{ $foto['tanggal_penyaluran'] }}</span>
                                </div>
                                <div style="font-size:12px; color:var(--text-2); line-height:1.45;">
                                    {{ $foto['keterangan'] }}
                                </div>
                            </div>

                            <div style="padding-top:8px; margin-top:4px; border-top:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; font-size:11px; color:var(--text-3);">
                                <span>Petugas: <strong style="color:var(--text-1);">{{ $foto['petugas'] }}</strong></span>
                                <span>{{ $foto['waktu_catat'] }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="empty-state" style="padding:36px 16px;">
                <div class="empty-state-icon">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:24px; height:24px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
                <h3>Belum Ada Foto Bukti Serah Terima</h3>
                <p>
                    @if($distribusi->status === 'disalurkan')
                        Penyaluran berstatus Disalurkan, namun petugas lapangan belum melampirkan berkas foto dokumentasi.
                    @else
                        Galeri foto bukti serah terima akan tampil di sini setelah petugas menyelesaikan penyaluran di lapangan.
                    @endif
                </p>
            </div>
        @endif
    </div>

</div>

<!-- ── MODAL LIGHTBOX FOTO BUKTI SERAH TERIMA (UKURAN JELAS + WAKTU PENYERAHAN) ── -->
<div id="modalLightboxFoto" style="display:none; position:fixed; inset:0; z-index:120; background:rgba(0,0,0,0.78); align-items:center; justify-content:center; padding:20px;">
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
@endsection

@push('scripts')
<script>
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
        document.getElementById('modalLightboxFoto').style.display = 'none';
    }

    document.getElementById('modalLightboxFoto').addEventListener('click', function (e) {
        if (e.target === this) tutupLightbox();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            tutupLightbox();
        }
    });
</script>
@endpush
