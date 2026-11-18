<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssistanceVoucher extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'assistance_vouchers';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'voucher_code',
        'farmer_id',
        'voucher_type',
        'reference_id',
        'item_name',
        'start_date',
        'end_date',
        'quantity',
        'unit_satuan',
        'target_location',
        'coordinate',
        'status',
        'signature_hash',
        'printed_count',
        'printed_at',
        'redeemed_at',
        'bukti_foto',
        'catatan_transaksi',
        'ip_address',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'quantity' => 'decimal:2',
        'printed_at' => 'datetime',
        'redeemed_at' => 'datetime',
        'printed_count' => 'integer',
    ];

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(Farmer::class, 'farmer_id');
    }

    public function allocation(): BelongsTo
    {
        return $this->belongsTo(FarmerAllocation::class, 'reference_id');
    }

    public function alsintanReport(): BelongsTo
    {
        return $this->belongsTo(AlsintanReport::class, 'reference_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'ACTIVE');
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (!$this->bukti_foto) {
            return null;
        }

        return url('uploads/' . $this->bukti_foto);
    }
}
