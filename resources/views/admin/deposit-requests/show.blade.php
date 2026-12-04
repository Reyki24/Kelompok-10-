@extends('layouts.app')
@section('title', 'Verifikasi Pengajuan Setoran')
@section('header', 'Detail Verifikasi')

@section('content')
    <div class="page-head request-detail-heading">
        <div>
            <span class="page-eyebrow"><i class="bi bi-clipboard2-check" aria-hidden="true"></i> Verifikasi setoran</span>
            <h2>{{ $depositRequest->request_code }}</h2>
            <p>Diajukan pada {{ $depositRequest->request_date->format('d/m/Y H:i') }}</p>
        </div>
        <span class="badge-status {{ $depositRequest->statusBadgeClass() }}">{{ $depositRequest->statusLabel() }}</span>
    </div>

    <section class="card-box request-detail-card mb-3" data-motion-reveal>
        <h3>Informasi Nasabah dan Pengajuan</h3>
        <div class="request-detail-grid">
            <div class="request-detail-item"><span>Nama Nasabah</span><strong>{{ $depositRequest->user->name }}</strong></div>
            <div class="request-detail-item"><span>ID Nasabah</span><strong>{{ $depositRequest->user_id }}</strong></div>
            <div class="request-detail-item"><span>Jenis Sampah</span><strong>{{ $depositRequest->wasteType->name }}</strong></div>
            <div class="request-detail-item"><span>Harga per Kg Saat Diajukan</span><strong>Rp {{ number_format($depositRequest->price_per_kg, 0, ',', '.') }}</strong></div>
            <div class="request-detail-item"><span>Estimasi Berat</span><strong>{{ number_format($depositRequest->estimated_weight, 2, ',', '.') }} kg</strong></div>
            <div class="request-detail-item"><span>Estimasi Total</span><strong>Rp {{ number_format($depositRequest->estimated_total, 0, ',', '.') }}</strong></div>
            <div class="request-detail-item request-detail-note"><span>Catatan Nasabah</span><p>{{ $depositRequest->customer_note ?: 'Tidak ada catatan.' }}</p></div>
            <div class="request-detail-item request-detail-note"><span>Catatan Admin</span><p>{{ $depositRequest->admin_note ?: 'Belum ada catatan.' }}</p></div>
            @if($depositRequest->rejection_reason)
                <div class="request-detail-item request-detail-note"><span>Alasan Penolakan</span><p>{{ $depositRequest->rejection_reason }}</p></div>
            @endif
        </div>
    </section>

    @if($latestInspection)
        <section class="card-box request-detail-card mb-3" data-motion-reveal>
            <h3>Hasil Pemeriksaan Petugas</h3>
            <div class="request-detail-grid">
                <div class="request-detail-item"><span>Petugas Pemeriksa</span><strong>{{ $latestInspection->inspector->name }}</strong></div>
                <div class="request-detail-item"><span>Mulai Diperiksa</span><strong>{{ $latestInspection->inspection_started_at->format('d/m/Y H:i') }}</strong></div>
                <div class="request-detail-item"><span>Waktu Hasil Dikirim</span><strong>{{ $latestInspection->inspected_at->format('d/m/Y H:i') }}</strong></div>
                <div class="request-detail-item"><span>Jenis Sampah Aktual</span><strong>{{ $latestInspection->actualWasteType->name }}</strong></div>
                <div class="request-detail-item"><span>Berat Aktual</span><strong>{{ number_format($latestInspection->actual_weight, 2, ',', '.') }} kg</strong></div>
                <div class="request-detail-item"><span>Harga Aktual per Kg</span><strong>Rp {{ number_format($latestInspection->actual_price_per_kg, 0, ',', '.') }}</strong></div>
                <div class="request-detail-item"><span>Estimasi Nilai Setoran</span><strong>Rp {{ number_format($latestInspection->actual_total, 0, ',', '.') }}</strong></div>
                <div class="request-detail-item request-detail-note"><span>Catatan Pemeriksaan</span><p>{{ $latestInspection->inspection_note ?: 'Tidak ada catatan.' }}</p></div>
                <div class="request-detail-item"><span>Admin Pemeriksa Akhir</span><strong>{{ $latestInspection->verifier?->name ?? 'Belum diverifikasi' }}</strong></div>
                <div class="request-detail-item"><span>Waktu Verifikasi Akhir</span><strong>{{ $latestInspection->verified_at?->format('d/m/Y H:i') ?? 'Menunggu' }}</strong></div>
                <div class="request-detail-item"><span>Kode Transaksi</span><strong>{{ $depositRequest->deposit?->transaction_code ?? 'Belum dicatat' }}</strong></div>
            </div>
        </section>
    @endif

    @if($depositRequest->canBeReviewed())
        <section class="card-box request-form-card mb-3" id="verification-form" data-motion-reveal>
            <div class="dashboard-section-heading">
                <div>
                    <h3>Formulir Verifikasi</h3>
                    <p>Periksa hasil yang dikirim Petugas. Saldo hanya bertambah setelah Anda menyetujui hasil ini.</p>
                </div>
            </div>
            <form id="approveDepositRequestForm" method="post" action="{{ route('admin.deposit-requests.approve', $depositRequest) }}" data-loading-form>
                @csrf
                <div class="request-form-grid">
                    <div class="request-form-field request-form-field-wide">
                        <label for="approvalNote">Catatan Verifikasi Admin</label>
                        <textarea class="form-control" id="approvalNote" name="admin_note" rows="3" maxlength="1000">{{ old('admin_note') }}</textarea>
                        @error('admin_note')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="request-form-actions">
                    <a class="btn btn-light" href="{{ route('admin.deposit-requests.index') }}">Kembali</a>
                    <button type="button" class="btn-green" data-bs-toggle="modal" data-bs-target="#confirmApproval">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i> Setujui Setoran
                    </button>
                </div>
            </form>
        </section>

        <div class="row g-3">
            <div class="col-md-6">
                <section class="card-box request-form-card h-100" data-motion-reveal>
                    <h3>Minta Revisi</h3>
                    <p class="text-secondary">Nasabah dapat memperbaiki pengajuan setelah menerima catatan.</p>
                    <form method="post" action="{{ route('admin.deposit-requests.revision', $depositRequest) }}" data-loading-form>
                        @csrf
                        <label class="form-label" for="revisionNote">Catatan revisi <span class="text-danger">*</span></label>
                        <textarea class="form-control mb-3" id="revisionNote" name="admin_note" rows="3" maxlength="1000" required></textarea>
                        @error('admin_note')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        <button type="submit" class="btn btn-outline-primary motion-submit">
                            <span class="button-label">Kirim Permintaan Revisi</span>
                            <span class="button-spinner" aria-hidden="true"></span>
                        </button>
                    </form>
                </section>
            </div>
            <div class="col-md-6">
                <section class="card-box request-form-card h-100" data-motion-reveal>
                    <h3>Tolak Pengajuan</h3>
                    <p class="text-secondary">Alasan penolakan wajib disampaikan kepada nasabah.</p>
                    <form method="post" action="{{ route('admin.deposit-requests.reject', $depositRequest) }}" data-loading-form>
                        @csrf
                        <label class="form-label" for="rejectionReason">Alasan penolakan <span class="text-danger">*</span></label>
                        <textarea class="form-control mb-3" id="rejectionReason" name="rejection_reason" rows="3" maxlength="1000" required></textarea>
                        @error('rejection_reason')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        <button type="submit" class="btn btn-outline-danger motion-submit">
                            <span class="button-label">Tolak Pengajuan</span>
                            <span class="button-spinner" aria-hidden="true"></span>
                        </button>
                    </form>
                </section>
            </div>
        </div>

        <div class="modal fade" id="confirmApproval" tabindex="-1" aria-labelledby="confirmApprovalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="confirmApprovalLabel">Konfirmasi Setoran</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        Setujui berat dan harga aktual ini? Transaksi resmi akan dibuat dan saldo nasabah bertambah setelah konfirmasi.
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Periksa Kembali</button>
                        <button type="submit" class="btn-green motion-submit" form="approveDepositRequestForm">
                            <span class="button-label">Ya, Setujui dan Catat</span>
                            <span class="button-spinner" aria-hidden="true"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if(!$depositRequest->canBeReviewed())
        <div class="request-detail-actions">
            <a class="btn btn-light" href="{{ route('admin.deposit-requests.index') }}">Kembali ke Daftar Verifikasi</a>
        </div>
    @endif
@endsection
