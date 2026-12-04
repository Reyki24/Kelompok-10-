@extends('layouts.app')
@section('title', 'Penarikan Saldo')
@section('header', 'Penarikan Saldo')

@section('content')
    <div class="page-head">
        <div>
            <h2>Pengajuan Penarikan</h2>
            <p>Pengajuan menunggu akan dicadangkan dari saldo tersedia sampai diproses Admin.</p>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <section class="card-box p-4" data-motion-reveal>
                <span class="text-secondary">Saldo Tersedia</span>
                <h3>Rp {{ number_format($availableBalance, 0, ',', '.') }}</h3>
                <p class="small text-secondary">
                    Saldo saat ini Rp {{ number_format($user->balance, 0, ',', '.') }}.
                    @if ($pendingAmount > 0)
                        Rp {{ number_format($pendingAmount, 0, ',', '.') }} sedang dicadangkan pada pengajuan menunggu.
                    @endif
                </p>
                <hr>
                <form method="post" action="{{ route('nasabah.withdrawal.store') }}" data-loading-form data-confirm-message="Ajukan penarikan ini? Saldo hanya berkurang setelah pengajuan disetujui.">
                    @csrf
                    <label class="form-label" for="withdrawalAmount">Jumlah Penarikan</label>
                    <input class="form-control mb-2" id="withdrawalAmount" type="number" min="100" max="{{ $availableBalance }}" step="0.01" name="amount" required aria-describedby="withdrawalPreview">
                    <p class="small text-secondary" id="withdrawalPreview" data-withdrawal-preview data-balance="{{ $availableBalance }}" aria-live="polite">
                        Saldo yang tersedia untuk diajukan: Rp {{ number_format($availableBalance, 0, ',', '.') }}.
                    </p>
                    <label class="form-label" for="withdrawalNotes">Catatan</label>
                    <textarea class="form-control mb-3" id="withdrawalNotes" name="notes" maxlength="1000"></textarea>
                    @if ($errors->any())
                        <div class="text-danger mb-2" role="alert" aria-live="polite">{{ $errors->first() }}</div>
                    @endif
                    <button class="btn-green w-100 motion-submit" type="submit">
                        <span class="button-label">Ajukan Penarikan</span>
                        <span class="button-spinner" aria-hidden="true"></span>
                    </button>
                </form>
            </section>
        </div>

        <div class="col-lg-7">
            <section class="card-box p-3" data-motion-reveal>
                <h3>Riwayat Pengajuan</h3>
                <div class="table-wrap">
                    <table class="table" data-motion-table>
                        <thead>
                            <tr><th>Tanggal</th><th>Nominal</th><th>Status</th><th>Alasan</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($requests as $withdrawalRequest)
                                <tr>
                                    <td>{{ $withdrawalRequest->request_date->format('d/m/Y') }}</td>
                                    <td>Rp {{ number_format($withdrawalRequest->amount, 0, ',', '.') }}</td>
                                    <td>
                                        <span class="badge-status {{ $withdrawalRequest->status === 'disetujui' ? 'bg-success-soft' : ($withdrawalRequest->status === 'ditolak' ? 'bg-danger-soft' : 'bg-warning-soft') }}">
                                            {{ ucfirst($withdrawalRequest->status) }}
                                        </span>
                                    </td>
                                    <td>{{ $withdrawalRequest->rejection_reason ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">
                                        <div class="empty-state">
                                            <i class="bi bi-wallet2" aria-hidden="true"></i>
                                            <strong>Belum ada pengajuan</strong>
                                            <span>Pengajuan penarikan saldo akan terlihat di sini.</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $requests->links() }}
            </section>
        </div>
    </div>
@endsection
