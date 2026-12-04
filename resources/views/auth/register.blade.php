@extends('layouts.auth')
@section('title', 'Daftar - RecycleHub')
@section('content')
@php($selectedAccountType = in_array(old('account_type'), ['nasabah', 'petugas'], true) ? old('account_type') : '')

<x-auth-branding-panel />

<section class="auth-card-wrap">
    <form
        class="auth-card register-card"
        method="post"
        action="{{ route('register') }}"
        data-motion-form
        data-registration-steps
        data-initial-account="{{ $selectedAccountType }}"
    >
        @csrf
        <h1>Buat Akun RecycleHub</h1>
        <p>Bergabung dan mulai kelola sampah daur ulang Anda bersama RecycleHub.</p>

        <ol class="register-progress" aria-label="Langkah registrasi">
            <li data-progress-step="1">
                <span>1</span>
                <div><strong>Pilih jenis akun</strong></div>
            </li>
            <li data-progress-step="2">
                <span>2</span>
                <div><strong>Lengkapi data</strong></div>
            </li>
            <li data-progress-step="3">
                <span><i class="bi bi-check2" aria-hidden="true"></i></span>
                <div><strong>Registrasi berhasil</strong></div>
            </li>
        </ol>

        @if($errors->any())
            <div class="alert alert-danger motion-error" role="alert" aria-live="polite">{{ $errors->first() }}</div>
        @endif

        <input type="hidden" name="account_type" value="{{ $selectedAccountType }}" data-selected-account-type>

        <fieldset
            class="register-panel"
            data-register-panel="1"
            @if($selectedAccountType) hidden disabled @endif
        >
            <legend class="visually-hidden">Pilih jenis akun</legend>
            <p class="register-step-hint">Pilih jenis akun yang ingin Anda daftarkan.</p>

            <div class="account-choice-grid">
                <label class="account-choice {{ $selectedAccountType === 'nasabah' ? 'is-selected' : '' }}">
                    <input
                        type="radio"
                        name="account_type_choice"
                        value="nasabah"
                        data-account-type-choice
                        @checked($selectedAccountType === 'nasabah')
                        required
                    >
                    <span class="account-choice-icon"><i class="bi bi-person-circle" aria-hidden="true"></i></span>
                    <span class="account-choice-copy">
                        <strong>Nasabah</strong>
                        <span>Ajukan setoran sampah, pantau transaksi, dan kelola saldo tabungan Anda.</span>
                    </span>
                    <i class="bi bi-check-circle-fill account-choice-check" aria-hidden="true"></i>
                </label>

                <label class="account-choice {{ $selectedAccountType === 'petugas' ? 'is-selected' : '' }}">
                    <input
                        type="radio"
                        name="account_type_choice"
                        value="petugas"
                        data-account-type-choice
                        @checked($selectedAccountType === 'petugas')
                        required
                    >
                    <span class="account-choice-icon"><i class="bi bi-person-check" aria-hidden="true"></i></span>
                    <span class="account-choice-copy">
                        <strong>Petugas</strong>
                        <span>Bergabung untuk memeriksa dan menimbang sampah yang disetorkan.</span>
                    </span>
                    <i class="bi bi-check-circle-fill account-choice-check" aria-hidden="true"></i>
                </label>
            </div>

            @error('account_type')
                <small class="field-error" aria-live="polite">{{ $message }}</small>
            @enderror

            <button type="button" class="register-next" data-register-next disabled>
                Lanjutkan <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </button>
        </fieldset>

        <fieldset
            class="register-panel"
            data-register-panel="2"
            @if(!$selectedAccountType) hidden disabled @endif
        >
            <legend class="visually-hidden">Lengkapi data akun</legend>

            <div class="petugas-pending-note" data-petugas-registration-note @if($selectedAccountType !== 'petugas') hidden @endif>
                <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
                <span>Registrasi akun Petugas memerlukan persetujuan Administrator sebelum akun dapat digunakan.</span>
            </div>

            <div class="row g-3">
                <div class="col-md-6 auth-field">
                    <label for="register-name">Nama Lengkap</label>
                    <div class="input-wrap">
                        <i class="bi bi-person" aria-hidden="true"></i>
                        <input
                            class="form-control"
                            id="register-name"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="Nama sesuai identitas"
                            autocomplete="name"
                            maxlength="150"
                            required
                            @if($errors->has('name')) aria-invalid="true" aria-describedby="register-name-error" @endif
                        >
                    </div>
                    @error('name')<small class="field-error" id="register-name-error" aria-live="polite">{{ $message }}</small>@enderror
                </div>

                <div class="col-md-6 auth-field">
                    <label for="register-username">Username</label>
                    <div class="input-wrap">
                        <i class="bi bi-at" aria-hidden="true"></i>
                        <input
                            class="form-control"
                            id="register-username"
                            name="username"
                            value="{{ old('username') }}"
                            placeholder="Username untuk login"
                            autocomplete="username"
                            maxlength="50"
                            required
                            @if($errors->has('username')) aria-invalid="true" aria-describedby="register-username-error" @endif
                        >
                    </div>
                    @error('username')<small class="field-error" id="register-username-error" aria-live="polite">{{ $message }}</small>@enderror
                </div>

                <div class="col-md-6 auth-field">
                    <label for="register-email">Email</label>
                    <div class="input-wrap">
                        <i class="bi bi-envelope" aria-hidden="true"></i>
                        <input
                            class="form-control"
                            id="register-email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="nama@email.com"
                            autocomplete="email"
                            maxlength="150"
                            required
                            @if($errors->has('email')) aria-invalid="true" aria-describedby="register-email-error" @endif
                        >
                    </div>
                    @error('email')<small class="field-error" id="register-email-error" aria-live="polite">{{ $message }}</small>@enderror
                </div>

                <div class="col-md-6 auth-field">
                    <label for="register-phone">Nomor Telepon</label>
                    <div class="input-wrap">
                        <i class="bi bi-telephone" aria-hidden="true"></i>
                        <input
                            class="form-control"
                            id="register-phone"
                            type="tel"
                            name="phone"
                            value="{{ old('phone') }}"
                            placeholder="08xxxxxxxxxx"
                            autocomplete="tel"
                            maxlength="20"
                            required
                            @if($errors->has('phone')) aria-invalid="true" aria-describedby="register-phone-error" @endif
                        >
                    </div>
                    @error('phone')<small class="field-error" id="register-phone-error" aria-live="polite">{{ $message }}</small>@enderror
                </div>

                <div class="col-12 auth-field">
                    <label for="register-address">Alamat</label>
                    <div class="input-wrap">
                        <i class="bi bi-geo-alt" aria-hidden="true"></i>
                        <textarea
                            class="form-control auth-textarea"
                            id="register-address"
                            name="address"
                            placeholder="Jalan, kelurahan, kecamatan, kota"
                            autocomplete="street-address"
                            maxlength="1000"
                            rows="2"
                            required
                            @if($errors->has('address')) aria-invalid="true" aria-describedby="register-address-error" @endif
                        >{{ old('address') }}</textarea>
                    </div>
                    @error('address')<small class="field-error" id="register-address-error" aria-live="polite">{{ $message }}</small>@enderror
                </div>

                <div class="col-md-6 auth-field">
                    <label for="register-password">Password</label>
                    <div class="input-wrap">
                        <i class="bi bi-lock" aria-hidden="true"></i>
                        <input
                            class="form-control"
                            id="register-password"
                            type="password"
                            name="password"
                            placeholder="Minimal 8 karakter"
                            autocomplete="new-password"
                            minlength="8"
                            required
                            @if($errors->has('password')) aria-invalid="true" aria-describedby="register-password-error" @endif
                        >
                        <button type="button" class="password-toggle" data-password-toggle data-target="register-password" aria-label="Tampilkan password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                    @error('password')<small class="field-error" id="register-password-error" aria-live="polite">{{ $message }}</small>@enderror
                </div>

                <div class="col-md-6 auth-field">
                    <label for="register-password-confirmation">Konfirmasi Password</label>
                    <div class="input-wrap">
                        <i class="bi bi-lock-fill" aria-hidden="true"></i>
                        <input
                            class="form-control"
                            id="register-password-confirmation"
                            type="password"
                            name="password_confirmation"
                            placeholder="Ulangi password"
                            autocomplete="new-password"
                            minlength="8"
                            required
                        >
                        <button type="button" class="password-toggle" data-password-toggle data-target="register-password-confirmation" aria-label="Tampilkan konfirmasi password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                </div>
            </div>

            <div class="register-actions">
                <button type="button" class="btn btn-outline-success" data-register-back>
                    <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali
                </button>
                <button class="btn-auth" type="submit">
                    <span class="button-label" data-register-submit-label>Daftar</span>
                    <span class="button-spinner" aria-hidden="true"></span>
                </button>
            </div>
        </fieldset>

        <div class="auth-link">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></div>
    </form>
</section>
@endsection
