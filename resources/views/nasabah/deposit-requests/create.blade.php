@extends('layouts.app')
@section('title', 'Ajukan Setoran')
@section('header', 'Ajukan Setoran')

@section('content')
    <div class="page-head request-page-heading">
        <div>
            <span class="page-eyebrow"><i class="bi bi-recycle" aria-hidden="true"></i> Pengajuan baru</span>
            <h2>Ajukan Setoran Sampah</h2>
            <p>Estimasi akan diperiksa admin. Saldo baru bertambah setelah verifikasi selesai.</p>
        </div>
    </div>

    @include('nasabah.deposit-requests._form', ['depositRequest' => null])
@endsection
