<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceAlat extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'maintenance_alats';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'kode_maintenance',
        'peralatan_id',
        'unit_peralatan_id',
        'user_id',
        'peminjaman_internal_id',
        'jumlah',
        'tanggal_mulai',
        'tanggal_selesai',
        'deskripsi_kerusakan',
        'biaya_perawatan',
        'status_kondisi',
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
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'biaya_perawatan' => 'integer',
        ];
    }

    /**
     * Get the equipment under maintenance.
     */
    public function peralatan(): BelongsTo
    {
        return $this->belongsTo(Peralatan::class)->withTrashed();
    }

    /**
     * Get the specific physical unit under maintenance (nullable for legacy records).
     */
    public function unitPeralatan(): BelongsTo
    {
        return $this->belongsTo(UnitPeralatan::class, 'unit_peralatan_id')->withTrashed();
    }

    /**
     * Get the admin/super_admin who reported this maintenance.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the originating internal loan (if damaged on return).
     */
    public function peminjamanInternal(): BelongsTo
    {
        return $this->belongsTo(PeminjamanInternal::class);
    }
}
