@extends('layouts.base')

@section('title', 'Atur Ulang Kata Sandi')

@section('body')
<div style="min-height: 100vh; display: grid; place-items: center; padding: 40px 20px; animation: v4fade .5s ease;">
    <div style="width: 100%; max-width: 450px; background: #fff; border: 1px solid #E4E2DB; border-radius: 14px; padding: 38px;">
        <div style="display: flex; align-items: center; gap: 11px; margin-bottom: 24px;">
            <span style="width: 36px; height: 36px; border-radius: 8px; background: #1A4F8A; color: #fff; display: grid; place-items: center; font-weight: 800; font-size: 14px;">T</span>
            <span style="font-weight: 700; font-size: 14px;">SIAKAD Tazkia</span>
        </div>
        <div style="width: 40px; height: 3px; border-radius: 2px; background: #F47920; margin-bottom: 16px;"></div>
        <h1 style="font-size: 26px; font-weight: 700; letter-spacing: -.02em; margin: 0 0 8px;">Atur ulang <span class="serif" style="color: #1A4F8A;">kata sandi</span></h1>
        <p style="margin: 0 0 26px; color: #5B6B7E; font-size: 14px; line-height: 1.55;">Buat kata sandi baru untuk akun Anda. Gunakan minimal 8 karakter.</p>

        @if ($errors->any())
            <div class="flash flash-gagal"><span class="ikon">!</span><span style="flex: 1;">{{ $errors->first() }}</span></div>
        @endif

        <form method="post" action="{{ route('password.update') }}" style="display: flex; flex-direction: column; gap: 17px;">
            @csrf
            <input type="hidden" name="token" value="{{ request()->route('token') }}">
            <div>
                <label for="rp-email" class="lbl">Email</label>
                <input id="rp-email" name="email" type="email" autocomplete="email" required
                       placeholder="nama@tazkia.ac.id" value="{{ old('email', request('email')) }}"
                       class="fld @error('email') is-invalid @enderror">
            </div>
            <div>
                <label for="rp-password" class="lbl">Kata sandi baru</label>
                <input id="rp-password" name="password" type="password" autocomplete="new-password" required
                       placeholder="Minimal 8 karakter" class="fld @error('password') is-invalid @enderror">
                @error('password')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="rp-password-confirm" class="lbl">Konfirmasi kata sandi</label>
                <input id="rp-password-confirm" name="password_confirmation" type="password" autocomplete="new-password" required
                       placeholder="Ulangi kata sandi baru" class="fld">
            </div>
            <button type="submit" class="btn-primary" style="padding: 13px;">Simpan kata sandi baru</button>
        </form>
        <p style="margin: 24px 0 0; text-align: center; font-size: 13px;"><a href="{{ route('login') }}" style="font-weight: 600;">← Kembali ke halaman masuk</a></p>
    </div>
</div>
@endsection
