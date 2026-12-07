<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Peralatan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PeralatanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $kategoris = [
            [
                'nama_kategori' => 'Tenda & Perlengkapan Camp',
                'slug' => 'tenda-perlengkapan-camp',
                'deskripsi' => 'Berbagai jenis tenda, flysheet, matras, dan perlengkapan perkemahan luar ruang.',
            ],
            [
                'nama_kategori' => 'Alat Masak & Logistik',
                'slug' => 'alat-masak-logistik',
                'deskripsi' => 'Peralatan memasak lapangan, kompor portable, nesting, dan wadah logistik kegiatan.',
            ],
            [
                'nama_kategori' => 'Penerangan & Kelistrikan',
                'slug' => 'penerangan-kelistrikan',
                'deskripsi' => 'Lampu tenda, senter sorot, kabel gulung outdoor, dan perlengkapan kelistrikan.',
            ],
            [
                'nama_kategori' => 'Alat Kesenian & Panggung',
                'slug' => 'alat-kesenian-panggung',
                'deskripsi' => 'Peralatan audio, pengeras suara, dan perlengkapan pendukung acara sanggar.',
            ],
        ];

        $kategoriMap = [];
        foreach ($kategoris as $data) {
            $kategori = Kategori::updateOrCreate(
                ['slug' => $data['slug']],
                $data
            );
            $kategoriMap[$data['slug']] = $kategori->id;
        }

        $peralatans = [
            [
                'kategori_slug' => 'tenda-perlengkapan-camp',
                'kode_alat' => 'ALT-001',
                'nama_alat' => 'Tenda Dome Kapasitas 4 Orang',
                'deskripsi' => 'Tenda dome double layer tahan hujan untuk kegiatan perkemahan dan diklat lapangan.',
                'spesifikasi' => 'Kapasitas 4 orang, frame fiberglass 8.5mm, outer polyester 210T PU 3000mm, berat 3.4 kg.',
                'stok_total' => 8,
                'stok_tersedia' => 6,
                'tarif_harian' => 35000,
                'kondisi' => 'baik',
            ],
            [
                'kategori_slug' => 'tenda-perlengkapan-camp',
                'kode_alat' => 'ALT-002',
                'nama_alat' => 'Tenda Regu Pramuka 10 Orang',
                'deskripsi' => 'Tenda regu berkapasitas besar untuk kegiatan perkemahan sanggar maupun gugus depan.',
                'spesifikasi' => 'Ukuran 3x4 meter, bahan D300 waterproof, rangka pipa besi galvanis lengkap dengan pasak & tali.',
                'stok_total' => 4,
                'stok_tersedia' => 3,
                'tarif_harian' => 75000,
                'kondisi' => 'baik',
            ],
            [
                'kategori_slug' => 'tenda-perlengkapan-camp',
                'kode_alat' => 'ALT-003',
                'nama_alat' => 'Flysheet Waterproof 4x6 Meter',
                'deskripsi' => 'Pelindung tambahan area camp atau dapur lapangan dari hujan dan terik matahari.',
                'spesifikasi' => 'Ukuran 4x6 meter, bahan ripstop nylon waterproof, 19 loop pengikat.',
                'stok_total' => 10,
                'stok_tersedia' => 8,
                'tarif_harian' => 15000,
                'kondisi' => 'baik',
            ],
            [
                'kategori_slug' => 'alat-masak-logistik',
                'kode_alat' => 'ALT-004',
                'nama_alat' => 'Kompor Portable Hi-Cook',
                'deskripsi' => 'Kompor gas mini praktis dengan koper penyimpanan untuk kebutuhan masak lapangan.',
                'spesifikasi' => 'Pemantik piezo otomatis, pengatur tekanan ganda, kompatibel tabung gas butane 230g.',
                'stok_total' => 6,
                'stok_tersedia' => 5,
                'tarif_harian' => 20000,
                'kondisi' => 'baik',
            ],
            [
                'kategori_slug' => 'alat-masak-logistik',
                'kode_alat' => 'ALT-005',
                'nama_alat' => 'Nesting Cooking Set Aluminium',
                'deskripsi' => 'Satu set alat masak susun ringkas berisi panci, wajan, teko, dan mangkuk saji.',
                'spesifikasi' => 'Material anodized aluminium food grade, kapasitas 3-4 orang, termasuk tas jaring.',
                'stok_total' => 7,
                'stok_tersedia' => 0,
                'tarif_harian' => 18000,
                'kondisi' => 'baik',
            ],
            [
                'kategori_slug' => 'alat-masak-logistik',
                'kode_alat' => 'ALT-006',
                'nama_alat' => 'Termos Dispenser Air 20 Liter',
                'deskripsi' => 'Wadah penampung air minum berinsulasi panas/dingin untuk posko kegiatan.',
                'spesifikasi' => 'Kapasitas 20 liter, dinding double insulated, keran tekan anti bocor.',
                'stok_total' => 3,
                'stok_tersedia' => 2,
                'tarif_harian' => 25000,
                'kondisi' => 'baik',
            ],
            [
                'kategori_slug' => 'penerangan-kelistrikan',
                'kode_alat' => 'ALT-007',
                'nama_alat' => 'Lampu Tenda LED Rechargeable',
                'deskripsi' => 'Lampu gantung LED hemat daya dengan tiga mode pencahayaan untuk dalam tenda.',
                'spesifikasi' => 'Baterai Li-ion 2400 mAh, pengisian USB Type-C, daya tahan hingga 10 jam.',
                'stok_total' => 12,
                'stok_tersedia' => 10,
                'tarif_harian' => 10000,
                'kondisi' => 'baik',
            ],
            [
                'kategori_slug' => 'penerangan-kelistrikan',
                'kode_alat' => 'ALT-008',
                'nama_alat' => 'Kabel Roll Outdoor 25 Meter',
                'deskripsi' => 'Kabel gulung panjang dengan 4 soket arde untuk kebutuhan listrik posko dan panggung.',
                'spesifikasi' => 'Panjang 25 meter, kabel serabut tembaga 3x1.5mm, dilengkapi saklar pemutus beban.',
                'stok_total' => 5,
                'stok_tersedia' => 4,
                'tarif_harian' => 15000,
                'kondisi' => 'perlu_perawatan',
            ],
            [
                'kategori_slug' => 'alat-kesenian-panggung',
                'kode_alat' => 'ALT-009',
                'nama_alat' => 'Sound System Portable Wireless + 2 Mic',
                'deskripsi' => 'Speaker aktif portable bertenaga baterai dengan dua mikrofon nirkabel untuk acara sanggar.',
                'spesifikasi' => 'Woofer 12 inch, Bluetooth/USB/AUX, 2 mic wireless UHF, daya tahan baterai 6 jam.',
                'stok_total' => 2,
                'stok_tersedia' => 2,
                'tarif_harian' => 120000,
                'kondisi' => 'baik',
            ],
            [
                'kategori_slug' => 'alat-kesenian-panggung',
                'kode_alat' => 'ALT-010',
                'nama_alat' => 'Megaphone TOA 25W',
                'deskripsi' => 'Pengeras suara genggam dengan fungsi sirene untuk koordinasi peserta kegiatan outdoor.',
                'spesifikasi' => 'Daya output 25W, jangkauan hingga 500 meter, sumber daya 6 baterai tipe C.',
                'stok_total' => 4,
                'stok_tersedia' => 3,
                'tarif_harian' => 25000,
                'kondisi' => 'baik',
            ],
        ];

        foreach ($peralatans as $item) {
            $kategoriId = $kategoriMap[$item['kategori_slug']];

            Peralatan::updateOrCreate(
                ['kode_alat' => $item['kode_alat']],
                [
                    'kategori_id' => $kategoriId,
                    'nama_alat' => $item['nama_alat'],
                    'slug' => Str::slug($item['nama_alat']).'-'.strtolower($item['kode_alat']),
                    'deskripsi' => $item['deskripsi'],
                    'spesifikasi' => $item['spesifikasi'],
                    'stok_total' => $item['stok_total'],
                    'stok_tersedia' => $item['stok_tersedia'],
                    'tarif_harian' => $item['tarif_harian'],
                    'kondisi' => $item['kondisi'],
                    'gambar' => null,
                ]
            );
        }
    }
}
