<?php

namespace App\Models;

use Database\Factories\DepositRequestInspectionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepositRequestInspection extends Model
{
    /** @use HasFactory<DepositRequestInspectionFactory> */
    use HasFactory;

    public const STATUS_PENDING_ADMIN = 'menunggu_verifikasi_admin';

    public const STATUS_APPROVED = 'disetujui';

    public const STATUS_REJECTED = 'ditolak';

    public const STATUS_REVISION = 'menunggu_revisi';

    protected $fillable = [
        'deposit_request_id',
        'inspected_by',
        'actual_waste_type_id',
        'actual_weight',
        'actual_price_per_kg',
        'actual_total',
        'inspection_note',
        'status',
        'inspection_started_at',
        'inspected_at',
        'verified_by',
        'verified_at',
        'admin_note',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'actual_weight' => 'decimal:2',
            'actual_price_per_kg' => 'decimal:2',
            'actual_total' => 'decimal:2',
            'inspection_started_at' => 'datetime',
            'inspected_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function depositRequest(): BelongsTo
    {
        return $this->belongsTo(DepositRequest::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by')->withTrashed();
    }

    public function actualWasteType(): BelongsTo
    {
        return $this->belongsTo(WasteType::class, 'actual_waste_type_id')->withTrashed();
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_ADMIN => 'Menunggu Verifikasi Admin',
            self::STATUS_APPROVED => 'Disetujui',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_REVISION => 'Perlu Revisi',
            default => ucfirst($this->status),
        };
    }
}
