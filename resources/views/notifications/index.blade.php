@extends('layouts.app')
@section('title', 'Notifikasi')
@section('header', 'Notifikasi')

@section('content')
    <div class="page-head">
        <div>
            <h2>Notifikasi Saya</h2>
            <p>Informasi pengajuan dan pemeriksaan yang berkaitan dengan akun Anda.</p>
        </div>
        @if ($hasUnreadNotifications)
            <form method="post" action="{{ route('notifications.read-all') }}">
                @csrf
                <button class="btn btn-outline-success" type="submit">Tandai semua dibaca</button>
            </form>
        @endif
    </div>

    <section class="card-box p-3" data-motion-reveal>
        <div class="table-wrap">
            <table class="table" data-motion-table>
                <thead>
                    <tr><th scope="col">Notifikasi</th><th scope="col">Waktu</th><th scope="col">Status</th><th scope="col">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($notifications as $notification)
                        <tr>
                            <td>
                                <strong>{{ $notification->data['title'] ?? 'Informasi RecycleHub' }}</strong>
                                <div>{{ $notification->data['message'] ?? 'Ada pembaruan pada akun Anda.' }}</div>
                            </td>
                            <td>{{ $notification->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $notification->read_at ? 'Dibaca' : 'Belum dibaca' }}</td>
                            <td>
                                <form method="post" action="{{ route('notifications.open', $notification->id) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-success" type="submit">Buka</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="empty-state">
                                    <i class="bi bi-bell" aria-hidden="true"></i>
                                    <strong>Belum ada notifikasi</strong>
                                    <span>Pembaruan terkait pengajuan akan ditampilkan di sini.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $notifications->links() }}
    </section>
@endsection
