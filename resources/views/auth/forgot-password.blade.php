@extends('layouts.base')

@section('title', 'Lupa Kata Sandi')

@section('body')
<div style="min-height: 100vh; display: grid; place-items: center; padding: 40px 20px; animation: v4fade .5s ease;">
    <div style="width: 100%; max-width: 440px; background: #fff; border: 1px solid #E4E2DB; border-radius: 14px; padding: 38px;">
        <div style="display: flex; align-items: center; gap: 11px; margin-bottom: 24px;">
            <span style="width: 36px; height: 36px; border-radius: 8px; background: #1A4F8A; color: #fff; display: grid; place-items: center; font-weight: 800; font-size: 14px;">T</span>
            <span style="font-weight: 700; font-size: 14px;">SIAKAD Tazkia</span>
        </div>
        <div style="width: 40px; height: 3px; border-radius: 2px; background: #F47920; margin-bottom: 16px;"></div>
        <h1 style="font-size: 26px; font-weight: 700; letter-spacing: -.02em; margin: 0 0 8px;">Lupa <span class="serif" style="color: #1A4F8A;">kata sandi</span></h1>
        <p style="margin: 0 0 26px; color: #5B6B7E; font-size: 14px; line-height: 1.55;">Masukkan email terdaftar Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi.</p>

        @if (session('status'))
            <div class="flash flash-sukses"><span class="ikon">✓</span><span style="flex: 1;">{{ session('status') }}</span></div>
        @endif
        @if ($errors->any())
            <div class="flash flash-gagal"><span class="ikon">!</span><span style="flex: 1;">{{ $errors->first() }}</span></div>
        @endif

        <form method="post" action="{{ route('password.email') }}" style="display: flex; flex-direction: column; gap: 17px;">
            @csrf
            <div>
                <label for="fp-email" class="lbl">Email</label>
                <input id="fp-email" name="email" type="email" autocomplete="email" required
                       placeholder="nama@tazkia.ac.id" value="{{ old('email') }}"
                       class="fld @error('email') is-invalid @enderror">
                @error('email')<p class="err">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn-primary" style="padding: 13px;">Kirim tautan reset</button>
        </form>
        <p style="margin: 24px 0 0; text-align: center; font-size: 13px;"><a href="{{ route('login') }}" style="font-weight: 600;">← Kembali ke halaman masuk</a></p>
    </div>
</div>
@endsection
