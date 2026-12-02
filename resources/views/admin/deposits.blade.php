@extends('layouts.app')
@section('title', 'Transaksi Setoran')
@section('header', 'Transaksi Setoran')

@section('content')
    <div class="page-head deposit-page-head">
        <div class="page-heading">
            <span class="page-eyebrow"><i class="bi bi-arrow-down-left-circle" aria-hidden="true"></i> Operasional bank sampah</span>
            <h2>Transaksi Setoran</h2>
            <p>Pantau setoran nasabah, berat sampah, dan nilai saldo yang tercatat.</p>
        </div>
        <button type="button" class="btn-green" data-bs-toggle="modal" data-bs-target="#addDeposit">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            Tambah Setoran
        </button>
    </div>

    <section class="stat-grid deposit-stat-grid" aria-label="Ringkasan transaksi setoran">
        <article class="stat-card" data-motion-reveal>
            <span class="stat-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span>
            <div>
                <span>Total Transaksi</span>
                <strong data-count-up data-count-target="{{ $summary->total_transactions }}">{{ number_format($summary->total_transactions) }}</strong>
                <small class="stat-caption">Sesuai filter aktif</small>
            </div>
        </article>
        <article class="stat-card" data-motion-reveal>
            <span class="stat-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
            <div>
                <span>Total Berat Sampah</span>
                <strong data-count-up data-count-target="{{ $summary->total_weight }}" data-count-decimals="2" data-count-suffix=" kg">{{ number_format($summary->total_weight, 2, ',', '.') }} kg</strong>
                <small class="stat-caption">Akumulasi berat</small>
            </div>
        </article>
        <article class="stat-card" data-motion-reveal>
            <span class="stat-icon"><i class="bi bi-cash-stack" aria-hidden="true"></i></span>
            <div>
                <span>Total Nilai Setoran</span>
                <strong data-count-up data-count-target="{{ $summary->total_value }}" data-count-prefix="Rp ">Rp {{ number_format($summary->total_value, 0, ',', '.') }}</strong>
                <small class="stat-caption">Nilai transaksi terfilter</small>
            </div>
        </article>
        <article class="stat-card" data-motion-reveal>
            <span class="stat-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></span>
            <div>
                <span>Transaksi Berhasil</span>
                <strong data-count-up data-count-target="{{ $summary->successful_transactions }}">{{ number_format($summary->successful_transactions) }}</strong>
                <small class="stat-caption">Setoran masuk saldo</small>
            </div>
        </article>
    </section>

    <section class="card-box deposit-workspace" data-motion-reveal>
        <div class="deposit-workspace-head">
            <div>
                <h3>Riwayat Setoran</h3>
                <p>Gunakan filter untuk menemukan transaksi dengan cepat.</p>
            </div>
            <span class="deposit-result-count">{{ $deposits->total() }} transaksi</span>
        </div>

        <form class="deposit-filter-form" method="get" action="{{ route('admin.deposits') }}" aria-label="Filter transaksi setoran">
            <div class="deposit-filter-field">
                <label for="depositDateFilter">Tanggal</label>
                <input
                    class="form-control"
                    id="depositDateFilter"
                    type="date"
                    name="date"
                    value="{{ request('date') }}"
                >
            </div>
            <div class="deposit-filter-field deposit-filter-search">
                <label for="depositSearch">Cari nasabah</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input
                        class="form-control"
                        id="depositSearch"
                        type="search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Nama nasabah"
                    >
                </div>
            </div>
            <div class="deposit-filter-field">
                <label for="depositStatusFilter">Status transaksi</label>
                <select class="form-select" id="depositStatusFilter" name="status">
                    <option value="">Semua status</option>
                    <option value="berhasil" @selected(request('status') === 'berhasil')>Berhasil</option>
                    <option value="dibatalkan" @selected(request('status') === 'dibatalkan')>Dibatalkan</option>
                </select>
            </div>
            <div class="deposit-filter-actions">
                <button type="submit" class="btn-green">
                    <i class="bi bi-funnel" aria-hidden="true"></i> Terapkan
                </button>
                <a class="btn btn-outline-success" href="{{ route('admin.deposits') }}">
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                    Reset
                </a>
            </div>
        </form>

        <div class="table-wrap deposit-table-wrap">
            <table class="table deposit-table" data-motion-table>
                <thead>
                    <tr>
                        <th scope="col">Kode Transaksi</th>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Nasabah</th>
                        <th scope="col">Jenis Sampah</th>
                        <th scope="col">Berat</th>
                        <th scope="col">Total</th>
                        <th scope="col">Status</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($deposits as $d)
                        <tr>
                            <td><span class="transaction-code">{{ $d->transaction_code }}</span></td>
                            <td>{{ $d->transaction_date->format('d/m/Y') }}</td>
                            <td><strong>{{ $d->user->name }}</strong></td>
                            <td>{{ $d->wasteType->name }}</td>
                            <td>{{ number_format($d->weight, 2, ',', '.') }} kg</td>
                            <td><strong>Rp {{ number_format($d->total_amount, 0, ',', '.') }}</strong></td>
                            <td>
                                <span class="badge-status {{ $d->status === 'berhasil' ? 'bg-success-soft' : 'bg-danger-soft' }}">
                                    <i class="bi {{ $d->status === 'berhasil' ? 'bi-check-circle-fill' : 'bi-x-circle-fill' }}" aria-hidden="true"></i>
                                    {{ ucfirst($d->status) }}
                                </span>
                            </td>
                            <td>
                                @if($d->status === 'berhasil')
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-danger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#cancel{{ $d->id }}"
                                        aria-label="Batalkan setoran {{ $d->transaction_code }}"
                                    >
                                        <i class="bi bi-x-circle" aria-hidden="true"></i>
                                    </button>
                                @else
                                    <span class="text-secondary">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="empty-state">
                                    <i class="bi bi-recycle" aria-hidden="true"></i>
                                    <strong>Tidak ada transaksi yang cocok</strong>
                                    <span>Ubah filter atau tambahkan setoran baru.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $deposits->links() }}
    </section>

    @foreach($deposits as $d)
        @if($d->status === 'berhasil')
            <div class="modal fade" id="cancel{{ $d->id }}" tabindex="-1" aria-labelledby="cancelLabel{{ $d->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form class="modal-content" method="post" action="{{ route('admin.deposits.cancel', $d) }}" data-loading-form>
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="cancelLabel{{ $d->id }}">Batalkan Setoran</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <p>Setoran <strong>{{ $d->transaction_code }}</strong> akan dibatalkan dan saldo nasabah disesuaikan.</p>
                            <label for="reason{{ $d->id }}">Alasan pembatalan</label>
                            <textarea class="form-control" id="reason{{ $d->id }}" name="cancellation_reason" required></textarea>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-light" type="button" data-bs-dismiss="modal">Tutup</button>
                            <button type="submit" class="btn btn-danger motion-submit">
                                <span class="button-label">Batalkan</span>
                                <span class="button-spinner" aria-hidden="true"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endforeach

    <div class="modal fade" id="addDeposit" tabindex="-1" aria-labelledby="addDepositLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" action="{{ route('admin.deposits.store') }}" data-deposit-form data-loading-form>
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="addDepositLabel">Tambah Setoran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label for="depositUser">Nasabah</label>
                        <select class="form-control" name="user_id" id="depositUser" required>
                            <option value="">Pilih nasabah</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label for="depositDate">Tanggal</label>
                        <input class="form-control" id="depositDate" type="date" name="transaction_date" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="mb-2">
                        <label for="wasteSelect">Jenis Sampah</label>
                        <select class="form-control waste-select" name="waste_type_id" id="wasteSelect" required>
                            <option value="">Pilih sampah</option>
                            @foreach($wastes as $w)
                                <option value="{{ $w->id }}" data-price="{{ $w->price_per_kg }}">
                                    {{ $w->name }} - Rp {{ number_format($w->price_per_kg, 0, ',', '.') }}/kg
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label for="weightInput">Berat (kg)</label>
                        <input class="form-control" type="number" step="0.01" min="0.01" name="weight" id="weightInput" required>
                    </div>
                    <div class="mb-2">
                        <label for="totalPreview">Total</label>
                        <input class="form-control" id="totalPreview" data-total-output aria-live="polite" readonly>
                    </div>
                    <label for="depositNotes">Catatan</label>
                    <textarea class="form-control" id="depositNotes" name="notes"></textarea>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-light" type="button" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-green motion-submit">
                        <span class="button-label">Simpan Setoran</span>
                        <span class="button-spinner" aria-hidden="true"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
