@extends('layouts.base')

@section('title', 'Masuk')

@section('body')
<div style="min-height: 100vh; display: grid; grid-template-columns: 1.02fr .98fr; animation: v4fade .5s ease;">
    {{-- form side --}}
    <div style="display: flex; align-items: center; justify-content: center; padding: 44px;">
        <div style="width: 100%; max-width: 396px;">
            <span style="display: inline-flex; align-items: center; gap: 11px; margin-bottom: 44px;">
                <span style="width: 38px; height: 38px; border-radius: 8px; background: #1A4F8A; color: #fff; display: grid; place-items: center; font-weight: 800; font-size: 15px; position: relative; overflow: hidden;">T<span style="position: absolute; inset: 0; background: linear-gradient(135deg, transparent 45%, rgba(244,121,32,.55) 46%, rgba(244,121,32,.55) 54%, transparent 55%);"></span></span>
                <span style="line-height: 1.1;"><span style="display: block; font-weight: 700; font-size: 15px; letter-spacing: -.01em;">SIAKAD</span><span style="display: block; font-size: 12px; color: #5B6B7E;">Universitas Tazkia</span></span>
            </span>
            <div style="display: inline-flex; align-items: center; gap: 9px; font-size: 12px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: #F47920; margin-bottom: 14px;">
                <span style="width: 6px; height: 6px; border-radius: 50%; background: #F47920; animation: v4pulse 2s ease-out infinite;"></span> Portal Sivitas Akademika
            </div>
            <h1 style="font-size: 33px; font-weight: 700; letter-spacing: -.03em; line-height: 1.1; margin: 0 0 10px;">Selamat datang di <span class="serif" style="color: #1A4F8A;">ruang akademik</span> Anda.</h1>
            <p style="margin: 0 0 30px; color: #5B6B7E; font-size: 15px; line-height: 1.55;">Masuk menggunakan NIM, NIDN, atau email kampus untuk mengakses seluruh layanan akademik.</p>

            @if ($errors->any())
                <div style="display: flex; align-items: flex-start; gap: 11px; background: #FCE7E4; border: 1px solid #F3C9C3; color: #A5271A; padding: 12px 14px; border-radius: 9px; margin-bottom: 22px; font-size: 13px; line-height: 1.45;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex: none; margin-top: 1px;"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
                    <span><strong>Gagal masuk.</strong> {{ $errors->first() }}</span>
                </div>
            @endif

            @if (session('status'))
                <div class="flash flash-sukses"><span class="ikon">✓</span><span style="flex: 1;">{{ session('status') }}</span></div>
            @endif

            <form method="post" action="{{ route('login') }}" style="display: flex; flex-direction: column; gap: 17px;">
                @csrf
                <div>
                    <label for="login" class="lbl">NIM / NIDN / Email</label>
                    <input id="login" name="login" type="text" autocomplete="username" required autofocus
                           placeholder="Masukkan NIM, NIDN, atau email" value="{{ old('login') }}"
                           class="fld @error('login') is-invalid @enderror">
                    @error('login')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <div style="display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 7px;">
                        <label for="password" style="font-size: 12px; font-weight: 600; color: #0E1F33;">Kata Sandi</label>
                        <a href="{{ route('password.request') }}" style="font-size: 12px; font-weight: 600;">Lupa kata sandi?</a>
                    </div>
                    <input id="password" name="password" type="password" autocomplete="current-password" required
                           placeholder="Masukkan kata sandi" class="fld @error('password') is-invalid @enderror">
                    @error('password')<p class="err">{{ $message }}</p>@enderror
                </div>
                <label style="display: flex; align-items: center; gap: 9px; font-size: 13px; color: #0E1F33; cursor: pointer; user-select: none;">
                    <input name="remember" type="checkbox" value="1" style="width: 16px; height: 16px; accent-color: #1A4F8A;"> Ingat saya di perangkat ini
                </label>
                <button type="submit" class="btn-primary" style="margin-top: 5px; padding: 13px;">
                    Masuk ke SIAKAD
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
                </button>
            </form>

            @if (config('services.google.client_id'))
                <div style="display: flex; align-items: center; gap: 12px; margin: 22px 0;">
                    <span style="flex: 1; height: 1px; background: #EEECE4;"></span>
                    <span style="font-size: 11.5px; color: #8594A6;">atau</span>
                    <span style="flex: 1; height: 1px; background: #EEECE4;"></span>
                </div>
                <a href="{{ route('sso.google.redirect') }}" style="display: flex; align-items: center; justify-content: center; gap: 10px; padding: 12px; border: 1px solid #E4E2DB; border-radius: 9px; background: #fff; color: #0E1F33; font-size: 13.5px; font-weight: 600; text-decoration: none;">
                    <svg width="17" height="17" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.1z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.99.66-2.25 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.85A11 11 0 0 0 12 23z"/><path fill="#FBBC05" d="M5.84 14.09A6.6 6.6 0 0 1 5.5 12c0-.73.13-1.43.34-2.09V7.06H2.18A11 11 0 0 0 1 12c0 1.77.43 3.45 1.18 4.94z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.85c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
                    Masuk dengan Google Workspace
                </a>
            @endif

            <p style="margin: 22px 0 0; padding-top: 20px; border-top: 1px solid #EEECE4; font-size: 12.5px; color: #5B6B7E;">Butuh bantuan? Hubungi <a href="mailto:baak@tazkia.ac.id" style="font-weight: 600;">Biro Akademik (BAAK)</a> — Senin–Jumat, 08.00–16.00 WIB.</p>
        </div>
    </div>
    {{-- brand side --}}
    <div style="position: relative; overflow: hidden; background: #1A4F8A; color: #fff; display: flex; flex-direction: column; justify-content: space-between; padding: 46px;">
        <svg viewBox="0 0 400 420" preserveAspectRatio="xMidYMid slice" style="position: absolute; inset: 0; width: 100%; height: 100%; opacity: .85;">
            <defs><pattern id="v4stars" width="80" height="80" patternUnits="userSpaceOnUse">
                <g fill="none" stroke="rgba(255,255,255,0.22)" stroke-width="1">
                    <rect x="16" y="16" width="48" height="48" transform="rotate(0 40 40)"/>
                    <rect x="16" y="16" width="48" height="48" transform="rotate(45 40 40)"/>
                    <circle cx="40" cy="40" r="34"/><line x1="40" y1="0" x2="40" y2="80"/><line x1="0" y1="40" x2="80" y2="40"/><line x1="0" y1="0" x2="80" y2="80"/><line x1="80" y1="0" x2="0" y2="80"/>
                </g>
                <g fill="rgba(244,121,32,0.22)"><circle cx="40" cy="40" r="3"/></g>
            </pattern></defs>
            <rect width="400" height="420" fill="url(#v4stars)"/>
        </svg>
        <div style="position: absolute; inset: -20%; background: radial-gradient(60% 50% at 20% 15%, rgba(244,121,32,.4), transparent 60%); pointer-events: none;"></div>
        <div style="position: relative; display: flex; align-items: center; gap: 11px;">
            <span style="width: 38px; height: 38px; border-radius: 8px; background: #fff; color: #1A4F8A; display: grid; place-items: center; font-weight: 800; font-size: 15px;">T</span>
            <span style="font-weight: 700; letter-spacing: .01em;">UNIVERSITAS TAZKIA</span>
        </div>
        <div style="position: relative;">
            <div style="width: 44px; height: 3px; border-radius: 2px; background: #F47920; margin-bottom: 22px;"></div>
            <h2 style="font-size: 34px; font-weight: 700; line-height: 1.15; letter-spacing: -.03em; margin: 0 0 16px; max-width: 15ch;">Seluruh kehidupan akademik Anda, <span class="serif" style="color: #FFB382;">satu portal</span>.</h2>
            <p style="margin: 0; color: rgba(255,255,255,.78); font-size: 15px; line-height: 1.6; max-width: 42ch;">KRS, jadwal, nilai, transkrip, hingga pembayaran SPP — terintegrasi dan dapat diakses kapan saja.</p>
        </div>
        <div style="position: relative; display: flex; gap: 14px; animation: v4float 5s ease-in-out infinite;">
            <div style="flex: 1; background: #fff; color: #0E1F33; border-radius: 12px; padding: 15px 16px; box-shadow: 0 18px 36px -14px rgba(11,42,77,.5);">
                <div style="display: flex; align-items: center; gap: 11px;">
                    <span style="width: 34px; height: 34px; border-radius: 8px; background: #F2EFE7; color: #1A4F8A; display: grid; place-items: center;"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M8 14l2 2 5-5"/></svg></span>
                    <div><div style="font-weight: 600; font-size: 13px;">KRS Ganjil</div><div style="font-size: 11px; color: #5B6B7E;">18 / 24 SKS</div></div>
                </div>
                <div style="height: 6px; border-radius: 3px; background: #F2EFE7; margin-top: 12px; overflow: hidden;"><span style="display: block; height: 100%; width: 75%; background: #F47920; border-radius: 3px;"></span></div>
            </div>
            <div style="flex: 1; background: #fff; color: #0E1F33; border-radius: 12px; padding: 15px 16px; box-shadow: 0 18px 36px -14px rgba(11,42,77,.5);">
                <div style="display: flex; align-items: center; gap: 11px;">
                    <span style="width: 34px; height: 34px; border-radius: 8px; background: #FEF1E6; color: #DD650F; display: grid; place-items: center;"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 2l3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1z"/></svg></span>
                    <div><div style="font-weight: 600; font-size: 13px;">IPK 3.72</div><div style="font-size: 11px; color: #5B6B7E;">Cumlaude</div></div>
                </div>
                <div class="mono" style="font-size: 11px; color: #5B6B7E; margin-top: 12px;">S1 3.45 → S7 3.72</div>
            </div>
        </div>
    </div>
</div>
@endsection
