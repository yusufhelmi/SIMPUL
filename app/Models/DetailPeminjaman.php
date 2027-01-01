<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetailPeminjaman extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'detail_peminjamans';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'peminjaman_internal_id',
        'peralatan_id',
        'jumlah',
        'jumlah_dikembalikan',
        'tanggal_kembali',
        'kondisi_kembali',
        'catatan_kondisi',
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
            'jumlah_dikembalikan' => 'integer',
            'tanggal_kembali' => 'date',
        ];
    }

    /**
     * Get the parent internal loan record.
     */
    public function peminjamanInternal(): BelongsTo
    {
        return $this->belongsTo(PeminjamanInternal::class);
    }

    /**
     * Get the equipment item borrowed.
     */
    public function peralatan(): BelongsTo
    {
        return $this->belongsTo(Peralatan::class)->withTrashed();
    }

    /**
     * Daftar unit fisik yang terikat pada baris detail peminjaman internal ini.
     */
    public function detailUnits(): HasMany
    {
        return $this->hasMany(DetailPeminjamanUnit::class, 'detail_peminjaman_id');
    }
}
