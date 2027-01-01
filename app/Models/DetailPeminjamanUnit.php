<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPeminjamanUnit extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'detail_peminjaman_units';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'detail_peminjaman_id',
        'unit_peralatan_id',
        'status_kembali',
        'tanggal_kembali',
        'kondisi_kembali',
        'catatan_kembali',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_kembali' => 'date',
        ];
    }

    /**
     * Relasi ke baris detail peminjaman internal.
     */
    public function detailPeminjaman(): BelongsTo
    {
        return $this->belongsTo(DetailPeminjaman::class, 'detail_peminjaman_id');
    }

    /**
     * Relasi ke unit fisik peralatan (termasuk soft-deleted).
     */
    public function unitPeralatan(): BelongsTo
    {
        return $this->belongsTo(UnitPeralatan::class, 'unit_peralatan_id')->withTrashed();
    }
}
