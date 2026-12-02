@extends('layouts.app')
@section('title', 'Dashboard Admin')
@section('header', 'Dashboard')

@section('content')
    <div class="page-head dashboard-page-head">
        <div class="page-heading">
            <span class="page-eyebrow"><i class="bi bi-speedometer2" aria-hidden="true"></i> Ikhtisar operasional</span>
            <h2>Ringkasan Bank Sampah</h2>
            <p>Pantau aktivitas nasabah, setoran, dan saldo dalam satu tampilan.</p>
        </div>
        <a class="btn-green" href="{{ route('admin.deposits') }}">
            <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
            Lihat Transaksi
        </a>
    </div>

    <section class="card-box deposit-queue-alert" aria-label="Antrian verifikasi setoran">
        <span class="stat-icon"><i class="bi bi-clipboard2-check" aria-hidden="true"></i></span>
        <div>
            <strong>{{ number_format($pendingDepositRequests) }} pengajuan menunggu verifikasi</strong>
            <p>Periksa berat aktual dan proses pengajuan nasabah sebelum menjadi transaksi resmi.</p>
        </div>
        <a class="btn-green" href="{{ route('admin.deposit-requests.index') }}">Buka Verifikasi</a>
    </section>

    <div class="stat-grid">
        <div class="stat-card" data-motion-reveal>
            <div class="stat-icon"><i class="bi bi-people" aria-hidden="true"></i></div>
            <div><span>Total Nasabah</span><strong data-count-up data-count-target="{{ $totalNasabah }}">{{ number_format($totalNasabah) }}</strong></div>
        </div>
        <div class="stat-card" data-motion-reveal>
            <div class="stat-icon"><i class="bi bi-arrow-down-left-circle" aria-hidden="true"></i></div>
            <div><span>Total Setoran</span><strong data-count-up data-count-target="{{ $totalSetoran }}">{{ number_format($totalSetoran) }}</strong></div>
        </div>
        <div class="stat-card" data-motion-reveal>
            <div class="stat-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></div>
            <div><span>Pengajuan Penarikan</span><strong data-count-up data-count-target="{{ $pending }}">{{ number_format($pending) }}</strong></div>
        </div>
        <div class="stat-card" data-motion-reveal>
            <div class="stat-icon"><i class="bi bi-cash-stack" aria-hidden="true"></i></div>
            <div><span>Total Saldo Nasabah</span><strong data-count-up data-count-target="{{ $totalSaldo }}" data-count-prefix="Rp ">{{ 'Rp '.number_format($totalSaldo, 0, ',', '.') }}</strong></div>
        </div>
    </div>

    <div class="row g-3 dashboard-panels">
        <div class="col-lg-8">
            <section class="card-box chart-box" data-motion-reveal aria-labelledby="depositChartTitle">
                <h3 id="depositChartTitle">Nilai Setoran Bulanan</h3>
                <canvas id="depositChart" aria-label="Grafik nilai setoran bulanan" role="img"></canvas>
            </section>
        </div>
        <div class="col-lg-4">
            <section class="card-box p-3" data-motion-reveal aria-labelledby="recentDepositTitle">
                <h3 id="recentDepositTitle">Transaksi Terbaru</h3>
                <div class="table-wrap">
                    <table class="table" data-motion-table>
                        <tbody>
                            @forelse($recent as $d)
                                <tr>
                                    <td>
                                        <strong>{{ $d->user->name }}</strong><br>
                                        <small class="text-secondary">{{ $d->wasteType->name }}</small>
                                    </td>
                                    <td class="text-end">
                                        <strong>Rp {{ number_format($d->total_amount, 0, ',', '.') }}</strong><br>
                                        <small>{{ $d->created_at->diffForHumans() }}</small>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2">
                                        <div class="empty-state">
                                            <i class="bi bi-recycle" aria-hidden="true"></i>
                                            <strong>Belum ada transaksi</strong>
                                            <span>Transaksi setoran terbaru akan muncul di sini.</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const emerald = getComputedStyle(document.documentElement);
        new Chart(document.getElementById('depositChart'), {
            type: 'line',
            data: {
                labels: @json($labels),
                datasets: [{
                    label: 'Nilai Setoran',
                    data: @json($chartData),
                    borderColor: emerald.getPropertyValue('--primary').trim(),
                    backgroundColor: `rgb(${emerald.getPropertyValue('--emerald-rgb').trim()} / 12%)`,
                    fill: true,
                    tension: .35
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 800 },
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });
    </script>
@endsection
