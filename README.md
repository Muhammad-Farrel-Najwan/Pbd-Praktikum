# RedStock

RedStock adalah aplikasi manajemen stok dan transaksi penjualan berbasis web untuk operasional toko merchandise. Aplikasi ini menangani alur pengadaan barang ke vendor, penerimaan barang di gudang, penjualan kasir, retur penerimaan, serta pemantauan stok/kartu stok dengan kontrol berbasis role.

> Proyek tugas praktikum Pemrograman Basis Data (PBD).

## Fitur Utama

- **Autentikasi & Role Access**: login berbasis sesi dengan pemisahan hak akses per peran.
- **Master Data**: pengelolaan barang, satuan, vendor, user, dan margin penjualan.
- **Pengadaan**: pembuatan draft pengadaan, persetujuan (approve), dan indikator status penerimaan (belum/sebagian/lengkap).
- **Penerimaan Barang**: penerimaan berdasarkan pengadaan yang sudah disetujui, validasi sisa qty, dan pembaruan stok.
- **Penjualan (POS)**: transaksi penjualan dengan kalkulasi harga jual dari margin aktif.
- **Retur Penerimaan**: pengembalian barang ke vendor dengan referensi penerimaan.
- **Kartu Stok**: mutasi stok masuk/keluar tercatat otomatis dari trigger database.
- **Dashboard per Role**: ringkasan data sesuai tanggung jawab pengguna.

## Peran Pengguna

| Role | Akses utama |
|---|---|
| Admin | Master data, pengadaan, penerimaan, penjualan, retur, stok, margin |
| Manager | Dashboard/laporan, approval pengadaan, monitoring stok & penjualan |
| Petugas Gudang | Pengadaan, penerimaan, monitoring stok |
| Kasir | Transaksi penjualan dan riwayat penjualan |
| Staff Penjualan | Transaksi penjualan dan riwayat penjualan |

## Alur Bisnis

1. **Petugas/Admin membuat pengadaan** (status `P`) ke vendor beserta item dan harga.
2. **Admin/Manager menyetujui pengadaan** (status `S`). Saat approval, harga master barang diperbarui sesuai harga pengadaan yang disetujui.
3. **Gudang/Admin mencatat penerimaan** berdasarkan pengadaan berstatus `S`. Qty diterima tidak boleh melebihi sisa.
4. **Trigger database** mencatat mutasi masuk ke `kartu_stok` saat penerimaan selesai.
5. **Kasir/Staff/Admin memproses penjualan**. Harga jual dihitung dari harga barang + margin aktif.
6. **Trigger database** mencatat mutasi keluar ke `kartu_stok` saat penjualan selesai.
7. **Retur** dapat diproses berdasarkan penerimaan untuk mencatat pengeluaran retur.

## Tech Stack

- **Backend**: PHP 8.3+, Laravel 13
- **Database**: MySQL 8 (stored procedure, function, trigger, view)
- **Frontend**: Blade, Tailwind CSS 4, Vite 8
- **Build/Dev**: Composer, NPM
- **Testing**: PHPUnit 12

## Struktur Project (ringkas)

```text
app/
  Http/Controllers/
    Admin/        # master data + transaksi admin
    Gudang/       # pengadaan/penerimaan/stok gudang
    Kasir/        # penjualan kasir
    Manager/      # laporan/approval manager
    Penjualan/    # penjualan staff
  Http/Middleware/
    AuthMiddleware.php
    RoleMiddleware.php
database/
  schema/
    redstock.sql      # dump schema + routine live (sumber acuan)
    railway.sql       # schema + seed master/akun untuk import Railway
    refactor-sp.sql   # definisi SP/function DML-only
resources/
  views/              # Blade UI per role
routes/
  web.php             # route web
railway/
  init-app.sh         # pre-deploy script Railway
```

## Desain Database & Stored Procedure

Aplikasi ini sengaja memakai **query SQL/DB facade + stored procedure/function MySQL** untuk logika transaksi inti (bukan CRUD ORM penuh), agar konsisten dengan tujuan praktikum PBD.

Objek database utama:
- Tabel: `barang`, `satuan`, `vendor`, `user`, `role`, `margin_penjualan`, `pengadaan`, `detail_pengadaan`, `penerimaan`, `detail_penerimaan`, `penjualan`, `detail_penjualan`, `retur`, `detail_retur`, `kartu_stok`.
- Function: `fn_hitung_ppn`, `fn_hitung_harga_jual`.
- Procedure: `sp_aktifkan_margin`, `sp_selesai_pengadaan`, `sp_selesai_penerimaan`, `sp_selesai_penjualan`, `sp_proses_retur`.
- Trigger stok: penambahan/pengurangan stok dicatat otomatis ke `kartu_stok`.

