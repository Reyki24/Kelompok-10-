@extends('layouts.app')
@section('title', 'Detail Petugas')
@section('header', 'Detail Petugas')

@section('content')
@php
    $statusLabel = match ($user->status) {
        \App\Models\User::STATUS_ACTIVE => 'Aktif',
        \App\Models\User::STATUS_INACTIVE => 'Nonaktif',
        \App\Models\User::STATUS_PENDING_APPROVAL => 'Menunggu Persetujuan',
        \App\Models\User::STATUS_REJECTED => 'Ditolak',
        default => ucfirst($user->status),
    };
@endphp

<div class="page-head">
    <div>
        <h2>Detail Pendaftaran Petugas</h2>
        <p>Periksa data pendaftar sebelum menyetujui atau menolak akun.</p>
    </div>
    <a class="btn btn-outline-success" href="{{ route('admin.petugas') }}">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke daftar
    </a>
</div>

<section class="card-box p-3 p-md-4" data-motion-reveal>
    @if($errors->any())
        <div class="alert alert-danger" role="alert" aria-live="polite">{{ $errors->first() }}</div>
    @endif

    <div class="staff-detail-grid">
        <div>
            <span class="staff-detail-label">Nama Petugas</span>
            <strong>{{ $user->name }}</strong>
        </div>
        <div>
            <span class="staff-detail-label">Username</span>
            <strong>{{ $user->username }}</strong>
        </div>
        <div>
            <span class="staff-detail-label">Email</span>
            <strong>{{ $user->email }}</strong>
        </div>
        <div>
            <span class="staff-detail-label">Nomor Telepon</span>
            <strong>{{ $user->phone ?: '—' }}</strong>
        </div>
        <div>
            <span class="staff-detail-label">Alamat</span>
            <strong>{{ $user->address ?: '—' }}</strong>
        </div>
        <div>
            <span class="staff-detail-label">Tanggal Registrasi</span>
            <strong>{{ $user->created_at?->format('d/m/Y H:i') ?: '—' }}</strong>
        </div>
        <div>
            <span class="staff-detail-label">Status Akun</span>
            <span class="badge-status {{ $user->status === \App\Models\User::STATUS_ACTIVE ? 'bg-success-soft' : ($user->status === \App\Models\User::STATUS_PENDING_APPROVAL ? 'bg-warning-soft' : 'bg-danger-soft') }}">
                {{ $statusLabel }}
            </span>
        </div>
    </div>

    @if($user->status === \App\Models\User::STATUS_REJECTED && $user->petugas_rejection_reason)
        <div class="staff-rejection-reason">
            <strong>Alasan penolakan</strong>
            <p>{{ $user->petugas_rejection_reason }}</p>
        </div>
    @endif

    @if($user->status === \App\Models\User::STATUS_PENDING_APPROVAL)
        <div class="staff-review-actions">
            <form method="post" action="{{ route('admin.petugas.approve', $user) }}" data-loading-form>
                @csrf
                <button class="btn-green motion-submit" type="submit">
                    <span class="button-label"><i class="bi bi-check-circle" aria-hidden="true"></i> Setujui Pendaftaran</span>
                    <span class="button-spinner" aria-hidden="true"></span>
                </button>
            </form>

            <form method="post" action="{{ route('admin.petugas.reject', $user) }}" data-loading-form>
                @csrf
                <label class="form-label" for="rejection-reason">Alasan penolakan</label>
                <textarea class="form-control" id="rejection-reason" name="reason" rows="3" maxlength="1000" required>{{ old('reason') }}</textarea>
                @error('reason')<small class="field-error" aria-live="polite">{{ $message }}</small>@enderror
                <button class="btn btn-outline-danger mt-2" type="submit">
                    <i class="bi bi-x-circle" aria-hidden="true"></i> Tolak Pendaftaran
                </button>
            </form>
        </div>
    @endif
</section>
@endsection
