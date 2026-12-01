@extends('layouts.auth')
@section('title','Daftar - RecycleHub')
@section('content')
<section class="auth-visual">
    <a class="auth-brand" href="{{ route('login') }}" aria-label="RecycleHub"><i class="bi bi-recycle" aria-hidden="true"></i><strong>RecycleHub</strong></a>
    <h2>Gabung Sebagai<br>Nasabah</h2>
    <p>Mulai kelola sampah dan tabungan Anda.</p>
    <div class="bins" aria-hidden="true"><i class="bi bi-bottle"></i><i class="bi bi-box-seam"></i><i class="bi bi-can"></i></div>
</section>
<section class="auth-card-wrap">
    <form class="auth-card register-card" method="post" action="{{ route('register') }}" data-motion-form>
        @csrf
        <h1>Daftar Nasabah</h1>
        @if($errors->any())
            <div class="alert alert-danger motion-error" role="alert" aria-live="polite">{{ $errors->first() }}</div>
        @endif
        <div class="row g-3">
            <div class="col-md-6 auth-field">
                <label for="name">Nama Lengkap</label>
                <input class="form-control" id="name" name="name" value="{{ old('name') }}" autocomplete="name" required @if($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif>
                @error('name')<small class="field-error" id="name-error" aria-live="polite">{{ $message }}</small>@enderror
            </div>
            <div class="col-md-6 auth-field">
                <label for="username">Username</label>
                <input class="form-control" id="username" name="username" value="{{ old('username') }}" autocomplete="username" required @if($errors->has('username')) aria-invalid="true" aria-describedby="username-error" @endif>
                @error('username')<small class="field-error" id="username-error" aria-live="polite">{{ $message }}</small>@enderror
            </div>
            <div class="col-md-6 auth-field">
                <label for="email">Email</label>
                <input class="form-control" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required @if($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
                @error('email')<small class="field-error" id="email-error" aria-live="polite">{{ $message }}</small>@enderror
            </div>
            <div class="col-md-6 auth-field">
                <label for="phone">No. HP</label>
                <input class="form-control" id="phone" name="phone" value="{{ old('phone') }}" autocomplete="tel" required @if($errors->has('phone')) aria-invalid="true" aria-describedby="phone-error" @endif>
                @error('phone')<small class="field-error" id="phone-error" aria-live="polite">{{ $message }}</small>@enderror
            </div>
            <div class="col-md-6 auth-field">
                <label for="register-password">Password</label>
                <div class="input-wrap">
                    <input class="form-control" id="register-password" type="password" name="password" autocomplete="new-password" required @if($errors->has('password')) aria-invalid="true" aria-describedby="register-password-error" @endif>
                    <button type="button" class="password-toggle" data-password-toggle data-target="register-password" aria-label="Tampilkan password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                </div>
                @error('password')<small class="field-error" id="register-password-error" aria-live="polite">{{ $message }}</small>@enderror
            </div>
            <div class="col-md-6 auth-field">
                <label for="password_confirmation">Konfirmasi Password</label>
                <div class="input-wrap">
                    <input class="form-control" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
                    <button type="button" class="password-toggle" data-password-toggle data-target="password_confirmation" aria-label="Tampilkan konfirmasi password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                </div>
            </div>
        </div>
        <button class="btn-auth mt-3" type="submit"><span class="button-label">Daftar</span><span class="button-spinner" aria-hidden="true"></span></button>
        <div class="auth-link">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></div>
    </form>
</section>
@endsection
