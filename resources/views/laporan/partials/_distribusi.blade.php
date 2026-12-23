<!-- ─── BAGIAN 3: LAPORAN DISTRIBUSI & PENYALURAN BANTUAN FILTER TANGGAL ─── -->
<div style="display: flex; flex-direction: column; gap: 16px;">
    <div class="grid grid-4">
        <div class="stat-card">
            <div class="stat-label">
                <span>Rencana Distribusi</span>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </div>
            <div class="stat-val">{{ number_format($totalRencanaDistribusi, 0, ',', '.') }}</div>
            <div class="stat-footer">
                <span class="stat-chip stat-chip-blue">{{ number_format($totalDistribusiSelesai, 0, ',', '.') }} Selesai</span>
                <span>Jadwal pada Periode</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-label">
                <span>Total Target KPM</span>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
            <div class="stat-val">{{ number_format($totalTargetPenerimaDistribusi, 0, ',', '.') }}</div>
            <div class="stat-footer">
                <span class="stat-chip stat-chip-amber">Alokasi</span>
                <span>Kuota Rencana</span>
            </div>
        </div>

        <div class="stat-card" style="border-color: var(--tag-green-border);">
            <div class="stat-label">
                <span style="color: var(--tag-green-fg); font-weight: 700;">Total Bantuan Disalurkan</span>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--tag-green-fg);"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="stat-val" style="color: var(--tag-green-fg);">{{ number_format($totalBantuanDisalurkan, 0, ',', '.') }}</div>
            <div class="stat-footer">
                <span class="stat-chip stat-chip-green">Realisasi</span>
                <span>Paket Tersalurkan</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-label">
                <span>Tingkat Capaian</span>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
            </div>
            @php
                $persenCapaian = $totalTargetPenerimaDistribusi > 0
                    ? min(100, round(($totalBantuanDisalurkan / $totalTargetPenerimaDistribusi) * 100, 1))
                    : 0;
            @endphp
            <div class="stat-val">{{ number_format($persenCapaian, 1, ',', '.') }}%</div>
            <div class="stat-footer">
                <span class="stat-chip stat-chip-blue">{{ $penyaluranList->count() }} Berita Acara</span>
                <span>Serah Terima Tercatat</span>
            </div>
        </div>
    </div>

    <div class="card no-print">
        <div class="card-body">
            <form action="{{ route('penamas.laporan.index') }}" method="GET" class="filter-bar">
                <input type="hidden" name="tab" value="{{ $activeTab }}">

                <div class="filter-field">
                    <label for="filter-tanggal-awal" class="form-label" style="margin-bottom: 2px;">Tanggal Awal</label>
                    <input id="filter-tanggal-awal" type="date" name="tanggal_awal" value="{{ $tanggalAwal }}" class="form-input">
                </div>

                <div class="filter-field">
                    <label for="filter-tanggal-akhir" class="form-label" style="margin-bottom: 2px;">Tanggal Akhir</label>
                    <input id="filter-tanggal-akhir" type="date" name="tanggal_akhir" value="{{ $tanggalAkhir }}" class="form-input">
                </div>

                <div class="filter-field">
                    <label for="filter-wilayah" class="form-label" style="margin-bottom: 2px;">Wilayah Kecamatan</label>
                    <select id="filter-wilayah" name="wilayah" class="form-select">
                        <option value="">Semua Wilayah</option>
                        @foreach($daftarWilayahDistribusi as $wilayah)
                            <option value="{{ $wilayah }}" {{ $distribusiWilayah === $wilayah ? 'selected' : '' }}>
                                Kec. {{ $wilayah }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-field">
                    <label for="filter-distribusi-status" class="form-label" style="margin-bottom: 2px;">Status Distribusi</label>
                    <select id="filter-distribusi-status" name="distribusi_status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="disalurkan" {{ $distribusiStatus === 'disalurkan' ? 'selected' : '' }}>Disalurkan</option>
                        <option value="disetujui" {{ $distribusiStatus === 'disetujui' ? 'selected' : '' }}>Disetujui</option>
                        <option value="diajukan" {{ $distribusiStatus === 'diajukan' ? 'selected' : '' }}>Diajukan</option>
                        <option value="ditolak" {{ $distribusiStatus === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                        <option value="draft" {{ $distribusiStatus === 'draft' ? 'selected' : '' }}>Draft</option>
                    </select>
                </div>

                <div style="display: flex; gap: 6px;">
                    <button type="submit" class="btn btn-primary">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                        Saring Periode
                    </button>
                    @if($tanggalAwal !== '' || $tanggalAkhir !== '' || $distribusiWilayah !== '' || $distribusiStatus !== '')
                        <a href="{{ route('penamas.laporan.index', ['tab' => $activeTab]) }}" class="btn btn-secondary">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header" style="flex-wrap: wrap; gap: 8px;">
            <div>
                <div class="card-title">Laporan Distribusi &amp; Realisasi Penyaluran</div>
                <div class="card-sub">
                    @if($tanggalAwal !== '' || $tanggalAkhir !== '')
                        Periode: {{ $tanggalAwal !== '' ? \Carbon\Carbon::parse($tanggalAwal)->translatedFormat('d M Y') : 'Awal' }}
                        &ndash;
                        {{ $tanggalAkhir !== '' ? \Carbon\Carbon::parse($tanggalAkhir)->translatedFormat('d M Y') : 'Sekarang' }}
                    @else
                        Seluruh periode jadwal distribusi dan penyaluran bantuan pangan
                    @endif
                </div>
            </div>
            <span class="stat-chip stat-chip-green">
                Total Berhasil Disalurkan: {{ number_format($totalBantuanDisalurkan, 0, ',', '.') }} Bantuan
            </span>
        </div>

        @if($distribusiList->isEmpty())
            <div class="empty-state">
                <div class="empty-state-icon">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:22px;height:22px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
                <h3>Tidak Ada Data Distribusi pada Periode Ini</h3>
                <p>Belum ada jadwal distribusi maupun penyaluran bantuan yang sesuai dengan rentang tanggal atau filter yang dipilih.</p>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 48px; text-align: center;">No</th>
                            <th>Kode & Periode</th>
                            <th>Wilayah Sasaran</th>
                            <th>Paket Bantuan</th>
                            <th style="text-align: center;">Target KPM</th>
                            <th style="text-align: center;">Berhasil Disalurkan</th>
                            <th style="text-align: center;">Status</th>
                            <th>Tanggal Referensi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($distribusiList as $index => $distribusi)
                            <tr>
                                <td style="text-align: center; color: var(--text-3); font-weight: 600;">{{ $index + 1 }}</td>
                                <td>
                                    <div style="font-family: monospace; font-weight: 700;">{{ $distribusi->kode }}</div>
                                    <div style="font-size: 11px; color: var(--text-3);">{{ $distribusi->periode }}</div>
                                </td>
                                <td><strong>Kec. {{ $distribusi->wilayah }}</strong></td>
                                <td>{{ $distribusi->paketBantuan->nama ?? '-' }}</td>
                                <td style="text-align: center; font-weight: 600;">
                                    {{ number_format($distribusi->jumlah_penerima, 0, ',', '.') }}
                                </td>
                                <td style="text-align: center; font-weight: 700; color: var(--tag-green-fg);">
                                    {{ number_format($distribusi->total_disalurkan_periode, 0, ',', '.') }}
                                </td>
                                <td style="text-align: center;">
                                    @if($distribusi->status === 'disalurkan')
                                        <span class="badge badge-disalurkan">Disalurkan</span>
                                    @elseif($distribusi->status === 'disetujui')
                                        <span class="badge badge-disetujui">Disetujui</span>
                                    @elseif($distribusi->status === 'diajukan')
                                        <span class="badge badge-diajukan">Diajukan</span>
                                    @elseif($distribusi->status === 'ditolak')
                                        <span class="badge badge-ditolak">Ditolak</span>
                                    @else
                                        <span class="badge badge-draft">Draft</span>
                                    @endif
                                </td>
                                <td style="font-size: 11.5px; color: var(--text-2);">
                                    {{ $distribusi->tanggal_referensi_laporan ? \Carbon\Carbon::parse($distribusi->tanggal_referensi_laporan)->translatedFormat('d M Y') : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="background: var(--surface-2); font-weight: 700;">
                            <td colspan="4" style="padding: 10px 14px; border-top: 1px solid var(--border);">Total Keseluruhan pada Periode Terpilih</td>
                            <td style="text-align: center; padding: 10px 14px; border-top: 1px solid var(--border);">
                                {{ number_format($totalTargetPenerimaDistribusi, 0, ',', '.') }}
                            </td>
                            <td style="text-align: center; padding: 10px 14px; border-top: 1px solid var(--border); color: var(--tag-green-fg);">
                                {{ number_format($totalBantuanDisalurkan, 0, ',', '.') }} Disalurkan
                            </td>
                            <td colspan="2" style="padding: 10px 14px; border-top: 1px solid var(--border); font-size: 11.5px; color: var(--text-2);">
                                Capaian {{ number_format($persenCapaian, 1, ',', '.') }}%
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>

    @if($penyaluranList->isNotEmpty())
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Rincian Log Realisasi Penyaluran Lapangan</div>
                    <div class="card-sub">Catatan serah terima fisik berdasarkan tanggal penyaluran petugas</div>
                </div>
                <span class="stat-chip stat-chip-blue">{{ $penyaluranList->count() }} Pencatatan</span>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 48px; text-align: center;">No</th>
                            <th>Tanggal Penyaluran</th>
                            <th>Kode Distribusi</th>
                            <th>Wilayah & Paket</th>
                            <th style="text-align: center;">Jumlah Disalurkan</th>
                            <th>Petugas Pencatat</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($penyaluranList as $index => $log)
                            <tr>
                                <td style="text-align: center; color: var(--text-3); font-weight: 600;">{{ $index + 1 }}</td>
                                <td style="font-weight: 600;">
                                    {{ $log->tanggal_penyaluran ? $log->tanggal_penyaluran->translatedFormat('d M Y') : '-' }}
                                </td>
                                <td style="font-family: monospace; font-weight: 700;">{{ $log->distribusi->kode ?? '-' }}</td>
                                <td>
                                    <div><strong>Kec. {{ $log->distribusi->wilayah ?? '-' }}</strong></div>
                                    <div style="font-size: 11px; color: var(--text-3);">{{ $log->distribusi->paketBantuan->nama ?? '-' }}</div>
                                </td>
                                <td style="text-align: center; font-weight: 700; color: var(--tag-green-fg);">
                                    {{ number_format($log->jumlah_disalurkan, 0, ',', '.') }}
                                </td>
                                <td style="font-size: 12px; color: var(--text-2);">{{ $log->user->name ?? '-' }}</td>
                                <td style="font-size: 12px; color: var(--text-2);">{{ $log->keterangan ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
