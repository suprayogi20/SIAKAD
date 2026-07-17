@extends('layouts.base')

@section('title', 'Lupa Kata Sandi')

@section('body')
<div style="min-height: 100vh; display: grid; place-items: center; padding: 40px 20px; animation: v3Fade .5s ease;">
    <div style="width: 100%; max-width: 430px; background: #fff; border-radius: 22px; padding: 38px; box-shadow: 0 30px 70px -35px rgba(19,23,34,.4);">
        <div style="display: flex; align-items: center; gap: 11px; margin-bottom: 26px;">
            <img src="{{ asset('images/logo-tazkia.jpg') }}" alt="Tazkia" style="width: 42px; height: 42px; border-radius: 11px; object-fit: cover;">
            <div style="font-family: 'Space Grotesk', sans-serif; font-weight: 700; font-size: 14px; color: #1e3a8a;">SIAKAD Tazkia</div>
        </div>
        <h1 style="font-family: 'Space Grotesk', sans-serif; font-weight: 700; font-size: 26px; margin: 0 0 8px; letter-spacing: -.4px;">Lupa kata sandi</h1>
        <p style="margin: 0 0 26px; color: #6b7280; font-size: 14.5px; line-height: 1.55;">Masukkan email terdaftar Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi.</p>

        @if (session('status'))
            <div class="alert-success">
                <span class="alert-icon">✓</span>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert-error">
                <span class="alert-icon">!</span>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="post" action="{{ route('password.email') }}" style="display: flex; flex-direction: column; gap: 17px;">
            @csrf
            <div>
                <label for="fp-email" class="field-label">Email</label>
                <input id="fp-email" name="email" type="email" autocomplete="email" required
                       placeholder="nama@tazkia.ac.id" value="{{ old('email') }}"
                       class="fld @error('email') is-invalid @enderror">
                @error('email')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="btn-primary">Kirim tautan reset</button>
        </form>
        <p style="margin: 24px 0 0; text-align: center; font-size: 13.5px;"><a href="{{ route('login') }}" style="font-weight: 600;">← Kembali ke halaman masuk</a></p>
    </div>
</div>
@endsection
