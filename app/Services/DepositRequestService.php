<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\DepositRequest;
use App\Models\DepositRequestInspection;
use App\Models\User;
use App\Models\WasteType;
use App\Notifications\DepositRequestStatusNotification;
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
        $this->ensureRole($customer, 'nasabah');

        return DB::transaction(function () use ($customer, $wasteTypeId, $estimatedWeight, $customerNote): DepositRequest {
            $wasteType = $this->activeWasteType($wasteTypeId);
            $requestDate = now();
            $pricePerKg = (string) $wasteType->price_per_kg;

            $depositRequest = DepositRequest::query()->create([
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

            $this->notifyActiveRole(
                'petugas',
                new DepositRequestStatusNotification(
                    'Pengajuan setoran baru',
                    'Pengajuan '.$depositRequest->request_code.' menunggu pemeriksaan Petugas.',
                    $depositRequest->id,
                    true,
                ),
            );

            return $depositRequest;
        });
    }

    public function revise(
        DepositRequest $depositRequest,
        User $customer,
        int $wasteTypeId,
        string $estimatedWeight,
        ?string $customerNote,
    ): DepositRequest {
        $this->ensureRole($customer, 'nasabah');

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
                'actual_weight' => null,
                'actual_price_per_kg' => null,
                'actual_total' => null,
                'actual_waste_type_id' => null,
                'inspected_by' => null,
                'inspection_started_at' => null,
                'inspected_at' => null,
                'inspection_note' => null,
                'rejection_reason' => null,
                'verified_by' => null,
                'verified_at' => null,
            ]);

            $this->notifyActiveRole(
                'petugas',
                new DepositRequestStatusNotification(
                    'Pengajuan setoran diperbarui',
                    'Pengajuan '.$lockedRequest->request_code.' siap diperiksa kembali.',
                    $lockedRequest->id,
                    true,
                ),
            );

            return $lockedRequest->refresh();
        });
    }

    public function startInspection(DepositRequest $depositRequest, User $petugas): DepositRequest
    {
        $this->ensureRole($petugas, 'petugas');

        return DB::transaction(function () use ($depositRequest, $petugas): DepositRequest {
            $lockedRequest = $this->lockRequest($depositRequest);

            if ($lockedRequest->status === DepositRequest::STATUS_INSPECTING) {
                if ($lockedRequest->inspected_by !== $petugas->id) {
                    throw new AuthorizationException('Pengajuan sedang diperiksa oleh Petugas lain.');
                }

                return $lockedRequest;
            }

            if (! $lockedRequest->canBeInspected()) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan ini tidak lagi tersedia untuk diperiksa.',
                ]);
            }

            $lockedRequest->update([
                'status' => DepositRequest::STATUS_INSPECTING,
                'inspected_by' => $petugas->id,
                'inspection_started_at' => now(),
                'inspected_at' => null,
                'actual_waste_type_id' => null,
                'actual_weight' => null,
                'actual_price_per_kg' => null,
                'actual_total' => null,
                'inspection_note' => null,
            ]);

            return $lockedRequest->refresh();
        });
    }

    public function submitInspection(
        DepositRequest $depositRequest,
        User $petugas,
        int $actualWasteTypeId,
        string $actualWeight,
        ?string $inspectionNote,
    ): DepositRequest {
        $this->ensureRole($petugas, 'petugas');

        return DB::transaction(function () use ($depositRequest, $petugas, $actualWasteTypeId, $actualWeight, $inspectionNote): DepositRequest {
            $lockedRequest = $this->lockRequest($depositRequest);

            if (
                $lockedRequest->status !== DepositRequest::STATUS_INSPECTING
                || $lockedRequest->inspected_by !== $petugas->id
            ) {
                throw new AuthorizationException('Hanya Petugas yang memulai pemeriksaan dapat mengirim hasilnya.');
            }

            $wasteType = $this->activeWasteType($actualWasteTypeId);
            $actualWeight = number_format((float) $actualWeight, 2, '.', '');
            $actualPricePerKg = (string) $wasteType->price_per_kg;
            $actualTotal = $this->calculateTotal($actualWeight, $actualPricePerKg);
            $inspectedAt = now();
            $inspectionStartedAt = $lockedRequest->inspection_started_at ?? $inspectedAt;

            DepositRequestInspection::query()->create([
                'deposit_request_id' => $lockedRequest->id,
                'inspected_by' => $petugas->id,
                'actual_waste_type_id' => $wasteType->id,
                'actual_weight' => $actualWeight,
                'actual_price_per_kg' => $actualPricePerKg,
                'actual_total' => $actualTotal,
                'inspection_note' => $inspectionNote,
                'status' => DepositRequestInspection::STATUS_PENDING_ADMIN,
                'inspection_started_at' => $inspectionStartedAt,
                'inspected_at' => $inspectedAt,
            ]);

            $lockedRequest->update([
                'status' => DepositRequest::STATUS_PENDING_ADMIN,
                'actual_waste_type_id' => $wasteType->id,
                'actual_weight' => $actualWeight,
                'actual_price_per_kg' => $actualPricePerKg,
                'actual_total' => $actualTotal,
                'inspection_note' => $inspectionNote,
                'inspected_at' => $inspectedAt,
            ]);

            $this->notifyActiveRole(
                'admin',
                new DepositRequestStatusNotification(
                    'Hasil pemeriksaan menunggu verifikasi',
                    'Hasil pemeriksaan '.$lockedRequest->request_code.' siap ditinjau.',
                    $lockedRequest->id,
                ),
            );

            return $lockedRequest->refresh();
        });
    }

    /**
     * @param  array{admin_note?: ?string}  $data
     */
    public function approve(DepositRequest $depositRequest, User $admin, array $data = []): Deposit
    {
        $this->ensureRole($admin, 'admin');

        return DB::transaction(function () use ($depositRequest, $admin, $data): Deposit {
            $lockedRequest = $this->lockPendingAdminRequest($depositRequest);
            $inspection = $this->lockPendingInspection($lockedRequest);
            $customer = User::query()->lockForUpdate()->findOrFail($lockedRequest->user_id);
            $wasteType = $inspection->actualWasteType()->withTrashed()->firstOrFail();
            $verifiedAt = now();

            $deposit = Deposit::query()->create([
                'transaction_code' => 'DEP-'.$verifiedAt->format('YmdHis').'-'.Str::upper(Str::random(8)),
                'user_id' => $customer->id,
                'waste_type_id' => $wasteType->id,
                'transaction_date' => $verifiedAt->toDateString(),
                'weight' => $inspection->actual_weight,
                'price_per_kg' => $inspection->actual_price_per_kg,
                'total_amount' => $inspection->actual_total,
                'notes' => $lockedRequest->customer_note,
                'processed_by' => $admin->id,
                'status' => 'berhasil',
            ]);

            $this->balanceService->add(
                $customer,
                'deposit',
                $inspection->actual_total,
                $deposit->id,
                Deposit::class,
                'Setoran nasabah '.$wasteType->name.' ('.$lockedRequest->request_code.')',
                $admin->id,
            );

            $inspection->update([
                'status' => DepositRequestInspection::STATUS_APPROVED,
                'verified_by' => $admin->id,
                'verified_at' => $verifiedAt,
                'admin_note' => $data['admin_note'] ?? null,
            ]);

            $lockedRequest->update([
                'actual_waste_type_id' => $inspection->actual_waste_type_id,
                'actual_weight' => $inspection->actual_weight,
                'actual_price_per_kg' => $inspection->actual_price_per_kg,
                'actual_total' => $inspection->actual_total,
                'admin_note' => $data['admin_note'] ?? null,
                'status' => DepositRequest::STATUS_COMPLETED,
                'verified_by' => $admin->id,
                'verified_at' => $verifiedAt,
                'deposit_id' => $deposit->id,
            ]);

            $customer->notify(new DepositRequestStatusNotification(
                'Setoran disetujui',
                'Pengajuan '.$lockedRequest->request_code.' disetujui. Saldo Anda telah diperbarui.',
                $lockedRequest->id,
            ));
            $this->notifyActiveUser(
                $inspection->inspected_by,
                'petugas',
                new DepositRequestStatusNotification(
                    'Hasil pemeriksaan disetujui',
                    'Hasil pemeriksaan '.$lockedRequest->request_code.' telah disetujui Admin.',
                    $lockedRequest->id,
                ),
            );

            return $deposit;
        });
    }

    public function reject(DepositRequest $depositRequest, User $admin, string $reason): void
    {
        $this->ensureRole($admin, 'admin');

        DB::transaction(function () use ($depositRequest, $admin, $reason): void {
            $lockedRequest = $this->lockPendingAdminRequest($depositRequest);
            $inspection = $this->lockPendingInspection($lockedRequest);
            $verifiedAt = now();

            $inspection->update([
                'status' => DepositRequestInspection::STATUS_REJECTED,
                'verified_by' => $admin->id,
                'verified_at' => $verifiedAt,
                'admin_note' => $reason,
                'rejection_reason' => $reason,
            ]);

            $lockedRequest->update([
                'admin_note' => $reason,
                'rejection_reason' => $reason,
                'status' => DepositRequest::STATUS_REJECTED,
                'verified_by' => $admin->id,
                'verified_at' => $verifiedAt,
            ]);

            $this->notifyDecisionRecipients(
                $lockedRequest,
                $inspection,
                'Setoran ditolak',
                'Pengajuan '.$lockedRequest->request_code.' ditolak: '.$reason,
            );
        });
    }

    public function requestRevision(DepositRequest $depositRequest, User $admin, string $note): void
    {
        $this->ensureRole($admin, 'admin');

        DB::transaction(function () use ($depositRequest, $admin, $note): void {
            $lockedRequest = $this->lockPendingAdminRequest($depositRequest);
            $inspection = $this->lockPendingInspection($lockedRequest);
            $verifiedAt = now();

            $inspection->update([
                'status' => DepositRequestInspection::STATUS_REVISION,
                'verified_by' => $admin->id,
                'verified_at' => $verifiedAt,
                'admin_note' => $note,
            ]);

            $lockedRequest->update([
                'admin_note' => $note,
                'status' => DepositRequest::STATUS_REVISION,
                'actual_weight' => null,
                'actual_price_per_kg' => null,
                'actual_total' => null,
                'actual_waste_type_id' => null,
                'inspected_by' => null,
                'inspection_started_at' => null,
                'inspected_at' => null,
                'inspection_note' => null,
                'verified_by' => $admin->id,
                'verified_at' => $verifiedAt,
            ]);

            $this->notifyDecisionRecipients(
                $lockedRequest,
                $inspection,
                'Admin meminta revisi',
                'Pengajuan '.$lockedRequest->request_code.' memerlukan perbaikan: '.$note,
            );
        });
    }

    private function lockPendingAdminRequest(DepositRequest $depositRequest): DepositRequest
    {
        $lockedRequest = $this->lockRequest($depositRequest);

        if (! $lockedRequest->canBeReviewed()) {
            throw ValidationException::withMessages([
                'status' => 'Pengajuan ini belum memiliki hasil pemeriksaan Petugas yang dapat diverifikasi.',
            ]);
        }

        return $lockedRequest;
    }

    private function lockPendingInspection(DepositRequest $depositRequest): DepositRequestInspection
    {
        $inspection = $depositRequest->inspections()
            ->where('status', DepositRequestInspection::STATUS_PENDING_ADMIN)
            ->latest('id')
            ->lockForUpdate()
            ->first();

        if (! $inspection) {
            throw ValidationException::withMessages([
                'status' => 'Hasil pemeriksaan Petugas tidak ditemukan atau sudah diproses.',
            ]);
        }

        return $inspection;
    }

    private function lockRequest(DepositRequest $depositRequest): DepositRequest
    {
        return DepositRequest::query()
            ->whereKey($depositRequest->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function ensureRole(User $user, string $role): void
    {
        if ($user->role !== $role || $user->status !== 'aktif') {
            throw new AuthorizationException('Akun tidak memiliki izin untuk menjalankan tindakan ini.');
        }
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

    private function notifyActiveRole(string $role, DepositRequestStatusNotification $notification): void
    {
        User::query()
            ->where('role', $role)
            ->where('status', 'aktif')
            ->chunkById(100, function ($users) use ($notification): void {
                foreach ($users as $user) {
                    $user->notify($notification);
                }
            });
    }

    private function notifyActiveUser(
        int $userId,
        string $role,
        DepositRequestStatusNotification $notification,
    ): void {
        $user = User::query()
            ->where('role', $role)
            ->where('status', 'aktif')
            ->find($userId);

        $user?->notify($notification);
    }

    private function notifyDecisionRecipients(
        DepositRequest $depositRequest,
        DepositRequestInspection $inspection,
        string $title,
        string $message,
    ): void {
        $this->notifyActiveUser(
            $depositRequest->user_id,
            'nasabah',
            new DepositRequestStatusNotification($title, $message, $depositRequest->id),
        );
        $this->notifyActiveUser(
            $inspection->inspected_by,
            'petugas',
            new DepositRequestStatusNotification($title, $message, $depositRequest->id),
        );
    }
}
