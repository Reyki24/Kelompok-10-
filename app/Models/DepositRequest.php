<?php

namespace App\Models;

use Database\Factories\DepositRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DepositRequest extends Model
{
    /** @use HasFactory<DepositRequestFactory> */
    use HasFactory;

    public const STATUS_WAITING = 'menunggu_verifikasi';

    public const STATUS_REVISION = 'menunggu_revisi';

    public const STATUS_INSPECTING = 'sedang_diperiksa';

    public const STATUS_PENDING_ADMIN = 'menunggu_verifikasi_admin';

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
        'actual_waste_type_id',
        'customer_note',
        'admin_note',
        'inspection_note',
        'rejection_reason',
        'status',
        'inspected_by',
        'inspection_started_at',
        'inspected_at',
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
            'inspection_started_at' => 'datetime',
            'inspected_at' => 'datetime',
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

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by')->withTrashed();
    }

    public function actualWasteType(): BelongsTo
    {
        return $this->belongsTo(WasteType::class, 'actual_waste_type_id')->withTrashed();
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(DepositRequestInspection::class);
    }

    public function deposit(): BelongsTo
    {
        return $this->belongsTo(Deposit::class);
    }

    public function canBeReviewed(): bool
    {
        return $this->status === self::STATUS_PENDING_ADMIN
            && $this->deposit_id === null;
    }

    public function canBeInspected(): bool
    {
        return in_array($this->status, [self::STATUS_WAITING, self::STATUS_REVISION], true)
            && $this->deposit_id === null;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_WAITING => 'Menunggu Pemeriksaan Petugas',
            self::STATUS_REVISION => 'Menunggu Perbaikan Nasabah',
            self::STATUS_INSPECTING => 'Sedang Diperiksa Petugas',
            self::STATUS_PENDING_ADMIN => 'Menunggu Verifikasi Admin',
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
            self::STATUS_INSPECTING => 'request-status-waiting',
            self::STATUS_PENDING_ADMIN => 'request-status-waiting',
            self::STATUS_APPROVED => 'request-status-approved',
            self::STATUS_REJECTED => 'request-status-rejected',
            self::STATUS_COMPLETED => 'request-status-completed',
            default => 'request-status-waiting',
        };
    }
}
