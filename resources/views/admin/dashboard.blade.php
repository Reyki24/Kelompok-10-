@extends('layouts.app')
@section('title', 'Dashboard Admin')
@section('header', 'Dashboard')

@section('content')
    <div class="admin-dashboard">
        <div class="page-head dashboard-page-head">
            <div class="page-heading">
                <span class="page-eyebrow"><i class="bi bi-speedometer2" aria-hidden="true"></i> Ikhtisar operasional</span>
                <h2>Ringkasan Bank Sampah</h2>
                <p>Pantau aktivitas nasabah, setoran, dan saldo dalam satu tampilan.</p>
            </div>
            <a class="btn-green dashboard-all-transactions" href="{{ route('admin.deposits') }}">
                <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                <span>Lihat Transaksi</span>
            </a>
        </div>

        <section class="card-box deposit-queue-alert" aria-label="Antrian verifikasi setoran">
            <span class="stat-icon"><i class="bi bi-clipboard2-check" aria-hidden="true"></i></span>
            <div class="dashboard-alert-copy">
                <span class="dashboard-alert-kicker">Perlu ditindaklanjuti</span>
                <strong>{{ number_format($pendingDepositRequests) }} pengajuan setoran</strong>
                <p>
                    {{ $pendingDepositRequests > 0
                        ? 'Hasil pemeriksaan Petugas menunggu verifikasi akhir Admin.'
                        : 'Tidak ada hasil pemeriksaan yang menunggu verifikasi Admin.' }}
                </p>
            </div>
            <a class="btn-green dashboard-alert-action" href="{{ route('admin.deposit-requests.index') }}">
                <span>Tinjau Hasil</span>
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>
        </section>

        <div class="stat-grid dashboard-stat-grid">
            <div class="stat-card" data-motion-reveal>
                <div class="stat-icon"><i class="bi bi-people" aria-hidden="true"></i></div>
                <div>
                    <span>Total Nasabah</span>
                    <strong data-count-up data-count-target="{{ $totalNasabah }}">{{ number_format($totalNasabah) }}</strong>
                    <small class="stat-caption">Nasabah terdaftar</small>
                </div>
            </div>
            <div class="stat-card" data-motion-reveal>
                <div class="stat-icon"><i class="bi bi-person-badge" aria-hidden="true"></i></div>
                <div>
                    <span>Total Petugas</span>
                    <strong data-count-up data-count-target="{{ $totalPetugas }}">{{ number_format($totalPetugas) }}</strong>
                    <small class="stat-caption">Petugas aktif terdaftar</small>
                </div>
            </div>
            <div class="stat-card" data-motion-reveal>
                <div class="stat-icon"><i class="bi bi-arrow-down-left-circle" aria-hidden="true"></i></div>
                <div>
                    <span>Total Setoran</span>
                    <strong data-count-up data-count-target="{{ $totalSetoran }}">{{ number_format($totalSetoran) }}</strong>
                    <small class="stat-caption">Transaksi berhasil</small>
                </div>
            </div>
            <div class="stat-card" data-motion-reveal>
                <div class="stat-icon"><i class="bi bi-inboxes" aria-hidden="true"></i></div>
                <div>
                    <span>Pengajuan Setoran Aktif</span>
                    <strong data-count-up data-count-target="{{ $totalDepositRequests }}">{{ number_format($totalDepositRequests) }}</strong>
                    <small class="stat-caption">Menunggu pemeriksaan atau verifikasi</small>
                </div>
            </div>
            <div class="stat-card" data-motion-reveal>
                <div class="stat-icon"><i class="bi bi-arrow-left-right" aria-hidden="true"></i></div>
                <div>
                    <span>Total Transaksi</span>
                    <strong data-count-up data-count-target="{{ $totalTransactions }}">{{ number_format($totalTransactions) }}</strong>
                    <small class="stat-caption">Setoran dan penarikan tercatat</small>
                </div>
            </div>
            <div class="stat-card" data-motion-reveal>
                <div class="stat-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></div>
                <div>
                    <span>Pengajuan Penarikan</span>
                    <strong data-count-up data-count-target="{{ $pending }}">{{ number_format($pending) }}</strong>
                    <small class="stat-caption">Menunggu persetujuan</small>
                </div>
            </div>
            <div class="stat-card" data-motion-reveal>
                <div class="stat-icon"><i class="bi bi-cash-stack" aria-hidden="true"></i></div>
                <div>
                    <span>Total Saldo Nasabah</span>
                    <strong data-count-up data-count-target="{{ $totalSaldo }}" data-count-prefix="Rp ">
                        {{ 'Rp '.number_format($totalSaldo, 0, ',', '.') }}
                    </strong>
                    <small class="stat-caption">Saldo yang dikelola</small>
                </div>
            </div>
        </div>

        <section class="card-box chart-box admin-dashboard-chart" data-motion-reveal aria-labelledby="depositChartTitle">
            <div class="dashboard-chart-heading">
                <div>
                    <h3 id="depositChartTitle">Nilai Setoran Bulanan</h3>
                    <p>Akumulasi transaksi setoran yang berhasil.</p>
                </div>
                <form class="dashboard-period-filter" method="get" action="{{ route('admin.dashboard') }}">
                    <label for="dashboardPeriod">Periode</label>
                    <div class="dashboard-period-control">
                        <select class="form-select" id="dashboardPeriod" name="period">
                            @foreach ($periodOptions as $value => $label)
                                <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button class="btn-green dashboard-period-submit" type="submit" aria-label="Terapkan periode">
                            <i class="bi bi-funnel" aria-hidden="true"></i>
                        </button>
                    </div>
                </form>
            </div>
            <div class="dashboard-chart-canvas-wrap">
                <canvas id="depositChart" aria-label="Grafik nilai setoran bulanan" role="img"></canvas>
            </div>
        </section>

        <section class="card-box dashboard-table-card admin-recent-card" data-motion-reveal aria-labelledby="recentDepositTitle">
            <div class="dashboard-section-heading">
                <div>
                    <span class="page-eyebrow">Aktivitas terbaru</span>
                    <h3 id="recentDepositTitle">Transaksi Setoran</h3>
                    <p>{{ $recent->count() }} transaksi terakhir.</p>
                </div>
                <a class="btn-green" href="{{ route('admin.deposits') }}">
                    <span>Lihat semua transaksi</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
            <div class="table-wrap admin-recent-table-wrap">
                <table class="table admin-recent-table" data-motion-table>
                    <thead>
                        <tr>
                            <th scope="col">Kode Transaksi</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Nasabah</th>
                            <th scope="col">Jenis Sampah</th>
                            <th scope="col">Berat</th>
                            <th scope="col">Nominal</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recent as $deposit)
                            <tr>
                                <td><span class="transaction-code">{{ $deposit->transaction_code }}</span></td>
                                <td>{{ $deposit->transaction_date->format('d/m/Y') }}</td>
                                <td><strong>{{ $deposit->user?->name ?? 'Nasabah diarsipkan' }}</strong></td>
                                <td>{{ $deposit->wasteType?->name ?? 'Jenis sampah diarsipkan' }}</td>
                                <td>{{ number_format($deposit->weight, 2, ',', '.') }} kg</td>
                                <td><strong>Rp {{ number_format($deposit->total_amount, 0, ',', '.') }}</strong></td>
                                <td>
                                    <span class="badge-status {{ $deposit->status === 'berhasil' ? 'bg-success-soft' : 'bg-danger-soft' }}">
                                        <i class="bi {{ $deposit->status === 'berhasil' ? 'bi-check-circle-fill' : 'bi-x-circle-fill' }}" aria-hidden="true"></i>
                                        {{ $deposit->status === 'berhasil' ? 'Berhasil' : 'Dibatalkan' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <i class="bi bi-recycle" aria-hidden="true"></i>
                                        <strong>Belum ada transaksi setoran</strong>
                                        <span>Transaksi yang sudah tercatat akan muncul di sini.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection

@section('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        (() => {
        const chartCanvas = document.getElementById('depositChart');

        if (chartCanvas && window.Chart) {
            const emerald = getComputedStyle(document.documentElement);
            const rupiah = new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0
            });

            new Chart(chartCanvas, {
                type: 'line',
                data: {
                    labels: @json($labels),
                    datasets: [{
                        label: 'Nilai setoran',
                        data: @json($chartData),
                        borderColor: emerald.getPropertyValue('--primary').trim(),
                        backgroundColor: `rgb(${emerald.getPropertyValue('--emerald-rgb').trim()} / 12%)`,
                        borderWidth: 3,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBackgroundColor: emerald.getPropertyValue('--primary').trim(),
                        fill: true,
                        tension: .35
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 800 },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (context) => `${context.dataset.label}: ${rupiah.format(context.parsed.y)}`
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: (value) => rupiah.format(value)
                            },
                            grid: { color: 'rgb(6 78 59 / 8%)' }
                        },
                        x: { grid: { display: false } }
                    }
                }
            });
        }
        })();
    </script>
@endsection
