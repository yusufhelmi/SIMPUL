<?php

namespace App\Models;

use App\Services\CloudinaryService;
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
        'prefix_kode',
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
        'gambar_url',
        'gambar_public_id',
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
     * Get the resolved photo URL:
     * 1) Cloudinary secure URL (optimized with f_auto,q_auto,w_800,c_limit)
     * 2) Legacy MySQL/storage route /gambar-alat/{id}
     * 3) null (placeholder shown by view)
     */
    public function getGambarUrlAttribute(): ?string
    {
        $rawCloudinaryUrl = $this->attributes['gambar_url'] ?? null;
        if (! empty($rawCloudinaryUrl)) {
            return CloudinaryService::optimizedUrl((string) $rawCloudinaryUrl, 800);
        }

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
     * Alias accessor foto_url yang memakai resolusi gambar_url yang sama.
     */
    public function getFotoUrlAttribute(): ?string
    {
        return $this->getGambarUrlAttribute();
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
     * Get the physical units belonging to this equipment type.
     */
    public function units(): HasMany
    {
        return $this->hasMany(UnitPeralatan::class, 'peralatan_id');
    }

    /**
     * Hitung ulang stok_total dan stok_tersedia langsung dari tabel unit_peralatans aktif.
     */
    public function syncStokFromUnits(): void
    {
        $total = $this->units()->count();
        $tersedia = $this->units()->where('status', 'tersedia')->count();

        $this->update([
            'stok_total' => $total,
            'stok_tersedia' => $tersedia,
        ]);
    }

    /**
     * Generate unit fisik baru secara berurutan (memeriksa nomor tertinggi termasuk soft-deleted).
     *
     * @return list<UnitPeralatan>
     */
    public function generateUnitBaru(int $jumlah, ?string $prefixOverride = null, string $kondisi = 'baik', string $status = 'tersedia'): array
    {
        if ($jumlah < 1) {
            return [];
        }

        $prefix = $prefixOverride !== null && trim($prefixOverride) !== ''
            ? strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', trim($prefixOverride)))
            : ($this->prefix_kode ? strtoupper($this->prefix_kode) : '');

        if ($prefix === '') {
            $cleanName = strtoupper((string) preg_replace('/[^A-Za-z]/', '', (string) $this->nama_alat));
            $consonants = (string) preg_replace('/[AEIOU]/', '', $cleanName);
            $prefix = strlen($consonants) >= 3 ? substr($consonants, 0, 3) : (substr($cleanName, 0, 3) ?: 'ALT');
            $this->update(['prefix_kode' => $prefix]);
        }

        // Cari nomor urut tertinggi yang pernah dipakai untuk prefix ini (termasuk soft-deleted)
        $existingCodes = UnitPeralatan::withTrashed()
            ->where('kode_unit', 'like', $prefix.'-%')
            ->pluck('kode_unit');

        $maxNumber = 0;
        $pattern = '/^'.preg_quote($prefix, '/').'-(\d+)$/';
        foreach ($existingCodes as $code) {
            if (preg_match($pattern, (string) $code, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $created = [];
        $nextNumber = $maxNumber + 1;

        for ($i = 0; $i < $jumlah; $i++) {
            do {
                $kodeUnit = $prefix.'-'.str_pad((string) $nextNumber, 2, '0', STR_PAD_LEFT);
                $nextNumber++;
            } while (UnitPeralatan::withTrashed()->where('kode_unit', $kodeUnit)->exists());

            $created[] = UnitPeralatan::create([
                'peralatan_id' => $this->id,
                'kode_unit' => $kodeUnit,
                'status' => $status,
                'kondisi' => $kondisi,
            ]);
        }

        $this->syncStokFromUnits();

        return $created;
    }

    /**
     * Get the maintenance records referencing this equipment.
     */
    public function maintenanceAlats(): HasMany
    {
        return $this->hasMany(MaintenanceAlat::class);
    }
}
