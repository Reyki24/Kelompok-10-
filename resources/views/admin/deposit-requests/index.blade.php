@extends('layouts.app')
@section('title', 'Verifikasi Setoran')
@section('header', 'Verifikasi Setoran')

@section('content')
    <div class="page-head request-page-heading">
        <div>
            <span class="page-eyebrow"><i class="bi bi-clipboard2-check" aria-hidden="true"></i> Pemeriksaan nasabah</span>
            <h2>Verifikasi Setoran</h2>
            <p>Tinjau hasil pemeriksaan Petugas sebelum membuat transaksi resmi dan menambah saldo nasabah.</p>
        </div>
    </div>

    <section class="card-box p-3" data-motion-reveal>
        <form class="deposit-filter-form" method="get" action="{{ route('admin.deposit-requests.index') }}" aria-label="Filter pengajuan setoran">
            <div class="deposit-filter-field deposit-filter-search">
                <label for="requestSearch">Nasabah atau kode pengajuan</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input
                        class="form-control"
                        id="requestSearch"
                        type="search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Nama nasabah atau kode"
                    >
                </div>
            </div>
            <div class="deposit-filter-field">
                <label for="requestDateFilter">Tanggal pengajuan</label>
                <input class="form-control" id="requestDateFilter" type="date" name="date" value="{{ request('date') }}">
            </div>
            <div class="deposit-filter-field">
                <label for="requestStatusFilter">Status</label>
                <select class="form-select" id="requestStatusFilter" name="status">
                    <option value="">Semua status</option>
                    @foreach([
                        \App\Models\DepositRequest::STATUS_WAITING => 'Menunggu Pemeriksaan Petugas',
                        \App\Models\DepositRequest::STATUS_REVISION => 'Menunggu Perbaikan Nasabah',
                        \App\Models\DepositRequest::STATUS_INSPECTING => 'Sedang Diperiksa Petugas',
                        \App\Models\DepositRequest::STATUS_PENDING_ADMIN => 'Menunggu Verifikasi Admin',
                        \App\Models\DepositRequest::STATUS_APPROVED => 'Disetujui',
                        \App\Models\DepositRequest::STATUS_REJECTED => 'Ditolak',
                        \App\Models\DepositRequest::STATUS_COMPLETED => 'Selesai',
                    ] as $status => $label)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="deposit-filter-actions">
                <button type="submit" class="btn-green"><i class="bi bi-funnel" aria-hidden="true"></i> Filter</button>
                <a class="btn btn-outline-success" href="{{ route('admin.deposit-requests.index') }}">
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Reset
                </a>
            </div>
        </form>

        <div class="deposit-workspace-head">
            <div>
                <h3>Daftar Pengajuan</h3>
                <p>{{ $requests->total() }} pengajuan ditemukan</p>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table request-table" data-motion-table>
                <thead>
                    <tr>
                        <th scope="col">Kode Pengajuan</th>
                        <th scope="col">Tanggal Pengajuan</th>
                        <th scope="col">Nasabah</th>
                        <th scope="col">Jenis Sampah</th>
                        <th scope="col">Estimasi Berat</th>
                        <th scope="col">Estimasi Total</th>
                        <th scope="col">Status</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $depositRequest)
                        <tr>
                            <td><span class="transaction-code">{{ $depositRequest->request_code }}</span></td>
                            <td>{{ $depositRequest->request_date->format('d/m/Y H:i') }}</td>
                            <td><strong>{{ $depositRequest->user->name }}</strong></td>
                            <td>{{ $depositRequest->wasteType->name }}</td>
                            <td>{{ number_format($depositRequest->estimated_weight, 2, ',', '.') }} kg</td>
                            <td>Rp {{ number_format($depositRequest->estimated_total, 0, ',', '.') }}</td>
                            <td><span class="badge-status {{ $depositRequest->statusBadgeClass() }}">{{ $depositRequest->statusLabel() }}</span></td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-sm btn-outline-success" href="{{ route('admin.deposit-requests.show', $depositRequest) }}">Detail</a>
                                    @if($depositRequest->canBeReviewed())
                                        <a class="btn btn-sm btn-green" href="{{ route('admin.deposit-requests.show', $depositRequest) }}#verification-form">Tinjau Hasil</a>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-danger"
                                            data-bs-toggle="modal"
                                            data-bs-target="#rejectRequest{{ $depositRequest->id }}"
                                        >
                                            Tolak
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="empty-state">
                                    <i class="bi bi-clipboard2-check" aria-hidden="true"></i>
                                    <strong>Tidak ada pengajuan yang cocok</strong>
                                    <span>Hasil pemeriksaan Petugas yang siap ditinjau akan muncul di halaman ini.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $requests->links() }}
    </section>

    @foreach($requests as $depositRequest)
        @if($depositRequest->canBeReviewed())
            <div class="modal fade" id="rejectRequest{{ $depositRequest->id }}" tabindex="-1" aria-labelledby="rejectRequestLabel{{ $depositRequest->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form class="modal-content" method="post" action="{{ route('admin.deposit-requests.reject', $depositRequest) }}" data-loading-form>
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="rejectRequestLabel{{ $depositRequest->id }}">Tolak Pengajuan</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <p>Pengajuan <strong>{{ $depositRequest->request_code }}</strong> akan ditolak.</p>
                            <label for="rejectionReason{{ $depositRequest->id }}">Alasan penolakan <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="rejectionReason{{ $depositRequest->id }}" name="rejection_reason" rows="3" maxlength="1000" required></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger motion-submit">
                                <span class="button-label">Tolak Pengajuan</span>
                                <span class="button-spinner" aria-hidden="true"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endforeach
@endsection
