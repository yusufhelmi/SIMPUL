- Gunakan framework Laravel dan tampilan Bootstrap 5 (via CDN atau Vite). Dilarang menggunakan Tailwind CSS.
- Nama aplikasi adalah SIMPUL (Sistem Inventaris dan Manajemen Peralatan Untuk Logistik Sanggar).
- Sistem hanya memiliki 3 peran pengguna (role): `public`, `admin`, dan `super_admin`.
- Setiap form wajib memakai `@csrf` dan menampilkan pesan error validasi menggunakan komponen alert/feedback Bootstrap 5.
- Gunakan bahasa Indonesia untuk seluruh teks tampilan antarmuka (tombol, label, notifikasi, dan pesan error).

# Gambaran Umum Proyek: SIMPUL
- **Nama Sistem:** SIMPUL (Sistem Inventaris dan Manajemen Peralatan Untuk Logistik Sanggar).
- **Tujuan:** Digitalisasi pengelolaan inventaris peralatan sanggar/UKM, layanan penyewaan alat untuk pihak luar, peminjaman internal anggota, serta pencatatan perawatan (maintenance) alat.
- **Tech Stack:** Laravel (PHP), Bootstrap 5, MySQL, Google OAuth (Laravel Socialite), DomPDF, dan Laravel Excel.

# Pembagian Aktor & Alur Utama
1. **Public (Penyewa Eksternal):**
   - Registrasi akun (otomatis role `public`), login (email/username atau Google OAuth), melihat katalog alat & stok tersedia, mengelola keranjang sewa, mengajukan penyewaan dengan rentang tanggal, dan memantau riwayat status pengajuan serta denda keterlambatan.
2. **Admin (Pengurus Logistik Harian):**
   - Mencatat keluar-masuk alat untuk peminjaman internal kegiatan sanggar (tanpa tarif sewa), memantau riwayat pinjam-kembali beserta perhitungan denda, serta mencatat data maintenance/kerusakan alat.
3. **Super Admin (Koordinator Logistik / Ketua):**
   - Mengelola master data peralatan inventaris dan akun pengguna, memverifikasi (menyetujui/menolak) pengajuan penyewaan eksternal, menyelesaikan pengembalian sewa, serta mencetak laporan rekapitulasi ke PDF dan Excel.

# Aturan Bisnis Inti
- **Sinkronisasi Stok:** Stok tersedia berkurang otomatis saat pengajuan sewa disetujui, saat alat dipinjam internal, atau saat alat masuk status maintenance/rusak, dan kembali bertambah saat alat dikembalikan atau selesai diperbaiki.
- **Aturan Coding:** Kerjakan fitur secara bertahap per sprint sesuai instruksi pengguna; jangan membuat fitur di luar cakupan prompt yang sedang diminta.