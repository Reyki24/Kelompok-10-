@extends('layouts.app')
@section('title', 'Dashboard Petugas')
@section('header', 'Dashboard')

@section('content')
    <div class="page-head dashboard-page-head">
        <div class="page-heading">
            <span class="page-eyebrow"><i class="bi bi-clipboard2-check" aria-hidden="true"></i> Operasional pemeriksaan</span>
            <h2>Dashboard Petugas</h2>
            <p>Kelola pemeriksaan setoran dan pantau hasil yang dikirim ke Admin.</p>
        </div>
        <a class="btn-green" href="{{ route('petugas.requests.index') }}">
            <i class="bi bi-arrow-up-right" aria-hidden="true"></i> Buka Pengajuan
        </a>
    </div>

    <div class="stat-grid">
        <div class="stat-card" data-motion-reveal>
            <div class="stat-icon"><i class="bi bi-inbox" aria-hidden="true"></i></div>
            <div><span>Menunggu Pemeriksaan</span><strong>{{ number_format($waitingCount) }}</strong><small class="stat-caption">Pengajuan tersedia di antrean</small></div>
        </div>
        <div class="stat-card" data-motion-reveal>
            <div class="stat-icon"><i class="bi bi-hourglass-split" aria-hidden="true"></i></div>
            <div><span>Sedang Anda Periksa</span><strong>{{ number_format($assignedCount) }}</strong><small class="stat-caption">Pemeriksaan yang belum dikirim</small></div>
        </div>
        <div class="stat-card" data-motion-reveal>
            <div class="stat-icon"><i class="bi bi-send-check" aria-hidden="true"></i></div>
            <div><span>Menunggu Verifikasi Admin</span><strong>{{ number_format($pendingAdminCount) }}</strong><small class="stat-caption">Hasil pemeriksaan Anda</small></div>
        </div>
        <div class="stat-card" data-motion-reveal>
            <div class="stat-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></div>
            <div><span>Total Pemeriksaan Terkirim</span><strong>{{ number_format($completedCount) }}</strong><small class="stat-caption">Termasuk riwayat pemeriksaan</small></div>
        </div>
    </div>

    <section class="card-box p-3 mb-3" data-motion-reveal>
        <div class="dashboard-section-heading">
            <div><h3>Antrean Pemeriksaan</h3><p>Pengajuan baru dan revisi dari Nasabah.</p></div>
            <a href="{{ route('petugas.requests.index') }}">Semua pengajuan <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="table-wrap">
            <table class="table" data-motion-table>
                <thead><tr><th>Kode Pengajuan</th><th>Tanggal</th><th>Nasabah</th><th>Jenis Sampah</th><th>Estimasi Berat</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse($recentRequests as $depositRequest)
                        <tr>
                            <td><span class="transaction-code">{{ $depositRequest->request_code }}</span></td>
                            <td>{{ $depositRequest->request_date->format('d/m/Y H:i') }}</td>
                            <td>{{ $depositRequest->user->name }}</td>
                            <td>{{ $depositRequest->wasteType->name }}</td>
                            <td>{{ number_format($depositRequest->estimated_weight, 2, ',', '.') }} kg</td>
                            <td><span class="badge-status {{ $depositRequest->statusBadgeClass() }}">{{ $depositRequest->statusLabel() }}</span></td>
                            <td><a class="btn btn-sm btn-outline-success" href="{{ route('petugas.inspections.show', $depositRequest) }}">Periksa</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty-state"><i class="bi bi-clipboard-check" aria-hidden="true"></i><strong>Antrean pemeriksaan kosong</strong><span>Pengajuan yang masuk akan ditampilkan di sini.</span></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card-box p-3" data-motion-reveal>
        <div class="dashboard-section-heading">
            <div><h3>Pemeriksaan Terakhir</h3><p>Riwayat hasil yang sudah dikirim oleh Anda.</p></div>
            <a href="{{ route('petugas.history.index') }}">Riwayat lengkap <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="table-wrap">
            <table class="table" data-motion-table>
                <thead><tr><th>Kode Pengajuan</th><th>Tanggal Pemeriksaan</th><th>Nasabah</th><th>Berat Aktual</th><th>Total Estimasi</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse($recentInspections as $inspection)
                        <tr>
                            <td><span class="transaction-code">{{ $inspection->depositRequest->request_code }}</span></td>
                            <td>{{ $inspection->inspected_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $inspection->depositRequest->user->name }}</td>
                            <td>{{ number_format($inspection->actual_weight, 2, ',', '.') }} kg</td>
                            <td>Rp {{ number_format($inspection->actual_total, 0, ',', '.') }}</td>
                            <td><span class="badge-status {{ $inspection->status === \App\Models\DepositRequestInspection::STATUS_APPROVED ? 'request-status-completed' : ($inspection->status === \App\Models\DepositRequestInspection::STATUS_REJECTED ? 'request-status-rejected' : 'request-status-waiting') }}">{{ $inspection->statusLabel() }}</span></td>
                            <td><a class="btn btn-sm btn-outline-success" href="{{ route('petugas.history.show', $inspection) }}">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty-state"><i class="bi bi-clock-history" aria-hidden="true"></i><strong>Belum ada pemeriksaan terkirim</strong><span>Hasil pemeriksaan akan tercatat di sini.</span></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
