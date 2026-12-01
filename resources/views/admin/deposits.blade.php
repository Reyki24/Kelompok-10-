@extends('layouts.app')@section('title','Transaksi Setoran')@section('header','Transaksi Setoran')
@section('content')
<div class="page-head"><h2>Transaksi Setoran</h2><button class="btn-green" data-bs-toggle="modal" data-bs-target="#addDeposit"><i class="bi bi-plus-lg"></i> Tambah Setoran</button></div>
<div class="card-box p-3">
    <form class="toolbar">
        <input class="form-control" type="date" name="date" value="{{ request('date') }}" aria-label="Filter berdasarkan tanggal">
        <input class="form-control" name="search" value="{{ request('search') }}" placeholder="Nama nasabah" aria-label="Cari nama nasabah">
        <button class="btn-green">Filter</button>
    </form>
    <div class="table-wrap">
        <table class="table" data-motion-table>
            <thead><tr><th>Kode</th><th>Tanggal</th><th>Nasabah</th><th>Jenis Sampah</th><th>Berat</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($deposits as $d)
                    <tr>
                        <td>{{ $d->transaction_code }}</td>
                        <td>{{ $d->transaction_date->format('d/m/Y') }}</td>
                        <td>{{ $d->user->name }}</td>
                        <td>{{ $d->wasteType->name }}</td>
                        <td>{{ number_format($d->weight,2) }} kg</td>
                        <td>Rp {{ number_format($d->total_amount,0,',','.') }}</td>
                        <td><span class="badge-status {{ $d->status==='berhasil'?'bg-success-soft':'bg-danger-soft' }}">{{ ucfirst($d->status) }}</span></td>
                        <td>@if($d->status==='berhasil')<button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancel{{ $d->id }}" aria-label="Batalkan setoran {{ $d->transaction_code }}"><i class="bi bi-x-circle"></i></button>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="empty-state"><i class="bi bi-recycle" aria-hidden="true"></i><strong>Belum ada transaksi setoran</strong><span>Setoran yang dicatat akan muncul di tabel ini.</span></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $deposits->links() }}
</div>
@foreach($deposits as $d)
    @if($d->status === 'berhasil')
        <div class="modal fade" id="cancel{{ $d->id }}"><div class="modal-dialog"><form class="modal-content" method="post" action="{{ route('admin.deposits.cancel',$d) }}" data-loading-form>@csrf<div class="modal-header"><h5>Batalkan Setoran</h5></div><div class="modal-body"><label for="reason{{ $d->id }}">Alasan pembatalan</label><textarea class="form-control" id="reason{{ $d->id }}" name="cancellation_reason" required></textarea></div><div class="modal-footer"><button class="btn btn-light" type="button" data-bs-dismiss="modal">Tutup</button><button class="btn btn-danger motion-submit"><span class="button-label">Batalkan</span><span class="button-spinner" aria-hidden="true"></span></button></div></form></div></div>
    @endif
@endforeach
<div class="modal fade" id="addDeposit"><div class="modal-dialog"><form class="modal-content" method="post" action="{{ route('admin.deposits.store') }}" data-deposit-form data-loading-form>@csrf<div class="modal-header"><h5>Tambah Setoran</h5></div><div class="modal-body"><div class="mb-2"><label for="depositUser">Nasabah</label><select class="form-control" name="user_id" id="depositUser" required><option value="">Pilih nasabah</option>@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></div><div class="mb-2"><label for="depositDate">Tanggal</label><input class="form-control" id="depositDate" type="date" name="transaction_date" value="{{ date('Y-m-d') }}" required></div><div class="mb-2"><label for="wasteSelect">Jenis Sampah</label><select class="form-control waste-select" name="waste_type_id" id="wasteSelect" required><option value="">Pilih sampah</option>@foreach($wastes as $w)<option value="{{ $w->id }}" data-price="{{ $w->price_per_kg }}">{{ $w->name }} - Rp {{ number_format($w->price_per_kg,0,',','.') }}/kg</option>@endforeach</select></div><div class="mb-2"><label for="weightInput">Berat (kg)</label><input class="form-control" type="number" step="0.01" min="0.01" name="weight" id="weightInput" required></div><div class="mb-2"><label for="totalPreview">Total</label><input class="form-control" id="totalPreview" data-total-output aria-live="polite" readonly></div><label for="depositNotes">Catatan</label><textarea class="form-control" id="depositNotes" name="notes"></textarea></div><div class="modal-footer"><button class="btn btn-light" type="button" data-bs-dismiss="modal">Batal</button><button class="btn-green motion-submit"><span class="button-label">Simpan Setoran</span><span class="button-spinner" aria-hidden="true"></span></button></div></form></div></div>
@endsection
