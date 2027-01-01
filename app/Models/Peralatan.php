<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Peralatan extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'kategori_id',
        'peruntukan',
        'kode_alat',
        'nama_alat',
        'slug',
        'deskripsi',
        'spesifikasi',
        'stok_total',
        'stok_tersedia',
        'satuan',
        'tarif_harian',
        'kondisi',
        'gambar',
        'gambar_data',
        'gambar_mime',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'gambar_data',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stok_total' => 'integer',
            'stok_tersedia' => 'integer',
            'tarif_harian' => 'decimal:2',
        ];
    }

    /**
     * Scope peralatan khusus sewa publik.
     */
    public function scopePublik($query)
    {
        return $query->where('peruntukan', 'publik');
    }

    /**
     * Scope peralatan khusus peminjaman internal.
     */
    public function scopeInternal($query)
    {
        return $query->where('peruntukan', 'internal');
    }

    /**
     * Get the category that owns the equipment.
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class)->withTrashed();
    }

    /**
     * Get the image URL served via Laravel route, or null when no image exists.
     */
    public function getGambarUrlAttribute(): ?string
    {
        $hasDatabaseImage = ! empty($this->gambar_data);
        $hasStorageFile = ! $hasDatabaseImage
            && ! empty($this->gambar)
            && Storage::disk('public')->exists($this->gambar);

        if ($hasDatabaseImage || $hasStorageFile) {
            return route('gambar.alat', [
                'id' => $this->id,
                'v' => optional($this->updated_at)->timestamp,
            ]);
        }

        return null;
    }

    /**
     * Get the cart items referencing this equipment.
     */
    public function keranjangs(): HasMany
    {
        return $this->hasMany(Keranjang::class);
    }

    /**
     * Get the internal cart items referencing this equipment.
     */
    public function keranjangInternals(): HasMany
    {
        return $this->hasMany(KeranjangInternal::class);
    }

    /**
     * Get the rental detail items referencing this equipment.
     */
    public function detailPenyewaans(): HasMany
    {
        return $this->hasMany(DetailPenyewaan::class);
    }

    /**
     * Get the internal loan detail items referencing this equipment.
     */
    public function detailPeminjamans(): HasMany
    {
        return $this->hasMany(DetailPeminjaman::class);
    }

    /**
     * Get the maintenance records referencing this equipment.
     */
    public function maintenanceAlats(): HasMany
    {
        return $this->hasMany(MaintenanceAlat::class);
    }
}
