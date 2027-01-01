<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetailPenyewaan extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'penyewaan_id',
        'peralatan_id',
        'jumlah',
        'tarif_harian_satuan',
        'subtotal',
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
            'jumlah' => 'integer',
            'tarif_harian_satuan' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    /**
     * Get the parent rental transaction.
     */
    public function penyewaan(): BelongsTo
    {
        return $this->belongsTo(Penyewaan::class);
    }

    /**
     * Get the rented equipment item.
     */
    public function peralatan(): BelongsTo
    {
        return $this->belongsTo(Peralatan::class)->withTrashed();
    }

    /**
     * Daftar unit fisik yang terikat pada baris detail penyewaan ini.
     */
    public function detailUnits(): HasMany
    {
        return $this->hasMany(DetailPenyewaanUnit::class, 'detail_penyewaan_id');
    }
}
