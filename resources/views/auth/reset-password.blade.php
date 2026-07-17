@extends('layouts.base')

@section('title', 'Atur Ulang Kata Sandi')

@section('body')
<div style="min-height: 100vh; display: grid; place-items: center; padding: 40px 20px; background: #f2ede4; animation: siakadFade .4s ease;">
    <div style="width: 100%; max-width: 460px; background: #fff; border: 1px solid #e7e0d6; border-radius: 20px; padding: 40px; box-shadow: 0 24px 60px -30px rgba(30,42,80,.28);">
        <div style="display: flex; align-items: center; gap: 11px; margin-bottom: 28px;">
            <img src="{{ asset('images/logo-tazkia.jpg') }}" alt="Tazkia" style="width: 42px; height: 42px; border-radius: 10px; object-fit: cover;">
            <div style="font-weight: 700; font-size: 14px; color: #1e3a8a;">SIAKAD Tazkia</div>
        </div>
        <div style="width: 40px; height: 4px; border-radius: 4px; background: #e07b1f; margin-bottom: 18px;"></div>
        <h1 style="font-family: 'Lora', serif; font-weight: 600; font-size: 26px; margin: 0 0 8px; color: #1a1712;">Atur ulang kata sandi</h1>
        <p style="margin: 0 0 26px; color: #6b6459; font-size: 14.5px; line-height: 1.55;">Buat kata sandi baru untuk akun Anda. Gunakan minimal 8 karakter.</p>

        @if ($errors->any())
            <div class="alert-error">
                <span class="alert-icon">!</span>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="post" action="{{ route('password.update') }}" style="display: flex; flex-direction: column; gap: 18px;">
            @csrf
            <input type="hidden" name="token" value="{{ request()->route('token') }}">
            <div>
                <label for="rp-email" class="field-label">Email</label>
                <input id="rp-email" name="email" type="email" autocomplete="email" required
                       placeholder="nama@tazkia.ac.id" value="{{ old('email', request('email')) }}"
                       class="field-input @error('email') is-invalid @enderror">
            </div>
            <div>
                <label for="rp-password" class="field-label">Kata sandi baru</label>
                <input id="rp-password" name="password" type="password" autocomplete="new-password" required
                       placeholder="Minimal 8 karakter"
                       class="field-input @error('password') is-invalid @enderror">
                @error('password')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="rp-password-confirm" class="field-label">Konfirmasi kata sandi</label>
                <input id="rp-password-confirm" name="password_confirmation" type="password" autocomplete="new-password" required
                       placeholder="Ulangi kata sandi baru" class="field-input">
            </div>
            <button type="submit" class="btn-primary">Simpan kata sandi baru</button>
        </form>
        <p style="margin: 24px 0 0; text-align: center; font-size: 13.5px;"><a href="{{ route('login') }}" style="font-weight: 600;">← Kembali ke halaman masuk</a></p>
    </div>
</div>
@endsection
