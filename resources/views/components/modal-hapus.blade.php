{{-- Modal konfirmasi hapus bersama — tombol pemicu memakai
     data-hapus="{url destroy}" data-nama="{label}" --}}
<div id="modal-hapus" class="modal-backdrop" style="align-items: center;">
    <div class="modal-card" style="max-width: 420px; padding: 28px; text-align: center;">
        <div style="width: 56px; height: 56px; margin: 0 auto 16px; border-radius: 14px; background: #FCE7E4; color: #C0392B; display: grid; place-items: center;">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
        </div>
        <h3 style="font-size: 19px; font-weight: 600; letter-spacing: -.02em; margin: 0 0 8px;">Hapus data ini?</h3>
        <p style="margin: 0 0 24px; font-size: 14px; color: #5B6B7E; line-height: 1.55;">Data <b data-nama></b> akan dihapus dan tidak muncul lagi di sistem.</p>
        <form method="post" action="#">
            @csrf
            @method('DELETE')
            <div style="display: flex; gap: 10px;">
                <button type="button" data-modal-close class="btn-secondary" style="flex: 1;">Batal</button>
                <button type="submit" class="btn-danger" style="flex: 1;">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>
