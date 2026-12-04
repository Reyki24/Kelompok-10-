@extends('layouts.app')
@section('title', 'Kelola Petugas')
@section('header', 'Kelola Petugas')

@section('content')
    <div class="page-head">
        <div>
            <h2>Kelola Akun Petugas</h2>
            <p>Buat akun Petugas dan atur status aksesnya.</p>
        </div>
    </div>

    <section class="card-box p-3 mb-3" data-motion-reveal>
        <h3>Tambah Petugas</h3>
        <form method="post" action="{{ route('admin.petugas.store') }}" data-loading-form>
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="newStaffName">Nama Lengkap</label>
                    <input class="form-control" id="newStaffName" name="name" value="{{ old('name') }}" required maxlength="150">
                    @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="newStaffUsername">Username</label>
                    <input class="form-control" id="newStaffUsername" name="username" value="{{ old('username') }}" required maxlength="50">
                    @error('username')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="newStaffEmail">Email</label>
                    <input class="form-control" id="newStaffEmail" type="email" name="email" value="{{ old('email') }}" required maxlength="150">
                    @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="newStaffPhone">Nomor HP</label>
                    <input class="form-control" id="newStaffPhone" type="tel" name="phone" value="{{ old('phone') }}" maxlength="20">
                    @error('phone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="newStaffPassword">Password Awal</label>
                    <input class="form-control" id="newStaffPassword" type="password" name="password" required minlength="8" autocomplete="new-password">
                    @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="newStaffStatus">Status Akun</label>
                    <select class="form-select" id="newStaffStatus" name="status" required>
                        <option value="aktif" @selected(old('status', 'aktif') === 'aktif')>Aktif</option>
                        <option value="nonaktif" @selected(old('status') === 'nonaktif')>Nonaktif</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn-green mt-3 motion-submit">
                <span class="button-label">Buat Akun Petugas</span>
                <span class="button-spinner" aria-hidden="true"></span>
            </button>
        </form>
    </section>

    <section class="card-box p-3" data-motion-reveal>
        <div class="dashboard-section-heading">
            <div>
                <h3>Daftar Petugas</h3>
                <p>{{ $users->total() }} akun ditemukan.</p>
            </div>
        </div>

        <form class="toolbar mb-3" method="get" action="{{ route('admin.petugas') }}">
            <input class="form-control" name="search" value="{{ request('search') }}" placeholder="Cari nama, username, email, atau HP">
            <select class="form-select" name="status" aria-label="Filter status akun">
                <option value="">Semua Status</option>
                <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
            </select>
            <button class="btn-green" type="submit">Cari</button>
            <a class="btn btn-outline-success" href="{{ route('admin.petugas') }}">Reset</a>
        </form>

        <div class="table-wrap">
            <table class="table" data-motion-table>
                <thead>
                    <tr>
                        <th scope="col">Petugas</th>
                        <th scope="col">Username</th>
                        <th scope="col">Email</th>
                        <th scope="col">Nomor HP</th>
                        <th scope="col">Status</th>
                        <th scope="col">Ubah Akun</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td><strong>{{ $user->name }}</strong></td>
                            <td>{{ $user->username }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->phone ?: '—' }}</td>
                            <td>
                                <span class="badge-status {{ $user->status === 'aktif' ? 'bg-success-soft' : 'bg-danger-soft' }}">
                                    {{ ucfirst($user->status) }}
                                </span>
                            </td>
                            <td>
                                <form class="d-grid gap-2" method="post" action="{{ route('admin.petugas.update', $user) }}" data-loading-form>
                                    @csrf
                                    @method('PUT')
                                    <input class="form-control form-control-sm" name="name" value="{{ $user->name }}" aria-label="Nama {{ $user->username }}" required maxlength="150">
                                    <input class="form-control form-control-sm" name="username" value="{{ $user->username }}" aria-label="Username {{ $user->username }}" required maxlength="50">
                                    <input class="form-control form-control-sm" type="email" name="email" value="{{ $user->email }}" aria-label="Email {{ $user->username }}" required maxlength="150">
                                    <input class="form-control form-control-sm" type="tel" name="phone" value="{{ $user->phone }}" aria-label="Nomor HP {{ $user->username }}" maxlength="20">
                                    <input class="form-control form-control-sm" type="password" name="password" placeholder="Password baru (opsional)" aria-label="Password baru {{ $user->username }}" autocomplete="new-password" minlength="8">
                                    <div class="d-flex gap-2">
                                        <select class="form-select form-select-sm" name="status" aria-label="Status {{ $user->username }}" required>
                                            <option value="aktif" @selected($user->status === 'aktif')>Aktif</option>
                                            <option value="nonaktif" @selected($user->status === 'nonaktif')>Nonaktif</option>
                                        </select>
                                        <button class="btn btn-sm btn-outline-success motion-submit" type="submit">
                                            <span class="button-label">Simpan</span>
                                            <span class="button-spinner" aria-hidden="true"></span>
                                        </button>
                                    </div>
                                </form>
                                <form method="post" action="{{ route('admin.petugas.delete', $user) }}" data-loading-form data-confirm-message="Arsipkan akun Petugas {{ $user->name }}? Riwayat pemeriksaan akan tetap disimpan.">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger mt-2" type="submit">Arsipkan Akun</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <i class="bi bi-person-badge" aria-hidden="true"></i>
                                    <strong>Belum ada akun Petugas</strong>
                                    <span>Buat akun Petugas menggunakan formulir di atas.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $users->links() }}
    </section>
@endsection
