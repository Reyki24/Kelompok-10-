@extends('layouts.app')
@section('title', 'Data Nasabah')
@section('header', 'Data Nasabah')

@section('content')
    <div class="page-head">
        <h2>Data Nasabah</h2>
        <button class="btn-green" data-bs-toggle="modal" data-bs-target="#addUser">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Nasabah
        </button>
    </div>

    <div class="card-box p-3">
        <form class="toolbar">
            <input class="form-control" name="search" value="{{ request('search') }}" placeholder="Cari nama, username, email, atau HP">
            <select class="form-control" name="status" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
            </select>
            <button type="submit" class="btn-green">Cari</button>
        </form>

        <div class="table-wrap">
            <table class="table" data-motion-table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>No. HP</th>
                        <th>Email</th>
                        <th>Saldo</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $i => $u)
                        <tr>
                            <td>{{ $users->firstItem() + $i }}</td>
                            <td>{{ $u->name }}</td>
                            <td>{{ $u->username }}</td>
                            <td>{{ $u->phone }}</td>
                            <td>{{ $u->email }}</td>
                            <td>Rp {{ number_format($u->balance, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge-status {{ $u->trashed() ? 'bg-secondary' : ($u->status === 'aktif' ? 'bg-success-soft' : 'bg-danger-soft') }}">
                                    {{ $u->trashed() ? 'Dihapus' : ucfirst($u->status) }}
                                </span>
                            </td>
                            <td>
                                @if($u->trashed())
                                    <span class="text-secondary">Tidak dapat diedit</span>
                                @else
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-success"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editUser-{{ $u->id }}"
                                        aria-label="Edit nasabah {{ $u->name }}"
                                    >
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </button>
                                    <form
                                        class="d-inline"
                                        method="post"
                                        action="{{ route('admin.users.delete', $u) }}"
                                        data-loading-form
                                        data-confirm-message="Hapus nasabah {{ $u->name }}?"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger motion-submit" aria-label="Hapus nasabah {{ $u->name }}">
                                            <i class="bi bi-trash button-label" aria-hidden="true"></i>
                                            <span class="button-spinner" aria-hidden="true"></span>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-secondary py-4">Belum ada data nasabah.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $users->links() }}
    </div>

    @foreach($users as $u)
        @if(!$u->trashed())
            @php($isInvalidEdit = $errors->any() && (string) old('_edit_user_id') === (string) $u->id)
            <div class="modal fade" id="editUser-{{ $u->id }}" tabindex="-1" aria-labelledby="editUserLabel-{{ $u->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form class="modal-content" method="post" action="{{ route('admin.users.update', $u) }}" data-loading-form>
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_edit_user_id" value="{{ $u->id }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="editUserLabel-{{ $u->id }}">Edit Nasabah</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-2">
                                <label for="edit-user-name-{{ $u->id }}">Nama</label>
                                <input
                                    class="form-control {{ $isInvalidEdit && $errors->has('name') ? 'is-invalid' : '' }}"
                                    id="edit-user-name-{{ $u->id }}"
                                    name="name"
                                    value="{{ $isInvalidEdit ? old('name', $u->name) : $u->name }}"
                                    required
                                >
                                @if($isInvalidEdit && $errors->has('name'))
                                    <div class="invalid-feedback d-block" role="alert">{{ $errors->first('name') }}</div>
                                @endif
                            </div>
                            <div class="mb-2">
                                <label for="edit-user-username-{{ $u->id }}">Username</label>
                                <input
                                    class="form-control {{ $isInvalidEdit && $errors->has('username') ? 'is-invalid' : '' }}"
                                    id="edit-user-username-{{ $u->id }}"
                                    name="username"
                                    value="{{ $isInvalidEdit ? old('username', $u->username) : $u->username }}"
                                    required
                                >
                                @if($isInvalidEdit && $errors->has('username'))
                                    <div class="invalid-feedback d-block" role="alert">{{ $errors->first('username') }}</div>
                                @endif
                            </div>
                            <div class="mb-2">
                                <label for="edit-user-email-{{ $u->id }}">Email</label>
                                <input
                                    class="form-control {{ $isInvalidEdit && $errors->has('email') ? 'is-invalid' : '' }}"
                                    id="edit-user-email-{{ $u->id }}"
                                    type="email"
                                    name="email"
                                    value="{{ $isInvalidEdit ? old('email', $u->email) : $u->email }}"
                                    required
                                >
                                @if($isInvalidEdit && $errors->has('email'))
                                    <div class="invalid-feedback d-block" role="alert">{{ $errors->first('email') }}</div>
                                @endif
                            </div>
                            <div class="mb-2">
                                <label for="edit-user-phone-{{ $u->id }}">No. HP</label>
                                <input
                                    class="form-control {{ $isInvalidEdit && $errors->has('phone') ? 'is-invalid' : '' }}"
                                    id="edit-user-phone-{{ $u->id }}"
                                    name="phone"
                                    value="{{ $isInvalidEdit ? old('phone', $u->phone) : $u->phone }}"
                                >
                                @if($isInvalidEdit && $errors->has('phone'))
                                    <div class="invalid-feedback d-block" role="alert">{{ $errors->first('phone') }}</div>
                                @endif
                            </div>
                            <div class="mb-2">
                                <label for="edit-user-status-{{ $u->id }}">Status</label>
                                <select class="form-control {{ $isInvalidEdit && $errors->has('status') ? 'is-invalid' : '' }}" id="edit-user-status-{{ $u->id }}" name="status" required>
                                    <option value="aktif" @selected(($isInvalidEdit ? old('status', $u->status) : $u->status) === 'aktif')>Aktif</option>
                                    <option value="nonaktif" @selected(($isInvalidEdit ? old('status', $u->status) : $u->status) === 'nonaktif')>Nonaktif</option>
                                </select>
                                @if($isInvalidEdit && $errors->has('status'))
                                    <div class="invalid-feedback d-block" role="alert">{{ $errors->first('status') }}</div>
                                @endif
                            </div>
                            <div>
                                <label for="edit-user-password-{{ $u->id }}">Password baru (opsional)</label>
                                <input
                                    class="form-control {{ $isInvalidEdit && $errors->has('password') ? 'is-invalid' : '' }}"
                                    id="edit-user-password-{{ $u->id }}"
                                    type="password"
                                    name="password"
                                    autocomplete="new-password"
                                >
                                @if($isInvalidEdit && $errors->has('password'))
                                    <div class="invalid-feedback d-block" role="alert">{{ $errors->first('password') }}</div>
                                @endif
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn-green motion-submit">
                                <span class="button-label">Simpan</span>
                                <span class="button-spinner" aria-hidden="true"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endforeach

    <div class="modal fade" id="addUser" tabindex="-1" aria-labelledby="addUserLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" action="{{ route('admin.users.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="addUserLabel">Tambah Nasabah</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label for="new-user-name">Nama</label>
                        <input class="form-control" id="new-user-name" name="name" required>
                    </div>
                    <div class="mb-2">
                        <label for="new-user-username">Username</label>
                        <input class="form-control" id="new-user-username" name="username" required>
                    </div>
                    <div class="mb-2">
                        <label for="new-user-email">Email</label>
                        <input class="form-control" id="new-user-email" type="email" name="email" required>
                    </div>
                    <div class="mb-2">
                        <label for="new-user-phone">No. HP</label>
                        <input class="form-control" id="new-user-phone" name="phone">
                    </div>
                    <div class="mb-2">
                        <label for="new-user-password">Password</label>
                        <input class="form-control" id="new-user-password" type="password" name="password" required autocomplete="new-password">
                    </div>
                    <input type="hidden" name="status" value="aktif">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-green">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    @if($errors->any() && old('_edit_user_id'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const modal = document.getElementById(@json('editUser-'.old('_edit_user_id')));

                if (modal) {
                    bootstrap.Modal.getOrCreateInstance(modal).show();
                }
            });
        </script>
    @endif
@endsection
