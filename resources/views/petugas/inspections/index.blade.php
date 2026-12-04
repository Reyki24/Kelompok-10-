@extends('layouts.app')
@section('title', 'Pemeriksaan Setoran')
@section('header', 'Pemeriksaan Setoran')

@section('content')
    <div class="page-head request-page-heading">
        <div>
            <span class="page-eyebrow"><i class="bi bi-hourglass-split" aria-hidden="true"></i> Pekerjaan aktif</span>
            <h2>Pemeriksaan Setoran</h2>
            <p>Daftar pengajuan yang sudah ditugaskan kepada Anda dan belum dikirim ke Admin.</p>
        </div>
    </div>
    <section class="card-box p-3" data-motion-reveal>
        <div class="dashboard-section-heading">
            <div><h3>Pemeriksaan Berlangsung</h3><p>{{ $requests->total() }} pemeriksaan aktif.</p></div>
        </div>
        <div class="table-wrap">
            <table class="table request-table" data-motion-table>
                <thead><tr><th>Kode Pengajuan</th><th>Mulai Diperiksa</th><th>Nasabah</th><th>Jenis Sampah</th><th>Estimasi Berat</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse($requests as $depositRequest)
                        <tr>
                            <td><span class="transaction-code">{{ $depositRequest->request_code }}</span></td>
                            <td>{{ $depositRequest->inspection_started_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>{{ $depositRequest->user->name }}</td>
                            <td>{{ $depositRequest->wasteType->name }}</td>
                            <td>{{ number_format($depositRequest->estimated_weight, 2, ',', '.') }} kg</td>
                            <td><a class="btn btn-sm btn-green" href="{{ route('petugas.inspections.show', $depositRequest) }}">Lanjutkan Pemeriksaan</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state"><i class="bi bi-clipboard-check" aria-hidden="true"></i><strong>Tidak ada pemeriksaan aktif</strong><span>Mulai pemeriksaan dari daftar pengajuan yang tersedia.</span><a class="btn-green" href="{{ route('petugas.requests.index') }}">Lihat Pengajuan</a></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $requests->links() }}
    </section>
@endsection
