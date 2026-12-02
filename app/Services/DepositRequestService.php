<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\DepositRequest;
use App\Models\User;
use App\Models\WasteType;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DepositRequestService
{
    public function __construct(private BalanceService $balanceService) {}

    public function submit(
        User $customer,
        int $wasteTypeId,
        string $estimatedWeight,
        ?string $customerNote,
    ): DepositRequest {
        return DB::transaction(function () use ($customer, $wasteTypeId, $estimatedWeight, $customerNote): DepositRequest {
            $wasteType = $this->activeWasteType($wasteTypeId);
            $requestDate = now();
            $pricePerKg = (string) $wasteType->price_per_kg;

            return DepositRequest::query()->create([
                'request_code' => 'REQ-'.$requestDate->format('Ymd').'-'.Str::upper((string) Str::uuid()),
                'user_id' => $customer->id,
                'waste_type_id' => $wasteType->id,
                'estimated_weight' => $estimatedWeight,
                'price_per_kg' => $pricePerKg,
                'estimated_total' => $this->calculateTotal($estimatedWeight, $pricePerKg),
                'customer_note' => $customerNote,
                'status' => DepositRequest::STATUS_WAITING,
                'request_date' => $requestDate,
            ]);
        });
    }

    public function revise(
        DepositRequest $depositRequest,
        User $customer,
        int $wasteTypeId,
        string $estimatedWeight,
        ?string $customerNote,
    ): DepositRequest {
        return DB::transaction(function () use ($depositRequest, $customer, $wasteTypeId, $estimatedWeight, $customerNote): DepositRequest {
            $lockedRequest = DepositRequest::query()
                ->whereKey($depositRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->user_id !== $customer->id) {
                throw new AuthorizationException;
            }

            if ($lockedRequest->status !== DepositRequest::STATUS_REVISION || $lockedRequest->deposit_id !== null) {
                throw new AuthorizationException('Pengajuan hanya dapat diedit setelah admin meminta revisi.');
            }

            $wasteType = $this->activeWasteType($wasteTypeId);
            $pricePerKg = (string) $wasteType->price_per_kg;

            $lockedRequest->update([
                'waste_type_id' => $wasteType->id,
                'estimated_weight' => $estimatedWeight,
                'price_per_kg' => $pricePerKg,
                'estimated_total' => $this->calculateTotal($estimatedWeight, $pricePerKg),
                'customer_note' => $customerNote,
                'status' => DepositRequest::STATUS_WAITING,
                'verified_by' => null,
                'verified_at' => null,
            ]);

            return $lockedRequest->refresh();
        });
    }

    /**
     * @param  array{actual_weight: string, actual_price_per_kg: string, admin_note?: ?string}  $data
     */
    public function approve(DepositRequest $depositRequest, User $admin, array $data): Deposit
    {
        return DB::transaction(function () use ($depositRequest, $admin, $data): Deposit {
            $lockedRequest = $this->lockReviewableRequest($depositRequest);
            $customer = User::query()->lockForUpdate()->findOrFail($lockedRequest->user_id);
            $wasteType = $lockedRequest->wasteType()->withTrashed()->firstOrFail();
            $actualWeight = number_format((float) $data['actual_weight'], 2, '.', '');
            $actualPricePerKg = number_format((float) $data['actual_price_per_kg'], 2, '.', '');
            $actualTotal = $this->calculateTotal($actualWeight, $actualPricePerKg);
            $verifiedAt = now();

            $deposit = Deposit::query()->create([
                'transaction_code' => 'DEP-'.$verifiedAt->format('YmdHis').'-'.Str::upper(Str::random(8)),
                'user_id' => $customer->id,
                'waste_type_id' => $wasteType->id,
                'transaction_date' => $verifiedAt->toDateString(),
                'weight' => $actualWeight,
                'price_per_kg' => $actualPricePerKg,
                'total_amount' => $actualTotal,
                'notes' => $lockedRequest->customer_note,
                'processed_by' => $admin->id,
                'status' => 'berhasil',
            ]);

            $this->balanceService->add(
                $customer,
                'deposit',
                $actualTotal,
                $deposit->id,
                Deposit::class,
                'Setoran nasabah '.$wasteType->name.' ('.$lockedRequest->request_code.')',
                $admin->id,
            );

            $lockedRequest->update([
                'actual_weight' => $actualWeight,
                'actual_price_per_kg' => $actualPricePerKg,
                'actual_total' => $actualTotal,
                'admin_note' => $data['admin_note'] ?? null,
                'status' => DepositRequest::STATUS_COMPLETED,
                'verified_by' => $admin->id,
                'verified_at' => $verifiedAt,
                'deposit_id' => $deposit->id,
            ]);

            return $deposit;
        });
    }

    public function reject(DepositRequest $depositRequest, User $admin, string $reason): void
    {
        DB::transaction(function () use ($depositRequest, $admin, $reason): void {
            $lockedRequest = $this->lockReviewableRequest($depositRequest);
            $lockedRequest->update([
                'admin_note' => $reason,
                'status' => DepositRequest::STATUS_REJECTED,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);
        });
    }

    public function requestRevision(DepositRequest $depositRequest, User $admin, string $note): void
    {
        DB::transaction(function () use ($depositRequest, $admin, $note): void {
            $lockedRequest = $this->lockReviewableRequest($depositRequest);
            $lockedRequest->update([
                'admin_note' => $note,
                'status' => DepositRequest::STATUS_REVISION,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);
        });
    }

    private function lockReviewableRequest(DepositRequest $depositRequest): DepositRequest
    {
        $lockedRequest = DepositRequest::query()
            ->whereKey($depositRequest->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        if (! $lockedRequest->canBeReviewed()) {
            throw ValidationException::withMessages([
                'status' => 'Pengajuan ini sudah diproses dan tidak dapat diverifikasi kembali.',
            ]);
        }

        return $lockedRequest;
    }

    private function activeWasteType(int $wasteTypeId): WasteType
    {
        $wasteType = WasteType::query()
            ->where('status', 'aktif')
            ->lockForUpdate()
            ->find($wasteTypeId);

        if (! $wasteType) {
            throw ValidationException::withMessages([
                'waste_type_id' => 'Jenis sampah sudah tidak tersedia. Silakan pilih jenis sampah yang aktif.',
            ]);
        }

        return $wasteType;
    }

    private function calculateTotal(string $weight, string $pricePerKg): string
    {
        return number_format(round((float) $weight * (float) $pricePerKg, 2), 2, '.', '');
    }
}
