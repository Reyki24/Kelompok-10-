@extends('layouts.app')
@section('title', $reportTitle)
@section('header', 'Laporan')

@section('content')
    <div class="page-head report-page-head">
        <div>
            <h2>{{ $reportTitle }}</h2>
            <p class="report-period">Periode: {{ $period }}</p>
        </div>
        <div class="report-export-actions">
            <a class="btn-green" href="{{ route('admin.reports', array_merge($filters, ['format' => 'print'])) }}" target="_blank" rel="noopener">
                <i class="bi bi-printer" aria-hidden="true"></i> Cetak / Simpan PDF
            </a>
            <a class="btn-outline-green" href="{{ route('admin.reports', array_merge($filters, ['format' => 'excel'])) }}" download>
                <i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Ekspor Excel (.csv)
            </a>
        </div>
    </div>

    <div class="stat-grid report-stat-grid">
        <div class="stat-card">
            <i class="bi bi-recycle stat-icon" aria-hidden="true"></i>
            <div><span>Total Setoran Berhasil</span><strong>Rp {{ number_format($summary['deposit'], 0, ',', '.') }}</strong></div>
        </div>
        <div class="stat-card">
            <i class="bi bi-cash-stack stat-icon" aria-hidden="true"></i>
            <div><span>Total Penarikan Berhasil</span><strong>Rp {{ number_format($summary['withdrawal'], 0, ',', '.') }}</strong></div>
        </div>
        <div class="stat-card">
            <i class="bi bi-speedometer2 stat-icon" aria-hidden="true"></i>
            <div><span>Total Berat Setoran</span><strong>{{ number_format($summary['weight'], 2, ',', '.') }} kg</strong></div>
        </div>
        <div class="stat-card">
            <i class="bi bi-arrow-left-right stat-icon" aria-hidden="true"></i>
            <div><span>Jumlah Transaksi Berhasil</span><strong>{{ number_format($summary['count'], 0, ',', '.') }}</strong></div>
        </div>
    </div>

    <nav class="report-categories" aria-label="Kategori laporan">
        @foreach ($categories as $category => $label)
            <a
                class="{{ ($filters['kategori'] ?? 'semua') === $category ? 'is-active' : '' }}"
                href="{{ route('admin.reports', array_merge($filters, ['kategori' => $category])) }}"
                @if (($filters['kategori'] ?? 'semua') === $category) aria-current="page" @endif
            >{{ $label }}</a>
        @endforeach
    </nav>

    <section class="card-box report-card" data-motion-reveal>
        <form class="report-filter-grid" method="GET" action="{{ route('admin.reports') }}">
            @if ($errors->any())
                <p class="report-filter-error" role="alert">{{ $errors->first() }}</p>
            @endif
            <label>
                <span>Tanggal Mulai</span>
                <input class="form-control" type="date" name="start" value="{{ $filters['start'] ?? '' }}">
                @error('start') <small class="report-field-error">{{ $message }}</small> @enderror
            </label>
            <label>
                <span>Tanggal Akhir</span>
                <input class="form-control" type="date" name="end" value="{{ $filters['end'] ?? '' }}">
                @error('end') <small class="report-field-error">{{ $message }}</small> @enderror
            </label>
            <label>
                <span>Jenis Transaksi</span>
                <select class="form-control" name="jenis">
                    <option value="">Semua Jenis</option>
                    <option value="setoran" @selected(($filters['jenis'] ?? '') === 'setoran')>Setoran</option>
                    <option value="penarikan" @selected(($filters['jenis'] ?? '') === 'penarikan')>Penarikan</option>
                </select>
            </label>
            <label>
                <span>Jenis Sampah</span>
                <select class="form-control" name="waste_type_id">
                    <option value="">Semua Jenis Sampah</option>
                    @foreach ($wastes as $waste)
                        <option value="{{ $waste->id }}" @selected((string) ($filters['waste_type_id'] ?? '') === (string) $waste->id)>
                            {{ $waste->name }}{{ $waste->deleted_at ? ' (nonaktif)' : '' }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label>
                <span>Status</span>
                <select class="form-control" name="status">
                    <option value="">Semua Status</option>
                    <option value="menunggu" @selected(($filters['status'] ?? '') === 'menunggu')>Menunggu</option>
                    <option value="diproses" @selected(($filters['status'] ?? '') === 'diproses')>Diproses</option>
                    <option value="berhasil" @selected(($filters['status'] ?? '') === 'berhasil')>Berhasil</option>
                    <option value="ditolak" @selected(($filters['status'] ?? '') === 'ditolak')>Ditolak</option>
                    <option value="dibatalkan" @selected(($filters['status'] ?? '') === 'dibatalkan')>Dibatalkan</option>
                </select>
            </label>
            <label class="report-search-field">
                <span>Pencarian</span>
                <input class="form-control" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Kode transaksi, nasabah, atau sampah">
            </label>
            <input type="hidden" name="kategori" value="{{ $filters['kategori'] ?? 'semua' }}">
            <div class="report-filter-actions">
                <button class="btn-green" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Tampilkan</button>
                <a class="btn-outline-green" href="{{ route('admin.reports') }}">Reset</a>
            </div>
        </form>

        <div class="report-table-heading">
            <h3>Data {{ strtolower($reportTitle) }}</h3>
            <p>
                @if ($transactions->total() > 0)
                    Menampilkan {{ number_format($transactions->firstItem(), 0, ',', '.') }}–{{ number_format($transactions->lastItem(), 0, ',', '.') }}
                    dari {{ number_format($transactions->total(), 0, ',', '.') }} data
                @else
                    Tidak ada data transaksi
                @endif
            </p>
        </div>

        <div class="table-wrap">
            <table class="table report-table" data-motion-table>
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Tanggal</th>
                        <th>Kode Transaksi</th>
                        <th>Jenis Transaksi</th>
                        <th>Nama Nasabah</th>
                        <th>Jenis Sampah</th>
                        <th>Berat Aktual</th>
                        <th>Total Transaksi</th>
                        <th>Status</th>
                        <th>Aksi Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $row)
                        @php
                            $statusLabel = match ($row->status) {
                                'menunggu' => 'Menunggu',
                                'diproses' => 'Diproses',
                                'berhasil' => 'Berhasil',
                                'ditolak' => 'Ditolak',
                                'dibatalkan' => 'Dibatalkan',
                                default => ucfirst($row->status),
                            };
                        @endphp
                        <tr>
                            <td>{{ $transactions->firstItem() + $loop->index }}</td>
                            <td>{{ \Carbon\Carbon::parse($row->report_date)->format('d/m/Y') }}</td>
                            <td class="report-code">{{ $row->transaction_code }}</td>
                            <td>{{ $row->transaction_type }}</td>
                            <td>{{ $row->customer_name }}</td>
                            <td>{{ $row->waste_type_name ?? '-' }}</td>
                            <td>{{ $row->weight === null ? '-' : number_format((float) $row->weight, 2, ',', '.').' kg' }}</td>
                            <td>{{ $row->amount === null ? '-' : 'Rp '.number_format((float) $row->amount, 0, ',', '.') }}</td>
                            <td><span class="badge-status report-status report-status-{{ $row->status }}">{{ $statusLabel }}</span></td>
                            <td>
                                <details class="report-detail">
                                    <summary class="btn-outline-green">Detail</summary>
                                    <div class="report-detail-content">
                                        <strong>{{ $row->transaction_type }}</strong>
                                        <span>Kode: {{ $row->transaction_code }}</span>
                                        @if ($row->details)
                                            <span>{{ $row->details }}</span>
                                        @endif
                                        @if ($row->balance_before !== null || $row->balance_after !== null)
                                            <span>Saldo sebelum: Rp {{ number_format((float) $row->balance_before, 0, ',', '.') }}</span>
                                            <span>Saldo sesudah: Rp {{ number_format((float) $row->balance_after, 0, ',', '.') }}</span>
                                        @endif
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="report-empty-state">
                                <i class="bi bi-inbox" aria-hidden="true"></i>
                                <strong>Tidak ada transaksi pada filter ini</strong>
                                <span>Ubah filter atau reset untuk melihat data lainnya.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($transactions->hasPages())
            <div class="report-pagination">{{ $transactions->links() }}</div>
        @endif
    </section>
@endsection
