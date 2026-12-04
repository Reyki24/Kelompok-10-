@extends('layouts.app')
@section('title', 'Detail Riwayat Pemeriksaan')
@section('header', 'Detail Riwayat')

@section('content')
    <div class="page-head request-detail-heading">
        <div>
            <span class="page-eyebrow"><i class="bi bi-clock-history" aria-hidden="true"></i> Riwayat pemeriksaan</span>
            <h2>{{ $inspection->depositRequest->request_code }}</h2>
            <p>Diperiksa pada {{ $inspection->inspected_at->format('d/m/Y H:i') }}</p>
        </div>
        <span class="badge-status {{ $inspection->status === \App\Models\DepositRequestInspection::STATUS_APPROVED ? 'request-status-completed' : ($inspection->status === \App\Models\DepositRequestInspection::STATUS_REJECTED ? 'request-status-rejected' : 'request-status-waiting') }}">{{ $inspection->statusLabel() }}</span>
    </div>
    <section class="card-box request-detail-card" data-motion-reveal>
        <div class="request-detail-grid">
            <div class="request-detail-item"><span>Nasabah</span><strong>{{ $inspection->depositRequest->user->name }}</strong></div>
            <div class="request-detail-item"><span>Jenis Diajukan</span><strong>{{ $inspection->depositRequest->wasteType->name }}</strong></div>
            <div class="request-detail-item"><span>Jenis Aktual</span><strong>{{ $inspection->actualWasteType->name }}</strong></div>
            <div class="request-detail-item"><span>Estimasi Berat Nasabah</span><strong>{{ number_format($inspection->depositRequest->estimated_weight, 2, ',', '.') }} kg</strong></div>
            <div class="request-detail-item"><span>Berat Aktual</span><strong>{{ number_format($inspection->actual_weight, 2, ',', '.') }} kg</strong></div>
            <div class="request-detail-item"><span>Harga Aktual</span><strong>Rp {{ number_format($inspection->actual_price_per_kg, 0, ',', '.') }}/kg</strong></div>
            <div class="request-detail-item"><span>Estimasi Nilai Setoran</span><strong>Rp {{ number_format($inspection->actual_total, 0, ',', '.') }}</strong></div>
            <div class="request-detail-item"><span>Mulai Diperiksa</span><strong>{{ $inspection->inspection_started_at->format('d/m/Y H:i') }}</strong></div>
            <div class="request-detail-item request-detail-note"><span>Catatan Pemeriksaan</span><p>{{ $inspection->inspection_note ?: 'Tidak ada catatan.' }}</p></div>
            <div class="request-detail-item"><span>Verifikasi Admin</span><strong>{{ $inspection->verifier?->name ?? 'Belum diverifikasi' }}</strong></div>
            <div class="request-detail-item"><span>Waktu Verifikasi</span><strong>{{ $inspection->verified_at?->format('d/m/Y H:i') ?? 'Menunggu' }}</strong></div>
            <div class="request-detail-item request-detail-note"><span>Catatan Admin</span><p>{{ $inspection->rejection_reason ?: ($inspection->admin_note ?: 'Belum ada catatan Admin.') }}</p></div>
        </div>
        <div class="request-detail-actions">
            <a class="btn btn-light" href="{{ route('petugas.history.index') }}">Kembali ke Riwayat</a>
            <a class="btn btn-outline-success" href="{{ route('petugas.requests.index') }}">Daftar Pengajuan</a>
        </div>
    </section>
@endsection
