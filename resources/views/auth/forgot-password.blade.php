@extends('layouts.base')

@section('title', 'Lupa Kata Sandi')

@section('body')
<div style="min-height: 100vh; display: grid; place-items: center; padding: 40px 20px; background: #f2ede4; animation: siakadFade .4s ease;">
    <div style="width: 100%; max-width: 440px; background: #fff; border: 1px solid #e7e0d6; border-radius: 20px; padding: 40px; box-shadow: 0 24px 60px -30px rgba(30,42,80,.28);">
        <div style="display: flex; align-items: center; gap: 11px; margin-bottom: 28px;">
            <img src="{{ asset('images/logo-tazkia.jpg') }}" alt="Tazkia" style="width: 42px; height: 42px; border-radius: 10px; object-fit: cover;">
            <div style="font-weight: 700; font-size: 14px; color: #1e3a8a;">SIAKAD Tazkia</div>
        </div>
        <div style="width: 40px; height: 4px; border-radius: 4px; background: #e07b1f; margin-bottom: 18px;"></div>
        <h1 style="font-family: 'Lora', serif; font-weight: 600; font-size: 26px; margin: 0 0 8px; color: #1a1712;">Lupa kata sandi</h1>
        <p style="margin: 0 0 26px; color: #6b6459; font-size: 14.5px; line-height: 1.55;">Masukkan email terdaftar Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi.</p>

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

        <form method="post" action="{{ route('password.email') }}" style="display: flex; flex-direction: column; gap: 18px;">
            @csrf
            <div>
                <label for="fp-email" class="field-label">Email</label>
                <input id="fp-email" name="email" type="email" autocomplete="email" required
                       placeholder="nama@tazkia.ac.id" value="{{ old('email') }}"
                       class="field-input @error('email') is-invalid @enderror">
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
