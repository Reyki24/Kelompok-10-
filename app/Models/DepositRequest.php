<?php

namespace App\Models;

use Database\Factories\DepositRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepositRequest extends Model
{
    /** @use HasFactory<DepositRequestFactory> */
    use HasFactory;

    public const STATUS_WAITING = 'menunggu_verifikasi';

    public const STATUS_REVISION = 'menunggu_revisi';

    public const STATUS_APPROVED = 'disetujui';

    public const STATUS_REJECTED = 'ditolak';

    public const STATUS_COMPLETED = 'selesai';

    protected $fillable = [
        'request_code',
        'user_id',
        'waste_type_id',
        'estimated_weight',
        'price_per_kg',
        'estimated_total',
        'actual_weight',
        'actual_price_per_kg',
        'actual_total',
        'customer_note',
        'admin_note',
        'status',
        'verified_by',
        'request_date',
        'verified_at',
        'deposit_id',
    ];

    protected function casts(): array
    {
        return [
            'estimated_weight' => 'decimal:2',
            'price_per_kg' => 'decimal:2',
            'estimated_total' => 'decimal:2',
            'actual_weight' => 'decimal:2',
            'actual_price_per_kg' => 'decimal:2',
            'actual_total' => 'decimal:2',
            'request_date' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function wasteType(): BelongsTo
    {
        return $this->belongsTo(WasteType::class)->withTrashed();
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function deposit(): BelongsTo
    {
        return $this->belongsTo(Deposit::class);
    }

    public function canBeReviewed(): bool
    {
        return in_array($this->status, [self::STATUS_WAITING, self::STATUS_REVISION], true)
            && $this->deposit_id === null;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_WAITING => 'Menunggu Verifikasi',
            self::STATUS_REVISION => 'Menunggu Revisi',
            self::STATUS_APPROVED => 'Disetujui',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_COMPLETED => 'Selesai',
            default => ucfirst($this->status),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_WAITING => 'request-status-waiting',
            self::STATUS_REVISION => 'request-status-revision',
            self::STATUS_APPROVED => 'request-status-approved',
            self::STATUS_REJECTED => 'request-status-rejected',
            self::STATUS_COMPLETED => 'request-status-completed',
            default => 'request-status-waiting',
        };
    }
}
