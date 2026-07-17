@extends('layouts.base')

@section('title', 'Atur Ulang Kata Sandi')

@section('body')
<div style="min-height: 100vh; display: grid; place-items: center; padding: 40px 20px; animation: v3Fade .5s ease;">
    <div style="width: 100%; max-width: 450px; background: #fff; border-radius: 22px; padding: 38px; box-shadow: 0 30px 70px -35px rgba(19,23,34,.4);">
        <div style="display: flex; align-items: center; gap: 11px; margin-bottom: 26px;">
            <img src="{{ asset('images/logo-tazkia.jpg') }}" alt="Tazkia" style="width: 42px; height: 42px; border-radius: 11px; object-fit: cover;">
            <div style="font-family: 'Space Grotesk', sans-serif; font-weight: 700; font-size: 14px; color: #1e3a8a;">SIAKAD Tazkia</div>
        </div>
        <h1 style="font-family: 'Space Grotesk', sans-serif; font-weight: 700; font-size: 26px; margin: 0 0 8px; letter-spacing: -.4px;">Atur ulang kata sandi</h1>
        <p style="margin: 0 0 26px; color: #6b7280; font-size: 14.5px; line-height: 1.55;">Buat kata sandi baru untuk akun Anda. Gunakan minimal 8 karakter.</p>

        @if ($errors->any())
            <div class="alert-error">
                <span class="alert-icon">!</span>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="post" action="{{ route('password.update') }}" style="display: flex; flex-direction: column; gap: 17px;">
            @csrf
            <input type="hidden" name="token" value="{{ request()->route('token') }}">
            <div>
                <label for="rp-email" class="field-label">Email</label>
                <input id="rp-email" name="email" type="email" autocomplete="email" required
                       placeholder="nama@tazkia.ac.id" value="{{ old('email', request('email')) }}"
                       class="fld @error('email') is-invalid @enderror">
            </div>
            <div>
                <label for="rp-password" class="field-label">Kata sandi baru</label>
                <input id="rp-password" name="password" type="password" autocomplete="new-password" required
                       placeholder="Minimal 8 karakter"
                       class="fld @error('password') is-invalid @enderror">
                @error('password')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="rp-password-confirm" class="field-label">Konfirmasi kata sandi</label>
                <input id="rp-password-confirm" name="password_confirmation" type="password" autocomplete="new-password" required
                       placeholder="Ulangi kata sandi baru" class="fld">
            </div>
            <button type="submit" class="btn-primary">Simpan kata sandi baru</button>
        </form>
        <p style="margin: 24px 0 0; text-align: center; font-size: 13.5px;"><a href="{{ route('login') }}" style="font-weight: 600;">← Kembali ke halaman masuk</a></p>
    </div>
</div>
@endsection
