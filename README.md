# Sistem Informasi Cerdas Toko Galon Sari Alam

Aplikasi web internal untuk operasional **Toko Galon Sari Alam**: penjualan (Smart POS),
pengiriman dan validasi bukti struk, buku besar galon dan kerusakan, persediaan serta pengadaan,
laporan keuangan, master data, dan audit log.

Aplikasi dioperasikan **hanya oleh Admin**. Driver adalah data pegawai tanpa akun login; Owner
menerima laporan hasil ekspor dari Admin.

> Proyek praktikum Rekayasa Perangkat Lunak Lanjut — Kelompok 7.

---

## Daftar isi

1. [Fitur](#1-fitur)
2. [Stack dan versi](#2-stack-dan-versi)
3. [Kebutuhan sistem](#3-kebutuhan-sistem)
4. [Instalasi cepat (Herd + DBngin)](#4-instalasi-cepat-herd--dbngin)
5. [Alternatif: tanpa Herd](#5-alternatif-tanpa-herd)
6. [Alternatif: tanpa DBngin](#6-alternatif-tanpa-dbngin)
7. [Alternatif: tanpa Node.js](#7-alternatif-tanpa-nodejs)
8. [Referensi konfigurasi `.env`](#8-referensi-konfigurasi-env)
9. [Akun Admin](#9-akun-admin)
10. [Data contoh](#10-data-contoh)
11. [Menjalankan pengujian](#11-menjalankan-pengujian)
12. [Struktur proyek](#12-struktur-proyek)
13. [Aturan bisnis inti](#13-aturan-bisnis-inti)
14. [Troubleshooting](#14-troubleshooting)
15. [Catatan deployment](#15-catatan-deployment)
16. [Dokumentasi lain](#16-dokumentasi-lain)

---

## 1. Fitur

Aplikasi memiliki **8 menu**:

| Menu | Isi |
|---|---|
| **Dashboard** | Penjualan hari ini, galon beredar, pengiriman tertunda, struk perlu review, arus kas |
| **Smart POS** | Transaksi DIRECT/DELIVERY, pelanggan terkunci untuk walk-in dan wajib untuk antar, harga snapshot, uang diterima & kembalian, nota |
| **Pengiriman & Validasi Struk** | Jadwal rute + driver, laporan jumlah aktual, unggah foto struk, pemeriksaan & persetujuan |
| **Buku Besar Galon** | Saldo galon per pelanggan, riwayat keluar/kembali, laporan kerusakan & kompensasi |
| **Persediaan & Restock** | Stok barang operasional, rekomendasi restock, Purchase Order & penerimaan barang |
| **Laporan Keuangan** | Jurnal pemasukan/pengeluaran, filter periode, ekspor CSV & XLSX |
| **Master Data** | CRUD pelanggan, produk, pegawai & akun, supplier, barang operasional |
| **Audit Log** | Jejak aktivitas penting (append-only) |

Yang **tidak** ada (memang di luar lingkup): role Kasir terpisah, aplikasi/akun Driver,
sinkronisasi offline, dashboard Owner, integrasi API WhatsApp atau supplier.

---

## 2. Stack dan versi

| Lapisan | Teknologi | Versi diuji |
|---|---|---|
| Bahasa | PHP | 8.5.13 (minimal 8.3) |
| Framework | Laravel | 13.x |
| UI | Blade + Livewire | 4.4.x |
| Styling | Tailwind CSS | 4.x |
| Database | MariaDB (DBngin) | 12.3.2 |
| Build aset | Vite | 7.x |
| Manajer paket | Composer / npm | 2.11 / 10.9 |
| Runtime JS | Node.js | 22 LTS |
| Test | PHPUnit | 12.x |

Pola arsitektur: **modular monolith** — satu aplikasi Laravel, satu database, aturan bisnis
dipisah logis di `app/Domain/*`.

---

## 3. Kebutuhan sistem

### Wajib

| Kebutuhan | Keterangan |
|---|---|
| PHP ≥ 8.3 | Cek dengan `php -v` |
| Ekstensi PHP | `pdo_mysql`, `zip`, `fileinfo`, `mbstring`, `openssl`, `gd`, `intl` |
| Composer 2 | <https://getcomposer.org/download/> |
| Node.js 22 LTS + npm | Untuk build aset frontend |
| Database | MariaDB/MySQL (atau SQLite untuk demo cepat) |

Cek ekstensi PHP yang sudah aktif:

```bash
php -m
```

Jika `pdo_mysql` atau `zip` belum ada, aktifkan di `php.ini` dengan menghapus `;` di awal baris
`extension=pdo_mysql` dan `extension=zip`, lalu restart terminal.

### Opsional

- **Laravel Herd** — paling mudah di Windows/macOS (PHP + situs `.test` otomatis).
- **DBngin** — GUI untuk menjalankan MariaDB/MySQL lokal.
- Alternatif keduanya dijelaskan di bagian [5](#5-alternatif-tanpa-herd) dan [6](#6-alternatif-tanpa-dbngin).

---

## 4. Instalasi cepat (Herd + DBngin)

Jalur ini yang dipakai saat pengembangan.

### Langkah 1 — Siapkan database

1. Buka **DBngin** → pastikan service **MariaDB** berstatus *Running*.
2. Catat **port** dan **username** (klik service → *Connection details*).
3. Tambahkan database baru bernama `sari_alam`.

Buat database juga bisa lewat CLI:

```bash
mysql -h 127.0.0.1 -P 3306 -u root -e "CREATE DATABASE IF NOT EXISTS sari_alam;"
```

### Langkah 2 — Ambil kode dan pasang dependency

```bash
git clone https://github.com/ixhano/RPLL-K7.git
cd RPLL-K7

composer install
npm install
```

### Langkah 3 — Siapkan file environment

**Windows (PowerShell):**

```powershell
Copy-Item .env.example .env
```

**macOS / Linux:**

```bash
cp .env.example .env
```

Lalu buat application key:

```bash
php artisan key:generate
```

### Langkah 4 — Sesuaikan koneksi database

Buka `.env`, sesuaikan dengan nilai dari DBngin:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306        # ganti sesuai port DBngin Anda
DB_DATABASE=sari_alam
DB_USERNAME=root
DB_PASSWORD=        # isi bila DBngin Anda memakai password
```

### Langkah 5 — Migrasi dan data contoh

```bash
php artisan migrate
php artisan db:seed
```

> ⚠️ **Jangan** memakai `migrate:fresh` atau `db:wipe` pada database yang sudah berisi data
> operasional — keduanya menghapus seluruh tabel.

### Langkah 6 — Build aset frontend

```bash
npm run build
```

Aset hasil build masuk ke `public/build/` dan sudah masuk `.gitignore`, jadi langkah ini wajib
dijalankan sekali setelah clone.

### Langkah 7 — Jalankan

**Dengan Herd:** letakkan folder proyek di direktori *parked* Herd (default
`C:\Users\<user>\Herd`), lalu buka:

```
http://rpll-k7.test
```

Nama domain mengikuti nama folder — cek daftar situs di aplikasi Herd untuk memastikan.

**Tanpa Herd** (tetap bisa, Herd hanya mempermudah):

```bash
php artisan serve
```

Buka <http://127.0.0.1:8000>. Untuk mengganti port: `php artisan serve --port=8001`.

### Langkah 8 — Masuk

| Field | Nilai |
|---|---|
| Nama pengguna | `admin` |
| Kata sandi | `password` |

Kredensial ini berasal dari `db:seed`. **Ganti sebelum dipakai di luar pengembangan** —
lihat [bagian 9](#9-akun-admin).

---

## 5. Alternatif: tanpa Herd

Herd hanya membungkus PHP + web server. Tanpa Herd, gunakan salah satu:

### Opsi A — `php artisan serve` (paling sederhana)

```bash
php artisan serve
```

Berjalan di <http://127.0.0.1:8000>. Server bawaan PHP ini cukup untuk pengembangan dan demo.
Pastikan `php -v` yang dipakai adalah versi ≥ 8.3; jika ada beberapa versi PHP terpasang,
panggil binary-nya langsung, misalnya:

```bash
"C:\php\php-8.3\php.exe" artisan serve
```

### Opsi B — XAMPP / Laragon / WAMP

1. Pasang XAMPP atau Laragon, lalu jalankan **Apache** dan **MySQL**.
2. Letakkan folder proyek di `htdocs` (XAMPP) atau `www` (Laragon).
3. Arahkan document root ke subfolder **`public/`**, bukan ke root proyek.
   - XAMPP: edit `httpd.conf` → `DocumentRoot "C:/xampp/htdocs/RPLL-K7/public"`
   - Laragon: klik kanan → *Apache* → *Document root* → pilih folder `public`
4. Buka `http://localhost/RPLL-K7/public` (bila document root tidak diubah).
5. PHP dari XAMPP/Laragon dipakai untuk artisan — cek dengan `php -v` di terminal yang PATH-nya
   mengarah ke instalasi tersebut.

### Opsi C — PHP built-in server + MySQL/MariaDB native

```bash
php -S 127.0.0.1:8000 -t public public/index.php
```

Ini sama dengan yang dijalankan `artisan serve`, tetapi memberi kontrol penuh atas argumen PHP.

### Opsi D — Docker (bila tim memakai container)

Proyek ini belum menyertakan `docker-compose.yml`. Bila dibutuhkan, cukup jalankan container
`php:8.3-cli` (dengan ekstensi `pdo_mysql`, `zip`) untuk aplikasi dan container `mariadb:11`
untuk database, lalu arahkan `DB_HOST` ke nama service database.

---

## 6. Alternatif: tanpa DBngin

### Opsi A — SQLite (paling cepat untuk demo)

Cocok untuk mencoba aplikasi tanpa memasang server database. Seluruh migrasi dan alur bisnis
sudah diuji berjalan di SQLite.

1. Buat file database kosong:
   ```bash
   # macOS / Linux
   touch database/database.sqlite

   # Windows PowerShell
   New-Item -ItemType File database/database.sqlite
   ```
2. Ubah `.env`:
   ```env
   DB_CONNECTION=sqlite
   DB_DATABASE=database/database.sqlite
   ```
3. Jalankan migrasi dan seeder seperti biasa:
   ```bash
   php artisan migrate
   php artisan db:seed
   ```

Keterbatasan SQLite: tidak ada `DECIMAL` sejati (disimpan sebagai numeric) dan tidak ada
penguncian baris sungguhan. Untuk demo dan pengembangan aman; untuk data operasional nyata
gunakan MariaDB/MySQL.

### Opsi B — MySQL / MariaDB yang dipasang langsung

- **Windows:** MySQL Installer (<https://dev.mysql.com/downloads/installer/>) atau MariaDB MSI.
- **macOS:** `brew install mariadb` lalu `brew services start mariadb`.
- **Linux:** `sudo apt install mariadb-server` lalu `sudo systemctl start mariadb`.

Buat database:

```bash
mysql -u root -p -e "CREATE DATABASE sari_alam CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Sesuaikan `DB_HOST`, `DB_PORT` (default 3306), `DB_USERNAME`, `DB_PASSWORD` di `.env`.

### Opsi C — MySQL dari XAMPP / Laragon

Jalankan MySQL dari panel XAMPP/Laragon, lalu buat database `sari_alam` melalui phpMyAdmin
(<http://localhost/phpmyadmin>). Port default 3306, user `root`, password kosong.

### Opsi D — Database cloud (mis. PlanetScale, Aiven, Railway)

Isi `.env` dengan kredensial yang diberikan penyedia. Wajib mengaktifkan TLS sesuai instruksi
penyedia (`MYSQL_ATTR_SSL_CA`), dan jangan pernah commit `.env`.

---

## 7. Alternatif: tanpa Node.js

`npm run build` menghasilkan `public/build/`. Tanpa Node.js, ada dua pilihan:

**Opsi A — build di mesin lain lalu salin.** Jalankan `npm install && npm run build` di komputer
yang punya Node.js, lalu salin folder `public/build/` ke mesin tujuan. Aset ini statis dan
tidak bergantung pada OS.

**Opsi B — mode pengembangan via CDN.** Untuk demo cepat tanpa build, ganti
`@vite(['resources/css/app.css', 'resources/js/app.js'])` di `resources/views/partials/head.blade.php`
dengan `<script src="https://cdn.tailwindcss.com"></script>` dan `@livewireStyles`.
Ini **hanya untuk uji cepat** — styling kustom di `resources/css/app.css` (warna brand, komponen
`card`, `btn-*`, `badge-*`) tidak akan terbawa, sehingga tampilan tidak sesuai mockup.

Untuk penggunaan normal, tetap gunakan Node.js 22 LTS.

---

## 8. Referensi konfigurasi `.env`

| Variabel | Default | Keterangan |
|---|---|---|
| `APP_NAME` | `Sari Alam` | Nama tampil di judul halaman |
| `APP_ENV` | `local` | `local` saat pengembangan, `production` saat deploy |
| `APP_DEBUG` | `true` | **Set `false` di produksi** |
| `APP_URL` | `http://sari-alam.test` | Sesuaikan dengan URL yang dipakai |
| `APP_LOCALE` | `id` | Bahasa antarmuka |
| `APP_TIMEZONE` | `Asia/Jakarta` | Dipakai untuk format tanggal Indonesia |
| `DB_CONNECTION` | `mysql` | `mysql` atau `sqlite` |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `3306` | Sesuaikan DBngin/MySQL lokal |
| `DB_DATABASE` | `sari_alam` | Nama database |
| `DB_USERNAME` / `DB_PASSWORD` | `root` / kosong | Kredensial database |
| `SESSION_DRIVER` | `database` | Sesi disimpan di tabel `sessions` |
| `QUEUE_CONNECTION` | `database` | Antrean untuk pekerjaan asinkron (OCR nanti) |
| `FILESYSTEM_DISK` | `local` | Foto struk disimpan privat di `storage/app/private` |
| `ADMIN_PASSWORD` | `password` | Kata sandi akun admin contoh dari seeder |

File `.env` **tidak pernah** masuk Git (sudah ada di `.gitignore`). Yang di-commit hanya
`.env.example` berisi placeholder.

### Pengaturan PHP untuk unggah foto struk

Ini penyebab paling umum unggahan gagal. PHP butuh direktori sementara yang **dapat ditulis**.
Pada sebagian instalasi Herd, `upload_tmp_dir` dan `sys_temp_dir` kosong sehingga PHP gagal
membuat berkas sementara.

Cek nilainya:

```bash
php -r "echo ini_get('upload_tmp_dir'), PHP_EOL, ini_get('sys_temp_dir'), PHP_EOL;"
```

Jika kosong, isi di `php.ini`:

```ini
sys_temp_dir = "C:\Users\<user>\AppData\Local\Temp"
upload_tmp_dir = "C:\Users\<user>\AppData\Local\Temp"
upload_max_filesize = 12M
post_max_size = 16M
```

Lokasi `php.ini` bisa dilihat dengan `php --ini`. Setelah diubah, **restart** server
(`php artisan serve` / Herd) agar berlaku.

---

## 9. Akun Admin

Tidak ada halaman registrasi publik. Akun dibuat lewat perintah interaktif sehingga kata sandi
tidak pernah ditulis ke source code:

```bash
php artisan admin:create
```

Perintah akan menanyakan nama, username, dan kata sandi (minimal 8 karakter).

Mode non-interaktif untuk otomatisasi:

```bash
php artisan admin:create --name="Admin Toko" --username=admin --password="kata-sandi-kuat"
```

Menjalankan ulang dengan username yang sama akan **memperbarui** akun tersebut (termasuk kata
sandi), bukan membuat duplikat.

Hanya pegawai ber-role `ADMIN` yang dapat login. Akun yang terhubung ke pegawai `DRIVER` akan
ditolak meskipun kredensialnya benar. Akun Admin juga bisa dikelola lewat menu
**Master Data → Pegawai & Akun**.

---

## 10. Data contoh

```bash
php artisan db:seed
```

Mengisi data sintetis (bukan data toko sebenarnya):

- 1 admin + akun login `admin`
- 3 driver (tanpa akun)
- 5 pelanggan, 2 produk (Air Isi Ulang Rp 5.000 dan Galon + Air Isi Ulang Rp 55.000),
  2 supplier, 4 barang operasional
- 3 nota: walk-in, satu sudah terkirim (beserta entri buku besar galon), satu menunggu laporan
- 1 rute + 2 pengantaran

Nama yang ditampilkan tidak diberi label "DEMO", tetapi **datanya fiktif** dan tidak boleh
dianggap sebagai catatan toko yang sebenarnya.

Untuk mengosongkan dan mengisi ulang **hanya pada database pengembangan**:

```bash
php artisan migrate:fresh --seed
```

---

## 11. Menjalankan pengujian

```bash
php artisan test
```

Hasil yang diharapkan: **39 test lulus** (106 assertion), memakai SQLite in-memory sehingga
tidak menyentuh database pengembangan.

Cakupan test:

| Berkas | Yang diuji |
|---|---|
| `AuthenticationTest` | Login username, tolak non-ADMIN, logout, proteksi 8 halaman |
| `CheckoutOrderTest` | Nota lunas, snapshot harga, jurnal idempoten, validasi alamat & pembayaran |
| `DeliveryLedgerTest` | Ledger maksimal satu per pengantaran, gagal tidak membuat ledger |
| `PurchaseOrderReceiptTest` | Stok naik `qty × pack_size`, PO parsial, jurnal tidak ganda |
| `RestockRecommendationTest` | Rumus kemasan, label baseline |
| `MasterDataCrudTest` | CRUD + penonaktifan master data berriwayat |
| `PosComponentTest` | Keranjang, total, validasi checkout |

Perintah tambahan:

```bash
./vendor/bin/pint          # rapikan format kode
./vendor/bin/pint --test   # cek format tanpa mengubah
npm run build              # build aset produksi
```

---

## 12. Struktur proyek

```text
app/
├── Console/Commands/       admin:create
├── Domain/                 Aturan bisnis (service class)
│   ├── Sales/              CheckoutOrder — nota + jurnal atomik
│   ├── Delivery/           ConfirmDeliveryReport — laporan aktual + ledger
│   ├── Inventory/          ReceivePurchaseOrder — stok + jurnal pengeluaran
│   ├── Finance/            PostJournal — jurnal tepat satu sumber
│   ├── Procurement/        GenerateRestockRecommendations — baseline
│   └── Support/            AuditLogger, DomainException
├── Enums/                  OrderType, DeliveryStatus, ValidationStatus, dll.
├── Http/                   Controller auth & penyaji foto struk
├── Livewire/               Komponen halaman (Dashboard, Pos, Deliveries, …)
├── Models/                 Eloquent + relasi
└── Support/                helper rupiah()/tanggal_id(), XlsxWriter, Navigation

database/migrations/        Skema (10 berkas)
database/seeders/           Data contoh
resources/css/app.css       Design system (card, btn, badge, field, table)
resources/views/livewire/   Tampilan per modul
routes/web.php              Route halaman
tests/Feature/              Uji alur bisnis
Docs/                       Brief, rancangan DB, rencana, mockup
```

Foto struk disimpan di `storage/app/private/receipts/` dan disajikan lewat route ber-otorisasi
`/struk/{id}/foto`. Karena itu **tidak perlu** `php artisan storage:link`, dan tidak ada URL
publik yang bisa diakses tanpa login.

---

## 13. Aturan bisnis inti

Ringkasan yang ditegakkan kode (detail di `Docs/PROJECT_BRIEF.md`):

- Setiap nota **lunas saat checkout** (CASH/TRANSFER). Tidak ada cicilan atau piutang.
- Harga satuan disalin ke baris nota sebagai **snapshot**; perubahan harga master tidak
  mengubah nota lama.
- Jurnal pemasukan dibuat dalam transaksi database yang sama dengan nota.
- Saldo galon = Σ diserahkan − Σ kembali, dihitung dari buku besar.
- Entri buku besar dibuat dari **jumlah aktual**, maksimal **satu per pengantaran berhasil**.
  Pengantaran gagal tidak membuat entri. Nota walk-in tanpa pelanggan juga tidak.
- Status pengiriman **terpisah** dari status bukti struk.
- Kerusakan internal tidak dibebankan ke pelanggan.
- Jurnal kompensasi hanya dibuat setelah kompensasi benar-benar dibayar.
- Stok bertambah `qty_received × pack_size_snapshot` saat barang diterima; jurnal pengeluaran
  dibuat saat penerimaan, bukan saat PO dibuat.
- Restock memakai baseline transparan (`baseline-usage-90d-v1`), **bukan** klaim XGBoost.
- EasyOCR belum terpasang; pemeriksaan struk memakai input total manual berlabel "baseline".

---

## 14. Troubleshooting

| Gejala | Penyebab | Solusi |
|---|---|---|
| `SQLSTATE[HY000] [2002] Connection refused` | Database belum jalan / port salah | Nyalakan MariaDB di DBngin, cek `DB_PORT` di `.env` |
| `Access denied for user 'root'@'localhost'` | Kredensial salah | Sesuaikan `DB_USERNAME`/`DB_PASSWORD` |
| `Unknown database 'sari_alam'` | Database belum dibuat | `CREATE DATABASE sari_alam;` |
| `Vite manifest not found at .../public/build/manifest.json` | Aset belum di-build | `npm install && npm run build` |
| Tampilan tanpa styling | Aset belum di-build / server aset mati | Jalankan `npm run build`, atau `npm run dev` saat mengembangkan |
| Unggah foto gagal / status 422 | `upload_tmp_dir`/`sys_temp_dir` tidak dapat ditulis | Lihat [pengaturan PHP](#pengaturan-php-untuk-unggah-foto-struk) |
| `The photo field is required` padahal file dipilih | Sama seperti di atas — unggahan gagal di level PHP | Perbaiki `php.ini`, restart server |
| `419 Page Expired` | Sesi kedaluwarsa atau `APP_KEY` kosong | `php artisan key:generate`, lalu muat ulang halaman |
| Login ditolak padahal kredensial benar | Pegawai terkait bukan ber-role `ADMIN` | Cek di Master Data → Pegawai, atau buat ulang via `admin:create` |
| `Invalid route action: [App\Livewire\...]` | Route memakai `Route::get` untuk komponen Livewire | Gunakan `Route::livewire('/path', Component::class)` |
| Perubahan `.env` tidak berefek | Konfigurasi ter-cache | `php artisan config:clear` |
| Perubahan view tidak muncul | View ter-cache | `php artisan view:clear` |
| `Class "..." not found` setelah menambah file | Autoload belum diperbarui | `composer dump-autoload` |
| `npm` tidak dikenali | Node.js belum terpasang / PATH | Pasang Node 22 LTS, buka ulang terminal |
| Port 8000 sudah dipakai | Ada proses lain | `php artisan serve --port=8001` |

Membersihkan seluruh cache saat perilaku aneh:

```bash
php artisan optimize:clear
```

---

## 15. Catatan deployment

Ringkasan langkah untuk server produksi:

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Yang wajib diperhatikan:

- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` sesuai domain.
- Document root web server diarahkan ke folder **`public/`**.
- `.env` dibuat manual di server dan **tidak** ikut Git.
- `storage/` dan `bootstrap/cache/` harus dapat ditulis proses web server.
- Gunakan HTTPS (mis. Let's Encrypt) karena aplikasi memuat data pelanggan dan keuangan.
- Jalankan `php artisan queue:work` bila pekerjaan asinkron (OCR) nanti diaktifkan.
- Backup rutin untuk database dan `storage/app/private` (foto struk).

---

## 16. Dokumentasi lain

| Berkas | Isi |
|---|---|
| `Docs/PROJECT_BRIEF.md` | Keputusan bisnis, aktor, dan aturan final |
| `Docs/DATABASE_DESIGN.md` | Skema tabel, relasi, unique key, aturan integritas |
| `Docs/IMPLEMENTATION_PLAN.md` | Status implementasi dan rencana tahap berikutnya |
| `Docs/OPEN_QUESTIONS.md` | Keputusan yang masih terbuka |
| `Docs/Laporan_P12_Kelompok7.docx` | Laporan Praktikum 12 (arsitektur perangkat lunak) versi revisi |
| `Docs/Revisi_User_Persona_Toko_Galon_Sari_Alam.docx` | User persona, user scenario, usability, accessibility versi revisi |
| `Docs/gambar/` | Diagram arsitektur logis dan C4 container (sumber gambar laporan) |
| `Docs/UI UX RPLL/` | Mockup acuan desain (9 gambar) |
| `Docs/referensi/` | Bahan mentah dari luar; lihat `CATATAN-STATUS.md` untuk berkas yang sudah digantikan |

---

## Lisensi

Proyek akademik untuk praktikum Rekayasa Perangkat Lunak Lanjut, Kelompok 7. Framework Laravel
berlisensi MIT.
