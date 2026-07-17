@extends('layouts.base')

@section('title', 'Masuk')

@section('body')
<div style="min-height: 100vh; display: grid; grid-template-columns: 1.05fr 1fr; animation: v3Fade .5s ease;">
    {{-- form side --}}
    <div style="display: flex; align-items: center; justify-content: center; padding: 40px; background: #f7f9fc;">
        <div style="width: 100%; max-width: 396px;">
            <div style="display: flex; align-items: center; gap: 11px; margin-bottom: 42px;">
                <img src="{{ asset('images/logo-tazkia.jpg') }}" alt="Universitas Tazkia" style="width: 44px; height: 44px; border-radius: 12px; object-fit: cover;">
                <div style="line-height: 1.2;">
                    <div style="font-family: 'Space Grotesk', sans-serif; font-weight: 700; font-size: 15px; color: #1e3a8a; letter-spacing: .2px;">SIAKAD</div>
                    <div style="font-size: 12px; color: #7a8296;">Universitas Tazkia</div>
                </div>
            </div>
            <h1 style="font-family: 'Space Grotesk', sans-serif; font-weight: 700; font-size: 32px; line-height: 1.12; margin: 0 0 9px; letter-spacing: -.6px;">Selamat datang kembali</h1>
            <p style="margin: 0 0 30px; color: #6b7280; font-size: 15px; line-height: 1.55;">Masuk untuk mengakses KRS, jadwal, nilai, dan administrasi akademik Anda.</p>

            @if ($errors->any())
                <div class="alert-error">
                    <span class="alert-icon">!</span>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            @if (session('status'))
                <div class="alert-success">
                    <span class="alert-icon">✓</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            <form method="post" action="{{ route('login') }}" style="display: flex; flex-direction: column; gap: 17px;">
                @csrf
                <div>
                    <label for="login" class="field-label">NIM / NIDN / Email</label>
                    <input id="login" name="login" type="text" autocomplete="username" required autofocus
                           placeholder="Masukkan NIM, NIDN, atau email" value="{{ old('login') }}"
                           class="fld @error('login') is-invalid @enderror">
                    @error('login')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <div style="display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 7px;">
                        <label for="password" style="font-size: 13px; font-weight: 600; color: #374151;">Kata Sandi</label>
                        <a href="{{ route('password.request') }}" style="font-size: 12.5px; font-weight: 600;">Lupa kata sandi?</a>
                    </div>
                    <input id="password" name="password" type="password" autocomplete="current-password" required
                           placeholder="Masukkan kata sandi"
                           class="fld @error('password') is-invalid @enderror">
                    @error('password')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>
                <label style="display: flex; align-items: center; gap: 9px; font-size: 13.5px; color: #374151; cursor: pointer; user-select: none;">
                    <input name="remember" type="checkbox" value="1" style="width: 17px; height: 17px; accent-color: #1e3a8a;">
                    Ingat saya di perangkat ini
                </label>
                <button type="submit" class="btn-primary" style="margin-top: 5px;">Masuk</button>
            </form>

            <p style="margin: 28px 0 0; font-size: 13px; color: #8b93a5; text-align: center;">Butuh bantuan? Hubungi <a href="mailto:baak@tazkia.ac.id">BAAK Universitas Tazkia</a></p>
        </div>
    </div>
    {{-- brand side --}}
    <div style="position: relative; overflow: hidden; background: radial-gradient(120% 120% at 80% 0%, #2a4bb0 0%, #1e3a8a 45%, #14245c 100%); color: #fff; display: flex; flex-direction: column; justify-content: center; padding: 52px;">
        <div style="position: absolute; right: -90px; top: -60px; width: 340px; height: 340px; border-radius: 50%; background: radial-gradient(circle, rgba(224,123,31,.45), transparent 68%);"></div>
        <div style="position: absolute; left: -70px; bottom: -80px; width: 300px; height: 300px; border-radius: 50%; background: radial-gradient(circle, rgba(255,255,255,.14), transparent 70%);"></div>
        <div style="position: relative; max-width: 400px;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.2); padding: 7px 13px; border-radius: 999px; font-size: 12.5px; font-weight: 600; margin-bottom: 24px; backdrop-filter: blur(4px);">
                <span style="width: 7px; height: 7px; border-radius: 50%; background: #4ade80;"></span> Portal Akademik Terpadu
            </div>
            <h2 style="font-family: 'Space Grotesk', sans-serif; font-weight: 700; font-size: 36px; line-height: 1.15; margin: 0 0 16px; letter-spacing: -.5px;">Semua urusan kuliah, dalam satu genggaman.</h2>
            <p style="margin: 0 0 34px; color: rgba(255,255,255,.8); font-size: 15.5px; line-height: 1.6;">Dari pengisian KRS hingga cek nilai dan pembayaran UKT — cepat, rapi, dan bisa diakses kapan saja.</p>
            {{-- floating mini cards --}}
            <div style="display: flex; gap: 14px; animation: v3Float 5s ease-in-out infinite;">
                <div style="flex: 1; background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.18); border-radius: 16px; padding: 16px; backdrop-filter: blur(8px);">
                    <div style="font-size: 11.5px; color: rgba(255,255,255,.7); margin-bottom: 8px;">IPK Kumulatif</div>
                    <div class="num" style="font-size: 28px; font-weight: 700;">3.72</div>
                    <div style="font-size: 11.5px; color: #86efac; margin-top: 4px;">▲ 0.08 semester ini</div>
                </div>
                <div style="flex: 1; background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.18); border-radius: 16px; padding: 16px; backdrop-filter: blur(8px);">
                    <div style="font-size: 11.5px; color: rgba(255,255,255,.7); margin-bottom: 8px;">SKS Ditempuh</div>
                    <div class="num" style="font-size: 28px; font-weight: 700;">118<span style="font-size: 15px; color: rgba(255,255,255,.6);">/144</span></div>
                    <div style="height: 5px; background: rgba(255,255,255,.2); border-radius: 3px; margin-top: 9px; overflow: hidden;"><div style="width: 82%; height: 100%; background: #e07b1f; border-radius: 3px;"></div></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
