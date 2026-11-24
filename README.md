# Kedai Kopi Senja

## 1. Ringkasan

Kedai Kopi Senja adalah aplikasi web untuk Kasir dan Manajer. Aplikasi membantu menggantikan pencatatan pesanan dan stok secara manual: Kasir membuat pesanan serta mengelola statusnya, sementara Manajer mengelola bahan, resep, menu, stok, dan laporan. Stok bahan dihitung dari resep saat pesanan dibuat; aplikasi juga menyediakan perhitungan HPP dan integrasi harga Supplier. Aplikasi pelanggan Android yang diminta pada brief belum tersedia.

## 2. Teknologi

| Bagian | Teknologi | Alasan |
|---|---|---|
| Bahasa server | PHP 8.2+ | Bahasa utama aplikasi dan ekosistem Laravel. |
| Framework server | Laravel 12 | Menyediakan routing, autentikasi, validasi, migrasi, dan layanan aplikasi. |
| Panel Manajer | Filament 5 | Menyediakan panel administrasi untuk mengelola data dan laporan. |
| Tampilan web | Blade, Tailwind CSS, JavaScript, Vite | Digunakan untuk halaman web Kasir dan aset antarmuka. |
| Database | SQLite sebagai konfigurasi awal; koneksi lain dapat diatur melalui `.env` | SQLite mudah digunakan untuk demo lokal. |
| APK pelanggan | Belum dibuat | Tidak ada kode aplikasi Android atau berkas APK di repositori. |

## 3. Cara menjalankan server

Langkah berikut ditujukan untuk Windows menggunakan PowerShell. Pastikan PHP 8.2+, Composer, Node.js, dan npm sudah terpasang.

### Menyiapkan proyek dan database SQLite

```powershell
composer install
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
}
if (-not (Test-Path database\database.sqlite)) {
    New-Item -ItemType File database\database.sqlite
}
```

Pastikan `.env` menggunakan `DB_CONNECTION=sqlite` dan `DB_DATABASE` menunjuk ke `database/database.sqlite`. Lalu jalankan:

```powershell
php artisan key:generate
php artisan migrate
php artisan db:seed --class=UserAndCustomerSeeder
npm install
npm run build
php artisan serve --host=0.0.0.0 --port=8000
```

Buka `http://127.0.0.1:8000`. Panel Manajer tersedia di `/manager`, sedangkan halaman Kasir tersedia melalui menu/route Kasir setelah login. Untuk mengakses server dari perangkat lain dalam jaringan, gunakan alamat IP komputer server, izinkan port 8000 pada firewall, dan sesuaikan `APP_URL` di `.env`.

### Mengimpor data awal klien

Berkas CSV klien tidak disertakan dalam repositori. Setelah database dan akun staf siap, login sebagai Manajer dan gunakan fitur impor data yang tersedia untuk mengimpor CSV bahan, menu, dan resep. Jangan menjalankan seeder bahan/menu bawaan sebelum impor klien jika ingin menguji data klien pada database bersih: seeder tersebut menambahkan data awal sendiri dan dapat beririsan dengan data CSV.

`SUPPLIER_URL`, `SUPPLIER_API_KEY`, dan `SUPPLIER_TIMEOUT` dapat diatur di `.env`. URL sudah memiliki nilai bawaan; isi API key dari klien secara lokal dan jangan memasukkannya ke repositori. API key pada `.env.example` sengaja kosong. Tanpa kredensial yang sah, sinkronisasi Supplier tidak dapat diuji ke layanan langsung.

