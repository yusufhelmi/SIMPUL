<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kategori extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama_kategori',
        'slug',
        'peruntukan',
        'deskripsi',
    ];

    /**
     * Scope kategori untuk alat sewa publik.
     */
    public function scopePublik($query)
    {
        return $query->where('peruntukan', 'publik');
    }

    /**
     * Scope kategori/paket untuk alat peminjaman internal.
     */
    public function scopeInternal($query)
    {
        return $query->where('peruntukan', 'internal');
    }

    /**
     * Get the equipment items belonging to this category.
     */
    public function peralatans(): HasMany
    {
        return $this->hasMany(Peralatan::class);
    }
}
