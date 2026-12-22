<!-- Modal Konfirmasi Hapus Draf Rencana Distribusi -->
<div id="modalHapusDraft" style="display:none; position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.65); backdrop-filter:blur(4px); align-items:center; justify-content:center; padding:16px;">
    <div class="card" style="max-width:420px; width:100%; border-radius:12px; box-shadow:0 20px 25px -5px rgba(0,0,0,0.45); overflow:hidden;">
        <div style="padding:24px 24px 20px; text-align:center;">
            <div style="width:48px; height:48px; border-radius:50%; background:var(--tag-red-bg); color:var(--tag-red-fg); border:1px solid var(--tag-red-border); display:inline-flex; align-items:center; justify-content:center; margin-bottom:14px;">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:24px; height:24px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </div>
            <h3 style="font-size:15px; font-weight:700; color:var(--text-1); margin:0 0 8px;">Hapus Draf Distribusi</h3>
            <p style="font-size:12.5px; color:var(--text-2); margin:0; line-height:1.5;">
                Apakah Anda yakin ingin menghapus draf <strong id="modalDraftKode" style="color:var(--text-1); font-family:monospace;"></strong> untuk wilayah <strong id="modalDraftWilayah" style="color:var(--text-1);"></strong>? Tindakan ini tidak dapat dibatalkan.
            </p>
        </div>
        <div style="background:var(--surface-2); padding:14px 20px; display:flex; justify-content:flex-end; gap:10px; border-top:1px solid var(--border);">
            <button type="button" onclick="tutupModalHapusDraft()" class="btn btn-secondary" style="border-radius:8px; padding:7px 16px;">
                Batal
            </button>
            <form id="formHapusDraft" method="POST" style="margin:0;">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger" style="border-radius:8px; padding:7px 16px; display:inline-flex; align-items:center; gap:6px;">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:14px; height:14px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    <span>Ya, Hapus Draf</span>
                </button>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function konfirmasiHapusDraft(url, kode, wilayah) {
        document.getElementById('formHapusDraft').action = url;
        document.getElementById('modalDraftKode').textContent = kode;
        document.getElementById('modalDraftWilayah').textContent = 'Kec. ' + wilayah;
        document.getElementById('modalHapusDraft').style.display = 'flex';
    }

    function tutupModalHapusDraft() {
        const modal = document.getElementById('modalHapusDraft');
        if (modal) modal.style.display = 'none';
    }

    document.getElementById('modalHapusDraft')?.addEventListener('click', function (e) {
        if (e.target === this) tutupModalHapusDraft();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') tutupModalHapusDraft();
    });
</script>
@endpush
