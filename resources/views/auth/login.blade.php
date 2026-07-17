@extends('layouts.base')

@section('title', 'Masuk')

@section('body')
<div style="min-height: 100vh; width: 100%; position: relative;">
    <div style="min-height: 100vh; display: grid; grid-template-columns: 1fr 1fr; animation: siakadFade .4s ease;">
        {{-- form side --}}
        <div style="display: flex; align-items: center; justify-content: center; padding: 48px; background: #faf7f1;">
            <div style="width: 100%; max-width: 400px;">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 40px;">
                    <img src="{{ asset('images/logo-tazkia.jpg') }}" alt="Universitas Tazkia" style="width: 46px; height: 46px; border-radius: 10px; object-fit: cover;">
                    <div style="line-height: 1.15;">
                        <div style="font-weight: 700; font-size: 15px; color: #1e3a8a; letter-spacing: .3px;">SIAKAD</div>
                        <div style="font-size: 12px; color: #6b6459;">Universitas Tazkia</div>
                    </div>
                </div>
                <h1 style="font-family: 'Lora', serif; font-weight: 600; font-size: 30px; margin: 0 0 8px; color: #1a1712;">Selamat datang kembali</h1>
                <p style="margin: 0 0 28px; color: #6b6459; font-size: 15px; line-height: 1.5;">Masuk ke Sistem Informasi Akademik dengan NIM, NIDN, atau email kampus Anda.</p>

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

                <form method="post" action="{{ route('login') }}" style="display: flex; flex-direction: column; gap: 18px;">
                    @csrf
                    <div>
                        <label for="login" class="field-label">NIM / NIDN / Email</label>
                        <input id="login" name="login" type="text" autocomplete="username" required autofocus
                               placeholder="Masukkan NIM, NIDN, atau email" value="{{ old('login') }}"
                               class="field-input @error('login') is-invalid @enderror">
                        @error('login')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <div style="display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 7px;">
                            <label for="password" style="font-size: 13px; font-weight: 600; color: #3a352c;">Kata Sandi</label>
                            <a href="{{ route('password.request') }}" style="font-size: 12.5px; font-weight: 600;">Lupa kata sandi?</a>
                        </div>
                        <input id="password" name="password" type="password" autocomplete="current-password" required
                               placeholder="Masukkan kata sandi"
                               class="field-input @error('password') is-invalid @enderror">
                        @error('password')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <label style="display: flex; align-items: center; gap: 9px; font-size: 13.5px; color: #3a352c; cursor: pointer; user-select: none;">
                        <input name="remember" type="checkbox" value="1" style="width: 17px; height: 17px; accent-color: #1e3a8a;">
                        Ingat saya di perangkat ini
                    </label>
                    <button type="submit" class="btn-primary" style="margin-top: 4px;">Masuk</button>
                </form>

                <p style="margin: 26px 0 0; font-size: 13px; color: #8a8274; text-align: center; line-height: 1.5;">Butuh bantuan? Hubungi <a href="mailto:baak@tazkia.ac.id">BAAK Universitas Tazkia</a></p>
            </div>
        </div>
        {{-- brand side --}}
        <div style="position: relative; background: linear-gradient(150deg, #1e3a8a 0%, #16296b 60%, #101f52 100%); color: #fff; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; padding: 48px;">
            <div style="position: absolute; inset: 0; opacity: .07; background-image: repeating-linear-gradient(45deg, #fff 0 2px, transparent 2px 22px);"></div>
            <div style="position: absolute; right: -80px; top: -80px; width: 320px; height: 320px; border-radius: 50%; background: radial-gradient(circle, rgba(224,123,31,.55), transparent 70%);"></div>
            <div style="position: relative; display: flex; align-items: center; gap: 12px;">
                <div style="background: #fff; border-radius: 12px; padding: 6px; display: grid; place-items: center;">
                    <img src="{{ asset('images/logo-tazkia.jpg') }}" alt="Universitas Tazkia" style="width: 40px; height: 40px; border-radius: 7px; object-fit: cover;">
                </div>
                <div style="font-weight: 700; letter-spacing: .4px;">UNIVERSITAS TAZKIA</div>
            </div>
            <div style="position: relative;">
                <div style="width: 44px; height: 4px; border-radius: 4px; background: #e07b1f; margin-bottom: 22px;"></div>
                <h2 style="font-family: 'Lora', serif; font-weight: 600; font-size: 34px; line-height: 1.25; margin: 0 0 16px; max-width: 15ch;">Satu portal untuk seluruh kehidupan akademik Anda.</h2>
                <p style="margin: 0; color: rgba(255,255,255,.82); font-size: 15.5px; line-height: 1.6; max-width: 42ch;">KRS, jadwal kuliah, nilai, transkrip, hingga administrasi keuangan — semua dalam satu tempat yang mudah diakses.</p>
            </div>
            <div style="position: relative; display: flex; gap: 28px; font-size: 13px; color: rgba(255,255,255,.72);">
                <div><div style="font-family: 'Lora', serif; font-size: 26px; color: #fff;">12.400+</div>Mahasiswa aktif</div>
                <div><div style="font-family: 'Lora', serif; font-size: 26px; color: #fff;">7</div>Program studi</div>
                <div><div style="font-family: 'Lora', serif; font-size: 26px; color: #fff;">99,9%</div>Uptime layanan</div>
            </div>
        </div>
    </div>
</div>
@endsection
