<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeminjamanInternal extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'peminjaman_internals';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'kode_peminjaman',
        'user_id',
        'instruktur_id',
        'penanggung_jawab_nama',
        'penanggung_jawab_kode',
        'nama_kegiatan',
        'tanggal_pinjam',
        'tanggal_kembali_rencana',
        'tanggal_kembali',
        'status',
        'keterangan',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_pinjam' => 'date',
            'tanggal_kembali_rencana' => 'date',
            'tanggal_kembali' => 'date',
        ];
    }

    /**
     * Get the admin/instructor who recorded this internal loan.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the instructor responsible for this internal loan (if assigned).
     */
    public function instruktur(): BelongsTo
    {
        return $this->belongsTo(Instruktur::class, 'instruktur_id')->withTrashed();
    }

    /**
     * Get the detail items belonging to this internal loan.
     */
    public function detailPeminjamans(): HasMany
    {
        return $this->hasMany(DetailPeminjaman::class);
    }

    /**
     * Get the maintenance records created from this internal loan.
     */
    public function maintenanceAlats(): HasMany
    {
        return $this->hasMany(MaintenanceAlat::class);
    }
}
