<!-- ─── BAGIAN 1: LAPORAN REKAPITULASI DATA PENERIMA PER KECAMATAN ─── -->
<div style="display: flex; flex-direction: column; gap: 16px;">
    <div class="grid grid-4">
        <div class="stat-card">
            <div class="stat-label">
                <span>Total Penerima (KPM)</span>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
            <div class="stat-val">{{ number_format($totalPenerima, 0, ',', '.') }}</div>
            <div class="stat-footer">
                <span class="stat-chip stat-chip-blue">Keseluruhan</span>
                <span>Data KPM Terdaftar</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-label">
                <span>Penerima Aktif</span>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--tag-green-fg);"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="stat-val" style="color: var(--tag-green-fg);">{{ number_format($totalAktif, 0, ',', '.') }}</div>
            <div class="stat-footer">
                <span class="stat-chip stat-chip-green">
                    {{ $totalPenerima > 0 ? number_format(($totalAktif / $totalPenerima) * 100, 1, ',', '.') : '0,0' }}%
                </span>
                <span>Layak Menerima</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-label">
                <span>Penerima Nonaktif</span>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--tag-red-fg);"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="stat-val" style="color: var(--tag-red-fg);">{{ number_format($totalNonaktif, 0, ',', '.') }}</div>
            <div class="stat-footer">
                <span class="stat-chip stat-chip-rose">
                    {{ $totalPenerima > 0 ? number_format(($totalNonaktif / $totalPenerima) * 100, 1, ',', '.') : '0,0' }}%
                </span>
                <span>Tidak Aktif</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-label">
                <span>Wilayah Kecamatan</span>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
            <div class="stat-val">{{ number_format($totalKecamatan, 0, ',', '.') }}</div>
            <div class="stat-footer">
                <span class="stat-chip stat-chip-amber">Kab. Banyumas</span>
                <span>Cakupan Sebaran</span>
            </div>
        </div>
    </div>

    <div class="card no-print">
        <div class="card-body">
            <form action="{{ route('penamas.laporan.index') }}" method="GET" class="filter-bar">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <div class="filter-field">
                    <label for="filter-kecamatan" class="form-label" style="margin-bottom: 2px;">Filter Kecamatan</label>
                    <select id="filter-kecamatan" name="kecamatan" class="form-select">
                        <option value="">Semua Kecamatan</option>
                        @foreach($daftarKecamatan as $kec)
                            <option value="{{ $kec }}" {{ $selectedKecamatan === $kec ? 'selected' : '' }}>
                                Kec. {{ $kec }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-field">
                    <label for="filter-status" class="form-label" style="margin-bottom: 2px;">Status Penerima</label>
                    <select id="filter-status" name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="aktif" {{ $selectedStatus === 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="nonaktif" {{ $selectedStatus === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>

                <div class="filter-field filter-field-grow">
                    <label for="filter-search" class="form-label" style="margin-bottom: 2px;">Cari NIK / Nama / Kelurahan</label>
                    <input id="filter-search" type="text" name="search" value="{{ $search }}" class="form-input" placeholder="Ketik NIK, nama penerima, atau kelurahan...">
                </div>

                <div style="display: flex; gap: 6px;">
                    <button type="submit" class="btn btn-primary">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                        Terapkan Filter
                    </button>
                    @if($selectedKecamatan !== '' || $selectedStatus !== '' || $search !== '')
                        <a href="{{ route('penamas.laporan.index', ['tab' => $activeTab]) }}" class="btn btn-secondary">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Rekapitulasi Jumlah Penerima per Kecamatan</div>
                <div class="card-sub">Ringkasan perbandingan jumlah KPM aktif dan nonaktif di setiap kecamatan</div>
            </div>
            <span class="stat-chip stat-chip-blue">{{ $rekapPerKecamatan->count() }} Kecamatan</span>
        </div>

        @if($rekapPerKecamatan->isEmpty())
            <div class="empty-state">
                <div class="empty-state-icon">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:22px;height:22px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <h3>Belum Ada Data Rekapitulasi Penerima</h3>
                <p>Data penerima manfaat (KPM) belum tersedia atau tidak sesuai filter yang dipilih.</p>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 48px; text-align: center;">No</th>
                            <th>Kecamatan</th>
                            <th style="text-align: center;">Total Penerima</th>
                            <th style="text-align: center;">Penerima Aktif</th>
                            <th style="text-align: center;">Penerima Nonaktif</th>
                            <th style="min-width: 180px;">Rasio Aktif</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $sumTotal = 0;
                            $sumAktif = 0;
                            $sumNonaktif = 0;
                        @endphp
                        @foreach($rekapPerKecamatan as $index => $rekap)
                            @php
                                $totalKec = (int) $rekap->total;
                                $aktifKec = (int) $rekap->total_aktif;
                                $nonaktifKec = (int) $rekap->total_nonaktif;
                                $persenAktif = $totalKec > 0 ? round(($aktifKec / $totalKec) * 100, 1) : 0;

                                $sumTotal += $totalKec;
                                $sumAktif += $aktifKec;
                                $sumNonaktif += $nonaktifKec;
                            @endphp
                            <tr>
                                <td style="text-align: center; color: var(--text-3); font-weight: 600;">{{ $index + 1 }}</td>
                                <td><strong>Kec. {{ $rekap->kecamatan }}</strong></td>
                                <td style="text-align: center; font-weight: 700;">{{ number_format($totalKec, 0, ',', '.') }}</td>
                                <td style="text-align: center;">
                                    <span class="badge badge-aktif">{{ number_format($aktifKec, 0, ',', '.') }} Aktif</span>
                                </td>
                                <td style="text-align: center;">
                                    <span class="badge badge-nonaktif">{{ number_format($nonaktifKec, 0, ',', '.') }} Nonaktif</span>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <div class="progress-track">
                                            <div class="progress-fill" style="width: {{ $persenAktif }}%;"></div>
                                        </div>
                                        <span style="font-size: 11.5px; font-weight: 600; color: var(--text-2); min-width: 42px; text-align: right;">
                                            {{ number_format($persenAktif, 1, ',', '.') }}%
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="background: var(--surface-2); font-weight: 700;">
                            <td colspan="2" style="padding: 10px 14px; border-top: 1px solid var(--border);">Total Keseluruhan</td>
                            <td style="text-align: center; padding: 10px 14px; border-top: 1px solid var(--border);">{{ number_format($sumTotal, 0, ',', '.') }}</td>
                            <td style="text-align: center; padding: 10px 14px; border-top: 1px solid var(--border); color: var(--tag-green-fg);">{{ number_format($sumAktif, 0, ',', '.') }}</td>
                            <td style="text-align: center; padding: 10px 14px; border-top: 1px solid var(--border); color: var(--tag-red-fg);">{{ number_format($sumNonaktif, 0, ',', '.') }}</td>
                            <td style="padding: 10px 14px; border-top: 1px solid var(--border); font-size: 11.5px; color: var(--text-2);">
                                {{ $sumTotal > 0 ? number_format(($sumAktif / $sumTotal) * 100, 1, ',', '.') : '0,0' }}% Aktif
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>

    <div style="display: flex; flex-direction: column; gap: 14px;">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
            <div>
                <h2 style="font-size: 15px; font-weight: 700; color: var(--text-1);">Data Lengkap Penerima per Kecamatan</h2>
                <p style="font-size: 12px; color: var(--text-3);">Rincian seluruh penerima manfaat (KPM) yang dikelompokkan berdasarkan kecamatan sasaran</p>
            </div>
            <span class="stat-chip stat-chip-blue">{{ number_format($penerimaList->count(), 0, ',', '.') }} KPM Ditampilkan</span>
        </div>

        @forelse($penerimaPerKecamatan as $kecamatan => $daftarWarga)
            @php
                $kelompokAktif = $daftarWarga->where('status', 'aktif')->count();
                $kelompokNonaktif = $daftarWarga->where('status', 'nonaktif')->count();
            @endphp
            <div class="kecamatan-group-card">
                <div class="kecamatan-group-header">
                    <div class="kecamatan-group-title">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 16px; height: 16px; color: var(--text-2);"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Kecamatan {{ $kecamatan }}</span>
                    </div>
                    <div class="kecamatan-group-stats">
                        <span class="stat-chip stat-chip-blue">Total: {{ $daftarWarga->count() }}</span>
                        <span class="stat-chip stat-chip-green">{{ $kelompokAktif }} Aktif</span>
                        <span class="stat-chip stat-chip-rose">{{ $kelompokNonaktif }} Nonaktif</span>
                    </div>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 48px; text-align: center;">No</th>
                                <th style="width: 165px;">NIK</th>
                                <th style="min-width: 170px;">Nama Penerima</th>
                                <th style="min-width: 240px;">Alamat & Kelurahan</th>
                                <th style="width: 130px;">No. HP</th>
                                <th style="width: 115px; text-align: center;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($daftarWarga as $idx => $warga)
                                <tr>
                                    <td style="text-align: center; color: var(--text-3); font-weight: 600;">{{ $idx + 1 }}</td>
                                    <td style="font-family: monospace; font-weight: 600;">{{ $warga->nik }}</td>
                                    <td>
                                        <div style="font-weight: 600; color: var(--text-1);">{{ $warga->nama }}</div>
                                    </td>
                                    <td>
                                        <div style="color: var(--text-1);">{{ $warga->alamat }}</div>
                                        <div style="font-size: 11px; color: var(--text-3);">Kel. {{ $warga->kelurahan }}, Kab. {{ $warga->kabupaten }}</div>
                                    </td>
                                    <td style="font-size: 12px; color: var(--text-2);">{{ $warga->no_hp ?: '-' }}</td>
                                    <td style="text-align: center;">
                                        @if($warga->status === 'aktif')
                                            <span class="badge badge-aktif">Aktif</span>
                                        @else
                                            <span class="badge badge-nonaktif">Nonaktif</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="card">
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:22px;height:22px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </div>
                    <h3>Tidak Ada Data Penerima</h3>
                    <p>Tidak ditemukan data penerima bantuan yang sesuai dengan filter saat ini.</p>
                </div>
            </div>
        @endforelse
    </div>
</div>
