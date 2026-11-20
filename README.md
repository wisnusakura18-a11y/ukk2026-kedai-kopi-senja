# Kedai Kopi Senja

Aplikasi web kasir dan pengelolaan kedai kopi, dibuat dengan Laravel 12, PHP 8.2+, dan Filament 5.

# Fitur

- Autentikasi kasir dan manager.
- POS kasir: daftar menu, keranjang, pemilihan meja, pembayaran, dan pencatatan pesanan.
- Pengelolaan status pesanan, pembatalan, serta cetak struk.
- Validasi resep dan stok bahan saat pesanan dibuat; stok dikembalikan saat pesanan pending dibatalkan.
- Laporan penjualan, HPP, dan margin menu.
- Panel manager untuk mengelola menu, resep, bahan baku, serta stok masuk.
- Penggantian password kasir dan reset password pelanggan.

# Menjalankan aplikasi

1. Pasang dependensi PHP dan JavaScript.
2. Salin `.env.example` menjadi `.env`, lalu isi konfigurasi database lokal.
3. Jalankan `php artisan key:generate`.
4. Jalankan migrasi dan data contoh dengan `php artisan migrate --seed`.
5. Jalankan `npm run build` untuk membangun aset.
6. Jalankan `php artisan serve` untuk aplikasi lokal.

# Susunan kode

- `app/Http/Controllers/`: request HTTP untuk halaman utama, autentikasi, kasir, dan akun kasir.
- `app/Services/`: proses bisnis pesanan, pengelolaan stok pesanan, serta rekap penjualan.
- `app/Models/`: model Eloquent dan relasi data.
- `app/Filament/`: resource dan halaman panel manager.
- `database/migrations/`: struktur tabel; `database/seeders/`: data awal.
- `resources/views/`: template Blade; aset CSS/JavaScript aplikasi berada di `public/` dan `resources/`.
- `routes/web.php`: deklarasi URL serta middleware.
- `tests/`: tes fitur dan unit.

Panel manager tersedia pada path `/manager`. Akses panel ditentukan oleh role manager di model `User`.
