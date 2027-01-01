<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class UnitPeralatan extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'unit_peralatans';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'peralatan_id',
        'kode_unit',
        'status',
        'kondisi',
        'catatan',
    ];

    /**
     * Scope unit fisik yang sedang tersedia.
     */
    public function scopeTersedia($query)
    {
        return $query->where('status', 'tersedia');
    }

    /**
     * Relasi ke jenis peralatan induk (termasuk soft-deleted).
     */
    public function peralatan(): BelongsTo
    {
        return $this->belongsTo(Peralatan::class)->withTrashed();
    }
}
