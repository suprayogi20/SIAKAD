<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SIAKAD') — SIAKAD Universitas Tazkia</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-tazkia.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&family=Onest:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body { font-family: 'Onest', system-ui, sans-serif; color: #131722; background: #eef1f7; -webkit-font-smoothing: antialiased; }
        a { color: #1e3a8a; text-decoration: none; }
        a:hover { color: #16296b; }
        input, button, select { font-family: inherit; }
        input:focus-visible { outline: none; }
        ::placeholder { color: #9aa2b4; }
        .num { font-family: 'Space Grotesk', sans-serif; font-feature-settings: 'tnum'; }
        @keyframes v3Fade { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }
        @keyframes v3Float { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-9px); } }

        .field-label { display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 7px; }
        .fld { width: 100%; padding: 13px 15px; font-size: 14.5px; border: 1.5px solid #dde1ea; border-radius: 13px; background: #fff; color: #131722; transition: box-shadow .15s, border-color .15s; }
        .fld:focus { border-color: #1e3a8a !important; box-shadow: 0 0 0 4px rgba(30,58,138,.12) !important; }
        .fld.is-invalid { border-color: #e3413a; }
        .field-error { margin: 7px 0 0; font-size: 12.5px; color: #dc2626; }
        .btn-primary { padding: 14px; font-size: 15px; font-weight: 700; color: #fff; background: #1e3a8a; border: none; border-radius: 13px; cursor: pointer; box-shadow: 0 10px 22px -10px rgba(30,58,138,.7); transition: transform .12s, background .15s; }
        .btn-primary:hover { background: #16296b; transform: translateY(-1px); }
        .alert-error { display: flex; align-items: center; gap: 11px; background: #fef2f2; border: 1px solid #fbd5d5; color: #b42318; padding: 12px 14px; border-radius: 13px; margin-bottom: 22px; font-size: 13.5px; line-height: 1.45; }
        .alert-error .alert-icon { flex: none; width: 20px; height: 20px; border-radius: 50%; background: #b42318; color: #fff; display: grid; place-items: center; font-weight: 700; font-size: 12px; }
        .alert-success { display: flex; align-items: center; gap: 11px; background: #f0fdf4; border: 1px solid #bbf7d0; color: #15803d; padding: 12px 14px; border-radius: 13px; margin-bottom: 22px; font-size: 13.5px; line-height: 1.45; }
        .alert-success .alert-icon { flex: none; width: 20px; height: 20px; border-radius: 50%; background: #16a34a; color: #fff; display: grid; place-items: center; font-weight: 700; font-size: 12px; }

        .card { background: #fff; border-radius: 20px; padding: 22px 24px; box-shadow: 0 1px 2px rgba(19,23,34,.04), 0 8px 24px -16px rgba(19,23,34,.18); }
        .card-title { font-family: 'Space Grotesk', sans-serif; font-weight: 600; font-size: 17px; margin: 0; }

        .side-link { display: flex; align-items: center; gap: 11px; padding: 10px 12px; border-radius: 11px; font-size: 13.5px; font-weight: 600; color: rgba(255,255,255,.78); text-decoration: none; margin-bottom: 2px; transition: background .15s, color .15s; }
        .side-link:hover { background: rgba(255,255,255,.08); color: #fff; }
        .side-link.active { background: rgba(224,123,31,.92); color: #fff; }
        .side-link .icon { flex: none; width: 26px; height: 26px; border-radius: 8px; background: rgba(255,255,255,.12); display: grid; place-items: center; font-size: 11.5px; font-weight: 700; }
        .side-link.active .icon { background: rgba(255,255,255,.22); }
        .logout-btn { width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px; padding: 12px; font-size: 13.5px; font-weight: 600; color: #fff; background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.16); border-radius: 12px; cursor: pointer; transition: background .15s; }
        .logout-btn:hover { background: #e07b1f; border-color: transparent; }
    </style>
    @stack('styles')
</head>
<body>
@yield('body')
</body>
</html>
