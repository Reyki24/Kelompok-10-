@extends('layouts.app')
@section('title', 'Pengajuan Setoran')
@section('header', 'Pengajuan Setoran')

@section('content')
    <div class="page-head request-page-heading">
        <div>
            <span class="page-eyebrow"><i class="bi bi-send-check" aria-hidden="true"></i> Setoran sampah</span>
            <h2>Pengajuan Setoran</h2>
            <p>Kirim estimasi setoran dan pantau pemeriksaan Petugas hingga keputusan Admin.</p>
        </div>
        <a class="btn-green" href="{{ route('nasabah.deposit-requests.create') }}">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Ajukan Setoran
        </a>
    </div>

    <section class="card-box p-3" data-motion-reveal>
        <div class="dashboard-section-heading">
            <div>
                <h3>Riwayat Pengajuan</h3>
                <p>Saldo hanya bertambah setelah Admin menyetujui hasil pemeriksaan.</p>
            </div>
            <span class="deposit-result-count">{{ $depositRequests->total() }} pengajuan</span>
        </div>

        <div class="table-wrap">
            <table class="table request-table" data-motion-table>
                <thead>
                    <tr>
                        <th scope="col">Kode Pengajuan</th>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Jenis Sampah</th>
                        <th scope="col">Estimasi Berat</th>
                        <th scope="col">Estimasi Total</th>
                        <th scope="col">Status</th>
                        <th scope="col">Catatan Admin</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($depositRequests as $depositRequest)
                        <tr>
                            <td><span class="transaction-code">{{ $depositRequest->request_code }}</span></td>
                            <td>{{ $depositRequest->request_date->format('d/m/Y H:i') }}</td>
                            <td>{{ $depositRequest->wasteType->name }}</td>
                            <td>{{ number_format($depositRequest->estimated_weight, 2, ',', '.') }} kg</td>
                            <td>Rp {{ number_format($depositRequest->estimated_total, 0, ',', '.') }}</td>
                            <td><span class="badge-status {{ $depositRequest->statusBadgeClass() }}">{{ $depositRequest->statusLabel() }}</span></td>
                            <td>{{ $depositRequest->admin_note ?: 'Belum ada catatan' }}</td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-sm btn-outline-success" href="{{ route('nasabah.deposit-requests.show', $depositRequest) }}">Detail</a>
                                    @if($depositRequest->status === \App\Models\DepositRequest::STATUS_REVISION)
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('nasabah.deposit-requests.edit', $depositRequest) }}">Edit</a>
                                    @endif
                                </div>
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

        {{ $depositRequests->links() }}
    </section>
@endsection
