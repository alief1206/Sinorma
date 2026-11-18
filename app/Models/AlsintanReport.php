<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AlsintanReport extends Model
{
    use HasFactory;

    protected $table = 'alsintan_reports';

    protected $fillable = [
        'bantuan_id',
        'alsintan_name',
        'kelompok_tani',
        'kecamatan',
        'desa',
        'start_date',
        'end_date',
        'total_area',
        'condition',
        'maintenance_done',
        'description',
        'report_date',
        'user_and_location',
        'rental_fee',
        'evidence_photo',
        'coordinate',
        'status_verifikasi',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'report_date' => 'date',
        'total_area' => 'decimal:2',
        'rental_fee' => 'decimal:2',
    ];

    /**
     * Relasi opsional ke Data Bantuan / DataHelper
     */
    public function bantuan()
    {
        return $this->belongsTo(DataHelper::class, 'bantuan_id');
    }

    /**
     * Relasi ke E-Voucher / Tiket Peminjaman Traktor
     */
    public function voucher()
    {
        return $this->hasOne(AssistanceVoucher::class, 'reference_id', 'id')
            ->where('voucher_type', 'PEMINJAMAN_TRAKTOR');
    }

    /**
     * Accessor URL Foto Bukti
     */
    public function getPhotoUrlAttribute()
    {
        if (!$this->evidence_photo) {
            return null;
        }

        return url('uploads/' . $this->evidence_photo);
    }
}