Prinsip routine transaksi:
- SP berisi DML (`INSERT/UPDATE/DELETE`) dan bersifat idempotent untuk status final (`WHERE status = 'P'`).
- Validasi bisnis dilakukan di controller (transaksi DB, lock/cek status, cek data relasi).
- Kalkulasi angka ditempatkan di function MySQL.

## Menjalankan Secara Lokal

### Prasyarat

- PHP 8.3+
- Composer
- Node.js + npm
- MySQL 8

### 1. Install dependensi

```bash
composer install
npm install
```

### 2. Siapkan environment

```bash
cp .env.example .env
php artisan key:generate
```

Atur koneksi MySQL di `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=mydb
DB_USERNAME=root
DB_PASSWORD=
```

### 3. Import database

Import schema + seed master/akun:

```bash
mysql -u root -p mydb < database/schema/railway.sql
```

Atau import schema acuan:

```bash
mysql -u root -p < database/schema/redstock.sql
```

> Catatan: aplikasi ini tidak bergantung pada migration bisnis Laravel. Migration Laravel bawaan tetap bisa dijalankan untuk tabel pendukung (`sessions`, `cache`, `jobs`).

```bash
php artisan migrate
```

### 4. Jalankan aplikasi

```bash
npm run build
php artisan serve
```

Buka `http://localhost:8000`.

Untuk mode pengembangan:

```bash
composer run dev
```

## Akun Demo

| Role | Username | Password |
|---|---|---|
| Admin | `admin_redstock` | `Redstock123!` |
| Kasir | `kasir_redstock` | `Redstock123!` |
| Petugas Gudang | `gudang_redstock` | `Redstock123!` |
| Manager | `manager_redstock` | `Redstock123!` |
| Staff Penjualan | `staff_redstock` | `Redstock123!` |

> **Penting:** kredensial di atas hanya untuk demo/pengujian. Segera ganti password sebelum digunakan di lingkungan produksi.

## Deploy ke Railway

Project ini dapat di-deploy ke [Railway](https://railway.com/) sebagai service Laravel + MySQL.

### Langkah ringkas

1. Buat project Railway baru, lalu tambahkan service **MySQL**.
2. Tambahkan service aplikasi dari repo GitHub ini (branch `main`).
3. Set variabel environment aplikasi:

   ```env
   APP_NAME=RedStock
   APP_ENV=production
   APP_KEY=base64:...        # hasil php artisan key:generate --show
   APP_DEBUG=false
   APP_URL=https://<domain-railway>.up.railway.app

   DB_CONNECTION=mysql
   DB_HOST=${MYSQLHOST}
   DB_PORT=${MYSQLPORT}
   DB_DATABASE=${MYSQLDATABASE}
   DB_USERNAME=${MYSQLUSER}
   DB_PASSWORD=${MYSQLPASSWORD}

   SESSION_DRIVER=database
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   LOG_CHANNEL=stderr
   LOG_LEVEL=info
   ```

4. Set command Railway:
   - **Build Command**: `npm ci && npm run build`
   - **Pre-deploy Command**: `chmod +x ./railway/init-app.sh && sh ./railway/init-app.sh`
5. Generate domain publik di pengaturan Networking, lalu sesuaikan `APP_URL`.
6. Import database sekali ke MySQL Railway:

   ```bash
   railway connect MySQL
   ```

   lalu jalankan isi `database/schema/railway.sql` (schema + seed master/akun). Alternatif: gunakan MySQL client dengan kredensial service MySQL Railway.
7. Pastikan service web terhubung ke source GitHub repo/branch `main` agar setiap push ke `main` memicu deploy otomatis.

### Catatan produksi

- Jangan aktifkan `APP_DEBUG` di production.
- Ganti password akun demo setelah import.
- `railway.sql` berisi `DROP TABLE` (import awal/fresh setup). Jangan jalankan ulang pada database yang sudah berisi data produksi.
- `database/schema/redstock.sql` adalah dump schema acuan; untuk Railway gunakan `database/schema/railway.sql` (tanpa `CREATE DATABASE/USE/DEFINER`).

## Testing

Jalankan test:

```bash
php artisan test --compact
```

Format kode PHP:

```bash
vendor/bin/pint --dirty --format agent
```

## Lisensi

Project ini dibuat untuk keperluan pembelajaran/praktikum. Kode aplikasi berada di repository ini; framework Laravel berlisensi [MIT](https://opensource.org/licenses/MIT).
