# Operator Kit (`opkit.web.id`) — Toko Resmi & Server Lisensi Terproteksi SekolahSite

Website toko digital, checkout pembayaran otomatis (**QRIS, GoPay, DANA**), manajemen paket `.zip` modular, dan **Server Lisensi Terproteksi (1 Lisensi = 1 Domain)** yang terintegrasi langsung dengan aplikasi **SekolahSite (Laravel 12)** di `C:\SekolahSite`.

## Fitur Utama

1. **Katalog 12 Produk Resmi SekolahSite:**
   - **Paket Gratis (`free_edition` — Rp 0):** Website Profil Sekolah, Manajemen Berita, Manajemen Prestasi, Pengaturan Website lengkap, Tema Nusantara Modern, Web Installer (`/install`), & `JALANKAN-LOKAL.bat`.
   - **Tema Premium (`tema_premium`, `tema_klasik`, `tema_minimalis`, `tema_futuristik`).**
   - **7 Add-on Modular:** `siswa_guru` (Manajemen Siswa, Guru & Tendik + RDM), `persuratan`, `kartu_identitas`, `studio_foto`, `buku_induk`, `roster`, dan `akun` (Multi-Role WKM).

2. **Sistem Lisensi Terproteksi (1 License Key = 1 Domain):**
   - Endpoint verifikasi resmi `GET /api/v1/check` mengikat domain sekolah secara otomatis pada aktivasi pertama (uji coba di `localhost` / `127.0.0.1` tetap diizinkan tanpa menghabiskan kuota domain produksi).
   - Verifikasi hak modul & tema (`require_module` / `require_theme`) sebelum ekstraksi ZIP di SekolahSite — mencegah pemasangan file `.zip` bajakan atau yang belum dibeli.
   - Endpoint unduhan bertanda tangan HMAC `GET /api/v1/download` untuk **Pasang 1-Klik** langsung dari menu *Lisensi & Update* di SekolahSite.
   - Panel `/admin/licenses` dilengkapi penerbitan lisensi manual (order WA), edit modul/domain, **Reset Domain** (untuk sekolah yang pindah domain), serta **Suspend / Aktifkan** lisensi.

3. **Pembayaran Otomatis QRIS, GoPay, dan DANA (`/checkout` & `/order/{kode}`):**
   - Mendukung **Tripay**, **Midtrans**, dan **Mode Simulasi** (pengaturan di `/admin/settings`).
   - Jika pembeli memasukkan License Key lama saat checkout, modul baru otomatis digabungkan ke lisensi yang sama.

## Cara Menjalankan Secara Lokal

```powershell
php -S 127.0.0.1:8080 router.php
```

- **Website Publik:** `http://127.0.0.1:8080/`
- **Admin Panel:** `http://127.0.0.1:8080/admin` (`admin@opkit.web.id` / `opkit12345`)

## Deploy / Update ke Hosting cPanel (DomaiNesia)

1. Ekstrak `dist/opkit-domainesia.zip` ke direktori domain `opkit.web.id` (file `storage/database/opkit.sqlite` yang sudah ada tidak tertimpa).
2. Login ke `https://opkit.web.id/admin/modules` lalu klik **Sinkronkan Katalog Default** agar seluruh 12 produk terbaru aktif dan produk lawas dinonaktifkan secara aman.
3. Unggah atau isi **Link Unduh Eksternal** (Google Drive / GitHub Release / Cloudflare R2) untuk `paket-gratis-v1.0.0.zip`, serta unggah masing-masing file add-on & tema `.zip` di `/admin/modules`.
