@extends('layouts.app')
@section('title','Penarikan Saldo')
@section('header','Penarikan Saldo')

@section('content')
<div class="page-head"><h2>Pengajuan Penarikan</h2></div>
<div class="card-box p-3" data-motion-reveal>
    <form class="toolbar">
        <select class="form-control" name="status" onchange="this.form.submit()" aria-label="Filter status">
            <option value="">Semua Status</option>
            @foreach(['menunggu','disetujui','ditolak'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <input class="form-control" type="date" name="date" value="{{ request('date') }}" aria-label="Filter tanggal">
        <button class="btn-green">Filter</button>
    </form>

    <div class="table-wrap">
        <table class="table" data-motion-table>
            <thead>
                <tr><th>Kode</th><th>Tanggal</th><th>Nasabah</th><th>Jumlah</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse($requests as $request)
                    <tr>
                        <td>{{ $request->request_code }}</td>
                        <td>{{ $request->request_date->format('d/m/Y H:i') }}</td>
                        <td>{{ $request->user->name }}</td>
                        <td>Rp {{ number_format($request->amount,0,',','.') }}</td>
                        <td><span class="badge-status {{ $request->status==='disetujui'?'bg-success-soft':($request->status==='ditolak'?'bg-danger-soft':'bg-warning-soft') }}">{{ ucfirst($request->status) }}</span></td>
                        <td>
                            @if($request->status === 'menunggu')
                                <form class="d-inline" method="post" action="{{ route('admin.withdrawals.approve',$request) }}" data-loading-form data-confirm-message="Setujui pengajuan penarikan ini?">
                                    @csrf
                                    <button class="btn btn-sm btn-success motion-submit" aria-label="Setujui penarikan {{ $request->request_code }}"><i class="bi bi-check-lg button-label" aria-hidden="true"></i><span class="button-spinner" aria-hidden="true"></span></button>
                                </form>
                                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#reject{{ $request->id }}" aria-label="Tolak penarikan {{ $request->request_code }}"><i class="bi bi-x-lg"></i></button>
                            @else
                                <small>{{ $request->rejection_reason ?? 'Selesai diproses' }}</small>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-wallet2" aria-hidden="true"></i><strong>Tidak ada pengajuan penarikan</strong><span>Pengajuan baru akan muncul di tabel ini.</span></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $requests->links() }}
</div>

@foreach($requests as $request)
    @if($request->status === 'menunggu')
        <div class="modal fade" id="reject{{ $request->id }}">
            <div class="modal-dialog">
                <form class="modal-content" method="post" action="{{ route('admin.withdrawals.reject',$request) }}" data-loading-form>
                    @csrf
                    <div class="modal-header"><h5>Tolak Penarikan</h5></div>
                    <div class="modal-body">
                        <label for="rejectionReason{{ $request->id }}">Alasan penolakan</label>
                        <textarea class="form-control" id="rejectionReason{{ $request->id }}" name="rejection_reason" required></textarea>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-light" type="button" data-bs-dismiss="modal">Batal</button>
                        <button class="btn btn-danger motion-submit"><span class="button-label">Tolak</span><span class="button-spinner" aria-hidden="true"></span></button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endforeach
@endsection
