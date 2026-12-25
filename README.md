# Operator Kit (`opkit.web.id`) — Website Penjualan & Lisensi SekolahSite

Website toko digital, checkout pembayaran otomatis (**QRIS, GoPay, DANA**), manajemen modul `.zip` modular, dan server lisensi yang kompatibel langsung dengan aplikasi **SekolahSite (Laravel 12)** di `C:\SekolahSite`.

## Fitur Utama

1. **Landing Page Penjualan Modern (`/`):**
   - Hero promosi Website & Sistem Informasi Sekolah / Madrasah All-in-One lengkap dengan **preview interaktif** (Profil Publik, Panel Admin, Kiosk TV).
   - **Kalkulator Paket Modular Interaktif**: pembeli dapat memilih Paket Dasar (Beli Putus) dan/atau Modul Add-on (Persuratan Otomatis, Roster Pelajaran, Raport RDM, Tugas & Kiosk TV, serta modul baru apa pun yang ditambahkan di Admin Panel).
   - **Chat Langsung WhatsApp**: tombol WA di navbar, hero, kalkulator paket (otomatis mengisi daftar paket & estimasi harga), checkout, invoice, serta **Floating WhatsApp Widget** dengan pilihan topik cepat.

2. **Pembayaran Otomatis QRIS, GoPay, dan DANA (`/checkout` & `/order/{kode}`):**
   - Mendukung 3 mode gateway yang dapat dipilih di `/admin/settings`:
     - **Mode Simulasi Otomatis (Default)**: langsung bisa diuji end-to-end (tampil QRIS/GoPay/DANA, tombol simulasi bayar berhasil, webhook otomatis mengubah status ke `PAID`, menerbitkan License Key & membuka link unduh `.zip`).
     - **Midtrans Core API** (`QRIS`, `GoPay`) lengkap dengan verifikasi signature SHA-512 di `/api/webhook/midtrans`.
     - **Tripay Payment Gateway** (`QRIS`, `DANA`, `GoPay via QRIS`) lengkap dengan verifikasi HMAC-SHA256 di `/api/webhook/tripay`.

3. **Manajemen Modul Dinamis & Upload File `.zip` (`/admin/modules`):**
   - Pemilik dapat **menambah modul baru kapan saja**, mengubah harga, daftar fitur, versi, serta **mengunggah file `.zip`**.
   - File `.zip` disimpan aman di `storage/packages/` (dilindungi `.htaccess`) dan hanya dapat diunduh oleh pembeli dengan status `PAID` atau lisensi valid.
   - Mendukung inspeksi otomatis file `module.json` / `update.json` di dalam ZIP yang kompatibel dengan `SystemUpdateController` di `SekolahSite`.

4. **Terintegrasi Langsung dengan SekolahSite (`C:\SekolahSite`):**
   - Menyediakan endpoint resmi `GET /api/v1/check` dan `GET /api/v1/download` yang langsung cocok dengan `LICENSE_SERVER_URL=https://opkit.web.id` pada aplikasi `SekolahSite`.
   - Jika pembeli membeli modul add-on tambahan dengan memasukkan License Key lama saat checkout, modul baru otomatis digabungkan ke lisensi sekolah tersebut.

## Cara Menjalankan Secara Lokal

Pastikan PHP 8.2+ terpasang (dengan ekstensi `pdo_sqlite`, `zip`, `curl`, `openssl`), lalu jalankan di folder `c:\opkit.web.id`:

```powershell
php -S 127.0.0.1:8080 router.php
```

Buka di browser:
- **Website Publik:** `http://127.0.0.1:8080/`
- **Admin Panel:** `http://127.0.0.1:8080/admin`
  - Email default: `admin@opkit.web.id`
  - Password default: `opkit12345` *(segera ganti di menu Pengaturan!)*

## Deploy ke Hosting cPanel (Domainesia, dll.)

1. Upload seluruh isi folder `c:\opkit.web.id` ke `public_html` domain `opkit.web.id`.
2. Pastikan versi PHP di cPanel minimal **PHP 8.2** dengan ekstensi `pdo_sqlite` (atau `pdo_mysql`), `zip`, dan `curl` aktif.
3. Database default memakai **SQLite** (`storage/database/opkit.sqlite`) sehingga langsung berjalan tanpa perlu membuat database MySQL. Jika ingin memakai MySQL/MariaDB, cukup ubah `'driver' => 'mysql'` dan isi kredensial di `config/defaults.php`.
4. Login ke `https://opkit.web.id/admin`, ganti password admin, masukkan nomor WhatsApp asli, link demo, unggah file `.zip` produksi di menu **Produk & Modul**, lalu aktifkan **Midtrans** atau **Tripay** di menu **Pengaturan & Payment**.
