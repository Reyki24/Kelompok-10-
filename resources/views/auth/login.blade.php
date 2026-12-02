@extends('layouts.auth')
@section('title','Login - RecycleHub')
@section('content')
<section class="auth-visual login-visual" aria-labelledby="loginHeroTitle">
    <div class="login-visual-inner">
        <a class="auth-brand" href="{{ route('login') }}" aria-label="RecycleHub">
            <span class="auth-brand-mark"><i class="bi bi-recycle" aria-hidden="true"></i></span>
            <strong>RecycleHub</strong>
        </a>

        <div class="login-hero-copy">
            <span class="login-hero-kicker"><i class="bi bi-leaf-fill" aria-hidden="true"></i> Bank sampah digital</span>
            <h2 id="loginHeroTitle">Kelola Sampah,<br><span>Ciptakan Nilai</span></h2>
            <p>Kelola pengajuan, transaksi, dan saldo bank sampah Anda dengan mudah dan transparan.</p>
            <div class="login-feature-list">
                <span><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Setoran tercatat</span>
                <span><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Saldo transparan</span>
            </div>
        </div>

        <p class="login-visual-footer">
            <i class="bi bi-globe-asia-australia" aria-hidden="true"></i>
            Bersama menjaga lingkungan tetap lestari
        </p>
    </div>

    <div class="login-illustration" aria-hidden="true">
        <div class="login-illustration-orbit"></div>
        <div class="login-illustration-core"><i class="bi bi-recycle"></i></div>
        <i class="bi bi-leaf-fill login-illustration-leaf login-illustration-leaf-one"></i>
        <i class="bi bi-leaf-fill login-illustration-leaf login-illustration-leaf-two"></i>
        <i class="bi bi-flower1 login-illustration-flower"></i>
        <div class="login-illustration-tag"><i class="bi bi-arrow-repeat"></i> Sampah bernilai</div>
    </div>
</section>
<section class="auth-card-wrap">
    <form class="auth-card" method="post" action="{{ route('login') }}" data-motion-form>
        @csrf
        <h1>Masuk</h1>
        <p>Silakan masuk ke akun Anda</p>
        @if($errors->any())
            <div class="alert alert-danger motion-error" role="alert" aria-live="polite">{{ $errors->first() }}</div>
        @endif
        <div class="auth-field">
            <label for="login">Email atau Username</label>
            <div class="input-wrap">
                <i class="bi bi-person" aria-hidden="true"></i>
                <input id="login" name="login" value="{{ old('login') }}" autocomplete="username" required autofocus aria-describedby="{{ $errors->has('login') ? 'login-error' : '' }}" @if($errors->has('login')) aria-invalid="true" @endif>
            </div>
            @error('login')<small class="field-error" id="login-error" aria-live="polite">{{ $message }}</small>@enderror
        </div>
        <div class="auth-field">
            <label for="password">Password</label>
            <div class="input-wrap">
                <i class="bi bi-lock" aria-hidden="true"></i>
                <input type="password" name="password" id="password" autocomplete="current-password" required aria-describedby="{{ $errors->has('password') ? 'password-error' : '' }}" @if($errors->has('password')) aria-invalid="true" @endif>
                <button type="button" class="password-toggle" data-password-toggle data-target="password" aria-label="Tampilkan password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
            </div>
            @error('password')<small class="field-error" id="password-error" aria-live="polite">{{ $message }}</small>@enderror
        </div>
        <div class="auth-options">
            <label class="remember-label"><input type="checkbox" name="remember" value="1" @checked(old('remember'))><span class="custom-check" aria-hidden="true"></span><span>Ingat saya</span></label>
        </div>
        <button class="btn-auth" type="submit"><span class="button-label">Masuk</span><span class="button-spinner" aria-hidden="true"></span></button>
        <div class="auth-link">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></div>
    </form>
</section>
@endsection
