<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Peralatan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AlatPublikSeeder extends Seeder
{
    /**
     * Seeder OPSIONAL & idempotent untuk:
     * - Kategori & 7 item Daftar Alat Sewa Publik
     * - Kategori Paket Internal minimal (Paket A, Paket B, Paket C)
     *
     * Tidak dipanggil otomatis di DatabaseSeeder atau migration.
     */
    public function run(): void
    {
        // Kategori publik umum
        $kategoriPublik = Kategori::firstOrCreate(
            ['slug' => 'perlengkapan-sewa-publik'],
            [
                'nama_kategori' => 'Perlengkapan Sewa Publik',
                'peruntukan' => 'publik',
                'deskripsi' => 'Daftar peralatan dan paket yang tersedia untuk penyewaan masyarakat umum.',
            ]
        );

        // Contoh kategori Paket Internal minimal
        $paketInternals = [
            [
                'nama_kategori' => 'Paket A',
                'slug' => 'paket-a',
                'peruntukan' => 'internal',
                'deskripsi' => 'Paket peralatan kegiatan internal A.',
            ],
            [
                'nama_kategori' => 'Paket B',
                'slug' => 'paket-b',
                'peruntukan' => 'internal',
                'deskripsi' => 'Paket peralatan kegiatan internal B.',
            ],
            [
                'nama_kategori' => 'Paket C',
                'slug' => 'paket-c',
                'peruntukan' => 'internal',
                'deskripsi' => 'Paket peralatan kegiatan internal C.',
            ],
        ];

        foreach ($paketInternals as $paket) {
            Kategori::firstOrCreate(
                ['slug' => $paket['slug']],
                $paket
            );
        }

        // 7 Item Daftar Alat Sewa Publik
        $items = [
            [
                'kode_alat' => 'PUB-001',
                'nama_alat' => 'Tenda Prisma',
                'jumlah' => 6,
                'satuan' => 'buah',
                'tarif_harian' => null,
                'deskripsi' => 'Tersedia untuk dipinjam publik',
            ],
            [
                'kode_alat' => 'PUB-002',
                'nama_alat' => 'Pasak',
                'jumlah' => 20,
                'satuan' => 'pcs',
                'tarif_harian' => null,
                'deskripsi' => 'Tersedia untuk dipinjam publik',
            ],
            [
                'kode_alat' => 'PUB-003',
                'nama_alat' => 'Tali Pramuka 10 meter',
                'jumlah' => 5,
                'satuan' => 'buah',
                'tarif_harian' => null,
                'deskripsi' => 'Panjang 10 meter',
            ],
            [
                'kode_alat' => 'PUB-004',
                'nama_alat' => 'Tongkat Kayu 160cm',
                'jumlah' => 20,
                'satuan' => 'buah',
                'tarif_harian' => null,
                'deskripsi' => 'Panjang 160 cm',
            ],
            [
                'kode_alat' => 'PUB-005',
                'nama_alat' => 'Tongkat Pramuka 80cm',
                'jumlah' => 20,
                'satuan' => 'buah',
                'tarif_harian' => null,
                'deskripsi' => 'Panjang 80 cm',
            ],
            [
                'kode_alat' => 'PUB-006',
                'nama_alat' => 'Paket Rappelling (6 Instruktur)',
                'jumlah' => 1,
                'satuan' => 'paket',
                'tarif_harian' => 600000,
                'deskripsi' => '6 orang instruktur + 1 set perlengkapan untuk 30 orang',
            ],
            [
                'kode_alat' => 'PUB-007',
                'nama_alat' => 'Paket Rappelling (3 Instruktur)',
                'jumlah' => 1,
                'satuan' => 'paket',
                'tarif_harian' => 300000,
                'deskripsi' => '3 orang instruktur + 1 set perlengkapan untuk 15 orang',
            ],
        ];

        foreach ($items as $item) {
            $slug = Str::slug($item['nama_alat']);

            Peralatan::updateOrCreate(
                ['kode_alat' => $item['kode_alat']],
                [
                    'kategori_id' => $kategoriPublik->id,
                    'peruntukan' => 'publik',
                    'nama_alat' => $item['nama_alat'],
                    'slug' => $slug,
                    'deskripsi' => $item['deskripsi'],
                    'stok_total' => $item['jumlah'],
                    'stok_tersedia' => $item['jumlah'],
                    'satuan' => $item['satuan'],
                    'tarif_harian' => $item['tarif_harian'],
                    'kondisi' => 'baik',
                ]
            );
        }
    }
}
