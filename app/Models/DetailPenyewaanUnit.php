<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPenyewaanUnit extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'detail_penyewaan_units';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'detail_penyewaan_id',
        'unit_peralatan_id',
        'status_kembali',
        'kondisi_kembali',
        'catatan_kembali',
    ];

    /**
     * Relasi ke baris detail penyewaan publik.
     */
    public function detailPenyewaan(): BelongsTo
    {
        return $this->belongsTo(DetailPenyewaan::class, 'detail_penyewaan_id');
    }

    /**
     * Relasi ke unit fisik peralatan (termasuk soft-deleted).
     */
    public function unitPeralatan(): BelongsTo
    {
        return $this->belongsTo(UnitPeralatan::class, 'unit_peralatan_id')->withTrashed();
    }
}
