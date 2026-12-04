@extends('layouts.app')
@section('title', 'Detail Pemeriksaan Setoran')
@section('header', 'Detail Pemeriksaan')

@section('content')
    <div class="page-head request-detail-heading">
        <div>
            <span class="page-eyebrow"><i class="bi bi-clipboard2-check" aria-hidden="true"></i> Pemeriksaan Petugas</span>
            <h2>{{ $depositRequest->request_code }}</h2>
            <p>Diajukan pada {{ $depositRequest->request_date->format('d/m/Y H:i') }}</p>
        </div>
        <span class="badge-status {{ $depositRequest->statusBadgeClass() }}">{{ $depositRequest->statusLabel() }}</span>
    </div>

    <section class="card-box request-detail-card mb-3" data-motion-reveal>
        <h3>Informasi Pengajuan</h3>
        <div class="request-detail-grid">
            <div class="request-detail-item"><span>Nasabah</span><strong>{{ $depositRequest->user->name }}</strong></div>
            <div class="request-detail-item"><span>Kode Pengajuan</span><strong>{{ $depositRequest->request_code }}</strong></div>
            <div class="request-detail-item"><span>Jenis Sampah Diajukan</span><strong>{{ $depositRequest->wasteType->name }}</strong></div>
            <div class="request-detail-item"><span>Harga Saat Diajukan</span><strong>Rp {{ number_format($depositRequest->price_per_kg, 0, ',', '.') }}/kg</strong></div>
            <div class="request-detail-item"><span>Estimasi Berat</span><strong>{{ number_format($depositRequest->estimated_weight, 2, ',', '.') }} kg</strong></div>
            <div class="request-detail-item"><span>Estimasi Nilai</span><strong>Rp {{ number_format($depositRequest->estimated_total, 0, ',', '.') }}</strong></div>
            <div class="request-detail-item request-detail-note"><span>Catatan Nasabah</span><p>{{ $depositRequest->customer_note ?: 'Tidak ada catatan.' }}</p></div>
        </div>
    </section>

    @if($depositRequest->canBeInspected())
        <section class="card-box request-form-card" data-motion-reveal>
            <h3>Mulai Pemeriksaan</h3>
            <p>Setelah dimulai, pengajuan akan dikunci untuk Petugas ini agar tidak diperiksa ganda.</p>
            <form method="post" action="{{ route('petugas.inspections.start', $depositRequest) }}" data-loading-form>
                @csrf
                <button class="btn-green motion-submit" type="submit">
                    <span class="button-label"><i class="bi bi-play-circle" aria-hidden="true"></i> Mulai Pemeriksaan</span>
                    <span class="button-spinner" aria-hidden="true"></span>
                </button>
            </form>
        </section>
    @elseif($depositRequest->status === \App\Models\DepositRequest::STATUS_INSPECTING)
        <section class="card-box request-form-card" data-motion-reveal>
            <div class="dashboard-section-heading">
                <div>
                    <h3>Hasil Pemeriksaan Fisik</h3>
                    <p>Jenis sampah dan harga aktual ditetapkan berdasarkan kategori yang diperiksa. Saldo belum berubah sampai Admin menyetujui.</p>
                </div>
            </div>
            <form method="post" action="{{ route('petugas.inspections.submit', $depositRequest) }}" data-loading-form>
                @csrf
                <div class="request-form-grid">
                    <div class="request-form-field">
                        <label class="form-label" for="actualWasteType">Jenis Sampah Aktual <span class="text-danger">*</span></label>
                        <select class="form-select" id="actualWasteType" name="actual_waste_type_id" required>
                            <option value="">Pilih jenis sampah</option>
                            @foreach($wastes as $waste)
                                <option value="{{ $waste->id }}" @selected((string) old('actual_waste_type_id', $depositRequest->actual_waste_type_id) === (string) $waste->id)>
                                    {{ $waste->name }} — Rp {{ number_format($waste->price_per_kg, 0, ',', '.') }}/kg
                                </option>
                            @endforeach
                        </select>
                        @error('actual_waste_type_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="request-form-field">
                        <label class="form-label" for="actualWeight">Berat Aktual (kg) <span class="text-danger">*</span></label>
                        <input class="form-control" id="actualWeight" type="number" name="actual_weight" min="0.01" max="99999999.99" step="0.01" value="{{ old('actual_weight', $depositRequest->actual_weight) }}" required>
                        @error('actual_weight')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="request-form-field request-form-field-wide">
                        <label class="form-label" for="inspectionNote">Catatan Pemeriksaan</label>
                        <textarea class="form-control" id="inspectionNote" name="inspection_note" rows="3" maxlength="1000">{{ old('inspection_note', $depositRequest->inspection_note) }}</textarea>
                        @error('inspection_note')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="request-form-actions">
                    <a class="btn btn-light" href="{{ route('petugas.inspections.index') }}">Kembali</a>
                    <button class="btn-green motion-submit" type="submit">
                        <span class="button-label"><i class="bi bi-send-check" aria-hidden="true"></i> Kirim ke Admin</span>
                        <span class="button-spinner" aria-hidden="true"></span>
                    </button>
                </div>
            </form>
        </section>
    @endif
@endsection
