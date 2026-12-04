@extends('layouts.app')
@section('title', 'Riwayat Transaksi')
@section('header', 'Riwayat Transaksi')

@section('content')
    <div class="page-head">
        <div>
            <h2>Riwayat Transaksi Saya</h2>
            <p>Hanya transaksi dan perubahan saldo milik akun Anda yang ditampilkan.</p>
        </div>
    </div>

    <section class="card-box p-3" data-motion-reveal>
        <form class="toolbar mb-3" method="get" action="{{ route('nasabah.transactions') }}">
            <label class="visually-hidden" for="transactionType">Jenis transaksi</label>
            <select class="form-select" id="transactionType" name="type">
                <option value="">Semua jenis</option>
                <option value="deposit" @selected(request('type') === 'deposit')>Setoran</option>
                <option value="withdrawal" @selected(request('type') === 'withdrawal')>Penarikan</option>
                <option value="adjustment" @selected(request('type') === 'adjustment')>Penyesuaian</option>
            </select>
            <button class="btn-green" type="submit">Filter</button>
            <a class="btn btn-outline-success" href="{{ route('nasabah.transactions') }}">Reset</a>
        </form>

        <p>{{ $transactions->total() }} transaksi ditemukan.</p>
        <div class="table-wrap">
            <table class="table" data-motion-table>
                <thead>
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Jenis</th>
                        <th scope="col">Keterangan</th>
                        <th scope="col">Perubahan Saldo</th>
                        <th scope="col">Saldo Setelahnya</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $transaction)
                        <tr>
                            <td>{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ match ($transaction->type) {
                                'deposit' => 'Setoran',
                                'withdrawal' => 'Penarikan',
                                'adjustment' => 'Penyesuaian',
                                default => ucfirst($transaction->type),
                            } }}</td>
                            <td>{{ $transaction->description }}</td>
                            <td>{{ $transaction->type === 'withdrawal' || $transaction->amount < 0 ? '-' : '+' }}Rp {{ number_format(abs((float) $transaction->amount), 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($transaction->balance_after, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <i class="bi bi-receipt" aria-hidden="true"></i>
                                    <strong>Belum ada riwayat transaksi</strong>
                                    <span>Setoran dan penarikan yang disetujui akan muncul di sini.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $transactions->links() }}
    </section>
@endsection
