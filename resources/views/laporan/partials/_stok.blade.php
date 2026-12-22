<!-- ─── BAGIAN 2: LAPORAN POSISI STOK BARANG GUDANG ─── -->
<div style="display: flex; flex-direction: column; gap: 16px;">
    <div class="grid grid-4">
        <div class="stat-card">
            <div class="stat-label">
                <span>Total Komoditas</span>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            </div>
            <div class="stat-val">{{ number_format($totalJenisBarang, 0, ',', '.') }}</div>
            <div class="stat-footer">
                <span class="stat-chip stat-chip-blue">{{ number_format($jumlahStokAman, 0, ',', '.') }} Aman</span>
                <span>Jenis Barang Gudang</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-label">
                <span>Total Saldo Stok</span>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--tag-green-fg);"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </div>
            <div class="stat-val" style="color: var(--tag-green-fg);">{{ number_format($totalSaldoStok, 0, ',', '.') }}</div>
            <div class="stat-footer">
                <span class="stat-chip stat-chip-green">+{{ number_format($totalMutasiMasuk, 0, ',', '.') }} Masuk</span>
                <span>-{{ number_format($totalMutasiKeluar, 0, ',', '.') }} Keluar</span>
            </div>
        </div>

        <div class="stat-card" style="{{ $jumlahStokMenipis > 0 ? 'border-color: var(--tag-amber-border);' : '' }}">
            <div class="stat-label">
                <span>Stok Menipis (&le; 10)</span>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--tag-amber-fg);"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <div class="stat-val" style="color: var(--tag-amber-fg);">{{ number_format($jumlahStokMenipis, 0, ',', '.') }}</div>
            <div class="stat-footer">
                <span class="stat-chip stat-chip-amber">Perlu Pengadaan</span>
                <span>Komoditas Terbatas</span>
            </div>
        </div>

        <div class="stat-card" style="{{ $jumlahStokHabis > 0 ? 'border-color: var(--tag-red-border);' : '' }}">
            <div class="stat-label">
                <span>Stok Habis (0)</span>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--tag-red-fg);"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
            </div>
            <div class="stat-val" style="color: var(--tag-red-fg);">{{ number_format($jumlahStokHabis, 0, ',', '.') }}</div>
            <div class="stat-footer">
                <span class="stat-chip stat-chip-rose">Prioritas Restok</span>
                <span>Persediaan Kosong</span>
            </div>
        </div>
    </div>

    <div class="card no-print">
        <div class="card-body">
            <form action="{{ route('penamas.laporan.index') }}" method="GET" class="filter-bar">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <div class="filter-field">
                    <label for="filter-stok-kondisi" class="form-label" style="margin-bottom: 2px;">Kondisi Persediaan</label>
                    <select id="filter-stok-kondisi" name="stok_kondisi" class="form-select">
                        <option value="">Semua Kondisi</option>
                        <option value="aman" {{ $stokKondisi === 'aman' ? 'selected' : '' }}>Tersedia / Aman (&gt; 10)</option>
                        <option value="menipis" {{ $stokKondisi === 'menipis' ? 'selected' : '' }}>Menipis (1 - 10)</option>
                        <option value="habis" {{ $stokKondisi === 'habis' ? 'selected' : '' }}>Stok Habis (0)</option>
                    </select>
                </div>

                <div class="filter-field filter-field-grow">
                    <label for="filter-stok-search" class="form-label" style="margin-bottom: 2px;">Cari Nama Komoditas / Satuan</label>
                    <input id="filter-stok-search" type="text" name="stok_search" value="{{ $stokSearch }}" class="form-input" placeholder="Contoh: Beras, Minyak Goreng, kg...">
                </div>

                <div style="display: flex; gap: 6px;">
                    <button type="submit" class="btn btn-primary">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                        Saring Stok
                    </button>
                    @if($stokSearch !== '' || $stokKondisi !== '')
                        <a href="{{ route('penamas.laporan.index', ['tab' => $activeTab]) }}" class="btn btn-secondary">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header" style="flex-wrap: wrap; gap: 8px;">
            <div>
                <div class="card-title">Laporan Posisi Saldo Stok Barang Gudang</div>
                <div class="card-sub">Rekapitulasi ketersediaan komoditas pangan terkini sebagai acuan evaluasi dan perencanaan pengadaan</div>
            </div>
            <div style="display: flex; gap: 6px; align-items: center;">
                <span class="stat-chip stat-chip-blue">{{ $stokList->count() }} Item Ditampilkan</span>
                <button type="button" onclick="window.print()" class="btn btn-secondary btn-xs no-print">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Cetak Posisi Stok
                </button>
            </div>
        </div>

        @if($stokList->isEmpty())
            <div class="empty-state">
                <div class="empty-state-icon">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:22px;height:22px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
                <h3>Belum Ada Data Stok Gudang</h3>
                <p>Data komoditas pangan di gudang belum tercatat atau tidak sesuai filter kondisi yang dipilih.</p>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 48px; text-align: center;">No</th>
                            <th style="min-width: 190px;">Nama Komoditas Barang</th>
                            <th style="width: 100px;">Satuan</th>
                            <th style="text-align: center;">Mutasi Masuk</th>
                            <th style="text-align: center;">Mutasi Keluar</th>
                            <th style="text-align: center;">Sisa Stok Terkini</th>
                            <th style="width: 165px; text-align: center;">Status Persediaan</th>
                            <th style="width: 145px;">Pembaruan Terakhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $sumMasuk = 0;
                            $sumKeluar = 0;
                            $sumSaldo = 0;
                        @endphp
                        @foreach($stokList as $index => $stok)
                            @php
                                $masuk = (int) ($stok->total_masuk ?? 0);
                                $keluar = (int) ($stok->total_keluar ?? 0);
                                $saldo = (int) $stok->jumlah;

                                $sumMasuk += $masuk;
                                $sumKeluar += $keluar;
                                $sumSaldo += $saldo;
                            @endphp
                            <tr>
                                <td style="text-align: center; color: var(--text-3); font-weight: 600;">{{ $index + 1 }}</td>
                                <td><strong>{{ $stok->nama_barang }}</strong></td>
                                <td style="color: var(--text-2); text-transform: lowercase;">{{ $stok->satuan }}</td>
                                <td style="text-align: center; color: var(--tag-green-fg); font-weight: 600;">
                                    +{{ number_format($masuk, 0, ',', '.') }}
                                </td>
                                <td style="text-align: center; color: var(--tag-red-fg); font-weight: 600;">
                                    -{{ number_format($keluar, 0, ',', '.') }}
                                </td>
                                <td style="text-align: center; font-weight: 700; font-size: 13.5px;">
                                    {{ number_format($saldo, 0, ',', '.') }}
                                </td>
                                <td style="text-align: center;">
                                    @if($saldo <= 0)
                                        <span class="badge badge-nonaktif">Stok Habis</span>
                                    @elseif($saldo <= 10)
                                        <span class="badge badge-diajukan">Menipis</span>
                                    @else
                                        <span class="badge badge-aktif">Tersedia</span>
                                    @endif
                                </td>
                                <td style="font-size: 11.5px; color: var(--text-2);">
                                    {{ $stok->updated_at ? $stok->updated_at->translatedFormat('d M Y, H:i') : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="background: var(--surface-2); font-weight: 700;">
                            <td colspan="3" style="padding: 10px 14px; border-top: 1px solid var(--border);">Total Akumulasi Tabel</td>
                            <td style="text-align: center; padding: 10px 14px; border-top: 1px solid var(--border); color: var(--tag-green-fg);">
                                +{{ number_format($sumMasuk, 0, ',', '.') }}
                            </td>
                            <td style="text-align: center; padding: 10px 14px; border-top: 1px solid var(--border); color: var(--tag-red-fg);">
                                -{{ number_format($sumKeluar, 0, ',', '.') }}
                            </td>
                            <td style="text-align: center; padding: 10px 14px; border-top: 1px solid var(--border);">
                                {{ number_format($sumSaldo, 0, ',', '.') }}
                            </td>
                            <td colspan="2" style="padding: 10px 14px; border-top: 1px solid var(--border); font-size: 11.5px; color: var(--text-2);">
                                {{ $jumlahStokMenipis + $jumlahStokHabis }} komoditas butuh evaluasi pengadaan
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
</div>
