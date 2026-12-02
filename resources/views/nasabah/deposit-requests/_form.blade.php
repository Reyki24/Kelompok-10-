@php
    $depositRequest = $depositRequest ?? null;
    $isEditing = $depositRequest !== null;
    $selectedWasteId = old('waste_type_id', $depositRequest?->waste_type_id);
    $estimatedWeight = old('estimated_weight', $depositRequest?->estimated_weight);
    $selectedWaste = $wastes->firstWhere('id', (int) $selectedWasteId);
    $currentPrice = $selectedWaste?->price_per_kg;
    $estimatedTotal = $currentPrice !== null && $estimatedWeight !== null && $estimatedWeight !== ''
        ? round((float) $currentPrice * (float) $estimatedWeight, 2)
        : ($isEditing ? $depositRequest->estimated_total : '');
    $action = $isEditing
        ? route('nasabah.deposit-requests.update', $depositRequest)
        : route('nasabah.deposit-requests.store');
@endphp

<section class="card-box request-form-card" data-motion-reveal>
    <form method="post" action="{{ $action }}" data-estimate-form data-loading-form>
        @csrf
        @if($isEditing)
            @method('PUT')
        @endif

        <div class="request-form-grid">
            <div class="request-form-field">
                <label for="customerName">Nama Nasabah</label>
                <input class="form-control" id="customerName" value="{{ auth()->user()->name }}" readonly aria-readonly="true">
                <div class="form-text">Diambil otomatis dari akun yang sedang masuk.</div>
            </div>

            <div class="request-form-field">
                <label for="wasteTypeId">Jenis Sampah <span class="text-danger">*</span></label>
                <select class="form-select" id="wasteTypeId" name="waste_type_id" required data-estimate-waste>
                    <option value="">Pilih jenis sampah</option>
                    @foreach($wastes as $waste)
                        <option
                            value="{{ $waste->id }}"
                            data-price="{{ $waste->price_per_kg }}"
                            @selected((string) $selectedWasteId === (string) $waste->id)
                        >
                            {{ $waste->name }}
                        </option>
                    @endforeach
                </select>
                @error('waste_type_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>

            <div class="request-form-field">
                <label for="requestPricePerKg">Harga per Kg</label>
                <input
                    class="form-control"
                    id="requestPricePerKg"
                    value="{{ $currentPrice !== null ? 'Rp '.number_format($currentPrice, 0, ',', '.').' / kg' : '' }}"
                    readonly
                    aria-live="polite"
                    data-estimate-price
                >
                <div class="form-text">Mengikuti harga aktif yang ditetapkan admin.</div>
            </div>

            <div class="request-form-field">
                <label for="estimatedWeight">Estimasi Berat (kg) <span class="text-danger">*</span></label>
                <input
                    class="form-control"
                    id="estimatedWeight"
                    type="number"
                    name="estimated_weight"
                    min="0.01"
                    max="99999999.99"
                    step="0.01"
                    value="{{ $estimatedWeight }}"
                    placeholder="Contoh: 2.50"
                    required
                    data-estimate-weight
                >
                @error('estimated_weight')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>

            <div class="request-form-field">
                <label for="estimatedTotal">Estimasi Total</label>
                <input
                    class="form-control"
                    id="estimatedTotal"
                    value="{{ $estimatedTotal !== '' ? 'Rp '.number_format($estimatedTotal, 0, ',', '.') : '' }}"
                    readonly
                    aria-live="polite"
                    data-estimate-total
                >
                <div class="form-text">Nilai akhir ditentukan setelah berat aktual diverifikasi.</div>
            </div>

            <div class="request-form-field">
                <label for="requestDate">Tanggal Pengajuan</label>
                <input
                    class="form-control"
                    id="requestDate"
                    value="{{ ($depositRequest?->request_date ?? now())->format('d/m/Y H:i') }}"
                    readonly
                >
            </div>

            <div class="request-form-field request-form-field-wide">
                <label for="customerNote">Catatan Nasabah</label>
                <textarea
                    class="form-control"
                    id="customerNote"
                    name="customer_note"
                    rows="3"
                    maxlength="1000"
                    placeholder="Informasi tambahan tentang setoran (opsional)"
                >{{ old('customer_note', $depositRequest?->customer_note) }}</textarea>
                @error('customer_note')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="request-form-actions">
            <a class="btn btn-light" href="{{ $isEditing ? route('nasabah.deposit-requests.show', $depositRequest) : route('nasabah.deposit-requests.index') }}">Batal</a>
            <button type="submit" class="btn-green motion-submit">
                <span class="button-label">{{ $isEditing ? 'Kirim Ulang Pengajuan' : 'Ajukan Setoran' }}</span>
                <span class="button-spinner" aria-hidden="true"></span>
            </button>
        </div>
    </form>
</section>
