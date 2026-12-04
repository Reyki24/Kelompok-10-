@extends('layouts.app')
@section('title', 'Saldo Saya')
@section('header', 'Saldo Saya')

@section('content')
    <div class="page-head">
        <div>
            <h2>Saldo Tabungan</h2>
            <p>Saldo hanya berubah melalui transaksi resmi yang tercatat.</p>
        </div>
        <a class="btn-green" href="{{ route('nasabah.transactions') }}">Lihat Riwayat Transaksi</a>
    </div>

    <section class="card-box p-4" aria-label="Ringkasan saldo">
        <span class="text-secondary">Saldo Saat Ini</span>
        <h2>Rp {{ number_format($user->balance, 0, ',', '.') }}</h2>
        <a class="btn btn-outline-success mt-2" href="{{ route('nasabah.withdrawal') }}">Ajukan Penarikan</a>
    </section>
@endsection
