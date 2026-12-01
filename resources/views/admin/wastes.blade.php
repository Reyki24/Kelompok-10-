@extends('layouts.app')
@section('title', 'Jenis & Harga Sampah')
@section('header', 'Jenis & Harga Sampah')

@section('content')
    <div class="page-head">
        <h2>Jenis &amp; Harga Sampah</h2>
        <button class="btn-green" data-bs-toggle="modal" data-bs-target="#addWaste">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Sampah
        </button>
    </div>

    <div class="card-box p-3">
        <div class="table-wrap">
            <table class="table" data-motion-table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Jenis Sampah</th>
                        <th>Harga/kg</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($wastes as $i => $w)
                        <tr>
                            <td>{{ $wastes->firstItem() + $i }}</td>
                            <td>{{ $w->name }}</td>
                            <td>Rp {{ number_format($w->price_per_kg, 0, ',', '.') }}/kg</td>
                            <td>
                                <span class="badge-status {{ $w->trashed() ? 'bg-secondary' : ($w->status === 'aktif' ? 'bg-success-soft' : 'bg-danger-soft') }}">
                                    {{ $w->trashed() ? 'Dihapus' : ucfirst($w->status) }}
                                </span>
                            </td>
                            <td>
                                @if($w->trashed())
                                    <span class="text-secondary">Tidak dapat diedit</span>
                                @else
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-success"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editWaste-{{ $w->id }}"
                                        aria-label="Edit jenis sampah {{ $w->name }}"
                                    >
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </button>
                                    <form
                                        class="d-inline"
                                        method="post"
                                        action="{{ route('admin.wastes.delete', $w) }}"
                                        data-loading-form
                                        data-confirm-message="Nonaktifkan jenis sampah {{ $w->name }}?"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger motion-submit" aria-label="Nonaktifkan {{ $w->name }}">
                                            <i class="bi bi-trash button-label" aria-hidden="true"></i>
                                            <span class="button-spinner" aria-hidden="true"></span>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-secondary py-4">Belum ada jenis sampah.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $wastes->links() }}
    </div>

    @foreach($wastes as $w)
        @if(!$w->trashed())
            @php($isInvalidEdit = $errors->any() && (string) old('_edit_waste_id') === (string) $w->id)
            <div class="modal fade" id="editWaste-{{ $w->id }}" tabindex="-1" aria-labelledby="editWasteLabel-{{ $w->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form class="modal-content" method="post" action="{{ route('admin.wastes.update', $w) }}" data-loading-form>
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_edit_waste_id" value="{{ $w->id }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="editWasteLabel-{{ $w->id }}">Edit Jenis Sampah</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-2">
                                <label for="edit-waste-name-{{ $w->id }}">Nama</label>
                                <input
                                    class="form-control {{ $isInvalidEdit && $errors->has('name') ? 'is-invalid' : '' }}"
                                    id="edit-waste-name-{{ $w->id }}"
                                    name="name"
                                    value="{{ $isInvalidEdit ? old('name', $w->name) : $w->name }}"
                                    required
                                >
                                @if($isInvalidEdit && $errors->has('name'))
                                    <div class="invalid-feedback d-block" role="alert">{{ $errors->first('name') }}</div>
                                @endif
                            </div>
                            <div class="mb-2">
                                <label for="edit-waste-price-{{ $w->id }}">Harga/kg</label>
                                <input
                                    class="form-control {{ $isInvalidEdit && $errors->has('price_per_kg') ? 'is-invalid' : '' }}"
                                    id="edit-waste-price-{{ $w->id }}"
                                    type="number"
                                    name="price_per_kg"
                                    min="0"
                                    step="0.01"
                                    value="{{ $isInvalidEdit ? old('price_per_kg', $w->price_per_kg) : $w->price_per_kg }}"
                                    required
                                >
                                @if($isInvalidEdit && $errors->has('price_per_kg'))
                                    <div class="invalid-feedback d-block" role="alert">{{ $errors->first('price_per_kg') }}</div>
                                @endif
                            </div>
                            <div class="mb-2">
                                <label for="edit-waste-description-{{ $w->id }}">Deskripsi</label>
                                <textarea
                                    class="form-control {{ $isInvalidEdit && $errors->has('description') ? 'is-invalid' : '' }}"
                                    id="edit-waste-description-{{ $w->id }}"
                                    name="description"
                                >{{ $isInvalidEdit ? old('description', $w->description) : $w->description }}</textarea>
                                @if($isInvalidEdit && $errors->has('description'))
                                    <div class="invalid-feedback d-block" role="alert">{{ $errors->first('description') }}</div>
                                @endif
                            </div>
                            <div>
                                <label for="edit-waste-status-{{ $w->id }}">Status</label>
                                <select class="form-control {{ $isInvalidEdit && $errors->has('status') ? 'is-invalid' : '' }}" id="edit-waste-status-{{ $w->id }}" name="status" required>
                                    <option value="aktif" @selected(($isInvalidEdit ? old('status', $w->status) : $w->status) === 'aktif')>Aktif</option>
                                    <option value="nonaktif" @selected(($isInvalidEdit ? old('status', $w->status) : $w->status) === 'nonaktif')>Nonaktif</option>
                                </select>
                                @if($isInvalidEdit && $errors->has('status'))
                                    <div class="invalid-feedback d-block" role="alert">{{ $errors->first('status') }}</div>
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

    <div class="modal fade" id="addWaste" tabindex="-1" aria-labelledby="addWasteLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" action="{{ route('admin.wastes.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="addWasteLabel">Tambah Jenis Sampah</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label for="new-waste-name">Nama</label>
                        <input class="form-control" id="new-waste-name" name="name" required>
                    </div>
                    <div class="mb-2">
                        <label for="new-waste-price">Harga/kg</label>
                        <input class="form-control" id="new-waste-price" type="number" name="price_per_kg" min="0" step="0.01" required>
                    </div>
                    <div class="mb-2">
                        <label for="new-waste-description">Deskripsi</label>
                        <textarea class="form-control" id="new-waste-description" name="description"></textarea>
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
    @if($errors->any() && old('_edit_waste_id'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const modal = document.getElementById(@json('editWaste-'.old('_edit_waste_id')));

                if (modal) {
                    bootstrap.Modal.getOrCreateInstance(modal).show();
                }
            });
        </script>
    @endif
@endsection