> **Catatan seeder demo:** Perintah yang disediakan kelasnya adalah `php artisan db:seed --class=DemoStockSeeder`, sesudah data klien diimpor. Namun, seeder tersebut saat ini belum siap digunakan: ia membaca `database/csv/seed_stok_demo.csv` yang tidak tersedia di repositori, tidak dipanggil oleh `DatabaseSeeder`, dan belum mengimpor model `Ingredient`. Lihat [Belum selesai / keterbatasan](#9-belum-selesai--keterbatasan) sebelum mencoba demo penerimaan.

Untuk menggunakan data contoh bawaan aplikasi pada database lokal kosong, `php artisan migrate --seed` menjalankan `DatabaseSeeder`. Seeder tersebut membuat akun serta data bahan, menu, dan resep contoh; data itu bukan pengganti CSV klien.

## 4. Cara memasang APK

APK pelanggan belum tersedia. Repositori tidak memiliki folder `/apk`, berkas `.apk`, aplikasi Android, maupun API pelanggan yang dapat dipanggil APK. Karena itu APK belum dapat dipasang atau dikonfigurasi untuk alamat server. Jangan menggunakan `localhost` pada HP untuk mengakses komputer server; jika aplikasi Android dibuat, gunakan alamat IP komputer server yang dapat dijangkau HP pada jaringan yang sama.

## 5. Akun uji

Akun berikut dibuat oleh `UserAndCustomerSeeder`. Ganti password setelah login untuk penggunaan selain demo.

| Peran | Identitas login | Password demo | Status |
|---|---|---|---|
| Manajer | `ManagerSenja@senja.com` | `manager123` | Akun staf web |
| Kasir | `kasir@senja.com` | `kasir123` | Akun staf web |
| Pelanggan contoh 1 | `081234567890` | `pelanggan123` | Data Customer hasil seeder; login pelanggan belum tersedia |
| Pelanggan contoh 2 | `089876543210` | `pelanggan123` | Data Customer hasil seeder; login pelanggan belum tersedia |

Akun pelanggan di atas bukan akun APK yang dapat digunakan saat ini. Jangan memakai kredensial demo pada lingkungan produksi.

## 6. Letak berkas

| Keperluan | Lokasi |
|---|---|
| Migrasi database | `database/migrations/` |
| Impor CSV awal | `app/Services/InitialCsvImporter.php` dan fitur impor pada panel Manajer |
| Seeder akun Kasir/Manajer dan data Customer | `database/seeders/UserAndCustomerSeeder.php` |
| Seeder data bahan, menu, dan resep contoh | `database/seeders/IngredientSeeder.php`, `MenuSeeder.php`, dan `MenuRecipeSeeder.php` |
| Seeder yang mengatur stok demo | `database/seeders/DemoStockSeeder.php` |
| Seeder utama Laravel | `database/seeders/DatabaseSeeder.php` |
| Logika pesanan dan pengurangan/pengembalian stok | `app/Services/OrderService.php` |
| Sinkronisasi harga Supplier | `app/Services/SupplierPriceSyncService.php` |
| HPP menu | `app/Models/Menu.php` |
| Pembatasan akses peran | `app/Http/Middleware/EnsureUserHasRole.php`, `routes/web.php`, dan provider panel Filament |
| Pengujian | `tests/Feature/` |

Seeder akun dapat dijalankan setelah migrasi dengan:

```powershell
php artisan db:seed --class=UserAndCustomerSeeder
```

Seeder contoh lengkap yang dipanggil oleh `DatabaseSeeder` dapat dijalankan dengan `php artisan db:seed`. `DemoStockSeeder` dimaksudkan untuk menyiapkan Susu UHT menjadi 0,3 liter (300 ml) setelah impor CSV, tetapi belum dapat menyiapkan keadaan tersebut dengan andal; lihat catatan pada bagian 3 dan 9.

## 7. Keputusan Anda

- Takaran resep disimpan dalam satuan dasar `g`, `ml`, atau `pcs`. Importer menormalkan alias satuan bahan ke `kg`, `g`, `liter`, `ml`, atau `pcs`; stok dan harga tetap mengikuti satuan pembelian di CSV, sedangkan perhitungan resep/HPP/stok mengonversinya ke satuan dasar.
- Nama bahan dinormalisasi dengan membuang spasi di awal/akhir dan mengabaikan kapitalisasi; kunci unik internal mencegah duplikasi melalui form maupun penyimpanan model.
- Pencocokan nama bahan resep dilakukan dengan normalisasi huruf besar/kecil dan spasi, lalu nilai tertinggi dari `similar_text` dan Levenshtein harus mencapai 80% untuk menangani salah ketik. Bahan yang tidak ditemukan pada data bahan dilewati, bukan dibuat sebagai bahan baru.
- Batas minimum setiap bahan hasil impor awal selalu 0, sekalipun CSV memiliki kolom batas minimum. Manajer mengatur batas minimum setelah proses impor.
- Harga jual dan subtotal item disimpan pada transaksi saat pesanan dibuat agar perubahan harga jual berikutnya tidak mengubah rincian pesanan lama.
- Hak akses web dibagi menjadi Kasir dan Manajer. Pendaftaran staf publik dinonaktifkan; akun staf disiapkan melalui seeder.
- Format nomor HP, alur reset password pelanggan, pemilihan meja pelanggan, dan autentikasi pelanggan melalui APK belum diputuskan dalam implementasi karena fitur APK/API belum dibuat.

## 8. Lembar self-check

Klaim di bawah mengikuti kondisi kode saat ini. “Tidak” berarti butir belum terpenuhi sepenuhnya atau belum dapat diverifikasi pada data/aplikasi yang tersedia.

| No. | Butir penerimaan | Klaim (Ya/Tidak) | Langkah uji singkat |
|---:|---|---|---|
| 1 | Kelola bahan (satuan dasar, nama tidak ganda), menu (bisa dinonaktifkan), dan resep (multi bahan, takaran) | Ya | Buat bahan, coba nama yang sama dengan kapitalisasi/spasi luar berbeda (harus ditolak), nonaktifkan menu, lalu tambahkan beberapa bahan dan takaran ke resep. |
| 2 | Pencatatan stok masuk; batas minimum per bahan diatur Manajer dan daftar bahan menipis langsung mengikutinya | Ya | Catat stok masuk, ubah batas minimum di panel Manajer, lalu periksa daftar bahan menipis. |
| 3 | Pesanan beberapa item; stok berkurang sesuai resep × porsi; menu tanpa resep atau nonaktif tidak dapat dipesan | Ya | Pesan beberapa menu dan periksa stok; coba pesan menu nonaktif atau tanpa resep. |
| 4 | Pesanan ditolak bila bahan tidak cukup; kebutuhan gabungan antar-item dihitung benar (**butir inti**) | Ya | Pesan dua menu yang memakai bahan sama ketika stok cukup untuk masing-masing sendiri tetapi tidak cukup untuk gabungannya; pesanan harus ditolak. |
| 5 | Menu otomatis berstatus Habis bila bahan tidak cukup untuk 1 porsi | Ya | Kurangi stok salah satu bahan resep di bawah kebutuhan satu porsi, lalu periksa status dan ketersediaan menu di Kasir. |
| 6 | Status berjenjang; loncat ditolak; batal hanya saat Baru, hanya oleh Kasir, dan stok kembali | Ya | Uji perubahan status berurutan dan lompatan; batalkan pesanan Baru sebagai Kasir dan periksa stok. Coba akses aksi yang sama sebagai Manajer. |
| 7 | Struk berisi subtotal, service 5%, pajak 10% dengan urutan benar, total; harga pesanan lama tidak berubah (**butir inti**) | Ya | Buat pesanan Rp100.000: service Rp5.000, pajak Rp10.500, total Rp115.500. Ubah harga jual menu, lalu buka kembali struk dan pastikan harga transaksi lama tetap sama. |
| 8 | HPP dan margin per menu dari resep | Ya | Periksa HPP dan margin menu pada panel Manajer setelah mengubah resep atau harga bahan. |
| 9 | Laporan penjualan per menu, bahan menipis, margin; hak akses hanya Manajer; Kasir tanpa resep/HPP/margin; Manajer tidak membuat pesanan atau mengubah status | Ya | Pilih rentang tanggal pada laporan Manajer dan verifikasi penjualan/riwayat sesuai periode; uji URL laporan sebagai Kasir serta pastikan Kasir tidak melihat biaya dan Manajer tidak dapat membuat pesanan atau mengubah status. |
| 10 | CSV: satuan dinormalkan, salah ketik nama bahan resep dicocokkan, bahan tak dikenal tidak diimpor, batas minimum awal 0 | Ya | Impor bahan dengan satuan `kilogram`, `L`, dan `pcs` serta nilai minimum CSV bukan nol; pastikan satuan menjadi `kg`, `liter`, `pcs` dan semua batas minimum 0. Impor resep dengan typo dan nama bahan yang tidak ada; typo dicocokkan dan bahan tak dikenal dilewati. |
| 11 | Integrasi Supplier dengan API key; fallback harga terakhir dan tanggalnya | Ya | Atur URL/API key yang sah lalu sinkronkan harga. Uji respons gagal untuk memastikan harga tersimpan sebelumnya dan tanggalnya tetap ditampilkan. |
| 12 | Akun pelanggan lengkap di APK: daftar, login nomor HP, ganti password, reset oleh Kasir dan wajib ganti, logout | Tidak | Tidak dapat diuji: APK dan endpoint autentikasi pelanggan belum tersedia. |
| 13 | Pelanggan memesan dari APK dengan nomor meja; aturan stok sama; satu pesanan Baru per pelanggan | Tidak | Tidak dapat diuji: APK dan endpoint pemesanan pelanggan belum tersedia. |
| 14 | Pelanggan melihat status dan struk miliknya sendiri; tidak dapat membuka pesanan orang lain | Tidak | Tidak dapat diuji: APK dan endpoint pelanggan belum tersedia. |

### Fitur opsional

| No. | Fitur opsional | Dikerjakan (Ya/Tidak) |
|---|---|---|
| O1 | Ukuran Reguler/Large dengan penyesuaian harga dan takaran | Tidak |
| O2 | Promo happy hour 14.00–16.00 | Tidak |
| O3 | Penyesuaian stok bahan rusak/opname dengan alasan | Tidak |
| O4 | Laporan jumlah pesanan per jam | Tidak |
| O5 | Reset password melalui email tiruan lokal | Tidak |

## 9. Belum selesai / keterbatasan

- **Duplikasi nama bahan lama:** Migrasi penambahan kunci nama akan berhenti dengan pesan berisi ID bahan bila database sudah berisi nama yang sama setelah kapitalisasi dan spasi tepi dinormalisasi. Selesaikan duplikasi tersebut sebelum menjalankan migrasi.
- **APK/API pelanggan:** Tidak ada folder `/apk`, APK, endpoint pelanggan, atau alur pelanggan untuk butir 12–14. Data Customer dari seeder belum menyediakan fungsi login.

## 10. Referensi dan Bantuan

- Brief dan aturan bisnis: **UKK RPL 2026/2027 – Soal 3 Varian C (Kafe)**, termasuk Lampiran A dan panduan README Lampiran B.
- [Dokumentasi Laravel 12](https://laravel.com/docs/12.x) — routing, migrasi, validasi, dan konfigurasi.
- [Dokumentasi Filament 5](https://filamentphp.com/docs/5.x) — panel dan resource Manajer.
- [Dokumentasi PHP](https://www.php.net/docs.php) — bahasa server.
- [Dokumentasi Vite](https://vite.dev/guide/) — build aset tampilan.
- AI digunakan untuk membantu memahami struktur kode, menelusuri masalah, dan menyusun draf dokumentasi. Isi README disesuaikan dengan kode yang tersedia.
