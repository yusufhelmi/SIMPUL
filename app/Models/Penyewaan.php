<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penyewaan extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'kode_transaksi',
        'user_id',
        'tanggal_mulai',
        'tanggal_selesai',
        'durasi_hari',
        'tujuan_kegiatan',
        'catatan_penyewa',
        'total_biaya',
        'denda',
        'denda_keterlambatan',
        'denda_kerusakan',
        'catatan_denda',
        'status',
        'alasan_penolakan',
        'verified_by',
        'verified_at',
        'tanggal_kembali_aktual',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'durasi_hari' => 'integer',
            'total_biaya' => 'decimal:2',
            'denda' => 'decimal:2',
            'denda_keterlambatan' => 'decimal:2',
            'denda_kerusakan' => 'decimal:2',
            'verified_at' => 'datetime',
            'tanggal_kembali_aktual' => 'date',
        ];
    }

    /**
     * Get the renter (public user) who created this rental.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the admin/super_admin who verified this rental.
     */
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Get the line items for this rental.
     */
    public function detailPenyewaans(): HasMany
    {
        return $this->hasMany(DetailPenyewaan::class);
    }

    /**
     * Total denda gabungan (tersinkron dengan kolom denda).
     */
    public function getTotalDendaAttribute(): float
    {
        $rincian = (float) ($this->denda_keterlambatan ?? 0) + (float) ($this->denda_kerusakan ?? 0);

        return $rincian > 0 ? $rincian : (float) ($this->denda ?? 0);
    }

    /**
     * Total keseluruhan transaksi (biaya sewa + total denda).
     */
    public function getTotalKeseluruhanAttribute(): float
    {
        return (float) ($this->total_biaya ?? 0) + $this->total_denda;
    }

    /**
     * Generate a unique transaction code in format TRX-YYYYMMDD-0001.
     */
    public static function generateKodeTransaksi(): string
    {
        $prefix = 'TRX-'.now()->format('Ymd').'-';

        $latest = static::where('kode_transaksi', 'like', $prefix.'%')
            ->orderByDesc('kode_transaksi')
            ->value('kode_transaksi');

        $nextNumber = $latest ? ((int) substr($latest, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
