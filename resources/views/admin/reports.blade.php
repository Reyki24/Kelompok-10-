@extends('layouts.app')@section('title','Laporan Transaksi')@section('header','Laporan')
@section('content')
<div class="page-head"><h2>Laporan Transaksi</h2><button class="btn-green" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button></div>
<div class="stat-grid"><div class="stat-card"><div><span>Total Setoran</span><strong>Rp {{ number_format($summary['deposit'],0,',','.') }}</strong></div></div><div class="stat-card"><div><span>Total Penarikan</span><strong>Rp {{ number_format($summary['withdrawal'],0,',','.') }}</strong></div></div><div class="stat-card"><div><span>Total Berat</span><strong>{{ number_format($summary['weight'],2) }} kg</strong></div></div><div class="stat-card"><div><span>Jumlah Transaksi</span><strong>{{ $summary['count'] }}</strong></div></div></div>
<div class="card-box p-3" data-motion-reveal>
    <form class="toolbar">
        <input class="form-control" type="date" name="start" value="{{ request('start') }}">
        <input class="form-control" type="date" name="end" value="{{ request('end') }}">
        <select class="form-control" name="jenis">
            <option value="">Semua Jenis</option>
            <option>Setoran</option>
            <option>Penarikan</option>
        </select>
        <button class="btn-green">Tampilkan</button>
    </form>

    <div class="table-wrap">
        <table class="table" data-motion-table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Jenis</th>
                    <th>Nasabah</th>
                    <th>Jenis Sampah</th>
                    <th>Berat</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($deposits as $d)
                    <tr>
                        <td>{{ $d->transaction_date->format('d/m/Y') }}</td>
                        <td>Setoran</td>
                        <td>{{ $d->user->name }}</td>
                        <td>{{ $d->wasteType->name }}</td>
                        <td>{{ number_format($d->weight, 2) }} kg</td>
                        <td>Rp {{ number_format($d->total_amount, 0, ',', '.') }}</td>
                        <td>{{ ucfirst($d->status) }}</td>
                    </tr>
                @endforeach

                @foreach($withdrawals as $w)
                    <tr>
                        <td>{{ $w->transaction_date->format('d/m/Y') }}</td>
                        <td>Penarikan</td>
                        <td>{{ $w->user->name }}</td>
                        <td>-</td>
                        <td>-</td>
                        <td>Rp {{ number_format($w->amount, 0, ',', '.') }}</td>
                        <td>Berhasil</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
