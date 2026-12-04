@extends('layouts.app')
@section('title', 'Riwayat Pemeriksaan')
@section('header', 'Riwayat Pemeriksaan')

@section('content')
    <div class="page-head request-page-heading">
        <div>
            <span class="page-eyebrow"><i class="bi bi-clock-history" aria-hidden="true"></i> Arsip pekerjaan Anda</span>
            <h2>Riwayat Pemeriksaan</h2>
            <p>Hasil pemeriksaan tersimpan meskipun pengajuan dikembalikan untuk revisi.</p>
        </div>
    </div>
    <section class="card-box p-3" data-motion-reveal>
        <form class="deposit-filter-form" method="get" action="{{ route('petugas.history.index') }}" aria-label="Filter riwayat pemeriksaan">
            <div class="deposit-filter-field deposit-filter-search">
                <label for="historySearch">Nasabah atau kode pengajuan</label>
                <input class="form-control" id="historySearch" type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama atau kode">
            </div>
            <div class="deposit-filter-field">
                <label for="historyDate">Tanggal pemeriksaan</label>
                <input class="form-control" id="historyDate" type="date" name="date" value="{{ request('date') }}">
            </div>
            <div class="deposit-filter-field">
                <label for="historyStatus">Status</label>
                <select class="form-select" id="historyStatus" name="status">
                    <option value="">Semua status</option>
                    @foreach([
                        \App\Models\DepositRequestInspection::STATUS_PENDING_ADMIN => 'Menunggu Verifikasi Admin',
                        \App\Models\DepositRequestInspection::STATUS_APPROVED => 'Disetujui',
                        \App\Models\DepositRequestInspection::STATUS_REJECTED => 'Ditolak',
                        \App\Models\DepositRequestInspection::STATUS_REVISION => 'Perlu Revisi',
                    ] as $status => $label)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="deposit-filter-actions">
                <button class="btn-green" type="submit">Filter</button>
                <a class="btn btn-outline-success" href="{{ route('petugas.history.index') }}">Reset</a>
            </div>
        </form>
        <div class="dashboard-section-heading">
            <div><h3>Hasil Terkirim</h3><p>{{ $inspections->total() }} pemeriksaan ditemukan.</p></div>
        </div>
        <div class="table-wrap">
            <table class="table request-table" data-motion-table>
                <thead><tr><th>Kode Pengajuan</th><th>Tanggal Periksa</th><th>Nasabah</th><th>Jenis Aktual</th><th>Berat Aktual</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse($inspections as $inspection)
                        <tr>
                            <td><span class="transaction-code">{{ $inspection->depositRequest->request_code }}</span></td>
                            <td>{{ $inspection->inspected_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $inspection->depositRequest->user->name }}</td>
                            <td>{{ $inspection->actualWasteType->name }}</td>
                            <td>{{ number_format($inspection->actual_weight, 2, ',', '.') }} kg</td>
                            <td>Rp {{ number_format($inspection->actual_total, 0, ',', '.') }}</td>
                            <td><span class="badge-status {{ $inspection->status === \App\Models\DepositRequestInspection::STATUS_APPROVED ? 'request-status-completed' : ($inspection->status === \App\Models\DepositRequestInspection::STATUS_REJECTED ? 'request-status-rejected' : 'request-status-waiting') }}">{{ $inspection->statusLabel() }}</span></td>
                            <td><a class="btn btn-sm btn-outline-success" href="{{ route('petugas.history.show', $inspection) }}">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="empty-state"><i class="bi bi-clock-history" aria-hidden="true"></i><strong>Belum ada riwayat pemeriksaan</strong><span>Hasil pemeriksaan yang dikirim akan muncul di sini.</span></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $inspections->links() }}
    </section>
@endsection
