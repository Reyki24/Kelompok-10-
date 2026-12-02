@extends('layouts.app')
@section('title', 'Perbaiki Pengajuan Setoran')
@section('header', 'Pengajuan Setoran')

@section('content')
    <div class="page-head request-page-heading">
        <div>
            <span class="page-eyebrow"><i class="bi bi-pencil-square" aria-hidden="true"></i> Perlu revisi</span>
            <h2>Perbaiki Pengajuan</h2>
            <p>Perbarui informasi sesuai catatan admin, lalu kirim kembali untuk diverifikasi.</p>
        </div>
    </div>

    <section class="request-detail-item request-detail-note mb-3">
        <span>Catatan Admin</span>
        <p>{{ $depositRequest->admin_note }}</p>
    </section>

    @include('nasabah.deposit-requests._form', ['depositRequest' => $depositRequest])
@endsection
