@extends('layouts.app')
@section('title', 'Detail Pengajuan Setoran')
@section('header', 'Detail Pengajuan')

@section('content')
    <div class="page-head request-detail-heading">
        <div>
            <span class="page-eyebrow"><i class="bi bi-receipt" aria-hidden="true"></i> Detail pengajuan</span>
            <h2>{{ $depositRequest->request_code }}</h2>
            <p>Diajukan pada {{ $depositRequest->request_date->format('d/m/Y H:i') }}</p>
        </div>
        <span class="badge-status {{ $depositRequest->statusBadgeClass() }}">{{ $depositRequest->statusLabel() }}</span>
    </div>

    <section class="card-box request-detail-card" data-motion-reveal>
        <div class="request-detail-grid">
            <div class="request-detail-item"><span>Nama Nasabah</span><strong>{{ $depositRequest->user->name }}</strong></div>
            <div class="request-detail-item"><span>ID Nasabah</span><strong>{{ $depositRequest->user_id }}</strong></div>
            <div class="request-detail-item"><span>Jenis Sampah</span><strong>{{ $depositRequest->wasteType->name }}</strong></div>
            <div class="request-detail-item"><span>Harga per Kg Saat Diajukan</span><strong>Rp {{ number_format($depositRequest->price_per_kg, 0, ',', '.') }}</strong></div>
            <div class="request-detail-item"><span>Estimasi Berat</span><strong>{{ number_format($depositRequest->estimated_weight, 2, ',', '.') }} kg</strong></div>
            <div class="request-detail-item"><span>Estimasi Total</span><strong>Rp {{ number_format($depositRequest->estimated_total, 0, ',', '.') }}</strong></div>
            <div class="request-detail-item request-detail-note"><span>Catatan Nasabah</span><p>{{ $depositRequest->customer_note ?: 'Tidak ada catatan.' }}</p></div>
            <div class="request-detail-item request-detail-note"><span>Catatan Admin</span><p>{{ $depositRequest->admin_note ?: 'Belum ada catatan dari admin.' }}</p></div>

            @if($latestInspection)
                <div class="request-detail-item"><span>Petugas Pemeriksa</span><strong>{{ $latestInspection->inspector->name }}</strong></div>
                <div class="request-detail-item"><span>Waktu Pemeriksaan</span><strong>{{ $latestInspection->inspected_at->format('d/m/Y H:i') }}</strong></div>
                <div class="request-detail-item"><span>Jenis Sampah Aktual</span><strong>{{ $latestInspection->actualWasteType->name }}</strong></div>
                <div class="request-detail-item"><span>Berat Aktual</span><strong>{{ number_format($latestInspection->actual_weight, 2, ',', '.') }} kg</strong></div>
                <div class="request-detail-item"><span>Harga Aktual per Kg</span><strong>Rp {{ number_format($latestInspection->actual_price_per_kg, 0, ',', '.') }}</strong></div>
                <div class="request-detail-item"><span>Estimasi Nilai Setoran</span><strong>Rp {{ number_format($latestInspection->actual_total, 0, ',', '.') }}</strong></div>
                <div class="request-detail-item request-detail-note"><span>Catatan Pemeriksaan Petugas</span><p>{{ $latestInspection->inspection_note ?: 'Tidak ada catatan.' }}</p></div>
                <div class="request-detail-item"><span>Admin Verifikator</span><strong>{{ $latestInspection->verifier?->name ?? 'Menunggu verifikasi Admin' }}</strong></div>
                <div class="request-detail-item"><span>Waktu Verifikasi</span><strong>{{ $latestInspection->verified_at?->format('d/m/Y H:i') ?? 'Menunggu' }}</strong></div>
                <div class="request-detail-item request-detail-note"><span>Alasan Penolakan</span><p>{{ $latestInspection->rejection_reason ?: '—' }}</p></div>
                <div class="request-detail-item"><span>Kode Transaksi</span><strong>{{ $depositRequest->deposit?->transaction_code ?? 'Tidak tersedia' }}</strong></div>
            @endif

            @if($depositRequest->verified_at)
                <div class="request-detail-item"><span>Diverifikasi oleh</span><strong>{{ $depositRequest->verifier?->name ?? 'Admin' }}</strong></div>
                <div class="request-detail-item"><span>Tanggal Verifikasi</span><strong>{{ $depositRequest->verified_at->format('d/m/Y H:i') }}</strong></div>
            @endif
        </div>

        <div class="request-detail-actions">
            <a class="btn btn-light" href="{{ route('nasabah.deposit-requests.index') }}">Kembali ke Riwayat</a>
            @if($depositRequest->status === \App\Models\DepositRequest::STATUS_REVISION)
                <a class="btn-green" href="{{ route('nasabah.deposit-requests.edit', $depositRequest) }}">Edit Pengajuan</a>
            @endif
        </div>
    </section>
@endsection
