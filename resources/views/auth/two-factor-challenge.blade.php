@extends('layouts.base')

@section('title', 'Verifikasi Dua Langkah')

@section('body')
<div style="min-height: 100vh; display: grid; place-items: center; padding: 40px 20px; background: #f2ede4; animation: siakadFade .4s ease;">
    <div style="width: 100%; max-width: 440px; background: #fff; border: 1px solid #e7e0d6; border-radius: 20px; padding: 40px; box-shadow: 0 24px 60px -30px rgba(30,42,80,.28);">
        <div style="display: flex; align-items: center; gap: 11px; margin-bottom: 28px;">
            <img src="{{ asset('images/logo-tazkia.jpg') }}" alt="Tazkia" style="width: 42px; height: 42px; border-radius: 10px; object-fit: cover;">
            <div style="font-weight: 700; font-size: 14px; color: #1e3a8a;">SIAKAD Tazkia</div>
        </div>
        <div style="width: 40px; height: 4px; border-radius: 4px; background: #e07b1f; margin-bottom: 18px;"></div>
        <h1 style="font-family: 'Lora', serif; font-weight: 600; font-size: 26px; margin: 0 0 8px; color: #1a1712;">Verifikasi dua langkah</h1>
        <p style="margin: 0 0 26px; color: #6b6459; font-size: 14.5px; line-height: 1.55;">Masukkan kode dari aplikasi autentikator Anda, atau gunakan salah satu kode pemulihan.</p>

        @if ($errors->any())
            <div class="alert-error">
                <span class="alert-icon">!</span>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="post" action="{{ route('two-factor.login.store') }}" style="display: flex; flex-direction: column; gap: 18px;">
            @csrf
            <div>
                <label for="code" class="field-label">Kode autentikator</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                       placeholder="123456" autofocus class="field-input">
            </div>
            <div>
                <label for="recovery_code" class="field-label">Atau kode pemulihan</label>
                <input id="recovery_code" name="recovery_code" type="text" autocomplete="off"
                       placeholder="xxxxx-xxxxx" class="field-input">
            </div>
            <button type="submit" class="btn-primary">Verifikasi</button>
        </form>
        <p style="margin: 24px 0 0; text-align: center; font-size: 13.5px;"><a href="{{ route('login') }}" style="font-weight: 600;">← Kembali ke halaman masuk</a></p>
    </div>
</div>
@endsection
