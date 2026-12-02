@extends('layouts.app')
@section('title', 'Dashboard Nasabah')
@section('header', 'Dashboard')

@section('content')
    <div class="page-head dashboard-page-head">
        <div class="page-heading">
            <span class="page-eyebrow"><i class="bi bi-leaf" aria-hidden="true"></i> Ringkasan tabungan</span>
            <h2>Halo, {{ $user->name }}</h2>
            <p>Lihat perkembangan tabungan dan aktivitas daur ulang Anda.</p>
        </div>
        <a class="btn-green" href="{{ route('nasabah.deposit-requests.create') }}">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Ajukan Setoran
        </a>
    </div>

    <div class="stat-grid">
        <div class="stat-card" data-motion-reveal>
            <div class="stat-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></div>
            <div>
                <span>Saldo Tabungan</span>
                <strong data-count-up data-count-target="{{ $user->balance }}" data-count-prefix="Rp ">Rp {{ number_format($user->balance, 0, ',', '.') }}</strong>
            </div>
        </div>
        <div class="stat-card" data-motion-reveal>
            <div class="stat-icon"><i class="bi bi-arrow-down-left-circle" aria-hidden="true"></i></div>
            <div><span>Total Setoran</span><strong data-count-up data-count-target="{{ $totalSetoran }}">{{ $totalSetoran }}</strong></div>
        </div>
        <div class="stat-card" data-motion-reveal>
            <div class="stat-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></div>
            <div>
                <span>Total Berat Sampah</span>
                <strong data-count-up data-count-target="{{ $totalBerat }}" data-count-decimals="2" data-count-suffix=" kg">{{ number_format($totalBerat, 2) }} kg</strong>
            </div>
        </div>
        <div class="stat-card" data-motion-reveal>
            <div class="stat-icon"><i class="bi bi-cash-stack" aria-hidden="true"></i></div>
            <div>
                <span>Nilai Setoran</span>
                <strong data-count-up data-count-target="{{ $totalNilai }}" data-count-prefix="Rp ">Rp {{ number_format($totalNilai, 0, ',', '.') }}</strong>
            </div>
        </div>
    </div>

    <section class="card-box p-3 dashboard-table-card" data-motion-reveal aria-labelledby="recentDepositTitle">
        <div class="dashboard-section-heading">
            <div>
                <h3 id="recentDepositTitle">Setoran Resmi Terbaru</h3>
                <p>Transaksi yang telah diverifikasi admin dan masuk ke saldo Anda.</p>
            </div>
            <a href="{{ route('nasabah.deposits') }}">Lihat riwayat <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="table-wrap">
            <table class="table" data-motion-table>
                <thead>
                    <tr><th>Tanggal</th><th>Jenis Sampah</th><th>Berat</th><th>Total</th></tr>
                </thead>
                <tbody>
                    @forelse($recent as $d)
                        <tr>
                            <td>{{ $d->transaction_date->format('d/m/Y') }}</td>
                            <td>{{ $d->wasteType->name }}</td>
                            <td>{{ number_format($d->weight, 2) }} kg</td>
                            <td>Rp {{ number_format($d->total_amount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="empty-state">
                                    <i class="bi bi-recycle" aria-hidden="true"></i>
                                    <strong>Belum ada setoran resmi</strong>
                                    <span>Setoran akan muncul setelah admin menyelesaikan verifikasi.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card-box p-3 dashboard-table-card" data-motion-reveal aria-labelledby="depositRequestHistoryTitle">
        <div class="dashboard-section-heading">
            <div>
                <h3 id="depositRequestHistoryTitle">Riwayat Pengajuan</h3>
                <p>Pantau status pengajuan setoran dan catatan dari admin.</p>
            </div>
            <a href="{{ route('nasabah.deposit-requests.index') }}">Semua pengajuan <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="table-wrap">
            <table class="table" data-motion-table>
                <thead>
                    <tr><th>Kode Pengajuan</th><th>Tanggal</th><th>Jenis Sampah</th><th>Estimasi Berat</th><th>Estimasi Total</th><th>Status</th><th>Catatan Admin</th><th>Detail</th></tr>
                </thead>
                <tbody>
                    @forelse($recentDepositRequests as $depositRequest)
                        <tr>
                            <td><span class="transaction-code">{{ $depositRequest->request_code }}</span></td>
                            <td>{{ $depositRequest->request_date->format('d/m/Y H:i') }}</td>
                            <td>{{ $depositRequest->wasteType->name }}</td>
                            <td>{{ number_format($depositRequest->estimated_weight, 2, ',', '.') }} kg</td>
                            <td>Rp {{ number_format($depositRequest->estimated_total, 0, ',', '.') }}</td>
                            <td><span class="badge-status {{ $depositRequest->statusBadgeClass() }}">{{ $depositRequest->statusLabel() }}</span></td>
                            <td>{{ $depositRequest->admin_note ?: 'Belum ada catatan' }}</td>
                            <td>
                                <a class="btn btn-sm btn-outline-success" href="{{ route('nasabah.deposit-requests.show', $depositRequest) }}">Detail</a>
                                @if($depositRequest->status === \App\Models\DepositRequest::STATUS_REVISION)
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('nasabah.deposit-requests.edit', $depositRequest) }}">Edit</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="empty-state">
                                    <i class="bi bi-send-check" aria-hidden="true"></i>
                                    <strong>Belum ada pengajuan setoran</strong>
                                    <span>Ajukan setoran untuk memulai proses verifikasi.</span>
                                    <a class="btn-green" href="{{ route('nasabah.deposit-requests.create') }}">Ajukan Setoran</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
