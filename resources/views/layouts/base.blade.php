<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SIAKAD') — SIAKAD Universitas Tazkia</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-tazkia.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@1&family=JetBrains+Mono:wght@400;500;600&family=Lexend+Deca:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body { font-family: 'Lexend Deca', system-ui, sans-serif; color: #0E1F33; background: #FAFAF7; font-size: 14px; line-height: 1.5; -webkit-font-smoothing: antialiased; }
        a { color: #1A4F8A; text-decoration: none; }
        a:hover { color: #133D6D; }
        button, input, select, textarea { font-family: inherit; }
        input:focus-visible, textarea:focus-visible, select:focus-visible { outline: none; }
        ::placeholder { color: #8594A6; }
        .mono { font-family: 'JetBrains Mono', monospace; }
        .serif { font-family: 'Instrument Serif', Georgia, serif; font-style: italic; font-weight: 400; }
        @keyframes v4pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.5;transform:scale(1.3)} }
        @keyframes v4fade { from{opacity:0;transform:translateY(10px)} to{opacity:1;transform:none} }
        @keyframes v4float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-9px)} }

        /* form */
        .fld { width: 100%; background: #F2EFE7; border-radius: 8px; padding: 11px 13px; font-size: 14px; color: #0E1F33; border: 1px solid transparent; }
        .fld:focus { background: #fff !important; border-color: #1A4F8A !important; }
        .fld.is-invalid { border-color: #C0392B; }
        textarea.fld { resize: vertical; min-height: 76px; }
        .lbl { display: block; font-size: 12px; font-weight: 600; color: #0E1F33; margin-bottom: 7px; }
        .err { margin: 7px 0 0; font-size: 12px; color: #C0392B; }
        .wajib { color: #C0392B; }

        /* buttons */
        .btn-primary, .btn-secondary, .btn-danger, .btn-ubah, .btn-hapus, .btn-keluar {
            transition: background-color .15s ease, border-color .15s ease, color .15s ease, transform .08s ease, box-shadow .15s ease;
        }
        .btn-primary:active, .btn-secondary:active, .btn-danger:active, .btn-ubah:active, .btn-hapus:active, .btn-keluar:active {
            transform: scale(.97);
        }
        .btn-primary { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 11px 18px; border-radius: 8px; font-weight: 600; font-size: 13.5px; border: none; cursor: pointer; background: #1A4F8A; color: #fff; }
        .btn-primary:hover { background: #133D6D; }
        .btn-secondary { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 11px 18px; border-radius: 8px; font-weight: 600; font-size: 13.5px; background: #fff; color: #0E1F33; border: 1px solid #E4E2DB; cursor: pointer; }
        .btn-secondary:hover { border-color: #0E1F33; }
        .btn-danger { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 11px 18px; border-radius: 8px; font-weight: 600; font-size: 13.5px; color: #fff; background: #C0392B; border: none; cursor: pointer; }
        .btn-danger:hover { background: #a32e22; }
        .btn-ubah { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 600; color: #1A4F8A; background: #EAF0F7; border: none; padding: 6px 11px; border-radius: 6px; cursor: pointer; }
        .btn-ubah:hover { background: #dbe6f4; }
        .btn-hapus { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 600; color: #C0392B; background: transparent; border: none; padding: 6px 11px; border-radius: 6px; cursor: pointer; }
        .btn-hapus:hover { background: #FCE7E4; }

        /* kartu akun sidebar */
        .akun-kartu { background: #fff; border: 1px solid #EEECE4; border-radius: 14px; padding: 10px; box-shadow: 0 1px 2px rgba(14,31,51,.05); }
        .akun-avatar { width: 36px; height: 36px; border-radius: 50%; background: linear-gradient(135deg, #1A4F8A, #2F6BB3); color: #fff; display: grid; place-items: center; font-size: 13px; font-weight: 700; flex: none; box-shadow: 0 2px 6px rgba(26,79,138,.3); }
        .btn-keluar { width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px; padding: 9px; font-size: 12.5px; font-weight: 600; color: #5B6B7E; background: #FAFAF7; border: 1px solid transparent; border-radius: 9px; cursor: pointer; }
        .btn-keluar:hover { background: #FCE7E4; color: #C0392B; border-color: #F3C9C3; }

        /* pill / badge */
        .pill { display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 999px; font-size: 10.5px; font-weight: 600; letter-spacing: .04em; }
        .pill-ok { background: #E6F3EC; color: #2B8759; }
        .pill-warn { background: #FEF1E6; color: #DD650F; }
        .pill-info { background: #EAF0F7; color: #1A4F8A; }
        .pill-muted { background: #F2F2EE; color: #5B6B7E; }
        .pill-danger { background: #FCE7E4; color: #C0392B; }

        /* card + table */
        .card { background: #fff; border: 1px solid #E4E2DB; border-radius: 12px; }
        .kicker { font-size: 12px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: #F47920; }
        .tbl { width: 100%; border-collapse: collapse; font-size: 13px; }
        .tbl th { text-align: left; font-size: 11px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: #5B6B7E; padding: 12px 20px; background: #FCFBF7; border-bottom: 1px solid #EEECE4; }
        .tbl td { padding: 14px 20px; border-bottom: 1px solid #EEECE4; vertical-align: middle; }
        .tbl tr:last-child td { border-bottom: none; }
        .th-kanan, .td-kanan { text-align: right !important; }

        /* flash */
        .flash { display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-radius: 10px; font-size: 13.5px; margin-bottom: 20px; }
        .flash-sukses { background: #F1FAF4; border: 1px solid #CDE9D6; color: #1F6E48; }
        .flash-gagal { background: #FCE7E4; border: 1px solid #F0CFC9; color: #A5271A; }
        .flash .ikon { flex: none; width: 22px; height: 22px; border-radius: 50%; display: grid; place-items: center; font-weight: 700; font-size: 12px; color: #fff; }
        .flash-sukses .ikon { background: #2B8759; }
        .flash-gagal .ikon { background: #C0392B; }

        /* sidebar nav */
        .nav-item { display: flex; align-items: center; gap: 11px; padding: 9px 10px; border-radius: 7px; font-size: 13.5px; font-weight: 500; text-decoration: none; margin-bottom: 1px; color: #0E1F33; }
        .nav-item:hover { background: #F2EFE7; color: #0E1F33; }
        .nav-item.active { background: #EAF0F7; color: #1A4F8A; box-shadow: inset 3px 0 0 #F47920; }
        .nav-label { font-size: 10px; font-weight: 600; letter-spacing: .12em; text-transform: uppercase; color: #8594A6; padding: 14px 10px 8px; }

        /* modal */
        .modal-backdrop { position: fixed; inset: 0; z-index: 60; display: none; align-items: flex-start; justify-content: center; padding: 40px 20px; background: rgba(14,31,51,.5); overflow-y: auto; }
        .modal-backdrop.terbuka { display: flex; }
        .modal-card { width: 100%; max-width: 600px; background: #fff; border-radius: 14px; box-shadow: 0 40px 90px -30px rgba(11,42,77,.6); animation: v4fade .25s ease; }
        .modal-grid { padding: 20px 24px; display: grid; grid-template-columns: 1fr 1fr; gap: 16px 18px; }
        .col-penuh { grid-column: 1 / -1; }

        #notif-dropdown.terbuka { display: block !important; }
    </style>
    @stack('styles')
</head>
<body>
@yield('body')

<script>
// ===== Modal generik =====
function bukaModal(sel) { const m = document.querySelector(sel); if (m) m.classList.add('terbuka'); }
function tutupModal(el) { el.closest('.modal-backdrop')?.classList.remove('terbuka'); }

document.addEventListener('click', function (e) {
    const buka = e.target.closest('[data-modal-open]');
    if (buka) { e.preventDefault(); bukaModal(buka.dataset.modalOpen); return; }

    const tutup = e.target.closest('[data-modal-close]');
    if (tutup) { e.preventDefault(); tutupModal(tutup); return; }

    if (e.target.classList.contains('modal-backdrop')) e.target.classList.remove('terbuka');

    // Tombol "Ubah": buka modal form & isi field dari atribut data-f-*
    const formBtn = e.target.closest('[data-form]');
    if (formBtn) {
        e.preventDefault();
        const modal = document.querySelector(formBtn.dataset.form);
        if (!modal) return;
        const form = modal.querySelector('form');
        form.action = formBtn.dataset.action || form.dataset.storeAction;
        const methodInput = form.querySelector('input[name="_method"]');
        if (methodInput) methodInput.value = formBtn.dataset.method || 'POST';
        const aksiInput = form.querySelector('input[name="_action"]');
        if (aksiInput) aksiInput.value = form.action;
        const judul = modal.querySelector('[data-judul]');
        if (judul && formBtn.dataset.judul) judul.textContent = formBtn.dataset.judul;
        form.querySelectorAll('input[name], select[name], textarea[name]').forEach(function (input) {
            if (input.type === 'hidden') return; // _token, _method, _action, pendamping checkbox
            const kunci = 'f' + input.name.charAt(0).toUpperCase() + input.name.slice(1).replace(/_([a-z])/g, (m, c) => c.toUpperCase());
            const nilai = formBtn.dataset[kunci];
            if (input.type === 'checkbox') { input.checked = nilai === undefined ? input.defaultChecked : nilai === '1'; }
            else if (nilai !== undefined) { input.value = nilai; }
            else if (formBtn.dataset.method) { /* edit tanpa nilai: kosongkan */ input.value = ''; }
            else { input.value = input.defaultValue; }
        });
        modal.classList.add('terbuka');
        return;
    }

    // Tombol "Hapus": isi modal konfirmasi
    const hapusBtn = e.target.closest('[data-hapus]');
    if (hapusBtn) {
        e.preventDefault();
        const modal = document.querySelector('#modal-hapus');
        if (!modal) return;
        modal.querySelector('form').action = hapusBtn.dataset.hapus;
        modal.querySelector('[data-nama]').textContent = hapusBtn.dataset.nama || 'data ini';
        modal.classList.add('terbuka');
    }

    // Klik di luar dropdown notifikasi menutupnya
    const dropdown = document.getElementById('notif-dropdown');
    if (dropdown && dropdown.classList.contains('terbuka') && ! e.target.closest('#notif-dropdown') && ! e.target.closest('#notif-bell')) {
        dropdown.classList.remove('terbuka');
    }
});

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') document.querySelectorAll('.modal-backdrop.terbuka').forEach(m => m.classList.remove('terbuka'));
});
</script>
@stack('scripts')
</body>
</html>
