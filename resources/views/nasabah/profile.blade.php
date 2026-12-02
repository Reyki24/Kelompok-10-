@extends('layouts.app')
@section('title', 'Profil Nasabah')
@section('header', 'Profil')

@section('content')
    <div class="page-head">
        <h2>Profil Nasabah</h2>
    </div>

    <section class="card-box profile-card" aria-label="Pengaturan profil nasabah">
        <div class="profile-layout">
            <aside class="profile-summary">
                <div class="profile-avatar">
                    <img
                        @if ($user->profile_photo)
                            src="{{ asset('storage/'.$user->profile_photo) }}"
                        @endif
                        data-original-src="{{ $user->profile_photo ? asset('storage/'.$user->profile_photo) : '' }}"
                        data-profile-photo-preview
                        alt="Foto profil {{ $user->name }}"
                        @if (! $user->profile_photo) hidden @endif
                    >
                    <span class="profile-avatar-placeholder" data-profile-photo-fallback @if ($user->profile_photo) hidden @endif>
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </span>
                </div>

                <div class="profile-summary-copy">
                    <h3 class="profile-name">{{ $user->name }}</h3>
                    <p class="profile-joined">
                        <i class="bi bi-calendar3" aria-hidden="true"></i>
                        <span>Bergabung {{ $user->created_at->format('d M Y') }}</span>
                    </p>
                </div>

                <label class="profile-photo-quick-action" for="profilePhotoInput">
                    <i class="bi bi-camera" aria-hidden="true"></i>
                    <span>{{ $user->profile_photo ? 'Ganti Foto' : 'Pilih Foto' }}</span>
                </label>
            </aside>

            <form class="profile-form" method="post" action="{{ route('nasabah.profile.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="profile-form-grid">
                    <div class="profile-form-field">
                        <label class="form-label" for="name">Nama Lengkap</label>
                        <input class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required>
                    </div>
                    <div class="profile-form-field">
                        <label class="form-label" for="username">Username</label>
                        <input class="form-control" id="username" name="username" value="{{ old('username', $user->username) }}" autocomplete="username" required>
                    </div>
                    <div class="profile-form-field">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control" id="email" type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" required>
                    </div>
                    <div class="profile-form-field">
                        <label class="form-label" for="phone">No. HP</label>
                        <input class="form-control" id="phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" autocomplete="tel" inputmode="tel" required>
                    </div>
                    <div class="profile-form-field">
                        <label class="form-label" for="password">Password Baru</label>
                        <input class="form-control" id="password" type="password" name="password" autocomplete="new-password">
                    </div>
                    <div class="profile-form-field">
                        <label class="form-label" for="password_confirmation">Konfirmasi Password</label>
                        <input class="form-control" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password">
                    </div>
                    <div class="profile-form-field profile-form-field-wide">
                        <label class="form-label" for="profilePhotoInput">Foto Profil</label>
                        <input
                            class="form-control @error('profile_photo') is-invalid @enderror"
                            id="profilePhotoInput"
                            type="file"
                            name="profile_photo"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            aria-describedby="profilePhotoHelp"
                            data-profile-photo-input
                        >
                        <div class="form-text" id="profilePhotoHelp">
                            Pilih JPG, PNG, atau WEBP, maksimal 2 MB. Pratinjau akan tampil sebelum disimpan.
                        </div>
                        <div class="form-text" data-profile-photo-filename aria-live="polite">
                            Belum ada foto baru yang dipilih.
                        </div>
                        @error('profile_photo')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <button class="btn-green profile-save-button" type="submit">
                    <i class="bi bi-floppy" aria-hidden="true"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </form>
        </div>
    </section>
@endsection
