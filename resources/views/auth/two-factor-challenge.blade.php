@extends('layouts.base')

@section('title', 'Verifikasi Dua Langkah')

@section('body')
<div style="min-height: 100vh; display: grid; place-items: center; padding: 40px 20px; animation: v4fade .5s ease;">
    <div style="width: 100%; max-width: 440px; background: #fff; border: 1px solid #E4E2DB; border-radius: 14px; padding: 38px;">
        <div style="display: flex; align-items: center; gap: 11px; margin-bottom: 24px;">
            <span style="width: 36px; height: 36px; border-radius: 8px; background: #1A4F8A; color: #fff; display: grid; place-items: center; font-weight: 800; font-size: 14px;">T</span>
            <span style="font-weight: 700; font-size: 14px;">SIAKAD Tazkia</span>
        </div>
        <div style="width: 40px; height: 3px; border-radius: 2px; background: #F47920; margin-bottom: 16px;"></div>
        <h1 style="font-size: 26px; font-weight: 700; letter-spacing: -.02em; margin: 0 0 8px;">Verifikasi <span class="serif" style="color: #1A4F8A;">dua langkah</span></h1>
        <p style="margin: 0 0 26px; color: #5B6B7E; font-size: 14px; line-height: 1.55;">Masukkan kode dari aplikasi autentikator Anda, atau gunakan salah satu kode pemulihan.</p>

        @if ($errors->any())
            <div class="flash flash-gagal"><span class="ikon">!</span><span style="flex: 1;">{{ $errors->first() }}</span></div>
        @endif

        <form method="post" action="{{ route('two-factor.login.store') }}" style="display: flex; flex-direction: column; gap: 17px;">
            @csrf
            <div>
                <label for="code" class="lbl">Kode autentikator</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                       placeholder="123456" autofocus class="fld mono">
            </div>
            <div>
                <label for="recovery_code" class="lbl">Atau kode pemulihan</label>
                <input id="recovery_code" name="recovery_code" type="text" autocomplete="off"
                       placeholder="xxxxx-xxxxx" class="fld mono">
            </div>
            <button type="submit" class="btn-primary" style="padding: 13px;">Verifikasi</button>
        </form>
        <p style="margin: 24px 0 0; text-align: center; font-size: 13px;"><a href="{{ route('login') }}" style="font-weight: 600;">← Kembali ke halaman masuk</a></p>
    </div>
</div>
@endsection
