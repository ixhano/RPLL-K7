# Sistem Informasi Cerdas Toko Galon Sari Alam

Aplikasi web internal untuk operasional Toko Galon Sari Alam: penjualan (Smart POS), pengiriman
dan validasi bukti struk, buku besar galon dan kerusakan, persediaan serta pengadaan, laporan
keuangan, master data, dan audit log.

Aplikasi dioperasikan **hanya oleh Admin**. Driver adalah data pegawai tanpa akun login; Owner
menerima laporan hasil ekspor dari Admin.

## Stack

| Lapisan | Teknologi |
|---|---|
| Bahasa / runtime | PHP 8.5 (Laravel Herd) |
| Framework | Laravel 13 |
| UI | Blade + Livewire 4 + Tailwind CSS 4 |
| Database | MariaDB 12 (DBngin), driver `mysql` |
| Build | Vite 7, npm |
| Test | PHPUnit 12 (SQLite in-memory) |

Pola arsitektur: **modular monolith** — satu aplikasi Laravel, satu database, modul bisnis
dipisah secara logis di `app/Domain/*`.

## Kebutuhan

- PHP 8.3+ (diuji pada 8.5.13) dengan ekstensi `pdo_mysql`, `zip`, `fileinfo`
- Composer 2
- Node.js 22 LTS + npm
- MariaDB berjalan (DBngin) pada host/port yang diketahui

## Instalasi dari nol

```bash
composer install
cp .env.example .env      # Windows: copy .env.example .env
php artisan key:generate
```

Sesuaikan koneksi database di `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sari_alam
DB_USERNAME=root
DB_PASSWORD=
```

Buat database `sari_alam` bila belum ada (DBngin → tambah database), lalu:

```bash
php artisan migrate        # JANGAN migrate:fresh pada database berisi data operasional
php artisan db:seed        # data contoh sintetis + akun admin/password
npm install
npm run build
```

> `migrate:fresh` dan `db:wipe` bersifat destruktif. Gunakan hanya pada database pengembangan
> yang memang boleh dikosongkan.

## Menjalankan

Dengan Herd: letakkan folder proyek di direktori *parked* Herd, lalu buka `http://sari-alam.test`.

Tanpa Herd:

```bash
php artisan serve --port=8001
npm run dev          # terminal terpisah, untuk hot reload aset
```

Alamat default: <http://127.0.0.1:8001>. Health check tersedia di `/up`.

### Pengaturan PHP untuk unggah foto struk

Unggah berkas memerlukan `upload_tmp_dir` dan `sys_temp_dir` yang dapat ditulis. Pada beberapa
instalasi Herd keduanya kosong sehingga PHP gagal membuat berkas sementara dan unggahan
mengembalikan galat. Isi pada `php.ini`:

```ini
sys_temp_dir = "C:\Users\<user>\AppData\Local\Temp"
upload_tmp_dir = "C:\Users\<user>\AppData\Local\Temp"
upload_max_filesize = 12M
post_max_size = 16M
```

## Akun Admin

Akun dibuat melalui perintah interaktif; kata sandi tidak pernah ditulis ke source code.

```bash
php artisan admin:create
# atau non-interaktif:
php artisan admin:create --name="Admin Toko" --username=admin --password="kata-sandi-kuat"
```

Seeder membuat satu akun contoh: username `admin`, kata sandi diambil dari `ADMIN_PASSWORD`
(default `password`). **Ganti sebelum dipakai di luar pengembangan.**

Tidak ada halaman registrasi publik. Hanya pegawai ber-role `ADMIN` yang dapat masuk.

## Data contoh

`php artisan db:seed` mengisi data sintetis (bukan data toko sebenarnya): 1 admin, 3 driver,
5 pelanggan, 3 produk, 2 supplier, 4 barang operasional, 3 nota (walk-in, terkirim, menunggu
laporan), 1 rute, dan 2 pengantaran. Nama yang ditampilkan tidak diberi label DEMO, tetapi
datanya fiktif.

## Pengujian

```bash
php artisan test          # 39 test, SQLite in-memory
npm run build             # build aset produksi
```

Test mencakup: autentikasi & otorisasi Admin, checkout POS + snapshot harga + jurnal idempoten,
ledger galon maksimal satu per pengantaran, penerimaan PO (stok & jurnal pengeluaran), rumus
rekomendasi restock, dan CRUD master data.

## Peta modul

```
app/
├── Domain/                 Aturan bisnis (service/action class)
│   ├── Sales/              CheckoutOrder
│   ├── Delivery/           ConfirmDeliveryReport (laporan aktual + ledger)
│   ├── Inventory/          ReceivePurchaseOrder
│   ├── Finance/            PostJournal
│   ├── Procurement/        GenerateRestockRecommendations
│   └── Support/            AuditLogger, DomainException
├── Enums/                  Status & tipe (OrderType, DeliveryStatus, ValidationStatus, …)
├── Livewire/               Komponen halaman (Dashboard, Pos, Deliveries, Gallons, …)
├── Models/                 Eloquent + relasi
└── Support/                Helper Rupiah/tanggal, XlsxWriter
```

## Batasan yang disengaja

- **EasyOCR dan XGBoost belum terpasang.** Pemeriksaan struk memakai input total manual
  berlabel "baseline"; rekomendasi restock memakai baseline rata-rata pemakaian 90 hari dan
  selalu berlabel `baseline-usage-90d-v1`. Jangan mengklaim hasil model terlatih.
- WhatsApp adalah kanal komunikasi manual Driver–Admin, bukan integrasi API.
- Ekspor tersedia untuk CSV dan XLSX yang benar-benar valid; PDF melalui dialog cetak peramban.
- Driver tidak memiliki aplikasi, akun, atau sinkronisasi offline.

## Troubleshooting

| Gejala | Penyebab umum |
|---|---|
| `SQLSTATE[HY000] [2002]` | MariaDB belum berjalan atau port `.env` salah |
| Unggah foto gagal / 422 | `upload_tmp_dir` / `sys_temp_dir` tidak dapat ditulis |
| Aset tidak termuat | `npm run build` belum dijalankan |
| Login ditolak untuk akun yang benar | Employee terkait bukan ber-role `ADMIN` |
| `Invalid route action` | Route memakai `Route::get` untuk komponen Livewire; gunakan `Route::livewire` |

## Dokumentasi lain

- `Docs/PROJECT_BRIEF.md` — keputusan bisnis dan aktor final
- `Docs/DATABASE_DESIGN.md` — rancangan tabel, relasi, dan aturan integritas
- `Docs/IMPLEMENTATION_PLAN.md` — status dan rencana tahap berikutnya
- `Docs/OPEN_QUESTIONS.md` — keputusan yang masih terbuka
- `Docs/UI UX RPLL/` — mockup acuan desain
- `Docs/referensi/` — ringkasan arsitektur proyek pembanding (bukan stack proyek ini)
