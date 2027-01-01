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
        'jenis_jaminan',
        'jaminan_lainnya',
        'status_jaminan',
        'skema_pembayaran',
        'status_pembayaran',
        'nominal_dp',
        'jumlah_dibayar',
        'tanggal_dp',
        'tanggal_lunas',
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
        'kwitansi_nama',
        'kwitansi_mime',
        'kwitansi_size',
        'kwitansi_data',
        'kwitansi_uploaded_at',
        'kwitansi_uploaded_by',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'kwitansi_data',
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
            'nominal_dp' => 'decimal:2',
            'jumlah_dibayar' => 'decimal:2',
            'tanggal_dp' => 'datetime',
            'tanggal_lunas' => 'datetime',
            'total_biaya' => 'decimal:2',
            'denda' => 'decimal:2',
            'denda_keterlambatan' => 'decimal:2',
            'denda_kerusakan' => 'decimal:2',
            'verified_at' => 'datetime',
            'tanggal_kembali_aktual' => 'date',
            'kwitansi_size' => 'integer',
            'kwitansi_uploaded_at' => 'datetime',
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
     * Get the user who uploaded the receipt.
     */
    public function kwitansiUploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kwitansi_uploaded_by');
    }

    /**
     * Sisa tagihan sewa (terpisah dari denda).
     */
    public function getSisaTagihanSewaAttribute(): float
    {
        return max(0, (float) ($this->total_biaya ?? 0) - (float) ($this->jumlah_dibayar ?? 0));
    }

    /**
     * Penanda ringan apakah kwitansi sudah diunggah tanpa harus memuat blob base64.
     */
    public function getPunyaKwitansiAttribute(): bool
    {
        return ! empty($this->kwitansi_uploaded_at) || ! empty($this->kwitansi_nama);
    }

    /**
     * Label jaminan siap tampil.
     */
    public function getLabelJaminanAttribute(): string
    {
        if (empty($this->jenis_jaminan)) {
            return '-';
        }

        if ($this->jenis_jaminan === 'Lainnya' && ! empty($this->jaminan_lainnya)) {
            return 'Lainnya: '.$this->jaminan_lainnya;
        }

        return $this->jenis_jaminan;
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
