<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SIAKAD') — SIAKAD Universitas Tazkia</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-tazkia.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,500;0,600;1,500&family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; color: #211d17; background: #f2ede4; -webkit-font-smoothing: antialiased; }
        a { color: #1e3a8a; text-decoration: none; }
        a:hover { color: #16296b; text-decoration: underline; }
        input, button, select { font-family: inherit; }
        input:focus-visible { outline: none; border-color: #1e3a8a !important; }
        ::placeholder { color: #a89f90; }
        @keyframes siakadFade { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }

        .field-label { display: block; font-size: 13px; font-weight: 600; color: #3a352c; margin-bottom: 7px; }
        .field-input { width: 100%; padding: 12px 14px; font-size: 14.5px; border: 1.5px solid #e0d8ca; border-radius: 11px; background: #fff; color: #211d17; }
        .field-input.is-invalid { border-color: #b42318; }
        .field-error { margin: 7px 0 0; font-size: 12.5px; color: #b42318; }
        .btn-primary { padding: 13px; font-size: 15px; font-weight: 700; color: #fff; background: #1e3a8a; border: none; border-radius: 11px; cursor: pointer; box-shadow: 0 6px 16px -6px rgba(30,58,138,.55); }
        .btn-primary:hover { background: #16296b; }
        .alert-error { display: flex; align-items: flex-start; gap: 10px; background: #fdecea; border: 1px solid #f3c4bf; color: #9c2318; padding: 12px 14px; border-radius: 12px; margin-bottom: 22px; font-size: 13.5px; line-height: 1.45; }
        .alert-error .alert-icon { flex: none; width: 18px; height: 18px; border-radius: 50%; background: #b42318; color: #fff; display: grid; place-items: center; font-weight: 700; font-size: 12px; margin-top: 1px; }
        .alert-success { display: flex; align-items: flex-start; gap: 10px; background: #ecf7ee; border: 1px solid #bfe3c6; color: #19713a; padding: 12px 14px; border-radius: 12px; margin-bottom: 22px; font-size: 13.5px; line-height: 1.45; }
        .alert-success .alert-icon { flex: none; width: 18px; height: 18px; border-radius: 50%; background: #1f8a48; color: #fff; display: grid; place-items: center; font-weight: 700; font-size: 12px; margin-top: 1px; }

        .side-link { display: flex; align-items: center; gap: 11px; padding: 10px 12px; border-radius: 10px; font-size: 13.5px; font-weight: 600; color: rgba(255,255,255,.82); text-decoration: none; }
        .side-link:hover { background: rgba(255,255,255,.10); color: #fff; text-decoration: none; }
        .side-link.active { background: rgba(224,123,31,.9); color: #fff; }
        .side-link .dot { flex: none; width: 7px; height: 7px; border-radius: 50%; background: rgba(255,255,255,.4); }
        .side-link.active .dot { background: #fff; }
        .logout-btn { width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px; padding: 11px; font-size: 13.5px; font-weight: 600; color: #fff; background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.16); border-radius: 10px; cursor: pointer; }
        .logout-btn:hover { background: rgba(224,123,31,.9); border-color: transparent; }
        .quick-link { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border: 1px solid #eee6d9; border-radius: 12px; background: #faf7f1; text-decoration: none; color: #2a251d; }
        .quick-link:hover { border-color: #1e3a8a; background: #fff; text-decoration: none; }
    </style>
    @stack('styles')
</head>
<body>
@yield('body')
</body>
</html>
