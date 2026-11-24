# Kedai Kopi Senja

## 1. Ringkasan

Kedai Kopi Senja adalah aplikasi web untuk operasional kasir dan pengelolaan kedai oleh manajer. Kasir membuat pesanan, melihat ketersediaan menu, memproses atau membatalkan pesanan, dan mencetak struk. Manajer mengelola bahan, menu, resep, stok masuk, serta laporan. Stok bahan dihitung dari resep saat pesanan dibuat.

**Cakupan versi ini:** web kasir dan web manajer. APK Android pelanggan dan REST API pelanggan belum dibuat; butir penerimaan 12–14 karena itu belum terpenuhi.

## 2. Teknologi

- PHP 8.2+ dan Laravel 12 untuk server, autentikasi, route, dan proses bisnis.
- Filament 5 untuk panel manajer di `/manager`.
- Blade, JavaScript, dan Vite untuk tampilan web.
- Database relasional: SQLite tersedia pada konfigurasi contoh; proyek ini juga dapat dikonfigurasi ke MySQL.

## 3. Menjalankan aplikasi di Windows

Siapkan PHP 8.2+, Composer, Node.js/npm, dan database yang dipilih. Dari PowerShell pada direktori proyek:

composer install
php artisan key:generate
php artisan migrate
php artisan db:seed --class=UserAndCustomerSeeder
npm install
php artisan serve

Sesudah `php artisan serve` berjalan:

- Halaman login staf: `http://127.0.0.1:8000/login`
- Panel manajer: `http://127.0.0.1:8000/manager`
- Dashboard kasir: `http://127.0.0.1:8000/kasir/dashboard`

Akun uji dari `UserAndCustomerSeeder`:

| Manajer | `ManagerSenja@senja.com` | `manager123` |
| Kasir | `kasir@senja.com` | `kasir123` |

Akun tersebut hanya untuk demo lokal. Ganti password sebelum aplikasi digunakan bersama atau dipublikasikan.

## 4. Data awal CSV

Berkas CSV klien tidak disertakan di repositori ini. Setelah login sebagai manajer, impor melalui action pada panel `/manager` dengan urutan:

1. **Bahan Baku** — unggah `bahan.csv`.
2. **Menu** — unggah `menu.csv`.
3. **Resep** — unggah `resep.csv`.

Beberapa nama header yang dikenali:

- Bahan: `kode`/`code`, `nama_bahan`/`name`/`nama`, `satuan`/`unit`, `stok_awal`/`stock`/`stok`, `harga_per_satuan`/`harga_bahan_terakhir`/`harga`.
- Menu: `kode`/`code`, `nama_menu`/`name`/`menu`, `kategori`/`category`, `harga_jual`/`price`/`harga`.
- Resep: `kode_menu`/`menu_code`, `nama_menu`/`menu_name`, `nama_bahan`/`ingredient_name`/`bahan`, `takaran`/`quantity`/`qty`, `satuan`/`unit`.

## 5. Fitur web yang tersedia

- **Kasir:** membuat pesanan beberapa menu, memilih metode pembayaran Tunai/QRIS (dicatat saja), melihat menu yang tidak tersedia, mengubah status pesanan berurutan, membatalkan pesanan Baru, melihat struk, dan meminta reset password pelanggan.
- **Stok:** stok berkurang sesuai resep saat pesanan dibuat dan dikembalikan saat pesanan Baru dibatalkan.
- **Manajer:** mengelola bahan, menu aktif/nonaktif, resep, stok masuk, dan batas minimum stok. Halaman laporan memuat penjualan per menu, riwayat pesanan, bahan menipis, serta HPP dan margin per menu.
- **Perhitungan:** stok kg/liter dikonversi untuk membandingkan kebutuhan resep dasar; harga menu dan nominal pada tampilan web diformat sebagai Rupiah.
- **Harga Supplier:** manajer dapat meminta pembaruan harga dari action di tabel Bahan Baku. Harga Supplier yang diberikan per satuan dasar dikonversi ke satuan pembelian, lalu HPP menu terkait dihitung ulang.

Pembayaran tidak diproses oleh aplikasi. Status pesanan yang dipakai adalah Baru (`pending`) → Diproses (`diproses`) → Selesai (`selesai`).

### Stok minimum dan harga Supplier

Batas minimum dimasukkan dan ditampilkan dalam satuan dasar bahan: g untuk bahan kg/g, ml untuk liter/ml, dan pcs untuk bahan satuan. Laporan menipis membandingkan stok yang sudah dikonversi ke satuan dasar dengan batas minimum tersebut.

## 6. Letak kode

- `routes/web.php` — route halaman autentikasi, kasir, dan struk.
- `app/Http/Controllers/` — handler autentikasi, kasir, dan pengelolaan akun.
- `app/Services/OrderService.php` — transaksi pesanan, validasi stok, pembatalan, dan pengembalian stok.
- `app/Services/InitialCsvImporter.php` — impor bahan, menu, dan resep CSV.
- `app/Services/SalesReportService.php` — agregasi penjualan web.
- `app/Support/IngredientUnitConverter.php` — normalisasi dan konversi satuan.
- `app/Models/` — model dan relasi Eloquent.
- `app/Filament/Resources/` dan `app/Filament/Pages/` — sumber panel manajer.
- `resources/views/` dan `public/js/` — halaman Blade dan JavaScript kasir.
- `database/migrations/` — struktur dan perubahan tabel.
- `database/seeders/` — akun uji dan data contoh.
- `tests/` — tes fitur dan unit.

Relasi utama: `Menu` memiliki banyak `MenuRecipe`; setiap `MenuRecipe` memakai satu `Ingredient`. `Order` memiliki banyak `OrderDetail`; setiap detail menyimpan harga menu saat transaksi. `StockEntry` mencatat bahan yang masuk dan menambah stok bahan terkait.

## 7. Keputusan dan aturan yang diterapkan

- Satuan pembelian bahan dipertahankan sebagaimana CSV. Perbandingan resep, pengurangan stok, HPP, dan pemeriksaan stok minimum menggunakan konversi ke/dari g, ml, atau pcs; batas minimum disimpan dalam satuan dasar.
- Satu bahan resep yang tidak dapat dicocokkan tidak ditambahkan; satuan resep yang tidak sejenis dengan satuan bahan dilewati.
- Harga bahan terakhir yang tersimpan digunakan oleh kalkulasi HPP. Pembaruan Supplier bersifat manual melalui panel manajer dan gagal secara aman dengan mempertahankan harga terakhir beserta tanggalnya.
- Harga jual dan subtotal pesanan disimpan pada detail transaksi sehingga perubahan harga menu tidak mengganti harga detail pesanan lama.
- Rentang meja pada route pesanan web kasir saat ini 1–15. Aturan meja pelanggan 1–10 belum tersedia karena alur APK pelanggan tidak dibuat.
- Format nomor telepon pelanggan belum ditentukan pada alur aplikasi web ini karena belum ada pendaftaran/login pelanggan.

## 8. Referensi dan bantuan

- Laravel 12 Documentation dan Filament Documentation digunakan untuk fondasi aplikasi dan panel manajer.
- AI digunakan untuk membantu menelusuri kode dan membandingkan implementasi dengan brief