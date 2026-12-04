@extends('layouts.app')
@section('title', 'Pengajuan Setoran')
@section('header', 'Pengajuan Setoran')

@section('content')
    <div class="page-head request-page-heading">
        <div>
            <span class="page-eyebrow"><i class="bi bi-inbox" aria-hidden="true"></i> Antrean pemeriksaan</span>
            <h2>Pengajuan Setoran</h2>
            <p>Pengajuan yang belum diperiksa dan pemeriksaan yang sedang Anda kerjakan.</p>
        </div>
    </div>

    <section class="card-box p-3" data-motion-reveal>
        <form class="deposit-filter-form" method="get" action="{{ route('petugas.requests.index') }}" aria-label="Filter pengajuan">
            <div class="deposit-filter-field deposit-filter-search">
                <label for="requestSearch">Nasabah atau kode pengajuan</label>
                <input class="form-control" id="requestSearch" type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama atau kode">
            </div>
            <div class="deposit-filter-field">
                <label for="requestDate">Tanggal pengajuan</label>
                <input class="form-control" id="requestDate" type="date" name="date" value="{{ request('date') }}">
            </div>
            <div class="deposit-filter-field">
                <label for="requestStatus">Status</label>
                <select class="form-select" id="requestStatus" name="status">
                    <option value="">Semua status</option>
                    @foreach([
                        \App\Models\DepositRequest::STATUS_WAITING => 'Menunggu Pemeriksaan',
                        \App\Models\DepositRequest::STATUS_REVISION => 'Menunggu Perbaikan',
                        \App\Models\DepositRequest::STATUS_INSPECTING => 'Sedang Diperiksa',
                    ] as $status => $label)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="deposit-filter-actions">
                <button class="btn-green" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Filter</button>
                <a class="btn btn-outline-success" href="{{ route('petugas.requests.index') }}">Reset</a>
            </div>
        </form>

        <div class="dashboard-section-heading">
            <div><h3>Daftar Pengajuan</h3><p>{{ $requests->total() }} pengajuan ditemukan.</p></div>
        </div>
        <div class="table-wrap">
            <table class="table request-table" data-motion-table>
                <thead><tr><th>Kode Pengajuan</th><th>Tanggal</th><th>Nasabah</th><th>Jenis Sampah</th><th>Estimasi Berat</th><th>Status</th><th>Petugas</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse($requests as $depositRequest)
                        <tr>
                            <td><span class="transaction-code">{{ $depositRequest->request_code }}</span></td>
                            <td>{{ $depositRequest->request_date->format('d/m/Y H:i') }}</td>
                            <td><strong>{{ $depositRequest->user->name }}</strong></td>
                            <td>{{ $depositRequest->wasteType->name }}</td>
                            <td>{{ number_format($depositRequest->estimated_weight, 2, ',', '.') }} kg</td>
                            <td><span class="badge-status {{ $depositRequest->statusBadgeClass() }}">{{ $depositRequest->statusLabel() }}</span></td>
                            <td>{{ $depositRequest->inspector?->name ?? 'Belum ditugaskan' }}</td>
                            <td><a class="btn btn-sm btn-outline-success" href="{{ route('petugas.inspections.show', $depositRequest) }}">{{ $depositRequest->status === \App\Models\DepositRequest::STATUS_INSPECTING ? 'Lanjutkan' : 'Periksa' }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="empty-state"><i class="bi bi-clipboard-check" aria-hidden="true"></i><strong>Tidak ada pengajuan yang cocok</strong><span>Pengajuan baru akan muncul setelah Nasabah mengirimkannya.</span></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $requests->links() }}
    </section>
@endsection
